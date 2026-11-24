<?php

/**
 * The plugin's log, page by page.
 *
 * Use case UC-40. Requirements ANF-WP-414 (the log readable only in the plugin's administration with
 * `manage_options`, times in UTC), ANF-KERN-631 (only administrators of the installation read it; a
 * refused reading is logged), ANF-KERN-433, ANF-WP-106 and ANF-WP-413.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Binding\Api\AuditEntry;
use TuurioId\Core\Binding\Api\AuditQuery;
use TuurioId\Core\Diagnostics\Api\AuditReader;
use TuurioId\WordPress\AdminPages;
use TuurioId\WordPress\CoreServices;
/**
 * Shows the entries of the log as the core's reader gives them, the newest first, a page at a time.
 *
 * The next page holds the entries before the last one shown; a later page leads back to the newest.
 * The core answers only an administrator of the installation; for anyone else it returns nothing and
 * logs the refusal, and the page says that the log is not available. Every value of an entry is
 * escaped where it is written.
 *
 * A search, a period and the number of entries per page narrow what is shown. The period is the
 * reader's own filter; the search compares the event and the line of each entry the reader gives,
 * so it reads the log in portions and stops after {@see self::SCAN} entries of one request, with a
 * link that goes on from there. Nothing of it changes the log or who may read it.
 */
