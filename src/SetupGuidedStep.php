<?php

/**
 * Step 3A of the setup page: the guided way, with the addresses to approve and the run at Tuurio.
 *
 * Use case UC-01, step 3, errors F2, F5 and F9. Requirements ANF-KERN-602 (the guided way beside the
 * way by hand; the time left of a run, (d)), ANF-KERN-604 (the addresses with the hint), ANF-KERN-501
 * (a refusal is seen) and ANF-KERN-433 (escaped at the point of output). Part of {@see SetupScreen}.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Settings\Api\GuidedSetup;
use TuurioId\Core\Settings\Api\GuidedSetupPage;
use TuurioId\Core\Settings\Api\GuidedStep;
use TuurioId\Core\Shared\Api\SiteAddress;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Admin\GuidedSetupTexts;
use TuurioId\WordPress\Admin\SettingsTexts;
use TuurioId\WordPress\Admin\SetupFlowTexts;
use TuurioId\WordPress\Admin\SetupTexts;
use TuurioId\WordPress\Admin\GuidedSign;
use TuurioId\WordPress\Admin\Html;
/**
 * Writes the step from the page of the guided way the core returned; the script of the page asks
 * Tuurio by itself while the run shows.
 */
final class SetupGuidedStep
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    /**
     * Takes what the setup page prepared for the guided way.
     *
     * @param GuidedSetupPage|null                   $guided  The guided way.
     * @param string                                 $service The name of the sign-in service.
     * @param array{time: string, code: string}|null $sign    The sign of the open run ({@see GuidedSign}).
     */
    public function __construct(private readonly ?GuidedSetupPage $guided, private readonly string $service, private readonly ?array $sign)
    {
    }
    /**
     * Writes step 3A, the guided way: the addresses to approve, then the confirmation at Tuurio.
     */
    public function render(): void
    {
        $guided = $this->guided;
        $open = null !== $guided && !in_array($guided->step, array(GuidedStep::None, GuidedStep::Unavailable, GuidedStep::Ready), \true);
        echo '<h2>' . esc_html($open ? GuidedSetupTexts::guided_waiting_heading($this->service) : SetupTexts::guided_heading()) . '</h2>';
        if (null === $guided || GuidedStep::None === $guided->step || GuidedStep::Unavailable === $guided->step) {
            if (null !== $guided && null !== $guided->reason) {
                Html::notice('info', Html::say($guided->reason, $this->service));
            }
            echo '<p class="tuurio-id-actions">';
            self::print_manual_link();
            echo '</p>';
            return;
        }
        if (GuidedStep::Ready === $guided->step) {
            $this->explanation();
            echo '<p>' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::GuidedAddressesHeading)) . '</p>';
            self::addresses($guided);
            // The script opens Tuurio in a window of its own and fetches this page until the run shows.
            Html::form('guided_start', $guided->startToken, array(GuidedSetup::ADDRESSES_FIELD => (string) $guided->fingerprint), array(), \false, array('tuurio-id-guided-start' => \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, \TuurioId\WordPress\SetupScreen::STEP_GUIDED)));
            echo '<p class="tuurio-id-actions"><a class="button" href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, \TuurioId\WordPress\SetupScreen::STEP_WAY)) . '">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SetupBack)) . '</a> ';
            Html::submit(\TuurioId\WordPress\Wording::text(UserMessage::GuidedApproveAddresses), \true);
            echo '</p></form><p>';
            self::print_manual_link();
            echo '</p>';
            return;
        }
        $approval = GuidedStep::Approval === $guided->step;
        // The script asks Tuurio by itself while this part is on the page (data-tuurio-id-guided-run).
        // The end of the step and the server's clock let the script show the time left (ANF-KERN-602 (d)).
        echo '<div id="tuurio-id-guided-run" data-tuurio-id-guided-run data-interval="' . esc_attr((string) max(3, (int) $guided->interval)) . '"' . (null === $guided->validUntil ? '' : ' data-valid-until="' . esc_attr((string) $guided->validUntil) . '" data-now="' . esc_attr((string) time()) . '"') . '>';
        Html::notice('info', \TuurioId\WordPress\Wording::text($approval ? UserMessage::GuidedWaitingApproval : UserMessage::GuidedWaitingConfirmation));
        if (null !== $this->sign) {
            // The same sign at every step of the run, so that a copy of a page can be told apart.
            echo '<p class="tuurio-id-guided-sign"><strong>' . esc_html(GuidedSetupTexts::guided_sign($this->sign['time'], $this->sign['code'])) . '</strong><br><span class="description">' . esc_html(GuidedSetupTexts::guided_sign_hint($this->service)) . '</span></p>';
        }
        // The script puts the messages of its requests here, so that a refusal is seen (ANF-KERN-501).
        echo '<div class="tuurio-id-guided-messages" aria-live="polite"></div>';
        echo '<div class="notice notice-warning inline tuurio-id-guided-stalled" role="alert" hidden><p>' . esc_html(GuidedSetupTexts::guided_stalled()) . '</p></div>';
        if (null !== $guided->validUntil) {
            echo '<p><strong>' . esc_html(GuidedSetupTexts::guided_valid_until(self::moment($guided->validUntil))) . '</strong> <span class="tuurio-id-guided-remaining" data-template="' . esc_attr(GuidedSetupTexts::guided_remaining('%s')) . '" hidden></span><br>' . esc_html(GuidedSetupTexts::guided_expired_hint()) . '</p>';
            echo '<div class="notice notice-warning inline tuurio-id-guided-soon" hidden><p>' . esc_html(GuidedSetupTexts::guided_soon()) . '</p></div>';
        }
        echo '<p class="description tuurio-id-guided-auto" hidden>' . esc_html(GuidedSetupTexts::guided_asks_by_itself()) . '</p>';
        echo '<p class="description tuurio-id-guided-manual">' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::GuidedManualCheck)) . '</p>';
        if (null !== $guided->browserUrl) {
            echo '<p><a class="button button-primary" data-tuurio-id-guided-open href="' . esc_url($guided->browserUrl) . '" target="tuurio-id-guided" rel="noopener noreferrer">' . esc_html(\TuurioId\WordPress\Wording::text($approval ? UserMessage::GuidedOpenApproval : UserMessage::GuidedOpenConfirmation)) . '</a></p>';
        }
        echo '<div class="tuurio-id-actions tuurio-id-buttons">';
        Html::form('guided_proceed', $guided->continueToken, array(), array(), \false, array('tuurio-id-guided-poll' => ''));
        Html::submit(\TuurioId\WordPress\Texts::text(UserMessage::GuidedCheckNow));
        echo '</form>';
        Html::form('guided_cancel', $guided->cancelToken);
        Html::submit(\TuurioId\WordPress\Texts::text(UserMessage::GuidedCancel));
        echo '</form></div></div>';
        // What helps when the run does not go on stands folded, so that the page shows one state and
        // one next step (UC-01 F5, F9).
        echo '<details class="tuurio-id-guided-stuck"><summary>' . esc_html(SetupFlowTexts::setup_flow('stuck')) . '</summary>';
        if ($approval) {
            // What to check if the approval at Tuurio cannot be reached (UC-01 F5).
            echo '<p class="description tuurio-id-guided-approval-hint">' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::GuidedApprovalHint)) . '</p>';
        }
        if (null !== $guided->startToken) {
            echo '<details><summary>' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::GuidedReplaceRunConfirm)) . '</summary>';
            self::addresses($guided);
            Html::form('guided_start', $guided->startToken, array(GuidedSetup::ADDRESSES_FIELD => (string) $guided->fingerprint));
            echo '<p><label><input type="checkbox" name="' . esc_attr(GuidedSetup::REPLACE_RUN_FIELD) . '" value="' . esc_attr(GuidedSetup::REPLACE_YES) . '" required> ' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::GuidedReplaceRunConfirm)) . '</label></p><p>';
            Html::submit(\TuurioId\WordPress\Texts::text(UserMessage::GuidedReplaceRunConfirm));
            echo '</p></form></details>';
        }
        echo '<p>';
        self::print_manual_link();
        echo '</p></details>';
    }
    /**
     * Writes what happens in the new tab of the guided way, before the button that opens it: sign in or
     * register, the own area with organisation and tenant the first time, the approval of this website
     * with the sign, the way back (UC-01 step 3, F2, F5, F9).
     */
    private function explanation(): void
    {
        echo '<div class="tuurio-id-explain"><h3>' . esc_html(SetupFlowTexts::setup_flow('explain_heading')) . '</h3>';
        echo '<p>' . esc_html(SetupFlowTexts::setup_flow('explain_lead', $this->service)) . '</p><ol>';
        foreach (array('1', '2', '3', '4') as $number) {
            $title = SetupFlowTexts::setup_flow('explain_' . $number . '_title', $this->service);
            echo '<li><strong>' . esc_html($title) . '</strong> ' . esc_html(SetupFlowTexts::setup_flow('explain_' . $number, $this->service)) . '</li>';
        }
        echo '</ol><p class="description">' . esc_html(SetupFlowTexts::setup_flow('explain_note')) . '</p></div>';
    }
    /**
     * Returns a moment as the website shows dates and times, with its time zone, for example
     * "4 November 2026, 6:00 am (Europe/Berlin)" (ANF-KERN-602 (d)).
     *
     * @param int $moment The moment, as a Unix time.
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
     * Writes the link from the guided way to the manual way, step 3B (UC-01).
     *
     * It writes instead of returning markup, so that the address and the label are escaped at the
     * point of output (ANF-KERN-433).
     */
    private static function print_manual_link(): void
    {
        echo '<a class="button" href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, \TuurioId\WordPress\SetupScreen::STEP_MANUAL)) . '">' . esc_html(SettingsTexts::connect_manually()) . '</a>';
    }
    /**
     * Writes the addresses the guided way registers: the main one and one per further domain.
     *
     * @param GuidedSetupPage $guided The guided way.
     */
    private static function addresses(GuidedSetupPage $guided): void
    {
        $all = array_merge(null === $guided->main ? array() : array($guided->main), $guided->additional);
        echo '<table class="form-table tuurio-id-addresses" role="presentation"><tbody>';
        foreach ($all as $address) {
            foreach (self::lines($address) as $line) {
                echo '<tr><th scope="row">' . esc_html(\TuurioId\WordPress\Texts::text($line[0])) . '</th><td><code>' . esc_html($line[1]) . '</code></td></tr>';
            }
        }
        echo '</tbody></table><p class="description">' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::AddressesExplanation)) . '</p>';
    }
    /**
     * Returns the three addresses of a site with their labels.
     *
     * @param SiteAddress $address The site.
     *
     * @return list<array{0: UserMessage, 1: string}> Label and address.
     */
    private static function lines(SiteAddress $address): array
    {
        return array(array(UserMessage::AddressLoginReturn, $address->callbackUrl), array(UserMessage::AddressLogoutReturn, $address->postLogoutUrl), array(UserMessage::AddressLogoutNotification, $address->backChannelLogoutUrl));
    }
    // phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
}
