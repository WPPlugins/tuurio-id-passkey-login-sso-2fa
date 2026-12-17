<?php

/**
 * Which areas an account belongs to, and whether a decision about it is one of the whole installation.
 *
 * Use cases UC-20, UC-21 and UC-25. Requirements ANF-KERN-140 (an account valid in more than one area
 * is decided about only by administrators of the whole installation, request and four-eyes approval
 * included; in an installation of several areas a linked administrator of the whole installation stays
 * as the last access path) and ANF-KERN-123 (the last access path to the backend).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Internal;

use TuurioId\Core\AccountLink\Api\AdministratorMail;
use TuurioId\Core\Binding\Api\AccountStatus;
use TuurioId\Core\Binding\Api\AreaMembership;
use TuurioId\Core\Binding\Api\DividedInstallation;
use TuurioId\Core\Binding\Api\SiteArea;
use TuurioId\Core\Binding\Api\SiteAreas;
use TuurioId\Core\Shared\Api\AccountRef;
/**
 * The one definition of "an account of several areas" and "an installation of several areas".
 *
 * Removing the link of an account, or linking an existing account, acts on the account in every area
 * it is valid in: its sessions end everywhere and its sign-in changes everywhere. An administrator of one
 * of those areas therefore decides only about an account that belongs to that area alone; for an account
 * of several areas the decision belongs to the administrators of the whole installation. Unlinking and
 * the waiting room ask here, so both apply the same rule. Reads the host's answers fresh each time.
 */
final class AreaScope
{
    /**
     * Creates the rule.
     *
     * @param SiteAreas      $areas      The areas of the installation.
     * @param AreaMembership $membership Membership and administrators of the areas.
     */
    public function __construct(private readonly SiteAreas $areas, private readonly AreaMembership $membership)
    {
    }
    /**
     * The identifiers of the areas once read, or null until then.
     *
     * @var list<string>|null
     */
    private ?array $areaIds = null;
    /**
     * The administrators of each area read so far by this rule.
     *
     * @var array<string, list<AccountRef>>
     */
    private array $administrators = [];
    /**
     * Lists the areas an account is a member of.
     *
     * @param AccountRef $account The account.
     *
     * @return list<string> The identifiers of the areas, in the order of {@see SiteAreas::areas()}.
     *
     * @phpstan-impure
     */
    public function areasOf(AccountRef $account): array
    {
        $found = [];
        foreach ($this->areaIds() as $area) {
            if ($this->membership->isMember($account, $area)) {
                $found[] = $area;
            }
        }
        return $found;
    }
    /**
     * Returns a rule that reads the areas afresh, for one operation over many accounts.
     *
     * The areas are read once per rule ({@see self::areaIds()}); a rule kept beyond one operation would
     * keep them stale, so a long-lived holder takes a fresh rule per operation.
     *
     * @return self The fresh rule.
     */
    public function fresh(): self
    {
        return new self($this->areas, $this->membership);
    }
    /**
     * Lists the identifiers of the areas, read once for this rule.
     *
     * @return list<string> The identifiers.
     *
     * @throws \RuntimeException If the host fails.
     */
    public function areaIds(): array
    {
        if ($this->areaIds !== null) {
            return $this->areaIds;
        }
        if ($this->areas instanceof DividedInstallation && $this->areas instanceof \IteratorAggregate && $this->areas->dividedIntoAreas()) {
            $ids = [];
            foreach (SiteArea::active($this->areas) as $id => $bases) {
                $ids[] = $id;
            }
            return $this->areaIds = $ids;
        }
        return $this->areaIds = array_map(static fn(SiteArea $area): string => $area->area, $this->areas->areas());
    }
    /**
     * Tells whether an account is valid in more than one area.
     *
     * @param AccountRef $account The account.
     *
     * @return bool True if it is a member of two or more areas; then only administrators of the whole
     *              installation decide about it (ANF-KERN-140).
     *
     * @phpstan-impure
     */
    public function spansAreas(AccountRef $account): bool
    {
        return count($this->areasOf($account)) > 1;
    }
    /**
     * Tells whether the installation has more than one area.
     *
     * @return bool True for two or more areas; then the last access path to the backend is a usable
     *              account that administers the whole installation (ANF-KERN-123, ANF-KERN-140).
     *
     * @phpstan-impure
     */
    public function severalAreas(): bool
    {
        return AdministratorMail::severalAreas($this->areas);
    }
    /**
     * Tells whether an administrator decides about an account: removes its link, links it from the
     * waiting room or confirms its address.
     *
     * @param AccountRef    $actor   The acting account.
     * @param AccountStatus $status  Its status, read now.
     * @param AccountRef    $account The account concerned.
     *
     * @return bool True for a usable account with backend access that administers the installation, or
     *              that administers the one area the account is a member of (ANF-KERN-140 (1),
     *              supplement of 14.12.2026).
     *
     * @phpstan-impure
     */
    public function decides(AccountRef $actor, AccountStatus $status, AccountRef $account): bool
    {
        if (!$status->isUsable() || !$status->backendAccess) {
            return \false;
        }
        if ($status->installationAdmin) {
            return \true;
        }
        $areas = $this->areasOf($account);
        return count($areas) === 1 && $this->administers($actor, $areas[0]);
    }
    /**
     * Tells whether an administrator sees an account in the overview of the links.
     *
     * @param AccountRef    $actor   The viewing account.
     * @param AccountStatus $status  Its status, read now.
     * @param AccountRef    $account The account shown.
     *
     * @return bool True for a usable account with backend access that administers the installation, or
     *              one of the areas the account is a member of: the administrator of a site sees the
     *              people of that site, not those of the whole network (ANF-KERN-140, ANF-KERN-621).
     *
     * @phpstan-impure
     */
    public function sees(AccountRef $actor, AccountStatus $status, AccountRef $account): bool
    {
        if (!$status->isUsable() || !$status->backendAccess) {
            return \false;
        }
        if ($status->installationAdmin) {
            return \true;
        }
        foreach ($this->areasOf($account) as $area) {
            if ($this->administers($actor, $area)) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Tells whether an account administers one area.
     *
     * @param AccountRef $actor The account.
     * @param string     $area  The area.
     *
     * @return bool True if the host names it among the administrators of the area; the administrators
     *              of an area are read once for this rule, so a listing reads them once, not once per
     *              account.
     *
     * @phpstan-impure
     */
    public function administers(AccountRef $actor, string $area): bool
    {
        foreach ($this->administrators[$area] ??= $this->membership->administrators($area) as $administrator) {
            if ($administrator->equals($actor)) {
                return \true;
            }
        }
        return \false;
    }
}
