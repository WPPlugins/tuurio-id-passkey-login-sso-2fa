<?php

/**
 * Takes the values an earlier version stored for the entry points of the system itself over into the
 * settings of their area, once, and keeps the note about it for the start page.
 *
 * Use case UC-02 and the update of the plugin (UC-05). Requirement ANF-KERN-607, its parts on entry
 * points and on the update (no setting of its own for an entry point of the system itself; on the update
 * the stricter state per area, the values of those entry points removed in the same write, also the
 * value of one the website does not offer now and a stored role; the values of other extensions' entry
 * points stay; a changed area or a removed value that differed from the area afterwards is logged and
 * shown as a line of the second block of the start page until an administrator confirms it),
 * ANF-KERN-144 criterion (7) (after the takeover a stored value of such an entry point has no effect),
 * ANF-KERN-627 (completely or not at all), ANF-KERN-615 (the one write path) and ANF-KERN-638 (b).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\EntryPoints;
use TuurioId\Core\Diagnostics\Api\OpenItem;
use TuurioId\Core\Diagnostics\Api\OpenItemSource;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Runs the takeover and reads and ends its note.
 *
 * The takeover hangs on the mark {@see CoreSettings::SYSTEM_ENTRIES_TAKEN_OVER}, not on a version: the
 * binding calls {@see self::run()} while {@see self::due()} says so, also when the stored version is
 * already the current one. One write of the one write path stores the stricter state of every area
 * concerned, removes the values of the entry points of the system and sets the mark; a second run finds
 * the mark under the lock of the write path and writes nothing. A failed write leaves everything as it
 * was, so the next call tries again. A new installation has nothing to take over; its first run sets
 * only the mark.
 *
 * Which entry points belong to the system itself, the binding says in one place
 * ({@see EntryPoints::systemEntryPoints()}), also for one the website does not offer now. The values of
 * the entry points of other extensions stay as they are.
 *
 * The note names what changed for the people who register: an area that now puts new accounts into the
 * waiting room, an entry point whose people now wait although the area did not change, and a removed
 * role that differed from the role of the area. It is stored as the list of those facts
 * ({@see CoreSettings::ENTRIES_UPDATE_NOTE}); the log entry names the areas.
 *
 * Example:
 *
 *     $update = new SystemEntryUpdate($settings, $writer, $entryPoints, $clock, $logger, $readAsStored);
 *     if ($update->due()) {
 *         $update->run();
 *     }
 *     $items = $update->openItems();   // [] or one item 'update_note', not urgent
 *     $texts = $update->facts();       // the sentences of the note
 *     $update->done();                 // after an administrator confirmed it
 */
