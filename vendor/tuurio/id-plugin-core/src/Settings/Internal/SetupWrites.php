<?php

/**
 * The guarded writes of the setup: one at a time, decided on the settings as stored, read back.
 *
 * Use cases UC-01, steps 4 to 7, and UC-05. Requirements ANF-KERN-602 (the tenant rule and the rights
 * hold for the write itself; N2: the data of the previous setup are replaced in the same step),
 * ANF-KERN-603 (a check marks only the access data it checked), ANF-KERN-615 (the one write path),
 * ANF-KERN-142 (check the result after writing; on a deviation undo only the own change) and
 * ANF-KERN-136 (one indivisible step decides).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Internal;

use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\SettingsWriter;
use TuurioId\Core\Shared\Api\RandomSource;
/**
 * Runs one write of the setup's own settings (tenant domain, client ID, client secret, identifier of
 * the access data, mark of the passed check and what the guided setup keeps) so that no other write of
 * the setup comes between its decision and its effect.
 *
 * Why: the setup decides on several settings together — whether access data of this tenant domain may
 * still be taken over, whether a check concerns the access data stored now, whether the acting account
 * still administers the installation — and the network requests of a check take seconds. Deciding
 * before the write and writing later lets a second request of the setup slip in between, and the write path
 * alone cannot prevent that, because the binding's settings offer no
 * conditional write. So every write of the setup holds one lock in the short-lived store, which offers
 * an indivisible "store if absent" ({@see ShortLivedStore::add()}); the lock is held only for reading,
 * deciding, writing and reading back, never during a request to Tuurio. A step that finds the lock
 * taken writes nothing and says so ({@see SetupWriteResult::Busy}); the lock expires on its own if a
 * request dies while holding it.
 *
 * How: the decision receives the settings as stored right now and returns the fields to write, or
 * nothing. After writing, the fields are read back; if one differs — a hook of the host or another
 * plugin changed it on the way — every field that still holds the own value is set
 * back to its value before the write, or removed if it had none or one the write path does not take;
 * fields someone else changed stay as they are (ANF-KERN-142). Nothing is retried.
 */
final class SetupWrites
{
    /**
     * Store key of the lock of the setup's writes.
     */
    public const LOCK_KEY = 'tuurio-id:setup:lock';
    /**
     * Longest time a lock is held if its request dies: 30 seconds (far longer than reading
     * and writing settings, short enough that the administrator can try again at once).
     */
    public const LOCK_SECONDS = 30;
    /**
     * Creates the guarded writes.
     *
     * @param SettingsWriter  $writer   The one write path of the settings.
     * @param CoreSettings    $settings The settings, read for the read-back.
     * @param ShortLivedStore $store    Holds the lock.
     * @param RandomSource    $random   Source of the lock's owner value.
     */
    public function __construct(private readonly SettingsWriter $writer, private readonly CoreSettings $settings, private readonly ShortLivedStore $store, private readonly RandomSource $random)
    {
    }
    /**
     * Decides and writes one change of the setup under the lock and reads it back.
     *
     * @param \Closure(array<string, mixed>): array<string, mixed> $decide Receives the settings as
     *                                                                     stored now and returns the
     *                                                                     fields to write; an empty
     *                                                                     result writes nothing.
     * @param array<string, mixed>|null                            $before Receives the settings the
     *                                                                     decision saw; empty if the
     *                                                                     lock was taken.
     * @param (\Closure(): bool)|null $valid Checks the acting session before and after a client change.
     *
     * @param-out array<string, mixed> $before
     *
     * @return SetupWriteResult How the write ended.
     *
     * @throws \TuurioId\Core\Shared\Api\InvalidInput If the decision returns a field the write path does
     *                                                not take; then nothing is written.
     * @throws \RuntimeException                      If the store or the settings fail; a write that
     *                                                failed changed nothing.
     */
    public function apply(\Closure $decide, ?array &$before = null, ?\Closure $valid = null): \TuurioId\Core\Settings\Internal\SetupWriteResult
    {
        $before = [];
        $owner = bin2hex($this->random->bytes(16));
        if (!$this->store->add(self::LOCK_KEY, $owner, self::LOCK_SECONDS)) {
            return \TuurioId\Core\Settings\Internal\SetupWriteResult::Busy;
        }
        try {
            $seen = [];
            $written = $this->writer->change(static function (array $stored) use ($decide, &$seen, $valid): array {
                $seen = $stored;
                $fields = $decide($stored);
                return $valid === null || $valid() ? $fields : [];
            });
            $before = $seen;
            if ($written === []) {
                return \TuurioId\Core\Settings\Internal\SetupWriteResult::Unchanged;
            }
            if ($this->settings->holds($written) && ($valid === null || $valid())) {
                return \TuurioId\Core\Settings\Internal\SetupWriteResult::Written;
            }
            $this->writer->change(static function (array $stored) use ($written, $seen): array {
                $undo = [];
                foreach ($written as $name => $value) {
                    if (self::holdsOwn($stored, $name, $value)) {
                        $earlier = $seen[$name] ?? null;
                        $undo[$name] = SettingsWriter::accepts($name, $earlier) ? $earlier : null;
                    }
                }
                return $undo;
            });
            return \TuurioId\Core\Settings\Internal\SetupWriteResult::Undone;
        } finally {
            $this->release($owner);
        }
    }
    /**
     * Tells whether a setting still holds what the own write left.
     *
     * @param array<string, mixed> $stored The settings as stored now.
     * @param string               $name   The setting.
     * @param mixed                $value  The written value; null for a removed setting.
     *
     * @return bool True if the value is stored unchanged, or the removed setting is still absent.
     */
    private static function holdsOwn(array $stored, string $name, mixed $value): bool
    {
        return $value === null ? !isset($stored[$name]) : array_key_exists($name, $stored) && $stored[$name] === $value;
    }
    /**
     * Releases the lock if it is still the own one.
     *
     * A store that fails here leaves the lock to expire after {@see self::LOCK_SECONDS}; the result of
     * the write stands.
     *
     * @param string $owner The own lock value.
     */
    private function release(string $owner): void
    {
        try {
            if ($this->store->get(self::LOCK_KEY) === $owner) {
                $this->store->delete(self::LOCK_KEY);
            }
        } catch (\RuntimeException) {
            // The lock expires on its own.
        }
    }
}
