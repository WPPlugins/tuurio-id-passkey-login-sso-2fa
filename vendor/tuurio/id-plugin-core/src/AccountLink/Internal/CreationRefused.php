<?php

/**
 * The refusal of a new account's link inside a transaction of the host.
 *
 * Use cases UC-10 step 5a, F4; UC-20 step 3 (b). Requirements ANF-KERN-116 (account and link together or
 * neither) and ANF-T3-104.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Internal;

/**
 * Thrown inside {@see \TuurioId\Core\Binding\Api\TransactionScope::run()} so the host rolls back the new
 * account together with the refused link; the message is the reason of the refusal, for the log.
 */
final class CreationRefused extends \RuntimeException
{
}
