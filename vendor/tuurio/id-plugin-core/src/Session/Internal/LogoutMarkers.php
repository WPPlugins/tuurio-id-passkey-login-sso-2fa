<?php

/**
 * Marks that an end of sessions leaves behind for a short time, so that no session it covers begins
 * or continues afterwards.
 *
 * Use cases UC-12, UC-13 and UC-14. Requirements ANF-KERN-136 (a sign-in or check that began before
 * an end of sessions does not take effect afterwards), ANF-KERN-141 (4) and ANF-KERN-207 (a refused
 * check ends the sessions of the person), ANF-KERN-203 (a logout token from Tuurio ends the sessions
 * of its Tuurio session, or of the Tuurio account if it names only `sub`), ANF-KERN-204 (an ended
 * session is invalid on the server) and ANF-KERN-310 (one logout token takes effect once).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Internal;

use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Oidc\Api\TokenRules;
use TuurioId\Core\Oidc\Api\VerifiedLogout;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Closes the gap between an end of sessions and a sign-in or check that runs at the same moment.
 *
 * Whoever must end sessions for good first raises a mark on a lookup key of the sessions
 * ({@see SessionRecord::lookupKeys()}), then looks the sessions up by that key and ends them. Whoever
 * writes a session, the sign-in and the renewal by a check, looks for a mark after the write, and the
 * session check looks for one on every request. Whichever comes second sees the other's write, so no
 * session escapes, not even one whose identifier changed between the look-up and the end. A mark lies
 * on the key of the Tuurio account, of the Tuurio session (`sid`) or of the website session itself,
 * which stays the same across renewals. A logout token from Tuurio marks its Tuurio session if it
 * names one, otherwise its Tuurio account ({@see self::record()}).
 *
 * A mark records an issue time on Tuurio's clock and covers a session whose ID token Tuurio issued no
 * later than that (`iat`), so a person who signs in again afterwards is not refused. A mark
 * on the fixed key of a website session covers every ID token ({@see self::EVERY_TOKEN}): that key is
 * new with every sign-in, so no later sign-in is refused, and a renewal of the ended session is
 * covered whatever Tuurio's clock shows when it issues the renewal's ID token.
 *
 * A provider mark lives {@see self::TTL_SECONDS}: the core accepts an ID token only within the clock tolerance
 * of its `iat`, and a mark records at most that tolerance ahead, so after a few minutes no ID token
 * that a mark covers can still arrive; ten minutes leave a reserve. A sign-in or check,
 * however, may hang for minutes between its ID token check and its look for a mark, and a mark raised
 * meanwhile could have expired by then; so a session begins or is renewed only while its ID token is
 * younger than {@see self::MAX_TOKEN_AGE_SECONDS}, up to which every mark that covers the token still
 * exists ({@see self::tooOldToBegin()}). An unreadable mark counts as covering every session of its
 * key, the safer direction.
 *
 * The mark only rises: {@see self::raise()} writes it only through indivisible store operations that
 * fail if another call changed the mark since it was read, so an older end cannot overwrite a newer
 * mark, however long a call hangs (ANF-KERN-136). A lock per key of a logout token,
 * taken with one indivisible store operation ({@see self::lock()}), lets one delivery at a time work
 * on a key, so two deliveries of the same token do not both take effect (ANF-KERN-310).
 *
 * If the newer of two marks on the same key has expired before an older call continues, the older
 * call writes its lower mark. No session survives an end of sessions that way: the newer call ended the
 * sessions it found; a session that began or was renewed after the
 * newer mark was written looked for the mark after writing the session, while its ID token was young
 * enough for the mark to exist; and once the mark has expired, no ID token it covers can be accepted
 * any more (see the lifetime above). The older call can then only end more sessions, never keep one.
 */
