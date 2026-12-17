<?php

/**
 * The plugin's notices in the administration.
 *
 * Use cases UC-01, UC-08, UC-24 and UC-03. Requirements ANF-WP-417 (notices only for accounts with
 * backend access, naming occasion and remedy; outside the plugin's pages only if they disappear once
 * resolved or can be dismissed; notices on security states disappear only with the remedy; no
 * advertising), ANF-KERN-117 and 426 (setup not completed, no administrator connected; open points
 * of the checklist have no notice, only the line of the start page), ANF-KERN-407 (emergency access open), ANF-KERN-505 (disruption of the sign-in), ANF-WP-213
 * (the plugin's lock of password sign-ins removed), ANF-KERN-634 (1) (the limits shown again until
 * confirmed) and ANF-KERN-143 (2) (Tuurio refuses `profile`, for every account with backend access).
 * On the plugin's own pages at most one notice stands at the top, and only about an urgent point
 * (ANF-KERN-638 (a)) or one another requirement demands by name; with several urgent points it is the
 * most important one, with the number of the others and the link to the start page. No box gathers
 * several notices (ANF-WP-417, criteria (5) to (9)).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Diagnostics\Api\DiagnosisStatus;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\SetupState;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Admin\AdminTexts;
use TuurioId\WordPress\Admin\DiagnosisTexts;
use TuurioId\WordPress\Admin\LimitsTexts;
use TuurioId\WordPress\Admin\SettingsTexts;
use TuurioId\WordPress\Admin\SetupFlowTexts;
use TuurioId\WordPress\Admin\StartTexts;
use TuurioId\WordPress\Admin\DiagnosisScreen;
use TuurioId\WordPress\Admin\Forms;
use TuurioId\WordPress\Admin\Html;
use TuurioId\WordPress\Admin\StartScreen;
use TuurioId\WordPress\Checks\CallbackOwners;
use TuurioId\WordPress\Checks\PasswordLockCheck;
use TuurioId\WordPress\Checks\SessionsPastCheck;
/**
 * Collects the notices that are due for the signed-in account and writes them.
 *
 * Every notice names its cause and the way out and links to the page that resolves it. Notices of a
 * security state (emergency access open, sign-in disrupted, lock of the password ways removed) and
 * the state of the setup cannot be dismissed and disappear once the state is resolved. Open points of
 * the checklist are not urgent and have no notice. The notice on the sender details after an update is dismissed per account for good; the
 * line of the start page stays (ANF-KERN-742 (c)). Notices outside the plugin's pages never contact Tuurio;
 * they use the neutral name of the sign-in service.
 *
 * Outside the plugin's pages every notice keeps a box of its own, as WordPress shows notices. On the
 * plugin's own pages one notice stands at the most ({@see self::one()}): everything else that is open
 * stands on the start page and on the page that settles it. The notice is chosen from the states the
 * plugin knows without a new check of the connection, so that a page of the plugin does not contact
 * the sign-in service only to write its notice; an urgent result of a check that has to ask the
 * sign-in service stands on the start page and in the diagnosis, which run those checks. The start
 * page shows no notice about an urgent point, because its state and its first block say it.
 */
