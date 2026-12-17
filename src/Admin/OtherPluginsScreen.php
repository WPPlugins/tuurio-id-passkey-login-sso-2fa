<?php

/**
 * The page "Other plugins": an overview of the plugins that touch the sign-in, a section "Needs you" only
 * for a measured conflict, and a tab per plugin only with that plugin's settings.
 *
 * Use cases UC-03 and UC-WP-002. Requirements ANF-WP-211 (calm lines per plugin: what it touches, the
 * state of its switch where the entry names one, the tested version, a link to its settings where the
 * entry names them and the link "Ask Tuurio to check it"; a warning only for a measured conflict; on top
 * "Needs you" only with plugins that have a measured conflict or a decision about one; details folded in
 * the line; known plugins that do not touch the sign-in folded at the end; no tab "General", its earlier
 * address leads to the overview; a tab exactly for a plugin whose settings of Tuurio ID a requirement asks
 * for, with a sentence on its state and only those settings; "Please have a look once" until the tab was
 * saved once; the result of every check about another plugin stands with the plugin it concerns),
 * ANF-WP-217 (three ways, "keep both running" only with the confirmed warning; suspending the sign-in
 * service in the forms of a taken-over registration is a setting of the tab), ANF-WP-216 (a newer version
 * is named calmly, without a decision), ANF-WP-218 (the e-mail link), ANF-WP-516 (a) (the settings of the
 * entry points in the tab, saved apart, ANF-KERN-144, ANF-KERN-615 (2)), ANF-WP-402, ANF-WP-413 and
 * ANF-KERN-429.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Diagnostics\Api\DiagnosisResult;
use TuurioId\Core\Diagnostics\Api\DiagnosisStatus;
use TuurioId\Core\Diagnostics\Api\ExtensionDecision;
use TuurioId\Core\Diagnostics\Api\ExtensionNotices;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Settings\Api\SettingsForm;
use TuurioId\Core\Settings\Api\SettingsPart;
use TuurioId\Core\Settings\Api\SetupState;
use TuurioId\WordPress\Accounts;
use TuurioId\WordPress\AdminPages;
use TuurioId\WordPress\Checks\PasswordLockOverriddenCheck;
use TuurioId\WordPress\Checks\PluginsCheck;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\EntryPointList;
use TuurioId\WordPress\OtherPlugins\Conflicts;
use TuurioId\WordPress\OtherPlugins\Decisions;
use TuurioId\WordPress\OtherPlugins\Detection;
use TuurioId\WordPress\OtherPlugins\Families;
use TuurioId\WordPress\OtherPlugins\KnownPluginPlaces;
use TuurioId\WordPress\OtherPlugins\KnownPlugins;
use TuurioId\WordPress\OtherPlugins\PluginSwitches;
use TuurioId\WordPress\OtherPlugins\ReviewRequest;
use TuurioId\WordPress\OtherPlugins\ShopRegistrationCheck;
use TuurioId\WordPress\OtherPlugins\TabsSeen;
use TuurioId\WordPress\SettingsScreen;
/**
 * Shows the overview of the detected plugins and, for a plugin with settings of Tuurio ID, a tab of its
 * own with those settings.
 *
 * Opening the page detects the plugins anew ({@see Detection::found()}); the core says which decisions
 * hold ({@see Decisions::held()}) and runs the diagnosis, of which the page shows the checks about other
 * plugins ({@see DiagnosisScreen::PLUGIN_CHECKS}) in the folded details of the plugin they concern
 * ({@see self::concerns()}); a result of no single plugin stands at the end of the overview. Only a
 * measured conflict ({@see Conflicts}) brings a plugin into "Needs you", with one form per way of the
 * decision, so that each button says what it decides and the confirmation of the warning is a required
 * field of its own form. The page switches nothing off: two of the ways lead to the place where the
 * administrator does it. The tab of a plugin is the same menu entry with the plugin in the address
 * ({@see self::PLUGIN_PARAMETER}); for a plugin without a tab that address shows the overview.
 */