final class SystemEntryUpdate implements OpenItemSource
{
    /**
     * Fact of the note: an area now puts new accounts from the sign-in page or the registration into the
     * waiting room, because a stored value of one of them did.
     */
    public const WAITING = 'waiting';
    /**
     * Fact of the note: the area did not change, but new accounts from an entry point of the system that
     * were admitted at once now wait, as the area says.
     */
    public const STRICTER = 'stricter';
    /**
     * Fact of the note: a removed role of an entry point of the system differed from the role of the
     * area, which applies now.
     */
    public const ROLE = 'role';
    /**
     * The facts a note can hold, in the order the note shows them.
     */
    public const FACTS = \TuurioId\Core\Settings\Api\CoreSettings::ENTRIES_UPDATE_FACTS;
    private readonly LoggerInterface $logger;
    /**
     * Creates the takeover.
     *
     * @param CoreSettings          $settings     The settings, read afresh on every call.
     * @param SettingsWriter        $writer       The one write path of the settings (ANF-KERN-615).
     * @param EntryPoints|null      $entryPoints  The entry points the binding reports, or null for a
     *                                            binding without them, which has nothing to take over.
     * @param Clock                 $clock        The time the mark records.
     * @param LoggerInterface       $logger       The log.
     * @param (\Closure(): array<string, mixed>)|null $readAsStored Reads the settings as the binding stores
     *                                            them, without what its reading puts in place of a stored
     *                                            value; null if its reading puts nothing in place. A binding
     *                                            whose system fixes the role reports no role per entry
     *                                            point when it reads, so the takeover could not remove one
     *                                            without it.
     */
    public function __construct(private readonly \TuurioId\Core\Settings\Api\CoreSettings $settings, private readonly \TuurioId\Core\Settings\Api\SettingsWriter $writer, private readonly ?EntryPoints $entryPoints, private readonly Clock $clock, LoggerInterface $logger, private readonly ?\Closure $readAsStored = null)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Tells whether the takeover still has to run.
     *
     * @param array<string, mixed> $stored The settings as stored.
     *
     * @return bool True while the mark is missing.
     */
    public static function dueIn(array $stored): bool
    {
        $mark = $stored[\TuurioId\Core\Settings\Api\CoreSettings::SYSTEM_ENTRIES_TAKEN_OVER] ?? null;
        return !is_int($mark) || $mark <= 0;
    }
    /**
     * Tells whether the takeover still has to run, read afresh.
     *
     * @return bool True while the mark is missing.
     *
     * @throws \RuntimeException If the settings cannot be read.
     */
    public function due(): bool
    {
        return self::dueIn($this->settings->snapshot());
    }
    /**
     * Runs the takeover once.
     *
     * @return bool True if this call took over; false if the mark was already set, which writes nothing.
     *
     * @throws \RuntimeException If the binding cannot report its entry points or the settings cannot be
     *                           read or stored; then nothing changed and the next call tries again.
     */
    public function run(): bool
    {
        $system = $this->entryPoints?->systemEntryPoints() ?? [];
        $pools = [];
        foreach ($this->entryPoints?->entryPoints() ?? [] as $point) {
            $pools[$point->id] = $point->pool;
        }
        $report = null;
        try {
            $this->writer->change(function (array $stored) use ($system, $pools, &$report): array {
                if (!self::dueIn($stored)) {
                    return [];
                }
                $asStored = $this->readAsStored === null ? $stored : ($this->readAsStored)();
                [$fields, $report] = self::takenOver($stored, $asStored, $system, $pools);
                $fields[\TuurioId\Core\Settings\Api\CoreSettings::SYSTEM_ENTRIES_TAKEN_OVER] = $this->clock->now();
                return $fields;
            });
        } catch (\RuntimeException $failure) {
            // Only the class: the message of a store may carry stored values (ANF-KERN-631).
            $this->logger->error('tuurio-id.settings.system-entries-failed', ['error' => $failure::class]);
            throw $failure;
        }
        if ($report === null) {
            return \false;
        }
        $this->logger->info('tuurio-id.settings.system-entries-taken-over', $report);
        return \true;
    }
    /**
     * Returns the note while no administrator has confirmed it.
     *
     * @return list<OpenItem> One item {@see OpenItem::UPDATE_NOTE}, not urgent; empty if nothing is open.
     *
     * @throws \RuntimeException If the settings cannot be read.
     */
    public function openItems(): array
    {
        return $this->facts() === [] ? [] : [new OpenItem(OpenItem::UPDATE_NOTE, 1, \false)];
    }
    /**
     * Returns the sentences of the note while it is open.
     *
     * @return list<UserMessage> One sentence per fact, in the order of {@see self::FACTS}; empty if
     *                           nothing is open.
     *
     * @throws \RuntimeException If the settings cannot be read.
     */
    public function facts(): array
    {
        $note = self::noteIn($this->settings->snapshot());
        $texts = [self::WAITING => UserMessage::UpdateNoteEntriesWaiting, self::STRICTER => UserMessage::UpdateNoteEntriesStricter, self::ROLE => UserMessage::UpdateNoteEntriesRole];
        return array_map(static fn(string $fact): UserMessage => $texts[$fact], array_values(array_intersect(self::FACTS, $note)));
    }
    /**
     * Ends the note after an administrator confirmed it.
     *
     * The binding calls it only for an administrator of the installation, after the check of the form.
     *
     * @return bool True if a note was open and is ended.
     *
     * @throws \RuntimeException If the settings cannot be written.
     */
    public function done(): bool
    {
        $ended = \false;
        $this->writer->change(static function (array $stored) use (&$ended): array {
            if (!array_key_exists(\TuurioId\Core\Settings\Api\CoreSettings::ENTRIES_UPDATE_NOTE, $stored)) {
                return [];
            }
            $ended = self::noteIn($stored) !== [];
            return [\TuurioId\Core\Settings\Api\CoreSettings::ENTRIES_UPDATE_NOTE => null];
        });
        return $ended;
    }
    /**
     * Returns the facts of a stored note.
     *
     * @param array<string, mixed> $stored The settings as stored.
     *
     * @return list<string> The facts of {@see self::FACTS} the note holds; empty if none is stored or it
     *                      has another form.
     */
    public static function noteIn(array $stored): array
    {
        $note = $stored[\TuurioId\Core\Settings\Api\CoreSettings::ENTRIES_UPDATE_NOTE] ?? null;
        return \TuurioId\Core\Settings\Api\SettingsWriter::accepts(\TuurioId\Core\Settings\Api\CoreSettings::ENTRIES_UPDATE_NOTE, $note) && is_array($note) ? array_values(array_filter($note, 'is_string')) : [];
    }
    /**
     * Works out the fields of the takeover.
     *
     * The stricter state per area: an area stays as it is unless a stored value of an entry point of
     * the system says "waiting room" while the area admits at once; then the area puts new accounts into
     * the waiting room. The effect is judged on the settings as the binding reads them, so a role it
     * never applied names no difference; what is removed is judged on the settings as stored.
     *
     * @param array<string, mixed>  $stored   The settings as the binding reads them.
     * @param array<string, mixed>  $asStored The settings as the binding stores them.
     * @param list<string>          $system   The entry points of the system itself.
     * @param array<string, string> $pools    The pool of each entry point reported now.
     *
     * @return array{0: array<string, mixed>, 1: array{areas_waiting: list<string>, values_removed: int, facts: list<string>}}
     *         The fields to write and what the log entry names.
     */
    private static function takenOver(array $stored, array $asStored, array $system, array $pools): array
    {
        $fields = [];
        $admit = is_array($stored[\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_AUTO_CREATE] ?? null) ? $stored[\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_AUTO_CREATE] : [];
        $byArea = [];
        foreach ($admit as $key => $value) {
            [$area, $entry] = self::split((string) $key);
            if (in_array($entry, $system, \true) && is_bool($value)) {
                $byArea[$area][] = $value;
            }
        }
        $areaValues = $stored[\TuurioId\Core\Settings\Api\CoreSettings::AUTO_CREATE] ?? null;
        $areaMap = is_array($areaValues) ? $areaValues : [];
        $changedAreas = [];
        $facts = [];
        foreach ($byArea as $area => $values) {
            // An area named by digits, as a site of a network, comes back as an integer key.
            $area = (string) $area;
            $before = self::areaAdmits($areaValues, $area);
            $after = $before && !in_array(\false, $values, \true);
            if ($after !== $before) {
                $areaMap[$area] = \false;
                $changedAreas[] = $area;
                $facts[self::WAITING] = \true;
            } elseif (in_array(!$after, $values, \true)) {
                $facts[self::STRICTER] = \true;
            }
        }
        if ($changedAreas !== []) {
            $fields[\TuurioId\Core\Settings\Api\CoreSettings::AUTO_CREATE] = $areaMap;
        }
        $roles = is_array($stored[\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_DEFAULT_ROLE] ?? null) ? $stored[\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_DEFAULT_ROLE] : [];
        foreach ($roles as $key => $role) {
            [$area, $entry] = self::split((string) $key);
            if (in_array($entry, $system, \true) && is_string($role) && $role !== '' && $role !== self::areaRole($stored, $area, $pools[$entry] ?? null)) {
                $facts[self::ROLE] = \true;
            }
        }
        $removed = 0;
        foreach ([\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_AUTO_CREATE, \TuurioId\Core\Settings\Api\CoreSettings::ENTRY_DEFAULT_ROLE] as $name) {
            $map = $asStored[$name] ?? null;
            if (!is_array($map)) {
                continue;
            }
            $kept = array_filter($map, static fn(int|string $key): bool => !in_array(self::split((string) $key)[1], $system, \true), \ARRAY_FILTER_USE_KEY);
            if (count($kept) !== count($map)) {
                $removed += count($map) - count($kept);
                $fields[$name] = $kept === [] ? null : $kept;
            }
        }
        $note = array_values(array_intersect(self::FACTS, array_keys($facts)));
        if ($note !== []) {
            $fields[\TuurioId\Core\Settings\Api\CoreSettings::ENTRIES_UPDATE_NOTE] = $note;
        }
        return [$fields, ['areas_waiting' => $changedAreas, 'values_removed' => $removed, 'facts' => $note]];
    }
    /**
     * Tells whether an area admits new accounts at once, as {@see \TuurioId\Core\AccountLink\Api\AccountSettings::autoCreate()}
     * reads the setting of the area.
     *
     * @param mixed  $value The stored value of {@see CoreSettings::AUTO_CREATE}.
     * @param string $area  The area.
     *
     * @return bool The value for the area; true if none is stored.
     */
    private static function areaAdmits(mixed $value, string $area): bool
    {
        if (is_array($value)) {
            $value = $value[$area] ?? null;
        }
        return is_bool($value) ? $value : \true;
    }
    /**
     * Returns the role of an area for a pool, as the settings are read.
     *
     * @param array<string, mixed> $stored The settings as the binding reads them.
     * @param string               $area   The area.
     * @param string|null          $pool   The pool, or null for an entry point not reported now; then no
     *                                     role of the area is known and every stored role differs.
     *
     * @return string|null The role, or null.
     */
    private static function areaRole(array $stored, string $area, ?string $pool): ?string
    {
        $roles = $stored[\TuurioId\Core\Settings\Api\CoreSettings::DEFAULT_ROLE] ?? null;
        if ($pool === null || !is_array($roles)) {
            return null;
        }
        $role = $roles[$area . '|' . $pool] ?? $roles[$pool] ?? null;
        return is_string($role) && $role !== '' ? $role : null;
    }
    /**
     * Splits a key `area|entry`.
     *
     * @param string $key The key.
     *
     * @return array{0: string, 1: string} The area and the entry point; the entry point is empty for a
     *                                     key of another form.
     */
    private static function split(string $key): array
    {
        $parts = explode('|', $key, 2);
        return [$parts[0], $parts[1] ?? ''];
    }
}
