<?php

/**
 * Registration in the form of another extension after a sign-in with Tuurio.
 *
 * Use cases UC-10 step 5c, F8 to F11, and UC-20. Requirements ANF-KERN-144 (the state "registration
 * begun": bound to the browser, redeemable once, 30 minutes, only for the binding), ANF-KERN-145 (the
 * account the other extension creates from its form in the same request is linked, also with backend
 * access, with the notice of ANF-KERN-124; otherwise it is "link pending" in the waiting room, never
 * deleted) and ANF-KERN-142 (check the result after writing; make unusable instead of delete).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\AccountLink\Internal\AuditTrail;
use TuurioId\Core\AccountLink\Internal\LinkWriter;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\EntryPointInfo;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Oidc\Api\IdentityClaims;
use TuurioId\Core\Oidc\Api\VerifiedSignIn;
use TuurioId\Core\Protection\Api\BrowserBinding;
use TuurioId\Core\Session\Api\LogoutMarks;
use TuurioId\Core\Settings\Api\Connection;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Keeps a sign-in whose new account another extension creates, and links that account.
 *
 * How: a sign-in that began at an entry point whose accounts another extension creates, and for which no
 * account with the address exists, does not create an account; the core keeps the verified sign-in for
 * this browser ({@see self::begin()}) and sends the person back into the form. The binding shows the
 * form with the address fixed ({@see self::begun()}); when the other extension has created the account,
 * the binding reports it ({@see self::link()}). The account is first marked "link pending", so that a
 * failure part-way leaves it unusable for every own sign-in; then the core checks it fresh (the address,
 * the only account with it, not linked) and links it, or leaves it pending with an entry in the waiting
 * room. The kept sign-in holds what a session through Tuurio needs, as the session itself does, on the
 * server and never in the browser.
 *
 * Example:
 *
 * ```php
 * $begun = $registrations->begun($request);           // null, or the address to fix in the form
 * $result = $registrations->link($request, $created); // after the other extension created the account
 * ```
 */
