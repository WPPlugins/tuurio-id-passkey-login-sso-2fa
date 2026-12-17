<?php

/**
 * The last step of the setup page: the short check, the list of what is left, the completion and,
 * after it, what is set up.
 *
 * Use case UC-01, step 9. Requirements ANF-KERN-637 (c), (d) (the last step: short check, list,
 * "Complete setup", what is set up afterwards), ANF-KERN-638 (a), (b), ANF-KERN-426, ANF-KERN-634 (1)
 * (the limits that apply, with the way to their page), ANF-KERN-431 (the client secret is not shown) and
 * ANF-KERN-612 (links to other pages of the plugin into a new tab). Part of {@see SetupScreen}.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Diagnostics\Api\DiagnosisStatus;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\SetupPrerequisite;
use TuurioId\Core\Settings\Api\TuurioLinks;
use TuurioId\Core\Settings\Api\TuurioTarget;
use TuurioId\WordPress\Admin\DiagnosisTexts;
use TuurioId\WordPress\Admin\GuidedSetupTexts;
use TuurioId\WordPress\Admin\LimitsTexts;
use TuurioId\WordPress\Admin\SettingsTexts;
use TuurioId\WordPress\Admin\SetupFlowTexts;
use TuurioId\WordPress\Admin\SetupTexts;
use TuurioId\WordPress\Admin\StartScreen;
use TuurioId\WordPress\Admin\StartTexts;
use TuurioId\WordPress\Admin\ExternalLink;
use TuurioId\WordPress\Admin\Html;
use TuurioId\WordPress\Admin\OwnAccountCard;
/**
 * Writes the step from what {@see SetupScreen} prepared; every value is escaped where it is printed.
 */
