<?php

/**
 * A module of the core that keeps data about persons and answers requests for information and deletion.
 *
 * Use case UC-26. Requirement ANF-KERN-633: account link, data from Tuurio, waiting room, open
 * operations and log entries are listed completely and deleted on request; what must stay is named with
 * its reason.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Implemented by the core's modules; the system binding calls them only through
 * {@see PersonalDataRequests}.
 */
interface PersonalDataSource
{
    /**
     * Returns the source's name, which stays the same across versions.
     *
     * @return string For example `account_links`.
     */
    public function name(): string;
    /**
     * Lists every piece of data the module keeps about the person.
     *
     * @param PersonQuery $person The person.
     *
     * @return list<PersonalDataItem> The data; empty if there is none.
     *
     * @throws \RuntimeException If the module could not read everything; the request then counts as
     *                           incomplete.
     */
    public function export(\TuurioId\Core\Binding\Api\PersonQuery $person): array;
    /**
     * Deletes every piece of data the module keeps about the person, except what it must keep.
     *
     * @param PersonQuery $person The person.
     *
     * @return list<PersonalDataItem> The data kept, each with its reason; empty if everything was
     *                                deleted.
     *
     * @throws \RuntimeException If the module could not delete everything it should; the request then
     *                           counts as incomplete.
     */
    public function erase(\TuurioId\Core\Binding\Api\PersonQuery $person): array;
}
