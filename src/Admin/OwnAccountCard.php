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
     */
    private function __construct(public readonly OwnAdminLinkPage $page, private readonly array $points, private readonly ?FormToken $hardening, private readonly ?FormToken $relink, private readonly ?Connection $connection, private readonly string $handbook, private readonly ?FormToken $alone, private readonly string $accounts, private readonly string $warning, private readonly bool $password_off)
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
        return new self($page, $linked ? $core->hardening->points() : array(), $tick, $relink, $core->settings->connection(), $core->parts->system->handbookPage(), $alone, $core->parts->system->linkedAccountsPage(), OwnAdminLinkPage::STATE_OFFER === $page->state || OwnAdminLinkPage::STATE_CONFIRM === $page->state ? self::guard_warning() : '', !$core->settings->passwordLoginForUnlinked());
    }
    /**
     * Returns how many tasks of the checklist "Protect your access" are still open, for the end of
     * the setup (ANF-KERN-426).
     *
     * @return int The open tasks; 0 before the own account is connected.
     */
    public function open_tasks(): int
    {
        return count(array_filter($this->points, static fn(HardeningPoint $point): bool => $point->isOpen()));
    }
    /**
     * Returns how many tasks of a part of the checklist "Protect your access" are still open, so that
     * the end of the setup leads to the page that still has one (ANF-KERN-637 (c)).
     *
     * @param string[] $part The values of the points of the part.
     *
     * @return int The open tasks of the part; 0 before the own account is connected.
     *
     * @phpstan-param list<string> $part
     */
    public function open_tasks_in(array $part): int
    {
        return count(array_filter($this->points, static fn(HardeningPoint $point): bool => $point->isOpen() && in_array($point->item->value, $part, \true)));
    }
    /**
     * Returns how many tasks the checklist "Protect your access" has, for the progress at the end of
     * the setup (ANF-KERN-426).
     *
     * @return int The tasks; 0 before the own account is connected.
     */
    public function tasks(): int
    {
        return count($this->points);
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
            \TuurioId\WordPress\Admin\Html::notice('info', \TuurioId\WordPress\Admin\AdminTexts::password_now_off($service));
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
                echo '<p class="description">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::own_account_which($service)) . '</p>';
                $attempt = null !== $page->attemptStarted && null !== $page->attemptUntil;
                if ($attempt) {
                    // The attempt shows from its start, with its time and the restart (ANF-WP-115).
                    $open = time() < (int) $page->attemptUntil;
                    \TuurioId\WordPress\Admin\Html::notice($open ? 'info' : 'warning', $open ? \TuurioId\WordPress\Admin\AdminTexts::own_attempt_open($service, self::moment((int) $page->attemptStarted), self::moment((int) $page->attemptUntil)) : \TuurioId\WordPress\Admin\AdminTexts::own_attempt_expired($service, self::moment((int) $page->attemptUntil)));
                }
                \TuurioId\WordPress\Admin\Html::form('own_link_start', $page->formToken, array(), $query);
                echo '<p class="tuurio-id-actions">';
                \TuurioId\WordPress\Admin\Html::submit($attempt ? \TuurioId\WordPress\Admin\AdminTexts::own_attempt_restart() : \TuurioId\WordPress\Admin\Html::say(UserMessage::OwnLinkStartButton, $service), \true);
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
                    $this->checklist($service, $query, $part);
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
     * The heading and one sentence say what the list is for; a bar shows how far it is. Each task is a
     * tile that begins with the case it protects against. The sentence on what the plugin cannot
     * check stands once, below the tiles.
     *
     * On a part of the setup the page writes its own heading, and the bar counts the tasks of the part.
     *
     * @param string                $service The name of the sign-in service.
     * @param array<string, string> $query   Values of the forms' address.
     * @param list<string>|null     $part    The values of the points to show, or null for all.
     */
    private function checklist(string $service, array $query, ?array $part): void
    {
        $points = null === $part ? array_values($this->points) : array_values(array_filter($this->points, static fn(HardeningPoint $point): bool => in_array($point->item->value, $part, \true)));
        $all = count($points);
        $confirmed = count(array_filter($points, static fn(HardeningPoint $point): bool => !$point->isOpen()));
        $progress = \TuurioId\WordPress\Admin\AdminTexts::checklist_progress($confirmed, $all);
        echo '<div class="tuurio-id-protect">';
        if (null === $part) {
            echo '<h2>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::checklist('heading', $service)) . '</h2>';
            echo '<p class="tuurio-id-lead">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::checklist('intro', $service)) . '</p>';
        }
        echo '<p class="tuurio-id-checklist-progress"><progress max="' . esc_attr((string) max(1, $all)) . '" value="' . esc_attr((string) $confirmed) . '" aria-hidden="true"></progress> <strong>' . esc_html($progress) . '</strong></p>';
        if (null === $part && $all > 0 && $confirmed === $all) {
            \TuurioId\WordPress\Admin\Html::notice('success', \TuurioId\WordPress\Admin\AdminTexts::checklist('all_done', $service));
        }
        echo '<ol class="tuurio-id-hardening">';
        $next = \true;
        foreach ($points as $point) {
            $this->task($point, $next && $point->isOpen(), $query, $service, null === $part);
            $next = $next && !$point->isOpen();
        }
        echo '</ol>';
        echo '<p class="description"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span> ' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::checklist('limit', $service)) . '</p>';
        echo '</div>';
    }
    /**
     * Writes the task "further administrator" (ANF-KERN-426 (d)).
     *
     * Nobody ticks it. The tile says the state the core read on this call: fulfilled, open, attention
     * (a connected administrator has not signed in for long) or decided ("I administer alone"). While it
     * is open, it says in plain words that a second person has to be connected in WordPress, names the
     * way in three steps, and offers the confirmation for a website one person administers alone. It
     * always says that administrators can take each other's rights, that the plugin counts accounts,
     * not people, and that the tenant should have a second manager as well.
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
            FurtherAdministratorsState::Open => \TuurioId\WordPress\Admin\AdminTexts::point_open(),
            FurtherAdministratorsState::Attention => \TuurioId\WordPress\Admin\AdminTexts::further_admin('attention'),
            FurtherAdministratorsState::Decided => \TuurioId\WordPress\Admin\AdminTexts::further_admin('decided'),
            default => \TuurioId\WordPress\Admin\AdminTexts::point_done(),
        };
        $icon = match ($state) {
            FurtherAdministratorsState::Fulfilled => 'dashicons-yes-alt',
            FurtherAdministratorsState::Decided => 'dashicons-marker',
            default => 'dashicons-warning',
        };
        echo '<li class="' . esc_attr($class) . '" id="tuurio-id-further-administrator">';
        echo '<p class="tuurio-id-case">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::checklist_task($item, 'case', $service)) . '</p>';
        echo '<h3><span class="dashicons ' . esc_attr(self::icon($item)) . '" aria-hidden="true"></span> ' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::checklist_task($item, 'title', $service)) . '</h3>';
        echo '<p class="tuurio-id-state"><span class="dashicons ' . esc_attr($icon) . '" aria-hidden="true"></span> <strong>' . esc_html($word) . ':</strong> ' . esc_html(\TuurioId\WordPress\Admin\Html::say($state->message(), $service)) . '</p>';
        if ($open) {
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::checklist_task($item, 'how', $service)) . '</p>';
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\Html::say(UserMessage::FurtherAdminWay, $service)) . ' ' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::further_admin(is_multisite() ? 'way_network' : 'way_site')) . '</p>';
        }
        echo '<p class="description">' . esc_html(Texts::text(UserMessage::FurtherAdminSystemMeans)) . ' ' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::checklist_task($item, 'tick', $service)) . '</p>';
        $tenant = $this->address(HardeningLink::TuurioAdministration);
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\Html::say(UserMessage::FurtherAdminTenant, $service)) . ' ';
        if (null !== $tenant) {
            self::link($tenant, \TuurioId\WordPress\Admin\AdminTexts::further_admin('tenant_link', $service), '', $service);
        }
        echo '</p><div class="tuurio-id-actions">';
        self::link($this->accounts, \TuurioId\WordPress\Admin\AdminTexts::checklist_task($item, 'button', $service), $open && $primary ? 'button button-primary' : 'button', $service);
        echo '</div>';
        if ($open && null !== $this->alone) {
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::further_admin('alone_lead')) . '</p>';
            \TuurioId\WordPress\Admin\Html::form('administer_alone', $this->alone, array(), $query);
            echo '<p><label><input type="checkbox" name="' . esc_attr(FurtherAdministrators::ALONE_FIELD) . '" value="' . esc_attr(FurtherAdministrators::ALONE_YES) . '" required> ' . esc_html(Texts::text(UserMessage::FurtherAdminAlone)) . '</label></p><p>';
            \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\AdminTexts::further_admin('alone_button'));
            echo '</p></form>';
        }
        echo '</li>';
    }
    /**
     * Writes one task of the checklist as a tile: the case it protects against, its title, what to do,
     * the button that leads there and the button that confirms it, or its confirmed state
     * (ANF-KERN-426).
     *
     * A confirmation is the administrator's own; the plugin does not check it (ANF-KERN-427). The line
     * above the confirming button says what the confirmation stands for. Only the next open task gets
     * the primary button, so that the page names one next step.
     *
     * @param HardeningPoint        $point   The task.
     * @param bool                  $primary True for the next open task.
     * @param array<string, string> $query   Values of the forms' address.
     * @param string                $service The name of the sign-in service (ANF-KERN-610).
     * @param bool                  $own     True on the page of the own account, false in a step of the setup.
     */
    private function task(HardeningPoint $point, bool $primary, array $query, string $service, bool $own): void
    {
        unset($own);
        if (null !== $point->state) {
            $this->further_task($point, $point->state, $primary, $query, $service);
            return;
        }
        $item = $point->item->value;
        $open = $point->isOpen();
        echo '<li class="' . esc_attr($open ? $primary ? 'is-open is-next' : 'is-open' : 'is-done') . '">';
        echo '<p class="tuurio-id-case">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::checklist_task($item, 'case', $service)) . '</p>';
        echo '<h3><span class="dashicons ' . esc_attr(self::icon($item)) . '" aria-hidden="true"></span> ' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::checklist_task($item, 'title', $service)) . '</h3>';
        if (!$open) {
            echo '<p class="tuurio-id-state"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> <span class="screen-reader-text">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::point_done()) . ': </span>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::checklist_task($item, 'confirmed', $service)) . '</p></li>';
            return;
        }
        echo '<p><span class="screen-reader-text">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::point_open()) . ': </span>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::checklist_task($item, 'how', $service)) . '</p>';
        $links = $point->item->links();
        $main = null === ($links[0] ?? null) ? null : $this->address($links[0]);
        $extra = null === ($links[1] ?? null) ? null : $this->address($links[1]);
        if (null !== $extra) {
            echo '<p>';
            self::link($extra, \TuurioId\WordPress\Admin\AdminTexts::checklist('admin_link', $service), '', $service);
            echo '</p>';
        }
        $token = $this->hardening;
        if (null !== $token) {
            echo '<p class="description">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::checklist_task($item, 'tick', $service)) . '</p>';
        }
        echo '<div class="tuurio-id-actions">';
        if (null !== $main) {
            self::link($main, \TuurioId\WordPress\Admin\AdminTexts::checklist_task($item, 'button', $service), $primary ? 'button button-primary' : 'button', $service);
        }
        if (null !== $token) {
            \TuurioId\WordPress\Admin\Html::form('hardening_tick', $token, array(HardeningChecklist::ITEM_FIELD => $item), $query);
            \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\AdminTexts::checklist('save', $service));
            echo '</form>';
        }
        echo '</div></li>';
    }
    /**
     * Writes a link of the checklist; one that leads to Tuurio opens in a new tab and says so.
     *
     * @param string $address The address.
     * @param string $label   The label.
     * @param string $classes The classes of the link, or an empty string.
     * @param string $service The name of the sign-in service.
     */
    private static function link(string $address, string $label, string $classes, string $service): void
    {
        $away = self::leaves_site($address);
        echo '<a' . ('' === $classes ? '' : ' class="' . esc_attr($classes) . '"') . ' href="' . esc_url($address) . '"' . ($away ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . esc_html($label);
        if ($away) {
            echo ' <span class="screen-reader-text">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::checklist('new_tab', $service)) . '</span><span class="dashicons dashicons-external" aria-hidden="true"></span>';
        }
        echo '</a> ';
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
     * @param HardeningLink $link The link.
     *
     * @return string|null The address, or null if none is known.
     */
    private function address(HardeningLink $link): ?string
    {
        return match ($link) {
            HardeningLink::Handbook => $this->handbook,
            HardeningLink::LinkedAccounts => $this->accounts,
            default => null === $this->connection ? null : $link->tuurioUrl($this->connection->issuer),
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
