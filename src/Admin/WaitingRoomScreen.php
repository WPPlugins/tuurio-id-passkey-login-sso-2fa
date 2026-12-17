<?php

/**
 * The waiting room.
 *
 * Use case UC-20 (waiting room: link, create, reject, reject several, take a refusal back).
 * Requirements ANF-KERN-112 to 115 (the entries with address at Tuurio, time and reason; decide each,
 * reject several, warning for a reused address), ANF-KERN-140 (per area for its administrators),
 * ANF-KERN-433, ANF-WP-106, ANF-WP-112 (per site in a network) and ANF-WP-413. The
 * linked accounts have a page of their own ({@see LinkedAccountsScreen}).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\AccountLink\Api\WaitingItem;
use TuurioId\Core\AccountLink\Api\WaitingReason;
use TuurioId\Core\AccountLink\Api\WaitingRoom;
use TuurioId\Core\AccountLink\Api\WaitingRoomPage;
use TuurioId\Core\Binding\Api\EntryAnchor;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\AdminPages;
use TuurioId\WordPress\Areas;
use TuurioId\WordPress\NetworkSites;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\Texts;
/**
 * Shows what the core's waiting room says, with one form per decision.
 *
 * The core shows each administrator only the entries of the areas they are responsible for and decides
 * every form again; linking an account with backend access runs as a critical operation with a
 * renewed sign-in. Names and addresses come from outside and are escaped where they are written.
 */
