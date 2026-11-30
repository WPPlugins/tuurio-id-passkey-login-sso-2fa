<?php

/**
 * The settings page with its tabs: sign-in on the website, security, my account, connection,
 * and the change of the tenant domain.
 *
 * Use cases UC-01, UC-02, UC-06, UC-07, UC-08 and UC-24. Requirements:
 *
 * - ANF-KERN-431 (the client secret only as "saved")
 * - ANF-KERN-602 (new access data through the setup; the account links stay)
 * - ANF-KERN-604 (the addresses for Tuurio)
 * - ANF-KERN-505 (the administration of the tenant linked only with the address Tuurio named)
 * - ANF-KERN-607 and 608 (the settings with their effect; weaker changes through the core)
 * - ANF-KERN-609 (settings as a file, out and in)
 * - ANF-KERN-610, ANF-KERN-135 (the warning about passkeys before every offer to move to an own domain)
 * - ANF-KERN-425 (the notice while only one administrator is connected)
 * - ANF-KERN-118 and 426 (the own account and the checklist)
 * - ANF-WP-102, ANF-WP-106, ANF-WP-211 (the tab "Sign-in on the website" shows the number of open decisions about other plugins and the way to them)
 * - ANF-WP-112 (in a network the settings of the installation only in the network administration, those of a
 *   site per site)
 * - ANF-WP-402 and ANF-WP-413
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\AccountLink\Api\TenantChangePage;
use TuurioId\Core\AccountLink\Api\TenantDomainChange;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\FourEyesPage;
use TuurioId\Core\Settings\Api\Connection;
use TuurioId\Core\Settings\Api\SettingsEditor;
use TuurioId\Core\Settings\Api\SettingsForm;
use TuurioId\Core\Settings\Api\SetupState;
use TuurioId\Core\Settings\Api\TuurioAddresses;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Admin\AdminTexts;
use TuurioId\WordPress\Admin\Forms;
use TuurioId\WordPress\Admin\Html;
use TuurioId\WordPress\Admin\OwnAccountCard;
use TuurioId\WordPress\Admin\Screen;
use TuurioId\WordPress\Admin\SettingsFormCard;
use TuurioId\WordPress\OtherPlugins\Decisions;
/**
 * Shows one tab of the settings of a connected website; before the connection it leads to the setup.
 *
 * Each tab asks the core for its part: the connection and its addresses, the own account
 * ({@see OwnAccountCard}), the form of an area or of the installation ({@see SettingsFormCard}), the
 * change of the tenant domain. The tab "Security rules" says at the switch of the four-eyes approval
 * what it does and who can approve (ANF-KERN-423), and warns after it switched itself off
 * (ANF-KERN-425). The tab "Sign-in on the website" holds the settings of one area: on a
 * single site the site, in a network each site, chosen on the page. Only the core decides and writes.
 */