final class OtherPluginsScreen implements \TuurioId\WordPress\Admin\Screen
{
    use \TuurioId\WordPress\Admin\Loads;
    /**
     * The page's slug.
     */
    public const PAGE = AdminPages::OTHER_PLUGINS;
    /**
     * The parameter of the address that names the plugin of its tab.
     */
    public const PLUGIN_PARAMETER = 'tuurio-id-plugin';
    /**
     * The parameter of the address after a decision the core refused.
     */
    public const REFUSED_PARAMETER = 'tuurio-id-refused';
    /**
     * The key of the tab "Overview", the tab the page opens with.
     */
    public const TAB_OVERVIEW = 'overview';
    /**
     * Creates the page.
     *
     * @param array<string, array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool}> $found     The detected plugins.
     * @param array<string, ExtensionDecision>                                                                                                                                $held      The decisions that hold.
     * @param string                                                                                                                                                          $tab       The shown tab: {@see self::TAB_OVERVIEW} or the identifier of a plugin with a tab.
     * @param string[]                                                                                                                                                        $tabs      The identifiers of the plugins that have a tab.
     * @param bool                                                                                                                                                            $gone      True if the address names a plugin that is not detected any more.
     * @param array<string, FormToken>                                                                                                                                        $tokens    The protection values of the forms of a decision, by plugin.
     * @param DiagnosisResult[]                                                                                                                                               $results   The results of the checks about other plugins.
     * @param string[]                                                                                                                                                        $names     The names of the plugins the sentences of the checks name.
     * @param string                                                                                                                                                          $service   The name of the sign-in service.
     * @param bool                                                                                                                                                            $refused   True after a decision that was not kept.
     * @param string                                                                                                                                                          $tenant    The tenant domain for the e-mail link, or an empty text.
     * @param FormToken|null                                                                                                                                                  $seen      The protection value of the form "Mark as seen", only while a sign-in let through against the lock is urgent.
     * @param SettingsForm|null                                                                                                                                               $entries   The form of the settings of the entry points of the plugin in the shown tab, where it has any.
     * @param string                                                                                                                                                          $seen_case The case the form "Mark as seen" names: the one of the result the page shows (ANF-KERN-638 (a)).
     */
    private function __construct(private readonly array $found, private readonly array $held, private readonly string $tab, private readonly array $tabs, private readonly bool $gone, private readonly array $tokens, private readonly array $results, private readonly array $names, private readonly string $service, private readonly bool $refused, private readonly string $tenant, private readonly ?FormToken $seen = null, private readonly ?SettingsForm $entries = null, private readonly string $seen_case = '')
    {
    }
    /**
     * {@inheritDoc}
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request of the page.
     *
     * @throws \RuntimeException If a store fails.
     */
    public static function prepare(CoreServices $core, ServerRequestInterface $request): \TuurioId\WordPress\Admin\Screen
    {
        $connected = SetupState::Connected === $core->setup->state();
        $found = $connected ? Detection::found() : array();
        $report = $connected ? $core->diagnosis->run() : null;
        $results = null === $report ? array() : array_values(array_filter($report->results, static fn(DiagnosisResult $result): bool => \TuurioId\WordPress\Admin\DiagnosisScreen::is_plugin_check($result->check)));
        $held = Decisions::held($found);
        $tabs = self::plugin_tabs($found);
        $plugin = \TuurioId\WordPress\Admin\Html::requested_text(self::PLUGIN_PARAMETER);
        $tab = in_array($plugin, $tabs, \true) ? $plugin : self::TAB_OVERVIEW;
        // The forms of a decision: in the overview for every plugin with a measured conflict, in a tab for
        // the suspension its plugin offers (ANF-WP-217 (1a)).
        $tokens = array();
        foreach (Decisions::decidable($found) as $id => $shown) {
            $here = self::TAB_OVERVIEW === $tab ? Decisions::needs($id, $shown) : $id === $tab && in_array(ExtensionDecision::WAY_SUSPEND, Decisions::ways($id, $shown), \true);
            if ($here) {
                $tokens[$id] = $core->extension_notices->form($request, $id, $shown['version'], Conflicts::of($id, $shown));
                $request = \TuurioId\WordPress\Admin\Html::same_browser($request, array($tokens[$id]->bindingCookie));
            }
        }
        // "Mark as seen" while a sign-in let through against the lock is urgent (ANF-WP-213, ANF-KERN-638 (a)).
        $overridden = null === $report ? null : $report->result(PasswordLockOverriddenCheck::ID);
        $seen = null !== $overridden && $overridden->urgent() ? \TuurioId\WordPress\Admin\Forms::issue($core, $request, 'incident_seen') : null;
        $seen_case = null === $seen ? '' : PasswordLockOverriddenCheck::case_of($overridden->details);
        $issued = null === $seen ? array() : array($seen);
        foreach (array_keys($issued) as $index) {
            // The same binding cookie for the next form of the page.
            $request = \TuurioId\WordPress\Admin\Html::same_browser($request, array($issued[$index]->bindingCookie));
        }
        // The settings of the plugin's entry points, for the site chosen in a network and otherwise for the
        // area of this site; the core offers only the areas of the installation (ANF-WP-112, ANF-WP-516 (a)).
        $points = self::TAB_OVERVIEW === $tab ? array() : EntryPointList::of_plugin($tab);
        $area = \TuurioId\WordPress\Admin\Html::requested_text(SettingsScreen::AREA_PARAMETER);
        $entries = array() === $points ? null : $core->settings_page->form($request, '' === $area ? $core->parts->areas->currentArea() : $area, new SettingsPart(array(), $points));
        $connection = $core->settings->connection();
        $tenant = null === $connection ? '' : (string) preg_replace('#^https://#', '', $connection->issuer->value);
        return new self($found, $held, $tab, $tabs, '' !== $plugin && !isset($found[$plugin]), $tokens, $results, null === $report ? array() : \TuurioId\WordPress\Admin\DiagnosisScreen::plugin_names($report), \TuurioId\WordPress\Admin\Html::service(), '' !== \TuurioId\WordPress\Admin\Html::requested(self::REFUSED_PARAMETER), $tenant, $seen, $entries, $seen_case);
    }
    /**
     * Returns the address of the page of one plugin: its tab where it has one, otherwise the overview
     * with the anchor of its line (ANF-WP-211).
     *
     * @param string $id The identifier of the plugin, or the key of its reported conflict
     *                   ({@see Conflicts::mailed_key()}).
     *
     * @return string The absolute address.
     */
    public static function address(string $id): string
    {
        $id = Conflicts::plugin_of($id);
        return AdminPages::url(self::PAGE, '', array(self::PLUGIN_PARAMETER => $id)) . '#' . self::anchor($id);
    }
    /**
     * Tells whether a result of a check concerns a plugin: the one definition behind the details of a
     * line and what stays at the end of "Overview" (ANF-WP-211).
     *
     * A result concerns a plugin if the plugin names the check among its findings, or if the result
     * names the plugin in its details, by identifier, by folder or by the folder of a known plugin. The
     * check of all plugins together ({@see PluginsCheck}) concerns none of them alone. A result in order
     * concerns no plugin: there is nothing to say about one.
     *
     * @param DiagnosisResult $result The result.
     * @param string          $id     The identifier of the plugin.
     * @param string[]        $findings The identifiers of the checks with a finding about the plugin.
     *
     * @return bool True if the result belongs to the plugin.
     */
    public static function concerns(DiagnosisResult $result, string $id, array $findings): bool
    {
        if (DiagnosisStatus::Ok === $result->status || PluginsCheck::ID === $result->check) {
            return \false;
        }
        if (in_array($result->check, $findings, \true)) {
            return \true;
        }
        $folder = str_contains($id, ':') ? substr($id, (int) strpos($id, ':') + 1) : $id;
        $named = $result->details['plugins'] ?? array();
        $named = is_array($named) ? $named : array();
        if (isset($result->details['plugin'])) {
            $named[] = $result->details['plugin'];
        }
        foreach ($named as $name) {
            $name = is_scalar($name) ? (string) $name : '';
            if ('' !== $name && ($name === $id || $name === $folder || KnownPlugins::slug_of_folder($name) === $id)) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Returns the plugins that get a tab of their own: exactly those for which a requirement asks for
     * settings of Tuurio ID, the entry points of a taken-over registration (ANF-WP-511, ANF-WP-502 (f)) and
     * its suspension (ANF-WP-217 (1a)) (ANF-WP-211).
     *
     * @param array<string, array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool}> $found The detected plugins.
     *
     * @return list<string> The identifiers, in the order of the detected plugins.
     */
    private static function plugin_tabs(array $found): array
    {
        $tabs = array();
        foreach (array_keys($found) as $id) {
            $id = (string) $id;
            if (null !== Families::family_of($id) || array() !== EntryPointList::of_plugin($id)) {
                $tabs[] = $id;
            }
        }
        return $tabs;
    }
    /**
     * Returns the results that concern a plugin ({@see self::concerns()}).
     *
     * @param DiagnosisResult[] $results  The results.
     * @param string            $id       The identifier of the plugin.
     * @param string[]          $findings Its findings.
     *
     * @return list<DiagnosisResult> The results, in their order.
     */
    private static function results_of(array $results, string $id, array $findings): array
    {
        return array_values(array_filter($results, static fn(DiagnosisResult $result): bool => self::concerns($result, $id, $findings)));
    }
    /**
     * Returns the anchor of the line of a plugin in the overview.
     *
     * @param string $id The identifier of the plugin.
     *
     * @return string The value of the `id` attribute, not escaped.
     */
    private static function anchor(string $id): string
    {
        return sanitize_html_class('tuurio-id-plugin-' . str_replace(':', '-', $id));
    }
    /**
     * {@inheritDoc}
     */
    public function set_cookies(): array
    {
        $tokens = array_values($this->tokens);
        if (null !== $this->seen) {
            $tokens[] = $this->seen;
        }
        // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The property of the core's object keeps the core's name.
        return \TuurioId\WordPress\Admin\Html::cookies(array_map(static fn(FormToken $token): string => $token->bindingCookie, $tokens), null === $this->entries ? array() : $this->entries->setCookies());
    }
    /**
     * {@inheritDoc}
     */
    public function render(): void
    {
        echo '<div class="wrap tuurio-id-other-plugins">';
        \TuurioId\WordPress\Admin\Html::head(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins_title());
        if ($this->refused) {
            \TuurioId\WordPress\Admin\Html::notice('error', \TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('refused'), \true);
        }
        $tabs = array(self::TAB_OVERVIEW => array(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('tab_overview'), AdminPages::url(self::PAGE)));
        foreach ($this->tabs as $id) {
            $tabs[$id] = array($this->found[$id]['name'], AdminPages::url(self::PAGE, '', array(self::PLUGIN_PARAMETER => $id)));
        }
        \TuurioId\WordPress\Admin\Html::tabs($tabs, $this->tab);
        if ($this->gone) {
            echo '<p class="tuurio-id-plugin-gone">' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('gone')) . '</p>';
        }
        if (self::TAB_OVERVIEW === $this->tab) {
            $this->overview();
        } else {
            $this->plugin_tab($this->tab);
        }
        echo '</div>';
    }
    /**
     * Writes the tab "Overview": "Needs you" only with plugins that have a measured conflict, the plugins
     * that touch the sign-in, the known plugins that do not, folded, and the checks of no single plugin.
     */
    private function overview(): void
    {
        if (array() === $this->found) {
            echo '<p class="tuurio-id-plugins-none">' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('none', $this->service)) . '</p>';
        } else {
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('lead', $this->service)) . '</p>';
            $needing = Decisions::needing($this->found);
            if (array() !== $needing) {
                echo '<h2 class="tuurio-id-plugins-open">' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('needs_you')) . ' (' . esc_html((string) count($needing)) . ')</h2>';
                foreach ($needing as $id => $plugin) {
                    $this->conflict((string) $id, $plugin);
                }
            }
            $touching = array_filter($this->found, fn(array $plugin, string $id): bool => $this->touches($id, $plugin), \ARRAY_FILTER_USE_BOTH);
            echo '<h2 class="tuurio-id-plugins-touching">' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('touching')) . ' (' . esc_html((string) count($touching)) . ')</h2>';
            $this->rows($touching);
            $unknown = array_filter($touching, static fn(array $plugin): bool => Detection::GROUP_UNKNOWN === $plugin['group']);
            if (array() !== $unknown) {
                echo '<p class="tuurio-id-plugins-unknown">' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('unknown_lead', $this->service)) . '</p>';
            }
            $untouched = array_diff_key($this->found, $touching);
            if (array() !== $untouched) {
                echo '<details class="tuurio-id-plugins-tested"><summary>' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('untouched')) . ' (' . esc_html((string) count($untouched)) . ')</summary>';
                $this->rows($untouched);
                echo '</details>';
            }
        }
        $alone = array();
        foreach ($this->results as $result) {
            $owned = \false;
            foreach ($this->found as $id => $plugin) {
                $owned = $owned || self::concerns($result, (string) $id, $plugin['findings']);
            }
            if (!$owned) {
                $alone[] = $result;
            }
        }
        $this->checks($alone, 'checks_overview', 'h2');
    }
    /**
     * Tells whether a detected plugin touches the sign-in on this website: it has a finding, a measured
     * conflict or a tab, or it stands outside the list; a known plugin with none of these does not.
     *
     * @param string               $id     The identifier of the plugin.
     * @param array<string, mixed> $plugin The plugin.
     *
     * @phpstan-param array{findings: list<string>, group: string, ...} $plugin
     *
     * @return bool True if its line belongs to "These plugins touch the sign-in".
     */
    private function touches(string $id, array $plugin): bool
    {
        return array() !== $plugin['findings'] || Detection::GROUP_UNKNOWN === $plugin['group'] || !isset(KnownPlugins::PLUGINS[$id]) || in_array($id, $this->tabs, \true) || Conflicts::has($id, $plugin);
    }
    /**
     * Writes the card of a plugin with a measured conflict: what was measured, and the decision.
     *
     * @param string               $id     The identifier of the plugin.
     * @param array<string, mixed> $plugin The plugin.
     *
     * @phpstan-param array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool} $plugin
     */
    private function conflict(string $id, array $plugin): void
    {
        echo '<div class="card tuurio-id-plugin-page tuurio-id-plugin-conflict" id="' . esc_attr(self::anchor($id) . '-conflict') . '"><h3>' . esc_html($plugin['name']) . '</h3>';
        foreach (Conflicts::of($id, $plugin) as $kind) {
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('conflict_' . $kind, $this->service, $plugin['name'])) . '</p>';
        }
        $token = $this->tokens[$id] ?? null;
        if (null !== $token) {
            $this->decision($id, $plugin, $token);
        }
        echo '</div>';
    }
    /**
     * Writes the lines of plugins: what each touches, the state of its switch, the tested version, and
     * the links to its settings, its tab and the e-mail to Tuurio; the details folded in the line.
     *
     * @param array<string, array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool}> $plugins The plugins.
     */
    private function rows(array $plugins): void
    {
        if (array() === $plugins) {
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('none_touching')) . '</p>';
            return;
        }
        echo '<table class="widefat striped tuurio-id-plugins-table"><thead><tr>';
        foreach (array('column_plugin', 'column_effect', 'column_tested', 'column_links') as $column) {
            echo '<th scope="col">' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins($column)) . '</th>';
        }
        echo '</tr></thead><tbody>';
        foreach ($plugins as $id => $plugin) {
            $id = (string) $id;
            echo '<tr id="' . esc_attr(self::anchor($id)) . '"><th scope="row">' . esc_html($plugin['name']) . '</th><td>';
            $overlap = KnownPluginPlaces::overlap($id, $this->switch_of($id), $this->service);
            echo '<p class="tuurio-id-plugin-overlap">' . esc_html('' === $overlap ? $plugin['text'] : $overlap) . '</p>';
            $switch = $this->switch_text($id);
            if ('' !== $switch) {
                echo '<p class="tuurio-id-plugin-switch">' . esc_html($switch) . '</p>';
            }
            if (isset($this->held[$id])) {
                echo '<p class="tuurio-id-plugin-held">' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('state_' . $this->held[$id]->way, $this->service)) . '</p>';
            }
            $this->details($id, $plugin, '' !== $overlap);
            $evidence = \TuurioId\WordPress\Admin\DiagnosisTexts::version_evidence(KnownPlugins::entries()[$id] ?? null, Detection::GROUP_NOT_APPROVED === $plugin['group']);
            echo '</td><td>' . esc_html($evidence) . '</td><td><ul class="tuurio-id-plugin-links">';
            $settings = KnownPluginPlaces::settings($id);
            if (null !== $settings) {
                echo '<li><a href="' . esc_url($settings) . '">' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('plugin_settings', $plugin['name'])) . '</a></li>';
            }
            if (in_array($id, $this->tabs, \true)) {
                echo '<li><a href="' . esc_url(AdminPages::url(self::PAGE, '', array(self::PLUGIN_PARAMETER => $id))) . '">' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('tab_link', $this->service)) . '<span class="screen-reader-text"> ' . esc_html($plugin['name']) . '</span></a></li>';
            }
            echo '<li><a class="tuurio-id-plugin-ask" href="' . esc_url(ReviewRequest::address($id, $plugin, $this->tenant), array('mailto')) . '">' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('ask')) . '<span class="screen-reader-text"> ' . esc_html($plugin['name']) . '</span></a></li>';
            echo '</ul></td></tr>';
        }
        echo '</tbody></table>';
    }
    /**
     * Writes the folded details of a line: the findings, both versions and the checks about the plugin.
     *
     * @param string               $id          The identifier of the plugin.
     * @param array<string, mixed> $plugin      The plugin.
     * @param bool                 $has_summary Whether the row shows a short explanation.
     *
     * @phpstan-param array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool} $plugin
     */
    private function details(string $id, array $plugin, bool $has_summary): void
    {
        echo '<details class="tuurio-id-plugin-details"><summary>' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('details_versions')) . '</summary>';
        if ($has_summary) {
            echo '<p>' . esc_html($plugin['text']) . '</p>';
        }
        echo '<table class="form-table" role="presentation"><tbody>';
        if (array() !== $plugin['findings']) {
            echo '<tr><th scope="row">' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('findings')) . '</th><td class="tuurio-id-plugin-findings">' . esc_html(implode(' · ', array_map(fn(string $check): string => \TuurioId\WordPress\Admin\CheckTexts::check_title($check, $this->service), array_diff($plugin['findings'], Conflicts::FINDINGS)))) . '</td></tr>';
        }
        echo '<tr><th scope="row">' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('installed')) . '</th><td>' . esc_html('' === $plugin['version'] ? \TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('version_unreadable') : $plugin['version']) . '</td></tr>';
        echo '<tr><th scope="row">' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('approved')) . '</th><td>' . esc_html($plugin['approved'] ?? \TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('approved_none')) . ($plugin['third_part'] ? '<br>' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('third_part')) : '') . '</td></tr>';
        echo '</tbody></table>';
        $this->checks(self::results_of($this->results, $id, $plugin['findings']), 'checks_plugin', 'h4');
        echo '</details>';
    }
    /**
     * Returns the state of the switch the entry of a plugin names: the registration of a taken-over
     * family, or the switch of {@see PluginSwitches}.
     *
     * @param string $id The identifier of the plugin.
     *
     * @return bool|null True if on, false if off, null if it could not be read or the entry names none.
     */
    private function switch_of(string $id): ?bool
    {
        if (null !== Families::family_of($id)) {
            foreach (KnownPlugins::entries()[$id]['files'] ?? array(substr($id, (int) strpos($id, ':') + 1)) as $file) {
                if (Families::offered((string) strtok((string) $file, '/'))) {
                    return \true;
                }
            }
            return \false;
        }
        return isset(PluginSwitches::PROPERTIES[$id]) ? PluginSwitches::read($id) : null;
    }
    /**
     * Returns the sentence on the state of the switch, for a plugin whose entry names a switch.
     *
     * @param string $id The identifier of the plugin.
     *
     * @return string The text, not escaped; empty if the entry names no switch.
     */
    private function switch_text(string $id): string
    {
        if (null === Families::family_of($id) && !isset(PluginSwitches::PROPERTIES[$id])) {
            return '';
        }
        return \TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins(match ($this->switch_of($id)) {
            \true => 'switch_on',
            \false => 'switch_off',
            null => 'switch_unreadable',
        });
    }
    /**
     * Writes the tab of a plugin: a sentence on its state, the line whether its settings fit together
     * (ANF-WP-502 (e)), "Please have a look once" until the tab was saved, and only the settings of
     * Tuurio ID for that plugin (ANF-WP-211).
     *
     * @param string $id The identifier of the plugin.
     */
    private function plugin_tab(string $id): void
    {
        $plugin = $this->found[$id];
        $shop = KnownPluginPlaces::shop_guide($id, $this->service);
        $local = null === $this->entries || (string) get_current_blog_id() === $this->entries->area;
        $token = $this->tokens[$id] ?? null;
        $family = Families::family_of($id);
        $paused = null !== $family && Decisions::suspended($family);
        if (null !== $this->entries && $this->entries->shown) {
            \TuurioId\WordPress\Admin\SettingsFormCard::area_choice($this->entries, self::PAGE, array(self::PLUGIN_PARAMETER => $id));
        }
        if (array() !== $shop) {
            echo '<div class="card tuurio-id-shop"><h2>' . esc_html($shop['title']) . '</h2>';
            echo '<div class="tuurio-id-shop-places">';
            foreach (array('account' => 'dashicons-admin-users', 'checkout' => 'dashicons-cart') as $place => $icon) {
                echo '<div><h3><span class="dashicons ' . esc_attr($icon) . '" aria-hidden="true"></span>' . esc_html($shop[$place]) . '</h3>';
                echo '<p>' . esc_html($shop[$place . '_body']) . '</p></div>';
            }
            echo '</div>';
            if (!$paused) {
                echo '<p>' . esc_html($shop['link']) . '</p>';
            }
            // The switches, settings link and diagnosis refer only to the current site.
            $settings = KnownPluginPlaces::settings($id);
            if (!$paused && $local && null !== $settings) {
                echo '<p class="tuurio-id-shop-state"><strong>' . esc_html(KnownPluginPlaces::overlap($id, $this->switch_of($id), $this->service)) . '</strong> ';
                echo '<a href="' . esc_url($settings) . '">' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('plugin_settings', $plugin['name'])) . '</a></p>';
            }
            echo '</div>';
        }
        if ($paused && null !== $token) {
            $this->suspend($id, $plugin, $token, $shop);
        }
        echo '<div class="card tuurio-id-plugin-page"><h2>' . esc_html($shop['approval'] ?? $plugin['name']) . '</h2>';
        if ($paused && array() !== $shop) {
            echo '<p>' . esc_html($shop['paused']) . '</p>';
        } else {
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('tab_state', $this->service, $plugin['name'])) . '</p>';
        }
        $guidance = KnownPluginPlaces::account_guidance($id);
        if ('' !== $guidance) {
            echo '<p>' . esc_html($guidance) . '</p>';
        }
        if ($local && !$paused) {
            if (array() === $shop) {
                $overlap = KnownPluginPlaces::overlap($id, $this->switch_of($id), $this->service);
                echo '' === $overlap ? '' : '<p>' . esc_html($overlap) . '</p>';
            }
            foreach ($this->results as $result) {
                if (ShopRegistrationCheck::ID === $result->check && self::concerns($result, $id, $plugin['findings'])) {
                    echo '<p class="tuurio-id-plugin-fits"><span class="dashicons dashicons-info" aria-hidden="true"></span> ' . esc_html(implode(' ', \TuurioId\WordPress\Admin\DiagnosisScreen::lines($result, $this->service))) . '</p>';
                }
            }
        }
        if (!TabsSeen::seen($id)) {
            echo '<p class="tuurio-id-plugin-look-once"><strong>' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('look_once')) . '</strong></p>';
        }
        if (null !== $this->entries && $this->entries->shown) {
            \TuurioId\WordPress\Admin\SettingsFormCard::render_entries($this->entries, $this->service, 'entries_save', array(self::PLUGIN_PARAMETER => $id, SettingsScreen::AREA_PARAMETER => (string) $this->entries->area), $shop['details'] ?? '');
        }
        echo '</div>';
        if (!$paused && null !== $token) {
            $this->suspend($id, $plugin, $token, $shop);
        }
    }
    /**
     * Writes the setting "No sign-in service in the other plugin's forms" of a taken-over registration
     * (ANF-WP-217 (1a)), offered only while the own password sign-in is on.
     *
     * @param string                $id     The identifier of the plugin.
     * @param array<string, mixed>  $plugin The plugin.
     * @param FormToken             $token  The protection value of the form.
     * @param array<string, string> $shop   The guidance for shop forms, if applicable.
     *
     * @phpstan-param array{name: string, ...} $plugin
     */
    private function suspend(string $id, array $plugin, FormToken $token, array $shop): void
    {
        $suspended = ExtensionDecision::WAY_SUSPEND === ($this->held[$id]->way ?? null);
        // Plugins of one family share the forms: the decision on the page of another plugin of the
        // family keeps the sign-in service out of them as well (the forms themselves stay), and taking back this one does not offer them again while that one
        // holds (ANF-WP-217 (1a), (3)).
        $elsewhere = array();
        $family = Families::family_of($id);
        foreach ($this->held as $other => $decision) {
            $other = (string) $other;
            if ($other !== $id && ExtensionDecision::WAY_SUSPEND === $decision->way && null !== $family && Families::family_of($other) === $family) {
                $elsewhere[] = (string) ($this->found[$other]['name'] ?? $other);
            }
        }
        // An active exception and its way back are a visible card, never folded details.
        $fold = array() !== $shop && !$suspended && array() === $elsewhere;
        if ($fold) {
            echo '<details class="card tuurio-id-plugin-way tuurio-id-plugin-suspend"><summary>' . esc_html($shop['pause']) . '</summary>';
            echo '<p>' . esc_html($shop['parallel']) . '</p>';
        } else {
            echo '<div class="card tuurio-id-plugin-way tuurio-id-plugin-suspend"><h2>' . esc_html($shop['pause'] ?? \TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('way_suspend', $this->service)) . '</h2>';
        }
        if ($suspended) {
            echo '<p class="tuurio-id-plugin-held"><strong>' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('state_suspend', $this->service)) . '</strong></p>';
        }
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('way_suspend_text', $this->service, $plugin['name'])) . '</p>';
        if (array() !== $shop) {
            echo '<p>' . esc_html($shop['effect']) . '</p>';
        }
        if (array() !== $elsewhere) {
            echo '<p class="tuurio-id-plugin-held-elsewhere">' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('suspend_held_elsewhere', $this->service, implode(', ', $elsewhere))) . '</p>';
            if (!$suspended) {
                echo '</div>';
                return;
            }
        }
        // One button: the setting, or while it holds the way back (ANF-WP-217 (3)).
        \TuurioId\WordPress\Admin\Html::form('other_plugin_choose', $token, array(ExtensionNotices::ID_FIELD => $id, ExtensionNotices::WAY_FIELD => $suspended ? ExtensionDecision::WAY_RESUME : ExtensionDecision::WAY_SUSPEND));
        \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins($suspended ? 'way_resume_button' : 'way_suspend_button', $this->service));
        echo $fold ? '</form></details>' : '</form></div>';
    }
    /**
     * Writes results of checks as the diagnosis does ({@see DiagnosisScreen::card()}): errors, hints and
     * checks that could not run open, those in order folded with their number.
     *
     * @param DiagnosisResult[] $results The results.
     * @param string            $title   The key of the heading.
     * @param string            $heading The element of the heading.
     */
    private function checks(array $results, string $title, string $heading): void
    {
        if (array() === $results) {
            return;
        }
        echo '<' . esc_html($heading) . ' class="tuurio-id-plugin-checks">' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins($title)) . '</' . esc_html($heading) . '>';
        $open = array_values(array_filter($results, static fn(DiagnosisResult $result): bool => DiagnosisStatus::Ok !== $result->status));
        $fine = array_values(array_filter($results, static fn(DiagnosisResult $result): bool => DiagnosisStatus::Ok === $result->status));
        if (array() !== $open) {
            echo '<ul class="tuurio-id-limits-list tuurio-id-plugin-list tuurio-id-results">';
            foreach ($open as $result) {
                // The inventory repeats the table above. Keep its full report available without repeating every row on screen.
                if (PluginsCheck::ID === $result->check && DiagnosisStatus::Hint === $result->status && !$result->urgent()) {
                    echo '<li><details class="tuurio-id-plugin-inventory"><summary>' . esc_html(\TuurioId\WordPress\Admin\CheckTexts::check_title($result->check, $this->service)) . '</summary><ul>';
                    \TuurioId\WordPress\Admin\DiagnosisScreen::card($result, $this->names, $this->service);
                    echo '</ul></details></li>';
                } else {
                    \TuurioId\WordPress\Admin\DiagnosisScreen::card($result, $this->names, $this->service);
                }
            }
            echo '</ul>';
            foreach ($open as $result) {
                if (PasswordLockOverriddenCheck::ID === $result->check && $result->urgent()) {
                    $this->seen_form();
                }
            }
        }
        if (array() !== $fine) {
            echo '<details class="tuurio-id-checks-ok"><summary>' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::diagnosis_ok(count($fine))) . '</summary><ul class="tuurio-id-limits-list tuurio-id-plugin-list tuurio-id-results">';
            foreach ($fine as $result) {
                \TuurioId\WordPress\Admin\DiagnosisScreen::card($result, $this->names, $this->service);
            }
            echo '</ul></details>';
        }
    }
    /**
     * Writes the form "Mark as seen" below an urgent sign-in let through against the lock of password
     * sign-ins (ANF-WP-213, ANF-KERN-638 (a)).
     *
     * The form names the case of the result the page shows, taken when the page was prepared, so that a
     * case that came in after that stays urgent, also within the same second
     * ({@see PasswordLockOverriddenCheck::mark_seen()}).
     */
    private function seen_form(): void
    {
        if (null === $this->seen || '' === $this->seen_case) {
            return;
        }
        echo '<div class="card tuurio-id-incident-seen"><p>' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::incident_seen('text')) . '</p>';
        \TuurioId\WordPress\Admin\Html::form('incident_seen', $this->seen, array(PasswordLockOverriddenCheck::SEEN_FIELD => $this->seen_case));
        \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\DiagnosisTexts::incident_seen('button'));
        echo '</form></div>';
    }
    /**
     * Writes the decision about a measured conflict: the one taken, and one form per way.
     *
     * @param string               $id     The identifier of the plugin.
     * @param array<string, mixed> $plugin The plugin.
     * @param FormToken            $token  The protection value of the forms.
     *
     * @phpstan-param array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool} $plugin
     */
    private function decision(string $id, array $plugin, FormToken $token): void
    {
        echo '<h4>' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('decision')) . '</h4>';
        $held = $this->held[$id] ?? null;
        if (null !== $held) {
            $user = Accounts::user($held->account);
            \TuurioId\WordPress\Admin\Html::notice('info', \TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('decided', null === $user ? \TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('decided_nobody') : Accounts::name($user), \TuurioId\WordPress\Admin\Html::utc($held->at), '' === $held->version ? \TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('version_unreadable') : $held->version, \TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('way_' . $held->way, $this->service)));
        }
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('locks_stay', $this->service)) . '</p>';
        $this->way($id, $token, ExtensionDecision::WAY_EXTENSION_OFF, $plugin['name'], self_admin_url('plugins.php?s=' . rawurlencode($plugin['name'])), 'show');
        $this->way($id, $token, ExtensionDecision::WAY_SERVICE_OFF, $this->service, AdminPages::url(AdminPages::SWITCH_OFF), 'switch_off');
        echo '<div class="card tuurio-id-plugin-way"><h5>' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('way_continue')) . '</h5>';
        echo '<div class="notice inline notice-warning tuurio-id-plugin-warning"><p>' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('warning_general', $this->service)) . '</p>';
        foreach (Decisions::warnings($id, $plugin) as $warning) {
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('warning_' . $warning, $this->service)) . '</p>';
        }
        echo '</div>';
        \TuurioId\WordPress\Admin\Html::form('other_plugin_choose', $token, array(ExtensionNotices::ID_FIELD => $id, ExtensionNotices::WAY_FIELD => ExtensionDecision::WAY_CONTINUE));
        echo '<p><label><input type="checkbox" name="' . esc_attr(ExtensionNotices::CONFIRM_FIELD) . '" value="1" required> ' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('confirm_unreadable')) . '</label></p>';
        \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('way_continue_button'));
        echo '</form></div>';
    }
    /**
     * Writes a way that needs no confirmation: what it means, where the administrator carries it out
     * and the button that keeps the decision.
     *
     * @param string    $id    The identifier of the plugin.
     * @param FormToken $token The protection value of the form.
     * @param string    $way   The way.
     * @param string    $name  The name the texts of the way name: the plugin, or the sign-in service.
     * @param string    $link  The address where the administrator carries the way out.
     * @param string    $label The key of the label of that link.
     */
    private function way(string $id, FormToken $token, string $way, string $name, string $link, string $label): void
    {
        echo '<div class="card tuurio-id-plugin-way"><h5>' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('way_' . $way, $name)) . '</h5>';
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('way_' . $way . '_text', $name)) . '</p><div class="tuurio-id-actions tuurio-id-buttons">';
        \TuurioId\WordPress\Admin\Html::form('other_plugin_choose', $token, array(ExtensionNotices::ID_FIELD => $id, ExtensionNotices::WAY_FIELD => $way));
        \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins('way_' . $way . '_button', $name));
        echo '</form> <a class="button" href="' . esc_url($link) . '">' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins($label)) . '</a></div></div>';
    }
}
