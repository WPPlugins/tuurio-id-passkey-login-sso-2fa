<?php

/**
 * The start page of the plugin: whether the sign-in runs, and whether the administrator has to act.
 *
 * Use cases UC-03 and UC-20. Requirements ANF-KERN-638 (only administrators reach the page and it
 * changes nothing; the state of the sign-in in one sentence with cause and next step; only what is
 * open, with number and link; the last ten entries of the log; links to the settings, the diagnosis
 * and the other plugins; "nothing is open" is said in words; (e) a box "Help" with the status page of
 * the sign-in service, the support address of the product and the way to the report for support, without
 * advertising and without anything that tracks), ANF-KERN-711, ANF-WP-417, ANF-WP-421 (2) (the menu of the plugin
 * opens this page, before the setup the setup), ANF-WP-402, ANF-WP-413 (components of the
 * administration) and ANF-KERN-612 (a state is a word and a sign, never only a colour).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\AuditEntry;
use TuurioId\Core\Diagnostics\Api\Incident;
use TuurioId\Core\Diagnostics\Api\StartOverview;
use TuurioId\Core\Diagnostics\Api\StartState;
use TuurioId\Core\Settings\Api\SetupState;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Accounts;
use TuurioId\WordPress\AdminPages;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\OtherPlugins\Decisions;
use TuurioId\WordPress\Texts;
use TuurioId\WordPress\Wording;
/**
 * Shows the overview the core reads ({@see \TuurioId\Core\Diagnostics\Api\StartPage}).
 *
 * The page has no form and issues no protection value: it only reads. Its parts follow one pattern
 * for the plugin's pages: a head with the tenant the website is connected with; a box with the state
 * (a sign in a round plaque, the state as a word, one sentence, the part of the sign-in that is affected,
 * the next step); what is open as tiles (its number, what it is, one sentence, one button); the last
 * events, each as a sentence, next to the box "Help"; the other pages as plain links. The colour of the
 * state stands only in the plaque and the word, never as a stripe (Tuurio-ID-Gestaltung, "Rand"). Details stay in the diagnosis. A main button stands only
 * where something is to be done: the diagnosis while the sign-in does not run as it should, otherwise
 * the first entry of the list; with nothing to do the page has none.
 *
 * Until the website is connected the address leads to the setup.
 */
