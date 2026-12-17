<?php

/**
 * The three figures of the start page.
 *
 * Use cases UC-03 and UC-20. Requirement ANF-KERN-638 (a1): the connection to Tuurio with its result
 * and the time of the last check, the number of linked accounts and of those that administer the
 * installation, and the number of people in the waiting room. The figure of the connection is "in
 * order" only if the checks D1, D2, D3, D11 and D12 ran and are in order; a check that could not run
 * never counts as in order (ANF-KERN-621, ANF-KERN-746 (f)).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

/**
 * Holds the figures of {@see StartFacts::$figures}; it only describes.
 *
 * The numbers are those of the whole installation. Which link belongs to which figure is the
 * binding's.
 *
 * Example: `$figures = StartFigures::of($report->results, 12, 2, 0);`
 */
final class StartFigures
{
    /**
     * Creates the figures.
     *
     * @param DiagnosisStatus      $connection          The result of the checks of the connection
     *                                                  ({@see DiagnosisResult::CONNECTION}) together:
     *                                                  in order only if every one of them ran and is
     *                                                  in order.
     * @param DiagnosisResult|null $connectionResult    The result that decides the figure, whose
     *                                                  sentence names what is wrong; null while the
     *                                                  connection is in order, and for a check of the
     *                                                  connection the diagnosis does not hold.
     * @param int|null             $connectionCheckedAt When the connection was last checked, in
     *                                                  seconds since the epoch: the oldest time among
     *                                                  the checks of the connection, because a check
     *                                                  may show a stored result; null if none of them
     *                                                  has a result.
     * @param int                  $linked              The number of linked accounts the website
     *                                                  still has.
     * @param int                  $administrators      How many of them are usable and administer the
     *                                                  installation.
     * @param int                  $waiting             The number of people in the waiting room.
     */
    public function __construct(public readonly \TuurioId\Core\Diagnostics\Api\DiagnosisStatus $connection, public readonly ?\TuurioId\Core\Diagnostics\Api\DiagnosisResult $connectionResult, public readonly ?int $connectionCheckedAt, public readonly int $linked, public readonly int $administrators, public readonly int $waiting)
    {
    }
    /**
     * Reads the figure of the connection from the results of a diagnosis and adds the numbers.
     *
     * The order decides which result is named: an error first, because it says what is wrong; then
     * a check that could not run or that the diagnosis does not hold, because nobody then knows
     * whether the sign-in works; then a hint. Only without any of them the connection is in order.
     *
     * @param list<DiagnosisResult> $results        The results of the diagnosis.
     * @param int                   $linked         The number of linked accounts.
     * @param int                   $administrators How many of them administer the installation.
     * @param int                   $waiting        The number of people in the waiting room.
     *
     * @return self The figures.
     */
    public static function of(array $results, int $linked, int $administrators, int $waiting): self
    {
        $found = [];
        foreach ($results as $result) {
            if (in_array($result->check, \TuurioId\Core\Diagnostics\Api\DiagnosisResult::CONNECTION, \true)) {
                $found[$result->check] ??= $result;
            }
        }
        $missing = count($found) < count(\TuurioId\Core\Diagnostics\Api\DiagnosisResult::CONNECTION);
        $first = static function (\TuurioId\Core\Diagnostics\Api\DiagnosisStatus $status) use ($found): ?\TuurioId\Core\Diagnostics\Api\DiagnosisResult {
            foreach (\TuurioId\Core\Diagnostics\Api\DiagnosisResult::CONNECTION as $check) {
                if (($found[$check] ?? null)?->status === $status) {
                    return $found[$check];
                }
            }
            return null;
        };
        $error = $first(\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error);
        $notChecked = $first(\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked);
        $hint = $first(\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Hint);
        [$status, $deciding] = match (\true) {
            $error !== null => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error, $error],
            $notChecked !== null || $missing => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked, $notChecked],
            $hint !== null => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Hint, $hint],
            default => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok, null],
        };
        $times = array_map(static fn(\TuurioId\Core\Diagnostics\Api\DiagnosisResult $result): int => $result->checkedAt, array_values($found));
        return new self($status, $deciding, $times === [] ? null : min($times), $linked, $administrators, $waiting);
    }
}
