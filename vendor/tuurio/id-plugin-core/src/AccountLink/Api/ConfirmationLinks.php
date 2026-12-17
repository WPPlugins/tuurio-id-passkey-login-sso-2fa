<?php

/**
 * Confirmation links: an existing website account is linked only after its stored address confirmed.
 *
 * Use case UC-11 steps 4 to 8, F1, F5, F7. Requirements ANF-KERN-106 (256 random bits from a secure
 * source, only the digest stored, valid once and for 60 minutes, bound to one pair, sent only to the
 * address the website stores, one open request per pair, at most one new link per pair every 5 minutes
 * and 5 per account and day; ANF-KERN-115 (2): reaching the daily limit tells the linked administrators
 * once), ANF-KERN-107 (opening links nothing; confirming is a request of its own;
 * declining ends the request and is logged), ANF-KERN-108 (in another browser a renewed sign-in with the
 * same Tuurio account first), ANF-KERN-109 (checks immediately before storing), ANF-KERN-110 (a change of
 * stored address, backend access, issuer or the setting to link automatically makes the link void, with
 * the reason in the log), ANF-KERN-111, ANF-KERN-119 (no value of a link in the log), ANF-KERN-134
 * (links of a previous issuer are void), ANF-KERN-136 and ANF-KERN-137 (deleted 24 hours after it was
 * sent), ANF-KERN-432 (the value leaves the address bar at once and is bound to the browser on the
 * server; the page sends no origin and loads nothing from elsewhere) and ANF-KERN-428 (the page cannot be
 * embedded).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\AccountLink\Internal\AccountKeys;
use TuurioId\Core\AccountLink\Internal\AuditTrail;
use TuurioId\Core\AccountLink\Internal\LinkRequest;
use TuurioId\Core\AccountLink\Internal\LinkWriter;
use TuurioId\Core\AccountLink\Internal\Pages;
use TuurioId\Core\Binding\Api\AccountProfile;
use TuurioId\Core\Binding\Api\AdminPage;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\Mailer;
use TuurioId\Core\Binding\Api\NamedMail;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Protection\Api\BrowserBinding;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\AddressQuery;
use TuurioId\Core\Shared\Api\Base64Url;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\RandomSource;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\TuurioAccountId;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Sends the link, shows the confirmation page and carries out the answer.
 *
 * The link leads to the binding's confirmation page ({@see SiteContext::confirmationPage()}) with the
 * parameter {@see self::PARAMETER}: the request's key and the random value, joined by a dot. When a
 * request carries that parameter, the binding hands it to {@see self::openLink()}, which keeps the
 * request for this browser on the server and redirects to the page without any value, so the value
 * never stays in the address bar, the history or an origin header (ANF-KERN-432). Without the
 * parameter the binding shows {@see self::page()} with the headers of {@see ConfirmationPage::headers()},
 * sends the form to {@see self::answer()} and, for {@see ConfirmationPage::RENEWED_SIGN_IN}, offers
 * {@see self::renewedSignIn()}. The four-eyes approval uses the same page with a parameter of its own.
 *
 * The confirmation links the account and begins no session. On {@see UserMessage::LinkConfirmed} the
 * binding starts the sign-in through Tuurio at once in the same browser, so that the person ends up
 * signed in (UC-11, result), and shows {@see UserMessage::LinkConfirmedSignedIn} once it returns. The
 * session thus comes from a sign-in of its own, with its checks, a new session ID and Tuurio's
 * session ID for signing out (ANF-KERN-201, ANF-KERN-205), never from the link, which may be up to an
 * hour old.
 *
 * Example:
 *
 * ```php
 * $page = $links->page($request);
 * $message = $links->answer($formSubmission);
 * ```
 */
