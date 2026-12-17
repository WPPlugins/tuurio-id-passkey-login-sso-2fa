<?php

/**
 * The pages of `wp-login.php` that the plugin shows instead of the sign-in form and that end the request.
 *
 * Use cases UC-01 and UC-11. Requirements ANF-WP-204 (4) (the administration's sign-in dialog: the sign-in
 * through Tuurio in a window of its own and the page of success), ANF-KERN-315 (the choice after a
 * sign-in with another account than the address entered), ANF-KERN-401 and ANF-WP-402 (the plugin's
 * headers are the last ones set). Part of the sign-in page of {@see LoginPage}.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Session\Api\OtherAccountChoice;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Pages\Markup;
/**
 * Writes each page in the markup of WordPress's sign-in page, escaped where it is printed, and ends the
 * request; the output buffer of each page opens and closes in the same method.
 */
final class LoginScreens
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Shows the choice after a sign-in with another account than the address entered, instead of
     * step 1, and ends the request (ANF-KERN-315).
     *
     * Both addresses are named, one below the other with a label each; both ways send the plugin's
     * form with its nonce and start a new sign-in. Signing in with a different account is the main way:
     * the address entered shows what the person wants, while the account still signed in at Tuurio may
     * belong to someone else on a shared device; continuing with it stays one click away.
     *
     * @param CoreServices       $core   The core's services.
     * @param OtherAccountChoice $choice The two addresses.
     */
    public static function other_account_page(\TuurioId\WordPress\CoreServices $core, OtherAccountChoice $choice): void
    {
        $service = \TuurioId\WordPress\Router::service_name($core);
        $tuurio = '' === $choice->tuurioEmail ? '–' : $choice->tuurioEmail;
        \TuurioId\WordPress\Response::no_cache();
        ob_start();
        login_header(Markup::text(UserMessage::SignInOtherAccount));
        echo wp_kses('<form name="loginform" id="loginform" action="' . esc_url(wp_login_url()) . '" method="post">' . '<p><strong>' . esc_html(Markup::text(UserMessage::SignInOtherAccount)) . '</strong></p>' . '<p>' . esc_html(Markup::text(UserMessage::SignInOtherAccountExplain, $service)) . '</p>' . '<dl><dt>' . esc_html(Markup::text(UserMessage::LabelEmailEntered)) . '</dt><dd><strong>' . esc_html($choice->enteredEmail) . '</strong></dd>' . '<dt>' . esc_html(Markup::text(UserMessage::LabelSignedInAs, $service)) . '</dt><dd><strong>' . esc_html($tuurio) . '</strong></dd></dl>' . '<p class="indicator-hint">' . esc_html(Markup::text(UserMessage::SignInOtherAccountHint, $service)) . '</p>' . Markup::nonce(\TuurioId\WordPress\LoginPage::NONCE_ACTION) . '<p class="submit reset-pass-submit"><button type="submit" name="' . esc_attr(\TuurioId\WordPress\LoginPage::STEP_FIELD) . '" value="' . esc_attr(\TuurioId\WordPress\LoginPage::STEP_OTHER_ACCOUNT) . '" class="button button-primary button-large">' . esc_html(Markup::text(UserMessage::SignInOtherAccountSwitch)) . '</button></p>' . '<p class="submit reset-pass-submit"><button type="submit" name="' . esc_attr(\TuurioId\WordPress\LoginPage::STEP_FIELD) . '" value="' . esc_attr(\TuurioId\WordPress\LoginPage::STEP_CONTINUE_ACCOUNT) . '" class="button button-large">' . esc_html(Markup::text(UserMessage::SignInOtherAccountContinue, $service, $tuurio)) . '</button></p>' . '</form>', Markup::ALLOWED_HTML);
        login_footer();
        // As in login_form(): the buffer only keeps the plugin's headers the last ones set.
        \TuurioId\WordPress\Response::headers(array('Content-Security-Policy' => "frame-ancestors 'self'", 'Cache-Control' => 'no-store'));
        ob_end_flush();
        exit;
    }
    /**
     * Shows, inside the administration's sign-in dialog, that the account signs in through Tuurio in a
     * window of its own, with the button that opens it, and ends the request (ANF-KERN-401,
     * ANF-WP-204 (4)).
     *
     * The button sends step 1 once more, with the address and the mark of the window, into a new window
     * of the browser; there the sign-in starts with the address as hint. The dialog stays open with the
     * work of the page behind it.
     *
     * @param CoreServices $core The core's services.
     * @param string|null  $hint The address entered in step 1, for the new window.
     */
    public static function window_page(\TuurioId\WordPress\CoreServices $core, ?string $hint): void
    {
        $service = \TuurioId\WordPress\Router::service_name($core) ?? Markup::text(UserMessage::ServiceNeutral);
        \TuurioId\WordPress\Response::no_cache();
        ob_start();
        login_header(__('Log in', 'tuurio-id-passkey-login-sso-2fa'));
        echo wp_kses('<form name="loginform" id="loginform" action="' . esc_url(wp_login_url()) . '" method="post" target="_blank">' . '<p>' . esc_html(Markup::text(UserMessage::SignInNewWindow, $service)) . '</p>' . Markup::nonce(\TuurioId\WordPress\LoginPage::NONCE_ACTION) . \TuurioId\WordPress\EntryPointList::field(\TuurioId\WordPress\EntryPointList::WORDPRESS) . Markup::hidden('log', (string) $hint) . Markup::hidden('interim-login', '1') . Markup::hidden(\TuurioId\WordPress\LoginPage::WINDOW_FIELD, '1') . '<p class="submit reset-pass-submit"><button type="submit" name="' . esc_attr(\TuurioId\WordPress\LoginPage::STEP_FIELD) . '" value="' . esc_attr(\TuurioId\WordPress\LoginPage::STEP_EMAIL) . '" class="button button-primary button-large">' . esc_html(Markup::text(UserMessage::SignInNewWindowButton)) . '</button></p>' . '</form>', Markup::ALLOWED_HTML);
        login_footer();
        // As in login_form(): the buffer only keeps the plugin's headers the last ones set.
        \TuurioId\WordPress\Response::headers(array('Content-Security-Policy' => "frame-ancestors 'self'", 'Cache-Control' => 'no-store'));
        ob_end_flush();
        exit;
    }
    /**
     * Shows the page of success of the administration's sign-in dialog and ends the request
     * (ANF-WP-204 (4)).
     *
     * WordPress gives this page only to a sign-in it checks itself; the plugin refuses that check for a
     * connected account (ANF-KERN-402), whose session began through Tuurio. So the plugin shows the page
     * for every signed-in account, with the class by which WordPress's dialog knows the success and
     * closes; at the end of the window of its own it says that the work goes on in the first window. The
     * class comes through the filter `login_body_class`, not through WordPress's globals.
     */
    public static function signed_in_page(): void
    {
        add_filter('login_body_class', static function (mixed $classes): mixed {
            return is_array($classes) ? array_merge($classes, array('interim-login-success')) : $classes;
        });
        if (self::is_window_done()) {
            add_action('login_enqueue_scripts', array(\TuurioId\WordPress\LoginPage::class, 'enqueue_window_script'));
        }
        \TuurioId\WordPress\Response::no_cache();
        ob_start();
        login_header(__('Log in', 'tuurio-id-passkey-login-sso-2fa'), '');
        if (self::is_window_done()) {
            echo '<p class="message">' . esc_html(Markup::text(UserMessage::SignInWindowDone)) . '</p>';
        }
        login_footer();
        // As in login_form(): the buffer only keeps the plugin's headers the last ones set.
        \TuurioId\WordPress\Response::headers(array('Content-Security-Policy' => "frame-ancestors 'self'", 'Cache-Control' => 'no-store'));
        ob_end_flush();
        exit;
    }
    /**
     * Returns the page the window of its own ends on: the page of success of the sign-in dialog, with
     * the sentence that the work goes on in the first window (ANF-WP-204 (4)).
     *
     * @return string The address.
     */
    public static function window_done_url(): string
    {
        return add_query_arg(array('interim-login' => '1', \TuurioId\WordPress\LoginPage::WINDOW_FIELD => '1'), wp_login_url());
    }
    /**
     * Tells whether the request is the end of the window of its own: signed in, with its mark.
     *
     * @return bool True on that page.
     */
    private static function is_window_done(): bool
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses a fixed sentence; nothing changes.
        return isset($_GET[\TuurioId\WordPress\LoginPage::WINDOW_FIELD], $_GET['interim-login']) && is_user_logged_in();
    }
    // phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
}
