<?php

/**
 * The guard of WooCommerce's own ways in: "lost password", registration, the keys of its REST API and
 * its authorization of apps.
 *
 * Use cases UC-12 (step 0), UC-17 (F1), UC-21 (F2) and UC-22 (F2). Requirements ANF-WP-504 ("forgot
 * password" of WooCommerce sends no key, only the core's hint, with WooCommerce's confirmation),
 * ANF-WP-502 ((a), (d): a registration form of WooCommerce sent without the sign-in through Tuurio is
 * refused while the own password sign-in is off), ANF-WP-505 (keys of WooCommerce's REST API: refused
 * for accounts that may not use their own credentials, revoked and counted on linking), ANF-WP-307 (the
 * own lock of single sites) and ANF-WP-215 (a development of its own for the entry of WooCommerce, in
 * the building block "other plugins").
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\WordPress\Accounts;
use TuurioId\WordPress\Database;
use TuurioId\WordPress\PasswordGuard;
use TuurioId\WordPress\Plugin;
/**
 * Enforces the decisions of {@see PasswordGuard} at the points WooCommerce offers.
 *
 * Every way in with a credential of the account's own asks the one definition of
 * {@see PasswordGuard::may_use_own_credentials_id()}. A failing decision refuses: an error of the
 * storage refuses the key and the registration.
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
 * :296, :390 and :413).
 *
 * Example: `WooCommerceGuard::register();`
 */
final class WooCommerceGuard
{
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Registers the hooks; called by {@see PasswordGuard::register()} through
     * {@see Additions::password_guard()}.
     */
    public static function register(): void
    {
        add_filter('woocommerce_process_registration_errors', array(self::class, 'woocommerce_registration_errors'), \PHP_INT_MAX);
        add_filter('woocommerce_registration_errors', array(self::class, 'woocommerce_registration_errors'), \PHP_INT_MAX);
        add_filter('determine_current_user', array(self::class, 'refuse_key_user'), 16);
        add_filter('rest_authentication_errors', array(self::class, 'rest_key_errors'), \PHP_INT_MAX);
        add_action('wp_ajax_woocommerce_update_api_key', array(self::class, 'refuse_new_api_key'), 1);
        add_action('parse_request', array(self::class, 'refuse_app_authorization'), -1);
    }
    /**
     * Sends WooCommerce's form "lost password" to WooCommerce's confirmation after the core said no,
     * before WooCommerce creates a key (ANF-WP-504); WordPress's own form ends through its filter.
     */
    public static function refused_reset(): void
    {
        if (!self::is_woocommerce_reset_form() || !function_exists('wc_get_account_endpoint_url')) {
            return;
        }
        wp_safe_redirect(add_query_arg('reset-link-sent', 'true', wc_get_account_endpoint_url('lost-password')));
        exit;
    }
    /**
     * Returns the warning of the page that links an account with keys of WooCommerce (ANF-WP-505 (3)).
     *
     * @return string The warning as plain text, to be escaped where shown.
     */
    public static function linking_warning_text(): string
    {
        return __('This account has application passwords or keys for the WooCommerce REST API. When it is connected, they are revoked, and integrations that use them stop working. Run such integrations through a separate account used only for integrations without a connection.', 'tuurio-id-passkey-login-sso-2fa');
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
        if ($errors instanceof \WP_Error && !PasswordGuard::password_sign_in_is_on() && \TuurioId\WordPress\OtherPlugins\WooCommerceRegistration::form_sent() && null === \TuurioId\WordPress\OtherPlugins\WooCommerceRegistration::begun()) {
            $errors->add('tuurio_id_registration_off', PasswordGuard::registration_off_text());
        }
        return $errors;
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
            if ((int) $user_id === $owner && !PasswordGuard::may_use_own_credentials_id($owner)) {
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
            if (!PasswordGuard::may_use_own_credentials_id($owner)) {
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
        if ($user_id > 0 && !PasswordGuard::may_use_own_credentials_id($user_id)) {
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
        if (!in_array($route, array('authorize', 'access_granted'), \true) || !is_user_logged_in() || PasswordGuard::may_use_own_credentials_id(get_current_user_id())) {
            return;
        }
        wp_die(esc_html(self::key_refused_text(get_current_user_id())), esc_html__('Access denied', 'tuurio-id-passkey-login-sso-2fa'), array('response' => 403));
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
                $owner = Database::value($wpdb->prepare('SELECT user_id FROM %i WHERE consumer_key = %s', $wpdb->prefix . 'woocommerce_api_keys', wc_api_hash($key)));
            } catch (\RuntimeException $failure) {
                unset($failure);
                PasswordGuard::log('error', 'tuurio-id.wp-guard.key-check-failed', array('pool' => Plugin::ACCOUNT_POOL));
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
    public static function count_api_keys(int $user_id): int
    {
        global $wpdb;
        $count = 0;
        foreach (self::api_key_tables() as $table) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WooCommerce's table, without a cache.
            $found = Database::value($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE user_id = %d', $table, $user_id));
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
    public static function delete_api_keys(int $user_id): int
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
            $found = Database::value($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));
            if ($found === $table) {
                $tables[] = $table;
            }
        }
        return $tables;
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
        if ($user instanceof \WP_User && Accounts::is_locked($user)) {
            return __('This account is locked and cannot have keys for the REST API.', 'tuurio-id-passkey-login-sso-2fa');
        }
        return __('This account is connected with a sign-in service and cannot have keys for the REST API. Use a separate account used only for integrations without a connection.', 'tuurio-id-passkey-login-sso-2fa');
    }
}
