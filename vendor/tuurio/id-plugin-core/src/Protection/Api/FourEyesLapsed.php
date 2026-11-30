<?php

/**
 * The hint the requester sees in the plugin after a four-eyes request lapsed.
 *
 * Use case UC-25, errors F1 to F5. Requirements ANF-KERN-424 (after a lapse the requester sees that the
 * request lapsed, that nothing was carried out and that the change is to be asked for again; there is no
 * other way) and ANF-KERN-137 (kept for at most 24 hours).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Names the change that was asked for and when its request lapsed; the binding shows
 * {@see self::message()} with the summary as its value.
 */
final class FourEyesLapsed
{
    /**
     * Creates the hint.
     *
     * @param UserMessage  $summary           What was asked for, as the request named it.
     * @param list<string> $summaryParameters The values of the summary's placeholders.
     * @param int          $lapsedAt          When the request lapsed (UTC seconds).
     */
    public function __construct(public readonly UserMessage $summary, public readonly array $summaryParameters, public readonly int $lapsedAt)
    {
    }
    /**
     * Returns the sentence of the hint.
     *
     * @return UserMessage {@see UserMessage::FourEyesLapsedHint}; its value is the summary, written as
     *                     `MessageValues::change()` writes a change.
     */
    public function message(): UserMessage
    {
        return UserMessage::FourEyesLapsedHint;
    }
}
