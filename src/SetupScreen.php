<?php

/**
 * The setup page: the assistant's six steps, on the guided way or the way by hand, and the end.
 *
 * Use case UC-01, steps 1 to 8, errors F1 to F8. Requirements:
 *
 * - ANF-KERN-601 (before the consent nothing leaves the website; the page says what the connection means)
 * - ANF-KERN-602 (only administrators; the guided way (1) beside the way by hand (2))
 * - ANF-KERN-603 (the three lines of the check; the own account only once connected)
 * - ANF-KERN-604 (the addresses with the hint)
 * - ANF-KERN-605 (the hints on Tuurio)
 * - ANF-KERN-135 (1) (the warning about passkeys before the field of the tenant domain)
 * - ANF-KERN-429, ANF-KERN-431, ANF-KERN-612, ANF-KERN-634 (1) (the limits at the end of the setup until
 *   confirmed)
 * - ANF-WP-106, ANF-WP-404, ANF-WP-405 (3) (the recommendation of a scheduled task of the server)
 * - ANF-WP-408 and ANF-WP-413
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
use TuurioId\Core\Diagnostics\Api\ResidualRisk;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\GuidedSetup;
use TuurioId\Core\Settings\Api\GuidedSetupPage;
use TuurioId\Core\Settings\Api\GuidedStep;
use TuurioId\Core\Settings\Api\Setup;
use TuurioId\Core\Settings\Api\SetupPage;
use TuurioId\Core\Settings\Api\SetupState;
use TuurioId\Core\Settings\Api\SetupStep;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\SiteAddress;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Admin\AdminTexts;
use TuurioId\WordPress\Admin\GuidedSign;
use TuurioId\WordPress\Admin\Html;
use TuurioId\WordPress\Admin\LimitsScreen;
use TuurioId\WordPress\Admin\OtherPluginsScreen;
use TuurioId\WordPress\Admin\OwnAccountCard;
use TuurioId\WordPress\Admin\SetupReviewCard;
use TuurioId\WordPress\Admin\Screen;
use TuurioId\WordPress\OtherPlugins\Decisions;
/**
 * Shows the step the core names, in the components of the administration.
 *
 * The page asks the core for the step of its address ({@see AdminPages::STEP_PARAMETER}) and shows
 * what the core answers; the core decides whether a step is allowed yet, and leads a refused form
 * back to its step. Steps without a form of the core are the binding's: the choice of the way, the
 * consent once given, and the end. The guided way shows `GuidedSetup::page()`, the way by hand
 * {@see ConnectionSteps}. Once the website is connected, step 5 links the own account
 * ({@see OwnAccountCard}) and step 6 shows the limits ({@see LimitsScreen}) until they are confirmed;
 * then the page ends with what is set up. Every value the page writes comes from the core or from the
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
     * Step 6: what to secure at Tuurio, points (a) and (b) of ANF-KERN-426 (ANF-KERN-637 (c)).
     */
    public const STEP_SECURE_TUURIO = 'secure-tuurio';
    /**
     * Step 7: what to secure here, points (c) and (d) of ANF-KERN-426, the open decisions about other
     * plugins and the limits with their confirmation (ANF-KERN-637 (c), ANF-KERN-634 (1)).
     */
    public const STEP_SECURE_HERE = 'secure-here';
    /**
     * The end of the setup (ANF-KERN-637).
     */
    public const STEP_DONE = 'done';
    /**
     * The steps this page shows, in their order.
     */
    public const STEPS = array(self::STEP_PLUGINS, self::STEP_CONSENT, self::STEP_WAY, self::STEP_GUIDED, self::STEP_MANUAL, self::STEP_CHECK, self::STEP_OWN_ACCOUNT, self::STEP_SECURE_TUURIO, self::STEP_SECURE_HERE, self::STEP_DONE);
    /**
     * Earlier names of steps, each to the step that took its place, so that an address kept from
     * before still leads to its page.
     */
    public const OLD_STEPS = array('access-data' => self::STEP_MANUAL, 'limits' => self::STEP_SECURE_HERE);
    /**
     * The steps that need a connected website.
     */
    private const AFTER_CONNECTION = array(self::STEP_OWN_ACCOUNT, self::STEP_SECURE_TUURIO, self::STEP_SECURE_HERE, self::STEP_DONE);
    /**
     * The stage of each step in the bar of five.
     */
    private const NUMBERS = array(self::STEP_PLUGINS => 1, self::STEP_CONSENT => 2, self::STEP_WAY => 2, self::STEP_GUIDED => 2, self::STEP_MANUAL => 2, self::STEP_CHECK => 2, self::STEP_OWN_ACCOUNT => 3, self::STEP_SECURE_TUURIO => 4, self::STEP_SECURE_HERE => 4, self::STEP_DONE => 5);
    /**
     * The keys of the five stages of the setup, for the bar on top ({@see AdminTexts::setup_flow()}).
     */
    private const BAR = array('bar_plugins', 'bar_connect', 'bar_account', 'bar_secure', 'bar_done');
    /**
     * The points of the checklist "Protect your access" on each of the two pages that secure the
     * access; each point stands on exactly one of them (ANF-KERN-637 criterion (2)).
     */
    public const SECURE_POINTS = array(self::STEP_SECURE_TUURIO => array('sign_in', 'recovery'), self::STEP_SECURE_HERE => array('emergency_access', 'further_admin'));
    /**
     * The messages the core's forms of the setup send back; every other key in an address is ignored.
     */
    private const MESSAGES = array(UserMessage::SetupExpired, UserMessage::SetupSaveFailed, UserMessage::SetupTenantFixed, UserMessage::GuidedStillWaiting, UserMessage::GuidedTryAgain, UserMessage::GuidedWait, UserMessage::GuidedCancelled, UserMessage::GuidedExpired, UserMessage::GuidedFailed, UserMessage::GuidedNoContract, UserMessage::GuidedNoPermission, UserMessage::GuidedConnected, UserMessage::GuidedConnectedReplaced, UserMessage::GuidedUnsupported, UserMessage::GuidedTooManyAddresses, UserMessage::GuidedSharedHost, UserMessage::GuidedAddressesChanged, UserMessage::GuidedRunOpen);
    /**
     * The page prepared by the load hook of this request.
     *
     * @var self|null
     */
    private static ?self $current = null;
    /**
     * Creates the page.
     *
     * @param string                                                                                                            $view              One of {@see self::STEPS}, or an empty string for
     *                                                                                                                                             nothing.
     * @param SetupPage|null                                                                                                    $page              What the core says the page shows.
     * @param UserMessage|null                                                                                                  $message           The message of the previous form, if any.
     * @param bool                                                                                                              $address_not_https True if the website's address is no `https`
     *                                                                                                                                             address, so that nothing can be set up.
     * @param GuidedSetupPage|null                                                                                              $guided            The guided way, on its step and on the choice of the
     *                                                                                                                                             way.
     * @param OwnAccountCard|null                                                                                               $own               The own account, on step 5.
     * @param ResidualRisk[]                                                                                                    $pending           The limits not yet confirmed, on step 6.
     * @param FormToken|null                                                                                                    $risks             The protection value of their confirmation.
     * @param string                                                                                                            $service           The name of the sign-in service.
     * @param array<string, mixed>                                                                                              $stored            The stored settings, for the end of the setup.
     * @param array<string, array{state: string, variant: string, names: list<string>, link: array{0: string, 1: string}|null}> $limit_site How this website stands for the
     *                                                limits, on step 6 ({@see LimitsScreen::site()}).
     * @param array{time: string, code: string}|null                                                                            $sign              The sign of the open run of the guided way
     *                                                                                                                                             ({@see GuidedSign}), on its step.
     * @param SetupReviewCard|null                                                                                              $review            The check step with the other plugins, while the setup has to show it.
     * @param array{plugins?: list<array{name: string, state: string, link: string}>, waiting?: int, accounts?: int}            $end               What the page that secures here and the end show
     *                                                                                                                                          of the other plugins and the accounts ({@see self::end()}).
     */
    private function __construct(private readonly string $view, private readonly ?SetupPage $page, private readonly ?UserMessage $message, private readonly bool $address_not_https, private readonly ?GuidedSetupPage $guided = null, private readonly ?OwnAccountCard $own = null, private readonly array $pending = array(), private readonly ?FormToken $risks = null, private readonly string $service = '', private readonly array $stored = array(), private readonly array $limit_site = array(), private readonly ?array $sign = null, private readonly ?SetupReviewCard $review = null, private readonly array $end = array())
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
        return new self(null === $review || '' === $view ? $view : self::STEP_PLUGINS, $page, null === $page->state ? null : $message, \false, $guided, null, array(), null, Html::service($core), sign: $sign, review: $review);
    }
    /**
     * Prepares the steps after the connection: the own account, the two pages that secure the access
     * and the end.
     *
     * Without a step in the address the page goes on where the setup stands: the own account while it
     * is not linked, then the page that secures at Tuurio while the limits wait for a confirmation,
     * then the end. The page that secures here shows the confirmation of the limits while they wait,
     * otherwise the way to the end (ANF-KERN-634 (1), ANF-KERN-637).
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
        $service = Html::service($core);
        if (null === $page->state) {
            return new self('', $page, null, \false);
        }
        // Connected: no run of the guided way is open any more, so its sign is forgotten.
        GuidedSign::follow(\false);
        $request = Html::same_browser($request, $page->setCookies());
        $pending = $core->residual_risks->pending();
        $own = OwnAccountCard::prepare($core, $request);
        if ('' === $step) {
            $step = 'linked' === $own->page->state ? array() === $pending ? self::STEP_DONE : self::STEP_SECURE_TUURIO : self::STEP_OWN_ACCOUNT;
        }
        $expected = self::STEP_DONE === $step ? array(UserMessage::SetupExpired) : array_merge(OwnAccountCard::MESSAGES, Html::OPERATION_MESSAGES, array(UserMessage::SetupExpired));
        $message = null === $message ? Html::requested_message($expected) : $message;
        if (in_array($step, array(self::STEP_OWN_ACCOUNT, self::STEP_SECURE_TUURIO), \true)) {
            return new self($step, $page, $message, \false, null, $own, array(), null, $service);
        }
        if (self::STEP_SECURE_HERE === $step) {
            $risks = array() === $pending ? null : $core->residual_risks->form(Html::same_browser($request, $own->set_cookies()));
            return new self($step, $page, $message, \false, null, $own, $pending, $risks, $service, array(), array() === $pending ? array() : LimitsScreen::site($core), end: self::end(\false));
        }
        return new self(self::STEP_DONE, $page, $message, \false, null, $own, array(), null, $service, $core->settings->snapshot(), end: self::end(\true));
    }
    /**
     * Returns what the page that secures here and the end show of the other plugins and the accounts.
     *
     * @param bool $all True for the end: every other plugin the setup checked, with its state, and the
     *                  number of the other accounts (ANF-KERN-637 (a), (b)); false for the page that
     *                  secures here: only the plugins that wait for a decision (ANF-KERN-637 (c)).
     *
     * @return array{plugins: list<array{name: string, state: string, link: string}>, waiting?: int, accounts?: int}
     *         The plugins, each with its name, its state in words and the address of its decision, and
     *         on the end how many wait for a decision and the number of accounts besides the acting one.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    private static function end(bool $all): array
    {
        $plugins = array();
        $open = Decisions::open();
        foreach ($open as $id => $plugin) {
            $plugins[] = array('name' => $plugin['name'], 'state' => AdminTexts::setup_review('state_needs-decision'), 'link' => OtherPluginsScreen::address((string) $id));
        }
        if (!$all) {
            return array('plugins' => $plugins);
        }
        foreach (\TuurioId\WordPress\CoreServices::instance()->setup_review->extensions() as $extension) {
            if (isset($open[$extension->id])) {
                continue;
            }
            $plugins[] = array('name' => $extension->name, 'state' => AdminTexts::setup_review('state_' . $extension->state->value), 'link' => OtherPluginsScreen::address($extension->id));
        }
        $users = is_multisite() ? (int) get_user_count() : (int) count_users()['total_users'];
        return array('plugins' => $plugins, 'waiting' => count($open), 'accounts' => max(0, $users - 1));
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
        return Html::cookies(null === $this->page ? array() : $this->page->setCookies(), null === $this->guided ? array() : $this->guided->setCookies(), null === $this->review ? array() : $this->review->set_cookies(), null === $this->own ? array() : $this->own->set_cookies(), null === $this->risks ? array() : array($this->risks->bindingCookie));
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
            echo '<div class="notice notice-info inline tuurio-id-guided-close-hint"><p>' . esc_html(AdminTexts::guided_close_tab($this->service)) . '</p></div>';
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
            self::STEP_MANUAL => \TuurioId\WordPress\ConnectionSteps::access_data($page),
            self::STEP_CHECK => \TuurioId\WordPress\ConnectionSteps::check($page),
            self::STEP_OWN_ACCOUNT => $this->own_account(),
            self::STEP_SECURE_TUURIO => $this->secure_tuurio(),
            self::STEP_SECURE_HERE => $this->secure_here(),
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
     * account, secure, finished.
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
            echo '<li class="' . esc_attr($position < $number ? 'is-done' : 'is-open') . '" aria-current="' . esc_attr($position === $number ? 'step' : 'false') . '">' . ($position < $number ? '<span class="screen-reader-text">' . esc_html(AdminTexts::step_done()) . ' </span>' : '') . esc_html(AdminTexts::setup_flow($label)) . '</li>';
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
            echo '<p><label><input type="radio" name="' . esc_attr(\TuurioId\WordPress\AdminPages::STEP_PARAMETER) . '" value="' . esc_attr(self::STEP_GUIDED) . '" checked> <strong>' . esc_html(AdminTexts::recommended()) . '</strong> ' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::SetupWayGuided)) . '</label></p>';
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
        $guided = $this->guided;
        $open = null !== $guided && !in_array($guided->step, array(GuidedStep::None, GuidedStep::Unavailable, GuidedStep::Ready), \true);
        echo '<h2>' . esc_html($open ? AdminTexts::guided_waiting_heading($this->service) : AdminTexts::guided_heading()) . '</h2>';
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
            Html::form('guided_start', $guided->startToken, array(GuidedSetup::ADDRESSES_FIELD => (string) $guided->fingerprint), array(), \false, array('tuurio-id-guided-start' => \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, self::STEP_GUIDED)));
            echo '<p class="tuurio-id-actions"><a class="button" href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, self::STEP_WAY)) . '">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SetupBack)) . '</a> ';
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
            echo '<p class="tuurio-id-guided-sign"><strong>' . esc_html(AdminTexts::guided_sign($this->sign['time'], $this->sign['code'])) . '</strong><br><span class="description">' . esc_html(AdminTexts::guided_sign_hint($this->service)) . '</span></p>';
        }
        // The script puts the messages of its requests here, so that a refusal is seen (ANF-KERN-501).
        echo '<div class="tuurio-id-guided-messages" aria-live="polite"></div>';
        echo '<div class="notice notice-warning inline tuurio-id-guided-stalled" role="alert" hidden><p>' . esc_html(AdminTexts::guided_stalled()) . '</p></div>';
        if (null !== $guided->validUntil) {
            echo '<p><strong>' . esc_html(AdminTexts::guided_valid_until(self::moment($guided->validUntil))) . '</strong> <span class="tuurio-id-guided-remaining" data-template="' . esc_attr(AdminTexts::guided_remaining('%s')) . '" hidden></span><br>' . esc_html(AdminTexts::guided_expired_hint()) . '</p>';
            echo '<div class="notice notice-warning inline tuurio-id-guided-soon" hidden><p>' . esc_html(AdminTexts::guided_soon()) . '</p></div>';
        }
        echo '<p class="description tuurio-id-guided-auto" hidden>' . esc_html(AdminTexts::guided_asks_by_itself()) . '</p>';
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
        echo '<details class="tuurio-id-guided-stuck"><summary>' . esc_html(AdminTexts::setup_flow('stuck')) . '</summary>';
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
        echo '<div class="tuurio-id-explain"><h3>' . esc_html(AdminTexts::setup_flow('explain_heading')) . '</h3>';
        echo '<p>' . esc_html(AdminTexts::setup_flow('explain_lead', $this->service)) . '</p><ol>';
        foreach (array('1', '2', '3', '4') as $number) {
            $title = AdminTexts::setup_flow('explain_' . $number . '_title', $this->service);
            echo '<li><strong>' . esc_html($title) . '</strong> ' . esc_html(AdminTexts::setup_flow('explain_' . $number, $this->service)) . '</li>';
        }
        echo '</ol><p class="description">' . esc_html(AdminTexts::setup_flow('explain_note')) . '</p></div>';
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
        echo '<a class="button" href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, self::STEP_MANUAL)) . '">' . esc_html(AdminTexts::connect_manually()) . '</a>';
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
            echo '<p>' . esc_html(AdminTexts::own_account_intro($this->service)) . '</p>';
        }
        $own->render($this->service, array(\TuurioId\WordPress\AdminPages::TAB_PARAMETER => self::STEP_OWN_ACCOUNT), $this->message, array());
        if ('linked' === $own->page->state) {
            Html::notice('success', AdminTexts::setup_flow('own_linked'));
            echo '<p class="tuurio-id-actions"><a class="button button-primary" href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, self::STEP_SECURE_TUURIO)) . '">' . esc_html(AdminTexts::setup_flow('to_secure_tuurio', $this->service)) . '</a></p>';
        }
    }
    /**
     * Writes step 6, what to secure at Tuurio: points (a) and (b) of the checklist, each with its button
     * to Tuurio and its confirmation (ANF-KERN-426 (a), (b), ANF-KERN-427, ANF-KERN-637 (c)).
     */
    private function secure_tuurio(): void
    {
        echo '<h2>' . esc_html(AdminTexts::setup_flow('secure_tuurio_heading', $this->service)) . '</h2>';
        echo '<p class="tuurio-id-lead">' . esc_html(AdminTexts::setup_flow('secure_tuurio_lead', $this->service)) . '</p>';
        if (null !== $this->own) {
            $this->own->render($this->service, array(\TuurioId\WordPress\AdminPages::TAB_PARAMETER => self::STEP_SECURE_TUURIO), $this->message, self::SECURE_POINTS[self::STEP_SECURE_TUURIO]);
        }
        echo '<p class="tuurio-id-actions"><a class="button" href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, self::STEP_OWN_ACCOUNT)) . '">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SetupBack)) . '</a> ';
        echo '<a class="button button-primary" href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, self::STEP_SECURE_HERE)) . '">' . esc_html(AdminTexts::setup_flow('to_secure_here')) . '</a></p>';
    }
    /**
     * Writes step 7, what to secure here: points (c) and (d) of the checklist with the guided second
     * administrator, the other plugins that wait for a decision, and the limits where the operator can
     * act with their confirmation, which ends the setup (ANF-KERN-426 (c), (d), ANF-KERN-634 (1),
     * ANF-KERN-637 (c), ANF-WP-217).
     *
     * Nothing on the page but the confirmation of the limits holds the end back; while no limit waits,
     * the main button leads to the end.
     */
    private function secure_here(): void
    {
        echo '<h2>' . esc_html(AdminTexts::setup_flow('secure_here_heading')) . '</h2>';
        echo '<p class="tuurio-id-lead">' . esc_html(AdminTexts::setup_flow('secure_here_lead')) . '</p>';
        $query = array(\TuurioId\WordPress\AdminPages::TAB_PARAMETER => self::STEP_SECURE_HERE);
        if (null !== $this->own) {
            $this->own->render($this->service, $query, $this->message, self::SECURE_POINTS[self::STEP_SECURE_HERE]);
        }
        echo '<div class="card tuurio-id-secure-plugins"><h2>' . esc_html(AdminTexts::setup_flow('plugins_heading')) . '</h2>';
        $plugins = $this->end['plugins'] ?? array();
        if (array() === $plugins) {
            echo '<p class="tuurio-id-state"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> ' . esc_html(AdminTexts::setup_flow('plugins_none_open')) . '</p>';
        } else {
            self::plugin_list($plugins);
        }
        echo '</div>';
        if (null !== $this->risks) {
            LimitsScreen::confirmation($this->pending, $this->risks, $this->service, $query, AdminTexts::limits_finish(), $this->limit_site);
            return;
        }
        echo '<p class="tuurio-id-actions"><a class="button" href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, self::STEP_SECURE_TUURIO)) . '">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SetupBack)) . '</a> ';
        echo '<a class="button button-primary" href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, self::STEP_DONE)) . '">' . esc_html(AdminTexts::setup_flow('finish')) . '</a></p>';
    }
    /**
     * Writes the other plugins that wait for a decision, each with its state and the way to its
     * decision (ANF-WP-217).
     *
     * @param list<array{name: string, state: string, link: string}> $plugins The plugins.
     */
    private static function plugin_list(array $plugins): void
    {
        echo '<ul class="tuurio-id-limits-list tuurio-id-plugin-list">';
        foreach ($plugins as $plugin) {
            echo '<li><div><strong class="tuurio-id-plugin-name">' . esc_html($plugin['name']) . '</strong> <span class="tuurio-id-plugin-state">' . esc_html($plugin['state']) . '</span></div>';
            echo '<a class="button" href="' . esc_url($plugin['link']) . '">' . esc_html(AdminTexts::setup_flow('decide')) . '<span class="screen-reader-text"> ' . esc_html($plugin['name']) . '</span></a></li>';
        }
        echo '</ul>';
    }
    /**
     * Writes the end: the confirmation that the setup is complete, three tiles with what still waits,
     * the way to the start page, and what is set up (ANF-KERN-637).
     *
     * The tiles show the other plugins with their state and the way to their decision (a), the number
     * of the other accounts with the sentence on the switch above ten (b), and how far the precautions
     * of the two pages that secure the access are, with the way to the page that still has one open
     * (c). The main button leads to the start page of the plugin (ANF-WP-421 (2)). What is set up
     * follows folded, one line per matter with the way to change it. The client secret is not shown
     * (ANF-KERN-431).
     */
    private function done(): void
    {
        $stored = $this->stored;
        $own = $this->own;
        $open = null === $own ? 0 : $own->open_tasks();
        $all = null === $own ? 0 : $own->tasks();
        $connection = CoreSettings::connectionIn($stored);
        $area = (new \TuurioId\WordPress\Areas())->currentArea();
        $role = CoreSettings::defaultRoleIn($stored, $area, \TuurioId\WordPress\Plugin::ACCOUNT_POOL);
        $creates = \true === CoreSettings::valueIn($stored, CoreSettings::AUTO_CREATE, $area);
        $name = null !== $own && 'linked' === $own->page->state ? \TuurioId\WordPress\Accounts::name(wp_get_current_user()) : '';
        $plugins = $this->end['plugins'] ?? array();
        $accounts = $this->end['accounts'] ?? 0;
        $waiting = $this->end['waiting'] ?? 0;
        $next = null !== $own && $own->open_tasks_in(self::SECURE_POINTS[self::STEP_SECURE_TUURIO]) > 0 ? self::STEP_SECURE_TUURIO : self::STEP_SECURE_HERE;
        echo '<div class="tuurio-id-done">';
        echo '<div class="tuurio-id-done-head"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><h2>' . esc_html(AdminTexts::setup_flow('done_heading')) . '</h2></div>';
        echo '<p class="tuurio-id-lead">' . esc_html(AdminTexts::setup_flow('done_lead', $this->service)) . '</p>';
        echo '<div class="tuurio-id-tiles">';
        // (a) The other plugins, each with its state and the way to its decision.
        echo '<div class="tuurio-id-tile tuurio-id-done-plugins"><span class="tuurio-id-tile-value">' . esc_html(number_format_i18n($waiting)) . '</span><p class="tuurio-id-tile-label">' . esc_html(AdminTexts::setup_flow('tile_plugins')) . '</p>';
        if (array() !== $plugins) {
            echo '<ul>';
            foreach ($plugins as $plugin) {
                echo '<li><a href="' . esc_url($plugin['link']) . '">' . esc_html($plugin['name']) . '</a>: ' . esc_html($plugin['state']) . '</li>';
            }
            echo '</ul>';
        }
        echo '<a href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::OTHER_PLUGINS)) . '">' . esc_html(AdminTexts::setup_flow('tile_plugins_link')) . '</a></div>';
        // (b) The accounts besides the acting one; above ten, how the existing users switch.
        echo '<div class="tuurio-id-tile tuurio-id-done-accounts"><span class="tuurio-id-tile-value">' . esc_html(number_format_i18n($accounts)) . '</span><p class="tuurio-id-tile-label">' . esc_html(AdminTexts::setup_flow('tile_accounts')) . '</p>';
        if ($accounts > 10) {
            echo '<p class="tuurio-id-done-switch">' . esc_html(AdminTexts::setup_flow('tile_accounts_switch', $this->service)) . '</p>';
        }
        echo '<a href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::LINKS)) . '">' . esc_html(AdminTexts::setup_flow('tile_accounts_link')) . '</a></div>';
        // (c) The precautions of the two pages that secure the access.
        echo '<div class="tuurio-id-tile tuurio-id-done-protection"><span class="tuurio-id-tile-value">' . esc_html(AdminTexts::setup_flow('tile_of', number_format_i18n($all - $open), number_format_i18n($all))) . '</span><p class="tuurio-id-tile-label">' . esc_html(AdminTexts::setup_flow('tile_protection')) . '</p>';
        echo '<a href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, $next)) . '">' . esc_html(AdminTexts::setup_flow($open > 0 ? 'tile_protection_link' : 'tile_protection_done')) . '</a></div>';
        echo '</div>';
        echo '<p class="tuurio-id-actions"><a class="button button-primary" href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::START)) . '">' . esc_html(AdminTexts::setup_flow('to_start')) . '</a></p>';
        $rows = array(array('admin-links', AdminTexts::done_fact('connection'), null === $connection ? '–' : AdminTexts::done_connection((string) preg_replace('#^https://#', '', $connection->issuer->value), $connection->clientId), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'connection')), array('admin-users', AdminTexts::done_fact('account'), AdminTexts::done_account($name, $this->service), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'my-account')), array('lock', AdminTexts::tab_sign_in(), CoreSettings::passwordLoginForUnlinkedIn($stored) ? AdminTexts::sign_in_with_password($this->service) : AdminTexts::sign_in_only($this->service), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'security')), array('groups', AdminTexts::done_fact('new_accounts'), AdminTexts::done_new_accounts($creates && null !== $role && \false === \TuurioId\WordPress\Roles::role_gives_backend_access($role) ? \TuurioId\WordPress\Roles::role_name($role) : ''), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'sign-in')));
        echo '<details class="tuurio-id-done-facts"><summary>' . esc_html(AdminTexts::done_fact('heading')) . '</summary><ul class="card tuurio-id-facts">';
        foreach ($rows as $row) {
            echo '<li><span class="dashicons dashicons-' . esc_attr($row[0]) . '" aria-hidden="true"></span><div class="tuurio-id-fact"><h3>' . esc_html($row[1]) . '</h3><p>' . esc_html($row[2]) . '</p></div>';
            echo '<a class="button" href="' . esc_url($row[3]) . '">' . esc_html(AdminTexts::change()) . '<span class="screen-reader-text"> ' . esc_html($row[1]) . '</span></a></li>';
        }
        echo '</ul><p class="tuurio-id-foot">' . esc_html(AdminTexts::secret_done());
        $clients = CoreSettings::tenantAdministrationIn($stored);
        if (null !== $clients && str_starts_with($clients, 'https://')) {
            echo ' <a href="' . esc_url($clients) . '" target="_blank" rel="noopener noreferrer">' . esc_html(AdminTexts::open_tuurio_administration()) . '<span class="screen-reader-text"> ' . esc_html(AdminTexts::checklist('new_tab', $this->service)) . '</span> <span class="dashicons dashicons-external" aria-hidden="true"></span></a>';
        }
        echo '</p></details></div>';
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
