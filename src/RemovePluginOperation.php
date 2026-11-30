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
use TuurioId\Core\Protection\Api\CriticalOperation;
use TuurioId\Core\Protection\Api\CriticalOperationHandler;
use TuurioId\Core\Protection\Api\CriticalOperationRegistry;
use TuurioId\Core\Protection\Api\OperationActors;
use TuurioId\Core\Protection\Api\OperationRequest;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\PluginRemoval;
use TuurioId\Core\Settings\Api\RemovalOutcome;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Admin\Html;
/**
 * The binding's part of {@see CriticalOperation::RemovePlugin}: what WordPress adds around the core's
 * handler {@see PluginRemoval}.
 *
 * How it runs. The form "Remove all data of the plugin" on the plugin's page carries the core's
 * protection value {@see \TuurioId\Core\Settings\Api\SwitchOffPage::$removeToken}, the fingerprint of
 * the lock list and the accounts the administrator keeps unlocked. {@see self::ask()} hands it to
 * {@see PluginRemoval::ask()}, which checks it (protection value of this session, list unchanged,
 * administrator of the installation) and begins the critical operation; nothing is removed there. The
 * core keeps the request across the renewed sign-in at Tuurio and, where switched on, the approval of
 * another connected administrator, compares the state again and then runs the removal exactly once:
 * it locks the chosen accounts, ends every session through Tuurio and deletes the data, in this order
 * (ANF-KERN-629). The end of the sessions includes the final check of WordPress's own sessions
 * ({@see SessionsLeft}), as on deactivation and on `uninstall.php`: while a marked session is left
 * there, or "none left" cannot be confirmed, the core deletes nothing and the operation fails, so the
 * page never shows the final notice and the log entry about the sessions left stays (ANF-KERN-204,
 * ANF-KERN-142).
 *
 * Why a handler of the binding stands in front of the core's. Two things belong to WordPress alone.
 * After the removal the core still logs into the plugin's tables, which no longer exist, so errors of
 * the database are suppressed from the moment the removal starts until the request ends. And nothing
 * of the plugin's data is left to carry the final notice to the next page, so the outcome goes into
 * the address of the plugin's page, signed with a key of WordPress (ANF-KERN-629 (3)). Everything
 * else, who is locked and what is compared before the effect, is the core's rule for every system.
 *
 * What remains afterwards. Every session through Tuurio has ended, the acting administrator's as
 * well, so they sign in again with the website's own sign-in. The plugin stays installed and active: on
 * the next request WordPress loads it as after a new installation, with empty tables and without
 * settings.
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
     * Longest name of the sign-in service written into the address of the outcome, in bytes.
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
     * services are built, before any request is handled (ANF-KERN-422). The core's handler
     * ({@see CoreServices::$plugin_removal}) is read when the operation runs.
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
            $admin = CoreSettings::tenantAdminUrlIn($core->settings->snapshot());
        } catch (\RuntimeException $failure) {
            $core->log->error('tuurio-id.wp.removal-not-asked', array('error' => $failure::class));
            return $core->switch_off->refusal($page, UserMessage::CriticalOperationFailed);
        }
        return $core->plugin_removal->ask($core->critical, $form, $page, self::outcome_address($page, $admin, Html::service($core)));
    }
    /**
     * {@inheritDoc}
     *
     * The core's handler says what the removal relies on: the requester's lock list, the address of the
     * tenant's administration and the connection.
     *
     * @param OperationRequest $request The request.
     *
     * @return string The fingerprint of the state.
     *
     * @throws \RuntimeException If the links or the settings cannot be read.
     */
    public function state(OperationRequest $request): string
    {
        return $this->core->plugin_removal->state($request);
    }
    /**
     * {@inheritDoc}
     *
     * Runs the core's removal. Errors of the database are suppressed while it runs and, after the data
     * are gone, for the rest of the request: the core still logs into the plugin's tables, which no
     * longer exist. If nothing was removed, the database reports errors as before.
     *
     * @param OperationRequest $request        The request, unchanged since it was asked for.
     * @param OperationActors  $actors         The requester and, after an approval, the approver.
     * @param string           $expected_state The state when it was asked for.
     *
     * @return bool True if every piece of data was removed; false if the state or the lock list
     *              differs and nothing changed.
     *
     * @throws \Throwable What the core's removal throws, passed on after the database reports errors
     *                    again: a `RuntimeException` if no administrator of the installation acts, an
     *                    account could not be locked, or the data could not be removed completely.
     */
    public function execute(OperationRequest $request, OperationActors $actors, string $expected_state): bool
    {
        global $wpdb;
        // Read before the data go: afterwards no setting names the sign-in service any more.
        $service = Html::service($this->core);
        $removal = $this->core->plugin_removal;
        $previous = $wpdb->suppress_errors(\true);
        try {
            $removed = $removal->execute($request, $actors, $expected_state);
        } catch (\Throwable $failure) {
            $wpdb->suppress_errors($previous);
            throw $failure;
        }
        $outcome = $removal->outcome();
        if (!$removed || null === $outcome) {
            $wpdb->suppress_errors($previous);
            return \false;
        }
        self::$errors_before ??= $previous;
        self::$outcome = $outcome;
        self::$service = $service;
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
     * The answer of an approval names only that the operation was done;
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
     * Cuts a UTF-8 text to at most a number of bytes without splitting a character.
     *
     * The name of the sign-in service comes from the operator and goes into the address of the outcome;
     * the cut keeps that address short. Without `mbstring`: WordPress does not require the extension, and
     * the removal must work without it (UC-05). A cut that ends inside a character drops that character's leading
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
        $value = rtrim(strtr(base64_encode((string) wp_json_encode(array('admin' => $admin, 'service' => self::cut_to_bytes($service, self::SERVICE_BYTES), 'at' => time()), \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE)), '+/', '-_'), '=');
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
    // phpcs:enable
}