final class WaitingRoomScreen implements \TuurioId\WordPress\Admin\Screen
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    use \TuurioId\WordPress\Admin\Loads;
    /**
     * The page's slug.
     */
    public const PAGE = AdminPages::WAITING;
    /**
     * Name of the tick boxes that choose entries to reject together.
     */
    public const CHOSEN_FIELD = 'tuurio-id-chosen';
    /**
     * The field the core reads the chosen entries from, separated by commas.
     */
    public const ENTRIES_FIELD = WaitingRoom::ENTRIES_FIELD;
    /**
     * The messages the page's forms send back.
     */
    private const MESSAGES = array(UserMessage::WaitingExpired, UserMessage::WaitingAlreadyDecided, UserMessage::WaitingNotAllowed, UserMessage::WaitingRejected, UserMessage::WaitingRefusalRevoked, UserMessage::WaitingStateChanged, UserMessage::WaitingLinked, UserMessage::WaitingCreated);
    /**
     * Creates the page.
     *
     * @param string           $service The name of the sign-in service.
     * @param WaitingRoomPage  $waiting The waiting room.
     * @param UserMessage|null $message The message of the previous form.
     */
    private function __construct(private readonly string $service, private readonly WaitingRoomPage $waiting, private readonly ?UserMessage $message)
    {
    }
    /**
     * {@inheritDoc}
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request of the page.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    public static function prepare(CoreServices $core, ServerRequestInterface $request): \TuurioId\WordPress\Admin\Screen
    {
        return self::with_message($core, $request, \TuurioId\WordPress\Admin\Html::requested_message(array_merge(self::MESSAGES, \TuurioId\WordPress\Admin\Html::OPERATION_MESSAGES)));
    }
    /**
     * Asks the core what the waiting room shows.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request of the page.
     * @param UserMessage|null       $message The message of the previous form.
     *
     * @return self The page.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    public static function with_message(CoreServices $core, ServerRequestInterface $request, ?UserMessage $message): self
    {
        return new self(\TuurioId\WordPress\Admin\Html::service(), $core->accounts->waitingRoom->page($request), $message);
    }
    /**
     * {@inheritDoc}
     */
    public function set_cookies(): array
    {
        return \TuurioId\WordPress\Admin\Html::cookies($this->waiting->setCookies());
    }
    /**
     * {@inheritDoc}
     */
    public function render(): void
    {
        echo '<div class="wrap tuurio-id-waiting-room">';
        // One of the tabs of "Accounts and approvals": the page's heading, then the tabs.
        \TuurioId\WordPress\Admin\Html::head(\TuurioId\WordPress\Admin\AdminTexts::accounts_menu());
        \TuurioId\WordPress\Admin\Html::tabs(AdminPages::account_tab_list(), AdminPages::WAITING);
        \TuurioId\WordPress\Admin\Html::message($this->message, $this->service);
        $this->waiting();
        echo '</div>';
    }
    /**
     * Writes the entries of the waiting room and the remembered refusals.
     */
    private function waiting(): void
    {
        $page = $this->waiting;
        $token = $page->formToken;
        if (null === $token) {
            \TuurioId\WordPress\Admin\Html::notice('info', \TuurioId\WordPress\Admin\AdminTexts::waiting_not_responsible());
            return;
        }
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::waiting_intro()) . '</p>';
        if (array() === $page->items) {
            echo '<p><strong>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::waiting_empty()) . '</strong></p>';
        }
        foreach ($page->items as $index => $item) {
            $this->item($item, $index, $token);
        }
        if (count($page->items) > 1) {
            echo '<div class="card"><h2>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::reject_many_heading()) . '</h2>';
            \TuurioId\WordPress\Admin\Html::form('waiting_reject_many', $token);
            echo '<fieldset><legend class="screen-reader-text">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::reject_many_heading()) . '</legend>';
            foreach ($page->items as $item) {
                echo '<p><label><input type="checkbox" name="' . esc_attr(self::CHOSEN_FIELD) . '[]" value="' . esc_attr($item->key) . '"> ' . esc_html($item->email ?? \TuurioId\WordPress\Admin\AdminTexts::no_address()) . ' · ' . esc_html(\TuurioId\WordPress\Admin\Html::utc($item->at)) . '</label></p>';
            }
            echo '</fieldset><p class="tuurio-id-actions">';
            \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\AdminTexts::reject_chosen());
            echo '</p></form></div>';
        }
        if (array() !== $page->refusals) {
            echo '<h2>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::refusals_heading()) . '</h2>';
            echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html(\TuurioId\WordPress\Admin\LinksTexts::address_at_service($this->service)) . '</th><th scope="col">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::refused_at()) . '</th><th scope="col"><span class="screen-reader-text">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::actions()) . '</span></th></tr></thead><tbody>';
            foreach ($page->refusals as $refusal) {
                echo '<tr><td>' . esc_html($refusal->email ?? \TuurioId\WordPress\Admin\AdminTexts::no_address()) . '</td><td>' . esc_html(\TuurioId\WordPress\Admin\Html::utc($refusal->at)) . '</td><td>';
                \TuurioId\WordPress\Admin\Html::form('waiting_revoke', $token, array(WaitingRoom::ENTRY_FIELD => $refusal->key));
                \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\AdminTexts::revoke_refusal());
                echo '</form></td></tr>';
            }
            echo '</tbody></table>';
        }
    }
    /**
     * Writes one entry of the waiting room with its decisions.
     *
     * @param WaitingItem $item  The entry.
     * @param int         $index Its place on the page, for the IDs of its elements.
     * @param FormToken   $token The protection value of the page's forms.
     */
    private function item(WaitingItem $item, int $index, FormToken $token): void
    {
        $id = 'tuurio-id-entry-' . $index;
        // The mark lets the link of the e-mail about this entry land on it (EntryAnchor).
        echo '<div class="card tuurio-id-entry" id="' . esc_attr(EntryAnchor::waiting($item->key)) . '" aria-labelledby="' . esc_attr($id) . '">';
        echo '<h2 id="' . esc_attr($id) . '">' . esc_html($item->email ?? \TuurioId\WordPress\Admin\AdminTexts::no_address()) . '</h2>';
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::signed_in_at(\TuurioId\WordPress\Admin\Html::utc($item->at))) . (is_multisite() ? ' · ' . esc_html(self::site_name($item->area)) : '') . '</p>';
        echo '<p>' . esc_html(Texts::text($item->reason->message())) . '</p>';
        // An account that is not a member of the site is let in the way of WordPress: the site adds the
        // existing account under Users; its next sign-in then succeeds (ANF-KERN-139, OP-07).
        $site = WaitingReason::NotMember === $item->reason && is_multisite() ? Areas::site_id($item->area) : null;
        if (null !== $site) {
            $url = NetworkSites::on_site($site, static fn(): string => get_admin_url($site, 'user-new.php'));
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::not_member_way()) . ' <a href="' . esc_url($url) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::not_member_link()) . '</a></p>';
        }
        // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- A property of the core, named in the core's style.
        if (null !== $item->pendingUntil) {
            // The decision about this entry was handed to another administrator for approval (UC-25 step
            // 3): it is shown as waiting, so nobody asks for it again.
            // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- See above.
            \TuurioId\WordPress\Admin\Html::notice('info', \TuurioId\WordPress\Admin\AdminTexts::decision_pending(\TuurioId\WordPress\Admin\Html::utc($item->pendingUntil)));
        }
        foreach ($item->warnings as $warning) {
            \TuurioId\WordPress\Admin\Html::notice('warning', \TuurioId\WordPress\Admin\Html::say($warning, $this->service));
        }
        if (array() !== $item->candidates) {
            echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html(Texts::text(UserMessage::AccountOnThisWebsite)) . '</th><th scope="col">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::backend_access()) . '</th><th scope="col">' . esc_html(Texts::text(UserMessage::LabelLastSignIn)) . '</th><th scope="col"><span class="screen-reader-text">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::actions()) . '</span></th></tr></thead><tbody>';
            foreach ($item->candidates as $candidate) {
                echo '<tr><td>' . esc_html($candidate->displayName) . ($candidate->linked ? ' · ' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::already_linked()) : '') . '</td>';
                echo '<td>' . esc_html($candidate->backendAccess ? \TuurioId\WordPress\Admin\AdminTexts::yes() : \TuurioId\WordPress\Admin\AdminTexts::no()) . '</td>';
                echo '<td>' . esc_html(null === $candidate->lastSignIn ? '–' : \TuurioId\WordPress\Admin\Html::utc($candidate->lastSignIn)) . '</td><td>';
                if ($candidate->canLink) {
                    \TuurioId\WordPress\Admin\Html::form('waiting_decide', $token, array(WaitingRoom::ENTRY_FIELD => $item->key, WaitingRoom::DECISION_FIELD => WaitingRoom::LINK, WaitingRoom::ACCOUNT_FIELD => $candidate->account->id));
                    \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\AdminTexts::link_with($candidate->displayName), \true);
                    echo '</form>';
                }
                echo '</td></tr>';
            }
            echo '</tbody></table>';
        }
        echo '<div class="tuurio-id-actions tuurio-id-buttons">';
        if ($item->canCreate) {
            \TuurioId\WordPress\Admin\Html::form('waiting_decide', $token, array(WaitingRoom::ENTRY_FIELD => $item->key, WaitingRoom::DECISION_FIELD => WaitingRoom::CREATE));
            \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\AdminTexts::create_account());
            echo '</form>';
        }
        \TuurioId\WordPress\Admin\Html::form('waiting_decide', $token, array(WaitingRoom::ENTRY_FIELD => $item->key, WaitingRoom::DECISION_FIELD => WaitingRoom::REJECT));
        \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\AdminTexts::reject());
        echo '</form></div></div>';
    }
    /**
     * Returns the name of the site of an area, in a network.
     *
     * @param string $area The area's identifier, the ID of the site.
     *
     * @return string The site's name, or the identifier if the site is unknown.
     */
    private static function site_name(string $area): string
    {
        $site = Areas::site_id($area);
        $details = null === $site ? \false : NetworkSites::on_site($site, static fn() => get_blog_details($site));
        return $details instanceof \WP_Site && NetworkSites::id($details->blog_id) === $site ? (string) $details->blogname : $area;
    }
    // phpcs:enable
}
