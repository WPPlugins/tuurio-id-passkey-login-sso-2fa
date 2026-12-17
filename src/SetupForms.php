<?php

/**
 * The forms of the setup: consent, access data, the new check, the sender details and the completion.
 *
 * Use case UC-01, steps 2 and 4 to 7 on the way by hand, step 8a (ANF-KERN-742, ANF-WP-422 (1)) and
 * step 9 (ANF-KERN-637 (c)).
 * Requirements ANF-WP-106 (2) and ANF-WP-402 (every change checked with a nonce of WordPress), ANF-KERN-429 (and with the core's protection
 * value), ANF-KERN-601, ANF-KERN-602, ANF-KERN-603 and ANF-KERN-615 (the core changes the settings
 * through its one write path).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Settings\Api\SenderStepPage;
use TuurioId\Core\Settings\Api\SetupPage;
use TuurioId\Core\Settings\Api\SetupReview;
use TuurioId\WordPress\Admin\FormFailure;
/**
 * Receives the forms of the setup page at `admin-post.php` and hands each to the core.
 *
 * WordPress checks its nonce first and refuses the form with its own page if the nonce is missing or
 * not this account's. Then the core checks its protection value and the rights of the acting
 * account, writes what the form changes and answers with a redirect to the setup page; the binding
 * writes nothing itself. The answer to the consent leads to the choice of the way, every other
 * answer to the check, where the core shows refused entries at their fields instead.
 */
final class SetupForms
{
    /**
     * Prefix of the actions of `admin-post.php` and of the nonces; the form's name follows it.
     */
    public const ACTION_PREFIX = 'tuurio_id_setup_';
    /**
     * The consent.
     */
    public const CONSENT = 'consent';
    /**
     * The access data entered by hand.
     */
    public const ACCESS_DATA = 'access_data';
    /**
     * A new check of the stored access data.
     */
    public const CHECK = 'check';
    /**
     * The check step before the consent: the other plugins (ANF-KERN-636).
     */
    public const REVIEW = 'review';
    /**
     * The step on the sender details of the e-mails (UC-01 step 8a, ANF-KERN-742).
     */
    public const SENDER = 'sender';
    /**
     * The action "Complete setup" at the last step (UC-01 step 9, ANF-KERN-637 (c)).
     */
    public const COMPLETE = 'complete';
    /**
     * Every form of the setup.
     */
    public const FORMS = array(self::CONSENT, self::ACCESS_DATA, self::CHECK, self::REVIEW, self::SENDER, self::COMPLETE);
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
        foreach (self::FORMS as $form) {
            add_action('admin_post_' . self::ACTION_PREFIX . $form, array(self::class, 'respond'));
        }
    }
    /**
     * Receives the form of the current action and sends the core's answer.
     */
    public static function respond(): void
    {
        $action = current_action();
        $form = is_string($action) ? substr($action, strlen('admin_post_' . self::ACTION_PREFIX)) : '';
        $core = \TuurioId\WordPress\CoreServices::from_wordpress();
        try {
            $response = self::handle($core, $form, \TuurioId\WordPress\Request::from_globals(admin_url('admin-post.php')));
        } catch (\Throwable $failure) {
            // An unexpected failure ends on the setup with a message and a log entry, never on
            // WordPress's page of a critical error (ANF-KERN-502).
            $response = FormFailure::answer($core, $form, \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP), $failure);
        }
        \TuurioId\WordPress\Response::send($response);
    }
    /**
     * Opens a form of the setup on its page: to `admin-post.php`, with the action, the nonce of
     * WordPress and the core's protection value; the caller writes the fields and closes it.
     *
     * @param string                             $form One of {@see self::FORMS}.
     * @param SetupPage|SenderStepPage|FormToken $page What the core says the page shows, with the
     *                                                 protection value of its form, or that value
     *                                                 itself.
     */
    public static function open(string $form, SetupPage|SenderStepPage|FormToken $page): void
    {
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="' . esc_attr(self::ACTION_PREFIX . $form) . '">';
        wp_nonce_field(self::ACTION_PREFIX . $form);
        // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- A property of the core, named in the core's style.
        $token = $page instanceof FormToken ? $page : $page->formToken;
        echo '<input type="hidden" name="' . esc_attr(FormTokens::FIELD) . '" value="' . esc_attr(null === $token ? '' : $token->value) . '">';
    }
    /**
     * Checks the nonce of a form and hands it to the core.
     *
     * @param CoreServices           $core    The core's services.
     * @param string                 $form    One of {@see self::FORMS}.
     * @param ServerRequestInterface $request The form as sent.
     *
     * @return ResponseInterface The core's redirect to the setup page.
     *
     * @throws \InvalidArgumentException If the form is none of the setup's.
     */
    public static function handle(\TuurioId\WordPress\CoreServices $core, string $form, ServerRequestInterface $request): ResponseInterface
    {
        if (!in_array($form, self::FORMS, \true)) {
            throw new \InvalidArgumentException('Not a form of the setup');
        }
        check_admin_referer(self::ACTION_PREFIX . $form);
        if (self::REVIEW === $form) {
            // Confirmed: on to the consent. Cancelled: to the plugins of WordPress, where the plugin can
            // be switched off. Refused: the step again.
            return $core->responses->redirect(SetupReview::CANCEL === $core->setup_review->decide($request) ? self_admin_url('plugins.php') : \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP));
        }
        if (self::SENDER === $form) {
            // Every way on leads to the setup without a step, which goes on where the setup stands; a
            // refused entry leads back to the step (ANF-KERN-742 (a)).
            return $core->sender_step->submit($request, \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, \TuurioId\WordPress\SetupScreen::STEP_SENDER), \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP));
        }
        if (self::COMPLETE === $form) {
            // The core checks the four prerequisites again; done, it leads to the start page, which
            // confirms once; otherwise back to the last step, which names what is missing
            // (ANF-KERN-637 (c)).
            return $core->setup_completion->complete($request, \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, \TuurioId\WordPress\SetupScreen::STEP_DONE), \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::START));
        }
        if (self::CONSENT === $form && !$core->setup_review->passed()) {
            // No consent is taken before the check step is passed (ANF-KERN-636); the setup shows the step.
            return $core->responses->redirect(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP));
        }
        if (self::CONSENT !== $form && (new \TuurioId\WordPress\SecondStepLock())->blocked()) {
            // No website is connected while another plugin has a second step of its own on; the notice on
            // the setup names the plugin and its switch (ANF-WP-210).
            return $core->responses->redirect(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP));
        }
        return match ($form) {
            self::CONSENT => self::consent($core, $request),
            self::ACCESS_DATA => $core->setup->connectManually($request, \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, \TuurioId\WordPress\SetupScreen::STEP_CHECK)),
            default => $core->setup->checkAgain($request, \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, \TuurioId\WordPress\SetupScreen::STEP_CHECK)),
        };
    }
    /**
     * Hands the consent to the core (UC-01 step 2).
     *
     * Nothing about the default role of new accounts is stored here: in WordPress it is the site's own
     * `default_role` (ANF-WP-102).
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The form as sent.
     *
     * @return ResponseInterface The core's redirect to the setup page.
     */
    private static function consent(\TuurioId\WordPress\CoreServices $core, ServerRequestInterface $request): ResponseInterface
    {
        return $core->setup->consent($request, \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, \TuurioId\WordPress\SetupScreen::STEP_WAY));
    }
}
