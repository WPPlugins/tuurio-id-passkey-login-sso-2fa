<?php

/**
 * A website session as the system binding hands it to the core.
 *
 * Use cases UC-12, UC-13 and UC-14. Requirements ANF-KERN-202 (the core keeps its data for every
 * session that began through Tuurio) and ANF-KERN-206.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Names the host's session, its account and the record the core stored with it.
 */
final class HostSession
{
    /**
     * Creates the session view.
     *
     * @param string      $id      The host's identifier of the session; opaque to the core.
     * @param AccountRef  $account The account signed in by the session.
     * @param string|null $record  The record the core stored with the session, or null if the session
     *                             did not begin through Tuurio.
     */
    public function __construct(public readonly string $id, public readonly AccountRef $account, public readonly ?string $record)
    {
    }
}
