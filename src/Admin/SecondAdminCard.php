<?php

/**
 * The second administrator, on the own tab "Second administrator" of the settings and in step 5 of
 * the setup; the chosen person's own office on the tab "Your access".
 *
 * Use case UC-08, step 6, with UC-09 (a) and UC-09 (b) step 0. Requirement ANF-KERN-426 (d): the
 * second administrator is another administrator whose account is connected already; only an
 * administrator whose own account is connected chooses, sends again and ends (criteria (8a) to (8d)).
 * Without such an account the card names the way for further administrators (UC-09 (a)) instead of
 * ways that give rights or create accounts, and leads to the waiting room only while sign-ins wait
 * there (criterion (8c)). The point is done when the chosen person is connected and accepted the
 * office. With ANF-KERN-105 (the plugin links, creates and promotes nobody here) and ANF-KERN-429
 * (choosing, accepting, sending again, ending and giving back are forms with a protection value).
 * Criteria (6c), (6d): the card shows when the notification to the chosen person went or that it
 * failed, and offers to send it again within the limits. Criterion (7): the card has three states (no
 * second administrator, pending, active) and names who chose and when and what is missing, also a
 * lost connection (criterion (8e)). Criterion (7g): ending the office needs the ticked confirmation.
 * Criterion (7c): the chosen person sees the own office on the page of the own account and may give
 * it back there.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\SecondAdministrator;
use TuurioId\Core\Protection\Api\SecondAdministratorState;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Accounts;
use TuurioId\WordPress\AdminPages;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\Plugin;
use TuurioId\WordPress\Texts;
/**
 * Shows how far the second administrator is set up, lets an administrator choose the person and lets
 * the chosen person accept the office.
 *
 * The card reads the state from the core ({@see SecondAdministrator::state()}) and writes five forms:
 * `second_admin_choose`, `second_admin_notify` and `second_admin_end` for a connected administrator of
 * the installation other than the chosen person ({@see SecondAdministrator::decides()}),
 * `second_admin_accept` and `second_admin_return` for the chosen person. Everybody else sees the state
 * without actions; the core checks every action again.
 *
 * Example: `SecondAdminCard::prepare( $core, $request )->render( $service, array() );`
 */
