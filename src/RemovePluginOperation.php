<?php

/**
 * Removing every piece of the plugin's data through its own page, as the critical operation
 * `remove_plugin`.
 *
 * Use case UC-05, steps 3, 5 and 6 (with UC-15 and UC-25 for the renewed sign-in and the four-eyes
 * approval). Requirements ANF-KERN-422 (removing the plugin is a critical operation; an operation of
 * the host is bound like the core's own ones), ANF-KERN-421 (renewed sign-in when the last Tuurio
 * sign-in is older than 5 minutes; an account without a link runs no critical operation),
 * ANF-KERN-423 (four-eyes approval where switched on; executed exactly as requested after the state
 * was compared again), ANF-KERN-136 (the state checked immediately before the effect), ANF-KERN-140 (2)
 * (only administrators of the whole installation), ANF-KERN-628 (1), (2) (the lock query; the acting
 * administrator is never locked), ANF-KERN-629 (lock query, end of every session through Tuurio,
 * deletion; at the end the notice that the website stays registered at Tuurio, with the address of the
 * tenant's administration, ANF-KERN-505), ANF-KERN-433 and ANF-WP-407 (3).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\CriticalOperation;
use TuurioId\Core\Protection\Api\CriticalOperationHandler;
use TuurioId\Core\Protection\Api\CriticalOperationRegistry;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Protection\Api\OperationActors;
use TuurioId\Core\Protection\Api\OperationRequest;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\RemovalOutcome;
use TuurioId\Core\Settings\Api\SwitchOff;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Admin\Html;
/**
 * The binding's handler of {@see CriticalOperation::RemovePlugin}: asks for the removal through the
 * core's critical operations and runs {@see SwitchOff::remove()} only once their checks passed.
 *
 * How it runs. The form "Remove all data of the plugin" on the plugin's page carries the core's
 * protection value {@see \TuurioId\Core\Settings\Api\SwitchOffPage::$removeToken}, the fingerprint of
 * the lock list and the accounts the administrator keeps unlocked. {@see self::ask()} checks that form
 * (protection value of this session, list unchanged) and hands an {@see OperationRequest} with the
 * requester and their choice to {@see \TuurioId\Core\Protection\Api\CriticalOperations::begin()}; nothing
 * is removed there. The core keeps the request across the renewed sign-in at Tuurio and, where switched
 * on, the approval of a second administrator or the confirmation link, compares {@see self::state()}
 * again and then calls {@see self::execute()} exactly once: in the same request if the last sign-in is
 * fresh, otherwise on the return from Tuurio, on the approval or on the confirmation. Only there
 * {@see SwitchOff::remove()} runs, which locks the chosen accounts, ends every session through Tuurio
 * and deletes the data, in this order (ANF-KERN-629). The end of the sessions includes the final check
 * of WordPress's own sessions ({@see SessionsLeft}), as on deactivation and on `uninstall.php`: while a
 * marked session is left there, or "none left" cannot be confirmed, the core deletes nothing and
 * {@see self::execute()} fails, so the page never shows the final notice and the log entry about the
 * sessions left stays (ANF-KERN-204, ANF-KERN-142).
 *
 * Why it builds the removal form itself. {@see SwitchOff::remove()} takes a form submission with a
 * protection value issued for the current session, but {@see CriticalOperationHandler::execute()}
 * receives no request: after the renewed sign-in the session has a new identifier (ANF-KERN-201), and
 * after an approval the session is the approver's. The browser's form was checked by {@see self::ask()}
 * (WordPress's nonce, the capability and the core's protection value of this session), and the core
 * carries that request, bound to the session and the account, through its checks. `execute()` therefore
 * issues a fresh protection value for the session that runs the operation and redeems it at once in a
 * form it builds from the request: that value proves nothing new, while every other check of
 * {@see SwitchOff::remove()} keeps its meaning (an administrator of the installation acts; the lock
 * list is the same as now, checked immediately before the effect). The core offers no other way: a
 * method that runs the removal from an {@see OperationRequest} and {@see OperationActors}, or
 * {@see SwitchOff} as its own handler, would make this unnecessary.
 *
 * Who is locked. The lock list is the one {@see SwitchOff} offers (every linked account and every
 * account with an unchecked address, without the acting one; empty on a single site, which has no lock
 * that lasts without the plugin). The requester's choice is kept by account. When an approver runs the
 * operation, the list is the approver's, the requester stays unlocked as they asked for themselves, and the
 * approver is never locked, because the acting administrator must not be (ANF-KERN-628).
 *
 * What remains afterwards. Every session through Tuurio has ended, the acting administrator's as
 * well, so they sign in again with the website's own sign-in. The plugin stays installed and active: on
 * the next request WordPress loads it as after a new installation, with empty tables and without
 * settings. The answer leads to the plugin's page with the outcome in its address, signed with a key of
 * WordPress, because nothing of the plugin's data is left to carry it (ANF-KERN-629 (3)).
 *
 * Limit. WordPress's own "Delete" of an inactive plugin runs only `uninstall.php`; no code of the plugin
 * runs before it, so no renewed sign-in and no approval can be asked for there. That way deletes the
 * data without the checks of a critical operation ({@see PluginLifecycle::uninstall()}, ANF-WP-407 (3)).
 */
