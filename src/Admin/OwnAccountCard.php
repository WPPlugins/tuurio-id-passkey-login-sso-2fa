<?php

/**
 * The card of the tab "Your access": linking the own administrator account, then securing the access.
 *
 * Use cases UC-08 (steps 1 to 8, errors F1 to F6) and UC-24 (step 7: connect the own account again
 * after the emergency access). Requirements ANF-KERN-117 and 118 (the own account first; both
 * accounts shown before the confirmation, with the warning), ANF-KERN-404 (the preset of the own
 * password sign-in takes effect after linking), ANF-KERN-408 (connect again after the emergency
 * access), ANF-KERN-421, ANF-KERN-426 (the checklist with its four points and links;
 * (a) to (c) ticked through the one write path; (d) the further administrator, which nobody ticks: the
 * core reads the accounts and their connections on every call, and one administrator may confirm to
 * administer alone), ANF-KERN-427 (the sentence on what the plugin cannot check), ANF-WP-505 (3), (4)
 * (the warning about application passwords and keys before linking), ANF-KERN-433 and ANF-WP-413.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\AccountLink\Api\OwnAdminLink;
use TuurioId\Core\AccountLink\Api\OwnAdminLinkPage;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\FurtherAdministrators;
use TuurioId\Core\Protection\Api\FurtherAdministratorsState;
use TuurioId\Core\Protection\Api\HardeningChecklist;
use TuurioId\Core\Protection\Api\HardeningLink;
use TuurioId\Core\Protection\Api\HardeningPoint;
use TuurioId\Core\Settings\Api\Connection;
use TuurioId\Core\Settings\Api\TuurioLinks;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Accounts;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\PasswordGuard;
use TuurioId\WordPress\Texts;
/**
 * Shows the state of `OwnAdminLink::page()`: the offer, the confirmation with both accounts, the
 * reason why linking is not available, or, once linked, the checklist "Protect your access".
 *
 * In a session of the emergency access the card offers "Connect my account again" first
 * ({@see \TuurioId\Core\Protection\Api\EmergencyRelink}); after the renewed sign-in the card shows
 * both accounts and asks, as for the first link (ANF-KERN-408). The address of a form names the tab the
 * answer leads back to, so that the setup's step 5 and the settings share this card.
 */
