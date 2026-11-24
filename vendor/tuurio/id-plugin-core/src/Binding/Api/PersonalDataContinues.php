<?php

/**
 * A source's signal that it answered only part of a request for information about a person and must be
 * asked again.
 *
 * Use case UC-26. Requirement ANF-KERN-633 (criterion 3: with very many log entries about a person the
 * information is complete, or shows visibly that it must be continued).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Thrown by {@see PersonalDataSource::export()} or {@see PersonalDataSource::erase()} when the source
 * stopped after a fixed amount of work, so that one request cannot exceed the time a request of the
 * host may take.
 *
 * {@see PersonalDataRequests} keeps the part already answered, names the source in
 * {@see PersonalDataReport::$resumeAfter} with the marker, and the binding asks again with that marker in
 * {@see PersonQuery::$resumeAfter}. The report then does not count as complete, so the answer never ends
 * incomplete without notice.
 */
final class PersonalDataContinues extends \RuntimeException
{
    /**
     * Creates the signal.
     *
     * @param list<PersonalDataItem> $items  The part answered so far.
     * @param string                 $marker Where the source goes on, in a form only the source reads;
     *                                       at most 255 printable ASCII characters.
     *
     * @throws \InvalidArgumentException If the marker has another form.
     */
    public function __construct(public readonly array $items, public readonly string $marker)
    {
        if (preg_match('/^[\x21-\x7E]{1,255}$/D', $marker) !== 1) {
            throw new \InvalidArgumentException('A continuation marker has another form');
        }
        parent::__construct('The source answered part of the request and goes on after its marker');
    }
}
