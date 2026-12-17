<?php

/**
 * The forms of the plugin's pages in the administration, received at `admin-post.php`.
 *
 * Use cases UC-01 (guided way, limits at the end), UC-02 and UC-07 (settings, file), UC-03
 * (diagnosis, test sign-in, test e-mail, reports), UC-05 (switching off), UC-06 (tenant change),
 * UC-01 F8 (the change to a new client of the same tenant,
 * ANF-KERN-749), UC-08 and UC-24 (own account, checklist, new link after the emergency access), UC-20 to UC-22
 * (waiting room, links) and UC-25 (four-eyes requests). Requirements ANF-WP-106 (only administrators;
 * in a network the installation only super administrators; every change checked with a nonce),
 * ANF-WP-402 (every form carries a nonce of WordPress), ANF-KERN-429 (and the core's protection
 * value), ANF-KERN-615 (only the core writes), ANF-KERN-622 (the test sign-in only from a form `POST`
 * with a protection value) and ANF-KERN-624 to 626 (the reports as downloads).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Diagnostics\Api\ExtensionNotices;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Settings\Api\SettingsEditor;
use TuurioId\Core\Shared\Api\DownloadFile;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\AdminPages;
use TuurioId\WordPress\Checks\PasswordLockOverriddenCheck;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\Notices;
use TuurioId\WordPress\RemovePluginOperation;
use TuurioId\WordPress\Plugin;
use TuurioId\WordPress\PluginLifecycle;
use TuurioId\WordPress\Request;
use TuurioId\WordPress\Response;
use TuurioId\WordPress\SecondStepLock;
use TuurioId\WordPress\SettingsScreen;
use TuurioId\WordPress\OtherPlugins\Decisions;
use TuurioId\WordPress\OtherPlugins\TabsSeen;
use TuurioId\WordPress\SetupScreen;
/**
 * Checks the nonce and the capability of a form and hands it to the core.
 *
 * WordPress checks its nonce first and refuses the form with its own page if the nonce is missing or
 * not this account's; then the capability of the page the form belongs to is checked. The core checks
 * its protection value and the rights of the acting account, writes what the form changes and
 * answers with a redirect; the binding writes nothing itself. Where the core leaves the check of the
 * protection value to the binding (the new link after the emergency access, the test sign-in, the test
 * e-mail, the downloads), {@see self::redeem()} checks a value the binding issued with the core's
 * {@see FormTokens}. The dismissal of a notice carries only the nonce: notices are written after the
 * headers, so no cookie of a protection value can be set there, and it changes only what its own
 * account sees.
 */
