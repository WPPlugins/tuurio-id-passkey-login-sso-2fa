<?php

/**
 * Whether an installation is divided into areas, whatever the number of its areas today.
 *
 * Use cases UC-05, UC-10 and UC-21. Requirement ANF-KERN-140 (the administrators of an area and those
 * of the whole installation are told apart; matters of the installation are for its administrators).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Optional; implemented by the system binding's {@see SiteAreas} where the system can be divided into
 * areas.
 *
 * Why. {@see SiteAreas::areas()} lists the areas that answer requests today. A network of sites with
 * one active site lists one area, yet its administrators of one site are not administrators of the
 * installation. Counting the areas would then hand matters of the installation to them, and count them
 * as the last way into the backend.
 *
 * A divided binding whose address list may omit an active area also implements
 * {@see \IteratorAggregate} on the same object. It yields each active area's identifier as the key,
 * main area first, and a closure returning its configured base URLs as a list of strings. They
 * identify an imprint's owner and match an already verified return to its current area when the
 * main address is unavailable. They never supply replacement return addresses. Membership,
 * administrative mail and saved settings still apply to areas with a broken address.
 */
interface DividedInstallation
{
    /**
     * Tells whether the installation is divided into areas with administrators of their own.
     *
     * @return bool True for a system of areas, for example a network of sites, also while it has one
     *              area; false for an installation of one area.
     */
    public function dividedIntoAreas(): bool;
}
