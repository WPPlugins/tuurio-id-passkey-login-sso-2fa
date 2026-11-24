<?php

/**
 * The addresses of the website registered at Tuurio.
 *
 * Use cases UC-01 and UC-03 (D11). Requirements ANF-KERN-621 D11 (the registered addresses fit the
 * website today), ANF-KERN-138 (1) (the duties towards Tuurio and the diagnosis refer to the list of
 * website addresses of every area) and ANF-KERN-604 (the addresses built from each website address).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Binding\Api\SiteArea;
use TuurioId\Core\Shared\Api\SiteAddress;
/**
 * Holds the return addresses after the sign-in, the return addresses after the sign-out and the one
 * address of logout notifications, and where they come from.
 *
 * Tuurio keeps a set of return addresses per website, but a single address of logout notifications
 * (`AppClient.kt` in `Tuurio/auth`). That one address is the one of the main address of the
 * installation ({@see self::mainAddress()}), the one definition every way of the setup and check D11
 * use: a logout notification there ends the sessions of every area, because the core finds them by
 * Tuurio's identifiers, not by their area.
 */
final class RegisteredAddresses
{
    /**
     * Creates the record.
     *
     * @param list<string> $loginReturns       The return addresses after the sign-in.
     * @param list<string> $logoutReturns      The return addresses after the sign-out.
     * @param string       $logoutNotification The address of logout notifications.
     * @param bool         $fromTuurio         True if Tuurio confirmed them in the guided setup; false if
     *                                         they are the addresses the plugin named for the setup by
     *                                         hand.
     */
    public function __construct(public readonly array $loginReturns, public readonly array $logoutReturns, public readonly string $logoutNotification, public readonly bool $fromTuurio)
    {
    }
    /**
     * Returns the main address of the installation.
     *
     * @param list<SiteArea> $areas Every area with all its addresses, the main area first, as the
     *                              binding lists them ({@see \TuurioId\Core\Binding\Api\SiteAreas::areas()}).
     *
     * @return SiteAddress The first address of the first area: the address whose logout notification
     *                     address is registered at Tuurio, and the main target of the guided way.
     *
     * @throws \InvalidArgumentException If no area is given.
     */
    public static function mainAddress(array $areas): SiteAddress
    {
        if ($areas === []) {
            throw new \InvalidArgumentException('An installation has at least one area');
        }
        return $areas[0]->addresses[0];
    }
    /**
     * Lists the areas whose addresses are not all registered.
     *
     * @param list<SiteArea> $areas Every area with all its addresses today.
     *
     * @return list<string> The identifiers of the areas with an address whose return address after the
     *                      sign-in or after the sign-out is not registered, in the order of the areas.
     */
    public function areasNotFitting(array $areas): array
    {
        $notFitting = [];
        foreach ($areas as $area) {
            foreach ($area->addresses as $address) {
                if (!in_array($address->callbackUrl, $this->loginReturns, \true) || !in_array($address->postLogoutUrl, $this->logoutReturns, \true)) {
                    $notFitting[] = $area->area;
                    break;
                }
            }
        }
        return $notFitting;
    }
    /**
     * Tells whether the registered logout notification address is the one of the main address today.
     *
     * @param list<SiteArea> $areas Every area with all its addresses today.
     *
     * @return bool True if it is exactly the same.
     *
     * @throws \InvalidArgumentException If no area is given.
     */
    public function notificationFits(array $areas): bool
    {
        return $this->logoutNotification === self::mainAddress($areas)->backChannelLogoutUrl;
    }
    /**
     * Tells whether the registered addresses are those of the website today.
     *
     * @param list<SiteArea> $areas Every area with all its addresses today.
     *
     * @return bool True if every address of every area has its two return addresses registered and the
     *              logout notification address is the one of the main address.
     *
     * @throws \InvalidArgumentException If no area is given.
     */
    public function fit(array $areas): bool
    {
        return $this->areasNotFitting($areas) === [] && $this->notificationFits($areas);
    }
}