final class SettingsScreen implements Screen
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    /**
     * The tabs in their order.
     */
    public const TABS = array('sign-in', 'security', 'my-account', 'connection', 'tenant-change');
    /**
     * Query parameter that names the area of the tab "Sign-in on the website".
     */
    public const AREA_PARAMETER = 'tuurio-id-area';
    /**
     * The messages the page's forms send back.
     */
    private const MESSAGES = array(UserMessage::SettingsSaved, UserMessage::SettingsInvalid, UserMessage::SettingsImportInvalid, UserMessage::SettingsOwnAccountNotLinked, UserMessage::TenantChangeWarningRequired, UserMessage::TenantChangeInvalid, UserMessage::TenantChangeNotActive, UserMessage::TenantChangeOtherTenant, UserMessage::TenantChangeExpired, UserMessage::DiagnosisCheckFailed);
    /**
     * The page prepared by the load hook of this request.
     *
     * @var self|null
     */
    private static ?self $current = null;
    /**
     * Creates the page.
     *
     * @param string                $tab        One of {@see self::TABS}.
     * @param Connection            $connection The stored tenant domain and client ID.
     * @param TuurioAddresses       $addresses  The addresses for Tuurio.
     * @param string                $service    The name of the sign-in service.
     * @param string|null           $tenant_admin The address of the tenant's administration Tuurio named,
     *                                          or null.
     * @param SettingsForm|null     $form       The form of the tab, where it has one.
     * @param OwnAccountCard|null   $own        The card of the own account, on the tab "Your access".
     * @param TenantChangePage|null $change     The page of the change of the tenant domain, on its tab.
     * @param FormToken|null        $export     The protection value of the download of the settings.
     * @param UserMessage|null      $notice     The notice of the four-eyes approval, on the tab "Security rules".
     * @param UserMessage|null      $message    The message of the previous form.
     * @param int                   $open_plugins How many other plugins need a decision, on the tab "Sign-in on the website".
     * @param FourEyesPage|null     $four_eyes  What the page says at the switch of the four-eyes approval, on the tab "Security rules".
     */
    private function __construct(private readonly string $tab, private readonly Connection $connection, private readonly TuurioAddresses $addresses, private readonly string $service, private readonly ?string $tenant_admin, private readonly ?SettingsForm $form, private readonly ?OwnAccountCard $own, private readonly ?TenantChangePage $change, private readonly ?FormToken $export, private readonly ?UserMessage $notice, private readonly ?UserMessage $message, private readonly int $open_plugins = 0, private readonly ?FourEyesPage $four_eyes = null)
    {
    }
    /**
     * Prepares the page and sends its headers, or leads to the setup; hooked last into the page's load
     * hook ({@see AdminPages::LOAD_PRIORITY}).
     */
    public static function load(): void
    {
        $tab = Html::requested(\TuurioId\WordPress\AdminPages::TAB_PARAMETER);
        self::$current = self::prepare(\TuurioId\WordPress\CoreServices::instance(), \TuurioId\WordPress\Request::from_globals(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETTINGS)), $tab, Html::requested_text(self::AREA_PARAMETER), Html::requested_message(array_merge(self::MESSAGES, OwnAccountCard::MESSAGES, Html::OPERATION_MESSAGES)));
        if (null === self::$current) {
            wp_safe_redirect(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP));
            exit;
        }
        \TuurioId\WordPress\AdminPages::send_headers(self::$current->set_cookies());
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
     * Reads what the page shows.
     *
     * @param CoreServices                $core    The core's services.
     * @param ServerRequestInterface|null $request The request of the page; null for a page without forms.
     * @param string                      $tab     The tab the address names, or an empty string.
     * @param string                      $area    The area the address names, or an empty string.
     * @param UserMessage|null            $message The message of the previous form.
     *
     * @return self|null The page, or null while the website is not connected.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    public static function prepare(\TuurioId\WordPress\CoreServices $core, ?ServerRequestInterface $request = null, string $tab = '', string $area = '', ?UserMessage $message = null): ?self
    {
        $connection = $core->settings->connection();
        if (null === $connection || SetupState::Connected !== $core->setup->state()) {
            return null;
        }
        $request = $request ?? \TuurioId\WordPress\Request::build('GET', \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETTINGS), '', array());
        $tab = in_array($tab, self::TABS, \true) ? $tab : self::TABS[0];
        $service = Html::service($core);
        try {
            $tenant_admin = $core->registration->tenantAdministrationUrl();
        } catch (\RuntimeException) {
            $tenant_admin = null;
        }
        $form = null;
        $own = null;
        $change = null;
        $export = null;
        $notice = null;
        $plugins = 0;
        $eyes = null;
        switch ($tab) {
            case 'connection':
                $export = Forms::issue($core, $request, 'settings_export');
                $form = $core->settings_editor->page(Html::same_browser($request, null === $export ? array() : array($export->bindingCookie)));
                break;
            case 'my-account':
                $own = OwnAccountCard::prepare($core, $request);
                break;
            case 'sign-in':
                $form = $core->settings_editor->page($request, '' === $area ? self::first_area($core) : $area);
                $plugins = count(Decisions::open());
                break;
            case 'security':
                // Reading this page is one of the moments the core checks whether the approval still works;
                // it comes first, so that the form shows the setting as it is afterwards (ANF-KERN-425).
                $eyes = $core->four_eyes->page($request);
                $notice = $eyes->notice;
                $form = $core->settings_editor->page(Html::same_browser($request, $eyes->setCookies()));
                break;
            default:
                $change = $core->accounts->tenantChange->page($request);
        }
        return new self($tab, $connection, $core->setup->addresses(), $service, null !== $tenant_admin && str_starts_with($tenant_admin, 'https://') ? $tenant_admin : null, $form, $own, $change, $export, $notice, $message, $plugins, $eyes);
    }
    /**
     * {@inheritDoc}
     *
     * Returns the cookies the page sends.
     *
     * @return list<string> Values of `Set-Cookie` for the protection values of the page's forms.
     */
    public function set_cookies(): array
    {
        return Html::cookies(null === $this->form ? array() : $this->form->setCookies(), null === $this->own ? array() : $this->own->set_cookies(), null === $this->four_eyes ? array() : $this->four_eyes->setCookies(), null === $this->change ? array() : $this->change->setCookies(), null === $this->export ? array() : array($this->export->bindingCookie));
    }
    /**
     * Writes the page.
     */
    public function render(): void
    {
        echo '<div class="wrap tuurio-id-settings">';
        Html::head(\TuurioId\WordPress\Wording::text(UserMessage::SettingsTitle));
        // The connection stands last: after the setup it is rarely needed.
        $tabs = array('sign-in' => array(AdminTexts::tab_sign_in(), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'sign-in')), 'security' => array(AdminTexts::tab_security(), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'security')), 'my-account' => array(\TuurioId\WordPress\Texts::text(UserMessage::SettingsTabMyAccount), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'my-account')), 'connection' => array(\TuurioId\WordPress\Texts::text(UserMessage::SettingsTabConnection), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'connection')));
        if ('tenant-change' === $this->tab) {
            $tabs['tenant-change'] = array(AdminTexts::tab_tenant_change(), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'tenant-change'));
        }
        Html::tabs($tabs, $this->tab);
        Html::message($this->message, $this->service);
        Html::pending_operation(\TuurioId\WordPress\CoreServices::instance(), $this->service);
        echo '<div class="card">';
        match ($this->tab) {
            'connection' => $this->connection(),
            'my-account' => null === $this->own ? null : $this->own->render($this->service, array(\TuurioId\WordPress\AdminPages::TAB_PARAMETER => 'my-account'), $this->message),
            'sign-in' => $this->sign_in(),
            'security' => $this->security(),
            default => $this->tenant_change(),
        };
        echo '</div></div>';
    }
    /**
     * Writes what can still be changed about the connection, a line per case with its way.
     *
     * A connected website keeps its tenant (UC-01 F8, ANF-KERN-602): new access data of the same tenant
     * go in by hand, the guided setup is not offered and the line says why, another address of the
     * same tenant goes through its own page, and another tenant needs the removal of the plugin. The
     * line of the new address shows the core's warning about passkeys before its button, as wherever
     * that change is mentioned (ANF-KERN-135), and has its button only where the core offers the change.
     *
     * @param UserMessage[] $tenant_change The core's warning and offer of the change of the tenant
     *                                     domain; empty where it is not offered.
     */
    private function connection_changes(array $tenant_change): void
    {
        // The button of a row: its address and its label, escaped where the row is written.
        $access = array(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, \TuurioId\WordPress\SetupScreen::STEP_MANUAL), \TuurioId\WordPress\Texts::text(UserMessage::EnterNewAccessData));
        $warned = array_map(fn(UserMessage $text): string => Html::say($text, $this->service), $tenant_change);
        $rows = array(array('admin-network', 'secret', array(AdminTexts::connection_change('secret', 'text', $this->service, $this->connection->clientId)), $access), array('admin-links', 'client', array(AdminTexts::connection_change('client', 'text', $this->service)), $access), array('dismiss', 'automatic', array(AdminTexts::connection_change('automatic', 'text', $this->service)), null), array('admin-site', 'address', array() === $warned ? array(Html::say(UserMessage::TenantChangePasskeyWarning, $this->service)) : $warned, array() === $warned ? null : array(\TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'tenant-change'), AdminTexts::tab_tenant_change())), array('warning', 'tenant', array(AdminTexts::connection_change('tenant', 'text', $this->service)), null));
        echo '</div><div class="card"><h2>' . esc_html(AdminTexts::connection_change('heading', '', $this->service)) . '</h2><p>' . esc_html(AdminTexts::connection_change('lead', '', $this->service)) . '</p><ul class="tuurio-id-facts tuurio-id-connection-changes">';
        foreach ($rows as $row) {
            echo '<li><span class="dashicons dashicons-' . esc_attr($row[0]) . '" aria-hidden="true"></span><div class="tuurio-id-fact"><h3>' . esc_html(AdminTexts::connection_change($row[1], 'title', $this->service)) . '</h3>';
            foreach ($row[2] as $text) {
                echo '<p>' . esc_html($text) . '</p>';
            }
            echo '</div>' . (null === $row[3] ? '' : '<a class="button" href="' . esc_url($row[3][0]) . '">' . esc_html($row[3][1]) . '</a>') . '</li>';
        }
        echo '</ul>';
    }
    /**
     * Writes the tab "Connection": what is set up, the addresses, the administration of the
     * tenant, what can still be changed about the connection and the settings as a file.
     */
    private function connection(): void
    {
        $tenant = (string) preg_replace('#^https://#', '', $this->connection->issuer->value);
        echo '<p class="tuurio-id-connected">' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::SettingsConnectedTenant, $tenant)) . '</p>';
        echo '<table class="form-table" role="presentation"><tbody>';
        echo '<tr><th scope="row">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::FieldTenantDomain)) . '</th><td><code>' . esc_html($tenant) . '</code><p class="description">' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::SettingsTenantDomainNote, $this->service)) . '</p></td></tr>';
        echo '<tr><th scope="row">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::LabelClientId)) . '</th><td><code>' . esc_html($this->connection->clientId) . '</code><p class="description">' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::SettingsClientIdNote, $this->service)) . '</p></td></tr>';
        $clients = self::clients_address($this->tenant_admin);
        echo '<tr><th scope="row">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::FieldClientSecret)) . '</th><td>' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SecretSaved)) . '<p class="description">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SettingsClientSecretNote)) . ' ' . esc_html(AdminTexts::secret_renew()) . '</p>' . (null === $clients ? '' : '<p><a class="button" href="' . esc_url($clients) . '" target="_blank" rel="noopener noreferrer">' . esc_html(AdminTexts::open_clients()) . '</a></p>') . '</td></tr>';
        echo '</tbody></table>';
        // Each matter of the tab stands in a card of its own; render() opens the first and closes the last.
        echo '</div><div class="card"><h2>' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::AddressesAtService, $this->service)) . '</h2>';
        \TuurioId\WordPress\AddressList::render($this->addresses);
        if (null !== $this->tenant_admin) {
            echo '<p class="tuurio-id-actions"><a class="button" href="' . esc_url($this->tenant_admin) . '" target="_blank" rel="noopener noreferrer">' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::OpenTenantAdmin, $this->service)) . '</a></p>';
        }
        $form = $this->form;
        $this->connection_changes(null === $form ? array() : $form->tenantChange);
        if (null === $form || !$form->shown) {
            return;
        }
        echo '</div><div class="card"><h2>' . esc_html(AdminTexts::file_heading()) . '</h2><p>' . esc_html(AdminTexts::file_intro()) . '</p><div class="tuurio-id-actions tuurio-id-buttons">';
        if (null !== $this->export) {
            Html::form('settings_export', $this->export);
            Html::submit(AdminTexts::export_settings());
            echo '</form>';
        }
        if (null !== $form->importToken) {
            Html::form('settings_import', $form->importToken, array(), array(), \true);
            echo '<label for="tuurio-id-settings-file">' . esc_html(AdminTexts::import_file()) . '</label> <input type="file" id="tuurio-id-settings-file" name="' . esc_attr(SettingsEditor::FILE_FIELD) . '" accept="application/json,.json" required> ';
            Html::submit(AdminTexts::import_settings());
            echo '</form>';
        }
        echo '</div>';
    }
    /**
     * Writes the tab "Sign-in on the website": the settings of one area, with the choice of the area in
     * a network.
     */
    private function sign_in(): void
    {
        $form = $this->form;
        if (null === $form) {
            return;
        }
        if (count($form->areas) > 1) {
            echo '<form method="get" action="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETTINGS)) . '" class="tuurio-id-area-choice">';
            echo '<input type="hidden" name="page" value="' . esc_attr(\TuurioId\WordPress\AdminPages::SETTINGS) . '"><input type="hidden" name="' . esc_attr(\TuurioId\WordPress\AdminPages::TAB_PARAMETER) . '" value="sign-in">';
            echo '<label for="tuurio-id-area">' . esc_html(AdminTexts::choose_site()) . '</label> <select id="tuurio-id-area" name="' . esc_attr(self::AREA_PARAMETER) . '">';
            foreach ($form->areas as $area) {
                echo '<option value="' . esc_attr($area->area) . '"' . selected($form->area, $area->area, \false) . '>' . esc_html($area->name) . '</option>';
            }
            echo '</select> ';
            Html::submit(AdminTexts::show_site());
            echo '</form>';
        }
        echo '<p>' . esc_html(AdminTexts::sign_in_intro()) . '</p>';
        if ($this->open_plugins > 0) {
            // The tab shows only how many decisions are open and the way to them (ANF-WP-211).
            echo '<p class="tuurio-id-plugins-open">' . esc_html(AdminTexts::other_plugins_open($this->open_plugins)) . ' <a href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::OTHER_PLUGINS)) . '">' . esc_html(AdminTexts::diagnosis_tab('plugins')) . '</a></p>';
        }
        SettingsFormCard::render($form, $this->service, array(\TuurioId\WordPress\AdminPages::TAB_PARAMETER => 'sign-in', self::AREA_PARAMETER => (string) $form->area));
    }
    /**
     * Writes the tab "Security rules": the settings of the installation and the notice of the four-eyes
     * approval. The offer to change the tenant domain stands only on the tab "Connection", with the
     * warning about passkeys before it (ANF-KERN-135), not a second time here.
     */
    private function security(): void
    {
        if (null !== $this->notice) {
            Html::notice('warning', Html::say($this->notice, $this->service));
        }
        $form = $this->form;
        if (null === $form) {
            return;
        }
        if ($form->suggestFourEyes) {
            Html::notice('info', Html::say(UserMessage::SettingFourEyesSuggested, $this->service));
        }
        SettingsFormCard::render($form, $this->service, array(\TuurioId\WordPress\AdminPages::TAB_PARAMETER => 'security'));
        $this->four_eyes_facts();
    }
    /**
     * Writes what the four-eyes approval does, below the form with its switch: which operations wait,
     * which accounts can approve a request of the current account, that the first decision counts, that
     * the approval switches itself off, and what it means with exactly two accounts (ANF-KERN-423).
     */
    private function four_eyes_facts(): void
    {
        $page = $this->four_eyes;
        if (null === $page || array() === $page->facts) {
            return;
        }
        $names = array();
        foreach ($page->approvers as $approver) {
            $user = \TuurioId\WordPress\Accounts::user($approver);
            $names[] = null === $user ? AdminTexts::account_gone() : \TuurioId\WordPress\Accounts::name($user);
        }
        echo '<div class="tuurio-id-four-eyes-facts"><h3>' . esc_html(AdminTexts::four_eyes_facts_heading()) . '</h3><ul>';
        foreach ($page->facts as $fact) {
            $values = UserMessage::FourEyesFactApprovers === $fact ? array(number_format_i18n(count($names)), implode(', ', $names)) : array();
            echo '<li>' . esc_html(Html::say($fact, $this->service, $values)) . '</li>';
        }
        echo '</ul></div>';
    }
    /**
     * Writes the change of the tenant domain: the warning about passkeys first, then the form whose
     * tick box confirms it (ANF-KERN-135).
     */
    private function tenant_change(): void
    {
        $change = $this->change;
        if (null === $change) {
            Html::notice('info', Html::say(UserMessage::CriticalOperationNeedsLink, $this->service));
            return;
        }
        foreach ($change->texts as $text) {
            if (UserMessage::TenantChangePasskeyWarning === $text) {
                Html::notice('warning', Html::say($text, $this->service));
            } else {
                echo '<p>' . esc_html(Html::say($text, $this->service)) . '</p>';
            }
        }
        echo '<p>' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::FieldTenantDomain)) . ': <code>' . esc_html((string) preg_replace('#^https://#', '', $change->currentDomain)) . '</code></p>';
        Html::form('tenant_change', $change->formToken, array(), array(\TuurioId\WordPress\AdminPages::TAB_PARAMETER => 'tenant-change'));
        echo '<table class="form-table" role="presentation"><tbody><tr><th scope="row"><label for="tuurio-id-new-domain">' . esc_html(AdminTexts::new_tenant_domain()) . '</label></th><td>';
        echo '<input type="text" class="regular-text" id="tuurio-id-new-domain" name="' . esc_attr(TenantDomainChange::DOMAIN_FIELD) . '" autocomplete="off" spellcheck="false" required></td></tr></tbody></table>';
        echo '<p><label><input type="checkbox" name="' . esc_attr(TenantDomainChange::WARNING_FIELD) . '" value="1" required> ' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::TenantChangeWarningConfirm)) . '</label></p><p class="tuurio-id-actions">';
        Html::submit(\TuurioId\WordPress\Texts::text(UserMessage::TenantChangeStartButton), \true);
        echo '</p></form>';
    }
    /**
     * Returns the address of the clients of the tenant's administration at Tuurio, where a new client
     * secret is created (ANF-KERN-431).
     *
     * Only the address Tuurio named in the guided setup is used; after the setup by hand there is none,
     * and the text alone names the place (ANF-KERN-505).
     *
     * @param string|null $address The address Tuurio named, or null.
     *
     * @return string|null The address for the link, not escaped; null without a usable address.
     */
    public static function clients_address(?string $address): ?string
    {
        return null !== $address && str_starts_with($address, 'https://') ? $address : null;
    }
    /**
     * Returns the area of the current site, the first one the tab shows.
     *
     * @param CoreServices $core The core's services.
     *
     * @return string The area's identifier.
     */
    private static function first_area(\TuurioId\WordPress\CoreServices $core): string
    {
        return $core->parts->areas->currentArea();
    }
    // phpcs:enable
}
