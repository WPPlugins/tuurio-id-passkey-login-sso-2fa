<?php

/**
 * The start page of the plugin: whether the sign-in runs, and whether the administrator has to act.
 *
 * Use cases UC-03 and UC-20. Requirements ANF-KERN-638 (only administrators reach the page and it
 * changes nothing; (a) the state of the sign-in in one sentence with cause and next step, with three
 * values; (a1) three figures, each with a link; (b) only what is open, in two blocks, each line with
 * a sentence, its number and a link; the last ten entries of the log; links to the settings, the
 * diagnosis and the other plugins; "nothing is open" is said in words; (e) a box "Help" with the
 * status page of the sign-in service, the support address of the product and the way to the report
 * for support, without advertising and without anything that tracks), ANF-KERN-746 (f) (no all-clear
 * unless every check ran), ANF-KERN-711, ANF-WP-417, ANF-WP-421 (2) (the menu of the plugin opens
 * this page, before the setup the setup), ANF-WP-402, ANF-WP-413 (components of the administration)
 * and ANF-KERN-612 (a state is a word and a sign, never only a colour).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\AuditEntry;
use TuurioId\Core\Diagnostics\Api\DiagnosisResult;
use TuurioId\Core\Diagnostics\Api\DiagnosisStatus;
use TuurioId\Core\Diagnostics\Api\Incident;
use TuurioId\Core\Diagnostics\Api\OpenItem;
use TuurioId\Core\Diagnostics\Api\StartFigures;
use TuurioId\Core\Admin\Api\StartOverview;
use TuurioId\Core\Diagnostics\Api\StartState;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\SettingsEditor;
use TuurioId\Core\Settings\Api\SetupState;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Accounts;
use TuurioId\WordPress\AdminPages;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\OtherPlugins\Decisions;
use TuurioId\WordPress\SettingsScreen;
use TuurioId\WordPress\Texts;
use TuurioId\WordPress\Wording;
/**
 * Shows the overview the core reads ({@see \TuurioId\Core\Diagnostics\Api\StartPage}) and arranges
 * ({@see \TuurioId\Core\Admin\Api\StartPageModel}).
 *
 * The page has no form and issues no protection value: it only reads. Its parts follow one pattern
 * for the plugin's pages: a head with the tenant the website is connected with; a box with the state
 * (a sign in a round plaque, the state as a word, one sentence, what is affected, the next step);
 * three figures as tiles, each with its link; what is open in two blocks, "Needs you now" with the
 * urgent points and "When convenient" with everything else, each line with its sentence, its number
 * where there is one, and one link; the last events, each as a sentence, next to the box "Help"; the
 * other pages as plain links. The colour of the state stands only in the plaque and the word, never
 * as a stripe (the Tuurio ID design system, "edge").
 *
 * Which line stands in which block is the decision of the core's administration ({@see StartOverview}); the page only
 * chooses sentence and link. The first block is left out while nothing is urgent. A main button
 * stands only where something is to be done: the diagnosis while the sign-in does not run or the
 * connection could not be checked, otherwise the first urgent point; without an urgent point the
 * page has none.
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
     * without cURL the website does not reach Tuurio. Any other finding of WordPress changes the state
     * only if it is an urgent point.
     */
    public const STOPPING = array('second_step', 'second_step_not_asked', 'foreign_sign_in_conflict', 'curl_missing');
    /**
     * The open things that are counted: their line always shows the number, also a single one. Any
     * other open thing is one state, and its line shows a number only above one (ANF-KERN-638 (b)).
     */
    private const COUNTED = array(OpenItem::APPROVALS, OpenItem::EXTENSIONS, OpenItem::HARDENING, OpenItem::LIMITS);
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
     * @param UserMessage|null   $message  The confirmation that the setup is complete, on the visit the
     *                                     action "Complete setup" leads to (ANF-KERN-637 (c)).
     */
    private function __construct(private readonly ?StartOverview $overview, private readonly string $affected, private readonly string $tenant, private readonly string $service, private readonly ?UserMessage $message = null)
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
        $service = \TuurioId\WordPress\Admin\Html::service();
        $overview = $core->start_page->overview(count(Decisions::open()), self::STOPPING);
        $reason = $overview?->reason;
        // The action "Complete setup" leads here with its confirmation (ANF-KERN-637 (c)).
        $message = \TuurioId\WordPress\Admin\Html::requested_message(array(UserMessage::SetupCompleted));
        return new self($overview, null === $reason ? '' : \TuurioId\WordPress\Admin\CheckTexts::check_title($reason->check, $service), (string) preg_replace('#^https://#', '', $connection->issuer->value), $service, $message);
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
        $title = \TuurioId\WordPress\Admin\StartTexts::start('title', Wording::product());
        $overview = $this->overview;
        if (null === $overview) {
            \TuurioId\WordPress\Admin\Html::head($title);
            \TuurioId\WordPress\Admin\Html::notice('error', Texts::text(UserMessage::OwnLinkNotAllowed));
            echo '</div>';
            return;
        }
        \TuurioId\WordPress\Admin\Html::head($title, Wording::text(UserMessage::SettingsConnectedTenant, $this->tenant));
        \TuurioId\WordPress\Admin\Html::message($this->message, $this->service);
        $this->state($overview);
        $this->figures($overview->figures);
        $this->open($overview);
        self::account_guide($this->service);
        echo '<div class="tuurio-id-start-columns"><div class="tuurio-id-start-main">';
        $this->events($overview);
        echo '</div>';
        $this->help();
        echo '</div><h2>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start('more')) . '</h2><p class="tuurio-id-start-links">';
        self::link(AdminPages::url(AdminPages::SETTINGS), Texts::text(UserMessage::SettingsMenu));
        self::link(AdminPages::url(AdminPages::DIAGNOSIS), Texts::text(UserMessage::DiagnosisMenu));
        self::link(AdminPages::url(AdminPages::OTHER_PLUGINS), \TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins_title());
        echo '</p></div>';
    }
    /**
     * Shows how existing users move to the sign-in service, in setup and on the dashboard.
     *
     * This is guidance only. The user confirms a match or an administrator verifies the request
     * (UC-11, UC-20, ANF-KERN-104, ANF-KERN-107, ANF-KERN-637, ANF-KERN-638).
     *
     * @param string $service The name of the sign-in service.
     */
    public static function account_guide(string $service): void
    {
        echo '<details class="card tuurio-id-account-guide"><summary>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start('move_title', $service)) . '</summary>';
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start('move_admin')) . '</p><ol>';
        foreach (array('move_prepare', 'move_confirm', 'move_review', 'move_after') as $step) {
            echo '<li>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start($step, $service));
            if ('move_review' === $step) {
                echo ' <a href="' . esc_url(AdminPages::url(AdminPages::WAITING)) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::waiting_menu()) . '</a>';
            }
            echo '</li>';
        }
        echo '</ol><p><a href="' . esc_url(AdminPages::url(AdminPages::LINKS)) . '">' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start('figure_accounts_link')) . '</a></p></details>';
    }
    /**
     * Writes the box of the state: a sign, the state as a word and in one sentence, what is affected
     * and the next step (ANF-KERN-638 (a)).
     *
     * The sentence follows the state, with one exception the requirement names: while the state is
     * "runs, needs you" because a check of the connection could not run, the sentence says that the
     * connection could not be checked. "All checks passed" stands only while every check ran and is in
     * order (ANF-KERN-746 (f)); a state "runs" with something open says that nothing urgent is open.
     * The button to the diagnosis stands here while the sign-in does not run or the connection could
     * not be checked; any other urgent point has its button in the first block.
     *
     * @param StartOverview $overview The overview.
     */
    private function state(StartOverview $overview): void
    {
        $state = $overview->state;
        $diagnosis = self::leads_to_diagnosis($overview);
        $icon = match ($state) {
            StartState::Runs => 'dashicons-yes-alt',
            StartState::NeedsYou => 'dashicons-info-outline',
            StartState::Stopped => 'dashicons-dismiss',
        };
        $next = match (\true) {
            $diagnosis => 'next_diagnosis',
            StartState::NeedsYou === $state => 'next_urgent',
            $overview->nothingOpen() => 'next_nothing',
            default => 'next_later',
        };
        echo '<div class="tuurio-id-status is-' . esc_attr($state->value) . '"><span class="dashicons ' . esc_attr($icon) . '" aria-hidden="true"></span>';
        echo '<div class="tuurio-id-status-text"><p class="tuurio-id-state-word">' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start('word_' . $state->value)) . '</p><h2>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start(self::connection_unchecked($overview) ? 'not_checked' : $state->value, $this->service)) . '</h2>';
        if (null !== $overview->reason) {
            echo '<p class="tuurio-id-status-affected"><strong>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start('affected')) . '</strong> ' . esc_html($this->affected) . '</p>';
        } elseif (StartState::Runs === $state) {
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start(array() === $overview->findings ? 'reason_runs' : 'reason_runs_open')) . '</p>';
        }
        echo '<p class="tuurio-id-status-next"><strong>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start('next')) . '</strong> ' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start($next)) . '</p></div>';
        if ($diagnosis) {
            echo '<p class="tuurio-id-actions"><a class="button button-primary" href="' . esc_url(AdminPages::url(AdminPages::DIAGNOSIS)) . '">' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start('open_diagnosis')) . '</a></p>';
        }
        echo '</div>';
    }
    /**
     * Says whether the state is "runs, needs you" because a check of the connection could not run.
     *
     * The core names that check as the cause before any other urgent point
     * ({@see \TuurioId\Core\Diagnostics\Api\StartPage}).
     *
     * @param StartOverview $overview The overview.
     *
     * @return bool True if the cause is a check of {@see DiagnosisResult::CONNECTION} that did not run.
     */
    private static function connection_unchecked(StartOverview $overview): bool
    {
        $reason = $overview->reason;
        return StartState::NeedsYou === $overview->state && null !== $reason && DiagnosisStatus::NotChecked === $reason->status && in_array($reason->check, DiagnosisResult::CONNECTION, \true);
    }
    /**
     * Says whether the main button of the page is the one to the diagnosis.
     *
     * @param StartOverview $overview The overview.
     *
     * @return bool True while the sign-in does not run or the connection could not be checked.
     */
    private static function leads_to_diagnosis(StartOverview $overview): bool
    {
        return StartState::Stopped === $overview->state || self::connection_unchecked($overview);
    }
    /**
     * Writes the three figures, each as a tile with its link (ANF-KERN-638 (a1)).
     *
     * The connection shows the state the core determined from the checks of the connection, as a sign
     * and a word, with the time of the last check; it is "in order" only if all of them ran and are in
     * order, which is the core's rule ({@see StartFigures::of()}). The linked accounts show their number
     * and how many of them administer the installation. The waiting room shows how many people wait;
     * they are a figure and no line of a block.
     *
     * @param StartFigures $figures The figures.
     */
    private function figures(StartFigures $figures): void
    {
        $icon = match ($figures->connection) {
            DiagnosisStatus::Ok => 'dashicons-yes-alt',
            DiagnosisStatus::Hint => 'dashicons-info-outline',
            DiagnosisStatus::Error => 'dashicons-dismiss',
            DiagnosisStatus::NotChecked => 'dashicons-clock',
        };
        echo '<h2 class="screen-reader-text">' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start('figures')) . '</h2><ul class="tuurio-id-tiles tuurio-id-figures">';
        echo '<li class="tuurio-id-tile tuurio-id-figure-connection is-' . esc_attr($figures->connection->value) . '"><span class="tuurio-id-tile-value"><span class="dashicons ' . esc_attr($icon) . '" aria-hidden="true"></span> ' . esc_html(\TuurioId\WordPress\Admin\DiagnosisScreen::status($figures->connection)) . '</span>';
        self::tile_rest(\TuurioId\WordPress\Admin\StartTexts::start('figure_connection', $this->service), null === $figures->connectionCheckedAt ? '' : \TuurioId\WordPress\Admin\StartTexts::start('figure_checked', \TuurioId\WordPress\Admin\Html::utc($figures->connectionCheckedAt)), AdminPages::url(AdminPages::DIAGNOSIS), \TuurioId\WordPress\Admin\StartTexts::start('open_diagnosis'));
        echo '<li class="tuurio-id-tile tuurio-id-figure-accounts"><span class="tuurio-id-tile-value">' . esc_html(number_format_i18n($figures->linked)) . '</span>';
        self::tile_rest(\TuurioId\WordPress\Admin\AdminTexts::links_menu(), \TuurioId\WordPress\Admin\StartTexts::start('figure_administrators', number_format_i18n($figures->administrators)), AdminPages::url(AdminPages::LINKS), \TuurioId\WordPress\Admin\StartTexts::start('figure_accounts_link'));
        echo '<li class="tuurio-id-tile tuurio-id-figure-waiting"><span class="tuurio-id-tile-value">' . esc_html(number_format_i18n($figures->waiting)) . '</span>';
        self::tile_rest(\TuurioId\WordPress\Admin\StartTexts::start('figure_waiting'), $figures->waiting < 1 ? \TuurioId\WordPress\Admin\StartTexts::start('figure_nobody_waits') : \TuurioId\WordPress\Admin\AdminTexts::menu_count('waiting', $figures->waiting), AdminPages::url(AdminPages::WAITING), \TuurioId\WordPress\Admin\StartTexts::start('waiting_button'));
        echo '</ul>';
    }
    /**
     * Writes the label, the sentence and the link of a tile and closes it.
     *
     * @param string $label   The label; it is escaped here.
     * @param string $text    The sentence under it, or an empty string for none; it is escaped here.
     * @param string $address The address of the link.
     * @param string $link    The text of the link, which names where it leads; it is escaped here.
     */
    private static function tile_rest(string $label, string $text, string $address, string $link): void
    {
        echo '<h3 class="tuurio-id-tile-label">' . esc_html($label) . '</h3>';
        if ('' !== $text) {
            echo '<p>' . esc_html($text) . '</p>';
        }
        echo '<a href="' . esc_url($address) . '">' . esc_html($link) . '</a></li>';
    }
    /**
     * Writes what is open in two blocks, or the sentence that nothing is open (ANF-KERN-638 (b)).
     *
     * The first block holds the urgent points and is left out while there is none; its first line
     * carries the main button of the page, unless that button leads to the diagnosis
     * ({@see self::leads_to_diagnosis()}). The second block says that the sign-in runs without its
     * points. Which result and which item is urgent is the core's decision.
     *
     * @param StartOverview $overview The overview.
     */
    private function open(StartOverview $overview): void
    {
        if ($overview->nothingOpen()) {
            echo '<p class="card tuurio-id-nothing-open"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> ' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start('all_done')) . '</p>';
            return;
        }
        $urgent = self::urgent_lines($overview, $this->service);
        $other = array_map(fn(OpenItem $item): array => $this->item_line($item, $overview), $overview->otherItems());
        $hints = $overview->otherFindings();
        if (array() !== $hints) {
            // The other results of the diagnosis stand in one line with their number; the diagnosis
            // shows each with its next step (ANF-KERN-638 (b)).
            $other[] = array('key' => 'diagnosis-hints', 'title' => \TuurioId\WordPress\Admin\StartTexts::start('diagnosis_hints'), 'lines' => array(\TuurioId\WordPress\Admin\StartTexts::start('diagnosis_hints_text')), 'count' => count($hints), 'address' => AdminPages::url(AdminPages::DIAGNOSIS), 'label' => \TuurioId\WordPress\Admin\StartTexts::start('open_diagnosis'));
        }
        if (array() !== $urgent) {
            self::block('urgent', '', $urgent, !self::leads_to_diagnosis($overview));
        }
        if (array() !== $other) {
            self::block('later', \TuurioId\WordPress\Admin\StartTexts::start('later_lead'), $other, \false);
        }
    }
    /**
     * Returns the lines of the urgent points, for the first block of this page and for the short check
     * of the last step of the setup, which shows the same points (ANF-KERN-638 (a), ANF-KERN-637 (c)).
     *
     * @param StartOverview $overview The overview.
     * @param string        $service  The name of the sign-in service.
     *
     * @return list<array{key: string, title: string, lines: list<string>, count: int|null, address: string, label: string}> The
     *         lines, not escaped: first the results of the diagnosis, then the open things.
     */
    public static function urgent_lines(StartOverview $overview, string $service): array
    {
        $page = new self($overview, '', '', $service);
        return array_merge(array_map($page->finding_line(...), $overview->urgentFindings()), array_map(fn(OpenItem $item): array => $page->item_line($item, $overview), $overview->urgentItems()));
    }
    /**
     * Writes one block of open points: its heading, its sentence and one line per point.
     *
     * A line has the number of the point where it is counted, what is open, the sentences that explain
     * it and one link to the page that settles it.
     *
     * @param string                                                                                                        $block `urgent` or `later`; the key of the heading and the class of the list.
     * @param string                                                                                                        $lead  The sentence under the heading, or an empty string for none; it is escaped here.
     * @param list<array{key: string, title: string, lines: list<string>, count: int|null, address: string, label: string}> $lines The lines, not escaped.
     * @param bool                                                                                                          $main  Whether the first line carries the main button of the page.
     */
    private static function block(string $block, string $lead, array $lines, bool $main): void
    {
        echo '<h2>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start($block)) . '</h2>';
        if ('' !== $lead) {
            echo '<p class="tuurio-id-open-lead">' . esc_html($lead) . '</p>';
        }
        echo '<ul class="card tuurio-id-open tuurio-id-open-' . esc_attr($block) . '">';
        foreach ($lines as $line) {
            echo '<li class="tuurio-id-open-' . esc_attr($line['key']) . '">';
            if (null !== $line['count']) {
                echo '<span class="tuurio-id-open-count">' . esc_html(number_format_i18n($line['count'])) . '</span>';
            }
            echo '<div class="tuurio-id-open-text"><h3>' . esc_html($line['title']) . '</h3>';
            foreach ($line['lines'] as $sentence) {
                echo '<p>' . esc_html($sentence) . '</p>';
            }
            echo '</div><a class="button' . ($main ? ' button-primary' : '') . '" href="' . esc_url($line['address']) . '">' . esc_html($line['label']) . '</a></li>';
            $main = \false;
        }
        echo '</ul>';
    }
    /**
     * Returns the line of a result of the diagnosis that is not in order.
     *
     * @param DiagnosisResult $result The result.
     *
     * @return array{key: string, title: string, lines: list<string>, count: int|null, address: string, label: string} The
     *         line, not escaped: the name of the check, its sentences as the diagnosis shows them, and the
     *         link to the diagnosis.
     */
    private function finding_line(DiagnosisResult $result): array
    {
        return array('key' => 'check-' . strtolower($result->check), 'title' => \TuurioId\WordPress\Admin\CheckTexts::check_title($result->check, $this->service), 'lines' => \TuurioId\WordPress\Admin\DiagnosisScreen::lines($result, $this->service), 'count' => null, 'address' => AdminPages::url(AdminPages::DIAGNOSIS), 'label' => \TuurioId\WordPress\Admin\StartTexts::start('open_diagnosis'));
    }
    /**
     * Returns the line of an open thing that is no result of the diagnosis.
     *
     * The sender details take their texts from the core (ANF-KERN-742 (b)); in a network the sentence
     * speaks of the sites and the link leads to the first area without them (ANF-WP-422 (2), (5)). A
     * thing under an identifier this page has no sentence for is named with that identifier and leads
     * to the diagnosis, so that nothing a part of the plugin reports as open is hidden.
     *
     * @param OpenItem      $item     The open thing.
     * @param StartOverview $overview The overview, for the first area without sender details.
     *
     * @return array{key: string, title: string, lines: list<string>, count: int|null, address: string, label: string} The
     *         line, not escaped. The number stands where the things are counted
     *         ({@see self::COUNTED}), elsewhere only above one.
     */
    private function item_line(OpenItem $item, StartOverview $overview): array
    {
        [$title, $lines, $address, $label] = match ($item->id) {
            OpenItem::APPROVALS => array(\TuurioId\WordPress\Admin\StartTexts::start('approvals'), array(), AdminPages::url(AdminPages::APPROVALS), \TuurioId\WordPress\Admin\StartTexts::start('approvals_button')),
            OpenItem::FOUR_EYES_OFF => array(\TuurioId\WordPress\Admin\StartTexts::start('four_eyes_off'), array(\TuurioId\WordPress\Admin\StartTexts::start('four_eyes_off_text')), AdminPages::tab(AdminPages::SETTINGS, 'security'), \TuurioId\WordPress\Admin\StartTexts::start('four_eyes_off_button')),
            OpenItem::EXTENSIONS => array(\TuurioId\WordPress\Admin\StartTexts::start('extensions'), array(), AdminPages::url(AdminPages::OTHER_PLUGINS), \TuurioId\WordPress\Admin\StartTexts::start('extensions_button')),
            OpenItem::HARDENING => array(\TuurioId\WordPress\Admin\StartTexts::start('hardening'), array(), AdminPages::tab(AdminPages::SETTINGS, 'my-account'), \TuurioId\WordPress\Admin\StartTexts::start('hardening_button')),
            OpenItem::SENDER => array(Texts::text(UserMessage::SenderOpenTitle), array(is_multisite() ? \TuurioId\WordPress\Admin\SetupFlowTexts::sender_open_sites() : Texts::text(UserMessage::SenderOpenText)), self::sender_address($overview->senderArea), Texts::text(UserMessage::SenderOpenButton)),
            OpenItem::LIMITS => array(\TuurioId\WordPress\Admin\StartTexts::start('limits'), array(), AdminPages::url(AdminPages::LIMITS), \TuurioId\WordPress\Admin\StartTexts::start('limits_button')),
            // The note after the update is confirmed in the tab "New accounts" (ANF-KERN-607 "Update").
            OpenItem::UPDATE_NOTE => array(Texts::text(UserMessage::UpdateNoteEntriesTitle), array(), AdminPages::tab(AdminPages::SETTINGS, SettingsScreen::NEW_ACCOUNTS) . '#' . \TuurioId\WordPress\Admin\UpdateNoteBox::ANCHOR, \TuurioId\WordPress\Admin\SettingsTexts::settings_group('accounts')),
            default => array(\TuurioId\WordPress\Admin\StartTexts::start('other_item', $item->id), array(), AdminPages::url(AdminPages::DIAGNOSIS), \TuurioId\WordPress\Admin\StartTexts::start('open_diagnosis')),
        };
        return array('key' => $item->id, 'title' => $title, 'lines' => $lines, 'count' => in_array($item->id, self::COUNTED, \true) || $item->count > 1 ? $item->count : null, 'address' => $address, 'label' => $label);
    }
    /**
     * Writes the last entries of the log, each as a sentence with its time.
     *
     * @param StartOverview $overview The overview.
     */
    private function events(StartOverview $overview): void
    {
        echo '<h2>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start('events')) . '</h2>';
        if (array() === $overview->events) {
            echo '<p class="card tuurio-id-start-events">' . esc_html(\TuurioId\WordPress\Admin\LogTexts::log_empty()) . '</p>';
            return;
        }
        echo '<ul class="card tuurio-id-facts tuurio-id-start-events">';
        foreach ($overview->events as $entry) {
            echo '<li><time datetime="' . esc_attr(gmdate('Y-m-d\TH:i:s\Z', $entry->at)) . '">' . esc_html(\TuurioId\WordPress\Admin\Html::utc($entry->at)) . '</time> <span>' . esc_html(self::sentence($entry, $this->service)) . '</span></li>';
        }
        echo '</ul><p class="tuurio-id-actions"><a class="button" href="' . esc_url(AdminPages::url(AdminPages::LOG)) . '">' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start('open_log')) . '</a></p>';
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
        echo '<aside class="tuurio-id-help" aria-labelledby="tuurio-id-help-heading"><h2 id="tuurio-id-help-heading">' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start('help')) . '</h2><ul class="card">';
        echo '<li><span class="dashicons dashicons-chart-line" aria-hidden="true"></span><div>';
        \TuurioId\WordPress\Admin\ExternalLink::write(Incident::STATUS_PAGE, \TuurioId\WordPress\Admin\StartTexts::start('help_status', $this->service));
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start('help_status_text', $this->service)) . '</p></div></li>';
        echo '<li><span class="dashicons dashicons-email" aria-hidden="true"></span><div><strong>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start('help_support')) . '</strong> <a href="' . esc_url('mailto:' . \TuurioId\WordPress\Plugin::SUPPORT_ADDRESS) . '">' . esc_html(\TuurioId\WordPress\Plugin::SUPPORT_ADDRESS) . '</a>';
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start('help_support_text')) . '</p></div></li>';
        echo '<li><span class="dashicons dashicons-download" aria-hidden="true"></span><div><strong>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start('help_report')) . '</strong>';
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start('help_report_text')) . '</p><a href="' . esc_url(AdminPages::url(AdminPages::DIAGNOSIS) . '#' . self::DOWNLOADS_ANCHOR) . '">' . esc_html(\TuurioId\WordPress\Admin\StartTexts::start('help_report_link')) . '</a></div></li>';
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
        $name = null === $account ? \TuurioId\WordPress\Admin\StartTexts::start_event('nobody') : (null === $user ? \TuurioId\WordPress\Admin\StartTexts::start_event('gone', $account->id) : Accounts::name($user));
        return \TuurioId\WordPress\Admin\StartTexts::start_event($entry->action, $name, $service);
    }
    /**
     * Returns the address of the field of the sender details.
     *
     * @param string|null $area The area, or null for the current one.
     *
     * @return string The tab "Help and e-mails" of the area, at the field (ANF-WP-422 (2), ANF-WP-516 (a)).
     */
    public static function sender_address(?string $area): string
    {
        $args = null === $area ? array() : array(SettingsScreen::AREA_PARAMETER => $area);
        return AdminPages::tab(AdminPages::SETTINGS, SettingsScreen::HELP_MAILS, $args) . '#' . SettingsEditor::fieldName(CoreSettings::MAIL_FOOTER);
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
