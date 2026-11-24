<?php

/**
 * What the system binding shows on the plugin's page for switching off and removing.
 *
 * Use case UC-05, steps 1, 2, 4 to 6, F2. Requirements ANF-KERN-628 (what applies afterwards; the lock
 * list with "lock" as default, each account deselectable, never the acting administrator; without a
 * lock that lasts the notice instead), ANF-KERN-629 (the same list before removing; afterwards the
 * notice that the website stays at Tuurio with the link to the tenant's administration), ANF-KERN-630
 * (the accounts locked at switching off) and ANF-KERN-612.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Protection\Api\PageHeaders;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Tells the binding the notices, the lock list and the forms, in the host's markup.
 *
 * {@see self::$notices} first, then, while {@see self::$lockable} is not empty and the host has a lock,
 * one tick box per account, ticked by default ("lock"), with its name from {@see self::$names}; an
 * untick sends the field {@see SwitchOff::keepField()} with {@see SwitchOff::KEEP_YES}. Both forms carry
 * {@see FormTokens::FIELD} and {@see SwitchOff::LIST_FIELD} = {@see self::$fingerprint}: the one that
 * switches off calls {@see SwitchOff::switchOff()}, the one that removes calls {@see SwitchOff::remove()}
 * after the critical-operation check (ANF-KERN-422). {@see self::$locked} lists the accounts that were
 * locked at switching off, each with a form that calls {@see SwitchOff::unlock()} with
 * {@see self::$unlockToken} and the field {@see SwitchOff::ACCOUNT_FIELD}.
 */
final class SwitchOffPage
{
    /**
     * Creates the page state.
     *
     * @param bool                  $shown        False for an account that is no administrator of the
     *                                            installation: nothing to show.
     * @param list<UserMessage>     $notices      What applies afterwards, the lock offer or the notice
     *                                            without a lock, the warning on the own access.
     * @param list<AccountRef>      $lockable     The accounts to offer for the lock, without the acting
     *                                            one; empty on a host without a lock.
     * @param array<string, string> $names        Display names by `pool|id`, without e-mail addresses.
     * @param string|null           $fingerprint  The fingerprint of the offered list.
     * @param list<AccountRef>      $locked       The accounts locked at switching off that are still
     *                                            locked.
     * @param FormToken|null        $switchOffToken The protection value of the form that switches off.
     * @param FormToken|null        $removeToken    The protection value of the form that removes.
     * @param FormToken|null        $unlockToken    The protection value of the forms that unlock.
     */
    public function __construct(public readonly bool $shown, public readonly array $notices = [], public readonly array $lockable = [], public readonly array $names = [], public readonly ?string $fingerprint = null, public readonly array $locked = [], public readonly ?FormToken $switchOffToken = null, public readonly ?FormToken $removeToken = null, public readonly ?FormToken $unlockToken = null)
    {
    }
    /**
     * Returns the headers the page sends.
     *
     * @return array<string, string> The core's page headers while the page is shown; empty otherwise.
     */
    public function headers(): array
    {
        return $this->shown ? PageHeaders::forCorePage() : [];
    }
    /**
     * Returns the cookies the page sends.
     *
     * @return list<string> The binding cookie of the forms, once.
     */
    public function setCookies(): array
    {
        $cookies = [];
        foreach ([$this->switchOffToken, $this->removeToken, $this->unlockToken] as $token) {
            if ($token !== null) {
                $cookies[] = $token->bindingCookie;
            }
        }
        return array_values(array_unique($cookies));
    }
}
