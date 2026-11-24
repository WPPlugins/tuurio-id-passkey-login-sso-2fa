<?php

/**
 * The sign of an open run of the guided way: the time it started and a short code.
 *
 * Use case UC-01 (step 3). Requirement ANF-KERN-602 (d): while a run is open, the setup page shows a
 * sign that stays the same at every step of the run.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
/**
 * Keeps the sign of the open run for the administrator who sees it, and forgets it once no run is open.
 *
 * Tuurio's pages open in a window that keeps its link back to the setup page, so that the plugin can
 * close that window at the end of the run, also after a reload. While the run is open, a page in that
 * window could lead the setup page elsewhere, for example to a copy of the sign-in of WordPress. A copy
 * cannot read the setup page, so it does not know the sign; an administrator who returns to the tab
 * and misses the sign can tell the copy from the page. The sign is no secret and no proof: it holds
 * nothing of Tuurio's run (its identifiers never reach the browser, ANF-KERN-602 (c)), and it only
 * serves the administrator's eye.
 *
 * The sign is kept as user meta of the administrator, under the plugin's prefix, so that removing the
 * plugin's data removes it as well.
 */
final class GuidedSign
{
    /**
     * The key of the user meta: the start of the run as a Unix time, a vertical bar, the code.
     */
    public const META_KEY = 'tuurio_id_guided_sign';
    /**
     * The characters of the code: capital letters and digits that cannot be mistaken for one another.
     */
    private const ALPHABET = 'ACDEFHJKLMNPRTUVWXY34679';
    /**
     * The number of characters of the code.
     */
    private const LENGTH = 4;
    /**
     * Returns the sign of the open run, made at its first showing, or forgets it when no run is open.
     *
     * @param bool $open True if a run of the guided way is open.
     *
     * @return array{time: string, code: string}|null The time the run started, in the website's time
     *                                                format, and the code; null without an open run
     *                                                or without a signed-in account.
     */
    public static function follow(bool $open): ?array
    {
        $user = get_current_user_id();
        if (0 === $user) {
            return null;
        }
        $stored = get_user_meta($user, self::META_KEY, \true);
        if (!$open) {
            if ('' !== $stored && \false !== $stored) {
                delete_user_meta($user, self::META_KEY);
            }
            return null;
        }
        if (is_string($stored) && 1 === preg_match('/^(\d{1,12})\|([' . self::ALPHABET . ']{' . self::LENGTH . '})$/', $stored, $match)) {
            return self::sign((int) $match[1], $match[2]);
        }
        $code = '';
        for ($place = 0; $place < self::LENGTH; ++$place) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }
        $now = time();
        update_user_meta($user, self::META_KEY, $now . '|' . $code);
        return self::sign($now, $code);
    }
    /**
     * Writes the sign for the page.
     *
     * @param int    $started The start of the run, as a Unix time.
     * @param string $code    The code.
     *
     * @return array{time: string, code: string} The time in the website's format and the code.
     */
    private static function sign(int $started, string $code): array
    {
        $format = get_option('time_format');
        return array('time' => (string) wp_date(is_string($format) && '' !== $format ? $format : 'H:i', $started), 'code' => $code);
    }
}
