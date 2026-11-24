<?php

/**
 * The plugin's own pages in the frontend and their dispatch.
 *
 * Use cases UC-11, UC-12, UC-13, UC-14, UC-24 and UC-25. Requirements:
 *
 * - ANF-WP-201 (fixed own addresses below the stored home address of the site: without pretty permalinks,
 *   without "login" or "admin", unchanged by language prefixes)
 * - ANF-WP-202 (no cache layer keeps them, `Cache-Control: no-store` last)
 * - ANF-WP-402 (the headers of ANF-KERN-313 and 432 last; nonces of WordPress on every form besides the core's
 *   protection value)
 * - ANF-WP-203, ANF-WP-209 and ANF-WP-210 (sessions of the return address and the emergency access as a direct
 *   sign-in with `wp_login` once)
 * - ANF-WP-304 (no such session without HTTPS)
 * - ANF-KERN-303 and ANF-KERN-313 (the return address answers the check D14 first, then completes the sign-in
 *   with a redirect)
 * - ANF-KERN-205, ANF-KERN-310, ANF-KERN-107, ANF-KERN-406 and ANF-KERN-423 to ANF-KERN-425
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\AccountLink\Api\ConfirmationLinks;
use TuurioId\Core\Diagnostics\Api\ReturnProbe;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\FourEyesApproval;
use TuurioId\Core\Protection\Api\FourEyesConfirmationPage;
use TuurioId\Core\Protection\Api\PageHeaders;
use TuurioId\Core\Session\Api\SignOutAnswer;
use TuurioId\Core\Shared\Api\AddressQuery;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Pages\ApprovePage;
use TuurioId\WordPress\Pages\ConfirmPage;
use TuurioId\WordPress\Pages\EmergencyPage;
use TuurioId\WordPress\Pages\HandbookPage;
use TuurioId\WordPress\Pages\Layout;
use TuurioId\WordPress\Pages\Markup;
use TuurioId\WordPress\Pages\PageView;
use TuurioId\WordPress\Pages\SignOutPage;
/**
 * Answers the requests of the plugin's own pages before WordPress builds a page.
 *
 * Every page lies at a fixed path below the stored home address of the current site
 * (`index.php/tuurio-id/<page>`), built by {@see Site::address()} without the filters through which
 * translation plugins add prefixes and read back by {@see Site::page_of_request()}; the path through
 * `index.php` works with and without pretty permalinks. The dispatch runs on `do_parse_request`
 * before every other callback and before WordPress parses the request: answers of the core
 * (redirects, status answers) go out at once; a page with content is
 * framed by the theme on `template_redirect`, before any other callback there, and its headers are
 * sent after it is built ({@see Layout::send()}). {@see self::handle()} holds the decisions and can be
 * called with any request.
 */
