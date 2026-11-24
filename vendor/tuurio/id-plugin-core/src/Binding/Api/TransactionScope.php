<?php

/**
 * One database transaction of the host around several writes of the core, where the host offers it.
 *
 * Use cases UC-10 step 5a, F4; UC-20 step 3 (b). Requirements ANF-KERN-116 (account and link together or
 * neither), ANF-KERN-142 (without a transaction the core undoes its own change) and ANF-T3-104 (the new
 * account in the same database transaction as its link); failure part-way.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Implemented by a system binding whose host keeps accounts and links in one database; optional.
 *
 * A binding that has it hands it to {@see \TuurioId\Core\AccountLink\Api\AccountServices}; the core then
 * creates a new account ({@see AccountProvisioning::createAccount()}) and stores its link
 * ({@see LinkStore::createLink()}) inside {@see self::run()}, and a failure rolls back both. Without it
 * the core undoes a created account itself (withdraw, else disable). Every write of the binding's
 * interfaces made during {@see self::run()} belongs to the transaction, the log of events included; the
 * core therefore logs the outcome after the transaction. Locks the binding takes during the work, such as
 * the lock around the check and the creation of an account (ANF-T3-104), are held until the commit or the
 * rollback, so the check after the creation ("exactly one account with this address") also sees a
 * creation running in parallel. The core does not nest calls. The contract test
 * `TransactionScopeContract` holds these guarantees; a binding runs it against its own host.
 *
 * Example:
 *
 * ```php
 * $account = $transactions->run(fn (): AccountRef => $this->createAndLink());
 * ```
 */
interface TransactionScope
{
    /**
     * Runs work in one database transaction of the host.
     *
     * The binding begins the transaction, runs the work and commits when it returns. When the work
     * throws, the binding rolls back everything written since the beginning and throws the same
     * exception again.
     *
     * @template T
     *
     * @param \Closure(): T $work The writes that succeed together or not at all.
     *
     * @return T What the work returned, after the commit.
     *
     * @throws \Throwable What the work threw, after the rollback; a \RuntimeException if the host cannot
     *                    begin or commit the transaction, and then nothing written in it remains.
     */
    public function run(\Closure $work): mixed;
}