final class Forms
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    /**
     * Prefix of the actions of `admin-post.php` and of the nonces; the form's name follows it.
     */
    public const ACTION_PREFIX = 'tuurio_id_admin_';
    /**
     * Purpose prefix of the protection values the binding issues and checks itself.
     */
    public const PURPOSE_PREFIX = 'wp_admin_';
    /**
     * Largest body of a form the binding reads itself.
     */
    private const MAX_BODY_BYTES = 4096;
    /**
     * Largest settings file taken over (the core reads at most 64 KiB per form).
     */
    private const MAX_FILE_BYTES = 60000;
    /**
     * Each form mapped to the page whose capability it needs.
     */
    public const FORMS = array('guided_start' => AdminPages::SETUP, 'guided_proceed' => AdminPages::SETUP, 'guided_cancel' => AdminPages::SETUP, 'renewal_start' => AdminPages::SETTINGS, 'renewal_proceed' => AdminPages::SETTINGS, 'renewal_cancel' => AdminPages::SETTINGS, 'update_note_done' => AdminPages::SETTINGS, 'risks_confirm' => AdminPages::LIMITS, 'settings_save' => AdminPages::SETTINGS, 'entries_save' => AdminPages::SETTINGS, 'settings_import' => AdminPages::SETTINGS, 'settings_export' => AdminPages::SETTINGS, 'own_link_start' => AdminPages::SETTINGS, 'own_link_confirm' => AdminPages::SETTINGS, 'hardening_tick' => AdminPages::SETTINGS, 'administer_alone' => AdminPages::SETTINGS, 'emergency_relink' => AdminPages::SETTINGS, 'tenant_change' => AdminPages::SETTINGS, 'other_plugin_choose' => AdminPages::OTHER_PLUGINS, 'waiting_decide' => AdminPages::WAITING, 'waiting_reject_many' => AdminPages::WAITING, 'waiting_revoke' => AdminPages::WAITING, 'unlink' => AdminPages::LINKS, 'address_confirm' => AdminPages::LINKS, 'orphan_remove' => AdminPages::LINKS, 'test_sign_in' => AdminPages::DIAGNOSIS, 'test_mail' => AdminPages::DIAGNOSIS, 'download_support' => AdminPages::DIAGNOSIS, 'download_audit' => AdminPages::DIAGNOSIS, 'download_handover' => AdminPages::DIAGNOSIS, 'incident_seen' => AdminPages::OTHER_PLUGINS, 'four_eyes_decide' => AdminPages::APPROVALS, 'switch_off' => AdminPages::SWITCH_OFF, 'unlock_account' => AdminPages::SWITCH_OFF, 'dismiss_notice' => '');
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Registers the forms at `admin-post.php`; only signed-in accounts reach them.
     */
    public static function register(): void
    {
        foreach (array_keys(self::FORMS) as $form) {
            add_action('admin_post_' . self::ACTION_PREFIX . $form, array(self::class, 'respond'));
        }
    }
    /**
     * Receives the form of the current action and sends the answer.
     */
    public static function respond(): void
    {
        $action = current_action();
        $form = is_string($action) ? substr($action, strlen('admin_post_' . self::ACTION_PREFIX)) : '';
        $core = CoreServices::instance();
        $request = null;
        try {
            $request = self::request($form);
            $response = self::handle($core, $form, $request);
        } catch (\Throwable $failure) {
            // An unexpected failure ends on the page and tab the form returns to after success, with a
            // message and a log entry, never on WordPress's page of a critical error (ANF-KERN-502).
            $response = \TuurioId\WordPress\Admin\FormFailure::answer($core, $form, self::back($form, $request), $failure);
        }
        self::send($response);
    }
    /**
     * Checks nonce and capability of a form and hands it to the core.
     *
     * @param CoreServices           $core    The core's services.
     * @param string                 $form    One of the keys of {@see self::FORMS}.
     * @param ServerRequestInterface $request The form as sent.
     *
     * @return ResponseInterface The core's answer: a redirect, or a file to download; after a removal
     *                           approved on this request the redirect to its final notice.
     *
     * @throws \InvalidArgumentException If the form is none of the plugin's.
     */
    public static function handle(CoreServices $core, string $form, ServerRequestInterface $request): ResponseInterface
    {
        if (!array_key_exists($form, self::FORMS)) {
            throw new \InvalidArgumentException('Not a form of the plugin');
        }
        check_admin_referer(self::ACTION_PREFIX . $form);
        $page = self::FORMS[$form];
        if ('' === $page) {
            return Notices::dismiss($core, $request);
        }
        if (!current_user_can(AdminPages::capability($page))) {
            wp_die(esc_html(\TuurioId\WordPress\Admin\CheckTexts::not_allowed()), 403);
        }
        if (in_array($form, array('guided_start', 'guided_proceed'), \true) && (new SecondStepLock())->blocked()) {
            // No website is connected while another plugin has a second step of its own on; the notice on
            // the setup names the plugin and its switch (ANF-WP-210).
            return $core->responses->redirect(AdminPages::url(AdminPages::SETUP));
        }
        if (in_array($form, array('renewal_start', 'renewal_proceed'), \true) && (new SecondStepLock())->blocked()) {
            // Nor does a connected website change to a new client then: its probe sign-in is a sign-in
            // (ANF-WP-210, ANF-KERN-749 (e)).
            return $core->responses->redirect(\TuurioId\WordPress\Admin\ConnectionTab::renewal_page());
        }
        $response = match ($form) {
            'guided_start' => $core->guided_setup->start($request, self::back($form)),
            'guided_proceed' => $core->guided_setup->proceed($request, self::back($form)),
            'guided_cancel' => $core->guided_setup->cancel($request, self::back($form)),
            // The change to a new client goes through the guided way of the core and leads back to the tab
            // of the connection (ANF-KERN-749).
            'renewal_start' => $core->guided_setup->start($request, self::back($form)),
            'renewal_proceed' => $core->guided_setup->proceed($request, self::back($form)),
            'renewal_cancel' => $core->guided_setup->cancel($request, self::back($form)),
            'update_note_done' => self::update_note_done($core, $request),
            'risks_confirm' => self::confirm_risks($core, $request),
            'settings_save' => $core->settings_editor->save($request, self::back($form)),
            // The entry points of another plugin, saved in its tab on the page "Other plugins" (ANF-WP-516 (a)).
            'entries_save' => self::entries_saved($core->settings_editor->save($request, self::back($form))),
            'settings_import' => $core->settings_editor->import($request, self::back($form)),
            'settings_export' => self::download($core, $request, $form, self::back($form), static fn(): ?DownloadFile => $core->settings_editor->export()),
            'own_link_start' => $core->own_admin_link->start($request, self::back($form)),
            'own_link_confirm' => $core->own_admin_link->confirm($request, self::back($form)),
            'hardening_tick' => self::with_message($core, self::back($form), $core->hardening->tick($request) ? null : UserMessage::SetupExpired),
            // "I administer alone": the core checks the form's protection value, the right and that no further
            // administrator is connected; a refusal gets the message of an expired form (ANF-KERN-426 (d)).
            'administer_alone' => self::with_message($core, self::back($form), $core->further->confirmAlone($request) ? null : UserMessage::SetupExpired),
            'emergency_relink' => null === self::redeem($core, $request, $form) ? self::with_message($core, self::back($form), UserMessage::SetupExpired) : $core->own_admin_link->startRelink($request, self::back($form)),
            'tenant_change' => $core->accounts->tenantChange->start($request, self::back($form)),
            'other_plugin_choose' => self::other_plugin($core, $request),
            'waiting_decide' => $core->accounts->waitingRoom->decide($request, AdminPages::url(AdminPages::WAITING)),
            'waiting_reject_many' => self::with_message($core, AdminPages::url(AdminPages::WAITING), $core->accounts->waitingRoom->rejectMany($request)),
            'waiting_revoke' => self::with_message($core, AdminPages::url(AdminPages::WAITING), $core->accounts->waitingRoom->revokeRefusal($request)),
            'unlink' => $core->accounts->unlinking->unlink($request, AdminPages::url(AdminPages::LINKS)),
            'address_confirm' => self::with_message($core, AdminPages::url(AdminPages::LINKS), $core->accounts->unlinking->confirmAddress($request)),
            'orphan_remove' => self::with_message($core, AdminPages::url(AdminPages::LINKS), $core->accounts->overview->removeOrphan($request)),
            'test_sign_in' => self::test_sign_in($core, $request),
            'test_mail' => self::test_mail($core, $request),
            'download_support' => self::download($core, $request, $form, AdminPages::url(AdminPages::DIAGNOSIS), static fn(): ?DownloadFile => $core->support_report->build()),
            'download_audit' => self::download($core, $request, $form, AdminPages::url(AdminPages::DIAGNOSIS), static fn(): ?DownloadFile => $core->audit_report->file()),
            'download_handover' => self::download($core, $request, $form, AdminPages::url(AdminPages::DIAGNOSIS), static fn(): ?DownloadFile => $core->handover->build()),
            'incident_seen' => self::incident_seen($core, $request),
            'four_eyes_decide' => $core->four_eyes->decide($request, AdminPages::url(AdminPages::APPROVALS)),
            'switch_off' => self::switch_off($core, $request),
            'unlock_account' => $core->switch_off->unlock($request, AdminPages::url(AdminPages::SWITCH_OFF)),
            // A form of the list without its own branch does nothing, above all it unlocks no account.
            default => throw new \InvalidArgumentException('Not a form of the plugin'),
        };
        // A removal approved on this request, by the four-eyes approval, leads to its final notice (ANF-KERN-629 (3)).
        return RemovePluginOperation::lead_to_outcome($core, $response);
    }
    /**
     * Confirms the note after the update about the entry points of WordPress (ANF-KERN-607 "Update",
     * ANF-KERN-638 (b)).
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The form as sent.
     *
     * @return ResponseInterface The redirect to the tab "New accounts"; with the message of an expired
     *                           form if the protection value does not hold.
     *
     * @throws \RuntimeException If the settings cannot be written.
     */
    private static function update_note_done(CoreServices $core, ServerRequestInterface $request): ResponseInterface
    {
        $back = self::back('update_note_done');
        if (null === self::redeem($core, $request, 'update_note_done')) {
            return self::with_message($core, $back, UserMessage::SetupExpired);
        }
        $core->system_entries->done();
        return $core->responses->redirect($back);
    }
    /**
     * Issues a protection value the binding checks itself, bound to the current session.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request of the page.
     * @param string                 $form    One of the keys of {@see self::FORMS}.
     *
     * @return FormToken|null The value, or null without a session.
     */
    public static function issue(CoreServices $core, ServerRequestInterface $request, string $form): ?FormToken
    {
        $session = $core->parts->sessions->current();
        return null === $session ? null : $core->form_tokens->issue($request, self::PURPOSE_PREFIX . $form, $session->id, 1800);
    }
    /**
     * Checks a protection value the binding issued with {@see self::issue()}.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The form as sent.
     * @param string                 $form    One of the keys of {@see self::FORMS}.
     *
     * @return string|null The session the value was issued for, or null if it is missing, used,
     *                     expired, from another browser or another session.
     */
    public static function redeem(CoreServices $core, ServerRequestInterface $request, string $form): ?string
    {
        try {
            $fields = FormFields::fromPost($request, array(FormTokens::FIELD), self::MAX_BODY_BYTES);
        } catch (InvalidInput) {
            return null;
        }
        $issued = $core->form_tokens->redeem($request, self::PURPOSE_PREFIX . $form, $fields[FormTokens::FIELD] ?? '');
        $session = $core->parts->sessions->current();
        return null !== $issued && null !== $session && hash_equals($issued, $session->id) ? $issued : null;
    }
    /**
     * Sends an answer and ends the request: status, headers and, for a file, its content.
     *
     * The answers are the core's redirects to pages of this website and its files; they are sent
     * without `wp_redirect()`, whose filters let other plugins change the target. They go out through
     * {@see Response::send()}, the one sender of the plugin's answers, so their cookies are handled
     * like those of every other answer ({@see Response::merge_cookies()}, ANF-WP-305).
     *
     * @param ResponseInterface $response The answer.
     */
    public static function send(ResponseInterface $response): never
    {
        Response::send($response);
    }
    /**
     * Builds the request of the current form.
     *
     * The settings file arrives as an upload; the core reads a form-encoded body, so its text and the
     * protection value are handed on as one.
     *
     * @param string $form One of the keys of {@see self::FORMS}.
     *
     * @return ServerRequestInterface The request.
     */
    private static function request(string $form): ServerRequestInterface
    {
        $uri = admin_url('admin-post.php');
        if ('waiting_reject_many' === $form) {
            return self::reject_many_request($uri);
        }
        if ('settings_import' !== $form) {
            return Request::from_globals($uri);
        }
        // The nonce is checked here before the upload is read, and once more in handle().
        check_admin_referer(self::ACTION_PREFIX . $form);
        // The value is base64url text, which the cleaning leaves as it is; the core then checks it exactly.
        $token = isset($_POST[FormTokens::FIELD]) && is_string($_POST[FormTokens::FIELD]) ? sanitize_text_field(wp_unslash($_POST[FormTokens::FIELD])) : '';
        $text = '';
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The place PHP itself gave the upload, used only if is_uploaded_file() confirms it; the file's text is checked by the core, which takes only settings of its catalog.
        $file = $_FILES[SettingsEditor::FILE_FIELD] ?? null;
        if (is_array($file) && isset($file['tmp_name'], $file['size']) && is_string($file['tmp_name']) && is_uploaded_file($file['tmp_name']) && (int) $file['size'] <= self::MAX_FILE_BYTES) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local uploaded file.
            $text = (string) file_get_contents($file['tmp_name']);
        }
        $cookies = Request::from_globals($uri)->getCookieParams();
        return Request::build('POST', $uri, 'application/x-www-form-urlencoded', $cookies, http_build_query(array(FormTokens::FIELD => $token, SettingsEditor::FILE_FIELD => $text), '', '&'));
    }
    /**
     * Builds the request of the form that rejects several entries of the waiting room.
     *
     * The page offers one tick box per entry; the core reads the chosen keys as one field, separated
     * by commas (UC-20 F5). Only keys of the core's form (64 hexadecimal characters) are handed on.
     *
     * @param string $uri The address of `admin-post.php`.
     *
     * @return ServerRequestInterface The request.
     */
    public static function reject_many_request(string $uri): ServerRequestInterface
    {
        check_admin_referer(self::ACTION_PREFIX . 'waiting_reject_many');
        // The value is base64url text, which the cleaning leaves as it is; the core then checks it exactly.
        $token = isset($_POST[FormTokens::FIELD]) && is_string($_POST[FormTokens::FIELD]) ? sanitize_text_field(wp_unslash($_POST[FormTokens::FIELD])) : '';
        $keys = array();
        // A key is hexadecimal text, which the cleaning leaves as it is; a value is kept only if it is a key of the core's form.
        $chosen = isset($_POST[\TuurioId\WordPress\Admin\WaitingRoomScreen::CHOSEN_FIELD]) ? map_deep(wp_unslash($_POST[\TuurioId\WordPress\Admin\WaitingRoomScreen::CHOSEN_FIELD]), 'sanitize_text_field') : array();
        foreach (is_array($chosen) ? $chosen : array() as $key) {
            if (is_string($key) && 1 === preg_match('/^[0-9a-f]{64}$/D', $key)) {
                $keys[] = $key;
            }
        }
        return Request::build('POST', $uri, 'application/x-www-form-urlencoded', Request::from_globals($uri)->getCookieParams(), http_build_query(array(FormTokens::FIELD => $token, \TuurioId\WordPress\Admin\WaitingRoomScreen::ENTRIES_FIELD => implode(',', $keys)), '', '&'));
    }
    /**
     * Records that the tab of another plugin was saved once, so that it no longer says "Please have a
     * look once" (ANF-WP-211), and passes the answer of the save on unchanged.
     *
     * @param ResponseInterface $response The answer of the save.
     *
     * @return ResponseInterface The same answer.
     */
    private static function entries_saved(ResponseInterface $response): ResponseInterface
    {
        TabsSeen::mark(\TuurioId\WordPress\Admin\Html::requested_text(\TuurioId\WordPress\Admin\OtherPluginsScreen::PLUGIN_PARAMETER));
        return $response;
    }
    /**
     * Returns the page and tab a form returns to, after success and after an unexpected failure alike.
     *
     * The one definition of the way back per form (ANF-WP-516 (a), ANF-KERN-502): a form of a tab leads
     * back to that tab, the entry points of another plugin and a decision about one to its tab on the
     * page "Other plugins", and every other form to its page.
     *
     * @param string                      $form    One of the keys of {@see self::FORMS}.
     * @param ServerRequestInterface|null $request The form as sent, where it names the plugin of a
     *                                             decision; null if it could not be read.
     *
     * @return string The address on this website.
     */
    private static function back(string $form, ?ServerRequestInterface $request = null): string
    {
        $tab = self::tab();
        return match ($form) {
            'guided_start', 'guided_proceed', 'guided_cancel' => AdminPages::url(AdminPages::SETUP, SetupScreen::STEP_GUIDED),
            'renewal_start', 'renewal_proceed', 'renewal_cancel' => \TuurioId\WordPress\Admin\ConnectionTab::renewal_page(),
            'update_note_done' => AdminPages::tab(AdminPages::SETTINGS, SettingsScreen::NEW_ACCOUNTS),
            'settings_save' => AdminPages::tab(AdminPages::SETTINGS, $tab, self::area_args()),
            'entries_save' => AdminPages::url(AdminPages::OTHER_PLUGINS, '', array_merge(self::area_args(), array(\TuurioId\WordPress\Admin\OtherPluginsScreen::PLUGIN_PARAMETER => \TuurioId\WordPress\Admin\Html::requested_text(\TuurioId\WordPress\Admin\OtherPluginsScreen::PLUGIN_PARAMETER)))),
            'settings_import', 'settings_export' => AdminPages::tab(AdminPages::SETTINGS, 'connection'),
            'own_link_start', 'own_link_confirm', 'hardening_tick', 'administer_alone', 'emergency_relink' => self::own_account_page($tab),
            'tenant_change' => AdminPages::tab(AdminPages::SETTINGS, 'tenant-change'),
            'other_plugin_choose' => AdminPages::url(AdminPages::OTHER_PLUGINS, '', array_filter(array(\TuurioId\WordPress\Admin\OtherPluginsScreen::PLUGIN_PARAMETER => self::chosen_plugin($request)))),
            default => '' === (self::FORMS[$form] ?? '') ? admin_url() : AdminPages::url(self::FORMS[$form]),
        };
    }
    /**
     * Returns the plugin a decision about another plugin names.
     *
     * @param ServerRequestInterface|null $request The form as sent, or null if it could not be read.
     *
     * @return string The identifier of the plugin, or an empty string.
     */
    private static function chosen_plugin(?ServerRequestInterface $request): string
    {
        if (null === $request) {
            return '';
        }
        try {
            return sanitize_text_field(FormFields::fromPost($request, array(ExtensionNotices::ID_FIELD), self::MAX_BODY_BYTES)[ExtensionNotices::ID_FIELD] ?? '');
        } catch (InvalidInput) {
            return '';
        }
    }
    /**
     * Returns the tab the form's address names, if it is one of the plugin's.
     *
     * @return string The tab's key, or an empty string.
     */
    private static function tab(): string
    {
        $tab = \TuurioId\WordPress\Admin\Html::requested(AdminPages::TAB_PARAMETER);
        return in_array($tab, array('connection', 'my-account', SettingsScreen::NEW_ACCOUNTS, SettingsScreen::HELP_MAILS, 'security', 'tenant-change', SetupScreen::STEP_OWN_ACCOUNT), \true) ? $tab : '';
    }
    /**
     * Returns the area the form's address names, for the answer of the settings of an area.
     *
     * @return array<string, string> The value of the address, or none.
     */
    private static function area_args(): array
    {
        $area = \TuurioId\WordPress\Admin\Html::requested_text(SettingsScreen::AREA_PARAMETER);
        return '' === $area ? array() : array(SettingsScreen::AREA_PARAMETER => $area);
    }
    /**
     * Returns the page of the own account a form leads back to: the step of the setup on the own
     * account if it stood there, otherwise the tab "Your access" of the settings.
     *
     * @param string $tab The tab the form's address names.
     *
     * @return string The address.
     */
    private static function own_account_page(string $tab): string
    {
        return SetupScreen::STEP_OWN_ACCOUNT === $tab ? AdminPages::url(AdminPages::SETUP, $tab) : AdminPages::tab(AdminPages::SETTINGS, 'my-account');
    }
    /**
     * Keeps the decision of an administrator about another plugin and leads back to its page
     * (ANF-WP-217); a decision the core refused is marked in the address.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The form as sent.
     *
     * @return ResponseInterface The redirect to the page of the plugin the form named.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    private static function other_plugin(CoreServices $core, ServerRequestInterface $request): ResponseInterface
    {
        $kept = Decisions::choose($request);
        $args = array_filter(array(\TuurioId\WordPress\Admin\OtherPluginsScreen::PLUGIN_PARAMETER => self::chosen_plugin($request), \TuurioId\WordPress\Admin\OtherPluginsScreen::REFUSED_PARAMETER => $kept ? '' : '1'), static fn(string $value): bool => '' !== $value);
        return $core->responses->redirect(AdminPages::url(AdminPages::OTHER_PLUGINS, '', $args));
    }
    /**
     * Builds the redirect to a page, with a message or without.
     *
     * @param CoreServices     $core    The core's services.
     * @param string           $page    The address of the page.
     * @param UserMessage|null $message The message, or null.
     *
     * @return ResponseInterface The redirect.
     */
    private static function with_message(CoreServices $core, string $page, ?UserMessage $message): ResponseInterface
    {
        return null === $message ? $core->responses->redirect($page) : $core->responses->withMessage($page, $message);
    }
    /**
     * Locks the accounts chosen on the page before switching off, and remembers that the page chose
     * (ANF-KERN-628 (1), (2), UC-05 steps 1, 2 and 4).
     *
     * Only when the core locked as chosen and leads on to WordPress's deactivation, the choice of the
     * acting administrator is remembered for the deactivation that follows
     * ({@see PluginLifecycle::remember_page_choice()}); without it the deactivation would lock the whole
     * list again and override the accounts the administrator chose to keep.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The form as sent.
     *
     * @return ResponseInterface The redirect to the deactivation, or to the page with a message.
     */
    private static function switch_off(CoreServices $core, ServerRequestInterface $request): ResponseInterface
    {
        $continue = \TuurioId\WordPress\Admin\SwitchOffScreen::deactivation_url();
        $response = $core->switch_off->switchOff($request, AdminPages::url(AdminPages::SWITCH_OFF), $continue);
        if ($response->getHeaderLine('Location') === $continue) {
            PluginLifecycle::remember_page_choice($core->parts->short_lived, get_current_user_id());
        }
        return $response;
    }
    /**
     * Confirms the limits on their own page; the confirmation is voluntary and no step of the setup
     * waits for it (ANF-KERN-634 (1)).
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The form as sent.
     *
     * @return ResponseInterface The redirect back to the page of the limits.
     */
    private static function confirm_risks(CoreServices $core, ServerRequestInterface $request): ResponseInterface
    {
        $confirmed = $core->residual_risks->confirm($request);
        return self::with_message($core, AdminPages::url(AdminPages::LIMITS), $confirmed ? null : UserMessage::SetupExpired);
    }
    /**
     * Starts the test sign-in after checking the protection value (ANF-KERN-622).
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The form as sent.
     *
     * @return ResponseInterface The redirect to Tuurio, or back to the diagnosis.
     */
    private static function test_sign_in(CoreServices $core, ServerRequestInterface $request): ResponseInterface
    {
        $page = AdminPages::url(AdminPages::DIAGNOSIS);
        $response = null === self::redeem($core, $request, 'test_sign_in') ? null : $core->test_sign_in->start($request, $page);
        return $response ?? $core->responses->withMessage($page, UserMessage::SetupExpired);
    }
    /**
     * Sends the test e-mail after checking the protection value (D13).
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The form as sent.
     *
     * @return ResponseInterface The redirect to the diagnosis with the result.
     */
    private static function test_mail(CoreServices $core, ServerRequestInterface $request): ResponseInterface
    {
        $page = AdminPages::url(AdminPages::DIAGNOSIS);
        $result = null === self::redeem($core, $request, 'test_mail') ? null : $core->test_mail->send();
        return $core->responses->withMessage($page, null === $result ? UserMessage::SetupExpired : $result->message ?? UserMessage::DiagnosisTestMailFailed);
    }
    /**
     * Marks the last case of a sign-in let through against the lock as seen, after checking the
     * protection value (ANF-WP-213, ANF-KERN-638 (a)).
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The form as sent.
     *
     * @return ResponseInterface The redirect to the page "Other plugins", where the check stands.
     */
    private static function incident_seen(CoreServices $core, ServerRequestInterface $request): ResponseInterface
    {
        $page = AdminPages::url(AdminPages::OTHER_PLUGINS);
        if (null === self::redeem($core, $request, 'incident_seen')) {
            return $core->responses->withMessage($page, UserMessage::SetupExpired);
        }
        try {
            $fields = FormFields::fromPost($request, array(PasswordLockOverriddenCheck::SEEN_FIELD), self::MAX_BODY_BYTES);
        } catch (InvalidInput) {
            $fields = array();
        }
        $shown = $fields[PasswordLockOverriddenCheck::SEEN_FIELD] ?? '';
        PasswordLockOverriddenCheck::mark_seen($shown);
        return $core->responses->redirect($page);
    }
    /**
     * Hands out a file after checking the protection value.
     *
     * @param CoreServices              $core    The core's services.
     * @param ServerRequestInterface    $request The form as sent.
     * @param string                    $form    The form's key.
     * @param string                    $page    The page to lead back to if nothing is handed out.
     * @param callable(): ?DownloadFile $build   Builds the file; null if the account may not have it.
     *
     * @return ResponseInterface The file, or the redirect to the page.
     */
    private static function download(CoreServices $core, ServerRequestInterface $request, string $form, string $page, callable $build): ResponseInterface
    {
        if (null === self::redeem($core, $request, $form)) {
            return $core->responses->withMessage($page, UserMessage::SetupExpired);
        }
        try {
            $file = $build();
        } catch (\RuntimeException) {
            $file = null;
        }
        return null === $file ? $core->responses->withMessage($page, UserMessage::DiagnosisCheckFailed) : $file->toResponse($core->psr17, $core->psr17);
    }
    /**
     * Tells whether the acting account administers the whole installation (ANF-WP-106).
     *
     * @return bool True on a single site with `manage_options`, in a network for a super
     *              administrator.
     */
    public static function installation_admin(): bool
    {
        return current_user_can(is_multisite() ? AdminPages::NETWORK_CAPABILITY : Plugin::ADMIN_CAPABILITY);
    }
    // phpcs:enable
}
