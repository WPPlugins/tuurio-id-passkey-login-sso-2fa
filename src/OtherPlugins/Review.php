<?php

/**
 * The other plugins as the check step of the setup shows them.
 *
 * Use case UC-01 step 1a, error F10. Requirements ANF-KERN-636 (the binding reports the extensions
 * that affect the sign-in, each with its state), ANF-WP-210 (a second step of another plugin that is
 * switched on prevents the sign-in), ANF-WP-211 (the groups) and ANF-WP-217.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\Core\Settings\Api\ExtensionReview;
use TuurioId\Core\Settings\Api\ExtensionState;
use TuurioId\Core\Settings\Api\ReviewedExtension;
use TuurioId\WordPress\SecondStepLock;
/**
 * Turns the detected plugins ({@see Detection::found()}) into the three states of the check step.
 *
 * A plugin whose second step locks the sign-in ({@see SecondStepLock::plugins()}) prevents it: the
 * same definition as the lock itself, so the step never says "go on" where the server refuses. A
 * known plugin with a tested version is compatible. Every other detected plugin needs a decision.
 * Nothing outside the website is contacted. What each plugin does and what to do the page reads
 * from {@see self::sentences()}: texts for people do not pass through the core.
 *
 * Example: `foreach ( ( new Review() )->extensions() as $plugin ) { echo esc_html( $plugin->name ); }`
 */
final class Review implements ExtensionReview
{
    /**
     * {@inheritDoc}
     */
    public function extensions(): array
    {
        $locking = SecondStepLock::sentences();
        $extensions = array();
        foreach (\TuurioId\WordPress\OtherPlugins\Detection::found() as $id => $plugin) {
            if (isset($locking[$id])) {
                $extensions[] = new ReviewedExtension($id, $plugin['name'], ExtensionState::Prevents);
                continue;
            }
            $extensions[] = new ReviewedExtension($id, $plugin['name'], \TuurioId\WordPress\OtherPlugins\Decisions::needs((string) $id, $plugin['group']) ? ExtensionState::NeedsDecision : ExtensionState::Compatible);
        }
        return $extensions;
    }
    /**
     * Returns what each detected plugin does to the sign-in and what to do, in words for people.
     *
     * @return array<string, string> Identifier of the plugin to its sentence, translated; not escaped.
     */
    public static function sentences(): array
    {
        $sentences = array();
        foreach (\TuurioId\WordPress\OtherPlugins\Detection::found() as $id => $plugin) {
            $sentences[$id] = $plugin['text'];
        }
        return array_merge($sentences, array_intersect_key(SecondStepLock::sentences(), $sentences));
    }
}
