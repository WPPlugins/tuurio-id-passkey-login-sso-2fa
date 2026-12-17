<?php

/**
 * The four-eyes requests an administrator may approve, reject or withdraw.
 *
 * Use case UC-25, steps 4 to 6, errors F2 and F6; UC-02 step 2. Requirements ANF-KERN-423 (what
 * exactly, which effect, who, when, until when; approve or reject after a renewed sign-in),
 * ANF-KERN-424 (the requester may withdraw; the hint after a request lapsed), ANF-KERN-425 (the
 * warning after the approval switched itself off), ANF-KERN-140 (the administrators of the area and of the installation),
 * ANF-KERN-433, ANF-WP-106 and ANF-WP-413.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Binding\Api\EntryAnchor;
use TuurioId\Core\Protection\Api\FourEyesApproval;
use TuurioId\Core\Protection\Api\FourEyesPage;
use TuurioId\Core\Shared\Api\MessageValues;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Accounts;
use TuurioId\WordPress\AdminPages;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\Texts;
/**
 * Lists the open requests the core offers the current account, each with its buttons.
 *
 * The core decides which requests an account sees and checks each decision again; approving begins
 * with the approver's renewed sign-in at Tuurio. Outcomes of critical operations that lead back to this
 * page are shown on top.
 */
final class ApprovalsScreen implements \TuurioId\WordPress\Admin\Screen
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    use \TuurioId\WordPress\Admin\Loads;
    /**
     * The page's slug.
     */
    public const PAGE = AdminPages::APPROVALS;
    /**
     * The messages the page's forms send back.
     */
    private const MESSAGES = array(UserMessage::FourEyesRejected, UserMessage::FourEyesWithdrawn, UserMessage::FourEyesExpired, UserMessage::FourEyesNotAllowed);
    /**
     * Creates the page.
     *
     * @param FourEyesPage     $page    The requests.
     * @param string           $service The name of the sign-in service.
     * @param UserMessage|null $message The message of the previous form.
     */
    private function __construct(private readonly FourEyesPage $page, private readonly string $service, private readonly ?UserMessage $message)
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
        return self::with_message($core, $request, \TuurioId\WordPress\Admin\Html::requested_message(array_merge(self::MESSAGES, \TuurioId\WordPress\Admin\Html::OPERATION_MESSAGES)));
    }
    /**
     * Asks the core for the requests.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request of the page.
     * @param UserMessage|null       $message The message of the previous form.
     *
     * @return self The page.
     *
     * @throws \RuntimeException If a store fails.
     */
    public static function with_message(CoreServices $core, ServerRequestInterface $request, ?UserMessage $message): self
    {
        return new self($core->four_eyes->page($request), \TuurioId\WordPress\Admin\Html::service(), $message);
    }
    /**
     * {@inheritDoc}
     */
    public function set_cookies(): array
    {
        return $this->page->setCookies();
    }
    /**
     * {@inheritDoc}
     */
    public function render(): void
    {
        echo '<div class="wrap tuurio-id-approvals">';
        // One of the tabs of "Accounts and approvals": the page's heading, then the tabs.
        \TuurioId\WordPress\Admin\Html::head(\TuurioId\WordPress\Admin\AdminTexts::accounts_menu());
        \TuurioId\WordPress\Admin\Html::tabs(AdminPages::account_tab_list(), AdminPages::APPROVALS);
        \TuurioId\WordPress\Admin\Html::message($this->message, $this->service);
        if (null !== $this->page->notice) {
            \TuurioId\WordPress\Admin\Html::notice('warning', \TuurioId\WordPress\Admin\Html::say($this->page->notice, $this->service));
        }
        // A request of the current account that lapsed: what it was, that nothing was carried out and
        // that it is to be asked for again; the core keeps the hint for 24 hours (ANF-KERN-424).
        foreach ($this->page->lapsed as $lapsed) {
            \TuurioId\WordPress\Admin\Html::notice('warning', \TuurioId\WordPress\Admin\Html::say($lapsed->message(), $this->service, array(MessageValues::change($lapsed->summary, $lapsed->summaryParameters))));
        }
        // What the tab is for, in one sentence, also when nothing waits (as the tab of the waiting room).
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\LinksTexts::approvals_intro()) . '</p>';
        if (array() === $this->page->items) {
            echo '<p><strong>' . esc_html(\TuurioId\WordPress\Admin\LinksTexts::approvals_empty()) . '</strong></p></div>';
            return;
        }
        foreach ($this->page->items as $index => $item) {
            $id = 'tuurio-id-request-' . $index;
            $user = Accounts::user($item->requester);
            // The mark lets the link of the e-mails about this request land on it (EntryAnchor).
            echo '<div class="card" id="' . esc_attr(EntryAnchor::approval($item->id)) . '" aria-labelledby="' . esc_attr($id) . '">';
            echo '<h2 id="' . esc_attr($id) . '">' . esc_html(\TuurioId\WordPress\Admin\Html::say($item->summary, $this->service, $item->summaryParameters)) . '</h2>';
            echo '<table class="form-table" role="presentation"><tbody>';
            echo '<tr><th scope="row">' . esc_html(\TuurioId\WordPress\Admin\LinksTexts::requested_by()) . '</th><td>' . esc_html(null === $user ? \TuurioId\WordPress\Admin\LinksTexts::account_gone() : Accounts::name($user)) . '</td></tr>';
            echo '<tr><th scope="row">' . esc_html(\TuurioId\WordPress\Admin\LinksTexts::requested_at()) . '</th><td>' . esc_html(\TuurioId\WordPress\Admin\Html::utc($item->createdAt)) . '</td></tr>';
            echo '<tr><th scope="row">' . esc_html(\TuurioId\WordPress\Admin\LinksTexts::valid_until()) . '</th><td>' . esc_html(\TuurioId\WordPress\Admin\Html::utc($item->expiresAt)) . '</td></tr>';
            echo '</tbody></table>';
            \TuurioId\WordPress\Admin\Html::form('four_eyes_decide', $item->formToken);
            if ($item->mayApprove) {
                \TuurioId\WordPress\Admin\Html::submit(Texts::text(UserMessage::FourEyesApproveButton), \true, FourEyesApproval::CHOICE_FIELD, FourEyesApproval::CHOICE_APPROVE);
                \TuurioId\WordPress\Admin\Html::submit(Texts::text(UserMessage::FourEyesRejectButton), \false, FourEyesApproval::CHOICE_FIELD, FourEyesApproval::CHOICE_REJECT);
            }
            if ($item->mayWithdraw) {
                \TuurioId\WordPress\Admin\Html::submit(Texts::text(UserMessage::FourEyesWithdrawButton), \false, FourEyesApproval::CHOICE_FIELD, FourEyesApproval::CHOICE_WITHDRAW);
            }
            echo '</form>';
            if ($item->mayApprove) {
                echo '<p class="description">' . esc_html(\TuurioId\WordPress\Admin\LinksTexts::renewed_sign_in_first($this->service)) . '</p>';
            }
            echo '</div>';
        }
        echo '</div>';
    }
    // phpcs:enable
}
