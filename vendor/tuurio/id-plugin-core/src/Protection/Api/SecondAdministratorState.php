<?php

/**
 * How far the second administrator is set up.
 *
 * Use case UC-08, step 6. Requirement ANF-KERN-426 (d): the point is done only when the chosen
 * person administers the installation, has linked the own account and has accepted the office.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Holds the chosen account and what is true of it now, each read fresh.
 *
 * Example: `$offer = !$state->isDone() && $state->awaitsAcceptanceFrom($current);`
 */
final class SecondAdministratorState
{
    /**
     * Creates the state.
     *
     * @param AccountRef|null $account       The chosen account, or null while nobody is chosen.
     * @param bool            $administrator True if the account administers the whole installation
     *                                       now and may act.
     * @param bool            $linked        True if the account is a usable linked account with
     *                                       backend access now.
     * @param int|null        $acceptedAt    Unix time the person accepted the office, or null.
     * @param int|null        $noticeAt      Unix time the last notification to the person went, or
     *                                       null if none went yet (ANF-KERN-426 (d), criterion (6)).
     * @param int|null        $noticeFailedAt Unix time the last notification failed, or null if the
     *                                       last attempt went or there was none (criterion (6c)).
     * @param int|null        $notifyAgainFrom Unix time from which an administrator may send the
     *                                       notification again; null while that is not possible: the
     *                                       point is done, the person lost the rights, or the limit of
     *                                       the day is used up (criterion (6d)).
     * @param AccountRef|null $chosenBy      The administrator who chose, or null if the entry
     *                                       predates that (ANF-KERN-426 (d), criterion (7)).
     * @param int|null        $chosenAt      Unix time of the choice, or null if the entry predates
     *                                       that (criterion (7)).
     */
    public function __construct(public readonly ?AccountRef $account, public readonly bool $administrator, public readonly bool $linked, public readonly ?int $acceptedAt, public readonly ?int $noticeAt = null, public readonly ?int $noticeFailedAt = null, public readonly ?int $notifyAgainFrom = null, public readonly ?AccountRef $chosenBy = null, public readonly ?int $chosenAt = null)
    {
    }
    /**
     * Tells whether the second administrator is set up.
     *
     * @return bool True if a person is chosen, administers the installation, is linked and accepted.
     */
    public function isDone(): bool
    {
        return $this->account !== null && $this->administrator && $this->linked && $this->acceptedAt !== null;
    }
    /**
     * Tells whether the given account is the chosen one, accepted or not.
     *
     * @param AccountRef|null $account The account that looks at the page, or null without a session.
     *
     * @return bool True if the page shows this account its own office (criterion (7a)).
     */
    public function isChosen(?AccountRef $account): bool
    {
        return $account !== null && $this->account !== null && $this->account->equals($account);
    }
    /**
     * Tells whether the given account is the chosen one and has not accepted yet.
     *
     * @param AccountRef|null $account The account that looks at the page, or null without a session.
     *
     * @return bool True if the page offers this account to accept the office.
     */
    public function awaitsAcceptanceFrom(?AccountRef $account): bool
    {
        return $account !== null && $this->account !== null && $this->account->equals($account) && $this->acceptedAt === null;
    }
}
