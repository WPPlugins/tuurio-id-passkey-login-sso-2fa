<?php

/**
 * The counters at the menu of the plugin.
 *
 * Use cases UC-03 and UC-20. Requirement ANF-WP-516 (b): if something waits for an administrator, the
 * menu of the plugin shows a counter with the sum; "Accounts and approvals" shows the number of people
 * in the waiting room and of open four-eyes requests, "Other plugins" the number of open decisions
 * (ANF-WP-217). A counter appears only to accounts that may open the page, tells screen readers what
 * it counts, and is left out at zero.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\OtherPlugins\Decisions;
/**
 * Counts what waits behind an entry of the menu and writes the counter into its label.
 *
 * The numbers are read once per request, when WordPress builds the menu, and only where the caller
 * found that the current account may open the page ({@see \TuurioId\WordPress\AdminPages}); for
 * every other account no number is read at all. A counter counts exactly what lies behind its entry:
 * in a network the entry of a site counts the people who wait on that site, while the four-eyes
 * requests belong to the installation and are counted as a whole. A store that cannot be read gives
 * no counter; the page behind the entry reports the failure.
 *
 * The counter has the form WordPress uses for the comments that await moderation: the visible number
 * is hidden from screen readers, and a text beside it, visible to them only, says what is counted.
 * At zero the label stays as it is, without an empty element.
 */
final class MenuCounts
{
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Counts what waits behind "Accounts and approvals": the people in the waiting room and the open
     * four-eyes requests the current account may approve or withdraw, which are the requests its tab
     * "Two-person approvals" lists; a request about another site is not counted (ANF-WP-516 (b)).
     *
     * @return array{waiting: int, requests: int} The two numbers; both 0 if a store cannot be read.
     */
    public static function accounts(): array
    {
        try {
            $core = CoreServices::instance();
            return array('waiting' => $core->accounts->waitingRoom->waitingCount(is_multisite() ? $core->parts->areas->currentArea() : null), 'requests' => $core->four_eyes->openCountOfCurrent());
        } catch (\RuntimeException) {
            return array('waiting' => 0, 'requests' => 0);
        }
    }
    /**
     * Counts what waits behind "Other plugins": the plugins that need a decision and have none.
     *
     * @return int The number; 0 before the website is connected and if a store cannot be read.
     */
    public static function decisions(): int
    {
        try {
            return count(Decisions::open());
        } catch (\RuntimeException) {
            return 0;
        }
    }
    /**
     * Returns the label of "Accounts and approvals" with its counter.
     *
     * @param string                             $label  The label of the entry, translated.
     * @param array{waiting: int, requests: int} $counts The numbers of {@see self::accounts()}.
     *
     * @return string The label, escaped, with the counter behind it where something waits.
     */
    public static function accounts_label(string $label, array $counts): string
    {
        $spoken = array();
        foreach ($counts as $what => $count) {
            if ($count > 0) {
                $spoken[] = \TuurioId\WordPress\Admin\AdminTexts::menu_count($what, $count);
            }
        }
        return self::label($label, $counts['waiting'] + $counts['requests'], implode(', ', $spoken));
    }
    /**
     * Returns the label of "Other plugins" with its counter.
     *
     * @param string $label The label of the entry, translated.
     * @param int    $count The number of {@see self::decisions()}.
     *
     * @return string The label, escaped, with the counter behind it where something waits.
     */
    public static function decisions_label(string $label, int $count): string
    {
        return self::label($label, $count, $count > 0 ? \TuurioId\WordPress\Admin\AdminTexts::menu_count('decisions', $count) : '');
    }
    /**
     * Returns the label of the menu of the plugin with the sum of its entries.
     *
     * @param string $label The label of the menu.
     * @param int    $sum   The sum of the counters of the entries the current account may open.
     *
     * @return string The label, escaped, with the counter behind it where something waits.
     */
    public static function sum_label(string $label, int $sum): string
    {
        return self::label($label, $sum, $sum > 0 ? \TuurioId\WordPress\Admin\AdminTexts::menu_count('sum', $sum) : '');
    }
    /**
     * Writes a counter behind a label.
     *
     * WordPress prints the label of a menu entry as it is, so everything is escaped here, at the last
     * place before WordPress takes it over.
     *
     * @param string $label  The label, translated.
     * @param int    $count  The number.
     * @param string $spoken What the number counts, for screen readers.
     *
     * @return string The escaped label alone at zero, otherwise with the counter.
     */
    private static function label(string $label, int $count, string $spoken): string
    {
        if ($count < 1) {
            return esc_html($label);
        }
        return esc_html($label) . ' <span class="awaiting-mod count-' . absint($count) . '"><span class="pending-count" aria-hidden="true">' . esc_html(number_format_i18n($count)) . '</span><span class="screen-reader-text">' . esc_html($spoken) . '</span></span>';
    }
}