final class LogScreen implements \TuurioId\WordPress\Admin\Screen
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    use \TuurioId\WordPress\Admin\Loads;
    /**
     * The page's slug.
     */
    public const PAGE = AdminPages::LOG;
    /**
     * Query parameter with the identifier of the last entry of the previous page.
     */
    public const AFTER_PARAMETER = 'tuurio-id-after';
    /**
     * Query parameter with the text to search for.
     */
    public const SEARCH_PARAMETER = 'tuurio-id-q';
    /**
     * Query parameter with the period, one of the keys of {@see self::PERIODS}.
     */
    public const PERIOD_PARAMETER = 'tuurio-id-period';
    /**
     * Query parameter with the number of entries per page, one of {@see self::SIZES}.
     */
    public const SIZE_PARAMETER = 'tuurio-id-size';
    /**
     * Entries per page, unless the address names another number.
     */
    public const ENTRIES = 100;
    /**
     * The numbers of entries per page the page offers.
     */
    public const SIZES = array(25, 50, 100, 200);
    /**
     * The periods the page offers, each with its length in seconds.
     */
    public const PERIODS = array('day' => 86400, 'week' => 604800, 'month' => 2592000);
    /**
     * The most entries one request reads while it searches.
     */
    public const SCAN = 2000;
    /**
     * The entries the page asks the reader for at once.
     */
    private const PORTION = 200;
    /**
     * The longest text the page searches for, in characters.
     */
    private const SEARCH_LENGTH = 100;
    /**
     * Creates the page.
     *
     * @param list<AuditEntry>|null $entries The entries, or null if the account may not read the log.
     * @param string|null           $next    The identifier of the last entry, if a further page follows.
     * @param bool                  $later   True on a page after the first one.
     * @param string                $search  The text searched for, or an empty string.
     * @param string                $period  A key of {@see self::PERIODS}, or an empty string for the whole log.
     * @param int                   $size    The entries per page.
     * @param string|null           $resume  The identifier of the last entry read, if the search
     *                                       stopped at its limit before the end of the log.
     * @param int                   $read    The number of entries the search read.
     */
    private function __construct(private readonly ?array $entries, private readonly ?string $next, private readonly bool $later = \false, private readonly string $search = '', private readonly string $period = '', private readonly int $size = self::ENTRIES, private readonly ?string $resume = null, private readonly int $read = 0)
    {
    }
    /**
     * {@inheritDoc}
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request of the page.
     *
     * @throws \RuntimeException If the log table fails.
     */
    public static function prepare(CoreServices $core, ServerRequestInterface $request): \TuurioId\WordPress\Admin\Screen
    {
        return self::after($core, \TuurioId\WordPress\Admin\Html::requested_text(self::AFTER_PARAMETER), \TuurioId\WordPress\Admin\Html::requested_text(self::SEARCH_PARAMETER), \TuurioId\WordPress\Admin\Html::requested(self::PERIOD_PARAMETER), (int) \TuurioId\WordPress\Admin\Html::requested(self::SIZE_PARAMETER));
    }
    /**
     * Reads one page of the log.
     *
     * @param CoreServices $core   The core's services.
     * @param string       $after  The identifier of the last entry of the previous page, or an empty
     *                             string for the first page.
     * @param string       $search The text to search for in the event and the line of an entry, or an
     *                             empty string for every entry.
     * @param string       $period A key of {@see self::PERIODS}; anything else stands for the whole log.
     * @param int          $size   The entries per page; a number that is not offered stands for
     *                             {@see self::ENTRIES}.
     *
     * @return self The page.
     *
     * @throws \RuntimeException If the log table fails.
     */
    public static function after(CoreServices $core, string $after, string $search = '', string $period = '', int $size = self::ENTRIES): self
    {
        // Cut by characters without the extension mbstring, which the plugin does not require; a text
        // that is no valid UTF-8 is cut by bytes.
        $search = trim($search);
        $search = 1 === preg_match('/^.{0,' . self::SEARCH_LENGTH . '}/us', $search, $cut) ? $cut[0] : substr($search, 0, self::SEARCH_LENGTH);
        $period = isset(self::PERIODS[$period]) ? $period : '';
        $size = in_array($size, self::SIZES, \true) ? $size : self::ENTRIES;
        $since = '' === $period ? null : time() - self::PERIODS[$period];
        $cursor = '' === $after ? null : $after;
        $found = array();
        $next = null;
        $resume = null;
        $read = 0;
        while (\true) {
            $portion = $core->audit_reader->read(new AuditQuery(since: $since, afterId: $cursor, limit: self::PORTION, newestFirst: \true));
            if (null === $portion) {
                return new self(null, null);
            }
            foreach ($portion as $entry) {
                ++$read;
                $cursor = $entry->id;
                if ('' !== $search && !self::matches($entry, $search)) {
                    continue;
                }
                if (count($found) === $size) {
                    // One entry more than the page holds: a further page follows the last one shown.
                    $next = $found[$size - 1]->id;
                    break 2;
                }
                $found[] = $entry;
            }
            if (count($portion) < self::PORTION || null === $cursor) {
                break;
            }
            if ($read >= self::SCAN) {
                $resume = $cursor;
                break;
            }
        }
        return new self($found, $next, '' !== $after, $search, $period, $size, $resume, $read);
    }
    /**
     * Tells whether an entry holds the text searched for, in its event or in its line.
     *
     * @param AuditEntry $entry  The entry.
     * @param string     $search The text, not empty.
     *
     * @return bool True if the entry matches, whatever the case of the letters A to Z.
     */
    private static function matches(AuditEntry $entry, string $search): bool
    {
        return \false !== stripos($entry->action . ' ' . (AuditReader::asText(array($entry))[0] ?? ''), $search);
    }
    /**
     * {@inheritDoc}
     */
    public function set_cookies(): array
    {
        return array();
    }
    /**
     * Returns the address of the page with what narrows it.
     *
     * @param string|null $after The identifier of the last entry of the previous page, or null for the
     *                           first page.
     *
     * @return string The absolute address.
     */
    private function address(?string $after = null): string
    {
        $args = array();
        if (null !== $after) {
            $args[self::AFTER_PARAMETER] = $after;
        }
        if ('' !== $this->search) {
            $args[self::SEARCH_PARAMETER] = $this->search;
        }
        if ('' !== $this->period) {
            $args[self::PERIOD_PARAMETER] = $this->period;
        }
        if (self::ENTRIES !== $this->size) {
            $args[self::SIZE_PARAMETER] = (string) $this->size;
        }
        return AdminPages::url(self::PAGE, '', $args);
    }
    /**
     * Writes the form that narrows the page: the search, the period and the entries per page.
     *
     * The form only selects what the page shows, so it is sent with `GET` and changes nothing.
     */
    private function filter(): void
    {
        $narrowed = '' !== $this->search || '' !== $this->period || self::ENTRIES !== $this->size;
        echo '<form method="get" class="tuurio-id-log-filter" action="' . esc_url(is_multisite() ? network_admin_url('admin.php') : admin_url('admin.php')) . '">';
        echo '<input type="hidden" name="page" value="' . esc_attr(self::PAGE) . '">';
        echo '<p><label for="tuurio-id-log-search">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::log_filter('search')) . '</label> <input type="search" id="tuurio-id-log-search" name="' . esc_attr(self::SEARCH_PARAMETER) . '" value="' . esc_attr($this->search) . '" maxlength="' . esc_attr((string) self::SEARCH_LENGTH) . '" aria-describedby="tuurio-id-log-search-hint"></p>';
        echo '<p><label for="tuurio-id-log-period">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::log_filter('period')) . '</label> <select id="tuurio-id-log-period" name="' . esc_attr(self::PERIOD_PARAMETER) . '">';
        foreach (array_merge(array(''), array_keys(self::PERIODS)) as $period) {
            echo '<option value="' . esc_attr($period) . '"' . ($period === $this->period ? ' selected' : '') . '>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::log_filter('' === $period ? 'all' : $period)) . '</option>';
        }
        echo '</select></p>';
        echo '<p><label for="tuurio-id-log-size">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::log_filter('size')) . '</label> <select id="tuurio-id-log-size" name="' . esc_attr(self::SIZE_PARAMETER) . '">';
        foreach (self::SIZES as $size) {
            echo '<option value="' . esc_attr((string) $size) . '"' . ($size === $this->size ? ' selected' : '') . '>' . esc_html((string) $size) . '</option>';
        }
        echo '</select></p>';
        echo '<p><button type="submit" class="button">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::log_filter('apply')) . '</button>';
        if ($narrowed) {
            echo ' <a class="button-link" href="' . esc_url(AdminPages::url(self::PAGE)) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::log_filter('reset')) . '</a>';
        }
        echo '</p><p class="description" id="tuurio-id-log-search-hint">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::log_filter('hint')) . '</p></form>';
    }
    /**
     * Writes the ways on: back to the newest entries, on to older ones, or on with a search that
     * stopped at its limit.
     */
    private function ways(): void
    {
        if (null === $this->next && null === $this->resume && !$this->later) {
            return;
        }
        if (null === $this->next && null !== $this->resume) {
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::log_search_read($this->read)) . '</p>';
        }
        echo '<p class="tuurio-id-buttons">';
        if ($this->later) {
            echo '<a class="button" href="' . esc_url($this->address()) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::log_newest()) . '</a> ';
        }
        if (null !== $this->next) {
            echo '<a class="button" href="' . esc_url($this->address($this->next)) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::log_older()) . '</a>';
        } elseif (null !== $this->resume) {
            echo '<a class="button" href="' . esc_url($this->address($this->resume)) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::log_filter('search_on')) . '</a>';
        }
        echo '</p>';
    }
    /**
     * {@inheritDoc}
     */
    public function render(): void
    {
        echo '<div class="wrap tuurio-id-log">';
        \TuurioId\WordPress\Admin\Html::head(\TuurioId\WordPress\Admin\AdminTexts::log_title());
        if (null === $this->entries) {
            \TuurioId\WordPress\Admin\Html::notice('error', \TuurioId\WordPress\Admin\AdminTexts::log_refused());
            echo '</div>';
            return;
        }
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::log_intro()) . '</p>';
        $this->filter();
        if (array() === $this->entries) {
            $narrowed = '' !== $this->search || '' !== $this->period;
            echo '<p><strong>' . esc_html($narrowed ? \TuurioId\WordPress\Admin\AdminTexts::log_filter('none') : \TuurioId\WordPress\Admin\AdminTexts::log_empty()) . '</strong></p>';
            // Older entries may have been deleted after their period meanwhile; the newest stay reachable.
            $this->ways();
            echo '</div>';
            return;
        }
        echo '<table class="widefat striped tuurio-id-log-table"><thead><tr><th scope="col">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::log_time()) . '</th><th scope="col">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::log_event()) . '</th><th scope="col">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::log_details()) . '</th></tr></thead><tbody>';
        foreach ($this->entries as $entry) {
            $line = AuditReader::asText(array($entry))[0] ?? '';
            echo '<tr><td><time datetime="' . esc_attr(gmdate('Y-m-d\TH:i:s\Z', $entry->at)) . '">' . esc_html(\TuurioId\WordPress\Admin\Html::utc($entry->at)) . '</time></td><td><code>' . esc_html($entry->action) . '</code></td><td>' . esc_html($line) . '</td></tr>';
        }
        echo '</tbody></table>';
        $this->ways();
        echo '</div>';
    }
    // phpcs:enable
}
