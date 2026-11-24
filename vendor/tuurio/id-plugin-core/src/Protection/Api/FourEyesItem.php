<?php

/**
 * One open request as the settings page shows it.
 *
 * Use case UC-25, steps 4 and 6, error F2. Requirements ANF-KERN-423 (what exactly, which effect, who,
 * when, until when), ANF-KERN-424 (withdrawal) and ANF-KERN-429 (each decision is a form with a
 * protection value).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * The request with the buttons the current account may use.
 *
 * The system binding shows {@see self::$summary} with its parameters, the requester, the times and,
 * per allowed decision, a button in a form sent with `POST` to its address that calls
 * {@see FourEyesApproval::decide()}: hidden field {@see FormTokens::FIELD} with
 * {@see self::$formToken}, field {@see FourEyesApproval::CHOICE_FIELD} with
 * {@see FourEyesApproval::CHOICE_APPROVE}, {@see FourEyesApproval::CHOICE_REJECT} or
 * {@see FourEyesApproval::CHOICE_WITHDRAW}. Values that come from outside, such as names, are encoded
 * for the page by the binding (ANF-KERN-433).
 */
final class FourEyesItem
{
    /**
     * Creates the item.
     *
     * @param string       $id                The request's identifier.
     * @param UserMessage  $summary           What exactly happens, with which effect.
     * @param list<string> $summaryParameters The values of its placeholders.
     * @param AccountRef   $requester         Who asked for it.
     * @param int          $createdAt         When.
     * @param int          $expiresAt         Until when.
     * @param bool         $mayApprove        True if the current account may approve or reject it.
     * @param bool         $mayWithdraw       True if the current account asked for it and may withdraw
     *                                        it.
     * @param FormToken    $formToken         The protection value of the item's form.
     */
    public function __construct(public readonly string $id, public readonly UserMessage $summary, public readonly array $summaryParameters, public readonly AccountRef $requester, public readonly int $createdAt, public readonly int $expiresAt, public readonly bool $mayApprove, public readonly bool $mayWithdraw, public readonly \TuurioId\Core\Protection\Api\FormToken $formToken)
    {
    }
}
