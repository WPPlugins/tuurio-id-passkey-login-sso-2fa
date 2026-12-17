<?php

/**
 * The pauses of the own password sign-in after too many failed attempts.
 *
 * Use case UC-12 (step 0). Requirements ANF-WP-212 (failed password attempts limited per account and
 * per IP address with the windows of ANF-KERN-403; the address as ANF-KERN-430 resolves it; the same
 * error for every account and address). Part of the guard of {@see PasswordGuard}.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioIdVendor\Nyholm\Psr7\Factory\Psr17Factory;
use TuurioId\Core\Protection\Api\ClientIp;
use TuurioId\Core\Protection\Api\RateLimiter;
use TuurioId\Core\Session\Api\SignInPaths;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Counts failed attempts per IP address and per account in the core's short-lived store and tells
 * whether a pause holds; a limit that cannot be checked or counted pauses as well.
 */
final class PasswordPause
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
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
    public static function is_paused(string $username): bool
    {
        try {
            $store = \TuurioId\WordPress\CoreServices::instance()->parts->short_lived;
            if (null !== $store->get(self::pause_key(\TuurioId\WordPress\PasswordGuard::BUCKET_IP, self::client_ip()))) {
                return \true;
            }
            $account = self::account_subject($username);
            return null !== $account && null !== $store->get(self::pause_key(\TuurioId\WordPress\PasswordGuard::BUCKET_ACCOUNT, $account));
        } catch (\Throwable $failure) {
            \TuurioId\WordPress\PasswordGuard::log('error', 'tuurio-id.wp-guard.limit-failed', array('error' => $failure::class));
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
    public static function count_failure(string $username): bool
    {
        try {
            $store = \TuurioId\WordPress\CoreServices::instance()->parts->short_lived;
            $limiter = new RateLimiter($store);
            $passed = \false;
            $ip = self::client_ip();
            if (!$limiter->allow(\TuurioId\WordPress\PasswordGuard::BUCKET_IP, $ip, SignInPaths::LIMIT_PER_IP, SignInPaths::WINDOW_SECONDS)) {
                $store->put(self::pause_key(\TuurioId\WordPress\PasswordGuard::BUCKET_IP, $ip), '1', SignInPaths::WINDOW_SECONDS);
                $passed = \true;
            }
            $account = self::account_subject($username);
            if (null !== $account && !$limiter->allow(\TuurioId\WordPress\PasswordGuard::BUCKET_ACCOUNT, $account, SignInPaths::LIMIT_PER_EMAIL, SignInPaths::WINDOW_SECONDS)) {
                $store->put(self::pause_key(\TuurioId\WordPress\PasswordGuard::BUCKET_ACCOUNT, $account), '1', SignInPaths::WINDOW_SECONDS);
                $passed = \true;
            }
            return $passed;
        } catch (\Throwable $failure) {
            \TuurioId\WordPress\PasswordGuard::log('error', 'tuurio-id.wp-guard.limit-failed', array('error' => $failure::class));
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
    public static function pause_error(): \WP_Error
    {
        return new \WP_Error('tuurio_id_paused', esc_html(\TuurioId\WordPress\Wording::text(UserMessage::SignInPaused)));
    }
}