final class FormRegistrations
{
    /**
     * How long a kept sign-in waits for its form: 30 minutes (ANF-KERN-144, table "Fristen" block 1a).
     */
    public const SECONDS = 1800;
    /**
     * Prefix of the keys in the short-lived store, followed by the fingerprint of the browser.
     */
    private const PREFIX = 'tuurio-id:form-registration:';
    /**
     * Version of the record's format; 2 carries the time at which the sign-in was kept. A record of an
     * earlier format is none and lapses with its 30 minutes.
     */
    private const FORMAT = 2;
    /**
     * Creates the service; the system binding gets it from {@see AccountServices}.
     *
     * @param ShortLivedStore     $store       Keeps the sign-in until its form is sent.
     * @param AccountDirectory    $accounts    The website's accounts.
     * @param AccountSettings     $settings    The settings of the entry points.
     * @param AddressStates       $states      The state "link pending".
     * @param WaitingRoom         $waitingRoom The waiting room.
     * @param LinkWriter          $writer      The one write path of links.
     * @param EmailReconciliation $email       The notice to the administrators about raised rights.
     * @param AuditTrail          $audit       The log of events.
     */
    public function __construct(private readonly ShortLivedStore $store, private readonly AccountDirectory $accounts, private readonly \TuurioId\Core\AccountLink\Api\AccountSettings $settings, private readonly \TuurioId\Core\AccountLink\Api\AddressStates $states, private readonly \TuurioId\Core\AccountLink\Api\WaitingRoom $waitingRoom, private readonly LinkWriter $writer, private readonly \TuurioId\Core\AccountLink\Api\EmailReconciliation $email, private readonly AuditTrail $audit, private readonly ?Clock $clock = null)
    {
    }
    /**
     * Keeps a verified sign-in for the form of its entry point.
     *
     * @param VerifiedSignIn         $verified The completed flow, with a verified address.
     * @param string                 $area     The area of the sign-in.
     * @param string                 $entry    The entry point, whose accounts another extension creates.
     * @param string                 $email    The verified address.
     * @param ServerRequestInterface $request  The return request; the browser it binds keeps the state.
     *
     * @return bool True if kept; false if the browser carries no binding of the flow.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function begin(VerifiedSignIn $verified, string $area, string $entry, string $email, ServerRequestInterface $request): bool
    {
        $binding = BrowserBinding::fromRequest($request);
        if ($binding === null) {
            return \false;
        }
        $identity = $verified->identity;
        $record = ['f' => self::FORMAT, 'iss' => $identity->tuurioAccount->issuer->value, 'sub' => $identity->tuurioAccount->subject, 'email' => $email, 'entry' => $entry, 'pool' => $verified->context->pool, 'area' => $area, 'auth_time' => $identity->authTime, 'iat' => $identity->issuedAt, 'id_token' => $identity->idToken, 'conn_iss' => $verified->connection->issuer->value, 'conn_client' => $verified->connection->clientId, 'at' => $this->now()];
        foreach (['sid' => $identity->sessionId, 'tenant' => $identity->tenantId, 'name' => $identity->name] as $key => $value) {
            if ($value !== null) {
                $record[$key] = $value;
            }
        }
        $this->store->put(self::PREFIX . BrowserBinding::fingerprint($binding), StrictJson::encode($record), self::SECONDS);
        $this->audit->record('tuurio-id.form-registration.begun', null, null, $identity->tuurioAccount, ['entry' => $entry, 'pool' => $verified->context->pool, 'area' => $area]);
        return \true;
    }
    /**
     * Returns the kept sign-in of this browser, without redeeming it.
     *
     * @param ServerRequestInterface $request The request of the form.
     *
     * @return RegistrationBegun|null The address and the entry point, or null if none is kept for this
     *                                browser or it is no longer valid.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function begun(ServerRequestInterface $request): ?\TuurioId\Core\AccountLink\Api\RegistrationBegun
    {
        $record = $this->read($request);
        return $record === null ? null : new \TuurioId\Core\AccountLink\Api\RegistrationBegun($record['email'], $record['entry'], $record['pool'], $record['area']);
    }
    /**
     * Links the account the other extension created from its form, or leaves it "link pending".
     *
     * The binding calls it once, in the request in which the other extension created the account, before
     * that extension signs the person in. The kept sign-in is redeemed first and in one step of the store
     * ({@see ShortLivedStore::take()}), so that of two calls, also parallel ones, only one finds it.
     *
     * @param ServerRequestInterface $request The request of the form.
     * @param AccountRef             $account The account the other extension created in this request.
     *
     * @return FormRegistrationLink What became of the account; with the kept sign-in for the session
     *                              when it was linked.
     *
     * @throws \RuntimeException If the store or the host fails; the account then stays "link pending".
     */
    public function link(ServerRequestInterface $request, AccountRef $account): \TuurioId\Core\AccountLink\Api\FormRegistrationLink
    {
        $record = $this->redeem($request);
        if ($record === null) {
            return \TuurioId\Core\AccountLink\Api\FormRegistrationLink::none();
        }
        if (!$this->decide($record, $account, null)) {
            return \TuurioId\Core\AccountLink\Api\FormRegistrationLink::pending();
        }
        $tuurioAccount = new TuurioAccountId(Issuer::fromString($record['iss']), $record['sub']);
        return \TuurioId\Core\AccountLink\Api\FormRegistrationLink::linked(new IdentityClaims($tuurioAccount, $record['sid'], $record['auth_time'], $record['iat'], $record['email'], \true, $record['id_token'], $record['tenant'], $record['name']), new Connection(Issuer::fromString($record['conn_iss']), $record['conn_client']));
    }
    /**
     * Redeems the kept sign-in of this browser for a registration the other extension holds back.
     *
     * Use case UC-10 F11 (ANF-KERN-145, ANF-WP-512): the other extension creates the account only in a
     * later request, for example after an administrator approved a membership request, in a browser to
     * which the kept sign-in is not bound. The binding keeps the returned record with the other extension's
     * pending registration and hands it to {@see self::linkHeld()} when the account exists. The record names
     * the Tuurio account, the address, the entry point, the pool, the area and the time at which the sign-in
     * was kept, so that holding it back does not extend its period; it holds no token and gives no session.
     * The browser registration is redeemed in one step of the store, like {@see self::link()}.
     * An independent reference binds the returned data to a local logout check until the original
     * deadline. The other extension never receives a provider session identifier.
     *
     * @param ServerRequestInterface $request The request of the form.
     *
     * @return string|null The record, or null if no sign-in is kept for this browser.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function hold(ServerRequestInterface $request): ?string
    {
        $record = $this->redeem($request);
        if ($record === null) {
            return null;
        }
        $tuurioAccount = new TuurioAccountId(Issuer::fromString($record['iss']), $record['sub']);
        $this->audit->record('tuurio-id.form-registration.held', null, null, $tuurioAccount, ['entry' => $record['entry'], 'pool' => $record['pool'], 'area' => $record['area']]);
        $fields = ['f' => self::FORMAT, 'iss' => $record['iss'], 'sub' => $record['sub'], 'email' => $record['email'], 'entry' => $record['entry'], 'pool' => $record['pool'], 'area' => $record['area'], 'at' => $record['at']];
        $remaining = self::SECONDS - ($this->now() - $record['at']);
        if ($remaining <= 0) {
            // Redemption succeeded, but the form expired during the handover.
            return StrictJson::encode($fields);
        }
        $proof = StrictJson::encode(array_filter(['iat' => $record['iat'], 'sid' => $record['sid']], static fn(mixed $value): bool => $value !== null));
        try {
            $held = StrictJson::encode($fields + ['reference' => bin2hex(random_bytes(16))]);
            $this->store->put(self::heldKey($held), $proof, min(self::SECONDS, $remaining));
        } catch (\RuntimeException|\Random\RandomException) {
            // The browser registration has already been consumed. The binding still needs a
            // record for the waiting room, even if a failed write actually reached the store.
            return StrictJson::encode($fields);
        }
        return $held;
    }
    /**
     * Binds the local logout check to the complete registration taken over by the binding.
     *
     * @param string $held The exact registration returned by {@see self::hold()}.
     *
     * @return string The store key, containing only a digest.
     */
    private static function heldKey(string $held): string
    {
        return 'tuurio-id:held-registration:' . hash('sha256', $held);
    }
    /**
     * Links the account the other extension created from a held registration, or leaves it "link
     * pending".
     *
     * The same checks as {@see self::link()}, read fresh; in addition the account must have been created
     * within the period of the kept sign-in ({@see self::SECONDS}), counted from the moment the sign-in was
     * kept and not from the form, otherwise it is "link pending" in the waiting room (ANF-WP-512:
     * "registration begun" must still be valid). No session begins: the request is not the person's.
     *
     * @param string     $held    The record {@see self::hold()} returned.
     * @param AccountRef $account The account the other extension created now.
     *
     * @return FormRegistrationLink Linked without a session, pending, or none for a record that is not one.
     *
     * @throws \RuntimeException If the store or the host fails; the account then stays "link pending".
     */
    public function linkHeld(string $held, AccountRef $account): \TuurioId\Core\AccountLink\Api\FormRegistrationLink
    {
        try {
            $data = StrictJson::decodeObject($held);
            if (StrictJson::requiredInt($data, 'f') !== self::FORMAT) {
                return \TuurioId\Core\AccountLink\Api\FormRegistrationLink::none();
            }
            $record = ['iss' => StrictJson::requiredString($data, 'iss'), 'sub' => StrictJson::requiredString($data, 'sub'), 'email' => StrictJson::requiredString($data, 'email'), 'entry' => StrictJson::requiredString($data, 'entry'), 'pool' => StrictJson::requiredString($data, 'pool'), 'area' => StrictJson::requiredString($data, 'area')];
            $keptAt = StrictJson::requiredInt($data, 'at');
            Issuer::fromString($record['iss']);
        } catch (InvalidInput) {
            return \TuurioId\Core\AccountLink\Api\FormRegistrationLink::none();
        }
        if (preg_match(EntryPointInfo::ID_PATTERN, $record['entry']) !== 1) {
            return \TuurioId\Core\AccountLink\Api\FormRegistrationLink::none();
        }
        $record['at'] = $keptAt;
        $reason = $this->expired($keptAt) ? 'the kept sign-in expired before the other extension created the account' : null;
        if ($reason === null && !isset($data['reference'])) {
            $reason = 'the held registration has no local logout check';
        }
        if ($reason === null) {
            try {
                $proof = StrictJson::decodeObject($this->store->get(self::heldKey($held)) ?? '');
                $record['iat'] = StrictJson::requiredInt($proof, 'iat');
                $record['sid'] = StrictJson::optionalString($proof, 'sid');
            } catch (\RuntimeException) {
                // A failed read and an absent or unreadable local record both need a decision.
                $reason = 'the kept sign-in could not be checked for logout';
            }
        }
        return $this->decide($record, $account, $reason) ? \TuurioId\Core\AccountLink\Api\FormRegistrationLink::linkedWithoutSession() : \TuurioId\Core\AccountLink\Api\FormRegistrationLink::pending();
    }
    /**
     * Links the new account after its checks, or keeps it "link pending" in the waiting room.
     *
     * The account is first unusable for every own sign-in, so that a failure on the way leaves it so
     * (ANF-KERN-142); the link clears that again. The checks of the account against the kept sign-in run
     * before the link and again after it was stored: a change on the way, for example by a callback on the
     * link, removes the own link again and leaves the account pending. With backend
     * access the linked administrators learn of it as of any raise of rights (ANF-KERN-145, ANF-KERN-124).
     *
     * @param array{iss: string, sub: string, email: string, entry: string, pool: string, area: string, at: int, iat?: int, sid?: string|null} $record The kept sign-in.
     * @param AccountRef                                                                             $account The new account.
     * @param string|null                                                                            $reason  A reason against the link found before, or null.
     *
     * @return bool True if linked, false if "link pending".
     *
     * @throws \RuntimeException If the store or the host fails.
     */
    private function decide(array $record, AccountRef $account, ?string $reason): bool
    {
        $tuurioAccount = new TuurioAccountId(Issuer::fromString($record['iss']), $record['sub']);
        $this->states->markLinkPending($account);
        $reason ??= $this->refusal($record, $account);
        $backend = $reason === null && $this->writer->hasBackendAccess($account);
        if ($reason === null) {
            $reason = $this->writer->link($account, $tuurioAccount, LinkWriter::WAY_FORM_REGISTRATION, null, $backend, null, fn(): ?string => $this->refusal($record, $account));
        }
        if ($reason !== null) {
            $this->waitingRoom->enter($tuurioAccount, $record['email'], $record['pool'], $record['area'], \TuurioId\Core\AccountLink\Api\WaitingReason::FormRegistration, $record['entry']);
            $this->audit->record('tuurio-id.form-registration.pending', null, $account, $tuurioAccount, ['reason' => $reason, 'entry' => $record['entry']]);
            return \false;
        }
        $this->states->clearLinkPending($account);
        if ($backend) {
            $this->email->rightsRaised($account, $tuurioAccount, null);
        }
        return \true;
    }
    /**
     * Checks the original deadline for both forms of registration. The store may have started
     * counting its own lifetime later, when the write finished.
     *
     * @param int $keptAt The time the registration began, in Unix seconds.
     *
     * @return bool True once the full registration period has elapsed.
     */
    private function expired(int $keptAt): bool
    {
        return $this->now() - $keptAt >= self::SECONDS;
    }
    /**
     * Returns the current time.
     *
     * @return int Unix time, from the core's clock where one was given.
     */
    private function now(): int
    {
        return $this->clock?->now() ?? time();
    }
    /**
     * Checks the new account against the kept sign-in, read fresh after its creation.
     *
     * @param array{iss: string, sub: string, email: string, entry: string, pool: string, area: string, at: int, iat?: int, sid?: string|null} $record The kept sign-in.
     * @param AccountRef                                                      $account The new account.
     *
     * @return string|null Null if it may be linked now; otherwise why not, for the log.
     *
     * @throws \RuntimeException If the host fails.
     */
    private function refusal(array $record, AccountRef $account): ?string
    {
        if ($account->pool !== $record['pool']) {
            return 'account of another pool';
        }
        $matches = $this->accounts->findByEmail($record['email'], $record['pool']);
        if (count($matches) !== 1 || !$matches[0]->equals($account)) {
            return 'the account is not the only one with the address of the sign-in';
        }
        if (!$this->settings->autoCreate($record['area'], $record['entry'])) {
            return 'the entry point puts new accounts into the waiting room';
        }
        $person = new TuurioAccountId(Issuer::fromString($record['iss']), $record['sub']);
        try {
            if (!isset($record['iat']) || (new LogoutMarks($this->store))->covers($person, $record['sid'] ?? null, $record['iat'])) {
                return 'the kept sign-in is no longer valid';
            }
        } catch (\RuntimeException) {
            return 'the kept sign-in could not be checked for logout';
        }
        if ($this->expired($record['at'])) {
            return 'the kept sign-in expired while linking the account';
        }
        return null;
    }
    /**
     * Reads the kept sign-in of this browser without redeeming it.
     *
     * @param ServerRequestInterface $request The request.
     *
     * @return array{iss: string, sub: string, email: string, entry: string, pool: string, area: string, auth_time: int, iat: int, id_token: string, conn_iss: string, conn_client: string, at: int, sid: string|null, tenant: string|null, name: string|null}|null
     *         The record, or null if none is kept or it is not of this format.
     *
     * @throws \RuntimeException If the store fails.
     */
    private function read(ServerRequestInterface $request): ?array
    {
        $binding = BrowserBinding::fromRequest($request);
        return $this->parse($binding === null ? null : $this->store->get(self::PREFIX . BrowserBinding::fingerprint($binding)));
    }
    /**
     * Redeems the kept sign-in of this browser: reads and removes it in one step of the store.
     *
     * @param ServerRequestInterface $request The request.
     *
     * @return array{iss: string, sub: string, email: string, entry: string, pool: string, area: string, auth_time: int, iat: int, id_token: string, conn_iss: string, conn_client: string, at: int, sid: string|null, tenant: string|null, name: string|null}|null
     *         The record, or null if none is kept, another request redeemed it or it is not of this format.
     *
     * @throws \RuntimeException If the store fails.
     */
    private function redeem(ServerRequestInterface $request): ?array
    {
        $binding = BrowserBinding::fromRequest($request);
        return $this->parse($binding === null ? null : $this->store->take(self::PREFIX . BrowserBinding::fingerprint($binding)));
    }
    /**
     * Reads a stored record.
     *
     * @param string|null $stored The stored value, or null.
     *
     * @return array{iss: string, sub: string, email: string, entry: string, pool: string, area: string, auth_time: int, iat: int, id_token: string, conn_iss: string, conn_client: string, at: int, sid: string|null, tenant: string|null, name: string|null}|null
     *         The record, or null if there is none or it is not of this format.
     */
    private function parse(?string $stored): ?array
    {
        if ($stored === null) {
            return null;
        }
        try {
            $record = StrictJson::decodeObject($stored);
            if (StrictJson::requiredInt($record, 'f') !== self::FORMAT) {
                return null;
            }
            $keptAt = StrictJson::requiredInt($record, 'at');
            $entry = StrictJson::requiredString($record, 'entry');
            if ($this->expired($keptAt) || preg_match(EntryPointInfo::ID_PATTERN, $entry) !== 1) {
                return null;
            }
            return ['iss' => StrictJson::requiredString($record, 'iss'), 'sub' => StrictJson::requiredString($record, 'sub'), 'email' => StrictJson::requiredString($record, 'email'), 'entry' => $entry, 'pool' => StrictJson::requiredString($record, 'pool'), 'area' => StrictJson::requiredString($record, 'area'), 'auth_time' => StrictJson::requiredInt($record, 'auth_time'), 'iat' => StrictJson::requiredInt($record, 'iat'), 'id_token' => StrictJson::requiredString($record, 'id_token'), 'conn_iss' => StrictJson::requiredString($record, 'conn_iss'), 'conn_client' => StrictJson::requiredString($record, 'conn_client'), 'at' => $keptAt, 'sid' => StrictJson::optionalString($record, 'sid'), 'tenant' => StrictJson::optionalString($record, 'tenant'), 'name' => StrictJson::optionalString($record, 'name')];
        } catch (InvalidInput) {
            return null;
        }
    }
}
