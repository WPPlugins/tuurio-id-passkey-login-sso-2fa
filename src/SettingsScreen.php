<?php

/**
 * The settings page with its five tabs: new accounts, security, help and e-mails, your access, the
 * configuration of Tuurio ID; and the change of the tenant domain.
 *
 * Use cases UC-01, UC-02, UC-06, UC-07, UC-08 and UC-24. Requirements:
 *
 * - ANF-WP-516 (a) (five tabs, each saving only its own fields; the connection to Tuurio and the ways
 *   to change it in a tab of their own, {@see ConnectionTab}) and (d) (the earlier address of a tab
 *   leads to the tab that holds its settings now)
 * - ANF-KERN-615 (2) (a form with part of the settings of an area changes only that part)
 * - ANF-KERN-607 and 608 (the settings with their effect; weaker changes through the core)
 * - ANF-KERN-425 (the notice while only one administrator is connected)
 * - ANF-KERN-118 and 426 (the own account and the checklist)
 * - ANF-WP-102, ANF-WP-106, ANF-WP-211 (the tab "New accounts" shows the number of open decisions about other plugins and the way to them)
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
use TuurioId\Core\Protection\Api\FourEyesPage;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\SettingsForm;
use TuurioId\Core\Settings\Api\SettingsPart;
use TuurioId\Core\Settings\Api\SetupState;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Admin\DiagnosisTexts;
use TuurioId\WordPress\Admin\LinksTexts;
use TuurioId\WordPress\Admin\SettingsTexts;
use TuurioId\WordPress\Admin\SetupFlowTexts;
use TuurioId\WordPress\Admin\StartTexts;
use TuurioId\WordPress\Admin\ConnectionTab;
use TuurioId\WordPress\Admin\Html;
use TuurioId\WordPress\Admin\OwnAccountCard;
use TuurioId\WordPress\Admin\Screen;
use TuurioId\WordPress\Admin\SettingsFormCard;
use TuurioId\WordPress\Admin\UpdateNoteBox;
use TuurioId\WordPress\OtherPlugins\Decisions;
/**
 * Shows one tab of the settings of a connected website; before the connection it leads to the setup.
 *
 * Each tab asks the core for its part: the connection, its addresses and the ways to change it
 * ({@see ConnectionTab}), the own account ({@see OwnAccountCard}), the form of the installation or a
 * part of the form of an area ({@see SettingsFormCard}). The settings of an area stand in two tabs, "New
 * accounts" and "Help and e-mails", each a form of its own part ({@see SettingsPart}), so that saving
 * one never changes a setting of the other (ANF-WP-516 (a), ANF-KERN-615 (2)); on a single site the
 * area is the site, in a network each site, chosen on the page. The entry points of other plugins stand
 * in the tab of their plugin on the page "Other plugins"; "New accounts" holds those of WordPress. The
 * tab "Security" says at the switch of the four-eyes approval what it does and who can approve
 * (ANF-KERN-423), and warns after it switched itself off (ANF-KERN-425). Only the core decides and
 * writes.
 */
