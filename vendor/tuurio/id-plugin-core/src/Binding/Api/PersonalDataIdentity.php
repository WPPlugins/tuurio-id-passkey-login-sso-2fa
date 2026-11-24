<?php

/**
 * A source whose data decide who a person is for the other sources.
 *
 * Use case UC-26. Requirement ANF-KERN-633: information and deletion are complete; a deletion must not
 * remove what identifies the person before every other source has found its data with it.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Implemented by the account module's sources, which hold the links between website accounts and Tuurio
 * accounts.
 *
 * {@see PersonalDataRequests} calls {@see self::identify()} of every such source before it asks any
 * source, and hands the resolved {@see PersonQuery} to all of them. In a deletion it asks these sources
 * last, and only when every other source has finished; otherwise it names them as going on, so the
 * links are still there to resolve the person when the request is asked again.
 */
interface PersonalDataIdentity extends \TuurioId\Core\Binding\Api\PersonalDataSource
{
    /**
     * Adds the website accounts and Tuurio accounts that belong to the person.
     *
     * @param PersonQuery $person The person, possibly with an identity resolved already.
     *
     * @return PersonQuery The same request with the joined identity ({@see PersonQuery::withIdentity()}).
     *
     * @throws \RuntimeException If the store fails; the request then counts as incomplete.
     */
    public function identify(\TuurioId\Core\Binding\Api\PersonQuery $person): \TuurioId\Core\Binding\Api\PersonQuery;
}
