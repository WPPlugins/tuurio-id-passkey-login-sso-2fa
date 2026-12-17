<?php

/**
 * How taking over access data ended.
 *
 * Use case UC-01, steps 3 to 7, error F8. Requirements ANF-KERN-601, ANF-KERN-602 and ANF-KERN-142.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Internal;

/**
 * The outcome of {@see AccessDataTakeover::store()}.
 */
enum TakeoverResult
{
    /**
     * The access data are stored and read back as written.
     */
    case Stored;
    /**
     * Another step of the setup was writing at the same time; nothing was stored.
     */
    case Busy;
    /**
     * No consent to connect is stored; nothing was stored.
     */
    case NoConsent;
    /**
     * The acting account no longer administers the installation; nothing was stored.
     */
    case NoAdministrator;
    /**
     * The website was connected once and the access data belong to another tenant domain; nothing was
     * stored (UC-01 F8).
     */
    case OtherTenant;
    /**
     * The access data a change to a new client rests on changed while it ran, for example by hand;
     * nothing was stored (ANF-KERN-749 (c), ANF-KERN-136).
     */
    case Changed;
    /**
     * The access data read back differently than written and the setup's own fields were undone
     * (safety stop, ANF-KERN-142).
     */
    case Undone;
}
