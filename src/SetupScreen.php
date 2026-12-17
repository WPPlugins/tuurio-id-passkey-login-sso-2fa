<?php

/**
 * The setup page: the assistant's five stages, on the guided way or the way by hand, and the last step.
 *
 * Use case UC-01, steps 1 to 9 with step 8a, errors F1 to F8. Requirements:
 *
 * - ANF-KERN-601 (before the consent nothing leaves the website; the page says what the connection means)
 * - ANF-KERN-602 (only administrators; the guided way (1) beside the way by hand (2))
 * - ANF-KERN-603 (the three lines of the check; the own account only once connected)
 * - ANF-KERN-604 (the addresses with the hint)
 * - ANF-KERN-605 (the hints on Tuurio)
 * - ANF-KERN-135 (1) (the warning about passkeys before the field of the tenant domain)
 * - ANF-KERN-429, ANF-KERN-431, ANF-KERN-612, ANF-KERN-634 (1) (the last step names the limits that
 *   apply, with the way to their page; no confirmation holds the setup back)
 * - ANF-KERN-637 (the last step: short check, list, "Complete setup", what is set up afterwards)
 * - ANF-WP-106, ANF-WP-404, ANF-WP-405 (3) (the recommendation of a scheduled task of the server)
 * - ANF-WP-408 and ANF-WP-413
 * - ANF-KERN-742 and ANF-WP-422 (1) (the step on the sender details of the e-mails after the own account,
 *   as a stage of its own)
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Diagnostics\Api\DiagnosisStatus;
use TuurioId\Core\Settings\Api\GuidedSetup;
use TuurioId\Core\Settings\Api\GuidedSetupPage;
use TuurioId\Core\Settings\Api\GuidedStep;
use TuurioId\Core\Settings\Api\SenderStep;
use TuurioId\Core\Settings\Api\SenderStepPage;
use TuurioId\Core\Settings\Api\Setup;
use TuurioId\Core\Settings\Api\SetupPage;
use TuurioId\Core\Settings\Api\SetupPrerequisite;
use TuurioId\Core\Settings\Api\SetupState;
use TuurioId\Core\Settings\Api\SetupStep;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\MessageValues;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Admin\GuidedSetupTexts;
use TuurioId\WordPress\Admin\SettingsTexts;
use TuurioId\WordPress\Admin\SetupFlowTexts;
use TuurioId\WordPress\Admin\StartTexts;
use TuurioId\WordPress\Admin\GuidedSign;
use TuurioId\WordPress\Admin\Html;
use TuurioId\WordPress\Admin\LimitsScreen;
use TuurioId\WordPress\Admin\OtherPluginsScreen;
use TuurioId\WordPress\Admin\OwnAccountCard;
use TuurioId\WordPress\Admin\SetupReviewCard;
use TuurioId\WordPress\Admin\Screen;
use TuurioId\WordPress\Admin\SenderPreview;
use TuurioId\WordPress\Admin\StartScreen;
use TuurioId\WordPress\OtherPlugins\Decisions;
/**
 * Shows the step the core names, in the components of the administration.
 *
 * The page asks the core for the step of its address ({@see AdminPages::STEP_PARAMETER}) and shows
 * what the core answers; the core decides whether a step is allowed yet, and leads a refused form
 * back to its step. Steps without a form of the core are the binding's: the choice of the way, the
 * consent once given, and the end. The guided way shows `GuidedSetup::page()`, the way by hand
 * {@see ConnectionSteps}. Once the website is connected, the own account is linked
 * ({@see OwnAccountCard}), the sender details follow, and the last step checks, lists what is left and
 * completes the setup; after that the page shows what is set up. Every value the page writes comes from the core or from the
 * settings of WordPress; it never shows the client secret. Nothing leaves the website before the
 * consent.
 */
