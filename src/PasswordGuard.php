<?php

/**
 * The guard of WordPress's own ways in: password, "forgot password", application passwords, the keys
 * of WooCommerce's interface, registration and the plugin's own lock of single sites.
 *
 * Use cases UC-12 (step 0), UC-17 (F1), UC-21 (F2), UC-22 (F2) and UC-08. Requirements:
 *
 * - ANF-WP-205 (every check through `authenticate` refuses linked accounts and accounts that are "address
 *   unchecked", and every account while the own password sign-in is off, with the error of a wrong password;
 *   application passwords off for them; existing ones revoked on linking and logged)
 * - ANF-WP-213 (the re-check as the last step of `authenticate`, logged and recorded for the diagnosis)
 * - ANF-WP-206 and ANF-WP-504 ("forgot password" of WordPress and WooCommerce sends no key, only the core's
 *   hint, with the same confirmation; an existing key is refused)
 * - ANF-WP-212 (failed password attempts limited per account and per IP address with the windows of
 *   ANF-KERN-403; the address as ANF-KERN-430 resolves it)
 * - ANF-WP-207 (documented per-account switches of other plugins turned off)
 * - ANF-WP-307 (the own lock of single sites)
 * - ANF-WP-502 (registration with a password refused on the server while the own password sign-in is off)
 * - ANF-WP-505 (keys of WooCommerce's REST API)
 * - ANF-WP-308 (linking ends every other session of the account); ANF-KERN-401, ANF-KERN-402, ANF-KERN-122 and
 *   ANF-KERN-132
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioIdVendor\Nyholm\Psr7\Factory\Psr17Factory;
use TuurioId\Core\AccountLink\Api\ForgottenPassword;
use TuurioId\Core\Protection\Api\ClientIp;
use TuurioId\Core\Protection\Api\RateLimiter;
use TuurioId\Core\Session\Api\SignInPaths;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\SystemClock;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Checks\CallbackOwners;
use TuurioId\WordPress\OtherPlugins\WooCommerce;
use TuurioId\WordPress\OtherPlugins\WooCommerceRegistration;
use TuurioId\WordPress\Pages\Markup;
/**
 * Asks the core for every decision and enforces it at the points WordPress and WooCommerce offer.
 *
 * Whether an account may use the website's own password has one definition, the core's
 * `SignInPaths::mayUsePassword()`: false for a linked account, for an account that
 * is "address unchecked" and for every account while the own password sign-in is off. Each way in
 * asks it when it is used, so credentials issued before an account was linked (application
 * passwords, keys of WooCommerce, links to set a password) stop working at once; revoking them on
 * linking is the clean-up.
 *
 * Every way in beside the sign-in page with a credential of the account's own (an application
 * password, a key of WooCommerce, a key to set a password, a documented way of another plugin) asks
 * one stricter definition, {@see self::may_use_own_credentials()}: the core's answer and, in addition,
 * that the website has not locked the account (ANF-WP-307, ANF-WP-306, ANF-KERN-132). These ways do
 * not pass `authenticate`, where the sign-in page refuses a locked account, so the lock is part of
 * their one decision. It is asked at each use, and nothing is revoked on locking: the credentials
 * stop working while the account is locked and work again once it is unlocked.
 *
 * The refusal sits in three places of the password check: `check_password` makes
 * WordPress's own check fail for the account's own password, so WordPress itself answers exactly as
 * for a wrong password and with the same work; {@see self::refuse()} at {@see self::REFUSE_PRIORITY}
 * refuses a result another way produced before it; {@see self::recheck()} at
 * {@see self::RECHECK_PRIORITY} reads the final result and refuses again what a later plugin let
 * through, and records that for the diagnosis. The emergency access never passes through
 * `authenticate`: it opens its session through the core directly. So no exception is needed here, and
 * none is made, because one would let a password sign-in in the browser of an emergency session
 * outlast the emergency period.
 *
 * A failing decision refuses: an error of the core's storage refuses the password,
 * the application password, the key and the registration, and sends no e-mail.
 *
 * Names of WooCommerce, checked in WooCommerce 11.2.1: `lostpassword_post` and `allow_password_reset`
 * in `WC_Shortcode_My_Account::retrieve_password()` (includes/shortcodes/class-wc-shortcode-my-account.php:364
 * and :383), the field `wc_reset_password` and the confirmation `reset-link-sent=true` of
 * `WC_Form_Handler::process_lost_password()` (includes/class-wc-form-handler.php:1275 and :1286),
 * `validate_password_reset` (same file :1331), `woocommerce_process_registration_errors` (same file
 * :1362), `woocommerce_registration_errors` in `wc_create_new_customer()` (includes/wc-user-functions.php:134),
 * the key check on `determine_current_user` at 15 and on `rest_authentication_errors`
 * (includes/class-wc-rest-authentication.php:57 to :59; keys read from `consumer_key`, Basic
 * authentication and OAuth 1.0a, :357 to :400 and :460; looked up by `wc_api_hash()` in the table
 * `woocommerce_api_keys`, :730), keys of the form `ck_` and 40 hexadecimal characters
 * (includes/class-wc-ajax.php:3037, includes/wc-core-functions.php:1286), the action
 * `wp_ajax_woocommerce_update_api_key` with its nonce `update-api-key` and field `user`
 * (includes/class-wc-ajax.php:207, :231, :2979 and :3001) and the authorization of apps on
 * `parse_request` at 0 with the routes `authorize` and `access_granted` (includes/class-wc-auth.php:38,
 * :296, :390 and :413). BuddyBoss Platform is not installed on the test website: the name of the
 * filter `bb_support_access_allow_login` and its arguments are not confirmed by a vendor source.
 */
