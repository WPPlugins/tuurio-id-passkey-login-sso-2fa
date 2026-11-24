<?php

/**
 * The answer to a request for information or deletion about a person.
 *
 * Use case UC-26. Requirement ANF-KERN-633: information and deletion are complete, what stays is named
 * with its reason, and neither ends incomplete without notice.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Names the data of each source, the sources that did not finish, and the sources that must be asked
 * again to go on.
 */
final class PersonalDataReport
{
    /**
     * Creates the report.
     *
     * @param array<string, list<PersonalDataItem>> $items          By source name: the data listed, or
     *                                                              after a deletion the data kept.
     * @param list<string>                          $failedSources  The sources that did not finish.
     * @param array<string, string>                 $resumeAfter    By source name, the marker of a source
     *                                                              that answered part and must be asked
     *                                                              again ({@see PersonalDataContinues}).
     */
    public function __construct(public readonly array $items, public readonly array $failedSources, public readonly array $resumeAfter = [])
    {
    }
    /**
     * Tells whether every source finished.
     *
     * @return bool True if no source failed and none must be continued; false means the binding tells
     *              the requester that the answer is incomplete.
     */
    public function isComplete(): bool
    {
        return $this->failedSources === [] && $this->resumeAfter === [];
    }
    /**
     * Tells whether the request must be asked again to be complete.
     *
     * @return bool True if a source answered part; the binding then shows that the answer goes on and
     *              asks again with {@see self::continuation()}.
     */
    public function mustContinue(): bool
    {
        return $this->resumeAfter !== [];
    }
    /**
     * Returns the request that continues this answer.
     *
     * @param PersonQuery $person The request this report answered.
     *
     * @return PersonQuery The same person with the markers of the sources that go on, among them the
     *                     identity the core resolved ({@see PersonalDataRequests::IDENTITY}); the binding
     *                     keeps every marker as it is.
     */
    public function continuation(\TuurioId\Core\Binding\Api\PersonQuery $person): \TuurioId\Core\Binding\Api\PersonQuery
    {
        return new \TuurioId\Core\Binding\Api\PersonQuery($person->account, $person->email, $this->resumeAfter);
    }
}
