<?php

/**
 * The checks of known active plugins with a property that needs a hint of its own.
 *
 * Use case UC-03, step 2. Requirements ANF-WP-207 (sign-in ways past `authenticate`, named as "sign-in
 * way past Tuurio" with the next step), ANF-WP-204 (login forms of their own that cannot be made
 * two-step), ANF-WP-210 (3) (plugins that cannot cope with a sign-in through another service) and
 * ANF-WP-402 (2) (a firewall that overwrites security headers).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Checks;

defined('ABSPATH') || exit;
use TuurioId\Core\Diagnostics\Api\DiagnosisStatus;
use TuurioId\Core\Diagnostics\Api\HostCheckOutcome;
use TuurioId\Core\Diagnostics\Api\HostDiagnosisCheck;
use TuurioId\WordPress\OtherPlugins\KnownPlugins;
/**
 * Names every active plugin of {@see KnownPlugins::PLUGINS} that has one property
 * ({@see KnownPlugins::flags()}); one instance per property, each a check of its own with a fixed
 * identifier, so that each requirement has its own line in the diagnosis.
 *
 * The values hold the names of the plugins ({@see \TuurioId\WordPress\HostDiagnosisTexts::LISTS});
 * the details their slugs. Without such a plugin the check is in order, unless the switch of an
 * active plugin that may have the property could not be read: then the check could not run and
 * names those plugins, without counting as urgent (ANF-WP-210, ANF-KERN-621).
 */
final class PluginPropertyCheck implements HostDiagnosisCheck
{
    /**
     * Per property: the check's identifier, the key with a plugin and the key without one.
     */
    public const PROPERTIES = array(KnownPlugins::SIGN_IN_WAY_PAST => array('WP-207', 'sign_in_way_past', 'sign_in_way_past_none'), KnownPlugins::OWN_LOGIN_FORM => array('WP-204', 'own_login_form', 'own_login_form_none'), KnownPlugins::FOREIGN_SIGN_IN_CONFLICT => array('WP-210', 'foreign_sign_in_conflict', 'foreign_sign_in_conflict_none'), KnownPlugins::SECOND_STEP => array('WP-210-SECOND', 'second_step', 'second_step_none'), KnownPlugins::SECOND_STEP_NOT_ASKED => array('WP-210-NOT-ASKED', 'second_step_not_asked', 'second_step_not_asked_none'), KnownPlugins::OVERWRITES_HEADERS => array('WP-402', 'security_headers_overwritten', 'security_headers_overwritten_none'));
    /**
     * Creates the check of one property.
     *
     * @param string         $flag   A key of {@see self::PROPERTIES}.
     * @param CallbackOwners $owners Finds the names of the plugins.
     *
     * @throws \InvalidArgumentException For a property without a check.
     */
    public function __construct(private readonly string $flag, private readonly \TuurioId\WordPress\Checks\CallbackOwners $owners)
    {
        if (!isset(self::PROPERTIES[$flag])) {
            throw new \InvalidArgumentException('A property of a known plugin without a check of its own');
        }
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return self::PROPERTIES[$this->flag][0];
    }
    /**
     * {@inheritDoc}
     */
    public function source(): string
    {
        return 'list of active plugins and their settings';
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        $names = array();
        $slugs = array();
        $unread = array();
        $locks = \false;
        foreach (KnownPlugins::active() as $slug => $found) {
            if (in_array($this->flag, KnownPlugins::flags($slug), \true)) {
                $names[] = $this->owners->name_of_file($found, KnownPlugins::PLUGINS[$slug]['name']);
                $slugs[] = $slug;
                $locks = $locks || KnownPlugins::second_step_on($slug);
            } elseif (KnownPlugins::unreadable_flag($slug) === $this->flag) {
                $unread[$slug] = $this->owners->name_of_file($found, KnownPlugins::PLUGINS[$slug]['name']);
            }
        }
        if (array() === $slugs && array() !== $unread) {
            // The switch was not read: the check could not run, which is never in order and never urgent.
            return new HostCheckOutcome(DiagnosisStatus::NotChecked, 'switch_unreadable', array_values($unread), array('plugins' => array_keys($unread)));
        }
        if (array() === $slugs) {
            return new HostCheckOutcome(DiagnosisStatus::Ok, self::PROPERTIES[$this->flag][2]);
        }
        // A second step of another plugin that is on locks the sign-in through the sign-in service: an
        // error, not a hint (ANF-WP-210).
        return new HostCheckOutcome($locks ? DiagnosisStatus::Error : DiagnosisStatus::Hint, self::PROPERTIES[$this->flag][1], $names, array('plugins' => $slugs));
    }
}
