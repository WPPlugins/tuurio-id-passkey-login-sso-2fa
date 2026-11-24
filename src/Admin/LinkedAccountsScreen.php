<?php

/**
 * The overview of the linked accounts.
 *
 * Use cases UC-21 (remove a link, with the question first) and UC-22 (address states, confirm the
 * stored address). Requirements ANF-KERN-121 to 123 (the question before removing a link; the last
 * access path stays), ANF-KERN-122 and 127 (confirm the stored address), ANF-KERN-129 and 131 (last
 * address, last sign-in, the address states, orphaned links), ANF-KERN-140 (per area for its
 * administrators), ANF-KERN-433, ANF-WP-106, ANF-WP-112 (per site in a network) and ANF-WP-413.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\AccountLink\Api\LinkOverview;
use TuurioId\Core\AccountLink\Api\LinkOverviewRow;
use TuurioId\Core\AccountLink\Api\UnlinkQuestion;
use TuurioId\Core\AccountLink\Api\Unlinking;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Accounts;
use TuurioId\WordPress\AdminPages;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\Texts;
/**
 * Shows what the core's link overview says, with one form per decision.
 *
 * The page has a menu entry of its own, apart from the waiting room: the waiting room holds people who
 * wait for a decision, this page the accounts that are connected. The core decides every form again;
 * unlinking an account with backend access runs as a critical operation with a renewed sign-in. Names
 * and addresses come from outside and are escaped where they are written.
 */
