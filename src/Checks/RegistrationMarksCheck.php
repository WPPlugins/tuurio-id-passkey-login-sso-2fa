<?php

/**
 * Check of the diagnosis: roles and taxonomies for users that come from no taken-over family.
 *
 * Use case UC-03 steps 1 to 4. Requirement ANF-WP-211 (a role that does not come from WordPress and a
 * taxonomy for users mark an own registration of an active plugin). WordPress keeps no owner of a role or
 * taxonomy, so the check names them without a plugin.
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
use TuurioId\WordPress\OtherPlugins\Families;
/**
 * Names the roles that are neither WordPress's nor of a taken-over family, and the taxonomies for users
 * outside the families; the values hold both lists (or `–`).
 */
final class RegistrationMarksCheck implements HostDiagnosisCheck
{
    /**
     * The check's identifier in the diagnosis.
     */
    public const ID = 'WP-211-MARKS';
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return self::ID;
    }
    /**
     * {@inheritDoc}
     */
    public function source(): string
    {
        return 'roles of WordPress and taxonomies for users';
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        $roles = array_values(array_diff(array_map('strval', array_keys(wp_roles()->roles)), Families::WORDPRESS_ROLES, Families::FAMILY_ROLES));
        $taxa = array_values(array_diff(array_map('strval', get_object_taxonomies('user')), Families::FAMILY_TAXONOMIES));
        if (array() === $roles && array() === $taxa) {
            return new HostCheckOutcome(DiagnosisStatus::Ok, 'registration_marks_none');
        }
        return new HostCheckOutcome(DiagnosisStatus::Hint, 'registration_marks', array(array() === $roles ? '–' : implode(', ', $roles), array() === $taxa ? '–' : implode(', ', $taxa)), array('roles' => $roles, 'taxonomies' => $taxa));
    }
}