final class RemovePluginOperation implements CriticalOperationHandler
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    /**
     * The form's name; the action of the form is {@see Admin\Forms::ACTION_PREFIX} followed by it.
     */
    public const FORM = 'remove_plugin';
    /**
     * Parameter of the page's address that carries the outcome of a removal.
     */
    public const OUTCOME_PARAMETER = 'tuurio-id-removed';
    /**
     * Parameter of the page's address with the signature of the outcome.
     */
    public const CHECK_PARAMETER = 'tuurio-id-removed-check';
    /**
     * How long the outcome in an address is shown: one hour (enough to sign in again).
     */
    public const OUTCOME_SECONDS = 3600;
    /**
     * Validity of the protection value the operation issues and redeems at once.
     */
    private const FORM_SECONDS = 60;
    /**
     * Links read per page; the same as the core's list.
     */
    private const PAGE = 200;
    /**
     * Most payload fields with kept accounts; the request holds at most 32 fields.
     */
    private const KEEP_FIELDS = 27;
    /**
     * Longest name of the sign-in service kept in the request, in bytes.
     */
    private const SERVICE_BYTES = 200;
    /**
     * The outcome of the removal that ran in this request, if one ran.
     *
     * @var RemovalOutcome|null
     */
    private static ?RemovalOutcome $outcome = null;
    /**
     * The name of the sign-in service of the removal that ran in this request.
     *
     * @var string
     */
    private static string $service = '';
    /**
     * The suppression of database errors before a removal turned it on, or null.
     *
     * @var bool|null
     */
    private static ?bool $errors_before = null;
    /**
     * Creates the handler.
     *
     * @param CoreServices $core The core's services; read when the operation runs, because the
     *                           register is filled before every service exists.
     */
    private function __construct(private readonly \TuurioId\WordPress\CoreServices $core)
    {
    }
    /**
     * Registers the handler of {@see CriticalOperation::RemovePlugin}; called once while the core's
     * services are built, before any request is handled (ANF-KERN-422).
     *
     * @param CriticalOperationRegistry $registry The register of critical operations.
     * @param CoreServices              $core     The services being built.
     *
     * @throws \LogicException If the operation has a handler already.
     */
    public static function register_in(CriticalOperationRegistry $registry, \TuurioId\WordPress\CoreServices $core): void
    {
        $registry->registerCore(CriticalOperation::RemovePlugin, new self($core));
    }
    /**
     * Checks the form "Remove all data of the plugin" and asks the core for the critical operation.
     *
     * The caller has checked WordPress's nonce and that the account administers the whole installation
     * (ANF-WP-106). Nothing is removed here.
     *
     * @param CoreServices           $core The core's services.
     * @param ServerRequestInterface $form The form as sent.
     * @param string                 $page The plugin's page the answer leads to.
     *
     * @return ResponseInterface The core's answer: the redirect to Tuurio for the renewed sign-in, or to
     *                           the page with the outcome or why nothing was done.
     */
    public static function ask(\TuurioId\WordPress\CoreServices $core, ServerRequestInterface $form, string $page): ResponseInterface
    {
        try {
            $current = $core->parts->sessions->current();
            if (null === $current) {
                return $core->responses->withMessage($page, UserMessage::SetupExpired);
            }
            $list = self::lock_list($core, $current->account);
            $names = array(FormTokens::FIELD, SwitchOff::LIST_FIELD);
            foreach (array_keys($list) as $index) {
                $names[] = SwitchOff::keepField($index);
            }
            $fields = FormFields::fromPost($form, $names, 8192 + 32 * count($list));
            $issued = $core->form_tokens->redeem($form, SwitchOff::PURPOSE_REMOVE, $fields[FormTokens::FIELD] ?? '');
            if (null === $issued || !hash_equals($issued, $current->id)) {
                return $core->responses->withMessage($page, UserMessage::SetupExpired);
            }
            $fingerprint = self::fingerprint($list);
            if (!hash_equals($fingerprint, $fields[SwitchOff::LIST_FIELD] ?? '')) {
                return $core->responses->withMessage($page, UserMessage::SwitchOffListChanged);
            }
            $kept = array();
            foreach (array_keys($list) as $index) {
                if (SwitchOff::KEEP_YES === ($fields[SwitchOff::keepField($index)] ?? '')) {
                    $kept[] = $index;
                }
            }
            $service = Html::service($core);
            $request = new OperationRequest(CriticalOperation::RemovePlugin->value, 'plugin', self::payload($current->account, $fingerprint, $kept, $service), UserMessage::RemovedStillAtTuurio);
            $admin = CoreSettings::tenantAdminUrlIn($core->settings->snapshot());
            return $core->critical->begin($form, $request, self::outcome_address($page, $admin, $service));
        } catch (InvalidInput) {
            // Not a form of this shape, or more kept accounts than one request holds.
            return $core->responses->withMessage($page, UserMessage::SetupExpired);
        } catch (\RuntimeException $failure) {
            $core->log->error('tuurio-id.wp.removal-not-asked', array('error' => $failure::class));
            return $core->responses->withMessage($page, UserMessage::CriticalOperationFailed);
        }
    }
    /**
     * {@inheritDoc}
     *
     * The removal relies on the requester's lock list (an account linked meanwhile must not stay
     * unlocked unasked), on the address of the tenant's administration that the final notice names,
     * and on the connection, which is gone once the data are deleted, so a second run finds another
     * state. The answer does not depend on who runs the operation.
     *
     * @param OperationRequest $request The request.
     *
     * @return string SHA-256 of these values.
     *
     * @throws \RuntimeException If the links or the settings cannot be read.
     */
    public function state(OperationRequest $request): string
    {
        $requester = self::requester($request);
        if (null === $requester) {
            return hash('sha256', 'no requester');
        }
        $stored = $this->core->settings->snapshot();
        return hash('sha256', implode("\n", array(self::fingerprint(self::lock_list($this->core, $requester)), (string) CoreSettings::tenantAdminUrlIn($stored), (string) CoreSettings::connectionIn($stored)?->issuer->value)));
    }
    /**
     * {@inheritDoc}
     *
     * Runs {@see SwitchOff::remove()} through a form built for the session that runs the operation (see
     * the class description). After the removal, errors of the database stay suppressed for the rest
     * of the request: the core still logs into the plugin's tables, which no longer exist.
     *
     * @param OperationRequest $request       The request, unchanged since it was asked for.
     * @param OperationActors  $actors        The requester and, after an approval, the approver.
     * @param string           $expected_state The state when it was asked for.
     *
     * @return bool True if every piece of data was removed; false if the state or the lock list
     *              differs and nothing changed.
     *
     * @throws \RuntimeException If no administrator's session runs the operation, an account could not
     *                           be locked, or the data could not be removed completely.
     */
    public function execute(OperationRequest $request, OperationActors $actors, string $expected_state): bool
    {
        global $wpdb;
        $requester = self::requester($request);
        if (null === $requester || !$requester->equals($actors->requester) || !hash_equals($expected_state, $this->state($request))) {
            return \false;
        }
        $core = $this->core;
        // The kept places are positions in the list the requester saw: they are read only against that
        // very list, checked by its fingerprint, never against one that changed after the form was
        // checked (ANF-KERN-136).
        $shown = self::lock_list($core, $requester);
        if (!hash_equals((string) ($request->payload['list'] ?? ''), self::fingerprint($shown))) {
            return \false;
        }
        $current = $core->parts->sessions->current();
        if (null === $current) {
            throw new \RuntimeException('Removing the plugin data needs the session of an administrator');
        }
        $page = \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SWITCH_OFF);
        $form = self::removal_form($core, $current->id, self::fields($core, $request, $requester, $shown, $current->account), $page);
        $previous = $wpdb->suppress_errors(\true);
        $outcome = $core->switch_off->remove($form, $page);
        if (!$outcome->removed) {
            $wpdb->suppress_errors($previous);
            $message = self::message_of($outcome->refusal);
            if (UserMessage::SwitchOffListChanged === $message) {
                return \false;
            }
            throw new \RuntimeException('The plugin data were not removed: ' . esc_html(null === $message ? 'unknown' : $message->value));
        }
        self::$errors_before ??= $previous;
        self::$outcome = $outcome;
        self::$service = $request->payload['service'] ?? '';
        return \true;
    }
    /**
     * Returns the outcome of the removal that ran in this request.
     *
     * @return RemovalOutcome|null The outcome, or null if no removal ran.
     */
    public static function outcome(): ?RemovalOutcome
    {
        return self::$outcome;
    }
    /**
     * Leads an answer to the plugin's page with the outcome, if the removal ran in this request.
     *
     * The answer of an approval or of a confirmation link names only that the operation was done;
     * whoever sends it can lead it here, so that the final notice with the address of the tenant's
     * administration is shown (ANF-KERN-629 (3)).
     *
     * @param CoreServices      $core     The core's services.
     * @param ResponseInterface $response The core's answer.
     *
     * @return ResponseInterface The redirect to the page with the outcome, or the answer unchanged.
     */
    public static function lead_to_outcome(\TuurioId\WordPress\CoreServices $core, ResponseInterface $response): ResponseInterface
    {
        $outcome = self::$outcome;
        if (null === $outcome || !$outcome->removed) {
            return $response;
        }
        $page = self::outcome_address(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SWITCH_OFF), $outcome->adminUrl, self::$service);
        return $core->responses->withMessage($page, UserMessage::CriticalOperationDone);
    }
    /**
     * Reads the outcome of a removal from the address of the current page.
     *
     * Shown only after the core's answer {@see UserMessage::CriticalOperationDone}, with a valid
     * signature and for {@see self::OUTCOME_SECONDS}; a forged or changed address shows nothing.
     *
     * @param UserMessage|null $message The message of the address.
     *
     * @return array{service: string, admin: string|null}|null The name of the sign-in service and the
     *                                                         address of the tenant's administration,
     *                                                         or null.
     */
    public static function outcome_from_address(?UserMessage $message): ?array
    {
        if (UserMessage::CriticalOperationDone !== $message) {
            return null;
        }
        $value = Html::requested_text(self::OUTCOME_PARAMETER);
        $check = Html::requested_text(self::CHECK_PARAMETER);
        if (1 !== preg_match('/^[A-Za-z0-9_-]{1,2000}$/D', $value) || !hash_equals(self::signature($value), $check)) {
            return null;
        }
        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- The signed outcome in the address, as Base64url.
        $decoded = json_decode((string) base64_decode(strtr($value, '-_', '+/'), \true), \true);
        if (!is_array($decoded) || !is_int($decoded['at'] ?? null) || !is_string($decoded['service'] ?? null)) {
            return null;
        }
        $age = time() - $decoded['at'];
        $admin = $decoded['admin'] ?? null;
        if ($age < -60 || $age > self::OUTCOME_SECONDS || null !== $admin && !is_string($admin)) {
            return null;
        }
        return array('service' => $decoded['service'], 'admin' => $admin);
    }
    /**
     * Forgets the outcome of this request and lets the database report errors as before; for tests,
     * which run several requests in one process.
     */
    public static function reset(): void
    {
        global $wpdb;
        if (null !== self::$errors_before) {
            $wpdb->suppress_errors(self::$errors_before);
        }
        self::$errors_before = null;
        self::$outcome = null;
        self::$service = '';
    }
    /**
     * Lists the accounts the removal offers for the lock, as {@see SwitchOff} offers them.
     *
     * The same accounts in the same order as the core's list, so the fingerprints agree: every linked
     * account but the acting one in the order of the links, then every account in the state "address
     * unchecked" or "address reconciliation open" not listed yet; empty without a lock that lasts
     * (ANF-KERN-628 (1), (4)).
     *
     * @param CoreServices $core  The core's services.
     * @param AccountRef   $actor The acting administrator, never in the list.
     *
     * @return list<AccountRef> The accounts.
     *
     * @throws \RuntimeException If the links cannot be listed.
     */
    public static function lock_list(\TuurioId\WordPress\CoreServices $core, AccountRef $actor): array
    {
        if (!$core->parts->locks->hostHasLock()) {
            return array();
        }
        $found = array();
        $after = null;
        do {
            $batch = $core->parts->link_store->listLinks($after, self::PAGE);
            $full = self::PAGE === count($batch);
            foreach ($batch as $record) {
                $after = $record->account;
                if (!$record->account->equals($actor)) {
                    $found[] = $record->account;
                }
            }
        } while ($full);
        $keys = array_fill_keys(array_map(self::key(...), $found), \true);
        foreach ($core->accounts->states->accounts() as $account) {
            if (!$account->equals($actor) && !isset($keys[self::key($account)])) {
                $keys[self::key($account)] = \true;
                $found[] = $account;
            }
        }
        return $found;
    }
    /**
     * Returns the fingerprint of a lock list, as {@see SwitchOff} computes it.
     *
     * @param array<int, AccountRef> $accounts The list.
     *
     * @return string SHA-256 of the accounts in order.
     */
    public static function fingerprint(array $accounts): string
    {
        return hash('sha256', implode("\n", array_map(self::key(...), $accounts)));
    }
    /**
     * Cuts a UTF-8 text to at most a number of bytes without splitting a character.
     *
     * Without `mbstring`: WordPress does not require the extension, and the removal must work without
     * it (UC-05). A cut that ends inside a character drops that character's leading
     * bytes, at most three.
     *
     * @param string $text  The text, UTF-8.
     * @param int    $bytes The largest length in bytes.
     *
     * @return string The text, or its longest beginning of whole characters within the length.
     */
    public static function cut_to_bytes(string $text, int $bytes): string
    {
        $cut = substr($text, 0, max(0, $bytes));
        $dropped = 0;
        while ($dropped < 3 && '' !== $cut && 1 !== preg_match('//u', $cut)) {
            $cut = substr($cut, 0, -1);
            ++$dropped;
        }
        return $cut;
    }
    /**
     * Builds the payload of the request: the requester, the list as shown, the kept places and the
     * name of the sign-in service for the final notice.
     *
     * @param AccountRef $requester   The requester.
     * @param string     $fingerprint The fingerprint of the list shown to them.
     * @param int[]      $kept        The places of the list they keep unlocked.
     * @param string     $service     The name of the sign-in service.
     *
     * @return array<string, string> The fields.
     *
     * @throws InvalidInput If the kept places do not fit into one request.
     */
    private static function payload(AccountRef $requester, string $fingerprint, array $kept, string $service): array
    {
        $payload = array('pool' => $requester->pool, 'account' => $requester->id, 'list' => $fingerprint, 'service' => self::cut_to_bytes($service, self::SERVICE_BYTES));
        $chunk = '';
        $chunks = array();
        foreach ($kept as $index) {
            $part = (string) $index;
            if ('' !== $chunk && strlen($chunk) + 1 + strlen($part) > OperationRequest::MAX_VALUE_BYTES) {
                $chunks[] = $chunk;
                $chunk = '';
            }
            $chunk .= ('' === $chunk ? '' : ',') . $part;
        }
        if ('' !== $chunk) {
            $chunks[] = $chunk;
        }
        if (count($chunks) > self::KEEP_FIELDS) {
            throw new InvalidInput('Too many accounts kept unlocked for one request');
        }
        foreach ($chunks as $number => $text) {
            $payload['keep_' . $number] = $text;
        }
        return $payload;
    }
    /**
     * Reads the requester from the request.
     *
     * @param OperationRequest $request The request.
     *
     * @return AccountRef|null The requester, or null if the payload names none.
     */
    private static function requester(OperationRequest $request): ?AccountRef
    {
        try {
            return new AccountRef($request->payload['account'] ?? '', $request->payload['pool'] ?? '');
        } catch (InvalidInput) {
            return null;
        }
    }
    /**
     * Builds the fields of the removal form for the account that runs the operation.
     *
     * The requester's kept places are turned into accounts of their list, which equals the list when
     * they asked because {@see self::execute()} compared its fingerprint; in the runner's list every one
     * of these accounts and the requester themselves are kept unlocked. The runner is never in their own
     * list.
     *
     * @param CoreServices     $core      The core's services.
     * @param OperationRequest $request   The request.
     * @param AccountRef       $requester The requester.
     * @param AccountRef[]     $shown     The list the requester saw, checked against its fingerprint
     *                                    right before; the kept places are read against it only.
     * @param AccountRef       $runner    The account whose session runs the operation.
     *
     * @return array<string, string> The list's fingerprint and the fields that keep accounts unlocked.
     *
     * @throws \RuntimeException If the links cannot be listed.
     */
    private static function fields(\TuurioId\WordPress\CoreServices $core, OperationRequest $request, AccountRef $requester, array $shown, AccountRef $runner): array
    {
        $requested = $shown;
        $kept = array(self::key($requester) => \true);
        foreach ($request->payload as $name => $value) {
            if (!str_starts_with($name, 'keep_')) {
                continue;
            }
            foreach (explode(',', $value) as $place) {
                if (1 === preg_match('/^[0-9]{1,9}$/D', $place) && isset($requested[(int) $place])) {
                    $kept[self::key($requested[(int) $place])] = \true;
                }
            }
        }
        $list = self::lock_list($core, $runner);
        $fields = array(SwitchOff::LIST_FIELD => self::fingerprint($list));
        foreach ($list as $index => $account) {
            if (isset($kept[self::key($account)])) {
                $fields[SwitchOff::keepField($index)] = SwitchOff::KEEP_YES;
            }
        }
        return $fields;
    }
    /**
     * Builds the submission of the removal form for the current session, with a fresh protection value
     * bound to the browser of this request.
     *
     * @param CoreServices          $core    The core's services.
     * @param string                $session The identifier of the current session.
     * @param array<string, string> $fields  The fields of the form.
     * @param string                $page    The plugin's page.
     *
     * @return ServerRequestInterface The submission.
     *
     * @throws \RuntimeException If the protection value cannot be stored.
     */
    private static function removal_form(\TuurioId\WordPress\CoreServices $core, string $session, array $fields, string $page): ServerRequestInterface
    {
        $browser = \TuurioId\WordPress\Request::from_globals($page);
        $token = $core->form_tokens->issue($browser, SwitchOff::PURPOSE_REMOVE, $session, self::FORM_SECONDS);
        $fields[FormTokens::FIELD] = $token->value;
        $cookies = Html::same_browser($browser, array($token->bindingCookie))->getCookieParams();
        $cookie_values = array();
        foreach ($cookies as $name => $value) {
            if (is_string($value)) {
                $cookie_values[(string) $name] = $value;
            }
        }
        return \TuurioId\WordPress\Request::build('POST', $page, 'application/x-www-form-urlencoded', $cookie_values, http_build_query($fields, '', '&'));
    }
    /**
     * Returns the message a refusal of the core leads to.
     *
     * @param ResponseInterface|null $refusal The redirect.
     *
     * @return UserMessage|null The message, or null.
     */
    private static function message_of(?ResponseInterface $refusal): ?UserMessage
    {
        if (null === $refusal) {
            return null;
        }
        $query = array();
        parse_str((string) wp_parse_url($refusal->getHeaderLine('Location'), \PHP_URL_QUERY), $query);
        $key = $query[CoreResponses::MESSAGE_PARAMETER] ?? '';
        return is_string($key) ? UserMessage::tryFrom($key) : null;
    }
    /**
     * Returns the plugin's page with the outcome of a removal in its address, signed.
     *
     * @param string      $page    The plugin's page.
     * @param string|null $admin   The address of the tenant's administration, if Tuurio named one.
     * @param string      $service The name of the sign-in service.
     *
     * @return string The address.
     */
    private static function outcome_address(string $page, ?string $admin, string $service): string
    {
        // phpcs:disable WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- The outcome as text in an address.
        $value = rtrim(strtr(base64_encode((string) wp_json_encode(array('admin' => $admin, 'service' => $service, 'at' => time()), \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE)), '+/', '-_'), '=');
        // phpcs:enable WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
        return add_query_arg(array(self::OUTCOME_PARAMETER => $value, self::CHECK_PARAMETER => self::signature($value)), $page);
    }
    /**
     * Signs the outcome in an address with a secret key of WordPress, not of the plugin.
     *
     * @param string $value The outcome as written in the address.
     *
     * @return string HMAC-SHA-256 in hexadecimal.
     */
    private static function signature(string $value): string
    {
        return hash_hmac('sha256', 'tuurio-id-removed|' . $value, wp_salt('auth'));
    }
    /**
     * Returns the key of an account.
     *
     * @param AccountRef $account The account.
     *
     * @return string `pool|id`.
     */
    private static function key(AccountRef $account): string
    {
        return $account->pool . '|' . $account->id;
    }
    // phpcs:enable
}
