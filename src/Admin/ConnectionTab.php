<?php

/**
 * The tab of the settings with the connection to Tuurio and the ways to change it.
 *
 * Use cases UC-01 (step 9, error F8), UC-06 and UC-07. Requirements:
 *
 * - ANF-WP-516 (a) (the tab holds the connection to Tuurio and the ways to change it)
 * - ANF-KERN-431 (the client secret only as "saved", and where a new one comes from)
 * - ANF-KERN-602 (new access data through the setup by hand; the account links stay)
 * - ANF-KERN-604 (the addresses for Tuurio)
 * - ANF-KERN-748 and ANF-KERN-505 (the link to the clients of the tenant's administration below the
 *   stored tenant domain, none while the website is not connected)
 * - ANF-KERN-612 (a link to Tuurio opens a new tab and says so)
 * - ANF-KERN-609 (the settings as a file, out and in)
 * - ANF-KERN-610, ANF-KERN-135 (the warning about passkeys before every offer to move to an own domain)
 * - ANF-KERN-749 and ANF-WP-516 (a) (the way to a new client of the same tenant, with the reason where
 *   it is not offered, its steps up to the probe sign-in, the two residual risks GR-23 and GR-24 before
 *   its start, and the outcome on top of the tab with the client IDs and the way to the clients at
 *   Tuurio)
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\AccountLink\Api\TenantChangePage;
use TuurioId\Core\AccountLink\Api\TenantDomainChange;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Settings\Api\ClientRenewalOutcome;
use TuurioId\Core\Settings\Api\Connection;
use TuurioId\Core\Settings\Api\GuidedSetup;
use TuurioId\Core\Settings\Api\GuidedSetupPage;
use TuurioId\Core\Settings\Api\GuidedStep;
use TuurioId\Core\Settings\Api\SettingsEditor;
use TuurioId\Core\Settings\Api\SettingsForm;
use TuurioId\Core\Settings\Api\TuurioAddresses;
use TuurioId\Core\Settings\Api\TuurioTarget;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\AddressList;
use TuurioId\WordPress\AdminPages;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\SetupScreen;
use TuurioId\WordPress\Texts;
use TuurioId\WordPress\Wording;
/**
 * Writes the tab of the connection and its second view, the change of the tenant domain.
 *
 * The settings page ({@see \TuurioId\WordPress\SettingsScreen}) holds the tabs and their order; this
 * class holds what the tab of the connection reads and writes, so that a further way to change the
 * connection is added here and not in the settings page. The tab shows what is set up, the addresses
 * for Tuurio, a line per way to change the connection and the settings as a file. Every link to Tuurio
 * comes from the core's one place for those links ({@see TuurioTarget}) and opens a new tab
 * ({@see ExternalLink}); while the website is not connected there is none.
 *
 * The change to a new client of the same tenant runs in its row of the card "Change the connection":
 * the offer with the two residual risks, or the reason it is not offered; while a run is open its
 * step at Tuurio, which the page's script follows as on the setup page; then the probe sign-in, which
 * begins with the administrator's click. The outcome of the last run stands first on the tab: after a
 * takeover the client IDs of the new and the previous client, after a cancelled or failed run the one
 * of the new client, with the link to the clients at Tuurio (ANF-KERN-749 (f)). There is no task to
 * tick off, and the way is offered again at once.
 *
 * Example, in the settings page:
 *
 * ```php
 * $tab = ConnectionTab::prepare( $core, $request, ConnectionTab::TAB );
 * $tab->render( $service );
 * ```
 */
