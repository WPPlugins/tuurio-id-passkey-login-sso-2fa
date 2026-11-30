<?php

/**
 * The page "Other plugins": the plugins that take hold of the sign-in, and the page of one of them
 * with the decision of an administrator.
 *
 * Use cases UC-03 and UC-WP-002. Requirements ANF-WP-211 (a page of its own: on top "needs your
 * decision", below "settled"; per line name, version, group, what it probably does and the next
 * step; every plugin has a page of its own with effect, findings, installed and approved version
 * and the decision), ANF-WP-217 (three ways, "keep both running" only with the confirmed warning,
 * the warning names what a registration or a sign-in of the plugin's own means, a decision can be
 * changed; a fourth way for a taken-over registration while the own password sign-in is on),
 * ANF-WP-216 (the page names a version that is higher only in its third part),
 * ANF-WP-402, ANF-WP-413 and ANF-KERN-429.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Diagnostics\Api\ExtensionDecision;
use TuurioId\Core\Diagnostics\Api\ExtensionNotices;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Settings\Api\SetupState;
use TuurioId\WordPress\Accounts;
use TuurioId\WordPress\AdminPages;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\OtherPlugins\Decisions;
use TuurioId\WordPress\OtherPlugins\Detection;
/**
 * Shows the detected plugins in two lists, or one of them with its decision.
 *
 * Opening the page detects the plugins anew ({@see Detection::found()}); the core says which decisions
 * hold ({@see Decisions::held()}). The page of one plugin is the same menu entry with the plugin in
 * the address ({@see self::PLUGIN_PARAMETER}). It offers one form per way, so that each button says
 * what it decides and the confirmation of the warning is a required field of its own form. The page
 * switches nothing off: two of the ways lead to the place where the administrator does it.
 */
