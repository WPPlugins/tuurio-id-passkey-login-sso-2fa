<?php

/**
 * What a module of the core does when the system binding reports a step in the plugin's life.
 *
 * Use cases UC-04 and UC-05. Requirements ANF-KERN-606 (no activation and no update on too old a PHP
 * version), ANF-KERN-627 (an update takes the stored data over completely or not at all, then the
 * diagnosis runs), ANF-KERN-628 (before switching off: what applies afterwards; when the sign-in through
 * Tuurio ends: end every session through Tuurio and tell the administrators), ANF-KERN-629 (removing
 * deletes the plugin's data), ANF-KERN-630 (switched on again: links apply again, old confirmation links
 * and four-eyes requests expire, the diagnosis runs), ANF-KERN-634 (4) (a new entry of the limits after
 * an update) and ANF-KERN-136 (the switch-off ends running operations), and the service "report
 * switching off and removal beforehand" of the baseline's list of host services (`03_Anforderungen-Plugin-Kern.md`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Implemented by the core's modules; the system binding calls them only through {@see HostEvents}.
 */
interface LifecycleListener
{
    /**
     * Answers whether the plugin may be activated or updated on this server.
     *
     * @return list<UserMessage> The reasons against it, for example a PHP version below the floor
     *                           (ANF-KERN-606); empty if nothing speaks against it.
     */
    public function objectionsToActivation(): array;
    /**
     * Handles the activation of the plugin, the first one as well as switching it on again.
     *
     * @throws \RuntimeException If the module could not finish; the other modules still run.
     */
    public function activated(): void;
    /**
     * Handles an update of the plugin, after its new code is in place.
     *
     * @param string $previousVersion The version before the update.
     *
     * @throws \RuntimeException If the data could not be taken over; the binding then shows the way
     *                           back to the previous version (ANF-KERN-627).
     */
    public function updated(string $previousVersion): void;
    /**
     * Answers what the host is to show before the plugin is switched off.
     *
     * Used where the host offers the switch-off in a place the plugin may not delay or redirect
     * (ANF-KERN-628).
     *
     * @return list<UserMessage> The notices; empty if there is none.
     */
    public function beforeDeactivation(): array;
    /**
     * Handles the end of the sign-in through Tuurio because the plugin is switched off.
     *
     * @throws \RuntimeException If the module could not finish; the other modules still run.
     */
    public function deactivated(): void;
    /**
     * Handles the removal of the plugin, after the host removed it without asking the plugin first.
     *
     * A removal through the plugin's own page runs the steps of ANF-KERN-629 there and does not need
     * this report.
     *
     * @throws \RuntimeException If the module could not finish; the other modules still run.
     */
    public function removed(): void;
}
