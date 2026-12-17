<?php

/**
 * The administrator's overview of links, and the removal of links to accounts that are gone.
 *
 * Use cases UC-21 step 1, UC-23 steps 3 and 4, UC-26 F2, UC-03 D8. Requirements ANF-KERN-129 (per
 * linked account: last address, last sign-in and the two address states; nothing here removes a link
 * because of a logout, lock or deletion at Tuurio), ANF-KERN-131 (links to accounts that are gone are
 * shown without changing anything; only an administrator's explicit action removes them) and
 * ANF-KERN-140 (the administrator of one area sees the accounts of its areas and decides only about
 * accounts of its area alone; everything else only administrators of the installation).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\AccountLink\Internal\AreaScope;
use TuurioId\Core\AccountLink\Internal\AuditTrail;
use TuurioId\Core\AccountLink\Internal\LinkDetails;
use TuurioId\Core\AccountLink\Internal\Pages;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\LinkRecord;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Reads the links page by page; {@see self::orphans()} only reads and serves the diagnosis.
 *
 * Example:
 *
 * ```php
 * foreach ($overview->rows(null, 50) as $row) { ... }
 * ```
 */
final class LinkOverview
{
    /**
     * Purpose of the form that removes a link to an account that is gone.
     */
    public const PURPOSE = 'remove_orphaned_link';
    /**
     * Field with the account's identifier.
     */
    public const ACCOUNT_FIELD = 'tuurio-id-account';
    /**
     * Field with the account's pool.
     */
    public const POOL_FIELD = 'tuurio-id-pool';
    /**
     * Creates the overview; the system binding gets it from {@see AccountServices}.
     *
     * @param LinkStore           $store      The binding's link store.
     * @param AccountDirectory    $accounts   The website's accounts.
     * @param AddressStates       $states     The address states.
     * @param EmailReconciliation $email      Pending addresses.
     * @param HostSessions        $sessions   The host's sessions.
     * @param FormTokens          $formTokens Protection values of the form.
     * @param AuditTrail          $audit      The log of events.
     * @param AreaScope|null      $scope      The rule of the areas for {@see self::visibleRows()}; null
     *                                        shows every link to an administrator of the installation
     *                                        only.
     */
    public function __construct(private readonly LinkStore $store, private readonly AccountDirectory $accounts, private readonly \TuurioId\Core\AccountLink\Api\AddressStates $states, private readonly \TuurioId\Core\AccountLink\Api\EmailReconciliation $email, private readonly HostSessions $sessions, private readonly FormTokens $formTokens, private readonly AuditTrail $audit, private readonly ?AreaScope $scope = null)
    {
    }
    /**
     * Returns one page of the overview.
     *
     * The page shows people a part of the links and continues with the next call after its last row; a
     * page with fewer rows than asked for does not end the overview, only an empty page does (rule 8).
     *
     * @param AccountRef|null $after The account of the last row of the previous page, or null.
     * @param positive-int    $limit The largest number of rows.
     *
     * @return list<LinkOverviewRow> The rows; empty after the last.
     *
     * @phpstan-impure
     */
    public function rows(?AccountRef $after, int $limit): array
    {
        return array_map(fn(LinkRecord $link): \TuurioId\Core\AccountLink\Api\LinkOverviewRow => $this->row($link), $this->store->listLinks($after, $limit));
    }
    /**
     * Returns one page of the overview as the signed-in administrator may see it.
     *
     * An administrator of the whole installation sees every link; an administrator of one area sees the
     * links of the accounts of the areas it administers, so the administrator of a site of a network
     * does not see the people of the other sites (ANF-KERN-140, ANF-KERN-621). The filter applies
     * before the page is cut, so every page holds up to `$limit` visible rows and only an empty page
     * ends the overview. Each row says whether the viewer may remove its link.
     *
     * @param AccountRef|null $after The account of the last row of the previous page, or null.
     * @param positive-int    $limit The largest number of rows.
     *
     * @return list<LinkOverviewRow> The rows; empty after the last and for a viewer without a session or
     *                               without backend access.
     *
     * @throws \RuntimeException If the store or the binding fails.
     *
     * @phpstan-impure
     */
    public function visibleRows(?AccountRef $after, int $limit): array
    {
        // One rule for this listing: the areas are read once for all its rows.
        $scope = $this->scope?->fresh();
        $current = $this->sessions->current();
        if ($current === null) {
            return [];
        }
        $viewer = $current->account;
        $status = $this->accounts->status($viewer);
        if (!$status->isUsable() || !$status->backendAccess || $scope === null && !$status->administersInstallation()) {
            return [];
        }
        $found = [];
        $cursor = $after;
        while (count($found) < $limit) {
            $batch = $this->store->listLinks($cursor, max($limit, 100));
            if ($batch === []) {
                break;
            }
            foreach ($batch as $link) {
                $cursor = $link->account;
                if ($scope !== null && !$scope->sees($viewer, $status, $link->account)) {
                    continue;
                }
                $found[] = $this->row($link, $scope === null || $scope->decides($viewer, $status, $link->account));
                if (count($found) === $limit) {
                    break;
                }
            }
        }
        return $found;
    }
    /**
     * Lists the links of the accounts that administer the whole installation: the filter of the page of
     * the linked accounts (ANF-KERN-426 (d)).
     *
     * The rights are read now, for every link, so an account that lost them is not listed.
     *
     * @return list<LinkOverviewRow> The rows in the order of their links, the earliest first; rows
     *                               without a stored time follow in the order of the store.
     *
     * @throws \RuntimeException If the binding fails.
     *
     * @phpstan-impure
     */
    public function administrators(): array
    {
        $found = [];
        foreach (Pages::links($this->store) as $link) {
            $row = $this->row($link);
            if ($row->administers) {
                $found[] = $row;
            }
        }
        $order = array_keys($found);
        usort($order, static fn(int $a, int $b): int => [$found[$a]->linkedAt ?? \PHP_INT_MAX, $a] <=> [$found[$b]->linkedAt ?? \PHP_INT_MAX, $b]);
        return array_map(static fn(int $index): \TuurioId\Core\AccountLink\Api\LinkOverviewRow => $found[$index], $order);
    }
    /**
     * Lists the links to accounts the website no longer has, without changing anything.
     *
     * @return list<LinkOverviewRow> The orphaned links.
     *
     * @phpstan-impure
     */
    public function orphans(): array
    {
        $found = [];
        foreach (Pages::links($this->store) as $link) {
            if (!$this->accounts->status($link->account)->exists) {
                $found[] = $this->row($link);
            }
        }
        return $found;
    }
    /**
     * Issues the protection value for removing orphaned links.
     *
     * @param ServerRequestInterface $request The administrator's request.
     *
     * @return FormToken|null The value, or null if the viewer is no administrator of the installation.
     *
     * @phpstan-impure
     */
    public function removalForm(ServerRequestInterface $request): ?FormToken
    {
        $current = $this->sessions->current();
        if ($current === null || !$this->accounts->status($current->account)->administersInstallation()) {
            return null;
        }
        return $this->formTokens->issue($request, self::PURPOSE, $current->id, 1800);
    }
    /**
     * Removes the link of an account that is gone, on an administrator's explicit action.
     *
     * @param ServerRequestInterface $request The form submission with the account.
     *
     * @return UserMessage The message to show.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function removeOrphan(ServerRequestInterface $request): UserMessage
    {
        try {
            $fields = FormFields::fromPost($request, [FormTokens::FIELD, self::ACCOUNT_FIELD, self::POOL_FIELD], 4096);
            $account = new AccountRef($fields[self::ACCOUNT_FIELD] ?? '', $fields[self::POOL_FIELD] ?? '');
        } catch (InvalidInput) {
            return UserMessage::UnlinkExpired;
        }
        $issuedFor = $this->formTokens->redeem($request, self::PURPOSE, $fields[FormTokens::FIELD] ?? '');
        $current = $this->sessions->current();
        if ($issuedFor === null || $current === null || !hash_equals($issuedFor, $current->id)) {
            return UserMessage::UnlinkExpired;
        }
        if (!$this->accounts->status($current->account)->administersInstallation()) {
            return UserMessage::WaitingNotAllowed;
        }
        $tuurioAccount = $this->store->findByAccount($account);
        if ($tuurioAccount === null || $this->accounts->status($account)->exists) {
            return UserMessage::UnlinkStateChanged;
        }
        $this->store->removeLink($account, $tuurioAccount);
        $this->states->forget($account);
        $this->audit->record('tuurio-id.link.orphan-removed', $current->account, $account, $tuurioAccount);
        return UserMessage::Unlinked;
    }
    /**
     * Builds a row.
     *
     * @param LinkRecord $link    The link.
     * @param bool       $decides True if the viewer may remove the link.
     *
     * @return LinkOverviewRow The row.
     */
    private function row(LinkRecord $link, bool $decides = \true): \TuurioId\Core\AccountLink\Api\LinkOverviewRow
    {
        $details = LinkDetails::decode($link->details);
        $status = $this->accounts->status($link->account);
        return new \TuurioId\Core\AccountLink\Api\LinkOverviewRow($link->account, $link->tuurioAccount, $details->email, $details->lastSignIn, $this->states->isUnverified($link->account), $this->states->isConflict($link->account), $this->email->pendingEmail($link->account), !$status->exists, $status->isUsable() && $status->administersInstallation(), $link->linkedAt, $decides);
    }
}