final class Notices
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    /**
     * User meta that keeps the dismissed notices: notice key mapped to the state it was dismissed in.
     */
    public const DISMISSED_META = 'tuurio_id_dismissed_notices';
    /**
     * Field of the dismissal form that names the notice.
     */
    public const NOTICE_FIELD = 'tuurio-id-notice';
    /**
     * Field of the dismissal form that names the state the notice was shown in.
     */
    public const STATE_FIELD = 'tuurio-id-state';
    /**
     * Key of the notice of a request that was turned away past the sign-in service (ANF-WP-214); it can
     * be dismissed per account and comes back with the next incident.
     */
    public const SESSIONS_PAST = 'sessions-past';
    /**
     * Key of the notice after an update from a version without sender details of the e-mails
     * (ANF-KERN-742 (c), ANF-WP-422 (4)); it can be dismissed per account and does not come back.
     */
    public const SENDER = 'sender-details';
    /**
     * The notices an account can dismiss.
     */
    private const DISMISSIBLE = array(self::SESSIONS_PAST, self::SENDER);
    /**
     * The notices about an urgent point (ANF-KERN-638 (a), ANF-WP-417), the most important first: what
     * locks the sign-in, an open emergency access, a disruption, a lock of the password ways that no
     * longer holds, no usable connected administrator, the four-eyes approval that switched itself off,
     * a request that waits for a second person, and a request turned away past the sign-in service.
     */
    private const URGENT = array('second-step-lock', 'emergency-access', 'incident', 'password-lock', 'admin-connection', 'four-eyes-off', 'four-eyes-requests', self::SESSIONS_PAST);
    /**
     * The notices another requirement demands by name, in the order in which one of them shows while no
     * urgent point is open: the missing `profile` (ANF-KERN-143 (2)) and the sender details after an
     * update (ANF-KERN-742 (c)).
     */
    private const REQUIRED = array('profile-missing', self::SENDER);
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * The priority of the notices: the default of WordPress, so that they stand in the usual order
     * with the notices of WordPress and of other plugins and do not push themselves to the top of every
     * page (guideline 11 of the plugin directory: notices limited in scope, no taking over the dashboard).
     */
    public const PRIORITY = 10;
    /**
     * Registers the notices; called by {@see Plugin::boot()}.
     */
    public static function register(): void
    {
        add_action('admin_notices', array(\TuurioId\WordPress\SetupNotice::class, 'show'), self::PRIORITY);
        add_action('admin_notices', array(self::class, 'show'), self::PRIORITY);
        add_action('network_admin_notices', array(\TuurioId\WordPress\SetupNotice::class, 'show'), self::PRIORITY);
        add_action('network_admin_notices', array(self::class, 'show'), self::PRIORITY);
    }
    /**
     * Writes the notices that are due; hooked into `admin_notices` and `network_admin_notices`.
     */
    public static function show(): void
    {
        $user = wp_get_current_user();
        if (!$user->exists() || !\TuurioId\WordPress\Roles::has_backend_access($user)) {
            return;
        }
        try {
            $notices = self::due(\TuurioId\WordPress\CoreServices::instance(), $user, \TuurioId\WordPress\AdminPages::on_own_page());
        } catch (\RuntimeException) {
            return;
        }
        $shown = array();
        foreach ($notices as $notice) {
            if (in_array($notice['key'], array('second-step-lock', 'plugin-decision'), \true) && \TuurioId\WordPress\AdminPages::on_setup_page()) {
                // The setup names the other plugins itself, in its check step, or leads to them at its end.
                continue;
            }
            if (self::leads_here($notice['link'])) {
                // The page the notice leads to shows the matter itself; it does not point to itself.
                continue;
            }
            $shown[] = $notice;
        }
        self::write_all($shown, \TuurioId\WordPress\AdminPages::on_own_page(), self::on_start_page());
    }
    /**
     * Writes the notices: on the plugin's own pages one at the most, elsewhere each in a box of its
     * own.
     *
     * @param list<array{key: string, type: string, text: string, link: string, label: string, state: string}> $notices    The notices.
     * @param bool                                                                                             $own_page   True on a page of the plugin.
     * @param bool                                                                                             $start_page True on the start page of the plugin.
     */
    public static function write_all(array $notices, bool $own_page, bool $start_page = \false): void
    {
        foreach ($own_page ? self::one($notices, $start_page) : $notices as $notice) {
            self::write($notice);
        }
    }
    /**
     * Chooses the one notice a page of the plugin shows at its top (ANF-WP-417).
     *
     * An urgent point goes first: of several the most important one ({@see self::URGENT}), with the
     * number of the others, which the notice names with the link to the start page. Without an urgent
     * point one of the notices another requirement demands by name shows ({@see self::REQUIRED}); the
     * others stand as lines on the start page meanwhile. Every other notice has no place on a page of
     * the plugin: its matter is a line of the start page and stands on the page that settles it.
     *
     * The notice about the version of another plugin shows only without a link, which is how
     * {@see self::due()} builds it for an account that cannot open the page "Other plugins"; an account
     * that can sees the number at the menu and the line on the start page instead.
     *
     * @param list<array{key: string, type: string, text: string, link: string, label: string, state: string}> $notices    The notices that are due.
     * @param bool                                                                                             $start_page True on the start page, which says an urgent point in its state and its first block
     *                                                                                                                     and shows no notice about it.
     *
     * @return list<array{key: string, type: string, text: string, link: string, label: string, state: string, more?: int}>
     *         No notice or one; `more` is the number of further urgent points.
     */
    public static function one(array $notices, bool $start_page): array
    {
        $urgent = array();
        foreach (self::URGENT as $key) {
            foreach ($notices as $notice) {
                if ($key === $notice['key']) {
                    $urgent[] = $notice;
                }
            }
        }
        if (array() !== $urgent) {
            if ($start_page) {
                return array();
            }
            $first = $urgent[0];
            $first['more'] = count($urgent) - 1;
            return array($first);
        }
        foreach (self::REQUIRED as $key) {
            foreach ($notices as $notice) {
                if ($key === $notice['key']) {
                    return array($notice);
                }
            }
        }
        return array();
    }
    /**
     * Tells whether the way out of a notice leads to the page and tab WordPress shows now.
     *
     * A notice whose way leads here would point to the page it stands on and repeat what the page
     * shows itself, such as the disruption on the diagnosis or the open decisions on the page of
     * the other plugins. The page and the tab of the address are compared; an address without a tab
     * matches the page opened without one.
     *
     * @param string $link The address of the notice's way out, or an empty string.
     *
     * @return bool True when the address leads to the page shown now.
     */
    public static function leads_here(string $link): bool
    {
        $plugin_page = \TuurioId\WordPress\Site::admin_page_global('plugin_page');
        if ('' === $link || '' === $plugin_page) {
            return \false;
        }
        $query = array();
        parse_str((string) wp_parse_url($link, \PHP_URL_QUERY), $query);
        // Only a text names a tab; an address whose tab is a list leads to no tab of this page.
        $tab = $query[\TuurioId\WordPress\AdminPages::TAB_PARAMETER] ?? '';
        return ($query['page'] ?? null) === $plugin_page && is_string($tab) && Html::requested(\TuurioId\WordPress\AdminPages::TAB_PARAMETER) === $tab;
    }
    /**
     * Tells whether WordPress shows the start page of the plugin.
     *
     * @return bool True on the start page.
     */
    private static function on_start_page(): bool
    {
        $plugin_page = \TuurioId\WordPress\Site::admin_page_global('plugin_page');
        return \TuurioId\WordPress\AdminPages::START === $plugin_page;
    }
    /**
     * Returns the notices due for an account.
     *
     * @param CoreServices $core     The core's services.
     * @param \WP_User     $user     The signed-in account, which has backend access.
     * @param bool         $own_page True on a page of the plugin, where dismissed notices show as well.
     *
     * @return list<array{key: string, type: string, text: string, link: string, label: string, state: string}>
     *         The notices: key, class, text, address and label of the way out, and the state a
     *         dismissal refers to (empty for a notice that cannot be dismissed).
     *
     * @throws \RuntimeException If a store fails.
     */
    public static function due(\TuurioId\WordPress\CoreServices $core, \WP_User $user, bool $own_page): array
    {
        $notices = array();
        $admin = \TuurioId\WordPress\Accounts::is_installation_admin($user);
        $service = Html::service();
        $sender = $admin ? self::sender($core, $user, $own_page) : null;
        if (null !== $sender) {
            $notices[] = $sender;
        }
        foreach ($core->emergency_access->notices() as $message) {
            $notices[] = self::notice('emergency-access', 'error', \TuurioId\WordPress\Texts::text($message), $admin ? \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::DIAGNOSIS) : '', $admin ? \TuurioId\WordPress\Texts::text(UserMessage::DiagnosisMenu) : '');
        }
        if (null !== $core->profile->missing()) {
            // Every account with backend access sees it until a sign-in with `profile` succeeds
            // (ANF-KERN-143 (2)); the link to the diagnosis only where the account may open it.
            $notices[] = self::notice('profile-missing', 'warning', Html::say(UserMessage::DiagnosisProfileMissing, $service), $admin ? \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::DIAGNOSIS) : '', $admin ? \TuurioId\WordPress\Texts::text(UserMessage::DiagnosisMenu) : '');
        }
        if ($admin || user_can($user, \TuurioId\WordPress\Plugin::ADMIN_CAPABILITY)) {
            // Every administrator sees which plugin locks the sign-in and how to end it; the notice
            // cannot be dismissed and goes when the second step is off (ANF-WP-210, ANF-WP-417).
            foreach (\TuurioId\WordPress\SecondStepLock::sentences() as $sentence) {
                $notices[] = self::notice('second-step-lock', 'error', $sentence, $admin ? \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::OTHER_PLUGINS) : '', $admin ? \TuurioId\WordPress\Texts::text(UserMessage::DiagnosisMenu) : '');
            }
        }
        if ($admin) {
            // Every administrator who can decide sees how many other plugins wait for a decision; the
            // notice cannot be dismissed and goes with the decision (ANF-WP-217, ANF-WP-417).
            $open = count(\TuurioId\WordPress\OtherPlugins\Decisions::open());
            if ($open > 0) {
                $notices[] = self::notice('plugin-decision', 'warning', SetupFlowTexts::other_plugins_open($open), \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::OTHER_PLUGINS), DiagnosisTexts::other_plugins_title());
            }
        }
        $unlinked = $admin ? self::administrator_not_linked($core) : null;
        if (null !== $unlinked) {
            $notices[] = $unlinked;
        }
        if ($admin && SetupState::Connected === $core->setup->state() && null !== $core->four_eyes->notice()) {
            // The four-eyes approval switched itself off because no other account can approve; the
            // warning stays until an administrator switches it on again (ANF-KERN-425).
            $notices[] = self::notice('four-eyes-off', 'warning', Html::say(UserMessage::FourEyesSwitchedOff, $service), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'security'), SettingsTexts::tab_security());
        }
        if ($admin && $own_page && SetupState::Connected === $core->setup->state()) {
            // A request that waits for a second person is an urgent point (ANF-KERN-423, ANF-KERN-638 (a));
            // outside the plugin's pages the number at the menu says it. Both count the requests the page of
            // approvals lists for this account (ANF-WP-516 (b)).
            $requests = $core->four_eyes->openCountOfCurrent();
            if ($requests > 0) {
                $notices[] = self::notice('four-eyes-requests', 'warning', AdminTexts::menu_count('requests', $requests), \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::APPROVALS), StartTexts::start('approvals_button'));
            }
        }
        $notices = array_merge($notices, self::sessions_past($user, $admin, $own_page));
        if ($admin) {
            if (array() !== $core->incidents->open()) {
                $notices[] = self::notice('incident', 'error', \TuurioId\WordPress\Texts::text(UserMessage::DiagnosisIncidentsOpen), \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::DIAGNOSIS), \TuurioId\WordPress\Texts::text(UserMessage::DiagnosisMenu));
            }
            foreach (self::lock_errors() as $sentence) {
                $notices[] = self::notice('password-lock', 'error', $sentence, \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::DIAGNOSIS), \TuurioId\WordPress\Texts::text(UserMessage::DiagnosisMenu));
            }
            if (SetupState::Connected === $core->setup->state()) {
                $check = $core->admin_check->run();
                if (DiagnosisStatus::Ok !== $check->status && null !== $check->message) {
                    if (UserMessage::DiagnosisAdminLongUnseen === $check->message) {
                        // A connected administrator has not signed in for long: a hint with the way to the
                        // list that shows which one; nothing is wrong with the connection (ANF-KERN-426 (d)).
                        $notices[] = self::notice('administrator-unseen', 'warning', Html::say($check->message, $service, $check->values), \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::LINKS), AdminTexts::links_menu());
                    } elseif (UserMessage::DiagnosisHardeningOpen !== $check->message) {
                        // No usable connected administrator: an urgent point, everywhere and not dismissible.
                        // Open points of the checklist have no notice: they are not urgent, so they stand
                        // only as a line of the start page and on the tab that settles them (ANF-WP-417,
                        // STD-803 Guideline 11 "used sparingly"); the first page after an installation or an
                        // update shows no warning about them.
                        $notices[] = self::notice('admin-connection', 'error', Html::say($check->message, $service, $check->values), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'my-account'), \TuurioId\WordPress\Texts::text(UserMessage::SettingsTabMyAccount));
                    }
                } elseif ($own_page && array() !== $core->residual_risks->pending()) {
                    $notices[] = self::notice('limits', 'warning', LimitsTexts::limits_pending(), \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::LIMITS), \TuurioId\WordPress\Texts::text(UserMessage::RisksHeading));
                }
            }
        }
        return $notices;
    }
    /**
     * Returns the notice after an update from a version without sender details of the e-mails.
     *
     * Requirements ANF-KERN-742 (c) and ANF-WP-422 (4): only for the administrators of the installation,
     * who may change the details (in a network the super administrators, in the network administration);
     * only on the dashboard and on the plugin's own pages; only while an area lacks the details
     * ({@see CoreSettings::senderNoticeDueIn()}). Dismissed, it does not come back for that account; the
     * open item of the start page stays. It links to the field of the first area without details.
     *
     * @param CoreServices $core     The core's services.
     * @param \WP_User     $user     The account, an administrator of the installation.
     * @param bool         $own_page True on a page of the plugin.
     *
     * @return array{key: string, type: string, text: string, link: string, label: string, state: string}|null
     *         The notice, or null where it is not due.
     *
     * @throws \RuntimeException If a store fails.
     */
    private static function sender(\TuurioId\WordPress\CoreServices $core, \WP_User $user, bool $own_page): ?array
    {
        $pagenow = \TuurioId\WordPress\Site::admin_page_global('pagenow');
        if (!$own_page && 'index.php' !== $pagenow) {
            return null;
        }
        if (is_multisite() && !is_network_admin()) {
            return null;
        }
        $stored = $core->settings->snapshot();
        $ids = array_map('strval', array_keys(iterator_to_array(new \TuurioId\WordPress\Areas())));
        $missing = CoreSettings::senderMissingIn($stored, $ids);
        if (!CoreSettings::senderNoticeDueIn($stored, $ids)) {
            return null;
        }
        $mark = $stored[CoreSettings::MAIL_SENDER_NOTICE] ?? 0;
        $state = hash('sha256', self::SENDER . ':' . (is_int($mark) ? (string) $mark : '0'));
        if (self::dismissed($user, self::SENDER, $state)) {
            return null;
        }
        return self::notice(self::SENDER, 'info', \TuurioId\WordPress\Texts::text(UserMessage::SenderNotice), StartScreen::sender_address($missing[0] ?? null), \TuurioId\WordPress\Texts::text(UserMessage::SenderOpenButton), $state);
    }
    /**
     * Returns the hint on the pages of the users of WordPress while an account administers the website
     * and is not connected (ANF-KERN-426 (d)).
     *
     * The way for a further administrator begins on the pages of WordPress, where the person gets the
     * role, and those pages know nothing of the plugin. An administrator account of WordPress alone does
     * not fulfil the point "further administrator": the person has to be connected with the sign-in
     * service as well. The hint says so and leads to the list of the connected accounts, which names the
     * next step. It is read fresh on every call, cannot be dismissed and goes once every administrator is
     * connected.
     *
     * @param CoreServices $core The core's services.
     *
     * @return array{key: string, type: string, text: string, link: string, label: string, state: string}|null
     *         The notice, or null where it is not due.
     *
     * @throws \RuntimeException If a store fails.
     */
    public static function administrator_not_linked(\TuurioId\WordPress\CoreServices $core): ?array
    {
        $pagenow = \TuurioId\WordPress\Site::admin_page_global('pagenow');
        if (!in_array($pagenow, array('users.php', 'user-new.php', 'user-edit.php'), \true) || SetupState::Connected !== $core->setup->state() || $core->links->isInitialSetup()) {
            return null;
        }
        if (array() === $core->further->notLinked()) {
            return null;
        }
        return self::notice('administrator-not-linked', 'info', StartTexts::further_admin('users_hint', Html::service()), \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::LINKS), AdminTexts::links_menu());
    }
    /**
     * Dismisses a notice for the acting account in the state it was shown in.
     *
     * The form carries the nonce of WordPress, which {@see Forms::handle()} checked; it changes only
     * what its own account sees.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The form as sent.
     *
     * @return ResponseInterface The redirect back to the dashboard of the administration.
     */
    public static function dismiss(\TuurioId\WordPress\CoreServices $core, ServerRequestInterface $request): ResponseInterface
    {
        $user = wp_get_current_user();
        try {
            $fields = FormFields::fromPost($request, array(self::NOTICE_FIELD, self::STATE_FIELD), 4096);
        } catch (InvalidInput) {
            $fields = array();
        }
        $state = $fields[self::STATE_FIELD] ?? '';
        $key = $fields[self::NOTICE_FIELD] ?? '';
        if ($user->exists() && \TuurioId\WordPress\Roles::has_backend_access($user) && in_array($key, self::DISMISSIBLE, \true) && 1 === preg_match('/^[0-9a-f]{64}$/D', $state)) {
            $dismissed = self::dismissals($user);
            $dismissed[$key] = $state;
            update_user_meta($user->ID, self::DISMISSED_META, $dismissed);
        }
        return $core->responses->redirect(is_multisite() && \TuurioId\WordPress\Accounts::is_installation_admin($user) ? network_admin_url() : admin_url());
    }
    /**
     * Tells whether an account dismissed a notice in a state.
     *
     * @param \WP_User $user  The account.
     * @param string   $key   The notice's key.
     * @param string   $state The current state of the notice.
     *
     * @return bool True if it was dismissed in exactly this state.
     */
    public static function dismissed(\WP_User $user, string $key, string $state): bool
    {
        return (self::dismissals($user)[$key] ?? null) === $state;
    }
    /**
     * Builds a notice.
     *
     * @param string $key   The notice's key.
     * @param string $type  `error`, `warning` or `info`.
     * @param string $text  The text with cause and remedy.
     * @param string $link  The address of the page that resolves it, or an empty string.
     * @param string $label The label of that link.
     * @param string $state The state a dismissal refers to, or an empty string if it cannot be
     *                      dismissed.
     *
     * @return array{key: string, type: string, text: string, link: string, label: string, state: string}
     *         The notice.
     */
    private static function notice(string $key, string $type, string $text, string $link, string $label, string $state = ''): array
    {
        return array('key' => $key, 'type' => $type, 'text' => $text, 'link' => $link, 'label' => $label, 'state' => $state);
    }
    /**
     * Writes a notice in the markup of the administration.
     *
     * After its way out the notice names the number of further urgent points, where there are any, as
     * a link to the start page; an account that cannot open the start page reads the number without
     * the link.
     *
     * @param array{key: string, type: string, text: string, link: string, label: string, state: string, more?: int} $notice The notice.
     */
    private static function write(array $notice): void
    {
        echo '<div class="notice notice-' . esc_attr($notice['type']) . ' tuurio-id-notice"><p><img class="tuurio-id-mark" src="' . esc_url(\TuurioId\WordPress\AdminPages::mark_url()) . '" width="16" height="16" alt="" style="vertical-align:text-bottom;margin-right:4px"> ' . esc_html($notice['text']);
        if ('' !== $notice['link']) {
            echo ' <a href="' . esc_url($notice['link']) . '">' . esc_html($notice['label']) . '</a>';
        }
        $more = $notice['more'] ?? 0;
        if ($more > 0 && current_user_can(\TuurioId\WordPress\AdminPages::capability(\TuurioId\WordPress\AdminPages::START))) {
            echo ' <a class="tuurio-id-notice-more" href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::START)) . '">' . esc_html(StartTexts::notice_more($more)) . '</a>';
        } elseif ($more > 0) {
            echo ' <span class="tuurio-id-notice-more">' . esc_html(StartTexts::notice_more($more)) . '</span>';
        }
        echo '</p>';
        if ('' !== $notice['state']) {
            Html::form('dismiss_notice', null, array(self::NOTICE_FIELD => $notice['key'], self::STATE_FIELD => $notice['state']));
            echo '<p>';
            Html::submit(StartTexts::dismiss());
            echo '</p></form>';
        }
        echo '</div>';
    }
    /**
     * Returns the dismissals of an account.
     *
     * @param \WP_User $user The account.
     *
     * @return array<string, string> Notice key mapped to the state it was dismissed in.
     */
    private static function dismissals(\WP_User $user): array
    {
        $stored = get_user_meta($user->ID, self::DISMISSED_META, \true);
        $found = array();
        if (is_array($stored)) {
            foreach ($stored as $key => $state) {
                if (is_string($key) && is_string($state)) {
                    $found[$key] = $state;
                }
            }
        }
        return $found;
    }
    /**
     * Returns the notice of the last request that was turned away past the sign-in service
     * (ANF-WP-214).
     *
     * Every administrator sees it, with the sentence of the diagnosis; the link to the diagnosis only
     * where the account may open it. It is dismissed per account and comes back with the next
     * incident. An incident whose plugin is already reported for its own second step (ANF-WP-210) has
     * no notice of its own.
     *
     * @param \WP_User $user     The signed-in account.
     * @param bool     $admin    Whether it administers the installation.
     * @param bool     $own_page True on a page of the plugin, where dismissed notices show as well.
     *
     * @return list<array{key: string, type: string, text: string, link: string, label: string, state: string}> The notice, or none.
     */
    private static function sessions_past(\WP_User $user, bool $admin, bool $own_page): array
    {
        if (!$admin && !user_can($user, \TuurioId\WordPress\Plugin::ADMIN_CAPABILITY)) {
            return array();
        }
        $last = \TuurioId\WordPress\SessionsPast::incidents()[0] ?? null;
        if (null === $last || !SessionsPastCheck::has_own_notice($last)) {
            return array();
        }
        $state = hash('sha256', self::SESSIONS_PAST . '|' . $last['at']);
        if (!$own_page && self::dismissed($user, self::SESSIONS_PAST, $state)) {
            return array();
        }
        $outcome = (new SessionsPastCheck(new CallbackOwners(WP_PLUGIN_DIR, WPMU_PLUGIN_DIR)))->run();
        return array(self::notice(self::SESSIONS_PAST, 'warning', \TuurioId\WordPress\HostDiagnosisTexts::sentence($outcome->messageKey, $outcome->values), $admin ? \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::DIAGNOSIS) : '', $admin ? \TuurioId\WordPress\Texts::text(UserMessage::DiagnosisMenu) : '', $own_page ? '' : $state));
    }
    /**
     * Returns the errors of the check of the lock of password sign-ins, where the binding has it.
     *
     * The notice says what the diagnosis says for the check ANF-WP-213, its cause and its next step
     * ({@see HostDiagnosisTexts::sentence()}), and disappears once the lock is back (ANF-WP-417).
     *
     * @return list<string> The sentence of the error, not escaped; empty while the lock is in place.
     */
    private static function lock_errors(): array
    {
        if (!class_exists(PasswordLockCheck::class)) {
            return array();
        }
        $outcome = (new PasswordLockCheck())->run();
        return DiagnosisStatus::Error === $outcome->status ? array(\TuurioId\WordPress\HostDiagnosisTexts::sentence($outcome->messageKey, $outcome->values)) : array();
    }
    // phpcs:enable
}
