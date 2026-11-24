<?php

/**
 * The host's report that the sign-in through Tuurio must not be used now.
 *
 * Use cases UC-03 (step 2), UC-01 and UC-12. Requirements of the system bindings that lock the sign-in
 * through Tuurio while another extension of the system has a second step of its own switched on, for
 * example ANF-WP-210, with ANF-KERN-501 (one fixed, neutral message for the person), ANF-KERN-631 (the
 * refusal is logged) and ANF-KERN-703 (the core holds no term of a host system: which extension locks
 * and why, the binding says).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Optional; implemented by a system binding whose system can be in a state in which a sign-in through
 * Tuurio would not be safe or would not work.
 *
 * Why here and not in the binding's own pages: every way that begins or completes a sign-in through
 * Tuurio passes the core's authorization flows, so one question there closes all of them at once: the
 * sign-in itself, linking the own account, linking again, the test sign-in and a change of the tenant.
 * The check of a running session and the renewed sign-in for a critical operation of a running session
 * stay free, because the sessions that exist go on.
 *
 * Binding contract: the answer is read fresh at each call, without a cache that outlives the request,
 * and never throws; a state that cannot be read counts as not blocked, and the binding reports nothing
 * it could not read. The binding itself tells the administrators what blocks and how to end it.
 */
interface SignInBlock
{
    /**
     * Tells whether the sign-in through Tuurio is blocked now.
     *
     * @return bool True while no sign-in through Tuurio may begin or complete.
     */
    public function blocked(): bool;
}