final class LinkedAccountsScreen implements \TuurioId\WordPress\Admin\Screen
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    use \TuurioId\WordPress\Admin\Loads;
    /**
     * The page's slug.
     */
    public const PAGE = AdminPages::LINKS;
    /**
     * Query parameter that names the account whose link is to be removed (`pool|id`).
     */
    public const ACCOUNT_PARAMETER = 'tuurio-id-account';
    /**
     * Query parameter of the last row of the previous page of the overview (`pool|id`).
     */
    public const AFTER_PARAMETER = 'tuurio-id-after';
    /**
     * Rows of the overview per page.
     */
    public const ROWS = 50;
    /**
     * The messages the page's forms send back.
     */
    private const MESSAGES = array(UserMessage::UnlinkExpired, UserMessage::UnlinkStateChanged, UserMessage::UnlinkRefusedLastPath, UserMessage::UnlinkLastPathWarning, UserMessage::Unlinked, UserMessage::AddressConfirmed);
    /**
     * Creates the page.
     *
     * @param string              $service  The name of the sign-in service.
     * @param LinkOverviewRow[]   $rows     The rows of the overview.
     * @param LinkOverviewRow[]   $orphans  The links of accounts that are gone.
     * @param UnlinkQuestion|null $question The question before removing a link, if one was asked.
     * @param FormToken|null      $address  The protection value of the forms that confirm an address.
     * @param FormToken|null      $removal  The protection value of the forms that remove an orphaned
     *                                      link.
     * @param string|null         $next     The account of the last row, if a further page follows.
     * @param UserMessage|null    $message  The message of the previous form.
     */
    private function __construct(private readonly string $service, private readonly array $rows, private readonly array $orphans, private readonly ?UnlinkQuestion $question, private readonly ?FormToken $address, private readonly ?FormToken $removal, private readonly ?string $next, private readonly ?UserMessage $message)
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
        return self::for_account($core, $request, \TuurioId\WordPress\Admin\Html::requested_text(self::ACCOUNT_PARAMETER), \TuurioId\WordPress\Admin\Html::requested_text(self::AFTER_PARAMETER), \TuurioId\WordPress\Admin\Html::requested_message(array_merge(self::MESSAGES, \TuurioId\WordPress\Admin\Html::OPERATION_MESSAGES)));
    }
    /**
     * Asks the core what the overview shows.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request of the page.
     * @param string                 $account The account whose link is to be removed, as `pool|id`, or
     *                                        an empty string.
     * @param string                 $after   The last row of the previous page, as `pool|id`, or an
     *                                        empty string.
     * @param UserMessage|null       $message The message of the previous form.
     *
     * @return self The page.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    public static function for_account(CoreServices $core, ServerRequestInterface $request, string $account, string $after, ?UserMessage $message): self
    {
        $question = null;
        $target = self::account_of($account);
        if (null !== $target) {
            $question = $core->accounts->unlinking->question($request, $target);
            $request = \TuurioId\WordPress\Admin\Html::same_browser($request, null === $question ? array() : $question->setCookies());
        }
        $address = $core->accounts->unlinking->addressForm($request);
        $request = \TuurioId\WordPress\Admin\Html::same_browser($request, null === $address ? array() : array($address->bindingCookie));
        $removal = $core->accounts->overview->removalForm($request);
        $rows = $core->accounts->overview->rows(self::account_of($after), self::ROWS + 1);
        $next = null;
        if (count($rows) > self::ROWS) {
            $rows = array_slice($rows, 0, self::ROWS);
            $last = end($rows);
            $next = $last->account->pool . '|' . $last->account->id;
        }
        return new self(\TuurioId\WordPress\Admin\Html::service($core), $rows, null === $removal ? array() : $core->accounts->overview->orphans(), $question, $address, $removal, $next, $message);
    }
    /**
     * {@inheritDoc}
     */
    public function set_cookies(): array
    {
        return \TuurioId\WordPress\Admin\Html::cookies(null === $this->question ? array() : $this->question->setCookies(), null === $this->address ? array() : array($this->address->bindingCookie), null === $this->removal ? array() : array($this->removal->bindingCookie));
    }
    /**
     * {@inheritDoc}
     */
    public function render(): void
    {
        echo '<div class="wrap tuurio-id-linked-accounts">';
        // One of the tabs of "Accounts and approvals": the page's heading, then the tabs.
        \TuurioId\WordPress\Admin\Html::head(\TuurioId\WordPress\Admin\AdminTexts::accounts_menu());
        \TuurioId\WordPress\Admin\Html::tabs(AdminPages::account_tab_list(), AdminPages::LINKS);
        \TuurioId\WordPress\Admin\Html::message($this->message, $this->service);
        $this->links();
        echo '</div>';
    }
    /**
     * Writes the overview of the links, the question before removing one and the orphaned links.
     */
    private function links(): void
    {
        $question = $this->question;
        if (null !== $question) {
            $this->question($question);
        }
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::links_intro($this->service)) . '</p>';
        if (array() === $this->rows) {
            echo '<p><strong>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::links_empty()) . '</strong></p>';
        } else {
            echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html(Texts::text(UserMessage::AccountOnThisWebsite)) . '</th><th scope="col">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::address_at_service($this->service)) . '</th><th scope="col">' . esc_html(Texts::text(UserMessage::LabelLastSignIn)) . '</th><th scope="col">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::address_state()) . '</th><th scope="col"><span class="screen-reader-text">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::actions()) . '</span></th></tr></thead><tbody>';
            foreach ($this->rows as $row) {
                $this->row($row);
            }
            echo '</tbody></table>';
        }
        if (null !== $this->next) {
            echo '<p><a class="button" href="' . esc_url(AdminPages::url(self::PAGE, '', array(self::AFTER_PARAMETER => $this->next))) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::next_page()) . '</a></p>';
        }
        $removal = $this->removal;
        if (array() !== $this->orphans && null !== $removal) {
            echo '<h2>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::orphans_heading()) . '</h2><p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::orphans_intro()) . '</p><ul>';
            foreach ($this->orphans as $orphan) {
                echo '<li>' . esc_html($orphan->lastEmail ?? \TuurioId\WordPress\Admin\AdminTexts::no_address()) . ' ';
                \TuurioId\WordPress\Admin\Html::form('orphan_remove', $removal, array(LinkOverview::ACCOUNT_FIELD => $orphan->account->id, LinkOverview::POOL_FIELD => $orphan->account->pool));
                \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\AdminTexts::remove_orphan());
                echo '</form></li>';
            }
            echo '</ul>';
        }
    }
    /**
     * Writes one row of the overview.
     *
     * @param LinkOverviewRow $row The row.
     */
    private function row(LinkOverviewRow $row): void
    {
        $user = Accounts::user($row->account);
        $states = array();
        if ($row->unverified) {
            $states[] = Texts::text(UserMessage::LabelAddressUnverified);
        }
        if ($row->conflict) {
            $states[] = Texts::text(UserMessage::LabelAddressConflict);
        }
        if (null !== $row->pendingEmail) {
            $states[] = \TuurioId\WordPress\Admin\AdminTexts::address_pending($row->pendingEmail);
        }
        echo '<tr><td>' . esc_html(null === $user ? \TuurioId\WordPress\Admin\AdminTexts::account_gone() : Accounts::name($user)) . '</td>';
        echo '<td>' . esc_html($row->lastEmail ?? '–') . '</td>';
        echo '<td>' . esc_html(null === $row->lastSignIn ? '–' : \TuurioId\WordPress\Admin\Html::utc($row->lastSignIn)) . '</td>';
        echo '<td>' . esc_html(array() === $states ? \TuurioId\WordPress\Admin\AdminTexts::address_ok() : implode(' · ', $states)) . '</td><td>';
        if (!$row->orphaned) {
            echo '<a class="button" href="' . esc_url(AdminPages::url(self::PAGE, '', array(self::ACCOUNT_PARAMETER => $row->account->pool . '|' . $row->account->id))) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::remove_link()) . '</a> ';
        }
        $address = $this->address;
        if (($row->unverified || $row->conflict) && null !== $address) {
            \TuurioId\WordPress\Admin\Html::form('address_confirm', $address, array(Unlinking::ACCOUNT_FIELD => $row->account->id, Unlinking::POOL_FIELD => $row->account->pool));
            \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\AdminTexts::confirm_address());
            echo '</form>';
        }
        echo '</td></tr>';
    }
    /**
     * Writes the question before removing a link (ANF-KERN-121).
     *
     * @param UnlinkQuestion $question The core's question.
     */
    private function question(UnlinkQuestion $question): void
    {
        $user = Accounts::user($question->account);
        echo '<div class="card"><h2>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::remove_link_of(null === $user ? \TuurioId\WordPress\Admin\AdminTexts::account_gone() : Accounts::name($user))) . '</h2>';
        foreach ($question->texts as $text) {
            $warning = UserMessage::UnlinkConsequence !== $text;
            if ($warning) {
                \TuurioId\WordPress\Admin\Html::notice($question->allowed ? 'warning' : 'error', \TuurioId\WordPress\Admin\Html::say($text, $this->service));
            } else {
                echo '<p>' . esc_html(\TuurioId\WordPress\Admin\Html::say($text, $this->service)) . '</p>';
            }
        }
        $token = $question->formToken;
        if ($question->allowed && null !== $token) {
            \TuurioId\WordPress\Admin\Html::form('unlink', $token, array(Unlinking::ACCOUNT_FIELD => $question->account->id, Unlinking::POOL_FIELD => $question->account->pool));
            if (in_array(UserMessage::UnlinkLastPathWarning, $question->texts, \true)) {
                echo '<p><label><input type="checkbox" name="' . esc_attr(Unlinking::WARNED_FIELD) . '" value="1" required> ' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::warning_read()) . '</label></p>';
            }
            if ($question->renewedSignInNeeded) {
                echo '<p class="description">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::renewed_sign_in_first($this->service)) . '</p>';
            }
            echo '<p class="tuurio-id-actions"><a class="button" href="' . esc_url(AdminPages::url(self::PAGE)) . '">' . esc_html(Texts::text(UserMessage::OwnLinkCancelButton)) . '</a> ';
            \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\AdminTexts::remove_link(), \true);
            echo '</p></form>';
        }
        echo '</div>';
    }
    /**
     * Reads an account written as `pool|id`.
     *
     * @param string $value The value.
     *
     * @return AccountRef|null The account, or null for an empty or malformed value.
     */
    private static function account_of(string $value): ?AccountRef
    {
        $parts = explode('|', $value, 2);
        if (2 !== count($parts)) {
            return null;
        }
        try {
            return new AccountRef($parts[1], $parts[0]);
        } catch (InvalidInput) {
            return null;
        }
    }
    // phpcs:enable
}