final class OtherPluginsScreen implements \TuurioId\WordPress\Admin\Screen
{
    use \TuurioId\WordPress\Admin\Loads;
    /**
     * The page's slug.
     */
    public const PAGE = AdminPages::OTHER_PLUGINS;
    /**
     * The parameter of the address that names the plugin of the page of one plugin.
     */
    public const PLUGIN_PARAMETER = 'tuurio-id-plugin';
    /**
     * The parameter of the address after a decision the core refused.
     */
    public const REFUSED_PARAMETER = 'tuurio-id-refused';
    /**
     * Creates the page.
     *
     * @param array<string, array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool}> $found   The detected plugins.
     * @param array<string, ExtensionDecision>                                                                                                                                $held    The decisions that hold.
     * @param string                                                                                                                                                          $plugin  The plugin of the address, or an empty text for the lists.
     * @param FormToken|null                                                                                                                                                  $token   The protection value of the forms, on the page of a plugin that needs a decision.
     * @param string                                                                                                                                                          $service The name of the sign-in service.
     * @param bool                                                                                                                                                            $refused True after a decision that was not kept.
     */
    private function __construct(private readonly array $found, private readonly array $held, private readonly string $plugin, private readonly ?FormToken $token, private readonly string $service, private readonly bool $refused)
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
        $plugin = \TuurioId\WordPress\Admin\Html::requested_text(self::PLUGIN_PARAMETER);
        $shown = Decisions::needing($found)[$plugin] ?? null;
        $token = null === $shown ? null : $core->extension_notices->form($request, $plugin, $shown['version'], $shown['findings']);
        return new self($found, Decisions::held($found), $plugin, $token, \TuurioId\WordPress\Admin\Html::service($core), '' !== \TuurioId\WordPress\Admin\Html::requested(self::REFUSED_PARAMETER));
    }
    /**
     * Returns the address of the page of one plugin.
     *
     * @param string $id The identifier of the plugin.
     *
     * @return string The absolute address.
     */
    public static function address(string $id): string
    {
        return AdminPages::url(AdminPages::OTHER_PLUGINS, '', array(self::PLUGIN_PARAMETER => $id));
    }
    /**
     * {@inheritDoc}
     */
    public function set_cookies(): array
    {
        // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The property of the core's object keeps the core's name.
        return null === $this->token ? array() : array($this->token->bindingCookie);
    }
    /**
     * {@inheritDoc}
     */
    public function render(): void
    {
        echo '<div class="wrap tuurio-id-other-plugins">';
        \TuurioId\WordPress\Admin\Html::head(\TuurioId\WordPress\Admin\AdminTexts::diagnosis_tab('plugins'));
        if ($this->refused) {
            \TuurioId\WordPress\Admin\Html::notice('error', \TuurioId\WordPress\Admin\AdminTexts::other_plugins('refused'), \true);
        }
        if ('' !== $this->plugin) {
            $this->one($this->plugin);
            echo '</div>';
            return;
        }
        if (array() === $this->found) {
            echo '<p class="tuurio-id-plugins-none">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('none', $this->service)) . '</p>';
        } else {
            $needing = Decisions::needing($this->found);
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('lead', $this->service)) . '</p>';
            $this->table('open', array_diff_key($needing, $this->held));
            $this->table('done', array_diff_key($this->found, array_diff_key($needing, $this->held)));
        }
        echo '<p class="tuurio-id-actions"><a href="' . esc_url(AdminPages::tab(AdminPages::DIAGNOSIS, \TuurioId\WordPress\Admin\DiagnosisScreen::TAB_PLUGINS)) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('overview')) . '</a></p></div>';
    }
    /**
     * Writes one of the two lists.
     *
     * @param string                                                                                                                                                          $which   `open` or `done`.
     * @param array<string, array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool}> $plugins The plugins of the list.
     */
    private function table(string $which, array $plugins): void
    {
        echo '<h2 class="' . esc_attr('tuurio-id-plugins-' . $which) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins($which)) . ' (' . esc_html((string) count($plugins)) . ')</h2>';
        if (array() === $plugins) {
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('none_' . $which)) . '</p>';
            return;
        }
        echo '<table class="widefat striped tuurio-id-plugins-table"><thead><tr>';
        foreach (array('column_plugin', 'column_version', 'column_group', 'column_effect', 'column_state') as $column) {
            echo '<th scope="col">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins($column)) . '</th>';
        }
        echo '</tr></thead><tbody>';
        foreach ($plugins as $id => $plugin) {
            echo '<tr><th scope="row">' . esc_html($plugin['name']) . '</th>';
            echo '<td>' . esc_html('' === $plugin['version'] ? \TuurioId\WordPress\Admin\AdminTexts::other_plugins('version_unreadable') : $plugin['version']) . '</td>';
            echo '<td>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('group_' . $plugin['group'])) . '</td>';
            echo '<td>' . esc_html($plugin['text']) . '</td>';
            echo '<td>' . esc_html($this->state((string) $id, $plugin['group'])) . '<br><a class="button' . ('open' === $which ? ' button-primary' : '') . '" href="' . esc_url(self::address((string) $id)) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('open' === $which ? 'decide' : 'details')) . '<span class="screen-reader-text"> ' . esc_html($plugin['name']) . '</span></a></td></tr>';
        }
        echo '</tbody></table>';
    }
    /**
     * Returns the state of a plugin in words.
     *
     * @param string $id    The identifier of the plugin.
     * @param string $group Its group.
     *
     * @return string The text, not escaped.
     */
    private function state(string $id, string $group): string
    {
        if (isset($this->held[$id])) {
            return \TuurioId\WordPress\Admin\AdminTexts::other_plugins('state_' . $this->held[$id]->way, $this->service);
        }
        return \TuurioId\WordPress\Admin\AdminTexts::other_plugins(Decisions::needs($id, $group) ? 'open' : 'state_none_needed');
    }
    /**
     * Writes the page of one plugin.
     *
     * @param string $id The identifier of the plugin.
     */
    private function one(string $id): void
    {
        echo '<p><a href="' . esc_url(AdminPages::url(AdminPages::OTHER_PLUGINS)) . '">&larr; ' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('back')) . '</a></p>';
        $plugin = $this->found[$id] ?? null;
        if (null === $plugin) {
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('gone')) . '</p>';
            return;
        }
        echo '<div class="card tuurio-id-plugin-page"><h2>' . esc_html($plugin['name']) . '</h2>';
        echo '<p><strong>' . esc_html($this->state($id, $plugin['group'])) . '</strong> · ' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('group_' . $plugin['group'])) . '</p>';
        echo '<table class="form-table" role="presentation"><tbody>';
        echo '<tr><th scope="row">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('effect')) . '</th><td>' . esc_html($plugin['text']) . '</td></tr>';
        if (array() !== $plugin['findings']) {
            echo '<tr><th scope="row">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('findings')) . '</th><td class="tuurio-id-plugin-findings">' . esc_html(implode(' · ', array_map(fn(string $check): string => \TuurioId\WordPress\Admin\AdminTexts::check_title($check, $this->service), $plugin['findings']))) . '</td></tr>';
        }
        echo '<tr><th scope="row">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('installed')) . '</th><td>' . esc_html('' === $plugin['version'] ? \TuurioId\WordPress\Admin\AdminTexts::other_plugins('version_unreadable') : $plugin['version']) . '</td></tr>';
        echo '<tr><th scope="row">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('approved')) . '</th><td>' . esc_html($plugin['approved'] ?? \TuurioId\WordPress\Admin\AdminTexts::other_plugins('approved_none')) . ($plugin['third_part'] ? '<br>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('third_part')) : '') . '</td></tr>';
        echo '</tbody></table></div>';
        if (null === $this->token) {
            echo '<p class="tuurio-id-plugin-no-decision">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('no_decision', $this->service)) . '</p>';
            return;
        }
        $this->decision($id, $plugin, $this->token);
    }
    /**
     * Writes the decision of a plugin that needs one: the one taken, and one form per way.
     *
     * @param string               $id     The identifier of the plugin.
     * @param array<string, mixed> $plugin The plugin.
     * @param FormToken            $token  The protection value of the forms.
     *
     * @phpstan-param array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool} $plugin
     */
    private function decision(string $id, array $plugin, FormToken $token): void
    {
        echo '<h2>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('decision')) . '</h2>';
        $held = $this->held[$id] ?? null;
        if (null !== $held) {
            $user = Accounts::user($held->account);
            \TuurioId\WordPress\Admin\Html::notice('info', \TuurioId\WordPress\Admin\AdminTexts::other_plugins('decided', null === $user ? \TuurioId\WordPress\Admin\AdminTexts::other_plugins('decided_nobody') : Accounts::name($user), \TuurioId\WordPress\Admin\Html::utc($held->at), '' === $held->version ? \TuurioId\WordPress\Admin\AdminTexts::other_plugins('version_unreadable') : $held->version, \TuurioId\WordPress\Admin\AdminTexts::other_plugins('way_' . $held->way, $this->service)));
        }
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('locks_stay', $this->service)) . '</p>';
        $this->way($id, $token, ExtensionDecision::WAY_EXTENSION_OFF, $plugin['name'], self_admin_url('plugins.php?s=' . rawurlencode($plugin['name'])), 'show');
        $this->way($id, $token, ExtensionDecision::WAY_SERVICE_OFF, $this->service, AdminPages::url(AdminPages::SWITCH_OFF), 'switch_off');
        if (in_array(ExtensionDecision::WAY_SUSPEND, Decisions::ways($id), \true)) {
            // Only for a taken-over registration, and only while the own password sign-in is on (ANF-WP-217 (1a)).
            echo '<div class="card tuurio-id-plugin-way tuurio-id-plugin-suspend"><h3>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('way_suspend', $this->service)) . '</h3>';
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('way_suspend_text', $this->service, $plugin['name'])) . '</p>';
            \TuurioId\WordPress\Admin\Html::form('other_plugin_choose', $token, array(ExtensionNotices::ID_FIELD => $id, ExtensionNotices::WAY_FIELD => ExtensionDecision::WAY_SUSPEND));
            \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('way_suspend_button', $this->service));
            echo '</form></div>';
        }
        echo '<div class="card tuurio-id-plugin-way"><h3>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('way_continue')) . '</h3>';
        echo '<div class="notice inline notice-warning tuurio-id-plugin-warning"><p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('warning_general', $this->service)) . '</p>';
        foreach (Decisions::warnings($id, $plugin) as $warning) {
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('warning_' . $warning, $this->service)) . '</p>';
        }
        echo '</div>';
        \TuurioId\WordPress\Admin\Html::form('other_plugin_choose', $token, array(ExtensionNotices::ID_FIELD => $id, ExtensionNotices::WAY_FIELD => ExtensionDecision::WAY_CONTINUE));
        echo '<p><label><input type="checkbox" name="' . esc_attr(ExtensionNotices::CONFIRM_FIELD) . '" value="1" required> ' . esc_html('' === $plugin['version'] ? \TuurioId\WordPress\Admin\AdminTexts::other_plugins('confirm_unreadable') : \TuurioId\WordPress\Admin\AdminTexts::other_plugins('confirm', $plugin['version'])) . '</label></p>';
        \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('way_continue_button'));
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
        echo '<div class="card tuurio-id-plugin-way"><h3>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('way_' . $way, $name)) . '</h3>';
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('way_' . $way . '_text', $name)) . '</p><div class="tuurio-id-actions tuurio-id-buttons">';
        \TuurioId\WordPress\Admin\Html::form('other_plugin_choose', $token, array(ExtensionNotices::ID_FIELD => $id, ExtensionNotices::WAY_FIELD => $way));
        \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\AdminTexts::other_plugins('way_' . $way . '_button', $name));
        echo '</form> <a class="button" href="' . esc_url($link) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::other_plugins($label)) . '</a></div></div>';
    }
}
