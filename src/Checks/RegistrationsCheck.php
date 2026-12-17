<?php

/**
 * Check of the diagnosis: plugins with a registration of their own that is not taken over.
 *
 * Use case UC-03 steps 1 to 4, UC-10. Requirement ANF-WP-211 (own registrations are reported also
 * without an entry in the list of known plugins: callbacks on the hooks of a registration, accounts that
 * came into being past the own creation; a plugin whose registration is described is "taken over",
 * otherwise "own registration found, not taken over", with the lock on the server) and ANF-WP-511.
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
use TuurioId\WordPress\OtherPlugins\KnownPlugins;
use TuurioId\WordPress\Registrations\RegistrationsSeen;
/**
 * Names per plugin outside the taken-over families the hooks of a registration it hangs on and the
 * accounts it created past the plugin; in order, it names the active taken-over families.
 *
 * The values hold per plugin its name, its hooks (or `–`) and its accounts (or `–`)
 * ({@see \TuurioId\WordPress\HostDiagnosisTexts::LISTS}); the details its folder.
 */
final class RegistrationsCheck implements HostDiagnosisCheck
{
    /**
     * The check's identifier in the diagnosis.
     */
    public const ID = 'WP-211-REGISTRATIONS';
    /**
     * The finding of a plugin for which accounts were counted that came into being past the own
     * creation ({@see RegistrationsSeen}): a measured conflict (ANF-WP-211), unlike a callback alone.
     */
    public const ACCOUNTS_ID = 'WP-211-ACCOUNTS';
    /**
     * Creates the check.
     *
     * @param CallbackOwners $owners Finds the plugins on the hooks of a registration.
     */
    public function __construct(private readonly \TuurioId\WordPress\Checks\CallbackOwners $owners)
    {
    }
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
        return 'callbacks on the hooks of a registration and accounts created past the plugin';
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        $found = array();
        foreach ($this->owners->on(Families::REGISTRATION_HOOKS) as $folder => $hooks) {
            if (!Families::taken_over($folder)) {
                $found[$folder]['hooks'] = implode(', ', $hooks);
            }
        }
        foreach (RegistrationsSeen::all() as $folder => $seen) {
            $found[$folder]['accounts'] = $seen['count'] . ' (' . (array() === $seen['roles'] ? '–' : implode(', ', $seen['roles'])) . ', ' . $seen['last'] . ')';
        }
        if (array() === $found) {
            return new HostCheckOutcome(DiagnosisStatus::Ok, 'registrations_taken_over', array(self::families()));
        }
        $values = array();
        foreach ($found as $folder => $marks) {
            array_push($values, $this->owners->name((string) $folder), $marks['hooks'] ?? '–', $marks['accounts'] ?? '–');
        }
        return new HostCheckOutcome(DiagnosisStatus::Hint, 'registration_not_taken_over', $values, array('plugins' => array_map('strval', array_keys($found))));
    }
    /**
     * Returns the names of the active taken-over families, WordPress's own registration first.
     *
     * @return string The names, separated by commas.
     */
    private static function families(): string
    {
        $names = array('WordPress');
        foreach (Families::FOLDERS as $folder => $family) {
            if (self::active($folder) && !in_array($family, $names, \true)) {
                $names[] = $family;
            }
        }
        return implode(', ', $names);
    }
    /**
     * Tells whether a plugin folder holds an active plugin.
     *
     * @param string $folder The plugin folder.
     *
     * @return bool True if a plugin of the folder is active on this site or in the whole network.
     */
    private static function active(string $folder): bool
    {
        foreach (KnownPlugins::active_files() as $file) {
            if (str_starts_with($file, $folder . '/')) {
                return \true;
            }
        }
        return \false;
    }
}