final class StartScreen implements \TuurioId\WordPress\Admin\Screen
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    /**
     * The page's slug.
     */
    public const PAGE = AdminPages::START;
    /**
     * The sentences of the checks of WordPress whose error stops every sign-in through Tuurio
     * (ANF-KERN-638 (a)): a second step of another plugin that is switched on locks the sign-in
     * (ANF-WP-210; a plugin may report it as a conflict with a sign-in through another service), and
     * without cURL the website does not reach Tuurio. Every other finding of WordPress makes the state
     * "runs with limits".
     */
    public const STOPPING = array('second_step', 'second_step_not_asked', 'foreign_sign_in_conflict', 'curl_missing');
    /**
     * What can be open, in the order of the tiles.
     */
    private const OPEN = array(StartOverview::WAITING, StartOverview::APPROVALS, StartOverview::EXTENSIONS, StartOverview::HARDENING);
    /**
     * The anchor of the downloads on the page of the diagnosis, where the report for support is
     * (ANF-KERN-624).
     */
    public const DOWNLOADS_ANCHOR = 'tuurio-id-downloads';
    /**
     * The page prepared by the load hook of this request.
     *
     * @var self|null
     */
    private static ?self $current = null;
    /**
     * Creates the page.
     *
     * @param StartOverview|null $overview The overview, or null for an account that may not read it.
     * @param string             $affected The short title of the check that decides the state, not
     *                                     escaped; empty while everything is in order.
     * @param string             $tenant   The tenant domain the website is connected with, without
     *                                     `https://`.
     * @param string             $service  The name of the sign-in service.
     */
    private function __construct(private readonly ?StartOverview $overview, private readonly string $affected, private readonly string $tenant, private readonly string $service)
    {
    }
    /**
     * Asks the core what the page shows.
     *
     * @param CoreServices $core The core's services.
     *
     * @return self|null The page, or null until the website is connected.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    public static function prepare(CoreServices $core): ?self
    {
        $connection = $core->settings->connection();
        if (SetupState::Connected !== $core->setup->state() || null === $connection) {
            return null;
        }
        $service = \TuurioId\WordPress\Admin\Html::service($core);
        $overview = $core->start_page->overview(count(Decisions::open()), self::STOPPING);
        $reason = $overview?->reason;
        return new self($overview, null === $reason ? '' : \TuurioId\WordPress\Admin\AdminTexts::check_title($reason->check, $service), (string) preg_replace('#^https://#', '', $connection->issuer->value), $service);
    }
    /**
     * Prepares the page and sends its headers, or leads to the setup; hooked last into the page's load
     * hook ({@see AdminPages::LOAD_PRIORITY}).
     */
    public static function load(): void
    {
        self::$current = self::prepare(CoreServices::instance());
        if (null === self::$current) {
            wp_safe_redirect(AdminPages::url(AdminPages::SETUP));
            exit;
        }
        AdminPages::send_headers(self::$current->set_cookies());
    }
    /**
     * Writes the page prepared by the load hook; the callback of the menu entry.
     */
    public static function show(): void
    {
        if (null !== self::$current) {
            self::$current->render();
        }
    }
    /**
     * {@inheritDoc}
     */
    public function set_cookies(): array
    {
        return array();
    }
    /**
     * {@inheritDoc}
     */
    public function render(): void
    {
        echo '<div class="wrap tuurio-id-start">';
        $title = \TuurioId\WordPress\Admin\AdminTexts::start('title', Wording::product());
        $overview = $this->overview;
        if (null === $overview) {
            \TuurioId\WordPress\Admin\Html::head($title);
            \TuurioId\WordPress\Admin\Html::notice('error', Texts::text(UserMessage::OwnLinkNotAllowed));
            echo '</div>';
            return;
        }
        \TuurioId\WordPress\Admin\Html::head($title, Wording::text(UserMessage::SettingsConnectedTenant, $this->tenant));
        $this->state($overview);
        $this->open($overview);
        echo '<div class="tuurio-id-start-columns"><div class="tuurio-id-start-main">';
        $this->events($overview);
        echo '</div>';
        $this->help();
        echo '</div><h2>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start('more')) . '</h2><p class="tuurio-id-start-links">';
        self::link(AdminPages::url(AdminPages::SETTINGS), Texts::text(UserMessage::SettingsMenu));
        self::link(AdminPages::url(AdminPages::DIAGNOSIS), Texts::text(UserMessage::DiagnosisMenu));
        self::link(AdminPages::url(AdminPages::OTHER_PLUGINS), \TuurioId\WordPress\Admin\AdminTexts::diagnosis_tab('plugins'));
        echo '</p></div>';
    }
    /**
     * Writes the box of the state: a sign, the state in one sentence, what is affected and the next
     * step.
     *
     * @param StartOverview $overview The overview.
     */
    private function state(StartOverview $overview): void
    {
        $runs = StartState::Runs === $overview->state;
        $icon = match ($overview->state) {
            StartState::Runs => 'dashicons-yes-alt',
            StartState::Limited => 'dashicons-warning',
            StartState::Stopped => 'dashicons-dismiss',
        };
        $next = match (\true) {
            !$runs => 'next_diagnosis',
            $overview->nothingOpen() => 'next_nothing',
            default => 'next_todo',
        };
        echo '<div class="tuurio-id-status is-' . esc_attr($overview->state->value) . '"><span class="dashicons ' . esc_attr($icon) . '" aria-hidden="true"></span>';
        echo '<div class="tuurio-id-status-text"><p class="tuurio-id-state-word">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start('word_' . $overview->state->value)) . '</p><h2>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start($overview->state->value, $this->service)) . '</h2>';
        if ($runs) {
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start('reason_runs')) . '</p>';
        } else {
            echo '<p class="tuurio-id-status-affected"><strong>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start('affected')) . '</strong> ' . esc_html($this->affected) . '</p>';
        }
        echo '<p class="tuurio-id-status-next"><strong>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start('next')) . '</strong> ' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start($next)) . '</p></div>';
        if (!$runs) {
            echo '<p class="tuurio-id-actions"><a class="button button-primary" href="' . esc_url(AdminPages::url(AdminPages::DIAGNOSIS)) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start('open_diagnosis')) . '</a></p>';
        }
        echo '</div>';
    }
    /**
     * Writes what is open as tiles, each with its number, what it is, one sentence and the page that
     * settles it; with nothing open, the sentence that says so.
     *
     * The tile is the component "figure tile" of the Tuurio-ID-Gestaltung: the number stands as text,
     * the button names where it leads. Only an entry with at least one open item gets a tile
     * (ANF-KERN-638 (b)).
     *
     * @param StartOverview $overview The overview.
     */
    private function open(StartOverview $overview): void
    {
        echo '<h2>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start('todo')) . '</h2>';
        if ($overview->nothingOpen()) {
            echo '<p class="card tuurio-id-nothing-open"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> ' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start('nothing_open')) . '</p>';
            return;
        }
        $main = StartState::Runs === $overview->state;
        echo '<ul class="tuurio-id-tiles tuurio-id-todo">';
        foreach (self::OPEN as $key) {
            $number = $overview->open[$key] ?? 0;
            if ($number < 1) {
                continue;
            }
            echo '<li class="tuurio-id-tile tuurio-id-todo-' . esc_attr($key) . '"><span class="tuurio-id-tile-value">' . esc_html(number_format_i18n($number)) . '</span>';
            echo '<h3 class="tuurio-id-tile-label">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start($key)) . '</h3><p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start($key . '_text')) . '</p>';
            echo '<p class="tuurio-id-actions"><a class="button' . ($main ? ' button-primary' : '') . '" href="' . esc_url(self::address($key)) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start($key . '_button')) . '</a></p></li>';
            $main = \false;
        }
        echo '</ul>';
    }
    /**
     * Writes the last entries of the log, each as a sentence with its time.
     *
     * @param StartOverview $overview The overview.
     */
    private function events(StartOverview $overview): void
    {
        echo '<h2>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start('events')) . '</h2>';
        if (array() === $overview->events) {
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::log_empty()) . '</p>';
            return;
        }
        echo '<ul class="card tuurio-id-facts tuurio-id-start-events">';
        foreach ($overview->events as $entry) {
            echo '<li><time datetime="' . esc_attr(gmdate('Y-m-d\TH:i:s\Z', $entry->at)) . '">' . esc_html(\TuurioId\WordPress\Admin\Html::utc($entry->at)) . '</time> <span>' . esc_html(self::sentence($entry, $this->service)) . '</span></li>';
        }
        echo '</ul><p class="tuurio-id-actions"><a class="button" href="' . esc_url(AdminPages::url(AdminPages::LOG)) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start('open_log')) . '</a></p>';
    }
    /**
     * Writes the box "Help" (ANF-KERN-638 (e)): the status page of the sign-in service, the support
     * address of the product and the way to the report for support.
     *
     * The status page is the fixed one of the core ({@see Incident::STATUS_PAGE}), the same the e-mails
     * about a disruption name (ANF-KERN-505); the support address is the one of this plugin
     * ({@see \TuurioId\WordPress\Plugin::SUPPORT_ADDRESS}, ANF-KERN-711). They carry nothing about the website or the administrator. The report is downloaded in the
     * diagnosis, because a download is a form with a protection value and this page has no form. The
     * box offers nothing and names no plan (ANF-WP-417, STD-803 guidelines 7 and 11).
     */
    private function help(): void
    {
        echo '<aside class="card tuurio-id-help" aria-labelledby="tuurio-id-help-heading"><h2 id="tuurio-id-help-heading">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start('help')) . '</h2><ul>';
        echo '<li><span class="dashicons dashicons-chart-line" aria-hidden="true"></span><div><a href="' . esc_url(Incident::STATUS_PAGE) . '" target="_blank" rel="noopener noreferrer">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start('help_status', $this->service)) . ' <span class="screen-reader-text">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::checklist('new_tab', $this->service)) . '</span><span class="dashicons dashicons-external" aria-hidden="true"></span></a>';
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start('help_status_text', $this->service)) . '</p></div></li>';
        echo '<li><span class="dashicons dashicons-email" aria-hidden="true"></span><div><strong>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start('help_support')) . '</strong> <a href="' . esc_url('mailto:' . \TuurioId\WordPress\Plugin::SUPPORT_ADDRESS) . '">' . esc_html(\TuurioId\WordPress\Plugin::SUPPORT_ADDRESS) . '</a>';
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start('help_support_text')) . '</p></div></li>';
        echo '<li><span class="dashicons dashicons-download" aria-hidden="true"></span><div><strong>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start('help_report')) . '</strong>';
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start('help_report_text')) . '</p><a href="' . esc_url(AdminPages::url(AdminPages::DIAGNOSIS) . '#' . self::DOWNLOADS_ANCHOR) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::start('help_report_link')) . '</a></div></li>';
        echo '</ul></aside>';
    }
    /**
     * Returns the sentence of an entry of the log.
     *
     * The person is the account the entry names as affected, or else the acting one, by the name the
     * plugin's pages use ({@see Accounts::name()}); an account that no longer exists is named by its
     * number. The core passes only important events ({@see \TuurioId\Core\Diagnostics\Api\StartPage::IMPORTANT}),
     * each of which has a sentence; any other would be named as a technical event with its name.
     *
     * @param AuditEntry $entry   The entry.
     * @param string     $service The name of the sign-in service.
     *
     * @return string The sentence, not escaped.
     */
    public static function sentence(AuditEntry $entry, string $service): string
    {
        $account = $entry->account ?? $entry->actor;
        $user = null === $account ? null : Accounts::user($account);
        $name = null === $account ? \TuurioId\WordPress\Admin\AdminTexts::start_event('nobody') : (null === $user ? \TuurioId\WordPress\Admin\AdminTexts::start_event('gone', $account->id) : Accounts::name($user));
        return \TuurioId\WordPress\Admin\AdminTexts::start_event($entry->action, $name, $service);
    }
    /**
     * Returns the address of the page that settles an entry of the list.
     *
     * @param string $key One of the constants of {@see StartOverview}.
     *
     * @return string The absolute address.
     */
    private static function address(string $key): string
    {
        return match ($key) {
            StartOverview::WAITING => AdminPages::url(AdminPages::WAITING),
            StartOverview::APPROVALS => AdminPages::url(AdminPages::APPROVALS),
            StartOverview::EXTENSIONS => AdminPages::url(AdminPages::OTHER_PLUGINS),
            default => AdminPages::tab(AdminPages::SETTINGS, 'my-account'),
        };
    }
    /**
     * Writes a link to another page of the plugin as a plain link.
     *
     * @param string $address The address.
     * @param string $label   The label; it is escaped here.
     */
    private static function link(string $address, string $label): void
    {
        echo '<a href="' . esc_url($address) . '">' . esc_html($label) . '</a> ';
    }
    // phpcs:enable
}
