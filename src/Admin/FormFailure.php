<?php

/**
 * The answer to a form of the administration that failed unexpectedly.
 *
 * Use cases UC-02, UC-07, UC-09, UC-20, UC-21, UC-25 and every other use case with a form of the
 * plugin's administration. Requirements ANF-KERN-502 (an error of the host or of another plugin ends
 * in an orderly answer, never in a half state shown as success), ANF-KERN-631 (it is logged without
 * secrets) and ANF-WP-402.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\CoreServices;
/**
 * Turns an unexpected failure of a form into the page of the form with a message, and a log entry.
 *
 * The forms of the administration go to `admin-post.php`; without this answer, a failure the core does
 * not answer itself, for example of the store or of another plugin's hook, ends on WordPress's page of
 * a critical error. The one answer for all of them is the page the form came from, with the message
 * that the change could not be completed and the state is to be checked, and an entry in the plugin's
 * log with the form and the class of the failure, never its text (ANF-KERN-501). The test harness of
 * WordPress ends `wp_die()` with an exception; that is WordPress ending the request, no failure, and
 * goes on.
 */
final class FormFailure
{
    /**
     * The message of the answer; every page of the plugin shows it ({@see Html::message_of()}).
     */
    public const MESSAGE = UserMessage::CriticalOperationFailed;
    /**
     * Prevents instances; the class offers a static helper only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the answer to a failed form and logs the failure.
     *
     * @param CoreServices $core    The core's services.
     * @param string       $form    The name of the form.
     * @param string       $page    The page of this website the form came from.
     * @param \Throwable   $failure The failure.
     *
     * @return ResponseInterface The redirect to the page with {@see UserMessage::CriticalOperationFailed}.
     *
     * @throws \Throwable The failure itself if it is WordPress ending the request in its test harness.
     */
    public static function answer(CoreServices $core, string $form, string $page, \Throwable $failure): ResponseInterface
    {
        // By the name of the class: the class exists only in WordPress's test harness.
        $classes = array_merge(array($failure::class), array_values(class_parents($failure)));
        if (in_array('WPDieException', $classes, \true)) {
            throw $failure;
        }
        $core->log->error('tuurio-id.wp.form-failed', array('form' => '' === $form ? 'unknown' : $form, 'error' => $failure::class));
        return $core->responses->withMessage($page, self::MESSAGE);
    }
}