final class SecondAdminCard
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    /**
     * The anchor of the card, which the task of the checklist leads to.
     */
    public const ANCHOR = 'tuurio-id-second-admin';
    /**
     * The tab of the settings that shows the card.
     */
    public const TAB = 'second-admin';
    /**
     * Creates the card.
     *
     * @param SecondAdministratorState $state      How far the setup is.
     * @param array<int, \WP_User>     $candidates The administrators that can be chosen.
     * @param \WP_User|null            $chosen     The chosen account, if it still exists.
     * @param FormToken|null           $choose     The protection value of the choosing form; null for
     *                                             an account that does not decide: not connected, no
     *                                             administrator of the installation, or the chosen
     *                                             person.
     * @param FormToken|null           $accept     The protection value of the accepting form; null
     *                                             unless the acting account is the chosen one and has
     *                                             not accepted yet.
     * @param FormToken|null           $notify     The protection value of the form that sends the
     *                                             notification again; null unless the acting account
     *                                             can choose and the point is not done.
     * @param FormToken|null           $end        The protection value of the form that ends the
     *                                             office; null unless the acting account can choose, a
     *                                             person is chosen and it is not the acting one.
     * @param FormToken|null           $give_back  The protection value of the form with which the
     *                                             chosen person gives the office back; null unless the
     *                                             acting account is the chosen one.
     * @param \WP_User|null            $by         The administrator who chose, if still there.
     * @param bool                     $waiting    True if sign-ins wait in the waiting room and the
     *                                             acting account decides (criterion (8c)).
     * @param bool                     $mine       True if the acting account is the chosen person.
     *
     * @phpstan-param list<\WP_User> $candidates
     */
    private function __construct(private readonly SecondAdministratorState $state, private readonly array $candidates, private readonly ?\WP_User $chosen, private readonly ?FormToken $choose, private readonly ?FormToken $accept, private readonly ?FormToken $notify, private readonly ?FormToken $end, private readonly ?FormToken $give_back, private readonly ?\WP_User $by, private readonly bool $waiting = \false, private readonly bool $mine = \false)
    {
    }
    /**
     * Asks the core what the card shows.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request of the page.
     *
     * @return self The card.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    public static function prepare(CoreServices $core, ServerRequestInterface $request): self
    {
        $user = wp_get_current_user();
        $current = $user->exists() ? new AccountRef((string) $user->ID, Plugin::ACCOUNT_POOL) : null;
        $state = $core->second_admin->state();
        $mine = $state->isChosen($current);
        // Criterion (8a): only a connected administrator of the installation decides, and not about the
        // own office; the chosen person accepts and gives back on the page of the own account.
        $decides = $user->exists() && Accounts::is_installation_admin($user) && !$mine && $core->second_admin->decides();
        $choose = $decides ? $core->second_admin->chooseForm($request) : null;
        $request = \TuurioId\WordPress\Admin\Html::same_browser($request, null === $choose ? array() : array($choose->bindingCookie));
        $accept = $state->awaitsAcceptanceFrom($current) ? $core->second_admin->acceptForm($request) : null;
        $request = \TuurioId\WordPress\Admin\Html::same_browser($request, null === $accept ? array() : array($accept->bindingCookie));
        $notify = null !== $choose && null !== $state->account && !$state->isDone() ? $core->second_admin->notifyForm($request) : null;
        $request = \TuurioId\WordPress\Admin\Html::same_browser($request, null === $notify ? array() : array($notify->bindingCookie));
        $end = null !== $choose && null !== $state->account ? $core->second_admin->endForm($request) : null;
        $request = \TuurioId\WordPress\Admin\Html::same_browser($request, null === $end ? array() : array($end->bindingCookie));
        $back = $mine ? $core->second_admin->giveBackForm($request) : null;
        $candidates = array();
        foreach ($core->second_admin->candidates() as $account) {
            $candidate = Accounts::user($account);
            if (null !== $candidate) {
                $candidates[] = $candidate;
            }
        }
        // Criterion (8c): the way to the waiting room stands only while sign-ins wait there, read fresh.
        $waiting = null !== $choose && $core->accounts->waitingRoom->waitingCount() > 0;
        return new self($state, $candidates, null === $state->account ? null : Accounts::user($state->account), $choose, $accept, $notify, $end, $back, null === $state->chosenBy ? null : Accounts::user($state->chosenBy), $waiting, $mine);
    }
    /**
     * Writes the state of the second administrator in one sentence with the way to its page, for the
     * checklist of the own account (criterion (7)).
     */
    public function summary(): void
    {
        $name = null === $this->chosen ? '' : Accounts::name($this->chosen);
        if (null === $this->state->account) {
            $text = \TuurioId\WordPress\Admin\AdminTexts::second_admin('summary_none');
        } elseif ($this->state->isDone()) {
            $text = \TuurioId\WordPress\Admin\AdminTexts::second_admin('summary_active', $name);
        } else {
            $text = \TuurioId\WordPress\Admin\AdminTexts::second_admin('summary_pending', $name);
        }
        echo '<p class="tuurio-id-second-admin-summary">' . esc_html($text) . ' <a href="' . esc_url(self::page()) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('open_page')) . '</a></p>';
    }
    /**
     * Returns the address of the tab "Second administrator" of the settings.
     *
     * @return string The address; not escaped.
     */
    public static function page(): string
    {
        return AdminPages::tab(AdminPages::SETTINGS, self::TAB) . '#' . self::ANCHOR;
    }
    /**
     * Returns the cookies the card's forms need.
     *
     * @return list<string> Values of `Set-Cookie`.
     */
    public function set_cookies(): array
    {
        return \TuurioId\WordPress\Admin\Html::cookies(null === $this->choose ? array() : array($this->choose->bindingCookie), null === $this->accept ? array() : array($this->accept->bindingCookie), null === $this->notify ? array() : array($this->notify->bindingCookie), null === $this->end ? array() : array($this->end->bindingCookie), null === $this->give_back ? array() : array($this->give_back->bindingCookie));
    }
    /**
     * Tells whether the acting account is the chosen person and has not accepted the office yet.
     *
     * @return bool True if the page shows the form that accepts.
     */
    public function awaits_acceptance(): bool
    {
        return null !== $this->accept;
    }
    /**
     * Tells whether the second administrator is set up.
     *
     * @return bool True if the chosen person administers the installation, is connected and accepted.
     */
    public function done(): bool
    {
        return $this->state->isDone();
    }
    /**
     * Writes the own office of the chosen person: the acceptance where it is due, the next step when
     * the account lost its connection, and the way to give the office back.
     *
     * ANF-KERN-426 (d), criteria (7), (7c), (8e): the block stands on the page of the own account
     * whatever the state of the own link; only a connected person can be chosen, so a missing link is
     * a lost one, and the person sees how to connect again.
     *
     * @param string                $service The name of the sign-in service.
     * @param array<string, string> $query   Values of the forms' address: the tab to lead back to.
     */
    public function acceptance(string $service, array $query): void
    {
        if (null === $this->give_back && null === $this->accept) {
            return;
        }
        $accepted = null !== $this->state->acceptedAt;
        echo '<div class="notice notice-info inline tuurio-id-second-admin-accept"><h2>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin($accepted ? 'own_heading' : 'accept_heading')) . '</h2>';
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('accept_text')) . '</p>';
        $this->chosen_by();
        if ($accepted) {
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('own_accepted', self::when((int) $this->state->acceptedAt))) . '</p>';
        }
        if (!$this->state->linked) {
            $user = wp_get_current_user();
            echo '<p><strong>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('own_next', $service, $user->user_email)) . '</strong></p>';
        }
        if (null !== $this->accept) {
            \TuurioId\WordPress\Admin\Html::form('second_admin_accept', $this->accept, array(), $query);
            echo '<p><label><input type="checkbox" name="' . esc_attr(SecondAdministrator::ACCEPT_FIELD) . '" value="1" required> ' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('accept_confirm')) . '</label></p>';
            echo '<p class="tuurio-id-actions">';
            \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\AdminTexts::second_admin('accept_button'), \true);
            echo '</p></form>';
        }
        if (null !== $this->give_back) {
            echo '<p class="description">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('give_back_text')) . '</p>';
            \TuurioId\WordPress\Admin\Html::form('second_admin_return', $this->give_back, array(), $query);
            echo '<p class="tuurio-id-actions">';
            \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\AdminTexts::second_admin('give_back_button'));
            echo '</p></form>';
        }
        echo '</div>';
    }
    /**
     * Writes who chose the second administrator and when (criterion (7)).
     */
    private function chosen_by(): void
    {
        if (null === $this->state->account || null === $this->state->chosenAt) {
            return;
        }
        $text = \TuurioId\WordPress\Admin\AdminTexts::second_admin('chosen_by', null === $this->by ? '—' : Accounts::name($this->by), self::when($this->state->chosenAt));
        echo '<p class="tuurio-id-second-admin-chosen-by">' . esc_html($text) . '</p>';
    }
    /**
     * Writes the card in one of its three states (criterion (7)): no second administrator, with the
     * ways to set one; pending, with what is missing, the notification and the actions send again,
     * choose another person and end; active, with "Edit" that opens choosing another person and ending.
     *
     * @param string                $service The name of the sign-in service.
     * @param array<string, string> $query   Values of the forms' address: the tab to lead back to.
     */
    public function render(string $service, array $query): void
    {
        $state = $this->state;
        $name = null === $this->chosen ? '' : Accounts::name($this->chosen);
        if (null === $state->account) {
            $badge = 'state_none';
        } else {
            $badge = $state->isDone() ? 'state_active' : 'state_pending';
        }
        echo '<div class="card tuurio-id-second-admin" id="' . esc_attr(self::ANCHOR) . '"><h2>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('tab')) . ' <span class="tuurio-id-badge tuurio-id-badge-' . esc_attr($badge) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin($badge)) . '</span></h2>';
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('lead')) . '</p>';
        if (null === $state->account) {
            if (null !== $this->choose) {
                echo '<h3>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('set')) . '</h3>';
                $this->ways(\false, $service, $query);
            } else {
                $this->read_only($service);
            }
            echo '</div>';
            return;
        }
        if ($state->isDone()) {
            \TuurioId\WordPress\Admin\Html::notice('success', \TuurioId\WordPress\Admin\AdminTexts::second_admin('done', $name, $service));
        }
        echo '<ol class="tuurio-id-second-admin-steps">';
        self::step(null !== $this->chosen && $state->administrator, null === $this->chosen ? \TuurioId\WordPress\Admin\AdminTexts::second_admin('step_chosen') : \TuurioId\WordPress\Admin\AdminTexts::second_admin('step_chosen_name', $name, $this->chosen->user_email));
        self::step($state->linked, \TuurioId\WordPress\Admin\AdminTexts::second_admin('step_linked', $service));
        self::step(null !== $state->acceptedAt, \TuurioId\WordPress\Admin\AdminTexts::second_admin('step_accepted'));
        echo '</ol>';
        $this->chosen_by();
        if (null !== $this->chosen && !$state->administrator) {
            \TuurioId\WordPress\Admin\Html::notice('warning', \TuurioId\WordPress\Admin\AdminTexts::second_admin('lost_rights', $name));
        }
        if (null !== $this->chosen && $state->administrator && !$state->isDone()) {
            if (!$state->linked) {
                // Criterion (8e): only a connected person can be chosen, so a missing link is a lost one.
                \TuurioId\WordPress\Admin\Html::notice('warning', \TuurioId\WordPress\Admin\AdminTexts::second_admin('lost_link', $name, $service));
            }
            if (null === $state->acceptedAt) {
                echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('next_accept', $name)) . '</p>';
            }
            $this->notice_state($name, $query);
        }
        if (null === $this->choose && null === $this->end) {
            $this->read_only($service);
            echo '</div>';
            return;
        }
        // Pending: the changes stand open under the state; active: they open with "Edit".
        $active = $state->isDone();
        echo $active ? '<details class="tuurio-id-second-admin-edit"><summary class="button">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('edit')) . '</summary>' : '';
        if (null !== $this->choose) {
            $this->ways(\true, $service, $query);
        }
        $this->end_form($name, $query);
        echo $active ? '</details>' : '';
        echo '</div>';
    }
    /**
     * Writes the form that ends the office, with the confirmation it needs (criterion (7g)).
     *
     * @param string                $name  The name of the chosen person.
     * @param array<string, string> $query Values of the form's address.
     */
    private function end_form(string $name, array $query): void
    {
        if (null === $this->end) {
            return;
        }
        echo '<p class="description">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('end_text')) . '</p>';
        \TuurioId\WordPress\Admin\Html::form('second_admin_end', $this->end, array(), $query);
        echo '<p><label><input type="checkbox" name="' . esc_attr(SecondAdministrator::END_FIELD) . '" value="1" required> ' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('end_confirm', $name)) . '</label></p>';
        echo '<p class="tuurio-id-actions">';
        \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\AdminTexts::second_admin('end_button'));
        echo '</p></form>';
    }
    /**
     * Writes whether the notification to the chosen person went, and the way to send it again.
     *
     * ANF-KERN-426 (d), criteria (6c) and (6d): a failed notification is a warning; the button stands
     * only while the core allows sending again, otherwise the card says from when, or that the limit of
     * the day is used up.
     *
     * @param string                $name  The name of the chosen person.
     * @param array<string, string> $query Values of the form's address.
     */
    private function notice_state(string $name, array $query): void
    {
        $state = $this->state;
        if (null !== $state->noticeFailedAt) {
            \TuurioId\WordPress\Admin\Html::notice('warning', \TuurioId\WordPress\Admin\AdminTexts::second_admin('notice_failed', $name, self::when($state->noticeFailedAt)));
        } elseif (null !== $state->noticeAt) {
            echo '<p class="tuurio-id-second-admin-notice">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('notice_sent', $name, self::when($state->noticeAt))) . '</p>';
        } else {
            echo '<p class="tuurio-id-second-admin-notice">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('notice_none', $name)) . '</p>';
        }
        if (null === $this->notify) {
            return;
        }
        if (null === $state->notifyAgainFrom) {
            echo '<p class="description">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('notice_limit')) . '</p>';
            return;
        }
        if ($state->notifyAgainFrom > time()) {
            echo '<p class="description">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('notice_wait', self::when($state->notifyAgainFrom))) . '</p>';
            return;
        }
        \TuurioId\WordPress\Admin\Html::form('second_admin_notify', $this->notify, array(), $query);
        echo '<p class="tuurio-id-actions">';
        \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\AdminTexts::second_admin(null === $state->noticeAt && null === $state->noticeFailedAt ? 'notice_send' : 'notice_again'));
        echo '</p></form>';
    }
    /**
     * Returns a moment in the date and time format of the website.
     *
     * @param int $moment Unix time.
     *
     * @return string The date and time; not escaped.
     */
    private static function when(int $moment): string
    {
        $date = get_option('date_format');
        $time = get_option('time_format');
        return (string) wp_date((is_string($date) && '' !== $date ? $date : 'Y-m-d') . ' ' . (is_string($time) && '' !== $time ? $time : 'H:i'), $moment);
    }
    /**
     * Writes one of the three things that have to be true, with its state.
     *
     * @param bool   $done True if it is true now.
     * @param string $text What has to be true.
     */
    private static function step(bool $done, string $text): void
    {
        echo '<li class="' . esc_attr($done ? 'tuurio-id-step-done' : 'tuurio-id-step-open') . '"><span class="dashicons ' . esc_attr($done ? 'dashicons-yes-alt' : 'dashicons-marker') . '" aria-hidden="true"></span> ';
        echo '<span class="screen-reader-text">' . esc_html($done ? \TuurioId\WordPress\Admin\AdminTexts::point_done() : \TuurioId\WordPress\Admin\AdminTexts::point_open()) . ': </span>' . esc_html($text) . '</li>';
    }
    /**
     * Writes the hint for an account that sees the card without actions (criterion (8d)).
     *
     * The chosen person learns that the own office stands on the page of the own account; any other
     * account learns who may change the second administrator.
     *
     * @param string $service The name of the sign-in service.
     */
    private function read_only(string $service): void
    {
        if ($this->mine) {
            echo '<p class="tuurio-id-second-admin-read-only">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('readonly_own')) . ' <a href="' . esc_url(AdminPages::tab(AdminPages::SETTINGS, 'my-account')) . '">' . esc_html(Texts::text(UserMessage::SettingsTabMyAccount)) . '</a></p>';
            return;
        }
        echo '<p class="tuurio-id-second-admin-read-only">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('readonly', $service)) . '</p>';
    }
    /**
     * Writes the one way to a second administrator: choosing a connected administrator.
     *
     * Criteria (8b), (8c): only connected administrators of the installation are offered. Without one
     * the card names the way for further administrators (UC-09 (a)); it gives no rights and creates no
     * account, and it leads to the waiting room only while sign-ins wait there.
     *
     * @param bool                  $change  True if a person is chosen already: the way then stands
     *                                       under "Choose another person".
     * @param string                $service The name of the sign-in service.
     * @param array<string, string> $query   Values of the form's address.
     */
    private function ways(bool $change, string $service, array $query): void
    {
        echo $change ? '<details><summary>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('change')) . '</summary>' : '';
        echo '<h3>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('way_existing')) . '</h3>';
        if (array() === $this->candidates) {
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('none', $service)) . '</p>';
            // In a network only a super administrator administers the installation (ANF-WP-106, ANF-WP-112).
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin(is_multisite() ? 'none_way_network' : 'none_way', $service)) . '</p>';
            if ($this->waiting) {
                \TuurioId\WordPress\Admin\Html::notice('info', \TuurioId\WordPress\Admin\AdminTexts::second_admin('waiting_hint'));
                echo '<p class="tuurio-id-actions"><a class="' . esc_attr($change ? 'button' : 'button button-primary') . '" href="' . esc_url(AdminPages::url(AdminPages::WAITING)) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('waiting_room')) . '</a></p>';
            }
        } else {
            \TuurioId\WordPress\Admin\Html::form('second_admin_choose', $this->choose, array(SecondAdministrator::POOL_FIELD => Plugin::ACCOUNT_POOL), $query);
            // While nobody is chosen, the newest connected administrator account is proposed: it is most
            // likely the one just connected in the waiting room.
            $proposed = null === $this->chosen ? max(array_map(static fn(\WP_User $candidate): int => $candidate->ID, $this->candidates)) : $this->chosen->ID;
            echo '<p><label for="tuurio-id-second-account">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('select')) . '</label> <select id="tuurio-id-second-account" name="' . esc_attr(SecondAdministrator::ACCOUNT_FIELD) . '" required>';
            foreach ($this->candidates as $candidate) {
                echo '<option value="' . esc_attr((string) $candidate->ID) . '"' . ($proposed === $candidate->ID ? ' selected' : '') . '>' . esc_html(Accounts::name($candidate) . ' (' . $candidate->user_email . ')') . '</option>';
            }
            echo '</select></p><p class="tuurio-id-actions">';
            \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\AdminTexts::second_admin('choose'), !$change);
            echo '</p></form>';
        }
        echo '<p class="description">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::second_admin('rights_note')) . '</p>';
        echo $change ? '</details>' : '';
    }
    // phpcs:enable
}