final class ConfirmationLinks
{
    /**
     * Parameter of the link and hidden field of the form.
     */
    public const PARAMETER = 'tuurio-id-link';
    /**
     * Field with the answer.
     */
    public const CHOICE_FIELD = 'tuurio-id-choice';
    /**
     * Answer: connect.
     */
    public const CONFIRM = 'confirm';
    /**
     * Answer: decline.
     */
    public const DECLINE = 'decline';
    /**
     * Purpose of the form's protection value and of the renewed sign-in.
     */
    public const PURPOSE = 'link_confirmation';
    /**
     * Validity of a link (table "Fristen": 60 minutes).
     */
    public const VALID_SECONDS = 3600;
    /**
     * Earliest new link for the same pair (table "Fristen": 5 minutes).
     */
    public const RESEND_SECONDS = 300;
    /**
     * Most links per website account and day (table "Fristen").
     */
    public const PER_DAY = 5;
    /**
     * When a request is deleted after it was sent (table "Fristen": 24 hours).
     */
    public const DELETE_SECONDS = 86400;
    /**
     * Largest form body.
     */
    public const MAX_BODY_BYTES = 4096;
    /**
     * Prefix of the key under which a browser keeps the request it opened.
     */
    private const OPENED_PREFIX = 'tuurio-id:link-opened:';
    /**
     * Creates the service; the system binding gets it from {@see AccountServices}.
     *
     * @param DurableStore    $store      The binding's durable store.
     * @param AccountProfile  $profiles   Addresses and names of the accounts.
     * @param AccountSettings $settings   The account settings.
     * @param AddressStates   $states     The address states.
     * @param CoreSettings    $core       The connection.
     * @param Mailer          $mailer     The binding's mailer.
     * @param SiteContext     $site       The website.
     * @param FormTokens      $formTokens Protection values of the form.
     * @param RenewedSignIns  $renewed    Renewed sign-ins in another browser.
     * @param LinkWriter      $writer     Stores the link.
     * @param RandomSource    $random     The secure random source.
     * @param AuditTrail      $audit      The log of events.
     * @param Clock           $clock      The clock.
     * @param ShortLivedStore $shortLived Keeps the request a browser opened.
     * @param CoreResponses   $responses  Builder of redirects.
     * @param AdministratorMail $administrators E-mails to the administrators.
     */
    public function __construct(private readonly DurableStore $store, private readonly AccountProfile $profiles, private readonly \TuurioId\Core\AccountLink\Api\AccountSettings $settings, private readonly \TuurioId\Core\AccountLink\Api\AddressStates $states, private readonly CoreSettings $core, private readonly Mailer $mailer, private readonly SiteContext $site, private readonly FormTokens $formTokens, private readonly \TuurioId\Core\AccountLink\Api\RenewedSignIns $renewed, private readonly LinkWriter $writer, private readonly RandomSource $random, private readonly AuditTrail $audit, private readonly Clock $clock, private readonly ShortLivedStore $shortLived, private readonly CoreResponses $responses, private readonly \TuurioId\Core\AccountLink\Api\AdministratorMail $administrators)
    {
    }
    /**
     * Sends a confirmation link for a pair, unless an open one is recent or the daily limit is reached.
     *
     * @param AccountRef             $account       The website account.
     * @param TuurioAccountId        $tuurioAccount The Tuurio account.
     * @param string|null            $tuurioEmail   The address Tuurio reported.
     * @param string                 $area          The area of the sign-in.
     * @param ServerRequestInterface $request       The return request of the sign-in, for its browser.
     *
     * @return bool True if a link was sent or one stands; false if the account has no stored address
     *              or sending failed (ANF-KERN-104 (f)).
     *
     * @throws \RuntimeException If the store fails.
     */
    public function send(AccountRef $account, TuurioAccountId $tuurioAccount, ?string $tuurioEmail, string $area, ServerRequestInterface $request): bool
    {
        $now = $this->clock->now();
        $key = AccountKeys::pair($account, $tuurioAccount);
        $existing = $this->request($key);
        if ($existing !== null && $existing->validUntil > $now && $now - $existing->createdAt < self::RESEND_SECONDS) {
            return \true;
        }
        [$sent, $notified] = $this->sentToday($account, $now);
        if (count($sent) >= self::PER_DAY) {
            $this->audit->record('tuurio-id.link-request.limited', null, $account, $tuurioAccount);
            if (!$notified) {
                // The linked administrators hear of the limit once per account and day (ANF-KERN-115 (2)).
                $this->store->put(AccountKeys::MAILS, AccountKeys::account($account), StrictJson::encode(['sent' => $sent, 'notified' => \true]), max($sent) + self::DELETE_SECONDS);
                $home = $this->site->currentSite()->homeUrl;
                $name = $this->profiles->profile($account)?->label($account->id) ?? $account->id;
                $this->administrators->send(\TuurioId\Core\AccountLink\Api\AdministratorMail::LINKED_ADMINISTRATORS, $area, null, UserMessage::LinkLimitSubject, UserMessage::LinkLimitBody, MailValues::website($home)->with(MessagePlaceholder::AccountName, $name)->with(MessagePlaceholder::Number, (string) self::PER_DAY)->with(MessagePlaceholder::Link, $this->administrators->accountAddress($account) ?: $home)->with(MessagePlaceholder::Link, $this->administrators->pageAddress(AdminPage::WaitingRoom) ?: $home));
            }
            return \true;
        }
        $email = $this->profiles->profile($account)->email ?? null;
        if ($email === null) {
            return \false;
        }
        $token = Base64Url::encode($this->random->bytes(32));
        $binding = BrowserBinding::fromRequest($request);
        $pending = new LinkRequest($account, $tuurioAccount, hash('sha256', $token), $tuurioEmail, $area, $binding === null ? '' : BrowserBinding::fingerprint($binding), $now, $now + self::VALID_SECONDS, $email, $this->writer->hasBackendAccess($account), $this->settings->autoLink($area));
        $this->store->put(AccountKeys::REQUESTS, $key, $pending->encode(), $now + self::DELETE_SECONDS);
        $url = AddressQuery::append($this->site->confirmationPage(), [self::PARAMETER => $key . '.' . $token]);
        try {
            $home = $this->site->currentSite()->homeUrl;
            $accepted = NamedMail::toAccount($this->mailer, $account, UserMessage::LinkRequestSubject, UserMessage::LinkRequestBody, MailValues::website($home)->with(MessagePlaceholder::ConfirmationAddress, $url));
        } catch (\Throwable) {
            $accepted = \false;
        }
        if (!$accepted) {
            $this->store->delete(AccountKeys::REQUESTS, $key);
            $this->audit->record('tuurio-id.link-request.not-sent', null, $account, $tuurioAccount);
            return \false;
        }
        $sent[] = $now;
        $this->store->put(AccountKeys::MAILS, AccountKeys::account($account), StrictJson::encode(['sent' => $sent, 'notified' => $notified]), $now + self::DELETE_SECONDS);
        $this->audit->record('tuurio-id.link-request.sent', null, $account, $tuurioAccount);
        return \true;
    }
    /**
     * Opens a link from an e-mail: keeps its request for this browser and leaves the value behind.
     *
     * Opening changes nothing about the accounts (ANF-KERN-107 (1)). The value is checked, then only the
     * request's key and the digest of the value are kept on the server under the browser's binding
     * cookie, as long as the link is valid; the answer redirects to the confirmation page without any
     * value (ANF-KERN-432 (1), (2)).
     *
     * @param ServerRequestInterface $request The request of the link, with {@see self::PARAMETER}.
     *
     * @return ResponseInterface The redirect to the confirmation page, with the binding cookie; with the
     *                           message {@see UserMessage::LinkRequestInvalid} for a link that is not
     *                           valid.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function openLink(ServerRequestInterface $request): ResponseInterface
    {
        $page = $this->site->confirmationPage();
        try {
            $value = FormFields::read($request->getUri()->getQuery(), [self::PARAMETER])[self::PARAMETER] ?? null;
        } catch (InvalidInput) {
            $value = null;
        }
        $link = self::linkOf($value);
        $found = $link === null ? null : $this->valid($link[0], hash('sha256', $link[1]));
        if ($link === null || $found === null) {
            return $this->responses->withMessage($page, UserMessage::LinkRequestInvalid);
        }
        $binding = (new BrowserBinding($this->random))->valueFor($request);
        $this->shortLived->put(self::OPENED_PREFIX . BrowserBinding::fingerprint($binding), $link[0] . '.' . $found[0]->tokenDigest, max(1, $found[0]->validUntil - $this->clock->now()));
        return $this->responses->redirect($page, [BrowserBinding::cookieHeader($binding)]);
    }
    /**
     * Builds the confirmation page for the request this browser opened; showing it changes nothing
     * (ANF-KERN-107 (1)).
     *
     * @param ServerRequestInterface $request The request of the page, without any value.
     *
     * @return ConfirmationPage What to show, with {@see ConfirmationPage::headers()}.
     *
     * @throws \RuntimeException If the store or the host fails.
     *
     * @phpstan-impure
     */
    public function page(ServerRequestInterface $request): \TuurioId\Core\AccountLink\Api\ConfirmationPage
    {
        $opened = $this->opened($request);
        $found = $opened === null ? null : $this->valid($opened[0], $opened[1]);
        if ($opened === null || $found === null) {
            return \TuurioId\Core\AccountLink\Api\ConfirmationPage::invalid();
        }
        $pending = $found[0];
        if (!$this->sameBrowserOrRenewed($request, $pending)) {
            return \TuurioId\Core\AccountLink\Api\ConfirmationPage::renewedSignIn();
        }
        $profile = $this->profiles->profile($pending->account);
        return \TuurioId\Core\AccountLink\Api\ConfirmationPage::confirm($this->formTokens->issue($request, self::PURPOSE, $opened[0], self::VALID_SECONDS), $pending->tuurioAccount, $pending->tuurioEmail, $pending->account, $profile?->label('') ?? '', $profile?->email);
    }
    /**
     * Starts the renewed sign-in for a link opened in another browser (ANF-KERN-108).
     *
     * @param ServerRequestInterface $request The request of the confirmation page.
     *
     * @return ResponseInterface The redirect to Tuurio; it returns to the confirmation page.
     */
    public function renewedSignIn(ServerRequestInterface $request): ResponseInterface
    {
        return $this->renewed->start($request, $this->site->confirmationPage(), self::PURPOSE);
    }
    /**
     * Carries out the answer of the confirmation page.
     *
     * @param ServerRequestInterface $request The form submission with the protection value and the
     *                                        answer; the request comes from the browser that opened the
     *                                        link.
     *
     * @return UserMessage The message to show.
     *
     * @throws \RuntimeException If the store or the host fails.
     */
    public function answer(ServerRequestInterface $request): UserMessage
    {
        try {
            $fields = FormFields::fromPost($request, [FormTokens::FIELD, self::CHOICE_FIELD], self::MAX_BODY_BYTES);
        } catch (InvalidInput) {
            return UserMessage::LinkRequestInvalid;
        }
        $opened = $this->opened($request);
        $issuedFor = $this->formTokens->redeem($request, self::PURPOSE, $fields[FormTokens::FIELD] ?? '');
        if ($opened === null || $issuedFor === null || !hash_equals($issuedFor, $opened[0])) {
            return UserMessage::LinkRequestInvalid;
        }
        $found = $this->valid($opened[0], $opened[1]);
        if ($found === null) {
            return UserMessage::LinkRequestInvalid;
        }
        [$pending, $stored] = $found;
        $choice = $fields[self::CHOICE_FIELD] ?? '';
        if ($choice === self::DECLINE) {
            $this->store->delete(AccountKeys::REQUESTS, $opened[0]);
            $this->forgetOpened($request);
            $this->audit->record('tuurio-id.link-request.declined', null, $pending->account, $pending->tuurioAccount);
            return UserMessage::LinkDeclined;
        }
        if ($choice !== self::CONFIRM) {
            return UserMessage::LinkRequestInvalid;
        }
        if (!$this->sameBrowserOrRenewed($request, $pending)) {
            $this->audit->record('tuurio-id.link-request.refused', null, $pending->account, $pending->tuurioAccount, ['reason' => 'other browser without a renewed sign-in of the same Tuurio account']);
            return UserMessage::LinkRenewedSignInNeeded;
        }
        // The link counts once: of two answers at the same moment only one takes the request.
        if (!$this->store->replace(AccountKeys::REQUESTS, $opened[0], $stored, StrictJson::encode(['used' => $this->clock->now()]), $pending->createdAt + self::DELETE_SECONDS)) {
            return UserMessage::LinkRequestInvalid;
        }
        $this->forgetOpened($request);
        $this->renewed->forget($request, self::PURPOSE);
        // An account that a form registration marked "link pending" while the link was written waits for
        // the administrators: the check runs again after writing (ANF-KERN-145, ANF-KERN-142).
        $refusal = $this->writer->link($pending->account, $pending->tuurioAccount, LinkWriter::WAY_CONFIRMATION_LINK, null, \false, null, fn(): ?string => $this->states->isLinkPending($pending->account) ? 'website account is link pending' : null);
        return $refusal === null ? UserMessage::LinkConfirmed : UserMessage::LinkStateChanged;
    }
    /**
     * Makes every open request of an issuer void, after the tenant domain changed (ANF-KERN-134).
     *
     * @param string $issuer The previous issuer.
     *
     * @return int The number of requests removed.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function voidIssuer(string $issuer): int
    {
        return $this->removeWhere(static fn(LinkRequest $request): bool => $request->tuurioAccount->issuer->equals($issuer));
    }
    /**
     * Removes the open requests of a website account (ANF-KERN-130).
     *
     * @param AccountRef $account The account.
     *
     * @return int The number of requests removed.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function forgetAccount(AccountRef $account): int
    {
        $this->store->delete(AccountKeys::MAILS, AccountKeys::account($account));
        return $this->removeWhere(static fn(LinkRequest $request): bool => $request->account->equals($account));
    }
    /**
     * Removes the requests that match a condition.
     *
     * @param \Closure(LinkRequest): bool $matches The condition.
     *
     * @return int The number removed.
     */
    private function removeWhere(\Closure $matches): int
    {
        $removed = 0;
        foreach (Pages::entries($this->store, AccountKeys::REQUESTS) as $entry) {
            try {
                $request = LinkRequest::decode($entry->value);
            } catch (InvalidInput) {
                continue;
            }
            if ($matches($request)) {
                $this->store->delete(AccountKeys::REQUESTS, $entry->key);
                $removed++;
            }
        }
        return $removed;
    }
    /**
     * Finds an open request whose value matches and whose state still holds.
     *
     * A request whose state changed is removed, with the reason in the log (ANF-KERN-110).
     *
     * @param string $key    The request's key.
     * @param string $digest SHA-256 digest of the link's value, hexadecimal.
     *
     * @return array{0: LinkRequest, 1: string}|null The request and its stored text, or null.
     */
    private function valid(string $key, string $digest): ?array
    {
        $stored = $this->store->get(AccountKeys::REQUESTS, $key);
        if ($stored === null) {
            return null;
        }
        try {
            $request = LinkRequest::decode($stored->value);
        } catch (InvalidInput) {
            return null;
        }
        if (!hash_equals($request->tokenDigest, $digest) || $request->validUntil <= $this->clock->now()) {
            return null;
        }
        $changed = $this->stateChange($request);
        if ($changed !== null) {
            $this->store->delete(AccountKeys::REQUESTS, $key);
            $this->audit->record('tuurio-id.link-request.void', null, $request->account, $request->tuurioAccount, ['reason' => $changed]);
            return null;
        }
        return [$request, $stored->value];
    }
    /**
     * Compares the state a request relies on with the state now.
     *
     * @param LinkRequest $request The request.
     *
     * @return string|null Null if unchanged; otherwise what changed.
     */
    private function stateChange(LinkRequest $request): ?string
    {
        $email = $this->profiles->profile($request->account)?->email;
        if ($email === null || $request->accountEmail === null || strcasecmp($email, $request->accountEmail) !== 0) {
            return 'stored address of the website account changed';
        }
        if ($this->writer->hasBackendAccess($request->account) !== $request->backendAccess) {
            return 'backend access of the website account changed';
        }
        $connection = $this->core->connection();
        if ($connection === null || !$connection->issuer->equals($request->tuurioAccount->issuer->value)) {
            return 'issuer changed';
        }
        if ($this->settings->autoLink($request->area) !== $request->autoLink) {
            return 'setting to link automatically changed';
        }
        if ($this->states->isUnverified($request->account)) {
            return 'website account is address unchecked';
        }
        if ($this->states->isLinkPending($request->account)) {
            return 'website account is link pending';
        }
        return null;
    }
    /**
     * Tells whether the answer comes from the sign-in's browser, or follows a renewed sign-in of the
     * same Tuurio account (ANF-KERN-108).
     *
     * @param ServerRequestInterface $request The request.
     * @param LinkRequest            $pending The request.
     *
     * @return bool True if so.
     */
    private function sameBrowserOrRenewed(ServerRequestInterface $request, LinkRequest $pending): bool
    {
        if ($pending->browser !== '' && BrowserBinding::matches($request, $pending->browser)) {
            return \true;
        }
        $proof = $this->renewed->proof($request, self::PURPOSE);
        return $proof !== null && $proof->tuurioAccount->equals($pending->tuurioAccount);
    }
    /**
     * Returns the times of the links sent to an account in the last day, and whether the administrators
     * were told of the limit.
     *
     * @param AccountRef $account The account.
     * @param int        $now     The time now.
     *
     * @return array{0: list<int>, 1: bool} The times and the flag.
     */
    private function sentToday(AccountRef $account, int $now): array
    {
        $stored = $this->store->get(AccountKeys::MAILS, AccountKeys::account($account));
        if ($stored === null) {
            return [[], \false];
        }
        try {
            $record = StrictJson::decodeObject($stored->value);
        } catch (InvalidInput) {
            return [[], \false];
        }
        $sent = $record['sent'] ?? [];
        return [is_array($sent) ? array_values(array_filter($sent, static fn(mixed $at): bool => is_int($at) && $at > $now - self::DELETE_SECONDS)) : [], ($record['notified'] ?? \false) === \true];
    }
    /**
     * Returns the request the browser opened.
     *
     * @param ServerRequestInterface $request The browser's request.
     *
     * @return array{0: string, 1: string}|null The request's key and the digest of its value, or null.
     */
    private function opened(ServerRequestInterface $request): ?array
    {
        $binding = BrowserBinding::fromRequest($request);
        $stored = $binding === null ? null : $this->shortLived->get(self::OPENED_PREFIX . BrowserBinding::fingerprint($binding));
        if ($stored === null || preg_match('/^([0-9a-f]{64})\.([0-9a-f]{64})$/D', $stored, $parts) !== 1) {
            return null;
        }
        return [$parts[1], $parts[2]];
    }
    /**
     * Forgets the request the browser opened, once it is answered.
     *
     * @param ServerRequestInterface $request The browser's request.
     */
    private function forgetOpened(ServerRequestInterface $request): void
    {
        $binding = BrowserBinding::fromRequest($request);
        if ($binding !== null) {
            $this->shortLived->delete(self::OPENED_PREFIX . BrowserBinding::fingerprint($binding));
        }
    }
    /**
     * Reads a request.
     *
     * @param string $key The key.
     *
     * @return LinkRequest|null The request, or null if none is readable.
     */
    private function request(string $key): ?LinkRequest
    {
        $stored = $this->store->get(AccountKeys::REQUESTS, $key);
        if ($stored === null) {
            return null;
        }
        try {
            return LinkRequest::decode($stored->value);
        } catch (InvalidInput) {
            return null;
        }
    }
    /**
     * Splits the link's value into key and random value.
     *
     * @param mixed $value The parameter or field.
     *
     * @return array{0: string, 1: string}|null Key and value, or null if the form does not match.
     */
    private static function linkOf(mixed $value): ?array
    {
        if (!is_string($value) || preg_match('/^([0-9a-f]{64})\.([A-Za-z0-9_-]{43})$/D', $value, $parts) !== 1) {
            return null;
        }
        return [$parts[1], $parts[2]];
    }
}
