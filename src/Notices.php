<?php

/**
 * The plugin's notices in the administration.
 *
 * Use cases UC-01, UC-08, UC-24 and UC-03. Requirements ANF-WP-417 (notices only for accounts with
 * backend access, naming occasion and remedy; outside the plugin's pages only if they disappear once
 * resolved or can be dismissed; notices on security states disappear only with the remedy; no
 * advertising), ANF-KERN-117 and 426 (setup not completed, no administrator connected, checklist
 * open), ANF-KERN-407 (emergency access open), ANF-KERN-505 (disruption of the sign-in), ANF-WP-213
 * (the plugin's lock of password sign-ins removed), ANF-KERN-634 (1) (the limits shown again until
 * confirmed) and ANF-KERN-143 (2) (Tuurio refuses `profile`, for every account with backend access).
 * On the plugin's own pages several notices stand together in one box "Needs your attention", each
 * with the word of its kind (ANF-KERN-612: never only a colour).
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
use TuurioId\Core\Settings\Api\SetupState;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Admin\AdminTexts;
use TuurioId\WordPress\Admin\DiagnosisScreen;
use TuurioId\WordPress\Admin\Forms;
use TuurioId\WordPress\Admin\Html;
use TuurioId\WordPress\Checks\CallbackOwners;
use TuurioId\WordPress\Checks\PasswordLockCheck;
use TuurioId\WordPress\Checks\SessionsPastCheck;
/**
 * Collects the notices that are due for the signed-in account and writes them.
 *
 * Every notice names its cause and the way out and links to the page that resolves it. Notices of a
 * security state (emergency access open, sign-in disrupted, lock of the password ways removed) and
 * the state of the setup cannot be dismissed and disappear once the state is resolved. The only
 * notice that can be dismissed, open points of the checklist, is dismissed per account and per state:
 * it comes back when the open points change. Notices outside the plugin's pages never contact Tuurio;
 * they use the neutral name of the sign-in service.
 *
 * Outside the plugin's pages every notice keeps a box of its own, as WordPress shows notices. On the
 * plugin's own pages two or more notices are gathered in one box below the head, errors first, so
 * that they do not stand as a row of boxes of the same weight; a single notice stays as it is. The
 * start page leaves out the notices its tiles already show (other plugins waiting for a decision, open
 * points of the checklist).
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
     * Key of the notice of open points of the checklist, the only one that can be dismissed.
     */
    public const HARDENING = 'hardening-open';
    /**
     * Key of the notice of a request that was turned away past the sign-in service (ANF-WP-214); it can
     * be dismissed per account and comes back with the next incident.
     */
    public const SESSIONS_PAST = 'sessions-past';
    /**
     * The notices an account can dismiss.
     */
    private const DISMISSIBLE = array(self::HARDENING, self::SESSIONS_PAST);
    /**
     * The notices the start page leaves out, because its tiles show the same open items
     * (ANF-KERN-638 (b)).
     */
    private const ON_START_PAGE_AS_TILE = array('plugin-decision', self::HARDENING);
    /**
     * The order of the kinds in the gathered box: the most urgent first.
     */
    private const ORDER = array('error' => 0, 'warning' => 1, 'info' => 2);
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
            if (self::HARDENING === $notice['key'] && \TuurioId\WordPress\AdminPages::on_setup_page()) {
                // The setup shows the open tasks itself: as the checklist, and at its end as the next step.
                continue;
            }
            if (in_array($notice['key'], self::ON_START_PAGE_AS_TILE, \true) && self::on_start_page()) {
                continue;
            }
            if (self::leads_here($notice['link'])) {
                // The page the notice leads to shows the matter itself; it does not point to itself.
                continue;
            }
            $shown[] = $notice;
        }
        self::write_all($shown, \TuurioId\WordPress\AdminPages::on_own_page());
    }
    /**
     * Writes the notices: on the plugin's own pages two or more together in one box, elsewhere each
     * in a box of its own.
     *
     * A notice that can be dismissed keeps its own box with its form; on the plugin's own pages no
     * notice carries one ({@see self::due()}), so there they all go into the box.
     *
     * @param list<array{key: string, type: string, text: string, link: string, label: string, state: string}> $notices  The notices.
     * @param bool                                                                                             $own_page True on a page of the plugin.
     */
    public static function write_all(array $notices, bool $own_page): void
    {
        $gathered = array();
        foreach ($notices as $notice) {
            if ($own_page && '' === $notice['state']) {
                $gathered[] = $notice;
            } else {
                self::write($notice);
            }
        }
        if (count($gathered) > 1) {
            self::write_gathered($gathered);
        } elseif (array() !== $gathered) {
            self::write($gathered[0]);
        }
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
        global $plugin_page;
        if ('' === $link || !is_string($plugin_page) || '' === $plugin_page) {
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
        global $plugin_page;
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
        $service = \TuurioId\WordPress\Texts::text(UserMessage::ServiceNeutral);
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
                $notices[] = self::notice('second-step-lock', 'error', $sentence, $admin ? \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::DIAGNOSIS, DiagnosisScreen::TAB_PLUGINS) : '', $admin ? \TuurioId\WordPress\Texts::text(UserMessage::DiagnosisMenu) : '');
            }
        }
        if ($admin || user_can($user, \TuurioId\WordPress\Plugin::ADMIN_CAPABILITY)) {
            // Every administrator sees which plugin has a version that needs a decision and the day to
            // decide by; the notice cannot be dismissed and stays until that is settled (ANF-WP-216).
            foreach (\TuurioId\WordPress\OtherPlugins\VersionWatch::notices() as $sentence) {
                $notices[] = self::notice('plugin-version', 'warning', $sentence, $admin ? \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::DIAGNOSIS, DiagnosisScreen::TAB_PLUGINS) : '', $admin ? \TuurioId\WordPress\Texts::text(UserMessage::DiagnosisMenu) : '');
            }
        }
        if ($admin) {
            // Every administrator who can decide sees how many other plugins wait for a decision; the
            // notice cannot be dismissed and goes with the decision (ANF-WP-217, ANF-WP-417).
            $open = count(\TuurioId\WordPress\OtherPlugins\Decisions::open());
            if ($open > 0) {
                $notices[] = self::notice('plugin-decision', 'warning', AdminTexts::other_plugins_open($open), \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::OTHER_PLUGINS), AdminTexts::diagnosis_tab('plugins'));
            }
        }
        $unlinked = $admin ? self::administrator_not_linked($core) : null;
        if (null !== $unlinked) {
            $notices[] = $unlinked;
        }
        if ($admin && SetupState::Connected === $core->setup->state() && null !== $core->four_eyes->notice()) {
            // The four-eyes approval switched itself off because no other account can approve; the
            // warning stays until an administrator switches it on again (ANF-KERN-425).
            $notices[] = self::notice('four-eyes-off', 'warning', Html::say(UserMessage::FourEyesSwitchedOff, $service), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'security'), AdminTexts::tab_security());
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
                    $dismissible = UserMessage::DiagnosisHardeningOpen === $check->message;
                    $state = $dismissible ? self::hardening_state($core) : '';
                    if (UserMessage::DiagnosisAdminLongUnseen === $check->message) {
                        // A connected administrator has not signed in for long: a hint with the way to the
                        // list that shows which one; nothing is wrong with the connection (ANF-KERN-426 (d)).
                        $notices[] = self::notice('administrator-unseen', 'warning', Html::say($check->message, $service, $check->values), \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::LINKS), AdminTexts::links_menu());
                    } elseif ($own_page || !$dismissible || !self::dismissed($user, self::HARDENING, $state)) {
                        $notices[] = self::notice($dismissible ? self::HARDENING : 'admin-connection', $dismissible ? 'warning' : 'error', Html::say($check->message, $service, $check->values), \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'my-account'), \TuurioId\WordPress\Texts::text(UserMessage::SettingsTabMyAccount), $dismissible && !$own_page ? $state : '');
                    }
                } elseif ($own_page && array() !== $core->residual_risks->pending()) {
                    $notices[] = self::notice('limits', 'warning', AdminTexts::limits_pending(), \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::LIMITS), \TuurioId\WordPress\Texts::text(UserMessage::RisksHeading));
                }
            }
        }
        return $notices;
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
        global $pagenow;
        if (!in_array($pagenow, array('users.php', 'user-new.php', 'user-edit.php'), \true) || SetupState::Connected !== $core->setup->state() || $core->links->isInitialSetup()) {
            return null;
        }
        if (array() === $core->further->notLinked()) {
            return null;
        }
        return self::notice('administrator-not-linked', 'info', AdminTexts::further_admin('users_hint', \TuurioId\WordPress\Texts::text(UserMessage::ServiceNeutral)), \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::LINKS), AdminTexts::links_menu());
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
     * Returns the state of the notice of open points: which points are open since which reopening.
     *
     * @param CoreServices $core The core's services.
     *
     * @return string The state as 64 hexadecimal digits; it changes when the open points change.
     */
    public static function hardening_state(\TuurioId\WordPress\CoreServices $core): string
    {
        return hash('sha256', implode(',', array_map(static fn($item): string => $item->value, $core->hardening->openItems())));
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
     * @param array{key: string, type: string, text: string, link: string, label: string, state: string} $notice The notice.
     */
    private static function write(array $notice): void
    {
        echo '<div class="notice notice-' . esc_attr($notice['type']) . ' tuurio-id-notice"><p><img class="tuurio-id-mark" src="' . esc_url(\TuurioId\WordPress\AdminPages::mark_url()) . '" width="16" height="16" alt="" style="vertical-align:text-bottom;margin-right:4px"> ' . esc_html($notice['text']);
        if ('' !== $notice['link']) {
            echo ' <a href="' . esc_url($notice['link']) . '">' . esc_html($notice['label']) . '</a>';
        }
        echo '</p>';
        if ('' !== $notice['state']) {
            Html::form('dismiss_notice', null, array(self::NOTICE_FIELD => $notice['key'], self::STATE_FIELD => $notice['state']));
            echo '<p>';
            Html::submit(AdminTexts::dismiss());
            echo '</p></form>';
        }
        echo '</div>';
    }
    /**
     * Writes several notices in one box: a heading with their number, then one line per notice with
     * the word of its kind, its sentence and its way out, errors first.
     *
     * The heading is the summary of a disclosure: a click or the keyboard folds the lines away, so
     * that an administrator who knows them can work on the page; the heading with the number stays.
     * The browser keeps the folding for the session only, and a change of the lines opens the box
     * again. Nothing is dismissed: the notices stay until their cause is resolved (ANF-WP-417).
     *
     * The box takes the kind of its most urgent notice, so WordPress and the plugin's stylesheet show
     * it in that colour; the word in each line says the kind, so it is never only a colour
     * (ANF-KERN-612). Each line keeps cause and remedy (ANF-WP-417).
     *
     * @param list<array{key: string, type: string, text: string, link: string, label: string, state: string}> $notices The notices, at least two.
     */
    private static function write_gathered(array $notices): void
    {
        usort($notices, static fn(array $a, array $b): int => (self::ORDER[$a['type']] ?? 2) <=> (self::ORDER[$b['type']] ?? 2));
        // The heading folds the lines away and back; the box stays, with its number, and opens
        // again when its lines change (assets/admin.js). Without the script it stays open.
        echo '<div class="notice notice-' . esc_attr($notices[0]['type']) . ' tuurio-id-notice tuurio-id-attention"><details open data-tuurio-id-attention><summary><h2><img class="tuurio-id-mark" src="' . esc_url(\TuurioId\WordPress\AdminPages::mark_url()) . '" width="16" height="16" alt="" style="vertical-align:text-bottom;margin-right:4px"> ' . esc_html(AdminTexts::attention('heading', count($notices))) . '</h2></summary><ul>';
        foreach ($notices as $notice) {
            echo '<li class="tuurio-id-attention-' . esc_attr($notice['type']) . '"><strong>' . esc_html(AdminTexts::attention($notice['type'])) . '</strong> ' . esc_html($notice['text']);
            if ('' !== $notice['link']) {
                echo ' <a href="' . esc_url($notice['link']) . '">' . esc_html($notice['label']) . '</a>';
            }
            echo '</li>';
        }
        echo '</ul></details></div>';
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
