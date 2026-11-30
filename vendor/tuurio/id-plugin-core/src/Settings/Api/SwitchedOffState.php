<?php

/**
 * The state "the sign-in through Tuurio is switched off, the plugin stays installed".
 *
 * Use case UC-05, steps 1 to 5 and F2. Requirements ANF-KERN-740 (draft: for a system without a
 * deactivation of its own the core keeps this state; while it holds, every sign-in through Tuurio is
 * refused, and links and data stay), ANF-KERN-628, ANF-KERN-630 and ANF-KERN-136 ("plugin switched on"
 * is part of the state every operation relies on).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\SignInBlock;
use TuurioId\Core\Shared\Api\Clock;
/**
 * Kept by the core for a binding whose system cannot deactivate an extension without removing it.
 *
 * Why. Where a system offers "deactivate", the code of the plugin stops running, and that ends the
 * sign-in through Tuurio. Where it offers only "uninstall", the code keeps running after the
 * administrator switched the sign-in off; without a state of its own the plugin would go on accepting
 * sign-ins. The binding hands this object to the authorization flows as their {@see SignInBlock}, so the
 * one question every sign-in passes answers "blocked" while the state holds.
 *
 * The binding's part, in this order. Switching off: the lock query of {@see SwitchOff}, then
 * {@see self::switchOff()}, then `HostEvents::deactivated()`, which ends every session through Tuurio and
 * tells the administrators. Switching on again: {@see self::switchOn()}, then `HostEvents::activated()`,
 * which makes the open links and requests from before void. A state that cannot be read counts as
 * switched off: the administrator's decision is the safe side.
 *
 * Example:
 *
 * ```php
 * $state = new SwitchedOffState($durable, $clock, $otherBlockOfTheBinding);
 * $flows = new AuthorizationFlows(..., $state);
 * ```
 */
final class SwitchedOffState implements SignInBlock
{
    /**
     * Collection of the durable store that holds the state.
     */
    public const COLLECTION = 'switched-off';
    /**
     * Key of the state in {@see self::COLLECTION}.
     */
    public const KEY = 'state';
    /**
     * Creates the state.
     *
     * @param DurableStore     $durable Holds the state.
     * @param Clock            $clock   The clock, for the time of switching off.
     * @param SignInBlock|null $other   Another block the binding reports, for example while another
     *                                  extension has a second step of its own switched on; the sign-in
     *                                  is blocked while either holds.
     */
    public function __construct(private readonly DurableStore $durable, private readonly Clock $clock, private readonly ?SignInBlock $other = null)
    {
    }
    /**
     * Switches the sign-in through Tuurio off; switching off what is off keeps the earlier time.
     *
     * @throws \RuntimeException If the store fails; then the state is unchanged.
     */
    public function switchOff(): void
    {
        $this->durable->add(self::COLLECTION, self::KEY, (string) $this->clock->now(), null);
    }
    /**
     * Switches the sign-in through Tuurio on again.
     *
     * @throws \RuntimeException If the store fails; then the state is unchanged.
     */
    public function switchOn(): void
    {
        $this->durable->delete(self::COLLECTION, self::KEY);
    }
    /**
     * Tells since when the sign-in is switched off.
     *
     * @return int|null The time of switching off as a Unix time, or null while it is switched on.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function switchedOffSince(): ?int
    {
        $entry = $this->durable->get(self::COLLECTION, self::KEY);
        return $entry === null ? null : (int) $entry->value;
    }
    /**
     * {@inheritDoc}
     *
     * True while the sign-in is switched off, the state cannot be read, or the other block holds.
     */
    public function blocked(): bool
    {
        try {
            if ($this->durable->get(self::COLLECTION, self::KEY) !== null) {
                return \true;
            }
        } catch (\Throwable) {
            return \true;
        }
        return $this->other?->blocked() ?? \false;
    }
}
