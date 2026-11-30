<?php

/**
 * What an administrator chose on the form "remove all data of the plugin".
 *
 * Use case UC-05 step 3. Requirements ANF-KERN-629 (the lock query comes first), ANF-KERN-628 (single
 * accounts can be kept unlocked) and ANF-KERN-422 (removing the plugin is a critical operation, carried
 * out from the checked request).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Shared\Api\AccountRef;
/**
 * The requester, the list as shown and the places kept unlocked; {@see PluginRemoval} carries it
 * through the checks of the critical operation.
 */
final class RemovalChoice
{
    /**
     * Creates the choice.
     *
     * @param AccountRef $requester       The administrator of the installation who sent the form.
     * @param string     $listFingerprint The fingerprint of the lock list the form was shown with.
     * @param list<int>  $kept            The places of that list, from 0, that stay unlocked.
     */
    public function __construct(public readonly AccountRef $requester, public readonly string $listFingerprint, public readonly array $kept)
    {
    }
}
