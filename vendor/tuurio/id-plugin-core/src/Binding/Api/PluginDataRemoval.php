<?php

/**
 * Deleting everything the plugin stored, when the plugin is removed.
 *
 * Use case UC-05 (steps 3, 5, 6, F1, F3). Requirement ANF-KERN-629: after the lock query and after every
 * session through Tuurio ended, the core deletes account links, waiting room, open requests, settings,
 * access data and log of the plugin; website accounts stay.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Implemented by the system binding, which knows every place it stores data for the core.
 *
 * The core decides when: only after it ended the sessions through Tuurio. The binding deletes, if
 * possible in one step: the links ({@see LinkStore}), the settings with the access data
 * ({@see SettingsSource}), the short-lived and the durable entries ({@see ShortLivedStore},
 * {@see DurableStore}), the log ({@see AuditLog}) and the records the core kept with sessions, and any
 * table it created for them. It changes no website account and no data of other plugins. The contract
 * test `PluginDataRemovalContract` holds what can be checked through the interfaces.
 */
interface PluginDataRemoval
{
    /**
     * Deletes every piece of data the plugin stored.
     *
     * Deleting when nothing is stored is not an error.
     *
     * @throws \RuntimeException If the host fails; the message names what could not be deleted, and the
     *                           core reports it (ANF-KERN-633: never incomplete without notice).
     */
    public function removeAllData(): void;
}