final class SetupScreen implements Screen
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    /**
     * Stage 1: the check of the other plugins, before the consent (ANF-KERN-636); shown in the place of
     * any step while it is due.
     */
    public const STEP_PLUGINS = 'plugins';
    /**
     * Step 1: the consent.
     */
    public const STEP_CONSENT = 'consent';
    /**
     * Step 2: the choice of the way.
     */
    public const STEP_WAY = 'way';
    /**
     * Step 3A: the guided way through Tuurio.
     */
    public const STEP_GUIDED = 'guided';
    /**
     * Step 3B: the access data entered by hand.
     */
    public const STEP_MANUAL = 'manual';
    /**
     * Step 4: the check of the connection.
     */
    public const STEP_CHECK = 'check';
    /**
     * Step 5: the own account, only its link (UC-08 steps 1 to 5).
     */
    public const STEP_OWN_ACCOUNT = 'own-account';
    /**
     * Step 5a: the sender details of the e-mails (UC-01 step 8a, ANF-KERN-742 (a), ANF-WP-422 (1)).
     */
    public const STEP_SENDER = 'sender';
    /**
     * The last step of the setup, and after the completion what is set up (ANF-KERN-637).
     */
    public const STEP_DONE = 'done';
    /**
     * The steps this page shows, in their order.
     */
    public const STEPS = array(self::STEP_PLUGINS, self::STEP_CONSENT, self::STEP_WAY, self::STEP_GUIDED, self::STEP_MANUAL, self::STEP_CHECK, self::STEP_OWN_ACCOUNT, self::STEP_SENDER, self::STEP_DONE);
    /**
     * Earlier names of steps, each to the step that took its place, so that an address kept from
     * before still leads to its page. The two pages that secured the access and the page of the limits
     * made way for the last step.
     */
    public const OLD_STEPS = array('access-data' => self::STEP_MANUAL, 'limits' => self::STEP_DONE, 'secure-tuurio' => self::STEP_DONE, 'secure-here' => self::STEP_DONE);
    /**
     * The steps that need a connected website.
     */
    private const AFTER_CONNECTION = array(self::STEP_OWN_ACCOUNT, self::STEP_SENDER, self::STEP_DONE);
    /**
     * The stage of each step in the bar of five (ANF-KERN-637 (c)).
     */
    private const NUMBERS = array(self::STEP_PLUGINS => 1, self::STEP_CONSENT => 2, self::STEP_WAY => 2, self::STEP_GUIDED => 2, self::STEP_MANUAL => 2, self::STEP_CHECK => 2, self::STEP_OWN_ACCOUNT => 3, self::STEP_SENDER => 4, self::STEP_DONE => 5);
    /**
     * The keys of the five stages of the setup, for the bar on top ({@see SetupFlowTexts::setup_flow()}):
     * other plugins, connect, the own account, the sender of the e-mails, done.
     */
    private const BAR = array('bar_plugins', 'bar_connect', 'bar_account', 'bar_sender', 'bar_done');
    /**
     * The messages the core's forms of the setup send back; every other key in an address is ignored.
     */
    private const MESSAGES = array(UserMessage::SetupExpired, UserMessage::SetupSaveFailed, UserMessage::SetupPrerequisitesMissing, UserMessage::SetupTenantFixed, UserMessage::GuidedStillWaiting, UserMessage::GuidedTryAgain, UserMessage::GuidedWait, UserMessage::GuidedCancelled, UserMessage::GuidedExpired, UserMessage::GuidedFailed, UserMessage::GuidedNoContract, UserMessage::GuidedNoPermission, UserMessage::GuidedConnected, UserMessage::GuidedConnectedReplaced, UserMessage::GuidedUnsupported, UserMessage::GuidedTooManyAddresses, UserMessage::GuidedSharedHost, UserMessage::GuidedAddressesChanged, UserMessage::GuidedRunOpen);
    /**
     * The page prepared by the load hook of this request.
     *
     * @var self|null
     */
    private static ?self $current = null;
    /**
     * Creates the page.
     *
     * @param string                                                                                                                                                                                                                                                                                                 $view              One of {@see self::STEPS}, or an empty string for
     *                                                                                                                                                                                                                                                                                                                                  nothing.
     * @param SetupPage|null                                                                                                                                                                                                                                                                                         $page              What the core says the page shows.
     * @param UserMessage|null                                                                                                                                                                                                                                                                                       $message           The message of the previous form, if any.
     * @param bool                                                                                                                                                                                                                                                                                                   $address_not_https True if the website's address is no `https`
     *                                                                                                                                                                                                                                                                                                                                  address, so that nothing can be set up.
     * @param GuidedSetupPage|null                                                                                                                                                                                                                                                                                   $guided            The guided way, on its step and on the choice of the
     *                                                                                                                                                                                                                                                                                                                                  way.
     * @param OwnAccountCard|null                                                                                                                                                                                                                                                                                    $own               The own account, on its step and on the last step.
     * @param string                                                                                                                                                                                                                                                                                                 $service           The name of the sign-in service.
     * @param array<string, mixed>                                                                                                                                                                                                                                                                                   $stored            The stored settings, for what is set up.
     * @param array{time: string, code: string}|null                                                                                                                                                                                                                                                                 $sign              The sign of the open run of the guided way
     *                                                                                                                                                                                                                                                                                                                                  ({@see GuidedSign}), on its step.
     * @param SetupReviewCard|null                                                                                                                                                                                                                                                                                   $review            The check step with the other plugins, while the setup has to show it.
     * @param array{plugins?: list<array{name: string, state: string, link: string, open: bool}>, accounts?: int}                                                                                                                                                                                                    $end               What the last step shows of the
     *                                                                                                                                                                                                                                                                                                                             other plugins and the accounts ({@see self::end()}).
     * @param SenderStepPage|null                                                                                                                                                                                                                                                                                    $sender            The step on the sender details, on its step.
     * @param bool                                                                                                                                                                                                                                                                                                   $sender_due        True on the own account while the step on the sender
     *                                                                                                                                                                                                                                                                                                                                  details is due, so that the way on leads there.
     * @param array{completed: bool, connection: DiagnosisStatus, linked: bool, prevented: bool, urgent: list<array{key: string, title: string, lines: list<string>, count: int|null, address: string, label: string}>, missing: list<SetupPrerequisite>, form: FormToken|null, limits: int, limits_open: bool}|null $last The last step
     *                                                                                                                          ({@see self::last()}).
     * @param bool                                                                                                                                                                                                                                                                                                   $from_settings True once the setup is complete: the access data are changed from the
     *                                                                                                                                                                                                                                                                                                                              settings, so the way back and on leads to the tab of the configuration.
     */
    private function __construct(private readonly string $view, private readonly ?SetupPage $page, private readonly ?UserMessage $message, private readonly bool $address_not_https, private readonly ?GuidedSetupPage $guided = null, private readonly ?OwnAccountCard $own = null, private readonly string $service = '', private readonly array $stored = array(), private readonly ?array $sign = null, private readonly ?SetupReviewCard $review = null, private readonly array $end = array(), private readonly ?SenderStepPage $sender = null, private readonly bool $sender_due = \false, private readonly ?array $last = null, private readonly bool $from_settings = \false)
    {
    }
    /**
     * Prepares the page and sends its headers; hooked last into the page's load hook
     * ({@see AdminPages::LOAD_PRIORITY}).
     */
    public static function load(): void
    {
        self::$current = self::prepare(\TuurioId\WordPress\CoreServices::instance(), \TuurioId\WordPress\Request::from_globals(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP)), self::requested_step(), self::requested_message());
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
     * Asks the core what the page shows.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request of the page.
     * @param string                 $step    The step the address names, or an empty string.
     * @param UserMessage|null       $message The message the address carries, if it is one of the
     *                                        setup's.
     *
     * @return self The page.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    public static function prepare(\TuurioId\WordPress\CoreServices $core, ServerRequestInterface $request, string $step, ?UserMessage $message): self
    {
        try {
            (new \TuurioId\WordPress\Site())->currentSite();
        } catch (InvalidInput) {
            return new self('', null, null, \true);
        }
        // The guided way ended with a connection: go on with the steps after it, as without a step.
        if (self::STEP_GUIDED === $step && in_array($message, array(UserMessage::GuidedConnected, UserMessage::GuidedConnectedReplaced), \true) && SetupState::Connected === $core->setup->state()) {
            return self::after_connection($core, $request, '', $message);
        }
        // A run of the guided way is open: show it, not the choice of the way or the later steps.
        if (in_array($step, array('', self::STEP_WAY), \true) && SetupState::ConsentMissing !== $core->setup->state() && $core->guided_setup->hasOpenRun()) {
            $step = self::STEP_GUIDED;
        }
        $after = in_array($step, self::AFTER_CONNECTION, \true) || '' === $step && SetupState::Connected === $core->setup->state();
        if ($after && SetupState::Connected === $core->setup->state()) {
            return self::after_connection($core, $request, $step, $message);
        }
        $requested = match ($step) {
            self::STEP_CONSENT => SetupStep::Consent,
            self::STEP_WAY, self::STEP_MANUAL, self::STEP_GUIDED => SetupStep::AccessData,
            self::STEP_CHECK => SetupStep::Check,
            default => null,
        };
        $page = $core->setup->page($request, $requested);
        $view = self::view(in_array($step, self::AFTER_CONNECTION, \true) ? '' : $step, $page);
        // The guided way is read only after the consent, as the core's page says (ANF-KERN-601).
        $guided = in_array($view, array(self::STEP_WAY, self::STEP_GUIDED), \true) && SetupState::ConsentMissing !== $page->state ? $core->guided_setup->page(Html::same_browser($request, $page->setCookies())) : null;
        // The sign of the open run, kept while it is open and forgotten after (ANF-KERN-602 (d)).
        $sign = GuidedSign::follow(SetupState::ConsentMissing !== $page->state && $core->guided_setup->hasOpenRun());
        $review = SetupReviewCard::prepare($core, Html::same_browser($request, $page->setCookies()), $page->state);
        return new self(null === $review || '' === $view ? $view : self::STEP_PLUGINS, $page, null === $page->state ? null : $message, \false, $guided, null, Html::service(), sign: $sign, review: $review, from_settings: $core->setup_completion->completed());
    }
    /**
     * Prepares the steps after the connection: the own account, the sender details and the last step.
     *
     * Without a step in the address the page goes on where the setup stands: the own account while it
     * is not linked, then the sender details while they are missing and nobody chose "Do this later"
     * (ANF-KERN-742 (a)), then the last step. No confirmation of the limits holds the setup back
     * (ANF-KERN-634 (1), ANF-KERN-637 (c)).
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request of the page.
     * @param string                 $step    The step the address names, or an empty string.
     * @param UserMessage|null       $message The message the address carries.
     *
     * @return self The page.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    private static function after_connection(\TuurioId\WordPress\CoreServices $core, ServerRequestInterface $request, string $step, ?UserMessage $message): self
    {
        $page = $core->setup->page($request, SetupStep::Check);
        $service = Html::service();
        if (null === $page->state) {
            return new self('', $page, null, \false);
        }
        // Connected: no run of the guided way is open any more, so its sign is forgotten.
        GuidedSign::follow(\false);
        $request = Html::same_browser($request, $page->setCookies());
        $own = OwnAccountCard::prepare($core, $request);
        if ('' === $step) {
            $step = 'linked' !== $own->page->state ? self::STEP_OWN_ACCOUNT : ($core->sender_step->due() ? self::STEP_SENDER : self::STEP_DONE);
        }
        if (self::STEP_SENDER === $step) {
            $sender = $core->sender_step->page($request);
            if (null !== $sender) {
                return new self($step, $page, $message, \false, null, $own, $service, sender: $sender);
            }
        }
        $expected = self::STEP_DONE === $step ? array(UserMessage::SetupExpired, UserMessage::SetupSaveFailed, UserMessage::SetupPrerequisitesMissing) : array_merge(OwnAccountCard::MESSAGES, Html::OPERATION_MESSAGES, array(UserMessage::SetupExpired));
        $message = null === $message ? Html::requested_message($expected) : $message;
        if (self::STEP_OWN_ACCOUNT === $step) {
            return new self($step, $page, $message, \false, null, $own, $service, sender_due: $core->sender_step->due());
        }
        return new self(self::STEP_DONE, $page, $message, \false, null, $own, $service, $core->settings->snapshot(), end: self::end($core), last: self::last($core, Html::same_browser($request, $own->set_cookies()), $own));
    }
    /**
     * Asks what the last step shows: after the completion only that it is complete; before it the
     * short check, the urgent points, what is still missing for the completion, its form and the
     * limits (ANF-KERN-637 (c), (d), ANF-KERN-634 (1)).
     *
     * The short check reads the same overview as the start page, so both name the same urgent points;
     * while D12 never checked the access data, it asks Tuurio once (B-1). A connection whose checks
     * could not run is "not checked", never in order.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request, with the cookies of the page's other forms.
     * @param OwnAccountCard         $own     The own account.
     *
     * @return array{completed: bool, connection: DiagnosisStatus, linked: bool, prevented: bool, urgent: list<array{key: string, title: string, lines: list<string>, count: int|null, address: string, label: string}>, missing: list<SetupPrerequisite>, form: FormToken|null, limits: int, limits_open: bool} What the step shows.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    private static function last(\TuurioId\WordPress\CoreServices $core, ServerRequestInterface $request, OwnAccountCard $own): array
    {
        $completion = $core->setup_completion;
        $linked = 'linked' === $own->page->state;
        if ($completion->completed()) {
            return array('completed' => \true, 'connection' => DiagnosisStatus::NotChecked, 'linked' => $linked, 'prevented' => \false, 'urgent' => array(), 'missing' => array(), 'form' => null, 'limits' => 0, 'limits_open' => \false);
        }
        $completion->checkCredentialsOnce();
        $overview = $core->start_page->overview(count(Decisions::open()), StartScreen::STOPPING);
        return array('completed' => \false, 'connection' => null === $overview ? DiagnosisStatus::NotChecked : $overview->figures->connection, 'linked' => $linked, 'prevented' => $core->setup_review->prevented(), 'urgent' => null === $overview ? array() : StartScreen::urgent_lines($overview, Html::service()), 'missing' => $completion->missing(), 'form' => $completion->form($request), 'limits' => LimitsScreen::applicable(LimitsScreen::site($core)), 'limits_open' => array() !== $core->residual_risks->pending());
    }
    /**
     * Returns what the last step shows of the other plugins and the accounts (ANF-KERN-637 (a), (b)).
     *
     * @param CoreServices $core The core's services.
     *
     * @return array{plugins: list<array{name: string, state: string, link: string, open: bool}>, accounts: int}
     *         Every other plugin the setup checked, first those that wait for a decision, each with its
     *         name, its state in words, the address of its decision and whether it waits; and the
     *         number of accounts besides the acting one.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    private static function end(\TuurioId\WordPress\CoreServices $core): array
    {
        $plugins = array();
        $open = Decisions::open();
        foreach ($open as $id => $plugin) {
            $plugins[] = array('name' => $plugin['name'], 'state' => SetupFlowTexts::setup_review('state_needs-decision'), 'link' => OtherPluginsScreen::address((string) $id), 'open' => \true);
        }
        foreach ($core->setup_review->extensions() as $extension) {
            if (isset($open[$extension->id])) {
                continue;
            }
            $plugins[] = array('name' => $extension->name, 'state' => SetupFlowTexts::setup_review('state_' . $extension->state->value), 'link' => OtherPluginsScreen::address($extension->id), 'open' => \false);
        }
        $users = is_multisite() ? (int) get_user_count() : (int) count_users()['total_users'];
        return array('plugins' => $plugins, 'accounts' => max(0, $users - 1));
    }
    /**
     * {@inheritDoc}
     *
     * Returns the cookies the page sends.
     *
     * @return list<string> Values of `Set-Cookie`: the cookies that bind the protection values of the
     *                      page's forms to the browser.
     */
    public function set_cookies(): array
    {
        return Html::cookies(null === $this->page ? array() : $this->page->setCookies(), null === $this->guided ? array() : $this->guided->setCookies(), null === $this->review ? array() : $this->review->set_cookies(), null === $this->own ? array() : $this->own->set_cookies(), null === $this->last || null === $this->last['form'] ? array() : array($this->last['form']->bindingCookie), null === $this->sender ? array() : array($this->sender->formToken->bindingCookie));
    }
    /**
     * Returns the step the page shows.
     *
     * @return string One of {@see self::STEPS}, or an empty string.
     */
    public function step(): string
    {
        return $this->view;
    }
    /**
     * Writes the page.
     */
    public function render(): void
    {
        echo '<div class="wrap tuurio-id-setup">';
        Html::head(\TuurioId\WordPress\Wording::text(UserMessage::SetupTitle));
        if ($this->address_not_https) {
            echo '<div class="notice notice-error inline"><p>' . esc_html(\TuurioId\WordPress\HostTexts::address_not_https()) . '</p></div></div>';
            return;
        }
        $page = $this->page;
        if (null === $page || '' === $this->view) {
            echo '</div>';
            return;
        }
        if (null !== $this->review) {
            // Before anything is connected the other plugins come first: the check step stands in the
            // place of the step, so no button is shown that the server would refuse (ANF-KERN-636). The
            // bar shows that the setup follows.
            $this->progress();
            $this->review->render();
            echo '</div>';
            return;
        }
        $this->progress();
        if (null !== $this->message) {
            Html::message($this->message, $this->service);
        }
        if (in_array($this->message, array(UserMessage::GuidedConnected, UserMessage::GuidedConnectedReplaced), \true)) {
            // The page closes the window of the guided way where it still holds it; after a reload, or
            // for a tab opened otherwise, it cannot, so the page says that the tab can be closed. The
            // script hides the hint once it closed the window itself (UC-01 step 3).
            echo '<div class="notice notice-info inline tuurio-id-guided-close-hint"><p>' . esc_html(GuidedSetupTexts::guided_close_tab($this->service)) . '</p></div>';
        }
        // The end has cards of its own; every step before it is one card.
        $card = self::STEP_DONE !== $this->view;
        if ($card) {
            echo '<div class="card">';
        }
        match ($this->view) {
            self::STEP_CONSENT => $this->consent($page),
            self::STEP_WAY => $this->way(),
            self::STEP_GUIDED => $this->guided(),
            self::STEP_MANUAL => \TuurioId\WordPress\ConnectionSteps::access_data($page, $this->from_settings),
            self::STEP_CHECK => \TuurioId\WordPress\ConnectionSteps::check($page, $this->from_settings),
            self::STEP_OWN_ACCOUNT => $this->own_account(),
            self::STEP_SENDER => $this->sender(),
            default => $this->done(),
        };
        if ($card) {
            echo '</div>';
        }
        if (self::STEP_DONE !== $this->view) {
            $later = in_array($this->view, self::AFTER_CONNECTION, \true) ? \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'my-account') : admin_url();
            echo '<p class="description"><a href="' . esc_url($later) . '">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SetupLater)) . '</a> — ' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::SetupLaterNote, \TuurioId\WordPress\Wording::product() . ' → ' . \TuurioId\WordPress\Texts::text(UserMessage::SetupMenu))) . '</p>';
        }
        echo '</div>';
    }
    /**
     * Returns the step the page shows.
     *
     * @param string    $requested The step the address names, or an empty string.
     * @param SetupPage $page      What the core says the page shows.
     *
     * @return string One of {@see self::STEPS}, or an empty string for an account that is no
     *                administrator of the installation.
     */
    private static function view(string $requested, SetupPage $page): string
    {
        if (null === $page->state || null === $page->step) {
            return '';
        }
        if (SetupStep::Consent === $page->step || self::STEP_CONSENT === $requested) {
            return self::STEP_CONSENT;
        }
        if (SetupStep::Check === $page->step) {
            return self::STEP_CHECK;
        }
        if (array() !== $page->fieldErrors) {
            return self::STEP_MANUAL;
        }
        return match ($requested) {
            self::STEP_GUIDED => self::STEP_GUIDED,
            self::STEP_WAY, self::STEP_PLUGINS, '' => self::STEP_WAY,
            default => self::STEP_MANUAL,
        };
    }
    /**
     * Writes the line "Step n of 5" and the bar of the five stages: other plugins, connect, the own
     * account, the sender of the e-mails, done.
     */
    private function progress(): void
    {
        $number = self::NUMBERS[$this->view] ?? 1;
        echo '<p class="tuurio-id-progress">' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::SetupProgress, number_format_i18n($number), number_format_i18n(count(self::BAR)))) . '</p>';
        echo '<ol class="tuurio-id-steps">';
        foreach (self::BAR as $index => $label) {
            $position = $index + 1;
            // A finished step says so in words for assistive technology; the tick the stylesheet draws
            // is decoration, and the current step is announced through `aria-current`.
            echo '<li class="' . esc_attr($position < $number ? 'is-done' : 'is-open') . '" aria-current="' . esc_attr($position === $number ? 'step' : 'false') . '">' . ($position < $number ? '<span class="screen-reader-text">' . esc_html(StartTexts::step_done()) . ' </span>' : '') . esc_html(SetupFlowTexts::setup_flow($label)) . '</li>';
        }
        echo '</ol>';
    }
    /**
     * Writes step 1, the consent: the form while it is missing, otherwise as given.
     *
     * @param SetupPage $page What the core says the page shows.
     */
    private function consent(SetupPage $page): void
    {
        echo '<h2>' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::SetupConsentHeading)) . '</h2>';
        echo '<p>' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::SetupConsentMeaning)) . '</p>';
        echo '<details><summary>' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SetupNextHeading)) . '</summary><ol>';
        foreach (array(UserMessage::SetupNextConsent, UserMessage::SetupNextWay, UserMessage::SetupNextRegister, UserMessage::SetupNextCheck, UserMessage::SetupNextOwnAccount, UserMessage::SetupNextLimits) as $next) {
            echo '<li>' . esc_html(\TuurioId\WordPress\Wording::text($next)) . '</li>';
        }
        echo '</ol></details>';
        if (SetupState::ConsentMissing !== $page->state) {
            echo '<p><label><input type="checkbox" checked disabled> ' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::SetupConsentCheckbox)) . '</label></p>';
            echo '<p class="tuurio-id-actions"><a class="button button-primary" href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, self::STEP_WAY)) . '">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SetupContinue)) . '</a></p>';
            return;
        }
        \TuurioId\WordPress\SetupForms::open(\TuurioId\WordPress\SetupForms::CONSENT, $page);
        $error = $page->fieldErrors[Setup::CONSENT_FIELD] ?? null;
        echo '<p><label><input type="checkbox" id="tuurio-id-consent" name="' . esc_attr(Setup::CONSENT_FIELD) . '" value="' . esc_attr(Setup::CONSENT_YES) . '"' . (null === $error ? '' : ' aria-invalid="true" aria-describedby="tuurio-id-consent-error"') . '> ' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::SetupConsentCheckbox)) . '</label></p>';
        \TuurioId\WordPress\FieldMarkup::error('tuurio-id-consent', $error);
        echo '<p class="description">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SetupNoContactBeforeConsent)) . '</p>';
        echo '<p class="tuurio-id-actions"><button type="submit" class="button button-primary" data-tuurio-id-requires="tuurio-id-consent">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SetupContinue)) . '</button></p>';
        echo '</form>';
    }
    /**
     * Writes step 2, the choice of the way: guided (recommended, chosen first) or by hand.
     *
     * The choice only selects the next view, so it is a form sent with `GET` that changes nothing.
     */
    private function way(): void
    {
        $guided = $this->guided;
        $available = null !== $guided && GuidedStep::None !== $guided->step && GuidedStep::Unavailable !== $guided->step;
        echo '<h2>' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SetupWayHeading)) . '</h2>';
        if (null !== $guided && GuidedStep::Unavailable === $guided->step && null !== $guided->reason) {
            Html::notice('info', Html::say($guided->reason, $this->service));
        }
        echo '<form method="get" action="' . esc_url(is_multisite() ? network_admin_url('admin.php') : admin_url('admin.php')) . '">';
        echo '<input type="hidden" name="page" value="' . esc_attr(\TuurioId\WordPress\AdminPages::SETUP) . '">';
        echo '<fieldset><legend class="screen-reader-text">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SetupWayHeading)) . '</legend>';
        if ($available) {
            echo '<p><label><input type="radio" name="' . esc_attr(\TuurioId\WordPress\AdminPages::STEP_PARAMETER) . '" value="' . esc_attr(self::STEP_GUIDED) . '" checked> <strong>' . esc_html(SettingsTexts::recommended()) . '</strong> ' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::SetupWayGuided)) . '</label></p>';
        }
        echo '<p><label><input type="radio" name="' . esc_attr(\TuurioId\WordPress\AdminPages::STEP_PARAMETER) . '" value="' . esc_attr(self::STEP_MANUAL) . '"' . ($available ? '' : ' checked') . '> ' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::SetupWayManual)) . '</label></p>';
        echo '</fieldset><p class="tuurio-id-actions"><a class="button" href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, self::STEP_CONSENT)) . '">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SetupBack)) . '</a> ';
        echo '<button type="submit" class="button button-primary">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SetupContinue)) . '</button></p></form>';
    }
    /**
     * Writes step 3A, the guided way: the addresses to approve, then the confirmation at Tuurio.
     */
    private function guided(): void
    {
        (new \TuurioId\WordPress\SetupGuidedStep($this->guided, $this->service, $this->sign))->render();
    }
    /**
     * Writes step 5, the own account: only its link, then the way on to securing the access
     * (UC-08 steps 1 to 5).
     */
    private function own_account(): void
    {
        $own = $this->own;
        echo '<h2>' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SetupStepOwnAccount)) . '</h2>';
        if (null === $own) {
            return;
        }
        if ('linked' !== $own->page->state) {
            // Step 4 ended with the website connected; step 5 is about the administrator's own account.
            echo '<p>' . esc_html(GuidedSetupTexts::own_account_intro($this->service)) . '</p>';
        }
        $own->render($this->service, array(\TuurioId\WordPress\AdminPages::TAB_PARAMETER => self::STEP_OWN_ACCOUNT), $this->message, array());
        if ('linked' === $own->page->state) {
            Html::notice('success', SetupFlowTexts::setup_flow($this->sender_due ? 'own_linked_sender' : 'own_linked'));
            // Next come the sender details while they are due, otherwise the last step
            // (ANF-KERN-742 (a), ANF-KERN-637 (c)).
            $next = $this->sender_due ? \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, self::STEP_SENDER) : \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, self::STEP_DONE);
            echo '<p class="tuurio-id-actions"><a class="button button-primary" href="' . esc_url($next) . '">' . esc_html(SetupFlowTexts::setup_flow($this->sender_due ? 'to_sender' : 'to_last')) . '</a></p>';
        }
    }
    /**
     * Writes step 5a, the sender of the e-mails: what the details are for, the field with its example,
     * the address of the imprint, the preview of the footer and the three ways on (UC-01 step 8a,
     * ANF-KERN-742 (a), (d), (e), ANF-WP-422 (1)).
     *
     * Every way on is a button of the one form, so the page works without its script and with the
     * keyboard; each leads on to the next step of the setup. With several sites the step says that the
     * entry applies to all of them.
     */
    private function sender(): void
    {
        $sender = $this->sender;
        echo '<h2>' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SenderStepTitle)) . '</h2>';
        if (null === $sender) {
            return;
        }
        echo '<p class="tuurio-id-lead">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SenderStepIntro)) . '</p>';
        echo '<p>' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SenderStepHint)) . '</p>';
        // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- A property of the core, named in the core's style.
        if ($sender->severalAreas) {
            Html::notice('info', SetupFlowTexts::sender_all_sites());
        }
        \TuurioId\WordPress\SetupForms::open(\TuurioId\WordPress\SetupForms::SENDER, $sender);
        $errors = $sender->errors;
        $field = SenderStep::SENDER_FIELD;
        $link = SenderStep::IMPRINT_FIELD;
        echo '<p><label for="' . esc_attr($field) . '"><strong>' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SettingMailFooter)) . '</strong></label><br>';
        echo '<textarea id="' . esc_attr($field) . '" name="' . esc_attr($field) . '" rows="5" cols="60" maxlength="1000" class="large-text" aria-describedby="' . esc_attr($field . '-example') . '"' . (isset($errors[$field]) ? ' aria-invalid="true"' : '') . '>' . esc_textarea($sender->sender) . '</textarea></p>';
        if (isset($errors[$field])) {
            echo '<p class="tuurio-id-field-error">' . esc_html(\TuurioId\WordPress\Wording::text($errors[$field])) . '</p>';
        }
        echo '<p class="description" id="' . esc_attr($field . '-example') . '">' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::SenderStepExample, MessageValues::domain(home_url()))) . '</p>';
        echo '<p><label for="' . esc_attr($link) . '"><strong>' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SettingMailImprint)) . '</strong></label><br>';
        \TuurioId\WordPress\ImprintField::write($link, $sender->imprint, $errors[$link] ?? null, \TuurioId\WordPress\Site::base_url(), $link . '-help');
        echo '</p>';
        echo '<p class="description" id="' . esc_attr($link . '-help') . '">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SettingMailImprintEffect)) . '</p>';
        SenderPreview::render($field, $link, $sender->sender, $sender->imprint, wp_specialchars_decode((string) get_bloginfo('name'), \ENT_QUOTES));
        $choice = SenderStep::CHOICE_FIELD;
        echo '<p class="tuurio-id-actions">';
        echo '<button type="submit" class="button button-primary" name="' . esc_attr($choice) . '" value="' . esc_attr(SenderStep::SAVE) . '">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SenderSave)) . '</button> ';
        echo '<button type="submit" class="button" name="' . esc_attr($choice) . '" value="' . esc_attr(SenderStep::LATER) . '" formnovalidate>' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SenderLater)) . '</button> ';
        echo '<button type="submit" class="button-link" name="' . esc_attr($choice) . '" value="' . esc_attr(SenderStep::NONE) . '" formnovalidate>' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SettingMailSenderNone)) . '</button>';
        echo '</p></form>';
    }
    /**
     * Writes the last step, or after the completion what is set up (ANF-KERN-637 (c), (d)).
     */
    private function done(): void
    {
        (new \TuurioId\WordPress\SetupLastStep($this->last, $this->own, $this->service, $this->stored, $this->end))->render();
    }
    /**
     * Returns the step the address of the current request names.
     *
     * @return string One of {@see self::STEPS}, or an empty string.
     */
    private static function requested_step(): string
    {
        $step = Html::requested(\TuurioId\WordPress\AdminPages::STEP_PARAMETER);
        return self::known_step($step);
    }
    /**
     * Returns the step a name in an address stands for: the step itself, the step that took the place
     * of an earlier name ({@see self::OLD_STEPS}), or none.
     *
     * @param string $step The name from the address.
     *
     * @return string One of {@see self::STEPS}, or an empty string.
     */
    public static function known_step(string $step): string
    {
        if (in_array($step, self::STEPS, \true)) {
            return $step;
        }
        return self::OLD_STEPS[$step] ?? '';
    }
    /**
     * Returns the message the address of the current request carries, if it is one of the setup's.
     *
     * @return UserMessage|null The message, or null for none or any other key.
     */
    private static function requested_message(): ?UserMessage
    {
        return Html::message_of(Html::requested(CoreResponses::MESSAGE_PARAMETER), self::MESSAGES);
    }
    // phpcs:enable
}