final class SetupLastStep
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    /**
     * Takes what the setup page prepared for the last step.
     *
     * @param array{completed: bool, connection: DiagnosisStatus, linked: bool, prevented: bool, urgent: list<array{key: string, title: string, lines: list<string>, count: int|null, address: string, label: string}>, missing: list<SetupPrerequisite>, form: FormToken|null, limits: int, limits_open: bool}|null $last    The last step, as {@see SetupScreen::last()} builds it.
     * @param OwnAccountCard|null                                                                                                                                                                                                                                                                                    $own     The own account.
     * @param string                                                                                                                                                                                                                                                                                                 $service The name of the sign-in service.
     * @param array<string, mixed>                                                                                                                                                                                                                                                                                   $stored  The stored settings, for what is set up.
     * @param array{plugins?: list<array{name: string, state: string, link: string, open: bool}>, accounts?: int}                                                                                                                                                                                                    $end What the last step shows of the other plugins and the accounts.
     */
    public function __construct(private readonly ?array $last, private readonly ?OwnAccountCard $own, private readonly string $service, private readonly array $stored, private readonly array $end)
    {
    }
    /**
     * Writes the last step, or after the completion what is set up (ANF-KERN-637 (c), (d)).
     */
    public function render(): void
    {
        $last = $this->last;
        if (null === $last) {
            return;
        }
        if ($last['completed']) {
            $this->completed();
            return;
        }
        echo '<div class="tuurio-id-last">';
        echo '<h2>' . esc_html(SetupFlowTexts::setup_flow('last_heading')) . '</h2>';
        $this->short_check($last);
        $this->last_list($last);
        StartScreen::account_guide($this->service);
        // Every line can wait: the start page keeps what is open (ANF-KERN-638 (b)).
        echo '<p class="tuurio-id-last-later">' . esc_html(SetupFlowTexts::setup_flow('last_later', \TuurioId\WordPress\Wording::product())) . ' <a href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::START)) . '">' . esc_html(SetupFlowTexts::setup_flow('last_later_link')) . '</a></p>';
        if (array() !== $last['missing']) {
            $this->missing($last['missing']);
        } elseif (null !== $last['form']) {
            // The one action of the step; the core checks the four prerequisites again at the click.
            \TuurioId\WordPress\SetupForms::open(\TuurioId\WordPress\SetupForms::COMPLETE, $last['form']);
            echo '<p class="tuurio-id-actions"><button type="submit" class="button button-primary">' . esc_html(SetupFlowTexts::setup_flow('complete')) . '</button></p></form>';
        }
        echo '</div>';
    }
    /**
     * Writes the short check in three lines: the connection to Tuurio, the own account, and whether an
     * other plugin prevents the sign-in; below it the sentence that everything important is in order,
     * or the urgent points with their links (ANF-KERN-637 (c), ANF-KERN-638 (a)).
     *
     * A line that is not in order carries its link. A check of the connection that could not run says
     * so and leads to the diagnosis, where it runs again; it never counts as in order (criterion (8)).
     *
     * @param array{completed: bool, connection: DiagnosisStatus, linked: bool, prevented: bool, urgent: list<array{key: string, title: string, lines: list<string>, count: int|null, address: string, label: string}>, missing: list<SetupPrerequisite>, form: FormToken|null, limits: int, limits_open: bool} $last What the step shows.
     */
    private function short_check(array $last): void
    {
        $diagnosis = \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::DIAGNOSIS);
        $connection = match ($last['connection']) {
            DiagnosisStatus::Ok => array('ok', 'check_connection_ok', null),
            DiagnosisStatus::NotChecked => array('not-checked', 'check_connection_not_checked', array($diagnosis, SetupFlowTexts::setup_flow('check_again'))),
            default => array('open', 'check_connection_open', array($diagnosis, StartTexts::start('open_diagnosis'))),
        };
        $lines = array($connection, $last['linked'] ? array('ok', 'check_account_ok', null) : array('open', 'check_account_open', array(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, \TuurioId\WordPress\SetupScreen::STEP_OWN_ACCOUNT), SetupFlowTexts::setup_flow('check_account_link'))), $last['prevented'] ? array('open', 'check_plugins_open', array(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::OTHER_PLUGINS), SetupFlowTexts::setup_flow('tile_plugins_link'))) : array('ok', 'check_plugins_ok', null));
        echo '<h3>' . esc_html(SetupFlowTexts::setup_flow('check_heading')) . '</h3><ul class="card tuurio-id-short-check">';
        $all = \true;
        foreach ($lines as [$state, $key, $link]) {
            $all = $all && 'ok' === $state;
            $icon = 'ok' === $state ? 'yes-alt' : ('not-checked' === $state ? 'clock' : 'warning');
            echo '<li class="is-' . esc_attr($state) . '"><span class="dashicons dashicons-' . esc_attr($icon) . '" aria-hidden="true"></span> ' . esc_html(SetupFlowTexts::setup_flow($key, $this->service));
            if (null !== $link) {
                echo ' <a href="' . esc_url($link[0]) . '">' . esc_html($link[1]) . '</a>';
            }
            echo '</li>';
        }
        echo '</ul>';
        if ($all && array() === $last['urgent']) {
            Html::notice('success', SetupFlowTexts::setup_flow('check_all_good'));
            return;
        }
        if (array() === $last['urgent']) {
            return;
        }
        echo '<ul class="tuurio-id-short-check-urgent">';
        foreach ($last['urgent'] as $line) {
            echo '<li class="tuurio-id-open-' . esc_attr($line['key']) . '"><strong>' . esc_html($line['title']) . '</strong> <a href="' . esc_url($line['address']) . '">' . esc_html($line['label']) . '</a></li>';
        }
        echo '</ul>';
    }
    /**
     * Writes the list of what is left, one line with one link each: the four tasks of the checklist
     * "Protect your access", one line for the other plugins with the state of each, the number of the
     * other accounts with the sentence on the switch above ten, and the number of the limits that apply
     * (ANF-KERN-637 (a), (b), (c), ANF-KERN-426, ANF-KERN-634 (1)).
     *
     * The lines have the layout of the open points of the start page. What is done is marked as done,
     * in words for assistive technology too. No line holds the completion back.
     *
     * @param array{completed: bool, connection: DiagnosisStatus, linked: bool, prevented: bool, urgent: list<array{key: string, title: string, lines: list<string>, count: int|null, address: string, label: string}>, missing: list<SetupPrerequisite>, form: FormToken|null, limits: int, limits_open: bool} $last What the step shows.
     */
    private function last_list(array $last): void
    {
        $access = \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'my-account');
        $plugins = $this->end['plugins'] ?? array();
        $accounts = $this->end['accounts'] ?? 0;
        echo '<h3>' . esc_html(SetupFlowTexts::setup_flow('list_heading')) . '</h3><ul class="card tuurio-id-open tuurio-id-last-list">';
        $points = null === $this->own ? array() : $this->own->points();
        foreach ($points as $point) {
            $item = $point->item->value;
            self::last_line('point-' . $item, !$point->isOpen(), StartTexts::checklist_task($item, 'title', $this->service), array(), $access, StartTexts::start('hardening_button'));
        }
        // One line for the other plugins: each with its state and the link to its decision, the line
        // with the link to their page.
        $open = array_filter($plugins, static fn(array $plugin): bool => $plugin['open']);
        $title = array() === $plugins ? SetupFlowTexts::setup_flow('plugins_none_open') : DiagnosisTexts::other_plugins_title();
        self::last_line('plugins', array() === $open, $title, array(), \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::OTHER_PLUGINS), SetupFlowTexts::setup_flow('tile_plugins_link'), $plugins);
        // The number of the accounts besides the acting one; above ten, how the existing users switch.
        self::last_line('accounts', null, SetupFlowTexts::setup_flow('list_accounts', number_format_i18n($accounts)), $accounts > 10 ? array(SetupFlowTexts::setup_flow('tile_accounts_switch', $this->service)) : array(), \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::LINKS), SetupFlowTexts::setup_flow('tile_accounts_link'));
        self::last_line('limits', !$last['limits_open'], LimitsTexts::limits_applicable($last['limits']), array(), \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::LIMITS), StartTexts::start('limits_button'));
        echo '</ul>';
    }
    /**
     * Writes one line of the list of the last step.
     *
     * @param string    $key   The class of the line.
     * @param bool|null $done  True if done, false if open, null for a line without a state.
     * @param string    $title What the line is about, not escaped.
     * @param string[]  $text  The sentences below it, not escaped; none for no sentence.
     * @param string    $link  The address of its link.
     * @param string    $label The label of its link, not escaped.
     * @param array[]   $plugins The other plugins of the line, each with its name, its state and the
     *                           link to its decision; none for a line without them.
     *
     * @phpstan-param list<string> $text
     * @phpstan-param list<array{name: string, state: string, link: string, open: bool}> $plugins
     */
    private static function last_line(string $key, ?bool $done, string $title, array $text, string $link, string $label, array $plugins = array()): void
    {
        echo '<li class="tuurio-id-last-' . esc_attr($key) . (null === $done ? '' : ($done ? ' is-done' : ' is-open')) . '">';
        $icon = null === $done ? 'arrow-right-alt' : ($done ? 'yes-alt' : 'marker');
        echo '<span class="tuurio-id-last-icon dashicons dashicons-' . esc_attr($icon) . '" aria-hidden="true"></span><div class="tuurio-id-open-text"><h3>';
        if (\true === $done) {
            echo '<span class="screen-reader-text">' . esc_html(SettingsTexts::point_done()) . ': </span>';
        } elseif (\false === $done) {
            echo '<span class="screen-reader-text">' . esc_html(SettingsTexts::point_open()) . ': </span>';
        }
        echo esc_html($title) . '</h3>';
        foreach ($text as $sentence) {
            echo '<p>' . esc_html($sentence) . '</p>';
        }
        if (array() !== $plugins) {
            echo '<ul class="tuurio-id-last-plugins">';
            foreach ($plugins as $plugin) {
                echo '<li class="' . ($plugin['open'] ? 'is-open' : 'is-done') . '">';
                ExternalLink::write($plugin['link'], $plugin['name']);
                echo ': ' . esc_html($plugin['state']) . '</li>';
            }
            echo '</ul>';
        }
        echo '</div>';
        // Each line leads to another page of the plugin, from which the administrator comes back to the
        // setup: a new tab (ANF-KERN-612, links into a new tab).
        ExternalLink::write($link, $label, 'button', $title);
        echo '</li>';
    }
    /**
     * Writes what is still missing before the setup can be completed, each with the way to it, in
     * place of the action (ANF-KERN-637 (c); criterion (11)).
     *
     * @param SetupPrerequisite[] $missing The missing prerequisites.
     *
     * @phpstan-param list<SetupPrerequisite> $missing
     */
    private function missing(array $missing): void
    {
        echo '<div class="notice notice-warning inline tuurio-id-last-missing"><p>' . esc_html(SetupFlowTexts::setup_flow('missing_heading')) . '</p><ul>';
        foreach ($missing as $prerequisite) {
            $link = match ($prerequisite) {
                SetupPrerequisite::Review => \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::OTHER_PLUGINS),
                SetupPrerequisite::Connection => \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, \TuurioId\WordPress\SetupScreen::STEP_CHECK),
                SetupPrerequisite::OwnAccount => \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, \TuurioId\WordPress\SetupScreen::STEP_OWN_ACCOUNT),
                SetupPrerequisite::Sender => \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, \TuurioId\WordPress\SetupScreen::STEP_SENDER),
            };
            echo '<li class="tuurio-id-missing-' . esc_attr($prerequisite->value) . '"><a href="' . esc_url($link) . '">' . esc_html(SetupFlowTexts::setup_flow('missing_' . $prerequisite->value, $this->service)) . '</a></li>';
        }
        echo '</ul></div>';
    }
    /**
     * Writes the page after the completion: that the setup is complete, the way to the settings of the
     * connection without unfolding anything, what is set up and the way to the start page
     * (ANF-KERN-637 (d)).
     *
     * One line per matter with the way to change it; the client secret is not shown (ANF-KERN-431).
     */
    private function completed(): void
    {
        $stored = $this->stored;
        $own = $this->own;
        $connection = CoreSettings::connectionIn($stored);
        $area = (new \TuurioId\WordPress\Areas())->currentArea();
        $role = CoreSettings::defaultRoleIn($stored, $area, \TuurioId\WordPress\Plugin::ACCOUNT_POOL);
        $creates = \true === CoreSettings::valueIn($stored, CoreSettings::AUTO_CREATE, $area);
        $name = null !== $own && 'linked' === $own->page->state ? \TuurioId\WordPress\Accounts::name(wp_get_current_user()) : '';
        $settings = \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'connection');
        echo '<div class="tuurio-id-done">';
        echo '<div class="tuurio-id-done-head"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><h2>' . esc_html(SetupFlowTexts::setup_flow('done_heading')) . '</h2></div>';
        echo '<p class="tuurio-id-lead">' . esc_html(SetupFlowTexts::setup_flow('done_lead', $this->service)) . '</p>';
        echo '<p class="tuurio-id-done-settings"><a href="' . esc_url($settings) . '">' . esc_html(SetupFlowTexts::setup_flow('done_settings_link')) . '</a></p>';
        $rows = array(array('admin-links', SetupTexts::done_fact('connection'), null === $connection ? '–' : SetupTexts::done_connection((string) preg_replace('#^https://#', '', $connection->issuer->value), $connection->clientId), $settings), array('admin-users', SetupTexts::done_fact('account'), SetupTexts::done_account($name, $this->service), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'my-account')), array('lock', SettingsTexts::tab_sign_in(), CoreSettings::passwordLoginForUnlinkedIn($stored) ? SetupTexts::sign_in_with_password($this->service) : SetupTexts::sign_in_only($this->service), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'security')), array('groups', SetupTexts::done_fact('new_accounts'), SetupTexts::done_new_accounts($creates && null !== $role && \false === \TuurioId\WordPress\Roles::role_gives_backend_access($role) ? \TuurioId\WordPress\Roles::role_name($role) : ''), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, \TuurioId\WordPress\SettingsScreen::NEW_ACCOUNTS)));
        echo '<h3>' . esc_html(SetupTexts::done_fact('heading')) . '</h3><ul class="card tuurio-id-facts">';
        foreach ($rows as $row) {
            echo '<li><span class="dashicons dashicons-' . esc_attr($row[0]) . '" aria-hidden="true"></span><div class="tuurio-id-fact"><h3>' . esc_html($row[1]) . '</h3><p>' . esc_html($row[2]) . '</p></div>';
            echo '<a class="button" href="' . esc_url($row[3]) . '">' . esc_html(GuidedSetupTexts::change()) . '<span class="screen-reader-text"> ' . esc_html($row[1]) . '</span></a></li>';
        }
        echo '</ul><p class="tuurio-id-foot">' . esc_html(GuidedSetupTexts::secret_done());
        $clients = TuurioLinks::in($stored, TuurioTarget::Clients);
        if (null !== $clients) {
            echo ' ';
            ExternalLink::write($clients, GuidedSetupTexts::open_tuurio_administration());
        }
        echo '</p><p class="tuurio-id-actions"><a class="button button-primary" href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::START)) . '">' . esc_html(SetupFlowTexts::setup_flow('to_start')) . '</a></p></div>';
    }
    // phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
}