final class ConnectionTab
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    /**
     * The tab of the connection.
     */
    public const TAB = 'connection';
    /**
     * The view of the change of the tenant domain, reached from a line of the tab.
     */
    public const CHANGE = 'tenant-change';
    /**
     * The messages the forms of the change to a new client send back, besides those the settings page
     * shows itself.
     */
    private const RENEWAL_MESSAGES = array(UserMessage::SetupTenantFixed, UserMessage::GuidedStillWaiting, UserMessage::GuidedTryAgain, UserMessage::GuidedWait, UserMessage::GuidedBusy, UserMessage::GuidedCancelled, UserMessage::GuidedExpired, UserMessage::GuidedFailed, UserMessage::GuidedNoContract, UserMessage::GuidedNoPermission, UserMessage::GuidedUnsupported, UserMessage::GuidedTooManyAddresses, UserMessage::GuidedSharedHost, UserMessage::GuidedAddressesChanged, UserMessage::GuidedRunOpen, UserMessage::ClientRenewalNoTenantId, UserMessage::ClientRenewalNotLinked, UserMessage::ClientRenewalNoProtection, UserMessage::ClientRenewalOtherDomain, UserMessage::ClientRenewalOtherTenant, UserMessage::ClientRenewalCreatedOtherTenant, UserMessage::ClientRenewalRejected, UserMessage::ClientRenewalProbeFailed, UserMessage::ClientRenewalProbeMissing, UserMessage::ClientRenewalChanged, UserMessage::ClientRenewalNotTaken, UserMessage::ClientRenewalUnclear, UserMessage::ClientRenewalDone);
    /**
     * The steps in which a run of the change is open.
     */
    private const OPEN_STEPS = array(GuidedStep::Approval, GuidedStep::Confirmation, GuidedStep::Probe);
    /**
     * Creates the tab.
     *
     * @param string                                 $view       {@see self::TAB} or {@see self::CHANGE}.
     * @param Connection                             $connection The stored tenant domain and client ID.
     * @param TuurioAddresses                        $addresses  The addresses for Tuurio.
     * @param string|null                            $clients    The address of the clients at Tuurio, or null.
     * @param SettingsForm|null                      $form       The settings, for the offer of the change of the tenant
     *                                                           domain and the settings as a file; on the tab only.
     * @param FormToken|null                         $export     The protection value of the download of the settings.
     * @param TenantChangePage|null                  $change     The page of the change of the tenant domain, in its view.
     * @param GuidedSetupPage|null                   $renewal    The core's page of the change to a new client; on the tab
     *                                                           only.
     * @param array{time: string, code: string}|null $sign The sign of the open run ({@see GuidedSign}).
     * @param UserMessage|null                       $message    The message a form of the change sent back.
     */
    private function __construct(private readonly string $view, private readonly Connection $connection, private readonly TuurioAddresses $addresses, private readonly ?string $clients, private readonly ?SettingsForm $form, private readonly ?FormToken $export, private readonly ?TenantChangePage $change, private readonly ?GuidedSetupPage $renewal = null, private readonly ?array $sign = null, private readonly ?UserMessage $message = null)
    {
    }
    /**
     * Reads what the tab shows.
     *
     * @param CoreServices           $core       The core's services.
     * @param Connection             $connection The stored tenant domain and client ID.
     * @param ServerRequestInterface $request    The request of the page.
     * @param string                 $view       {@see self::TAB} or {@see self::CHANGE}.
     *
     * @return self The tab.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    public static function prepare(CoreServices $core, Connection $connection, ServerRequestInterface $request, string $view): self
    {
        $form = null;
        $export = null;
        $change = null;
        $renewal = null;
        $sign = null;
        $message = null;
        if (self::CHANGE === $view) {
            $change = $core->accounts->tenantChange->page($request);
        } else {
            $view = self::TAB;
            $export = \TuurioId\WordPress\Admin\Forms::issue($core, $request, 'settings_export');
            $form = $core->settings_page->form(\TuurioId\WordPress\Admin\Html::same_browser($request, null === $export ? array() : array($export->bindingCookie)));
            // Every form of the tab is bound to the same browser: each one sees the cookies of the ones before.
            $cookies = \TuurioId\WordPress\Admin\Html::cookies(null === $export ? array() : array($export->bindingCookie), $form->setCookies());
            $renewal = $core->guided_setup->page(\TuurioId\WordPress\Admin\Html::same_browser($request, $cookies), \true);
            $sign = \TuurioId\WordPress\Admin\GuidedSign::follow(in_array($renewal->step, self::OPEN_STEPS, \true));
            $message = \TuurioId\WordPress\Admin\Html::requested_message(self::RENEWAL_MESSAGES);
            // The answer of a form that failed unexpectedly is shown by the settings page itself.
            $message = \TuurioId\WordPress\Admin\FormFailure::MESSAGE === $message ? null : $message;
        }
        return new self($view, $connection, $core->setup->addresses(), self::link($core, TuurioTarget::Clients), $form, $export, $change, $renewal, $sign, $message);
    }
    /**
     * Returns the address the forms of the change to a new client lead back to.
     *
     * @return string The tab of the connection, not escaped.
     */
    public static function renewal_page(): string
    {
        return AdminPages::tab(AdminPages::SETTINGS, self::TAB);
    }
    /**
     * Returns the cookies the tab sends.
     *
     * @return list<string> Values of `Set-Cookie` for the protection values of the tab's forms.
     */
    public function set_cookies(): array
    {
        return \TuurioId\WordPress\Admin\Html::cookies(null === $this->form ? array() : $this->form->setCookies(), null === $this->change ? array() : $this->change->setCookies(), null === $this->export ? array() : array($this->export->bindingCookie), null === $this->renewal ? array() : $this->renewal->setCookies());
    }
    /**
     * Writes the tab inside the card the settings page opened; the last card stays open for the page
     * to close.
     *
     * @param string $service The name of the sign-in service.
     */
    public function render(string $service): void
    {
        if (self::CHANGE === $this->view) {
            $this->tenant_change($service);
            return;
        }
        $this->connection($service);
    }
    /**
     * Writes what is set up, the addresses, what can still be changed about the connection and the
     * settings as a file.
     *
     * @param string $service The name of the sign-in service.
     */
    private function connection(string $service): void
    {
        $this->probe_on_top($service);
        $this->outcome_on_top($service);
        $tenant = (string) preg_replace('#^https://#', '', $this->connection->issuer->value);
        echo '<p class="tuurio-id-connected">' . esc_html(Wording::text(UserMessage::SettingsConnectedTenant, $tenant)) . '</p>';
        echo '<table class="form-table" role="presentation"><tbody>';
        echo '<tr><th scope="row">' . esc_html(Texts::text(UserMessage::FieldTenantDomain)) . '</th><td><code>' . esc_html($tenant) . '</code><p class="description">' . esc_html(Wording::text(UserMessage::SettingsTenantDomainNote, $service)) . '</p></td></tr>';
        echo '<tr><th scope="row">' . esc_html(Texts::text(UserMessage::LabelClientId)) . '</th><td><code>' . esc_html($this->connection->clientId) . '</code><p class="description">' . esc_html(Wording::text(UserMessage::SettingsClientIdNote, $service)) . '</p></td></tr>';
        echo '<tr><th scope="row">' . esc_html(Texts::text(UserMessage::FieldClientSecret)) . '</th><td>' . esc_html(Texts::text(UserMessage::SecretSaved)) . '<p class="description">' . esc_html(Texts::text(UserMessage::SettingsClientSecretNote)) . ' ' . esc_html(\TuurioId\WordPress\Admin\GuidedSetupTexts::secret_renew()) . '</p>';
        if (null !== $this->clients) {
            echo '<p>';
            \TuurioId\WordPress\Admin\ExternalLink::write($this->clients, \TuurioId\WordPress\Admin\GuidedSetupTexts::open_clients(), 'button');
            echo '</p>';
        }
        echo '</td></tr></tbody></table>';
        // Each matter of the tab stands in a card of its own; the settings page opens the first and closes
        // the last. As in the approved plan of the page: what is set up, what can be changed, then the
        // addresses for Tuurio and the settings as a file, both folded.
        $form = $this->form;
        $this->changes($service, null === $form ? array() : $form->tenantChange);
        echo '</div><div class="card"><details class="tuurio-id-fold"><summary>' . esc_html(Wording::text(UserMessage::AddressesAtService, $service)) . '</summary>';
        AddressList::render($this->addresses);
        echo '</details>';
        if (null === $form || !$form->shown) {
            return;
        }
        echo '</div><div class="card"><details class="tuurio-id-fold"><summary>' . esc_html(\TuurioId\WordPress\Admin\SettingsTexts::file_heading()) . '</summary><p>' . esc_html(\TuurioId\WordPress\Admin\SettingsTexts::file_intro()) . '</p><div class="tuurio-id-actions tuurio-id-buttons">';
        if (null !== $this->export) {
            \TuurioId\WordPress\Admin\Html::form('settings_export', $this->export);
            echo '<button type="submit" class="button"><span class="dashicons dashicons-download" aria-hidden="true"></span>' . esc_html(\TuurioId\WordPress\Admin\SettingsTexts::export_settings()) . '</button></form>';
        }
        if (null !== $form->importToken) {
            // One button "Choose a file and import" where the script runs: a real button, so the keyboard
            // reaches and presses it (ANF-KERN-612); the script hides the field and its button, opens the
            // choice of a file and sends the form once a file is chosen. Without the script both stay.
            \TuurioId\WordPress\Admin\Html::form('settings_import', $form->importToken, array(), array(), \true);
            echo '<span class="tuurio-id-file-plain"><label for="tuurio-id-settings-file">' . esc_html(\TuurioId\WordPress\Admin\SettingsTexts::import_file()) . '</label> <input type="file" id="tuurio-id-settings-file" name="' . esc_attr(SettingsEditor::FILE_FIELD) . '" accept="application/json,.json" required data-tuurio-id-pick> ';
            \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\SettingsTexts::import_settings());
            echo '</span><button type="button" class="button" data-tuurio-id-pick-button hidden><span class="dashicons dashicons-upload" aria-hidden="true"></span>' . esc_html(\TuurioId\WordPress\Admin\SettingsTexts::import_choose()) . '</button></form>';
        }
        echo '</div></details>';
    }
    /**
     * Writes what can still be changed about the connection, a line per case with its way.
     *
     * A connected website keeps its tenant (UC-01 F8, ANF-KERN-602): new access data of the same tenant
     * go in by hand, or the guided setup creates a new client of the same tenant (ANF-KERN-749; its row
     * holds the whole change, {@see self::renewal()}), another address of the
     * same tenant goes through its own page, and another tenant needs the removal of the plugin. The
     * line of the new address shows the core's warning about passkeys before its button, as wherever
     * that change is mentioned (ANF-KERN-135), and has its button only where the core offers the change.
     *
     * @param string        $service       The name of the sign-in service.
     * @param UserMessage[] $tenant_change The core's warning and offer of the change of the tenant
     *                                     domain; empty where it is not offered.
     */
    private function changes(string $service, array $tenant_change): void
    {
        // The button of a row: its address and its label, escaped where the row is written.
        $access = array(AdminPages::url(AdminPages::SETUP, SetupScreen::STEP_MANUAL), Texts::text(UserMessage::EnterNewAccessData));
        $warned = array_map(static fn(UserMessage $text): string => \TuurioId\WordPress\Admin\Html::say($text, $service), $tenant_change);
        $rows = array(array('admin-network', 'secret', array(\TuurioId\WordPress\Admin\SwitchOffTexts::connection_change('secret', 'text', $service, $this->connection->clientId)), $access), array('admin-links', 'client', array(\TuurioId\WordPress\Admin\SwitchOffTexts::connection_change('client', 'text', $service)), $access), array('update', 'renewal', array(), null), array('admin-site', 'address', array() === $warned ? array(\TuurioId\WordPress\Admin\Html::say(UserMessage::TenantChangePasskeyWarning, $service)) : $warned, array() === $warned ? null : array(AdminPages::tab(AdminPages::SETTINGS, self::CHANGE), \TuurioId\WordPress\Admin\SettingsTexts::tab_tenant_change())), array('warning', 'tenant', array(\TuurioId\WordPress\Admin\SwitchOffTexts::connection_change('tenant', 'text', $service)), null));
        echo '</div><div class="card"><h2>' . esc_html(\TuurioId\WordPress\Admin\SwitchOffTexts::connection_change('heading', '', $service)) . '</h2><p>' . esc_html(\TuurioId\WordPress\Admin\SwitchOffTexts::connection_change('lead', '', $service)) . '</p><ul class="tuurio-id-facts tuurio-id-connection-changes">';
        foreach ($rows as $row) {
            if ('renewal' === $row[1]) {
                echo '<li id="tuurio-id-client-renewal"><span class="dashicons dashicons-' . esc_attr($row[0]) . '" aria-hidden="true"></span><div class="tuurio-id-fact"><h3>' . esc_html(Texts::text(UserMessage::ClientRenewalTitle)) . '</h3>';
                $this->renewal($service);
                echo '</div></li>';
                continue;
            }
            echo '<li><span class="dashicons dashicons-' . esc_attr($row[0]) . '" aria-hidden="true"></span><div class="tuurio-id-fact"><h3>' . esc_html(\TuurioId\WordPress\Admin\SwitchOffTexts::connection_change($row[1], 'title', $service)) . '</h3>';
            foreach ($row[2] as $text) {
                echo '<p>' . esc_html($text) . '</p>';
            }
            echo '</div>' . (null === $row[3] ? '' : '<a class="button" href="' . esc_url($row[3][0]) . '">' . esc_html($row[3][1]) . '</a>') . '</li>';
        }
        echo '</ul>';
    }
    /**
     * Writes the open probe step first on the tab, where the administrator lands on coming back from
     * Tuurio: the change is done only after the sign-in through the new client, and the other way is
     * to keep the current client, whose access data stay stored until a takeover (ANF-KERN-749 (d),
     * (e)).
     *
     * The sign-in is the main action; the plugin does not start it by itself. The row of the change
     * below points up here, so that the step is not written twice.
     *
     * @param string $service The name of the sign-in service.
     */
    private function probe_on_top(string $service): void
    {
        $page = $this->renewal;
        if (null === $page || GuidedStep::Probe !== $page->step) {
            return;
        }
        echo '<div class="tuurio-id-renewal-outcome tuurio-id-setup" id="tuurio-id-renewal-probe"><h2>' . esc_html(Texts::text(UserMessage::ClientRenewalProbeTitle)) . '</h2>';
        echo '<div class="notice notice-info inline"><p>' . esc_html(\TuurioId\WordPress\Admin\Html::say(UserMessage::ClientRenewalProbe, $service)) . '</p><p>' . esc_html(Texts::text(UserMessage::ClientRenewalProbeOtherwise)) . '</p></div>';
        echo '<div class="tuurio-id-actions tuurio-id-buttons">';
        \TuurioId\WordPress\Admin\Html::form('renewal_proceed', $page->continueToken);
        \TuurioId\WordPress\Admin\Html::submit(Texts::text(UserMessage::ClientRenewalProbeButton), \true);
        echo '</form>';
        \TuurioId\WordPress\Admin\Html::form('renewal_cancel', $page->cancelToken);
        \TuurioId\WordPress\Admin\Html::submit(Texts::text(UserMessage::ClientRenewalKeepCurrent));
        echo '</form></div></div>';
    }
    /**
     * Writes how the last change to a new client ended, first on the tab: the message, the values the
     * core kept and, where a client ID is named, the link to the clients at Tuurio (ANF-KERN-749 (f),
     * ANF-KERN-748 (f)).
     *
     * @param string $service The name of the sign-in service.
     */
    private function outcome_on_top(string $service): void
    {
        $outcome = $this->renewal?->outcome;
        if (null === $outcome) {
            return;
        }
        echo '<div class="tuurio-id-renewal-outcome" id="tuurio-id-renewal-outcome">';
        self::outcome($outcome, $service);
        if (null !== $this->clients && (null !== $outcome->newClientId || null !== $outcome->previousClientId)) {
            echo '<p class="tuurio-id-actions">';
            \TuurioId\WordPress\Admin\ExternalLink::write($this->clients, \TuurioId\WordPress\Admin\GuidedSetupTexts::open_clients(), 'button');
            echo '</p>';
        }
        echo '</div>';
    }
    /**
     * Writes the change to a new client of the same tenant in its row (ANF-KERN-749, ANF-WP-516 (a)).
     *
     * The row shows one state: the reason the way is not offered, the offer with the residual risks
     * GR-23 and GR-24 and the start, the open step at Tuurio, or a link up to the probe sign-in, which
     * stands first on the tab ({@see self::probe_on_top()}). The part of the open step carries the marks
     * of the setup page's script, so that the page asks Tuurio by itself and follows the window at
     * Tuurio as on the setup page (ANF-KERN-602 (d)). The probe sign-in begins only with the
     * administrator's click, as a navigation of the browser.
     *
     * @param string $service The name of the sign-in service.
     */
    private function renewal(string $service): void
    {
        $page = $this->renewal;
        // The wrapper is the part the script replaces once the run shows after the start.
        echo '<div class="tuurio-id-setup tuurio-id-client-renewal">';
        $outcome = $page?->outcome;
        if (null !== $this->message && $this->message !== $outcome?->message) {
            \TuurioId\WordPress\Admin\Html::notice('info', \TuurioId\WordPress\Admin\Html::say($this->message, $service));
        }
        if (null === $page || GuidedStep::None === $page->step || GuidedStep::Unavailable === $page->step) {
            $reason = $page?->reason;
            echo '<p>' . esc_html(null === $reason ? \TuurioId\WordPress\Admin\Html::say(UserMessage::SetupTenantFixed, $service) : \TuurioId\WordPress\Admin\Html::say($reason, $service)) . '</p></div>';
            return;
        }
        match ($page->step) {
            GuidedStep::Ready => $this->renewal_offer($page, $service),
            GuidedStep::Probe => self::renewal_probe(),
            default => $this->renewal_run($page, $service),
        };
        echo '</div>';
    }
    /**
     * Writes the offer of the change: what it does, the residual risks to know before its start, and the
     * start (ANF-KERN-749 (a), GR-23, GR-24).
     *
     * The addresses of the new client are the ones the tab lists above; the start sends the fingerprint
     * of the ones the page showed, so that a change of them meanwhile is noticed (ANF-KERN-602).
     *
     * @param GuidedSetupPage $page    The core's page.
     * @param string          $service The name of the sign-in service.
     */
    private function renewal_offer(GuidedSetupPage $page, string $service): void
    {
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\Html::say(UserMessage::ClientRenewalOffer, $service)) . '</p>';
        // What the administrator must know before the start stays visible (ANF-KERN-746 (c)).
        foreach (array(array(UserMessage::RiskPreviousClientTitle, UserMessage::RiskPreviousClient, UserMessage::RiskPreviousClientRemedy), array(UserMessage::RiskProbeSignInTitle, UserMessage::RiskProbeSignIn, UserMessage::RiskProbeSignInRemedy)) as $risk) {
            echo '<p class="tuurio-id-risk"><strong>' . esc_html(Texts::text($risk[0])) . '</strong> ' . esc_html(\TuurioId\WordPress\Admin\Html::say($risk[1], $service)) . ' ' . esc_html(\TuurioId\WordPress\Admin\Html::say($risk[2], $service)) . '</p>';
        }
        if (null === $page->startToken) {
            return;
        }
        // The script opens Tuurio in a window of its own and fetches this tab until the run shows.
        \TuurioId\WordPress\Admin\Html::form('renewal_start', $page->startToken, array(GuidedSetup::ADDRESSES_FIELD => (string) $page->fingerprint), array(), \false, array('tuurio-id-guided-start' => self::renewal_page()));
        echo '<p class="tuurio-id-actions">';
        \TuurioId\WordPress\Admin\Html::submit(Texts::text(UserMessage::ClientRenewalStart), \true);
        echo '</p></form>';
    }
    /**
     * Writes the open step at Tuurio: the approval or the confirmation, the time left, "check now" and
     * "cancel" (ANF-KERN-602 (c), (d), ANF-KERN-749 (b)).
     *
     * @param GuidedSetupPage $page    The core's page.
     * @param string          $service The name of the sign-in service.
     */
    private function renewal_run(GuidedSetupPage $page, string $service): void
    {
        $approval = GuidedStep::Approval === $page->step;
        echo '<div id="tuurio-id-guided-run" data-tuurio-id-guided-run data-interval="' . esc_attr((string) max(3, (int) $page->interval)) . '"' . (null === $page->validUntil ? '' : ' data-valid-until="' . esc_attr((string) $page->validUntil) . '" data-now="' . esc_attr((string) time()) . '"') . '>';
        \TuurioId\WordPress\Admin\Html::notice('info', Wording::text($approval ? UserMessage::GuidedWaitingApproval : UserMessage::GuidedWaitingConfirmation));
        if (null !== $this->sign) {
            echo '<p class="tuurio-id-guided-sign"><strong>' . esc_html(\TuurioId\WordPress\Admin\GuidedSetupTexts::guided_sign($this->sign['time'], $this->sign['code'])) . '</strong><br><span class="description">' . esc_html(\TuurioId\WordPress\Admin\GuidedSetupTexts::guided_sign_hint($service)) . '</span></p>';
        }
        echo '<div class="tuurio-id-guided-messages" aria-live="polite"></div>';
        echo '<div class="notice notice-warning inline tuurio-id-guided-stalled" role="alert" hidden><p>' . esc_html(\TuurioId\WordPress\Admin\GuidedSetupTexts::guided_stalled()) . '</p></div>';
        if (null !== $page->validUntil) {
            echo '<p><strong>' . esc_html(\TuurioId\WordPress\Admin\GuidedSetupTexts::guided_valid_until(self::moment($page->validUntil))) . '</strong> <span class="tuurio-id-guided-remaining" data-template="' . esc_attr(\TuurioId\WordPress\Admin\GuidedSetupTexts::guided_remaining('%s')) . '" hidden></span><br>' . esc_html(\TuurioId\WordPress\Admin\GuidedSetupTexts::guided_expired_hint()) . '</p>';
            echo '<div class="notice notice-warning inline tuurio-id-guided-soon" hidden><p>' . esc_html(\TuurioId\WordPress\Admin\GuidedSetupTexts::guided_soon()) . '</p></div>';
        }
        echo '<p class="description tuurio-id-guided-auto" hidden>' . esc_html(\TuurioId\WordPress\Admin\GuidedSetupTexts::guided_asks_by_itself()) . '</p>';
        echo '<p class="description tuurio-id-guided-manual">' . esc_html(Wording::text(UserMessage::GuidedManualCheck)) . '</p>';
        if (null !== $page->browserUrl) {
            echo '<p><a class="button button-primary" data-tuurio-id-guided-open href="' . esc_url($page->browserUrl) . '" target="tuurio-id-guided" rel="noopener noreferrer">' . esc_html(Wording::text($approval ? UserMessage::GuidedOpenApproval : UserMessage::GuidedOpenConfirmation)) . '</a></p>';
        }
        echo '<div class="tuurio-id-actions tuurio-id-buttons">';
        \TuurioId\WordPress\Admin\Html::form('renewal_proceed', $page->continueToken, array(), array(), \false, array('tuurio-id-guided-poll' => ''));
        \TuurioId\WordPress\Admin\Html::submit(Texts::text(UserMessage::GuidedCheckNow));
        echo '</form>';
        \TuurioId\WordPress\Admin\Html::form('renewal_cancel', $page->cancelToken);
        \TuurioId\WordPress\Admin\Html::submit(Texts::text(UserMessage::GuidedCancel));
        echo '</form></div></div>';
        if ($approval) {
            echo '<details class="tuurio-id-guided-stuck"><summary>' . esc_html(\TuurioId\WordPress\Admin\SetupFlowTexts::setup_flow('stuck')) . '</summary><p class="description tuurio-id-guided-approval-hint">' . esc_html(Wording::text(UserMessage::GuidedApprovalHint)) . '</p></details>';
        }
    }
    /**
     * Writes the probe step in the row: a link up to the open step, which stands first on the tab
     * ({@see self::probe_on_top()}, ANF-KERN-749 (d)).
     */
    private static function renewal_probe(): void
    {
        echo '<p><a href="#tuurio-id-renewal-probe">' . esc_html(Texts::text(UserMessage::ClientRenewalProbeTitle)) . '</a></p>';
    }
    /**
     * Writes what the last change ended with, and the values the core kept for it (ANF-KERN-749 (b),
     * (e), (f)).
     *
     * @param ClientRenewalOutcome $outcome The outcome.
     * @param string               $service The name of the sign-in service.
     */
    private static function outcome(ClientRenewalOutcome $outcome, string $service): void
    {
        \TuurioId\WordPress\Admin\Html::notice(UserMessage::ClientRenewalDone === $outcome->message ? 'success' : 'warning', \TuurioId\WordPress\Admin\Html::say($outcome->message, $service));
        $rows = array(array(Texts::text(UserMessage::ClientRenewalStoredValue), $outcome->expected), array(\TuurioId\WordPress\Admin\Html::say(UserMessage::ClientRenewalReportedValue, $service), $outcome->found), array(Texts::text(UserMessage::ClientRenewalNewClientId), $outcome->newClientId), array(Texts::text(UserMessage::ClientRenewalPreviousClientId), $outcome->previousClientId));
        $rows = array_filter($rows, static fn(array $row): bool => null !== $row[1]);
        if (array() === $rows) {
            return;
        }
        echo '<table class="form-table tuurio-id-renewal-values" role="presentation"><tbody>';
        foreach ($rows as $row) {
            echo '<tr><th scope="row">' . esc_html($row[0]) . '</th><td><code>' . esc_html((string) $row[1]) . '</code></td></tr>';
        }
        echo '</tbody></table>';
    }
    /**
     * Returns a moment in the website's date and time format, with its time zone.
     *
     * @param int $moment The moment, in seconds since 1970.
     *
     * @return string The moment, not escaped.
     */
    private static function moment(int $moment): string
    {
        $date = get_option('date_format');
        $time = get_option('time_format');
        return wp_date((is_string($date) && '' !== $date ? $date : 'Y-m-d') . ', ' . (is_string($time) && '' !== $time ? $time : 'H:i'), $moment) . ' (' . wp_timezone_string() . ')';
    }
    /**
     * Writes the change of the tenant domain: the warning about passkeys first, then the form whose
     * tick box confirms it (ANF-KERN-135).
     *
     * @param string $service The name of the sign-in service.
     */
    private function tenant_change(string $service): void
    {
        $change = $this->change;
        if (null === $change) {
            \TuurioId\WordPress\Admin\Html::notice('info', \TuurioId\WordPress\Admin\Html::say(UserMessage::CriticalOperationNeedsLink, $service));
            return;
        }
        foreach ($change->texts as $text) {
            if (UserMessage::TenantChangePasskeyWarning === $text) {
                \TuurioId\WordPress\Admin\Html::notice('warning', \TuurioId\WordPress\Admin\Html::say($text, $service));
            } else {
                echo '<p>' . esc_html(\TuurioId\WordPress\Admin\Html::say($text, $service)) . '</p>';
            }
        }
        echo '<p>' . esc_html(Texts::text(UserMessage::FieldTenantDomain)) . ': <code>' . esc_html((string) preg_replace('#^https://#', '', $change->currentDomain)) . '</code></p>';
        \TuurioId\WordPress\Admin\Html::form('tenant_change', $change->formToken, array(), array(AdminPages::TAB_PARAMETER => self::CHANGE));
        echo '<table class="form-table" role="presentation"><tbody><tr><th scope="row"><label for="tuurio-id-new-domain">' . esc_html(\TuurioId\WordPress\Admin\SettingsTexts::new_tenant_domain()) . '</label></th><td>';
        echo '<input type="text" class="regular-text" id="tuurio-id-new-domain" name="' . esc_attr(TenantDomainChange::DOMAIN_FIELD) . '" autocomplete="off" spellcheck="false" required></td></tr></tbody></table>';
        echo '<p><label><input type="checkbox" name="' . esc_attr(TenantDomainChange::WARNING_FIELD) . '" value="1" required> ' . esc_html(Texts::text(UserMessage::TenantChangeWarningConfirm)) . '</label></p><p class="tuurio-id-actions">';
        \TuurioId\WordPress\Admin\Html::submit(Texts::text(UserMessage::TenantChangeStartButton), \true);
        echo '</p></form>';
    }
    /**
     * Returns the address of a target at Tuurio, or null while there is none.
     *
     * The address comes from the core's one place for links to Tuurio, below the stored tenant domain,
     * after the setup by hand as after the guided setup (ANF-KERN-748). A settings store that cannot be
     * read leaves the link out rather than the page (ANF-KERN-505).
     *
     * @param CoreServices $core   The core's services.
     * @param TuurioTarget $target The target.
     *
     * @return string|null The address, not escaped; null without one.
     */
    private static function link(CoreServices $core, TuurioTarget $target): ?string
    {
        try {
            return $core->registration->tuurioLink($target);
        } catch (\RuntimeException) {
            return null;
        }
    }
    // phpcs:enable
}