final class Router
{
    /**
     * Every page the router answers.
     *
     * @var list<string>
     */
    public const PAGES = array(\TuurioId\WordPress\Site::PAGE_RETURN, \TuurioId\WordPress\Site::PAGE_BACKCHANNEL, \TuurioId\WordPress\Site::PAGE_SIGNED_OUT, SignOutPage::PAGE, \TuurioId\WordPress\Site::PAGE_CONFIRM, EmergencyPage::PAGE, HandbookPage::PAGE, ApprovePage::PAGE);
    /**
     * The page waiting to be framed by the theme.
     *
     * @var PageView|null
     */
    private static ?PageView $pending = null;
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Registers the hooks.
     */
    public static function register(): void
    {
        add_filter('do_parse_request', array(self::class, 'dispatch'), \PHP_INT_MIN, 1);
        add_action('wp_enqueue_scripts', array(SignOutPage::class, 'register_script'));
    }
    /**
     * Returns the plugin's page the current request asks for.
     *
     * The page is read from the path of the request relative to the current site's home address
     * ({@see Site::page_of_request()}), the one definition of the plugin's addresses; the query is ignored.
     *
     * @return string|null One of {@see self::PAGES}, or null.
     */
    public static function requested_page(): ?string
    {
        $uri = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '';
        $page = '' === $uri ? null : \TuurioId\WordPress\Site::page_of_request($uri);
        return null !== $page && in_array($page, self::PAGES, \true) ? $page : null;
    }
    /**
     * Answers a request of one of the plugin's pages before WordPress parses it; hooked into the
     * filter `do_parse_request` with the first priority.
     *
     * An answer of the core goes out at once. For a page with content WordPress's own parsing is
     * skipped, so the plugin's path never becomes a 404 of WordPress, and the page is framed by the
     * theme on `template_redirect`.
     *
     * @param mixed $parse Whether WordPress parses the request, as decided so far.
     *
     * @return mixed False for a page of the plugin, otherwise unchanged.
     */
    public static function dispatch(mixed $parse = \true): mixed
    {
        $page = self::requested_page();
        if (null === $page) {
            return $parse;
        }
        $result = self::handle(\TuurioId\WordPress\CoreServices::instance(), $page, \TuurioId\WordPress\Request::from_globals(\TuurioId\WordPress\Request::page_uri($page)));
        if ($result instanceof ResponseInterface) {
            \TuurioId\WordPress\Response::no_cache();
            \TuurioId\WordPress\Response::send($result);
        }
        self::$pending = $result;
        add_action('template_redirect', array(self::class, 'render_pending'), \PHP_INT_MIN, 0);
        return \false;
    }
    /**
     * Frames the page of this request with the theme and sends it; hooked into `template_redirect`.
     */
    public static function render_pending(): void
    {
        if (null !== self::$pending) {
            Layout::send(self::$pending);
        }
    }
    /**
     * Decides the answer to a request of one of the plugin's pages.
     *
     * An unexpected failure is logged with its class only and answered with a fixed message; it never
     * signs anyone in. If the request ran the removal of the plugin's data, for
     * example through the approval of a second administrator or a confirmation link, the core's answer
     * is led to the page with the final notice and the address of the tenant's administration
     * ({@see RemovePluginOperation::lead_to_outcome()}, ANF-KERN-629 (3)).
     *
     * @param CoreServices           $core    The core's services.
     * @param string                 $page    One of {@see self::PAGES}.
     * @param ServerRequestInterface $request The request.
     *
     * @return ResponseInterface|PageView The answer of the core, or a page to frame.
     */
    public static function handle(\TuurioId\WordPress\CoreServices $core, string $page, ServerRequestInterface $request): ResponseInterface|PageView
    {
        try {
            $result = match ($page) {
                \TuurioId\WordPress\Site::PAGE_RETURN => self::return_page($core, $request),
                \TuurioId\WordPress\Site::PAGE_BACKCHANNEL => self::back_channel($core, $request),
                \TuurioId\WordPress\Site::PAGE_SIGNED_OUT => self::signed_out_page($core, $request),
                SignOutPage::PAGE => self::sign_out_page($core, $request),
                \TuurioId\WordPress\Site::PAGE_CONFIRM => self::confirm_page($core, $request),
                EmergencyPage::PAGE => self::emergency_page($core, $request),
                HandbookPage::PAGE => HandbookPage::build(self::service_name($core)),
                ApprovePage::PAGE => self::approve_page($core, $request),
                default => $core->responses->status(404),
            };
            // A removal approved or confirmed on this request leads to its final notice (ANF-KERN-629 (3)).
            return $result instanceof ResponseInterface ? \TuurioId\WordPress\RemovePluginOperation::lead_to_outcome($core, $result) : $result;
        } catch (\Throwable $failure) {
            \TuurioId\WordPress\SessionHooks::tuurio_cookies(\false);
            $core->log->error('tuurio-id.wp.page-failed', array('page' => $page, 'error' => $failure::class));
            return new PageView(Markup::text(UserMessage::SignInFailed), Markup::notice(Markup::text(UserMessage::SignInFailed), \true), PageHeaders::forCorePage(), array(), 500);
        }
    }
    /**
     * Returns the name of the sign-in service from the tenant's branding.
     *
     * @param CoreServices $core The core's services.
     *
     * @return string|null `Tuurio`, the tenant's display name, or null without a connection or branding.
     */
    public static function service_name(\TuurioId\WordPress\CoreServices $core): ?string
    {
        $connection = $core->settings->connection();
        if (null === $connection) {
            return null;
        }
        try {
            return $core->provider->signInButton($connection->issuer)->serviceName();
        } catch (\Throwable) {
            return null;
        }
    }
    /**
     * The return address: the check D14 first, then the sign-in (ANF-KERN-303, ANF-KERN-313).
     *
     * The session is set by the core through {@see SessionTable::start()}, which sets the cookie
     * after the current account, never through `wp_signon`; afterwards `wp_login` fires once
     * (ANF-WP-203, ANF-WP-210). Over plain HTTP no session begins (ANF-WP-304).
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request with `code` and `state`.
     *
     * @return ResponseInterface The redirect of the core.
     */
    private static function return_page(\TuurioId\WordPress\CoreServices $core, ServerRequestInterface $request): ResponseInterface
    {
        $answer = ReturnProbe::answer($request, $core->psr17);
        if (null !== $answer) {
            return $answer;
        }
        if (!\TuurioId\WordPress\SessionHooks::tuurio_session_possible()) {
            $core->log->warning('tuurio-id.wp.sign-in-refused', array('reason' => 'request not by HTTPS or login cookies not set by WordPress'));
            return $core->responses->toSignInPage($core->parts->site->currentSite(), UserMessage::SignInFailed);
        }
        return self::as_sign_in(static fn(): ResponseInterface => $core->sign_in->complete($request));
    }
    /**
     * Runs a step of the core that may begin a session in the one frame of a sign-in through Tuurio
     * ({@see SessionHooks::as_sign_in()}); a failure goes on to {@see self::handle()}, which answers that
     * the sign-in failed.
     *
     * @param callable(): ResponseInterface $step The step.
     *
     * @return ResponseInterface The step's answer.
     *
     * @throws \Throwable What the step or a callback after it threw, once the new session ended.
     */
    private static function as_sign_in(callable $step): ResponseInterface
    {
        return \TuurioId\WordPress\SessionHooks::as_sign_in($step);
    }
    /**
     * The logout address for messages from Tuurio, server to server (ANF-KERN-310, UC-14).
     *
     * It takes a logout token only by `POST` and only by HTTPS, directly or through a trusted
     * forwarding server ({@see SessionHooks::is_secure_request()}): a call by plain HTTP ends no
     * session, because its token could have been read or replayed on the way.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request.
     *
     * @return ResponseInterface The core's answer, 405 for another method, 400 without HTTPS.
     */
    private static function back_channel(\TuurioId\WordPress\CoreServices $core, ServerRequestInterface $request): ResponseInterface
    {
        if ('POST' !== $request->getMethod()) {
            return $core->responses->status(405);
        }
        if (!\TuurioId\WordPress\SessionHooks::is_secure_request()) {
            $core->log->warning('tuurio-id.wp.logout-refused', array('reason' => 'request not by HTTPS'));
            return $core->responses->status(400);
        }
        return $core->back_channel_logout->handle($request);
    }
    /**
     * The question after signing out and the form to Tuurio (ANF-KERN-205).
     *
     * The first answer for the browser also deletes the cookies the answer that signed out could not
     * carry ({@see SignOutHeaders::deferred()}, ANF-WP-305).
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request.
     *
     * @return ResponseInterface|PageView The page or the redirect of the core.
     */
    private static function sign_out_page(\TuurioId\WordPress\CoreServices $core, ServerRequestInterface $request): ResponseInterface|PageView
    {
        $deferred = \TuurioId\WordPress\SignOutHeaders::deferred($request);
        if (array() !== $deferred) {
            \TuurioId\WordPress\Response::headers(array(), $deferred);
        }
        // The page says that the website session ended; with a session it has nothing to say or ask, so
        // it leads to the start page (UC-13).
        if (is_user_logged_in()) {
            return $core->responses->redirect(home_url('/'));
        }
        $kept = \TuurioId\WordPress\SessionHooks::kept_question($request);
        if ('POST' !== $request->getMethod()) {
            $message = Markup::message_from_address();
            if (null !== $kept && null === $message) {
                return SignOutPage::question($kept['token'], $kept['service']);
            }
            return SignOutPage::signed_out($message, self::service_name($core));
        }
        if (!Markup::nonce_valid(SignOutPage::NONCE_ACTION)) {
            return SignOutPage::signed_out(UserMessage::SignOutExpired, self::service_name($core));
        }
        // After "No" the question's own page confirms the choice (UC-13 step 4a).
        $answer = $core->sign_out->answer($request, \TuurioId\WordPress\Site::address(SignOutPage::PAGE));
        \TuurioId\WordPress\SessionHooks::forget_question($request);
        if (SignOutAnswer::STATE_TO_TUURIO === $answer->state && null !== $answer->form) {
            return SignOutPage::to_tuurio($answer->form, $kept['service'] ?? self::service_name($core), $answer->headers(), $answer->cookies);
        }
        return $answer->response ?? $core->responses->toSignInPage($core->parts->site->currentSite(), UserMessage::SignOutNotConfirmed);
    }
    /**
     * The return page after the sign-out at Tuurio (UC-13 step 6, F5; ANF-KERN-205, ANF-WP-305).
     *
     * The core checks the return: with the value of the return proof it leads to this page without the
     * value; without it, the page says "also signed out" only for the checked return of this browser,
     * otherwise that the sign-out at Tuurio is not confirmed, with the tenant domain to sign out there
     * by hand. Calling the page ends no website session and confirms nothing.
     *
     * Every message of this page stands below the heading that the person is signed out of this
     * website. The page therefore decides by itself, after the core's check and whatever message it
     * gave, whether a website session exists now, and leads a signed-in person to the start page, as
     * the page with the question does (a page states the end of the website session
     * only without a website session). The state is read at the moment of the answer, so a confirmation that
     * waited from an earlier sign-out while another tab signed in
     * again, or a check of the return that failed part-way, never shows "signed out" beside a running
     * session. The core's check runs first, so the confirmation that waited is used up and cannot
     * appear after a later sign-out it does not belong to.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request.
     *
     * @return ResponseInterface|PageView The redirect without the value or to the start page, or the
     *                                    page.
     */
    private static function signed_out_page(\TuurioId\WordPress\CoreServices $core, ServerRequestInterface $request): ResponseInterface|PageView
    {
        $result = $core->sign_out->returned($request);
        if ($result instanceof ResponseInterface) {
            return $result;
        }
        if (is_user_logged_in()) {
            return $core->responses->redirect(home_url('/'));
        }
        $connection = $core->settings->connection();
        return SignOutPage::signed_out($result, self::service_name($core), null === $connection ? '' : (string) preg_replace('#^https://#', '', $connection->issuer->value));
    }
    /**
     * The confirmation page of account links and four-eyes links (ANF-KERN-107, ANF-KERN-108,
     * ANF-KERN-425).
     *
     * Opening a link takes its value out of the address at once; showing the page changes nothing; a
     * hidden field names which form a submission belongs to.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request.
     *
     * @return ResponseInterface|PageView The page or the redirect of the core.
     */
    private static function confirm_page(\TuurioId\WordPress\CoreServices $core, ServerRequestInterface $request): ResponseInterface|PageView
    {
        $service = self::service_name($core);
        if ('POST' === $request->getMethod()) {
            if (!Markup::nonce_valid(ConfirmPage::NONCE_ACTION)) {
                return ConfirmPage::message(UserMessage::LinkRequestInvalid, $service);
            }
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked above.
            $form = isset($_POST[ConfirmPage::FORM_FIELD]) && is_string($_POST[ConfirmPage::FORM_FIELD]) ? sanitize_key(wp_unslash($_POST[ConfirmPage::FORM_FIELD])) : '';
            return match ($form) {
                ConfirmPage::FORM_LINK => self::link_answer($core, $request),
                ConfirmPage::FORM_LINK_RENEW => $core->accounts->confirmationLinks->renewedSignIn($request),
                ConfirmPage::FORM_FOUR_EYES => $core->four_eyes->confirm($request),
                default => ConfirmPage::message(UserMessage::LinkRequestInvalid, $service),
            };
        }
        try {
            $link = FormFields::read($request->getUri()->getQuery(), array(ConfirmationLinks::PARAMETER, FourEyesApproval::LINK_PARAMETER));
        } catch (InvalidInput) {
            return ConfirmPage::message(UserMessage::LinkRequestInvalid, $service);
        }
        if (isset($link[FourEyesApproval::LINK_PARAMETER])) {
            return $core->four_eyes->openLink($request);
        }
        if (isset($link[ConfirmationLinks::PARAMETER])) {
            return $core->accounts->confirmationLinks->openLink($request);
        }
        $message = Markup::message_from_address();
        if (null !== $message) {
            return ConfirmPage::message($message, $service);
        }
        $four_eyes = $core->four_eyes->confirmationPage($request);
        if (FourEyesConfirmationPage::STATE_NONE !== $four_eyes->state) {
            return ConfirmPage::four_eyes($four_eyes, $service);
        }
        return ConfirmPage::link($core->accounts->confirmationLinks->page($request), $service);
    }
    /**
     * Carries out the answer of a link that connects an account; once connected, the sign-in through
     * Tuurio begins at once in the same browser (UC-11, result "the person is signed in").
     *
     * The session comes from a sign-in of its own, with `state`, `nonce` and PKCE bound to this
     * browser, a new session ID and the session ID at Tuurio for signing out (ANF-KERN-301,
     * ANF-KERN-201, ANF-KERN-205), never from the link itself, which may be up to an hour old. While
     * the session at Tuurio is open, the person comes back signed in without entering anything; the
     * sign-in returns to the confirmation page with the message that the accounts are connected.
     * Every other answer shows its message as before.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The form submission.
     *
     * @return ResponseInterface The redirect to Tuurio, or to the confirmation page with the message.
     */
    private static function link_answer(\TuurioId\WordPress\CoreServices $core, ServerRequestInterface $request): ResponseInterface
    {
        $page = \TuurioId\WordPress\Site::address(\TuurioId\WordPress\Site::PAGE_CONFIRM);
        $message = $core->accounts->confirmationLinks->answer($request);
        if (UserMessage::LinkConfirmed !== $message) {
            return $core->responses->withMessage($page, $message);
        }
        return $core->sign_in->start($request, AddressQuery::append($page, array(CoreResponses::MESSAGE_PARAMETER => UserMessage::LinkConfirmedSignedIn->value)));
    }
    /**
     * The emergency access page (ANF-KERN-406, ANF-WP-209).
     *
     * While the emergency access is closed, in particular without the constant in `wp-config.php`,
     * the page does not exist (status 404). The sign-in runs like the one through Tuurio, with
     * `wp_login` once, and only by HTTPS.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request.
     *
     * @return ResponseInterface|PageView The page or the redirect of the core.
     */
    private static function emergency_page(\TuurioId\WordPress\CoreServices $core, ServerRequestInterface $request): ResponseInterface|PageView
    {
        $address = \TuurioId\WordPress\Site::address(EmergencyPage::PAGE);
        if ('POST' !== $request->getMethod()) {
            if (!\TuurioId\WordPress\SessionHooks::is_secure_request()) {
                return $core->responses->redirect($address);
            }
            $page = $core->emergency_access->page($request);
            if (!$page->open) {
                return self::not_found();
            }
            return EmergencyPage::open($page, Markup::message_from_address());
        }
        if (!\TuurioId\WordPress\SessionHooks::tuurio_session_possible()) {
            return $core->responses->status(400);
        }
        if (!Markup::nonce_valid(EmergencyPage::NONCE_ACTION)) {
            return $core->responses->withMessage($address, UserMessage::EmergencyAccessRefused);
        }
        return self::as_sign_in(static fn(): ResponseInterface => $core->emergency_access->submit($request, $address, admin_url('admin.php?page=' . \TuurioId\WordPress\AdminPages::SETTINGS)));
    }
    /**
     * The four-eyes approval page for a second administrator (ANF-KERN-423, ANF-KERN-424).
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request.
     *
     * @return ResponseInterface|PageView The page or the redirect of the core.
     */
    private static function approve_page(\TuurioId\WordPress\CoreServices $core, ServerRequestInterface $request): ResponseInterface|PageView
    {
        $address = \TuurioId\WordPress\Site::address(ApprovePage::PAGE);
        if ('POST' === $request->getMethod()) {
            if (!Markup::nonce_valid(ApprovePage::NONCE_ACTION)) {
                return $core->responses->withMessage($address, UserMessage::FourEyesExpired);
            }
            return $core->four_eyes->decide($request, $address);
        }
        if (!is_user_logged_in()) {
            return $core->responses->redirect(wp_login_url($address));
        }
        return ApprovePage::build($core->four_eyes->page($request), Markup::message_from_address(), self::service_name($core));
    }
    /**
     * Returns the answer for a page that does not exist now.
     *
     * @return PageView The page with status 404.
     */
    private static function not_found(): PageView
    {
        return new PageView(__('Page not found', 'tuurio-id-passkey-login-sso-2fa'), Markup::paragraph(__('This page does not exist.', 'tuurio-id-passkey-login-sso-2fa')), PageHeaders::forCorePage(), array(), 404);
    }
    /**
     * Forgets the page of the current request; for tests that run several requests in one process.
     */
    public static function reset(): void
    {
        self::$pending = null;
    }
}