final class SettingsScreen implements Screen
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    /**
     * The tab of the new accounts of an area.
     */
    public const NEW_ACCOUNTS = 'new-accounts';
    /**
     * The tab of the contact and the e-mails of an area.
     */
    public const HELP_MAILS = 'help-mails';
    /**
     * The tabs in their order.
     */
    public const TABS = array(self::NEW_ACCOUNTS, 'security', self::HELP_MAILS, 'my-account', ConnectionTab::TAB, ConnectionTab::CHANGE);
    /**
     * Earlier tabs, with the tab that holds their settings now (ANF-WP-516 (d)): "Sign-in on the
     * website" held the settings of an area, of which the new accounts come first.
     */
    public const OLD_TABS = array('sign-in' => self::NEW_ACCOUNTS);
    /**
     * The settings of an area in the tab "New accounts", in their order (ANF-WP-516 (a)).
     */
    public const NEW_ACCOUNT_SETTINGS = array(CoreSettings::AUTO_LINK, CoreSettings::AUTO_CREATE, CoreSettings::DEFAULT_ROLE);
    /**
     * The settings of an area in the tab "Help and e-mails", in their order (ANF-WP-516 (a),
     * ANF-WP-422 (3)).
     */
    public const HELP_MAIL_SETTINGS = array(CoreSettings::CONTACT, CoreSettings::MAIL_SITE_NAME, CoreSettings::MAIL_LOGO, CoreSettings::MAIL_COLOR, CoreSettings::MAIL_FOOTER, CoreSettings::MAIL_IMPRINT, CoreSettings::MAIL_SENDER_NONE);
    /**
     * Query parameter that names the area of the tabs "New accounts" and "Help and e-mails".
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
     * @param string              $tab        One of {@see self::TABS}.
     * @param string              $service    The name of the sign-in service.
     * @param SettingsForm|null   $form       The form of the tab, where it has one.
     * @param OwnAccountCard|null $own        The card of the own account, on the tab "Your access".
     * @param ConnectionTab|null  $connection The tab of the connection, on it and on the change of the
     *                                        tenant domain.
     * @param UserMessage|null    $notice     The notice of the four-eyes approval, on the tab "Security".
     * @param UserMessage|null    $message    The message of the previous form.
     * @param int                 $open_plugins How many other plugins need a decision, on the tab "New accounts".
     * @param FourEyesPage|null   $four_eyes  What the page says at the switch of the four-eyes approval, on the tab "Security".
     * @param UpdateNoteBox|null  $update_note The note after the update about the entry points of WordPress, on the tab "New accounts".
     */
    private function __construct(private readonly string $tab, private readonly string $service, private readonly ?SettingsForm $form, private readonly ?OwnAccountCard $own, private readonly ?ConnectionTab $connection, private readonly ?UserMessage $notice, private readonly ?UserMessage $message, private readonly int $open_plugins = 0, private readonly ?FourEyesPage $four_eyes = null, private readonly ?UpdateNoteBox $update_note = null)
    {
    }
    /**
     * Prepares the page and sends its headers, or leads to the setup; hooked last into the page's load
     * hook ({@see AdminPages::LOAD_PRIORITY}). The address of an earlier tab leads to the tab that holds
     * its settings now, with the same area (ANF-WP-516 (d)).
     */
    public static function load(): void
    {
        $tab = Html::requested(\TuurioId\WordPress\AdminPages::TAB_PARAMETER);
        if (isset(self::OLD_TABS[$tab])) {
            $area = Html::requested_text(self::AREA_PARAMETER);
            wp_safe_redirect(\TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, self::OLD_TABS[$tab], '' === $area ? array() : array(self::AREA_PARAMETER => $area)));
            exit;
        }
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
        $tab = self::OLD_TABS[$tab] ?? $tab;
        $tab = in_array($tab, self::TABS, \true) ? $tab : self::TABS[0];
        $service = Html::service();
        $form = null;
        $own = null;
        $tuurio = null;
        $notice = null;
        $plugins = 0;
        $eyes = null;
        $note = null;
        switch ($tab) {
            case ConnectionTab::TAB:
            case ConnectionTab::CHANGE:
                $tuurio = ConnectionTab::prepare($core, $connection, $request, $tab);
                break;
            case 'my-account':
                $own = OwnAccountCard::prepare($core, $request);
                break;
            case self::NEW_ACCOUNTS:
                // The sign-in page and the registration form of WordPress follow these settings and have none of their own (ANF-KERN-607, ANF-WP-511).
                $form = $core->settings_page->form($request, '' === $area ? self::first_area($core) : $area, new SettingsPart(self::NEW_ACCOUNT_SETTINGS, array()));
                $plugins = count(Decisions::open());
                $note = UpdateNoteBox::prepare($core, $request, $form->setCookies());
                break;
            case self::HELP_MAILS:
                $form = $core->settings_page->form($request, '' === $area ? self::first_area($core) : $area, new SettingsPart(self::HELP_MAIL_SETTINGS, array()));
                break;
            case 'security':
                // Reading this page is one of the moments the core checks whether the approval still works;
                // it comes first, so that the form shows the setting as it is afterwards (ANF-KERN-425).
                $eyes = $core->four_eyes->page($request);
                $notice = $eyes->notice;
                $form = $core->settings_page->form(Html::same_browser($request, $eyes->setCookies()));
                break;
        }
        return new self($tab, $service, $form, $own, $tuurio, $notice, $message, $plugins, $eyes, $note);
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
        return Html::cookies(null === $this->form ? array() : $this->form->setCookies(), null === $this->own ? array() : $this->own->set_cookies(), null === $this->four_eyes ? array() : $this->four_eyes->setCookies(), null === $this->connection ? array() : $this->connection->set_cookies(), null === $this->update_note ? array() : $this->update_note->set_cookies());
    }
    /**
     * Writes the page.
     */
    public function render(): void
    {
        echo '<div class="wrap tuurio-id-settings">';
        Html::head(\TuurioId\WordPress\Wording::text(UserMessage::SettingsTitle));
        // The connection stands last: after the setup it is rarely needed.
        $tabs = array(self::NEW_ACCOUNTS => array(SettingsTexts::settings_group('accounts'), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, self::NEW_ACCOUNTS)), 'security' => array(SettingsTexts::tab_security(), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'security')), self::HELP_MAILS => array(SettingsTexts::settings_group('help'), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, self::HELP_MAILS)), 'my-account' => array(\TuurioId\WordPress\Texts::text(UserMessage::SettingsTabMyAccount), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'my-account')), ConnectionTab::TAB => array(SettingsTexts::tab_configuration(), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, ConnectionTab::TAB)));
        if (ConnectionTab::CHANGE === $this->tab) {
            $tabs[ConnectionTab::CHANGE] = array(SettingsTexts::tab_tenant_change(), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, ConnectionTab::CHANGE));
        }
        Html::tabs($tabs, $this->tab);
        Html::message($this->message, $this->service);
        Html::pending_operation(\TuurioId\WordPress\CoreServices::instance(), $this->service);
        echo '<div class="card">';
        match ($this->tab) {
            'my-account' => null === $this->own ? null : $this->own->render($this->service, array(\TuurioId\WordPress\AdminPages::TAB_PARAMETER => 'my-account'), $this->message),
            self::NEW_ACCOUNTS, self::HELP_MAILS => $this->area_tab(),
            'security' => $this->security(),
            default => $this->connection?->render($this->service),
        };
        echo '</div></div>';
    }
    /**
     * Writes a tab with a part of the settings of one area, "New accounts" or "Help and e-mails", with
     * the choice of the area in a network.
     */
    private function area_tab(): void
    {
        $form = $this->form;
        if (null === $form) {
            return;
        }
        SettingsFormCard::area_choice($form, \TuurioId\WordPress\AdminPages::SETTINGS, array(\TuurioId\WordPress\AdminPages::TAB_PARAMETER => $this->tab));
        echo '<p>' . esc_html(SettingsTexts::sign_in_intro()) . '</p>';
        if (self::NEW_ACCOUNTS === $this->tab) {
            $this->update_note?->render($this->service);
            $this->new_accounts_facts();
        }
        if (self::NEW_ACCOUNTS === $this->tab && $this->open_plugins > 0) {
            // The tab shows only how many decisions are open and the way to them (ANF-WP-211).
            echo '<p class="tuurio-id-plugins-open">' . esc_html(SetupFlowTexts::other_plugins_open($this->open_plugins)) . ' <a href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::OTHER_PLUGINS)) . '">' . esc_html(DiagnosisTexts::other_plugins_title()) . '</a></p>';
        }
        SettingsFormCard::render($form, $this->service, array(\TuurioId\WordPress\AdminPages::TAB_PARAMETER => $this->tab, self::AREA_PARAMETER => (string) $form->area));
    }
    /**
     * Writes what the tab "New accounts" says before its fields: that the sign-in page and the
     * registration form of WordPress follow these settings (ANF-WP-511), with the properties of the
     * registration of WordPress in folded details (ANF-WP-516 (a)).
     */
    private function new_accounts_facts(): void
    {
        echo '<p class="tuurio-id-new-accounts-wordpress">' . esc_html(SettingsTexts::new_accounts_wordpress($this->service)) . '</p>';
        $facts = \TuurioId\WordPress\Registrations\WordPressRegistration::facts();
        if (array() === $facts) {
            return;
        }
        echo '<details class="tuurio-id-new-accounts-registration"><summary>' . esc_html(SettingsTexts::new_accounts_registration()) . '</summary><ul>';
        foreach ($facts as $fact) {
            echo '<li>' . esc_html($fact) . '</li>';
        }
        echo '</ul>';
        \TuurioId\WordPress\Admin\Html::sources(\TuurioId\WordPress\Registrations\WordPressRegistration::sources());
        echo '</details>';
    }
    /**
     * Writes the tab "Security": the settings of the installation and the notice of the four-eyes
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
     * Writes what the four-eyes approval does, below the form with its switch (ANF-KERN-423).
     *
     * The sentence whether the approval can work at the moment, that is which accounts can approve a
     * request of the current account or that none can, stands visibly; the sentence on what the approval
     * is stands at the switch. The other four statements (which operations wait, that the first decision
     * counts, that the approval switches itself off, what it means with exactly two accounts) stand in the
     * details at the setting (criterion (5), ANF-KERN-746 (c)).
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
            $names[] = null === $user ? LinksTexts::account_gone() : \TuurioId\WordPress\Accounts::name($user);
        }
        $now = array(UserMessage::FourEyesFactApprovers, UserMessage::FourEyesFactNoApprover);
        $facts = array_values(array_filter($page->facts, static fn(UserMessage $fact): bool => !in_array($fact, $now, \true)));
        echo '<div class="tuurio-id-four-eyes-facts">';
        foreach ($page->facts as $fact) {
            if (in_array($fact, $now, \true)) {
                $values = UserMessage::FourEyesFactApprovers === $fact ? array(number_format_i18n(count($names)), implode(', ', $names)) : array();
                echo '<p class="tuurio-id-four-eyes-now"><strong>' . esc_html(Html::say($fact, $this->service, $values)) . '</strong></p>';
            }
        }
        echo '<details><summary>' . esc_html(StartTexts::four_eyes_facts_heading()) . '</summary><ul>';
        foreach ($facts as $fact) {
            echo '<li>' . esc_html(Html::say($fact, $this->service)) . '</li>';
        }
        echo '</ul></details></div>';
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