final class LogoutMarkers
{
    /**
     * Lifetime of a mark: 10 minutes.
     */
    public const TTL_SECONDS = 600;
    /**
     * Greatest age of an ID token, by its `iat`, with which a session may still begin or be renewed:
     * the lifetime of a mark less the clock tolerance, 480 seconds.
     *
     * A mark that covers an ID token records an issue time no earlier than the ID token's, and a mark
     * records at most the clock tolerance ahead of the moment it is written; so it was written at the
     * earliest the clock tolerance before the ID token's `iat` and exists at least up to this age of
     * the token.
     */
    public const MAX_TOKEN_AGE_SECONDS = self::TTL_SECONDS - TokenRules::CLOCK_SKEW_SECONDS;
    /**
     * Issue time of a mark that covers every ID token of its key.
     *
     * Only for a key no later sign-in shares, the fixed key of a website session
     * ({@see SessionRecord::lineageKey()}): a renewal of the ended session is then covered even if
     * Tuurio issues its ID token after the mark, by a clock that runs ahead. The age limit protects
     * such a renewal only while the mark exists. Whoever raises such a mark ends the session read right
     * after it and looks up the others only then; a system binding renews a session only while it
     * exists and in one indivisible step ({@see \TuurioId\Core\Binding\Api\HostSessions::renew()}), so
     * no renewal can begin after that end. Only a binding that broke that contract by renewing in two
     * steps could let a renewal escape: it would read the old session before that end, write the new
     * one after the look-up, and look for the mark only after the mark has expired, ten minutes after
     * it was raised; so the end of the sessions, the renewal, or both together would have to hang for
     * about that long in between. That case is an accepted residual risk.
     */
    public const EVERY_TOKEN = \PHP_INT_MAX;
    /**
     * Lifetime of a lock: 120 seconds, far more than one logout takes.
     *
     * A lock left by a crash ends then; until then Tuurio's repetitions for its key are answered with
     * 400. A logout that hangs inside the lock for longer than this may overlap with another delivery
     * for its key. The mark stays right ({@see self::record()}); what remains is that both may end
     * sessions, so a session that began in between can be ended once more than needed. This rare case
     * is an accepted residual risk, and the long lifetime keeps it rare.
     */
    public const LOCK_SECONDS = 120;
    /**
     * Attempts to raise a mark before {@see self::raise()} gives up: 3.
     *
     * An attempt fails only if another call changed the mark between reading and writing it, which
     * needs ends of sessions for the same key that overlap. Three failures in a row do not occur in
     * normal operation; the call then fails, and its caller reports the failure.
     */
    public const WRITE_ATTEMPTS = 3;
    /**
     * Version of the mark's format.
     */
    private const FORMAT = 1;
    /**
     * Prefix of the session lookup keys a mark lies on ({@see SessionRecord::lookupKeys()}).
     */
    private const LOOKUP_PREFIX = 'tuurio-id:';
    /**
     * Creates the marks.
     *
     * @param ShortLivedStore $store Holds the marks.
     */
    public function __construct(private readonly ShortLivedStore $store)
    {
    }
    /**
     * Raises the mark on a lookup key of sessions; the mark only rises.
     *
     * Call it before looking the sessions up by the same key and ending them.
     *
     * @param string $lookupKey A key of {@see SessionRecord::lookupKeys()}.
     * @param int    $issuedAt  The issue time the mark covers, on Tuurio's clock; at most the clock
     *                          tolerance ahead of now.
     *
     * @throws \RuntimeException If the store fails, or if the mark changed in each of
     *                           {@see self::WRITE_ATTEMPTS} attempts.
     */
    public function raiseFor(string $lookupKey, int $issuedAt): void
    {
        $this->raise(self::markKey($lookupKey), $issuedAt);
    }
    /**
     * Keeps a refusal on the website clock separate from logout tokens on the provider clock.
     * While the host is still ending sessions an old identifier can be used to begin another
     * check, even after a profile retry. Cover the longest possible lifetime of that session.
     * Once the host has ended them all, {@see self::finishRefusal()} restores the short lifetime.
     *
     * @param string $accountKey Lookup key of the account.
     * @param int    $until      Last second of the wait for a new sign-in.
     */
    public function refuse(string $accountKey, int $until): void
    {
        $this->raise(self::refusalKey($accountKey), $until, CoreSettings::DEFAULT_MAX_WITHOUT_BACKEND + self::TTL_SECONDS);
    }
    /**
     * Tells whether this refusal still owns the cleanup. A later one covers every earlier one.
     *
     * @param string $accountKey Lookup key of the account.
     * @param int    $until      Last second of this refusal's waiting period.
     *
     * @return bool False when overtaken by a later refusal or when all old sessions have expired.
     */
    public function stillRefusing(string $accountKey, int $until): bool
    {
        return $this->issuedAt(self::refusalKey($accountKey)) === $until;
    }
    /**
     * Once the old identifiers are gone only the writes already in flight have to see the mark.
     * Never shorten a later refusal. A failed replacement leaves the longer lifetime in place.
     *
     * @param string $accountKey Lookup key of the account.
     * @param int    $until      Last second of this refusal's waiting period.
     */
    public function finishRefusal(string $accountKey, int $until): void
    {
        $mark = StrictJson::encode(['f' => self::FORMAT, 'iat' => $until]);
        $this->store->replace(self::refusalKey($accountKey), $mark, $mark, self::TTL_SECONDS);
    }
    /**
     * Includes a key for independent sessions that began after the refusal's waiting period.
     * A host can pause even before returning its list of identifiers (ANF-KERN-212).
     *
     * @param SessionRecord $record  The session being stored.
     * @param AccountRef    $account Its website account.
     *
     * @return list<string> The host lookup keys.
     */
    public function lookupKeys(\TuurioId\Core\Session\Internal\SessionRecord $record, AccountRef $account): array
    {
        $keys = $record->lookupKeys($account);
        $accountKey = \TuurioId\Core\Session\Internal\SessionRecord::accountKey($record->tuurioAccount);
        $until = $this->issuedAt(self::refusalKey($accountKey));
        if ($until !== null && $record->startedAt > $until && $record->tokenIssuedAt > $until) {
            $keys[] = self::laterSessionsKey($accountKey, $until);
        }
        return $keys;
    }
    /**
     * Returns the lookup key for sessions that began after this refusal.
     *
     * @param string $accountKey Lookup key of the account.
     * @param int    $until      Last second of the wait.
     *
     * @return string The key for this account and refusal only.
     */
    public static function laterSessionsKey(string $accountKey, int $until): string
    {
        return 'tuurio-id:later:' . hash('sha256', $accountKey . "\n" . $until);
    }
    /**
     * Returns the mark key for a refused check.
     *
     * @param string $accountKey Lookup key of the account.
     *
     * @return string The key on the website clock.
     */
    private static function refusalKey(string $accountKey): string
    {
        return self::markKey('tuurio-id:refused:' . hash('sha256', $accountKey));
    }
    /**
     * Leaves the mark of a checked logout token; the mark only rises.
     *
     * A token with `sid` marks that Tuurio session; a token with only `sub` marks the Tuurio account
     * (ANF-KERN-203). The mark records the token's `iat` and is written as {@see self::raise()}
     * writes every mark.
     *
     * @param VerifiedLogout $logout The checked token.
     *
     * @throws InvalidInput      If the token names neither a Tuurio session nor a Tuurio account.
     * @throws \RuntimeException If the store fails, or if the mark changed in each attempt; then the
     *                           caller answers with an error and Tuurio repeats the delivery.
     */
    public function record(VerifiedLogout $logout): void
    {
        $this->raise(self::keyOf($logout), $logout->issuedAt);
    }
    /**
     * Keeps the logout time on a separate digest for registrations that can outlive a session mark.
     * This leaves the ordinary session and token lifetimes unchanged.
     *
     * @param VerifiedLogout $logout   The checked logout.
     * @param positive-int   $lifetime The registration period in seconds.
     *
     * @throws \RuntimeException If the form mark cannot be stored.
     */
    public function recordForm(VerifiedLogout $logout, int $lifetime): void
    {
        $this->raise(self::formKey(self::keyOf($logout)), $logout->issuedAt, $lifetime);
    }
    /**
     * Checks explicit provider logouts throughout the registration period (UC-10, ANF-KERN-145).
     *
     * @param TuurioAccountId $account The registration's Tuurio account.
     * @param string|null     $session Its provider session, when known.
     * @param int             $issued  The original issue time on the provider clock.
     *
     * @return bool True if a logout covers that original sign-in.
     */
    public function coversForm(TuurioAccountId $account, ?string $session, int $issued): bool
    {
        $keys = [self::accountKey($account)];
        if ($session !== null) {
            $keys[] = self::sessionKey($account->issuer, $session);
        }
        foreach ($keys as $key) {
            $at = $this->issuedAt(self::formKey($key));
            if ($at !== null && $at >= $issued) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Separates the longer record of an explicit logout from the ordinary session marks.
     *
     * @param string $key The existing lookup key.
     *
     * @return string The short-lived key for the registration check.
     */
    private static function formKey(string $key): string
    {
        return 'tuurio-id:form-logout:' . hash('sha256', $key);
    }
    /**
     * Takes the lock of the key a logout token marks.
     *
     * Only the caller that holds the lock may read and write the mark of that key and end its
     * sessions; another caller does nothing and answers so that Tuurio repeats the delivery
     * (ANF-KERN-310). The lock ends with {@see self::unlock()} or after {@see self::LOCK_SECONDS}.
     *
     * @param VerifiedLogout $logout The checked token.
     *
     * @return bool True if the lock was taken; false if another call holds it.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function lock(VerifiedLogout $logout): bool
    {
        return $this->store->add(self::lockKey($logout), '1', self::LOCK_SECONDS);
    }
    /**
     * Gives the lock of the key a logout token marks back.
     *
     * @param VerifiedLogout $logout The checked token whose call holds the lock.
     *
     * @throws \RuntimeException If the store fails; the lock then ends after its lifetime.
     */
    public function unlock(VerifiedLogout $logout): void
    {
        $this->store->delete(self::lockKey($logout));
    }
    /**
     * Tells whether a mark covers a session.
     *
     * @param TuurioAccountId $tuurioAccount The session's Tuurio account.
     * @param string|null     $sessionId     The session's Tuurio session, if known.
     * @param int             $tokenIssuedAt Unix time Tuurio issued the session's ID token.
     * @param string|null     $lineage       The fixed key of the website session, if it has one
     *                                       ({@see SessionRecord::$lineage}).
     * @param int|null        $startedAt     Local start of the session, for refusals only.
     *
     * @return bool True if a mark of the Tuurio account, of the Tuurio session or of the website
     *              session covers the token.
     */
    public function covers(TuurioAccountId $tuurioAccount, ?string $sessionId, int $tokenIssuedAt, ?string $lineage = null, ?int $startedAt = null): bool
    {
        $keys = [self::accountKey($tuurioAccount)];
        if ($sessionId !== null) {
            $keys[] = self::sessionKey($tuurioAccount->issuer, $sessionId);
        }
        if ($lineage !== null) {
            $keys[] = self::markKey(\TuurioId\Core\Session\Internal\SessionRecord::lineageKey($lineage));
        }
        foreach ($keys as $key) {
            $markedAt = $this->issuedAt($key);
            if ($markedAt !== null && $markedAt >= $tokenIssuedAt) {
                return \true;
            }
        }
        $until = $this->issuedAt(self::refusalKey(\TuurioId\Core\Session\Internal\SessionRecord::accountKey($tuurioAccount)));
        return $until !== null && ($tokenIssuedAt <= $until || $startedAt !== null && $startedAt <= $until);
    }
    /**
     * Checks the session being continued, independently of any new ID token (ANF-KERN-136, 207).
     *
     * A later issue time or a different sid cannot undo the end of the original session.
     *
     * @param SessionRecord $record The record being checked.
     *
     * @return bool True if this session must end.
     */
    public function coversRecord(\TuurioId\Core\Session\Internal\SessionRecord $record): bool
    {
        return $this->covers($record->tuurioAccount, $record->sid, $record->tokenIssuedAt, $record->lineage, $record->startedAt);
    }
    /**
     * Tells whether an ID token is too old for a session to begin or be renewed with it.
     *
     * The sign-in and the check at Tuurio ask this after writing the session, at the moment they look
     * for a covering mark: beyond {@see self::MAX_TOKEN_AGE_SECONDS} a mark that covers the token may
     * have expired, so the absence of a mark no longer rules out an end of the sessions, and the
     * session ends (ANF-KERN-136). The session check of later requests does not ask
     * it: a running session was checked against the marks when it began or was renewed.
     *
     * @param int $tokenIssuedAt Unix time Tuurio issued the ID token.
     * @param int $now           The current time, read after the session was written.
     *
     * @return bool True if the token is at least {@see self::MAX_TOKEN_AGE_SECONDS} old.
     */
    public static function tooOldToBegin(int $tokenIssuedAt, int $now): bool
    {
        return $now - $tokenIssuedAt >= self::MAX_TOKEN_AGE_SECONDS;
    }
    /**
     * Writes a mark so that it only rises.
     *
     * Reads the mark first. A mark that already covers the issue time stays, an unreadable one
     * included. A missing mark is created with "add if free"; a lower one is replaced only while it
     * still holds the value read ({@see ShortLivedStore::replace()}). If another call changed the mark
     * in between, the next attempt reads it again. So an older end never overwrites a newer mark, and
     * a lower mark that appeared or expired in between does not swallow the own one.
     *
     * @param string $key      The mark's key.
     * @param int    $issuedAt The issue time the mark covers.
     * @param positive-int $lifetime Seconds the mark must remain available.
     *
     * @throws \RuntimeException If the store fails, or if the mark changed in each attempt.
     */
    private function raise(string $key, int $issuedAt, int $lifetime = self::TTL_SECONDS): void
    {
        $mark = StrictJson::encode(['f' => self::FORMAT, 'iat' => $issuedAt]);
        for ($attempt = 0; $attempt < self::WRITE_ATTEMPTS; $attempt++) {
            $stored = $this->store->get($key);
            if ($stored === null) {
                if ($this->store->add($key, $mark, $lifetime)) {
                    return;
                }
            } elseif (self::issuedAtOf($stored) >= $issuedAt || $this->store->replace($key, $stored, $mark, $lifetime)) {
                return;
            }
        }
        throw new \RuntimeException('The logout mark changed in every attempt to raise it');
    }
    /**
     * Reads the issue time a mark records.
     *
     * @param string $key The mark's key.
     *
     * @return int|null The issue time, `PHP_INT_MAX` for an unreadable mark, or null if there is no
     *                  mark.
     */
    private function issuedAt(string $key): ?int
    {
        $stored = $this->store->get($key);
        return $stored === null ? null : self::issuedAtOf($stored);
    }
    /**
     * Reads the issue time a stored mark records.
     *
     * @param string $stored The stored mark.
     *
     * @return int The issue time, or `PHP_INT_MAX` for an unreadable mark.
     */
    private static function issuedAtOf(string $stored): int
    {
        try {
            $mark = StrictJson::decodeObject($stored);
            if (StrictJson::requiredInt($mark, 'f') === self::FORMAT) {
                return StrictJson::requiredInt($mark, 'iat');
            }
        } catch (InvalidInput) {
            // An unreadable mark covers everything.
        }
        return \PHP_INT_MAX;
    }
    /**
     * Returns the key of the mark on a session lookup key.
     *
     * @param string $lookupKey A key of {@see SessionRecord::lookupKeys()}.
     *
     * @return string The key; like the lookup key it contains only a SHA-256 digest.
     */
    private static function markKey(string $lookupKey): string
    {
        return 'tuurio-id:logout-mark:' . substr($lookupKey, strlen(self::LOOKUP_PREFIX));
    }
    /**
     * Returns the key of the mark a logout token leaves.
     *
     * @param VerifiedLogout $logout The checked token.
     *
     * @return string The key of its Tuurio session if it names one, otherwise of its Tuurio account.
     *
     * @throws InvalidInput If the token names neither.
     */
    private static function keyOf(VerifiedLogout $logout): string
    {
        return $logout->sessionId !== null ? self::sessionKey($logout->issuer, $logout->sessionId) : self::accountKey($logout->tuurioAccount ?? throw new InvalidInput('Logout names neither account nor session'));
    }
    /**
     * Returns the key of the lock of the key a logout token marks.
     *
     * @param VerifiedLogout $logout The checked token.
     *
     * @return string The key; it contains only a SHA-256 digest.
     *
     * @throws InvalidInput If the token names neither a Tuurio session nor a Tuurio account.
     */
    private static function lockKey(VerifiedLogout $logout): string
    {
        return str_replace('tuurio-id:logout-mark:', 'tuurio-id:logout-lock:', self::keyOf($logout));
    }
    /**
     * Returns the key of the mark of a Tuurio session.
     *
     * @param Issuer $issuer    The tenant domain.
     * @param string $sessionId The Tuurio session.
     *
     * @return string The key; it contains only a SHA-256 digest.
     */
    private static function sessionKey(Issuer $issuer, string $sessionId): string
    {
        return self::markKey(\TuurioId\Core\Session\Internal\SessionRecord::sessionKey($issuer, $sessionId));
    }
    /**
     * Returns the key of the mark of a Tuurio account.
     *
     * @param TuurioAccountId $tuurioAccount Tenant domain and `sub`.
     *
     * @return string The key; it contains only a SHA-256 digest.
     */
    private static function accountKey(TuurioAccountId $tuurioAccount): string
    {
        return self::markKey(\TuurioId\Core\Session\Internal\SessionRecord::accountKey($tuurioAccount));
    }
}
