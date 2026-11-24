<?php

/**
 * Who asked for a critical operation, and who approved it.
 *
 * Use cases UC-15 and UC-25, steps 4 to 6. Requirements ANF-KERN-421 (the Tuurio account of the
 * renewed sign-in), ANF-KERN-423 (both persons in notifications and the log) and ANF-KERN-408 (a new
 * link after the emergency access needs the Tuurio account that signed in).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * The persons of an operation, as the core checked them.
 */
final class OperationActors
{
    /**
     * Creates the actors.
     *
     * @param AccountRef           $requester       The website account that asked for the operation.
     * @param TuurioAccountId      $requesterTuurio The Tuurio account of its renewed sign-in.
     * @param AccountRef|null      $approver        The second administrator who approved it, or null.
     * @param TuurioAccountId|null $approverTuurio  The Tuurio account of the approver's renewed sign-in.
     */
    public function __construct(public readonly AccountRef $requester, public readonly TuurioAccountId $requesterTuurio, public readonly ?AccountRef $approver = null, public readonly ?TuurioAccountId $approverTuurio = null)
    {
    }
}
