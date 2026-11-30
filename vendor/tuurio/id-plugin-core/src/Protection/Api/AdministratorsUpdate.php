<?php

/**
 * The update that discards what an earlier version stored for the chosen "second administrator" and
 * for the confirmation link of a single administrator.
 *
 * Use case UC-04, steps 1 and 3; UC-25 F6. Requirements ANF-KERN-426 (d) (no office that is chosen,
 * accepted, ended or given back; the point follows the accounts and their links), ANF-KERN-425 (no
 * confirmation link; the approval works only while another account can approve) and ANF-KERN-627 (an
 * update takes the stored data over completely or not at all and never weakens settings in silence).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\SettingsMigration;
use TuurioId\Core\Shared\Api\GuardedLogger;
/**
 * Removes the stored office, its tick and the confirmation links, and checks the four-eyes approval.
 *
 * The binding uses it twice in its update: as a {@see SettingsMigration} it hands it to
 * {@see \TuurioId\Core\Settings\Api\Lifecycle}, which removes the tick of the former point (d) in the
 * one write of the update; afterwards it calls {@see self::run()}. Both steps change only what an
 * earlier version left, so a second call changes nothing and a failed update is simply run again.
 *
 * Nothing is converted: who was chosen as the second administrator gives no right and no state under
 * the current rule, where every usable linked administrator of the installation counts
 * ({@see FurtherAdministrators}). An approval that was switched on and has no other account that can
 * approve is switched off here as at every other occasion, with its log entry, e-mails and warning, so
 * the update never leaves it weaker in silence.
 *
 * ```php
 * $update = new AdministratorsUpdate($durable, $fourEyes, $log);
 * $lifecycle = new Lifecycle(..., migrations: [$update]);
 * $lifecycle->updated($previousVersion);
 * $update->run();
 * ```
 */
final class AdministratorsUpdate implements SettingsMigration
{
    /**
     * Collection of the durable store in which an earlier version kept the chosen second administrator.
     */
    public const LEGACY_COLLECTION = 'second-administrator';
    /**
     * Number of entries read per page when counting what is discarded.
     */
    private const PAGE = 100;
    /**
     * The log, guarded against failures of the host's logger.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the update.
     *
     * @param DurableStore     $durable  The durable store.
     * @param FourEyesApproval $fourEyes The four-eyes approval.
     * @param LoggerInterface  $logger   The log.
     */
    public function __construct(private readonly DurableStore $durable, private readonly \TuurioId\Core\Protection\Api\FourEyesApproval $fourEyes, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Applies to every earlier version: it removes one stored field if it is there and nothing else.
     *
     * @param string $previousVersion The version before the update.
     *
     * @return bool Always true.
     */
    public function appliesTo(string $previousVersion): bool
    {
        return \true;
    }
    /**
     * Removes the tick of the former point (d), which nobody ticks any more.
     *
     * @param array<string, mixed> $stored The settings as stored.
     *
     * @return array<string, mixed> The field with null if it is stored; otherwise nothing.
     */
    public function migrate(array $stored): array
    {
        return ($stored[CoreSettings::LEGACY_HARDENING_SECOND_ADMIN] ?? null) === null ? [] : [CoreSettings::LEGACY_HARDENING_SECOND_ADMIN => null];
    }
    /**
     * Discards the stored office and the confirmation links and checks whether the approval still works.
     *
     * The office goes first and in one step of the store; each removed link is logged as lapsed; the
     * check of the approval comes last, so a failure before it leaves the approval as it was.
     *
     * @return array{office_entries: int, links: int, approval_works: bool} What was discarded, and
     *                                                                       whether the approval is
     *                                                                       switched on and works
     *                                                                       afterwards.
     *
     * @throws \RuntimeException If a store, the settings or the accounts cannot be read or written; the
     *                           update is then run again.
     */
    public function run(): array
    {
        $office = 0;
        $after = null;
        do {
            $page = $this->durable->entries(self::LEGACY_COLLECTION, $after, self::PAGE);
            foreach ($page as $entry) {
                $after = $entry->key;
                $office++;
            }
        } while ($page !== []);
        if ($office > 0) {
            $this->durable->clear(self::LEGACY_COLLECTION);
        }
        $links = $this->fourEyes->voidLegacyLinks('update: confirmation links are no longer used');
        $works = $this->fourEyes->ensureEffective();
        $this->logger->info('tuurio-id.administrators-update.done', ['office_entries' => $office, 'links' => $links, 'approval_works' => $works]);
        return ['office_entries' => $office, 'links' => $links, 'approval_works' => $works];
    }
}