final class OwnAccountCard
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    /**
     * The messages the card's forms send back.
     */
    public const MESSAGES = array(UserMessage::OwnLinkCompleted, UserMessage::OwnLinkCancelled, UserMessage::OwnLinkExpired, UserMessage::OwnLinkFailed, UserMessage::OwnLinkStateChanged, UserMessage::OwnLinkTuurioAccountTaken, UserMessage::OwnLinkNotAvailable, UserMessage::OwnLinkNotAllowed, UserMessage::OwnLinkAlreadyLinked, UserMessage::TuurioUnreachable, UserMessage::SignInUnavailable, UserMessage::OwnLinkReplaced, UserMessage::OwnLinkNotAssigned, UserMessage::OwnLinkConfirmationExpired);
    /**
     * Creates the card.
     *
     * @param OwnAdminLinkPage $page      What the core says the card shows.
     * @param HardeningPoint[] $points    The points of the checklist, once linked.
     * @param FormToken|null   $hardening The protection value of the checklist's forms.
     * @param FormToken|null   $relink    The protection value of "Connect my account again", in a
     *                                    session of the emergency access.
     * @param Connection|null  $connection The stored connection, for the links to Tuurio.
     * @param string           $handbook  The address of the handbook page on the emergency access.
     * @param FormToken|null   $alone     The protection value of "I administer this website alone", while
     *                                    no further administrator is connected.
     * @param string           $accounts  The address of the page of the connected accounts.
     * @param string           $warning   The warning about application passwords and keys, or an
     *                                    empty string.
     * @param bool             $password_off True if the own password sign-in is off.
     * @param TuurioLinks      $links     The one place that forms the addresses at Tuurio
     *                                    (ANF-KERN-748).
     */
    private function __construct(public readonly OwnAdminLinkPage $page, private readonly array $points, private readonly ?FormToken $hardening, private readonly ?FormToken $relink, private readonly ?Connection $connection, private readonly string $handbook, private readonly ?FormToken $alone, private readonly string $accounts, private readonly string $warning, private readonly bool $password_off, private readonly TuurioLinks $links)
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
        $relink = $core->emergency_relink->isOffered() ? \TuurioId\WordPress\Admin\Forms::issue($core, $request, 'emergency_relink') : null;
        $request = \TuurioId\WordPress\Admin\Html::same_browser($request, null === $relink ? array() : array($relink->bindingCookie));
        $page = $core->own_admin_link->page($request);
        $request = \TuurioId\WordPress\Admin\Html::same_browser($request, $page->setCookies());
        $linked = OwnAdminLinkPage::STATE_LINKED === $page->state;
        $tick = $linked ? $core->hardening->form($request) : null;
        // Offered only while no further administrator is connected; the core decides (ANF-KERN-426 (d)).
        $alone = $linked ? $core->further->aloneForm(\TuurioId\WordPress\Admin\Html::same_browser($request, null === $tick ? array() : array($tick->bindingCookie))) : null;
        return new self($page, $linked ? $core->hardening->points() : array(), $tick, $relink, $core->settings->connection(), $core->parts->system->handbookPage(), $alone, $core->parts->system->linkedAccountsPage(), OwnAdminLinkPage::STATE_OFFER === $page->state || OwnAdminLinkPage::STATE_CONFIRM === $page->state ? self::guard_warning() : '', !$core->settings->passwordLoginForUnlinked(), new TuurioLinks($core->settings));
    }
    /**
     * Returns the tasks of the checklist "Protect your access", each with its state, for the list of
     * the last step of the setup (ANF-KERN-426, ANF-KERN-637 (c)).
     *
     * @return list<HardeningPoint> The tasks in their order; none before the own account is connected.
     */
    public function points(): array
    {
        return array_values($this->points);
    }
    /**
     * Returns the cookies the card's forms need.
     *
     * @return list<string> Values of `Set-Cookie`.
     */
    public function set_cookies(): array
    {
        return \TuurioId\WordPress\Admin\Html::cookies($this->page->setCookies(), null === $this->hardening ? array() : array($this->hardening->bindingCookie), null === $this->relink ? array() : array($this->relink->bindingCookie), null === $this->alone ? array() : array($this->alone->bindingCookie));
    }
    /**
     * Writes the card.
     *
     * Once the own account is linked, the card shows the checklist "Protect your access". The setup shows
     * it in two parts on two pages (ANF-KERN-637 (c)) and none of it on the step that links the account;
     * the settings show all of it.
     *
     * @param string                $service The name of the sign-in service.
     * @param array<string, string> $query   Values of the forms' address: the tab to lead back to.
     * @param UserMessage|null      $message The message of the previous form.
     * @param list<string>|null     $part    The values of the points of the checklist to show; an empty
     *                                       list for none; null for the whole checklist with its
     *                                       heading.
     */
    public function render(string $service, array $query, ?UserMessage $message, ?array $part = null): void
    {
        $page = $this->page;
        if (null !== $this->relink) {
            echo '<div class="notice notice-warning inline"><p>' . esc_html(\TuurioId\WordPress\Admin\Html::say(UserMessage::EmergencyAccessSignedIn, $service)) . '</p>';
            \TuurioId\WordPress\Admin\Html::form('emergency_relink', $this->relink, array(), $query);
            echo '<p>';
            \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\Html::say(UserMessage::EmergencyRelinkButton, $service), \true);
            echo '</p></form></div>';
        }
        if (UserMessage::OwnLinkCompleted === $message && $this->password_off) {
            \TuurioId\WordPress\Admin\Html::notice('info', \TuurioId\WordPress\Admin\SettingsTexts::password_now_off($service));
        }
        switch ($page->state) {
            case OwnAdminLinkPage::STATE_OFFER:
                echo '<p>' . esc_html(\TuurioId\WordPress\Admin\Html::say(UserMessage::OwnAccountIntro, $service)) . '</p>';
                $this->tenant($service);
                if ('' !== $this->warning) {
                    \TuurioId\WordPress\Admin\Html::notice('warning', $this->warning);
                }
                if (null !== $page->message) {
                    \TuurioId\WordPress\Admin\Html::notice('warning', \TuurioId\WordPress\Admin\Html::say($page->message, $service));
                }
                // Before the start: which account to sign in with at the sign-in service (ANF-KERN-421).
                echo '<p class="description">' . esc_html(\TuurioId\WordPress\Admin\GuidedSetupTexts::own_account_which($service)) . '</p>';
                $attempt = null !== $page->attemptStarted && null !== $page->attemptUntil;
                if ($attempt) {
                    // The attempt shows from its start, with its time and the restart (ANF-WP-115).
                    $open = time() < (int) $page->attemptUntil;
                    \TuurioId\WordPress\Admin\Html::notice($open ? 'info' : 'warning', $open ? \TuurioId\WordPress\Admin\GuidedSetupTexts::own_attempt_open($service, self::moment((int) $page->attemptStarted), self::moment((int) $page->attemptUntil)) : \TuurioId\WordPress\Admin\GuidedSetupTexts::own_attempt_expired($service, self::moment((int) $page->attemptUntil)));
                }
                \TuurioId\WordPress\Admin\Html::form('own_link_start', $page->formToken, array(), $query);
                echo '<p class="tuurio-id-actions">';
                \TuurioId\WordPress\Admin\Html::submit($attempt ? \TuurioId\WordPress\Admin\GuidedSetupTexts::own_attempt_restart() : \TuurioId\WordPress\Admin\Html::say(UserMessage::OwnLinkStartButton, $service), \true);
                echo '</p></form>';
                break;
            case OwnAdminLinkPage::STATE_CONFIRM:
                $this->confirmation($service, $query);
                break;
            case OwnAdminLinkPage::STATE_UNAVAILABLE:
                if (null !== $page->message) {
                    \TuurioId\WordPress\Admin\Html::notice('info', \TuurioId\WordPress\Admin\Html::say($page->message, $service));
                }
                $this->tenant($service);
                break;
            case OwnAdminLinkPage::STATE_LINKED:
                if (array() !== $part) {
                    $this->checklist($service, $query);
                }
                break;
            default:
                \TuurioId\WordPress\Admin\Html::notice('error', Texts::text(UserMessage::OwnLinkNotAllowed));
        }
    }
    /**
     * Returns a moment as the website shows times, with its time zone.
     *
     * @param int $moment The moment, as a Unix time.
     *
     * @return string The moment, not escaped.
     */
    private static function moment(int $moment): string
    {
        $time = get_option('time_format');
        return wp_date(is_string($time) && '' !== $time ? $time : 'H:i', $moment) . ' (' . wp_timezone_string() . ')';
    }
    /**
     * Writes the confirmation with both accounts, the warnings and the buttons (ANF-KERN-118).
     *
     * @param string                $service The name of the sign-in service.
     * @param array<string, string> $query   Values of the forms' address.
     */
    private function confirmation(string $service, array $query): void
    {
        $page = $this->page;
        $account = null === $page->account ? null : Accounts::user($page->account);
        echo '<h2>' . esc_html(\TuurioId\WordPress\Admin\Html::say(UserMessage::OwnLinkConfirmQuestion, $service)) . '</h2>';
        echo '<div class="tuurio-id-accounts"><div class="card"><h3>' . esc_html(Texts::text(UserMessage::AccountOnThisWebsite)) . '</h3><dl>';
        echo '<dt>' . esc_html(Texts::text(UserMessage::LabelName)) . '</dt><dd>' . esc_html(null === $account ? '–' : Accounts::name($account)) . '</dd>';
        echo '<dt>' . esc_html(Texts::text(UserMessage::LabelEmail)) . '</dt><dd>' . esc_html(null === $account ? '–' : $account->user_email) . '</dd></dl></div>';
        echo '<div class="card"><h3>' . esc_html(\TuurioId\WordPress\Admin\Html::say(UserMessage::AccountAtService, $service)) . '</h3><dl>';
        echo '<dt>' . esc_html(\TuurioId\WordPress\Admin\Html::say(UserMessage::LabelEmailAtService, $service)) . '</dt><dd>' . esc_html($page->tuurioEmail ?? '–') . '</dd>';
        echo '<dt>' . esc_html(Texts::text(UserMessage::LabelTenant)) . '</dt><dd>' . esc_html(null === $this->connection ? '–' : self::domain($this->connection)) . '</dd></dl></div></div>';
        \TuurioId\WordPress\Admin\Html::notice('warning', \TuurioId\WordPress\Admin\Html::say(UserMessage::OwnLinkWarning, $service));
        if ('' !== $this->warning) {
            \TuurioId\WordPress\Admin\Html::notice('warning', $this->warning);
        }
        \TuurioId\WordPress\Admin\Html::form('own_link_confirm', $page->formToken, array(), $query);
        echo '<p class="tuurio-id-actions">';
        \TuurioId\WordPress\Admin\Html::submit(Texts::text(UserMessage::OwnLinkConfirmButton), \true, OwnAdminLink::CHOICE_FIELD, OwnAdminLink::CHOICE_CONNECT);
        \TuurioId\WordPress\Admin\Html::submit(Texts::text(UserMessage::OwnLinkCancelButton), \false, OwnAdminLink::CHOICE_FIELD, OwnAdminLink::CHOICE_CANCEL);
        echo '</p></form>';
    }
    /**
     * Writes the checklist "Protect your access" (ANF-KERN-426, ANF-KERN-427).
     *
     * The heading and one sentence say what the list is for; a bar shows how far it is. The tasks stand
     * in two groups: (a) and (b) at the sign-in service, followed by the line on a second manager of the
     * tenant, which is no task of the list, then (c) and (d) on the website (criterion (13)). Each task
     * is a tile that begins with the case it protects against. The sentence on what the plugin cannot
     * check stands once, below the tiles.
     *
     * @param string                $service The name of the sign-in service.
     * @param array<string, string> $query   Values of the forms' address.
     */
    private function checklist(string $service, array $query): void
    {
        $points = array_values($this->points);
        $all = count($points);
        $confirmed = count(array_filter($points, static fn(HardeningPoint $point): bool => !$point->isOpen()));
        $progress = \TuurioId\WordPress\Admin\StartTexts::checklist_progress($confirmed, $all);
        echo '<div class="tuurio-id-protect">';
        echo '<h2>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::checklist('heading', $service)) . '</h2>';
        echo '<p class="tuurio-id-lead">' . esc_html(\TuurioId\WordPress\Admin\StartTexts::checklist('intro', $service)) . '</p>';
        echo '<p class="tuurio-id-checklist-progress"><progress max="' . esc_attr((string) max(1, $all)) . '" value="' . esc_attr((string) $confirmed) . '" aria-hidden="true"></progress> <strong>' . esc_html($progress) . '</strong></p>';
        if ($all > 0 && $confirmed === $all) {
            \TuurioId\WordPress\Admin\Html::notice('success', \TuurioId\WordPress\Admin\StartTexts::checklist('all_done', $service));
        }
        $next = \true;
        foreach (array(\true, \false) as $provider) {
            echo '<h3 class="tuurio-id-protect-group">' . esc_html(\TuurioId\WordPress\Admin\StartTexts::checklist($provider ? 'group_provider' : 'group_site', $service)) . '</h3>';
            echo '<ol class="tuurio-id-hardening">';
            foreach ($points as $point) {
                if ($point->item->atProvider() !== $provider) {
                    continue;
                }
                $this->task($point, $next && $point->isOpen(), $query, $service);
                $next = $next && !$point->isOpen();
            }
            echo '</ol>';
            if ($provider) {
                $this->tenant_manager($service);
            }
        }
        echo '<p class="description"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span> ' . esc_html(\TuurioId\WordPress\Admin\StartTexts::checklist('limit', $service)) . '</p>';
        echo '</div>';
    }
    /**
     * Writes the line on a second manager of the tenant at the sign-in service.
     *
     * It stands in the group of the points at the sign-in service, is no task of the list and counts
     * for none of (a) to (d); its link leads to the users of the tenant (ANF-KERN-426 (d), criterion
     * (10); ANF-KERN-748 (d)).
     *
     * @param string $service The name of the sign-in service (ANF-KERN-610).
     */
    private function tenant_manager(string $service): void
    {
        echo '<p class="tuurio-id-tenant-manager"><span class="dashicons dashicons-groups" aria-hidden="true"></span> ' . esc_html(\TuurioId\WordPress\Admin\Html::say(UserMessage::FurtherAdminTenant, $service)) . ' ';
        $users = $this->address(HardeningLink::Users);
        if (null !== $users) {
            self::link($users, \TuurioId\WordPress\Admin\StartTexts::further_admin('tenant_users_link', $service), '', $service);
        }
        echo '</p>';
    }
    /**
     * Writes the task "further administrator" (ANF-KERN-426 (d)).
     *
     * Nobody ticks it. The tile says the state the core read on this call in one sentence: fulfilled,
     * open, attention (a connected administrator has not signed in for long) or decided ("I administer
     * alone"). The sentence that a further administrator has full rights, also over the first, is always
     * visible. While the task is open, two ways follow: leave it as it is and confirm that, or connect a
     * further administrator in numbered steps, the step of the sign-in with the same e-mail address
     * (criterion (12)). The other statements stand in the details at the task; the page of the
     * connected accounts shows them visibly (criterion (10)).
     *
     * @param HardeningPoint             $point   The task.
     * @param FurtherAdministratorsState $state   Its state.
     * @param bool                       $primary True for the next open task.
     * @param array<string, string>      $query   Values of the forms' address.
     * @param string                     $service The name of the sign-in service (ANF-KERN-610).
     */
    private function further_task(HardeningPoint $point, FurtherAdministratorsState $state, bool $primary, array $query, string $service): void
    {
        $item = $point->item->value;
        $open = FurtherAdministratorsState::Open === $state;
        $class = match ($state) {
            FurtherAdministratorsState::Open => $primary ? 'is-open is-next' : 'is-open',
            FurtherAdministratorsState::Attention => 'is-open is-attention',
            default => 'is-done',
        };
        $word = match ($state) {
            FurtherAdministratorsState::Open => \TuurioId\WordPress\Admin\SettingsTexts::point_open(),
            FurtherAdministratorsState::Attention => \TuurioId\WordPress\Admin\StartTexts::further_admin('attention'),
            FurtherAdministratorsState::Decided => \TuurioId\WordPress\Admin\StartTexts::further_admin('decided'),
            default => \TuurioId\WordPress\Admin\SettingsTexts::point_done(),
        };
        $icon = match ($state) {
            FurtherAdministratorsState::Fulfilled => 'dashicons-yes-alt',
            FurtherAdministratorsState::Decided => 'dashicons-marker',
            default => 'dashicons-warning',
        };
        echo '<li class="' . esc_attr($class) . '" id="tuurio-id-further-administrator">';
        echo '<p class="tuurio-id-case">' . esc_html(\TuurioId\WordPress\Admin\StartTexts::checklist_task($item, 'case', $service)) . '</p>';
        echo '<h4><span class="dashicons ' . esc_attr(self::icon($item)) . '" aria-hidden="true"></span> ' . esc_html(\TuurioId\WordPress\Admin\StartTexts::checklist_task($item, 'title', $service)) . '</h4>';
        echo '<p class="tuurio-id-state"><span class="dashicons ' . esc_attr($icon) . '" aria-hidden="true"></span> <strong>' . esc_html($word) . ':</strong> ' . esc_html(\TuurioId\WordPress\Admin\Html::say($state->message(), $service)) . '</p>';
        echo '<p class="tuurio-id-full-rights"><strong>' . esc_html(Texts::text(UserMessage::FurtherAdminFullRights)) . '</strong></p>';
        if ($open) {
            echo '<div class="tuurio-id-ways">';
            if (null !== $this->alone) {
                echo '<h5>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::further_admin('way_keep')) . '</h5>';
                echo '<p>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::further_admin('alone_lead')) . '</p>';
                \TuurioId\WordPress\Admin\Html::form('administer_alone', $this->alone, array(), $query);
                echo '<p><label><input type="checkbox" name="' . esc_attr(FurtherAdministrators::ALONE_FIELD) . '" value="' . esc_attr(FurtherAdministrators::ALONE_YES) . '" required> ' . esc_html(Texts::text(UserMessage::FurtherAdminAlone)) . '</label></p><p>';
                \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\StartTexts::further_admin('alone_button'));
                echo '</p></form>';
            }
            echo '<h5>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::further_admin('way_connect')) . '</h5>';
            echo '<ol class="tuurio-id-steps">';
            echo '<li>' . esc_html(Texts::text(UserMessage::FurtherAdminStepRights)) . ' ' . esc_html(\TuurioId\WordPress\Admin\StartTexts::further_admin(is_multisite() ? 'way_network' : 'way_site')) . '</li>';
            echo '<li>' . esc_html(\TuurioId\WordPress\Admin\Html::say(UserMessage::FurtherAdminStepSignIn, $service)) . '</li>';
            echo '<li>' . esc_html(Texts::text(UserMessage::FurtherAdminStepApprove)) . '</li>';
            echo '</ol>';
            echo '<p>' . esc_html(Texts::text(UserMessage::FurtherAdminNoRights)) . '</p>';
            echo '</div>';
        }
        echo '<details class="tuurio-id-further-details"><summary>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::further_admin('details')) . '</summary>';
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::checklist_task($item, 'how', $service)) . '</p>';
        echo '<p>' . esc_html(Texts::text(UserMessage::FurtherAdminSystemMeans)) . ' ' . esc_html(\TuurioId\WordPress\Admin\StartTexts::checklist_task($item, 'tick', $service)) . '</p>';
        echo '</details><div class="tuurio-id-actions">';
        self::link($this->accounts, \TuurioId\WordPress\Admin\StartTexts::checklist_task($item, 'button', $service), $open && $primary ? 'button button-primary' : 'button', $service);
        echo '</div></li>';
    }
    /**
     * Writes one task of the checklist as a tile: the case it protects against, its title, what to do
     * or its confirmed state, the button and the links that lead to its settings, and while it is open
     * the button that confirms it (ANF-KERN-426, ANF-KERN-748).
     *
     * A confirmation is the administrator's own; the plugin does not check it (ANF-KERN-427). The line
     * above the confirming button says what the confirmation stands for. Only the next open task gets
     * the primary button, so that the page names one next step.
     *
     * @param HardeningPoint        $point   The task.
     * @param bool                  $primary True for the next open task.
     * @param array<string, string> $query   Values of the forms' address.
     * @param string                $service The name of the sign-in service (ANF-KERN-610).
     */
    private function task(HardeningPoint $point, bool $primary, array $query, string $service): void
    {
        if (null !== $point->state) {
            $this->further_task($point, $point->state, $primary, $query, $service);
            return;
        }
        $item = $point->item->value;
        $open = $point->isOpen();
        echo '<li class="' . esc_attr($open ? $primary ? 'is-open is-next' : 'is-open' : 'is-done') . '">';
        echo '<p class="tuurio-id-case">' . esc_html(\TuurioId\WordPress\Admin\StartTexts::checklist_task($item, 'case', $service)) . '</p>';
        echo '<h4><span class="dashicons ' . esc_attr(self::icon($item)) . '" aria-hidden="true"></span> ' . esc_html(\TuurioId\WordPress\Admin\StartTexts::checklist_task($item, 'title', $service)) . '</h4>';
        if ($open) {
            echo '<p><span class="screen-reader-text">' . esc_html(\TuurioId\WordPress\Admin\SettingsTexts::point_open()) . ': </span>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::checklist_task($item, 'how', $service)) . '</p>';
        } else {
            echo '<p class="tuurio-id-state"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> <span class="screen-reader-text">' . esc_html(\TuurioId\WordPress\Admin\SettingsTexts::point_done()) . ': </span>' . esc_html(\TuurioId\WordPress\Admin\StartTexts::checklist_task($item, 'confirmed', $service)) . '</p>';
        }
        // The first target is the button; every further one is a link of its own to the place at which
        // exactly its setting can be changed. A confirmed task keeps them, so that what was set up can be
        // looked at and changed again (ANF-KERN-748, ANF-KERN-426 criterion (14)).
        $links = $point->item->links();
        $main = null === ($links[0] ?? null) ? null : $this->address($links[0]);
        $more = array();
        foreach (array_slice($links, 1) as $link) {
            $address = $this->address($link);
            if (null !== $address) {
                $more[$address] = $link;
            }
        }
        if (array() !== $more) {
            echo '<ul class="tuurio-id-hardening-links">';
            foreach ($more as $address => $link) {
                echo '<li>';
                self::link($address, \TuurioId\WordPress\Admin\StartTexts::checklist('link_' . $link->value, $service), '', $service, HardeningLink::Handbook === $link);
                echo '</li>';
            }
            echo '</ul>';
        }
        $token = $open ? $this->hardening : null;
        if (null !== $token) {
            echo '<p class="description">' . esc_html(\TuurioId\WordPress\Admin\StartTexts::checklist_task($item, 'tick', $service)) . '</p>';
        }
        echo '<div class="tuurio-id-actions">';
        if (null !== $main) {
            self::link($main, \TuurioId\WordPress\Admin\StartTexts::checklist_task($item, 'button', $service), $open && $primary ? 'button button-primary' : 'button', $service, HardeningLink::Handbook === $links[0]);
        }
        if (null !== $token) {
            \TuurioId\WordPress\Admin\Html::form('hardening_tick', $token, array(HardeningChecklist::ITEM_FIELD => $item), $query);
            \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\StartTexts::checklist('save', $service));
            echo '</form>';
        }
        echo '</div></li>';
    }
    /**
     * Writes a link of the checklist; one that leads to Tuurio or to a help page opens in a new tab and
     * says so, one that continues the task on another page of the plugin stays in the tab
     * (ANF-KERN-612, links into a new tab).
     *
     * @param string $address The address.
     * @param string $label   The label.
     * @param string $classes The classes of the link, or an empty string.
     * @param string $service The name of the sign-in service.
     * @param bool   $help    True for a help page, also one on the website.
     */
    private static function link(string $address, string $label, string $classes, string $service, bool $help = \false): void
    {
        unset($service);
        if ($help || self::leaves_site($address)) {
            \TuurioId\WordPress\Admin\ExternalLink::write($address, $label, $classes);
            echo ' ';
            return;
        }
        echo '<a' . ('' === $classes ? '' : ' class="' . esc_attr($classes) . '"') . ' href="' . esc_url($address) . '">' . esc_html($label) . '</a> ';
    }
    /**
     * Returns the icon of a task of the checklist.
     *
     * @param string $item The value of the task's point.
     *
     * @return string The class of the icon.
     */
    private static function icon(string $item): string
    {
        return match ($item) {
            'sign_in' => 'dashicons-admin-network',
            'recovery' => 'dashicons-backup',
            'emergency_access' => 'dashicons-sos',
            'further_admin' => 'dashicons-groups',
            default => 'dashicons-shield',
        };
    }
    /**
     * Tells whether an address of the checklist leads away from this website, to Tuurio.
     *
     * @param string $address The address.
     *
     * @return bool True for an `https://` address outside the website.
     */
    private static function leaves_site(string $address): bool
    {
        return str_starts_with($address, 'https://') && !str_starts_with($address, home_url());
    }
    /**
     * Writes the configured tenant domain, so that a person signed in at another tenant sees which one
     * is set up (UC-08 F2).
     *
     * @param string $service The name of the sign-in service.
     */
    private function tenant(string $service): void
    {
        unset($service);
        $domain = $this->page->tenantDomain ?? (null === $this->connection ? null : self::domain($this->connection));
        if (null !== $domain) {
            echo '<p>' . esc_html(Texts::text(UserMessage::LabelTenant)) . ': <code>' . esc_html((string) preg_replace('#^https://#', '', $domain)) . '</code></p>';
        }
    }
    /**
     * Returns where a link of the checklist leads.
     *
     * A target at Tuurio gets its address from the one place that forms them (ANF-KERN-748): none
     * while the website is not connected, and none if the settings cannot be read.
     *
     * @param HardeningLink $link The link.
     *
     * @return string|null The address, or null if none is known.
     */
    private function address(HardeningLink $link): ?string
    {
        $target = $link->target();
        if (null !== $target) {
            try {
                return $this->links->url($target);
            } catch (\RuntimeException) {
                return null;
            }
        }
        return match ($link) {
            HardeningLink::Handbook => $this->handbook,
            HardeningLink::LinkedAccounts => $this->accounts,
            default => null,
        };
    }
    /**
     * Returns the tenant domain of a connection without its scheme.
     *
     * @param Connection $connection The connection.
     *
     * @return string The domain.
     */
    private static function domain(Connection $connection): string
    {
        return (string) preg_replace('#^https://#', '', $connection->issuer->value);
    }
    /**
     * Returns the warning of ANF-WP-505 (3), (4) for the acting account, where the guard names one.
     *
     * @return string The warning, or an empty string.
     */
    private static function guard_warning(): string
    {
        if (!class_exists(PasswordGuard::class)) {
            return '';
        }
        return PasswordGuard::linking_warning(wp_get_current_user()) ?? '';
    }
    // phpcs:enable
}
