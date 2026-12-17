<?php

/**
 * The areas of the installation and their website addresses.
 *
 * Use cases UC-01, UC-03, UC-12 and UC-20. Requirements ANF-KERN-138 (1) (one list of website addresses
 * per installation; the return goes only to an address of that list, never to one from request
 * headers), ANF-KERN-138 (2) (whether accounts are shared across areas), ANF-KERN-430 (addresses from
 * the configuration), ANF-KERN-602 (the addresses registered at Tuurio) and ANF-KERN-621 D11, and the
 * service "list the areas of the installation with their website address; report whether accounts are
 * shared across areas" of the baseline's list of host services (`03_Anforderungen-Plugin-Kern.md`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Implemented by the system binding from its own configuration, never from the `Host` header.
 *
 * {@see SiteContext::currentSite()} is one of the addresses of {@see self::currentArea()}. The contract
 * test `SiteAreasContract` holds the guarantees; every binding runs it against its own host.
 *
 * An administration that is reached under an address of its own, outside every area, is reported as an
 * area of its own, with that address: every address the core returns to, registers at Tuurio and checks
 * in the diagnosis is an address of an area, so an address that belonged to none would be refused as
 * outside the list (ANF-KERN-138 (1), ANF-KERN-736).
 */
interface SiteAreas
{
    /**
     * Lists every addressable area of the installation with its addresses.
     *
     * A divided binding lists active identifiers independently when an address is temporarily
     * unusable ({@see DividedInstallation}). A missing main address cannot be replaced by another.
     *
     * The first area is the main area, for example the main site of a network: its first address is
     * the main address, whose logout notification address is the one registered at Tuurio
     * ({@see \TuurioId\Core\Diagnostics\Api\RegisteredAddresses::mainAddress()}, ANF-KERN-138 (1)).
     *
     * @return list<SiteArea> The areas, each once and every one of them, not only a page of the host's
     *                        query of its sites, the main area first; exactly one for an installation
     *                        without areas.
     *
     * @phpstan-impure
     */
    public function areas(): array;
    /**
     * Returns the area the current request belongs to.
     *
     * @return string The identifier of one of {@see self::areas()}.
     */
    public function currentArea(): string;
    /**
     * Tells whether one website account is valid in several areas.
     *
     * If so, a link and the refusal of the website's own sign-in paths apply in every area in which
     * the account is valid (ANF-KERN-138 (2)): both belong to the account, which is the same in every
     * area. The core also asks it before it checks the membership of a linked account in the area of a
     * sign-in (ANF-KERN-139): where every area has accounts of its own, an account belongs to its area
     * and is never admitted to another one. A binding whose answer differs by account pool implements
     * {@see PoolAreaSharing} as well; the core then asks per pool (ANF-KERN-738).
     *
     * @return bool True if accounts are shared across areas; true as well for one area.
     */
    public function accountsShared(): bool;
}