final class PasswordGuard
{
    /**
     * Priority of {@see self::refuse()} on `authenticate`: after WordPress's checks (20), before its
     * spam check (99).
     */
    public const REFUSE_PRIORITY = 50;
    /**
     * Priority of {@see self::recheck()} on `authenticate`: the last step.
     */
    public const RECHECK_PRIORITY = \PHP_INT_MAX;
    /**
     * Action fired after a link was stored, with the website account (`AccountRef`); see
     * {@see LinkTable::createLink()}.
     */
    public const LINKED_ACTION = 'tuurio_id_account_linked';
    /**
     * Option in which {@see self::recheck()} records the last overridden sign-in:
     * `{at: int, plugin: string|null}`; in a network a network option (ANF-WP-112).
     */
    public const OVERRIDDEN_OPTION = 'tuurio_id_lock_overridden';
    /**
     * Network option with the hash of a random password that a sign-in with an unknown name or address
     * is checked against, so that it costs the same work as one with a known account (ANF-WP-205).
     */
    public const PASSWORD_WORK_OPTION = 'tuurio_id_password_work';
    /**
     * Row action and query value that locks an account in the user list (ANF-WP-307).
     */
    public const LOCK_ACTION = 'tuurio_id_lock';
    /**
     * Row action and query value that unlocks an account in the user list (ANF-WP-307).
     */
    public const UNLOCK_ACTION = 'tuurio_id_unlock';
    /**
     * Query value after a lock or unlock, for the notice on the user list.
     */
    public const LOCK_DONE = 'tuurio_id_lock_done';
    /**
     * Bucket of the failed attempts per IP address (ANF-WP-212); at most 32 characters.
     */
    public const BUCKET_IP = 'password-ip';
    /**
     * Bucket of the failed attempts per account (ANF-WP-212); at most 32 characters.
     */
    public const BUCKET_ACCOUNT = 'password-account';
    /**
     * Error codes of WordPress that are no attempt: a form sent without name or password.
     */
    private const NO_ATTEMPT = array('empty_username', 'empty_password');
    /**
     * The decision about "forgot password" of this request, by account ID: true if WordPress may
     * send its own e-mail.
     *
     * @var array<int, bool>
     */
    private static array $reset_decisions = array();
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Registers the hooks.
     *
     * Filters that decide against a value other plugins may change run last (`PHP_INT_MAX`), so the
     * decision of the core is the one that counts.
     */
    public static function register(): void
    {
        add_filter('authenticate', array(self::class, 'refuse'), self::REFUSE_PRIORITY, 3);
        add_filter('authenticate', array(self::class, 'recheck'), self::RECHECK_PRIORITY, 3);
        add_filter('check_password', array(self::class, 'check_password'), \PHP_INT_MAX, 4);
        add_filter('wp_is_application_passwords_available_for_user', array(self::class, 'application_passwords'), \PHP_INT_MAX, 2);
        add_action('lostpassword_post', array(self::class, 'lost_password'), \PHP_INT_MAX, 2);
        add_filter('send_retrieve_password_email', array(self::class, 'send_reset_mail'), \PHP_INT_MAX, 3);
        add_filter('allow_password_reset', array(self::class, 'allow_password_reset'), \PHP_INT_MAX, 2);
        add_action('validate_password_reset', array(self::class, 'validate_password_reset'), \PHP_INT_MAX, 2);
        add_filter('registration_errors', array(self::class, 'registration_errors'), \PHP_INT_MAX);
        add_filter('woocommerce_process_registration_errors', array(self::class, 'woocommerce_registration_errors'), \PHP_INT_MAX);
        add_filter('woocommerce_registration_errors', array(self::class, 'woocommerce_registration_errors'), \PHP_INT_MAX);
        add_filter('wpmu_validate_user_signup', array(self::class, 'network_signup'), \PHP_INT_MAX);
        add_filter('bp_core_validate_user_signup', array(self::class, 'network_signup'), \PHP_INT_MAX);
        add_filter('bb_support_access_allow_login', array(self::class, 'other_plugin_way'), \PHP_INT_MAX, 3);
        add_filter('determine_current_user', array(self::class, 'refuse_key_user'), 16);
        add_filter('rest_authentication_errors', array(self::class, 'rest_key_errors'), \PHP_INT_MAX);
        add_action('wp_ajax_woocommerce_update_api_key', array(self::class, 'refuse_new_api_key'), 1);
        add_action('parse_request', array(self::class, 'refuse_app_authorization'), -1);
        add_filter('user_row_actions', array(self::class, 'row_actions'), 10, 2);
        add_action('load-users.php', array(self::class, 'handle_lock_request'));
        add_action('admin_notices', array(self::class, 'lock_notice'));
        if (!is_multisite()) {
            add_filter('authenticate', array(\TuurioId\WordPress\AccountLock::class, 'refuse_sign_in'), 99);
            add_filter('allow_password_reset', array(\TuurioId\WordPress\AccountLock::class, 'refuse_password_reset'), 10, 2);
        }
    }
    /**
     * Refuses a sign-in result that the own password sign-in must not give; hooked into
     * `authenticate` at {@see self::REFUSE_PRIORITY} (ANF-WP-205, ANF-WP-212, ANF-WP-307).
     *
     * During a pause of ANF-WP-212 every attempt gets the pause, whatever the earlier checks found.
     * An account the core refuses gets the error of a wrong password. Every failed attempt counts
     * towards the limits. The plugin's own lock of single sites is refused by
     * {@see AccountLock::refuse_sign_in()}, registered here at 99, and again in {@see self::recheck()}.
     *
     * @param mixed $user     The result of the earlier checks: a user, an error or null.
     * @param mixed $username The name or address entered.
     * @param mixed $password The password entered.
     *
     * @return mixed The result as it came in, or an error.
     */
    public static function refuse(mixed $user, mixed $username = '', mixed $password = ''): mixed
    {
        $name = is_string($username) ? $username : '';
        $secret = is_string($password) ? $password : '';
        if (self::is_paused($name)) {
            return self::pause_error();
        }
        if ($user instanceof \WP_User && !self::may_use_password($user)) {
            $user = self::wrong_password($name, $secret);
        }
        if ($user instanceof \WP_Error && !in_array($user->get_error_code(), self::NO_ATTEMPT, \true) && self::count_failure($name)) {
            return self::pause_error();
        }
        return $user;
    }
    /**
     * Refuses again, as the last step of `authenticate`, a result that a later plugin let through
     * (ANF-WP-213).
     *
     * The incident is logged and recorded in {@see self::OVERRIDDEN_OPTION} with the plugin's name
     * where exactly one plugin hangs on `authenticate` after the refusal; the diagnosis reads it.
     * Locked accounts and a pause are refused here as well.
     *
     * @param mixed $user     The final result.
     * @param mixed $username The name or address entered.
     * @param mixed $password The password entered.
     *
     * @return mixed The result as it came in, or an error.
     */
    public static function recheck(mixed $user, mixed $username = '', mixed $password = ''): mixed
    {
        if (!$user instanceof \WP_User) {
            return self::neutral($user, is_string($password) ? $password : '');
        }
        $name = is_string($username) ? $username : '';
        if (self::is_paused($name)) {
            return self::pause_error();
        }
        if (!self::may_use_password($user)) {
            self::record_override($user);
            return self::neutral(self::wrong_password($name, is_string($password) ? $password : ''), is_string($password) ? $password : '');
        }
        if (\TuurioId\WordPress\AccountLock::has_own_lock($user)) {
            return \TuurioId\WordPress\AccountLock::refuse_sign_in($user);
        }
        if (\TuurioId\WordPress\Accounts::is_locked($user)) {
            // WordPress's own refusal of a marked account; the plugin's, where WordPress was given the
            // account before the mark was set and so lets it through.
            $refused = wp_authenticate_spam_check($user);
            return $refused instanceof \WP_Error ? $refused : \TuurioId\WordPress\AccountLock::lock_error();
        }
        return $user;
    }
    /**
     * Makes WordPress's check of an account's own password fail for an account the core refuses;
     * hooked into `check_password` (ANF-WP-205).
     *
     * WordPress then answers with its own error of a wrong password, in its words and its language,
     * after the same work as for a wrong password, so neither the answer nor its time tells that the
     * password was right. Only a check of the account's stored password hash is concerned; other
     * values checked with `wp_check_password()` stay as they are.
     *
     * @param mixed $check    The result of the check so far.
     * @param mixed $password The password entered.
     * @param mixed $hash     The hash it was compared with.
     * @param mixed $user_id  The account, if the hash is an account's password.
     *
     * @return mixed False for a refused account; otherwise the result as it came in.
     */
    public static function check_password(mixed $check, mixed $password = '', mixed $hash = '', mixed $user_id = ''): mixed
    {
        unset($password);
        if (\true !== $check || !is_numeric($user_id) || (int) $user_id <= 0 || !is_string($hash)) {
            return $check;
        }
        $user = get_userdata((int) $user_id);
        if (!$user instanceof \WP_User || !hash_equals($user->user_pass, $hash)) {
            return $check;
        }
        return self::may_use_password($user) ? $check : \false;
    }
    /**
     * Switches application passwords off for every account that may not use its own credentials: one
     * the core refuses or one the website has locked; hooked into
     * `wp_is_application_passwords_available_for_user` (ANF-WP-205, ANF-WP-307, ANF-WP-306).
     *
     * That closes both the way through `authenticate` and the one through the interface, which
     * WordPress checks in `wp_authenticate_application_password()` without `authenticate`, and no new
     * application password can be created.
     *
     * @param mixed $available Whether they are available so far.
     * @param mixed $user      The account.
     *
     * @return bool False for such an account; otherwise the value as it came in.
     */
    public static function application_passwords(mixed $available, mixed $user = null): bool
    {
        if (\true !== (bool) $available) {
            return \false;
        }
        return !$user instanceof \WP_User || self::may_use_own_credentials($user);
    }
    /**
     * Answers "forgot password" of WordPress and WooCommerce through the core; hooked into
     * `lostpassword_post` (ANF-WP-206, ANF-WP-504, ANF-WP-307).
     *
     * The core decides and, for a linked account, sends the hint to the recovery at the sign-in
     * service. For a locked account nothing is sent. If WordPress may not send its own e-mail,
     * WordPress's form ends through {@see self::send_reset_mail()} with its usual confirmation;
     * WooCommerce's form, which has no such filter, is sent to WooCommerce's confirmation here, before
     * WooCommerce creates a key.
     *
     * @param mixed $errors    The errors so far.
     * @param mixed $user_data The account found, or false.
     */
    public static function lost_password(mixed $errors = null, mixed $user_data = \false): void
    {
        if (!$user_data instanceof \WP_User || $errors instanceof \WP_Error && $errors->has_errors()) {
            return;
        }
        self::$reset_decisions[$user_data->ID] = self::decide_reset($user_data);
        if (self::$reset_decisions[$user_data->ID] || !self::is_woocommerce_reset_form() || !function_exists('wc_get_account_endpoint_url')) {
            return;
        }
        wp_safe_redirect(add_query_arg('reset-link-sent', 'true', wc_get_account_endpoint_url('lost-password')));
        exit;
    }
    /**
     * Keeps WordPress from sending its e-mail with a key when the core said no; hooked into
     * `send_retrieve_password_email` (ANF-WP-206).
     *
     * WordPress then creates no key and shows the same confirmation as after sending.
     *
     * @param mixed $send       Whether to send so far.
     * @param mixed $user_login The account's name.
     * @param mixed $user_data  The account.
     *
     * @return mixed False if the core said no; otherwise the value as it came in.
     */
    public static function send_reset_mail(mixed $send, mixed $user_login = '', mixed $user_data = null): mixed
    {
        unset($user_login);
        if (!$user_data instanceof \WP_User) {
            return $send;
        }
        $allowed = self::$reset_decisions[$user_data->ID] ?? self::may_use_own_credentials($user_data);
        return $allowed ? $send : \false;
    }
    /**
     * Refuses a key to set a password for every account the core refuses and every locked account;
     * hooked into `allow_password_reset`, which WordPress and WooCommerce ask before they create a key
     * (ANF-WP-206, ANF-WP-307).
     *
     * @param mixed $allowed Whether the reset is allowed so far.
     * @param mixed $user_id The account's ID.
     *
     * @return mixed False for such an account; otherwise the value as it came in.
     */
    public static function allow_password_reset(mixed $allowed, mixed $user_id = 0): mixed
    {
        $user = is_numeric($user_id) ? get_userdata((int) $user_id) : \false;
        return $user instanceof \WP_User && !self::may_use_own_credentials($user) ? \false : $allowed;
    }
    /**
     * Refuses an existing key to set a password of an account the core refuses or that is locked;
     * hooked into `validate_password_reset` of WordPress and WooCommerce (ANF-WP-206, ANF-WP-504).
     *
     * @param mixed $errors The errors of the reset form.
     * @param mixed $user   The account of the key.
     */
    public static function validate_password_reset(mixed $errors = null, mixed $user = null): void
    {
        if ($errors instanceof \WP_Error && $user instanceof \WP_User && !self::may_use_own_credentials($user)) {
            $errors->add('tuurio_id_reset_refused', esc_html__('This link to set a password is not valid. Please sign in with the sign-in button.', 'tuurio-id-passkey-login-sso-2fa'));
        }
    }
    /**
     * Refuses a registration with a password before an account exists while the own password
     * sign-in is off; hooked into `registration_errors` of WordPress (ANF-WP-502).
     *
     * A form sent while a sign-in through Tuurio is kept for this browser passes; its address is checked by
     * {@see \TuurioId\WordPress\Registrations\WordPressRegistration::address()} (ANF-WP-511).
     *
     * @param mixed $errors The errors so far.
     *
     * @return mixed The errors, with the refusal added in that case.
     */
    public static function registration_errors(mixed $errors): mixed
    {
        if ($errors instanceof \WP_Error && !self::password_sign_in_is_on() && null === \TuurioId\WordPress\Registrations\WordPressRegistration::begun()) {
            $errors->add('tuurio_id_registration_off', self::registration_off_text());
        }
        return $errors;
    }
    /**
     * Refuses a registration form of WooCommerce sent without the sign-in through Tuurio while the own
     * password sign-in is off; hooked into `woocommerce_process_registration_errors` and
     * `woocommerce_registration_errors` (ANF-WP-502, (a), (d); ANF-WP-511).
     *
     * The second filter covers the checkout, the checkout block and the order confirmation, which do not
     * pass the first. It runs for every customer WooCommerce creates through `wc_create_new_customer()`,
     * so only a sent form is refused; customers created through an interface, an import or code stay
     * (ANF-WP-502 (a)). A form sent while a sign-in through Tuurio is kept for this browser passes; its
     * address is checked by {@see WooCommerceRegistration::customer_address()}. Orders as a guest create
     * no account and pass neither filter.
     *
     * @param mixed $errors The errors so far.
     *
     * @return mixed The errors, with the refusal added in that case.
     */
    public static function woocommerce_registration_errors(mixed $errors): mixed
    {
        if ($errors instanceof \WP_Error && !self::password_sign_in_is_on() && WooCommerceRegistration::form_sent() && null === WooCommerceRegistration::begun()) {
            $errors->add('tuurio_id_registration_off', self::registration_off_text());
        }
        return $errors;
    }
    /**
     * Refuses the registration of a network (`wp-signup.php`) and of BuddyPress while the own password
     * sign-in is off; hooked into `wpmu_validate_user_signup` and `bp_core_validate_user_signup`
     * (ANF-WP-502). A form of BuddyPress sent while a sign-in through Tuurio is kept for this browser
     * passes (ANF-WP-511); BuddyPress shows the refusal at the user name.
     *
     * @param mixed $result The result of the check, with its errors under `errors`.
     *
     * @return mixed The result, with the refusal added while the own password sign-in is off.
     */
    public static function network_signup(mixed $result): mixed
    {
        if (is_array($result) && ($result['errors'] ?? null) instanceof \WP_Error && !self::password_sign_in_is_on() && null === \TuurioId\WordPress\OtherPlugins\BuddyPressRegistration::begun()) {
            $result['errors']->add('user_name', self::registration_off_text());
        }
        return $result;
    }
    /**
     * Switches off a documented per-account way in of another plugin for every account that may not
     * use its own credentials: one the core refuses or one the website has locked (ANF-WP-207, OP-WP-03
     * variant 2, ANF-WP-307).
     *
     * Hooked into `bb_support_access_allow_login` of BuddyBoss Platform; its name and arguments are not
     * confirmed by a vendor source. The account is taken from the
     * first further argument that names one (a user or an ID); where none does, the value stays.
     *
     * @param mixed $allow  Whether the plugin allows its way so far.
     * @param mixed $first  The first further argument of the filter.
     * @param mixed $second The second further argument of the filter.
     *
     * @return mixed False for such an account; otherwise the value as it came in.
     */
    public static function other_plugin_way(mixed $allow, mixed $first = null, mixed $second = null): mixed
    {
        foreach (array($first, $second) as $candidate) {
            $user = $candidate instanceof \WP_User ? $candidate : (is_int($candidate) && $candidate > 0 ? get_userdata($candidate) : \false);
            if ($user instanceof \WP_User) {
                return self::may_use_own_credentials($user) ? $allow : \false;
            }
        }
        return $allow;
    }
    /**
     * Revokes the application passwords and the keys of WooCommerce of an account that was just
     * linked, and logs each revocation (ANF-WP-205, ANF-WP-505).
     *
     * Called by {@see LinkTable::createLink()} right after the link is stored, before
     * {@see self::LINKED_ACTION} fires for other plugins, so a throwing callback of another plugin there
     * cannot skip it. It never throws: the link is stored already, and the refusal at every use keeps
     * revoked or left-over credentials useless; a failure is logged.
     *
     * @param mixed $account The linked website account.
     */
    public static function account_linked(mixed $account): void
    {
        $user = $account instanceof AccountRef ? \TuurioId\WordPress\Accounts::user($account) : null;
        if (null === $user) {
            return;
        }
        $context = array('account' => (string) $user->ID, 'pool' => \TuurioId\WordPress\Plugin::ACCOUNT_POOL);
        try {
            $revoked = \WP_Application_Passwords::delete_all_application_passwords($user->ID);
            if (is_int($revoked) && $revoked > 0) {
                self::log('notice', 'tuurio-id.wp-guard.application-passwords-revoked', $context + array('count' => (string) $revoked));
            }
        } catch (\Throwable $failure) {
            self::log('error', 'tuurio-id.wp-guard.revoke-failed', $context + array('error' => $failure::class));
        }
        try {
            $keys = self::delete_api_keys($user->ID);
            if ($keys > 0) {
                self::log('notice', 'tuurio-id.wp-guard.api-keys-revoked', $context + array('count' => (string) $keys));
            }
        } catch (\Throwable $failure) {
            self::log('error', 'tuurio-id.wp-guard.revoke-failed', $context + array('error' => $failure::class));
        }
    }
    /**
     * Ends the sessions of WordPress of an account, with the plugin's rows of those sessions
     * (ANF-WP-308, ANF-WP-307).
     *
     * Each session ends through {@see SessionTable::end()}, which removes the key in WordPress and the
     * plugin's row in one step; a final call of `WP_Session_Tokens` catches a session that began in
     * the meantime. If the current request belongs to the same account and `$keep_current` is true,
     * its session stays.
     *
     * @param int  $user_id      The account.
     * @param bool $keep_current True to keep the session of the current request of the same account.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public static function end_sessions(int $user_id, bool $keep_current): void
    {
        $token = $keep_current && get_current_user_id() === $user_id ? \TuurioId\WordPress\SessionTable::request_token() : '';
        $keep = '' === $token ? null : hash('sha256', $token);
        wp_cache_delete($user_id, 'user_meta');
        $stored = get_user_meta($user_id, 'session_tokens', \true);
        $table = new \TuurioId\WordPress\SessionTable(new SystemClock());
        foreach (is_array($stored) ? array_keys($stored) : array() as $verifier) {
            if (is_string($verifier) && $verifier !== $keep) {
                $table->end($verifier);
            }
        }
        $manager = \WP_Session_Tokens::get_instance($user_id);
        if (null === $keep) {
            $manager->destroy_all();
        } else {
            $manager->destroy_others($token);
        }
    }
    /**
     * Says what linking an account ends, for the page that links it (ANF-WP-505 (3) and (4)).
     *
     * The keys of WooCommerce are counted on every site of a network, as linking revokes them there.
     *
     * @param \WP_User $user The account about to be linked.
     *
     * @return string|null The warning as plain text (to be escaped where shown), or null if the
     *                     account has no application password and no key of WooCommerce.
     */
    public static function linking_warning(\WP_User $user): ?string
    {
        $passwords = \WP_Application_Passwords::get_user_application_passwords($user->ID);
        try {
            $keys = self::count_api_keys($user->ID);
        } catch (\RuntimeException) {
            // Unknown whether keys exist: warn rather than stay silent.
            $keys = 1;
        }
        if (array() === $passwords && 0 === $keys) {
            return null;
        }
        return __('This account has application passwords or keys for the WooCommerce REST API. When it is connected, they are revoked, and integrations that use them stop working. Run such integrations through a separate technical account without a connection.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Turns away a request whose key of WooCommerce belongs to an account that may not use its own
     * credentials: one the core refuses or one the website has locked; hooked into
     * `determine_current_user` after WooCommerce's check (15) (ANF-WP-505, ANF-WP-307).
     *
     * If the owners of the keys the request carries cannot be read, the request is turned away too
     * (a decision that cannot be had refuses).
     *
     * @param mixed $user_id The account determined so far, or false.
     *
     * @return mixed False for such a request; otherwise the value as it came in.
     */
    public static function refuse_key_user(mixed $user_id): mixed
    {
        // WooCommerce hands on the account's ID as the database returned it, a numeric string.
        if (!is_numeric($user_id) || (int) $user_id <= 0) {
            return $user_id;
        }
        $owners = self::key_owners();
        if (null === $owners) {
            return \false;
        }
        foreach ($owners as $owner) {
            if ((int) $user_id === $owner && !self::may_use_own_credentials_id($owner)) {
                return \false;
            }
        }
        return $user_id;
    }
    /**
     * Answers a request to the REST API with an error when it carries a key of WooCommerce of an
     * account that may not use its own credentials (refused by the core or locked); hooked into
     * `rest_authentication_errors` with the last priority (ANF-WP-505, ANF-KERN-402, ANF-WP-307).
     *
     * This also covers WooCommerce's later authentication (`authentication_fallback()`), which sets
     * the current account without `determine_current_user` and answers `true`: only an error of an
     * earlier check is handed on unchanged; a success (`true`) or no result is checked against the
     * owner of the key, so a key of a refused account never authenticates on any way. A refused
     * request also loses the account WooCommerce set for it. If the owners of the keys the request
     * carries cannot be read, the request is refused the same way and loses its account.
     *
     * @param mixed $error The result of the earlier checks: an error, `true` for a success, or null.
     *
     * @return mixed The result as it came in, or an error with status 401.
     */
    public static function rest_key_errors(mixed $error): mixed
    {
        if ($error instanceof \WP_Error) {
            return $error;
        }
        $owners = self::key_owners();
        if (null === $owners) {
            wp_set_current_user(0);
            return self::key_refused_error();
        }
        foreach ($owners as $owner) {
            if (!self::may_use_own_credentials_id($owner)) {
                if (get_current_user_id() === $owner) {
                    wp_set_current_user(0);
                }
                return self::key_refused_error();
            }
        }
        return $error;
    }
    /**
     * Returns the answer to a request to the REST API whose key is refused (ANF-WP-505).
     *
     * @return \WP_Error The error with status 401, the same whatever the reason.
     */
    private static function key_refused_error(): \WP_Error
    {
        return new \WP_Error('tuurio_id_key_refused', esc_html__('The request could not be authenticated.', 'tuurio-id-passkey-login-sso-2fa'), array('status' => 401));
    }
    /**
     * Refuses a new key of WooCommerce, or a key moved to another account, for an account that may not
     * use its own credentials (refused by the core or locked); hooked into WooCommerce's action of the
     * administration before WooCommerce (ANF-WP-505, ANF-WP-307).
     *
     * Ends the request with WooCommerce's answer for an error.
     */
    public static function refuse_new_api_key(): void
    {
        if (\false === check_ajax_referer('update-api-key', 'security', \false)) {
            return;
        }
        $user_id = isset($_POST['user']) && is_numeric($_POST['user']) ? absint($_POST['user']) : 0;
        if ($user_id > 0 && !self::may_use_own_credentials_id($user_id)) {
            wp_send_json_error(array('message' => self::key_refused_text($user_id)));
        }
    }
    /**
     * Refuses WooCommerce's authorization of apps for a signed-in account that may not use its own
     * credentials (refused by the core or locked); hooked into `parse_request` before WooCommerce
     * (ANF-WP-505, ANF-WP-307).
     *
     * @param mixed $wp The request of WordPress.
     */
    public static function refuse_app_authorization(mixed $wp = null): void
    {
        $route = $wp instanceof \WP && is_string($wp->query_vars['wc-auth-route'] ?? null) ? $wp->query_vars['wc-auth-route'] : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only read to refuse; WooCommerce checks its nonce itself.
        $route = '' === $route && isset($_GET['wc-auth-route']) && is_string($_GET['wc-auth-route']) ? sanitize_key(wp_unslash($_GET['wc-auth-route'])) : strtolower($route);
        if (!in_array($route, array('authorize', 'access_granted'), \true) || !is_user_logged_in() || self::may_use_own_credentials_id(get_current_user_id())) {
            return;
        }
        wp_die(esc_html(self::key_refused_text(get_current_user_id())), esc_html__('Access denied', 'tuurio-id-passkey-login-sso-2fa'), array('response' => 403));
    }
    /**
     * Adds "Lock" or "Unlock" to an account's row in the user list of a single site (ANF-WP-307).
     *
     * Offered only to administrators of the website, never for the own account.
     *
     * @param mixed $actions The row actions.
     * @param mixed $user    The account of the row.
     *
     * @return mixed The row actions.
     */
    public static function row_actions(mixed $actions, mixed $user = null): mixed
    {
        if (!is_array($actions) || !$user instanceof \WP_User || !self::may_lock($user)) {
            return $actions;
        }
        $locked = \TuurioId\WordPress\AccountLock::has_own_lock($user);
        $action = $locked ? self::UNLOCK_ACTION : self::LOCK_ACTION;
        $url = wp_nonce_url(add_query_arg(array('action' => $action, 'user' => $user->ID), admin_url('users.php')), $action . '_' . $user->ID);
        $label = $locked ? __('Unlock', 'tuurio-id-passkey-login-sso-2fa') : __('Lock', 'tuurio-id-passkey-login-sso-2fa');
        $actions[$action] = '<a href="' . esc_url($url) . '">' . esc_html($label) . '</a>';
        return $actions;
    }
    /**
     * Carries out "Lock" or "Unlock" from the user list and returns to it (ANF-WP-307).
     *
     * Reports success only if the lock holds afterwards as requested; otherwise the administrator sees
     * an error and the safety stop is logged, with the administrator as the one who acted and the
     * account as the one concerned (ANF-KERN-142, ANF-KERN-631).
     */
    public static function handle_lock_request(): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The nonce is checked below, once the action is known.
        $action = isset($_GET['action']) && is_string($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';
        if (self::LOCK_ACTION !== $action && self::UNLOCK_ACTION !== $action) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- See above.
        $user_id = isset($_GET['user']) && is_numeric($_GET['user']) ? absint($_GET['user']) : 0;
        check_admin_referer($action . '_' . $user_id);
        $user = get_userdata($user_id);
        if (!$user instanceof \WP_User || !self::may_lock($user)) {
            wp_die(esc_html__('You are not allowed to lock this account.', 'tuurio-id-passkey-login-sso-2fa'), '', array('response' => 403));
        }
        try {
            self::set_lock($user, self::LOCK_ACTION === $action);
        } catch (\RuntimeException $failure) {
            // The lock does not hold as requested: a safety stop, reported and logged (ANF-KERN-142).
            self::log('warning', 'tuurio-id.wp-guard.lock-safety-stop', array('account' => (string) $user->ID, 'actor' => (string) get_current_user_id(), 'pool' => \TuurioId\WordPress\Plugin::ACCOUNT_POOL, 'lock' => self::LOCK_ACTION === $action ? 'set' : 'lift', 'error' => $failure::class));
            wp_die(esc_html__('The lock of this account could not be changed. Another plugin may prevent the change; nothing else was changed.', 'tuurio-id-passkey-login-sso-2fa'), '', array('response' => 500));
        }
        wp_safe_redirect(add_query_arg(self::LOCK_DONE, self::LOCK_ACTION === $action ? 'locked' : 'unlocked', admin_url('users.php')));
        exit;
    }
    /**
     * Shows the result of "Lock" or "Unlock" on the user list.
     */
    public static function lock_notice(): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects one of two fixed texts.
        $done = isset($_GET[self::LOCK_DONE]) && is_string($_GET[self::LOCK_DONE]) ? sanitize_key(wp_unslash($_GET[self::LOCK_DONE])) : '';
        if ('locked' === $done) {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('The account is locked. Its sessions have ended.', 'tuurio-id-passkey-login-sso-2fa') . '</p></div>';
        } elseif ('unlocked' === $done) {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('The account is unlocked.', 'tuurio-id-passkey-login-sso-2fa') . '</p></div>';
        }
    }
    /**
     * Locks or unlocks an account with the plugin's own lock (ANF-WP-307).
     *
     * Locking ends every session of the account first, then sets the lock, then reports it to the
     * core, which ends the sessions it knows and logs the lock (ANF-KERN-132).
     *
     * @param \WP_User $user   The account.
     * @param bool     $locked True to lock, false to unlock.
     *
     * @throws \RuntimeException If WordPress does not store the change.
     */
    public static function set_lock(\WP_User $user, bool $locked): void
    {
        if ($locked) {
            self::end_sessions($user->ID, \false);
        }
        \TuurioId\WordPress\AccountLock::set_own_lock($user, $locked);
        if ($locked) {
            \TuurioId\WordPress\CoreServices::instance()->host_events->accountLocked(new AccountRef((string) $user->ID, \TuurioId\WordPress\Plugin::ACCOUNT_POOL));
        }
    }
    /**
     * Names the one plugin that hangs on `authenticate` after the refusal, as far as it can be told.
     *
     * @param CallbackOwners|null $owners The finder of callbacks' plugins; null for the plugin folders
     *                                    of this website.
     *
     * @return string|null The plugin's name, or null if no plugin or more than one hangs there.
     */
    public static function overriding_plugin(?CallbackOwners $owners = null): ?string
    {
        global $wp_filter;
        $hook = $wp_filter['authenticate'] ?? null;
        if (!$hook instanceof \WP_Hook) {
            return null;
        }
        $owners = $owners ?? new CallbackOwners(WP_PLUGIN_DIR, WPMU_PLUGIN_DIR);
        $names = array();
        foreach ($hook->callbacks as $priority => $callbacks) {
            if ((int) $priority <= self::REFUSE_PRIORITY) {
                continue;
            }
            foreach ($callbacks as $callback) {
                $folder = $owners->owner($callback['function']);
                if (null !== $folder) {
                    $names[$folder] = $owners->name($folder);
                }
            }
        }
        return 1 === count($names) ? (string) reset($names) : null;
    }
    /**
     * Tells whether an account may use the website's own password, from the core.
     *
     * @param \WP_User $user The account.
     *
     * @return bool The core's answer; false if it cannot be had.
     */
    public static function may_use_password(\WP_User $user): bool
    {
        try {
            return \TuurioId\WordPress\CoreServices::instance()->paths->mayUsePassword(new AccountRef((string) $user->ID, \TuurioId\WordPress\Plugin::ACCOUNT_POOL));
        } catch (\Throwable) {
            return \false;
        }
    }
    /**
     * Tells whether an account may use a credential of its own on a way in beside the sign-in page:
     * an application password, a key of WooCommerce, a key to set a password or a documented way of
     * another plugin (ANF-WP-205, ANF-WP-206, ANF-WP-207, ANF-WP-307, ANF-WP-306, ANF-WP-505,
     * ANF-KERN-132).
     *
     * The one definition every such way asks: the core lets the account use the
     * website's own password ({@see self::may_use_password()}), and the website has not locked it
     * ({@see Accounts::is_locked()}: the plugin's own lock on a single site, "spam" in a network).
     * The lock belongs to it because these ways do not pass `authenticate`, where the sign-in page
     * refuses a locked account. It is read at each use by the account's ID as stored now, so a lock
     * takes effect on credentials that existed before it, also within the request that set it, and
     * they work again after an unlock; a state that cannot be read refuses.
     *
     * @param \WP_User $user The account.
     *
     * @return bool False for a locked account and for every account the core refuses.
     */
    private static function may_use_own_credentials(\WP_User $user): bool
    {
        return !\TuurioId\WordPress\Accounts::is_locked($user) && self::may_use_password($user);
    }
    /**
     * Tells for an account given by ID whether it may use a credential of its own beside the sign-in
     * page; see {@see self::may_use_own_credentials()}.
     *
     * @param int $user_id The account.
     *
     * @return bool The answer; false for an unknown account.
     */
    private static function may_use_own_credentials_id(int $user_id): bool
    {
        $user = get_userdata($user_id);
        return $user instanceof \WP_User && self::may_use_own_credentials($user);
    }
    /**
     * Decides "forgot password" for an account once per request, through the core.
     *
     * @param \WP_User $user The account.
     *
     * @return bool True if WordPress may send its own e-mail.
     */
    private static function decide_reset(\WP_User $user): bool
    {
        if (\TuurioId\WordPress\Accounts::is_locked($user)) {
            return \false;
        }
        try {
            return ForgottenPassword::HOST_MAY_SEND === \TuurioId\WordPress\CoreServices::instance()->forgotten_password->handle(new AccountRef((string) $user->ID, \TuurioId\WordPress\Plugin::ACCOUNT_POOL));
        } catch (\Throwable) {
            return \false;
        }
    }
    /**
     * Tells whether the request is WooCommerce's form "lost password".
     *
     * @return bool True if the form's field is sent; WooCommerce checked its nonce before it asked.
     */
    private static function is_woocommerce_reset_form(): bool
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checked the nonce before it fired the action.
        return isset($_POST['wc_reset_password']);
    }
    /**
     * Tells whether the own password sign-in is in effect, from the core.
     *
     * @return bool The core's answer; false if it cannot be had.
     */
    private static function password_sign_in_is_on(): bool
    {
        try {
            return \TuurioId\WordPress\CoreServices::instance()->paths->passwordSignInIsOn();
        } catch (\Throwable) {
            return \false;
        }
    }
    /**
     * Builds the error of a wrong password for the name entered, as WordPress builds it.
     *
     * WordPress's own check runs again; {@see self::check_password()} makes it fail for the refused
     * account, so the error is WordPress's own for the name or address entered.
     *
     * @param string $username The name or address entered.
     * @param string $password The password entered.
     *
     * @return \WP_Error The error.
     */
    private static function wrong_password(string $username, string $password): \WP_Error
    {
        $error = wp_authenticate_username_password(null, $username, $password);
        if ($error instanceof \WP_Error && 'invalid_username' === $error->get_error_code()) {
            $by_email = wp_authenticate_email_password(null, $username, $password);
            if ($by_email instanceof \WP_Error && 'invalid_email' !== $by_email->get_error_code()) {
                $error = $by_email;
            }
        }
        return $error instanceof \WP_Error ? $error : new \WP_Error('incorrect_password', esc_html__('The user name or password is incorrect.', 'tuurio-id-passkey-login-sso-2fa'));
    }
    /**
     * Gives every failed password sign-in the same neutral message (ANF-WP-205, ANF-WP-213,
     * ANF-KERN-120).
     *
     * A wrong password, an unknown user name or address and an account the core refuses all answer
     * alike: the message neither confirms the name or the address nor claims that the password was
     * wrong, and it names the way in for connected accounts. The code stays `incorrect_password` for
     * all of them, so that neither the text nor the code tells which case it was, and WordPress still
     * shakes its form. WordPress answers an unknown name or address without checking a password, so
     * such an attempt is checked once against a stored hash of a random password
     * ({@see self::same_work()}): its time does not tell it apart either. Other errors, such as empty
     * fields or a pause, keep their own message. Without a connection to Tuurio WordPress's own
     * messages stay.
     *
     * @param mixed  $result   The result of `authenticate`.
     * @param string $password The password entered.
     *
     * @return mixed The neutral error for a failed sign-in; otherwise the result as it came in.
     */
    private static function neutral(mixed $result, string $password = ''): mixed
    {
        if (!$result instanceof \WP_Error || !in_array($result->get_error_code(), array('incorrect_password', 'invalid_username', 'invalid_email'), \true)) {
            return $result;
        }
        $core = \TuurioId\WordPress\CoreServices::instance();
        if (null === $core->settings->connection()) {
            return $result;
        }
        if ('incorrect_password' !== $result->get_error_code()) {
            self::same_work($password);
        }
        $service = \TuurioId\WordPress\Router::service_name($core) ?? Markup::text(UserMessage::ServiceNeutral);
        return new \WP_Error('incorrect_password', esc_html(sprintf(
            /* translators: 1: The name of the sign-in service, for example Tuurio, 2: The label of the sign-in button, for example "Sign in with Tuurio". */
            __('Sign-in did not work. Check your details. Accounts connected with %1$s sign in with the button "%2$s".', 'tuurio-id-passkey-login-sso-2fa'),
            $service,
            \TuurioId\WordPress\LoginPage::sign_in_label($core)
        )));
    }
    /**
     * Checks a password once against the stored hash of a random password, the work WordPress does
     * for a known account (ANF-WP-205, ANF-KERN-120).
     *
     * The hash is made once with WordPress's own hashing and kept in
     * {@see self::PASSWORD_WORK_OPTION}, so that every later check costs the same as the check of an
     * account's password. The result is never used.
     *
     * @param string $password The password entered.
     */
    private static function same_work(string $password): void
    {
        $hash = get_site_option(self::PASSWORD_WORK_OPTION);
        if (!is_string($hash) || '' === $hash) {
            $hash = wp_hash_password(wp_generate_password(32, \true, \true));
            update_site_option(self::PASSWORD_WORK_OPTION, $hash);
        }
        wp_check_password($password, $hash);
    }
    /**
     * Records and logs a sign-in that a later plugin let through (ANF-WP-213).
     *
     * In a network the record is a network option, so the diagnosis sees an override on any site,
     * not only one on the site it runs on (ANF-WP-112).
     *
     * @param \WP_User $user The account.
     */
    private static function record_override(\WP_User $user): void
    {
        $plugin = null;
        try {
            $plugin = self::overriding_plugin();
        } catch (\Throwable) {
            $plugin = null;
        }
        // A network option: the lock holds for the whole network, and the diagnosis of the network reads it.
        update_site_option(self::OVERRIDDEN_OPTION, array('at' => time(), 'plugin' => $plugin));
        self::log('warning', 'tuurio-id.wp-guard.lock-overridden', array('account' => (string) $user->ID, 'pool' => \TuurioId\WordPress\Plugin::ACCOUNT_POOL, 'plugin' => $plugin ?? ''));
    }
    /**
     * Tells whether the own password sign-in pauses for the IP address or the account (ANF-WP-212).
     *
     * If the store of the pauses cannot be read, the sign-in pauses as well: a limit that cannot be
     * checked does not let attempts through, as the core's limit of the e-mail step
     * does not (ANF-KERN-403). The failure is logged.
     *
     * @param string $username The name or address entered.
     *
     * @return bool True during a pause, and if it cannot be told.
     */
    private static function is_paused(string $username): bool
    {
        try {
            $store = \TuurioId\WordPress\CoreServices::instance()->parts->short_lived;
            if (null !== $store->get(self::pause_key(self::BUCKET_IP, self::client_ip()))) {
                return \true;
            }
            $account = self::account_subject($username);
            return null !== $account && null !== $store->get(self::pause_key(self::BUCKET_ACCOUNT, $account));
        } catch (\Throwable $failure) {
            self::log('error', 'tuurio-id.wp-guard.limit-failed', array('error' => $failure::class));
            return \true;
        }
    }
    /**
     * Counts a failed attempt per IP address and per account and starts a pause when a limit is
     * passed (ANF-WP-212).
     *
     * The limits and the window are those of the e-mail step (ANF-KERN-403); the counters are the
     * core's and count indivisibly in the short-lived store. If the store cannot
     * count, the attempt is treated as one that passed a limit; the failure is
     * logged.
     *
     * @param string $username The name or address entered.
     *
     * @return bool True if this attempt passed a limit, and if it cannot be counted.
     */
    private static function count_failure(string $username): bool
    {
        try {
            $store = \TuurioId\WordPress\CoreServices::instance()->parts->short_lived;
            $limiter = new RateLimiter($store);
            $passed = \false;
            $ip = self::client_ip();
            if (!$limiter->allow(self::BUCKET_IP, $ip, SignInPaths::LIMIT_PER_IP, SignInPaths::WINDOW_SECONDS)) {
                $store->put(self::pause_key(self::BUCKET_IP, $ip), '1', SignInPaths::WINDOW_SECONDS);
                $passed = \true;
            }
            $account = self::account_subject($username);
            if (null !== $account && !$limiter->allow(self::BUCKET_ACCOUNT, $account, SignInPaths::LIMIT_PER_EMAIL, SignInPaths::WINDOW_SECONDS)) {
                $store->put(self::pause_key(self::BUCKET_ACCOUNT, $account), '1', SignInPaths::WINDOW_SECONDS);
                $passed = \true;
            }
            return $passed;
        } catch (\Throwable $failure) {
            self::log('error', 'tuurio-id.wp-guard.limit-failed', array('error' => $failure::class));
            return \true;
        }
    }
    /**
     * Returns the key of a pause in the short-lived store; only a digest of the subject is stored.
     *
     * @param string $bucket  The bucket.
     * @param string $subject The IP address or account.
     *
     * @return string The key.
     */
    private static function pause_key(string $bucket, string $subject): string
    {
        return 'tuurio-id:wp-pause:' . $bucket . ':' . hash('sha256', $subject);
    }
    /**
     * Names the account an attempt is for, the same for its name and its address.
     *
     * An unknown name counts under the name itself, so known and unknown accounts behave alike.
     *
     * @param string $username The name or address entered.
     *
     * @return string|null The subject, or null if nothing was entered.
     */
    private static function account_subject(string $username): ?string
    {
        $username = trim($username);
        if ('' === $username) {
            return null;
        }
        $user = get_user_by('login', $username);
        if (!$user instanceof \WP_User && str_contains($username, '@')) {
            $user = get_user_by('email', $username);
        }
        return $user instanceof \WP_User ? 'id:' . $user->ID : 'name:' . strtolower($username);
    }
    /**
     * Returns the visitor's IP address as the core resolves it (ANF-KERN-430).
     *
     * @return string The address; `unknown` if the connection has none.
     */
    private static function client_ip(): string
    {
        $remote = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
        $request = (new Psr17Factory())->createServerRequest('POST', home_url('/'), array('REMOTE_ADDR' => $remote));
        if (isset($_SERVER['HTTP_X_FORWARDED_FOR']) && is_string($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $request = $request->withHeader('X-Forwarded-For', sanitize_text_field(wp_unslash($_SERVER['HTTP_X_FORWARDED_FOR'])));
        }
        return ClientIp::resolve($request, \TuurioId\WordPress\CoreServices::instance()->settings->trustedProxies()) ?? 'unknown';
    }
    /**
     * Returns the error of a pause, the same for every account and address (ANF-WP-212 (3)).
     *
     * @return \WP_Error The error.
     */
    private static function pause_error(): \WP_Error
    {
        return new \WP_Error('tuurio_id_paused', esc_html(\TuurioId\WordPress\Wording::text(UserMessage::SignInPaused)));
    }
    /**
     * Lists the accounts whose keys of WooCommerce the current request carries.
     *
     * The keys are read where WooCommerce reads them: the address, Basic authentication and the
     * parameters of OAuth 1.0a, those of the request and those of the authorization header, which
     * {@see self::oauth_header_parameters()} reads exactly as WooCommerce does (one
     * definition of the key a request carries). Each value is cleaned with `sanitize_text_field()`, as
     * WooCommerce cleans it before it looks the key up; only values in the form of a key of
     * WooCommerce are looked up, the form every key WooCommerce creates has.
     *
     * A failed lookup, a reported error as well as a read that did not run ({@see Database::value()}),
     * is told apart from a key without an owner: then the answer is null, the
     * failure is logged, and the callers refuse the request.
     *
     * @return list<int>|null The accounts; null if a lookup failed.
     */
    private static function key_owners(): ?array
    {
        global $wpdb;
        if (!function_exists('wc_api_hash')) {
            return array();
        }
        // phpcs:disable WordPress.Security.NonceVerification -- Credentials of the interface, read only to refuse them.
        $candidates = array(isset($_GET['consumer_key']) && is_string($_GET['consumer_key']) ? sanitize_text_field(wp_unslash($_GET['consumer_key'])) : '', isset($_SERVER['PHP_AUTH_USER']) && is_string($_SERVER['PHP_AUTH_USER']) ? sanitize_text_field(wp_unslash($_SERVER['PHP_AUTH_USER'])) : '', isset($_GET['oauth_consumer_key']) && is_string($_GET['oauth_consumer_key']) ? sanitize_text_field(wp_unslash($_GET['oauth_consumer_key'])) : '', isset($_POST['oauth_consumer_key']) && is_string($_POST['oauth_consumer_key']) ? sanitize_text_field(wp_unslash($_POST['oauth_consumer_key'])) : '');
        // phpcs:enable WordPress.Security.NonceVerification
        $header = self::oauth_header_parameters(self::authorization_header());
        if (isset($header['oauth_consumer_key'])) {
            $candidates[] = sanitize_text_field($header['oauth_consumer_key']);
        }
        $owners = array();
        foreach (array_unique($candidates) as $key) {
            if (1 !== preg_match('/^ck_[0-9a-f]{40}$/D', $key)) {
                continue;
            }
            try {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WooCommerce's table, read as WooCommerce reads it, without a cache.
                $owner = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT user_id FROM %i WHERE consumer_key = %s', $wpdb->prefix . 'woocommerce_api_keys', wc_api_hash($key)));
            } catch (\RuntimeException $failure) {
                unset($failure);
                self::log('error', 'tuurio-id.wp-guard.key-check-failed', array('pool' => \TuurioId\WordPress\Plugin::ACCOUNT_POOL));
                return null;
            }
            if (is_numeric($owner) && (int) $owner > 0) {
                $owners[] = (int) $owner;
            }
        }
        return $owners;
    }
    /**
     * Returns the request's authorization header as WooCommerce reads it (ANF-WP-505).
     *
     * `HTTP_AUTHORIZATION` if it is not empty, otherwise the header named "Authorization" in any case
     * from `getallheaders()`, for servers that keep it out of `$_SERVER`; as
     * `WC_REST_Authentication::get_authorization_header()` in WooCommerce 11.2.1
     * (includes/class-wc-rest-authentication.php:435).
     *
     * @return string The header without the name; empty if the request has none.
     */
    private static function authorization_header(): string
    {
        if (!empty($_SERVER['HTTP_AUTHORIZATION']) && is_string($_SERVER['HTTP_AUTHORIZATION'])) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read as WooCommerce reads it; only the key is taken from it, cleaned as WooCommerce cleans it.
            return wp_unslash($_SERVER['HTTP_AUTHORIZATION']);
        }
        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $name => $value) {
                if ('authorization' === strtolower((string) $name)) {
                    return $value;
                }
            }
        }
        return '';
    }
    /**
     * Reads the parameters of OAuth 1.0a from an authorization header exactly as WooCommerce does
     * (ANF-WP-505 (1), ANF-KERN-402).
     *
     * The header is trimmed and must begin with `OAuth `; each `oauth_…` parameter counts with its value
     * in double quotes or without them up to the next comma, decoded with `urldecode()`; as
     * `WC_REST_Authentication::get_oauth_parameters()` and `parse_header()` in WooCommerce 11.2.1
     * (includes/class-wc-rest-authentication.php:460 to :468 and :404 to :420). The same expression is
     * used, so that every form WooCommerce accepts is found here: a key WooCommerce authenticates is
     * never one the guard misses.
     *
     * @param string $header The header without its name.
     *
     * @return array<string, string> The parameters by name; empty for a header of another scheme.
     */
    private static function oauth_header_parameters(string $header): array
    {
        $header = trim($header);
        if ('OAuth ' !== substr($header, 0, 6)) {
            return array();
        }
        $params = array();
        if (preg_match_all('/(oauth_[a-z_-]*)=(:?"([^"]*)"|([^,]*))/', $header, $matches)) {
            foreach ($matches[1] as $i => $name) {
                $params[$name] = urldecode(empty($matches[3][$i]) ? $matches[4][$i] : $matches[3][$i]);
            }
        }
        return $params;
    }
    /**
     * Counts the keys of WooCommerce of an account, on every site that has WooCommerce's table.
     *
     * @param int $user_id The account.
     *
     * @return int The number; 0 where no site has WooCommerce's table.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    private static function count_api_keys(int $user_id): int
    {
        global $wpdb;
        $count = 0;
        foreach (self::api_key_tables() as $table) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WooCommerce's table, without a cache.
            $found = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE user_id = %d', $table, $user_id));
            $count += is_numeric($found) ? (int) $found : 0;
        }
        return $count;
    }
    /**
     * Deletes the keys of WooCommerce of an account, on every site that has WooCommerce's table.
     *
     * In a network an account is one for every site, and so is its link (ANF-WP-112); its keys lie in
     * the table of each site where WooCommerce created them. They are revoked on every site, also on
     * one where WooCommerce is not active at the moment, so that none works again after WooCommerce is
     * switched on there (ANF-WP-505).
     *
     * @param int $user_id The account.
     *
     * @return int The number of deleted keys; 0 where no site has WooCommerce's table.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    private static function delete_api_keys(int $user_id): int
    {
        global $wpdb;
        $deleted = 0;
        foreach (self::api_key_tables() as $table) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WooCommerce's table; WooCommerce has no function to revoke every key of an account.
            $rows = $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE user_id = %d', $table, $user_id));
            if (\false === $rows) {
                throw new \RuntimeException('The keys of the account could not be revoked');
            }
            $deleted += (int) $rows;
        }
        return $deleted;
    }
    /**
     * Lists WooCommerce's tables of keys: of the single site, or of every site of the installation in a
     * network, each only if it exists, whether or not WooCommerce is active there now.
     *
     * @return list<string> The tables.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    private static function api_key_tables(): array
    {
        global $wpdb;
        $prefixes = array($wpdb->prefix);
        if (is_multisite()) {
            $prefixes = array();
            foreach (get_sites(array('fields' => 'ids', 'number' => 0)) as $site_id) {
                $prefixes[] = $wpdb->get_blog_prefix((int) $site_id);
            }
        }
        $tables = array();
        foreach (array_unique($prefixes) as $prefix) {
            $table = $prefix . 'woocommerce_api_keys';
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Whether WooCommerce's table exists on that site, asked fresh.
            $found = \TuurioId\WordPress\Database::value($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));
            if ($found === $table) {
                $tables[] = $table;
            }
        }
        return $tables;
    }
    /**
     * Tells whether the current administrator may lock or unlock an account (ANF-WP-307).
     *
     * @param \WP_User $user The account.
     *
     * @return bool True on a single site, for an administrator of the website who may edit the
     *              account, for every account but the own.
     */
    private static function may_lock(\WP_User $user): bool
    {
        return !is_multisite() && current_user_can(\TuurioId\WordPress\Plugin::ADMIN_CAPABILITY) && current_user_can('edit_user', $user->ID) && get_current_user_id() !== $user->ID;
    }
    /**
     * Returns the refusal of a registration with a password.
     *
     * @return string The text, escaped for HTML.
     */
    private static function registration_off_text(): string
    {
        return esc_html__('Registering with a password is not available on this website. Please register with the sign-in button.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the refusal of a key of WooCommerce for an account, in the words that fit its reason.
     *
     * @param int $user_id The account the key is for.
     *
     * @return string The text, not escaped.
     */
    private static function key_refused_text(int $user_id): string
    {
        $user = get_userdata($user_id);
        if ($user instanceof \WP_User && \TuurioId\WordPress\Accounts::is_locked($user)) {
            return __('This account is locked and cannot have keys for the REST API.', 'tuurio-id-passkey-login-sso-2fa');
        }
        return __('This account is connected with a sign-in service and cannot have keys for the REST API. Use a separate technical account without a connection.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Writes an entry to the plugin's log; a failing log changes nothing.
     *
     * @param string               $level   The PSR-3 level.
     * @param string               $message The message name.
     * @param array<string, mixed> $context The values.
     */
    private static function log(string $level, string $message, array $context): void
    {
        try {
            \TuurioId\WordPress\CoreServices::instance()->log->log($level, $message, $context);
        } catch (\Throwable) {
            // The log is a record; the guard does not depend on it.
            return;
        }
    }
}
