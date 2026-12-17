<?php

/**
 * The answers of the guard to a refused or overridden password sign-in.
 *
 * Use case UC-12 (step 0). Requirements ANF-WP-205 (the error of a wrong password for a refused
 * account), ANF-WP-213 (a sign-in a later plugin let through is recorded and logged), ANF-KERN-120
 * (every failed password sign-in answers alike, also in its time). Part of the guard of
 * {@see PasswordGuard}.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Checks\CallbackOwners;
use TuurioId\WordPress\Pages\Markup;
/**
 * Builds the error of a wrong password and the neutral message of every failed password sign-in, and
 * records a sign-in that a later plugin let through.
 */
final class PasswordAnswers
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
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
            if ((int) $priority <= \TuurioId\WordPress\PasswordGuard::REFUSE_PRIORITY) {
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
     * Builds the error of a wrong password for the name entered, as WordPress builds it.
     *
     * WordPress's own check runs again; {@see PasswordGuard::check_password()} makes it fail for the refused
     * account, so the error is WordPress's own for the name or address entered.
     *
     * @param string $username The name or address entered.
     * @param string $password The password entered.
     *
     * @return \WP_Error The error.
     */
    public static function wrong_password(string $username, string $password): \WP_Error
    {
        $error = wp_authenticate_username_password(null, $username, $password);
        if ($error instanceof \WP_Error && 'invalid_username' === $error->get_error_code()) {
            $by_email = wp_authenticate_email_password(null, $username, $password);
            if ($by_email instanceof \WP_Error && 'invalid_email' !== $by_email->get_error_code()) {
                $error = $by_email;
            }
        }
        return $error instanceof \WP_Error ? $error : new \WP_Error('incorrect_password', esc_html__('The username or password is incorrect.', 'tuurio-id-passkey-login-sso-2fa'));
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
    public static function neutral(mixed $result, string $password = ''): mixed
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
            /* translators: %1$s: The name of the sign-in service, for example Tuurio. */
            __('Login failed, so check your details. If your account is linked to “%1$s”, log in with “%1$s” instead.', 'tuurio-id-passkey-login-sso-2fa'),
            $service
        )));
    }
    /**
     * Checks a password once against the stored hash of a random password, the work WordPress does
     * for a known account (ANF-WP-205, ANF-KERN-120).
     *
     * The hash is made once with WordPress's own hashing and kept in
     * {@see PasswordGuard::PASSWORD_WORK_OPTION}, so that every later check costs the same as the check of an
     * account's password. The result is never used.
     *
     * @param string $password The password entered.
     */
    private static function same_work(string $password): void
    {
        $hash = get_site_option(\TuurioId\WordPress\PasswordGuard::PASSWORD_WORK_OPTION);
        if (!is_string($hash) || '' === $hash) {
            $hash = wp_hash_password(wp_generate_password(32, \true, \true));
            update_site_option(\TuurioId\WordPress\PasswordGuard::PASSWORD_WORK_OPTION, $hash);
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
    public static function record_override(\WP_User $user): void
    {
        $plugin = null;
        try {
            $plugin = self::overriding_plugin();
        } catch (\Throwable) {
            $plugin = null;
        }
        // A network option: the lock holds for the whole network, and the diagnosis of the network reads it.
        update_site_option(\TuurioId\WordPress\PasswordGuard::OVERRIDDEN_OPTION, array(
            'at' => time(),
            'plugin' => $plugin,
            // Tells two cases of the same second apart, so that "Mark as seen" marks only the one shown
            // (ANF-KERN-638 (a)).
            'case' => wp_generate_uuid4(),
        ));
        \TuurioId\WordPress\PasswordGuard::log('warning', 'tuurio-id.wp-guard.lock-overridden', array('account' => (string) $user->ID, 'pool' => \TuurioId\WordPress\Plugin::ACCOUNT_POOL, 'plugin' => $plugin ?? ''));
    }
}
