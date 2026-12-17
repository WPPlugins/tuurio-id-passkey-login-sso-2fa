<?php

/**
 * The decision an administrator took about another extension of the system.
 *
 * Use cases UC-03 and UC-08. Requirements of the system bindings whose administrators decide how to
 * go on with another extension, for example ANF-WP-217 (the ways, the confirmed version, who decided
 * and when), with ANF-KERN-631 and ANF-KERN-703 (the core holds no term of a host system).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Holds what {@see ExtensionNotices} keeps of a decision: the way, the version and the findings the
 * extension had then, the account that decided and the time.
 *
 * The value only describes; whether the decision still holds is decided by
 * {@see ExtensionNotices::decisions()}, which returns only decisions that do.
 *
 * Example: `if ($decision->way === ExtensionDecision::WAY_CONTINUE) { echo $decision->version; }`
 */
final class ExtensionDecision
{
    /**
     * The way "the administrator switches the other extension off".
     */
    public const WAY_EXTENSION_OFF = 'extension-off';
    /**
     * The way "the administrator switches the sign-in service off".
     */
    public const WAY_SERVICE_OFF = 'service-off';
    /**
     * The way "both keep running"; it needs the confirmation that the warning was read.
     */
    public const WAY_CONTINUE = 'continue';
    /**
     * The way "the sign-in service is not offered in the forms of this extension".
     */
    public const WAY_SUSPEND = 'suspend';
    /**
     * The way "the sign-in service is offered in the forms of this extension again": it takes a
     * suspension back (ANF-WP-217 (3)). A binding offers it only while {@see self::WAY_SUSPEND} holds
     * and reads it as no decision, so the core takes it back with the next reading of the decisions.
     */
    public const WAY_RESUME = 'resume';
    /**
     * Every way there is; which of them an extension offers, the binding says.
     */
    public const WAYS = [self::WAY_EXTENSION_OFF, self::WAY_SERVICE_OFF, self::WAY_CONTINUE, self::WAY_SUSPEND, self::WAY_RESUME];
    /**
     * Creates the decision.
     *
     * @param string       $way      The way, one of {@see self::WAYS}.
     * @param string       $version  The version of the extension the decision was taken for, as the
     *                               binding named it; an empty text if it could not be read.
     * @param list<string> $findings The binding's identifiers of the findings the extension had then.
     * @param AccountRef   $account  The account that decided.
     * @param int          $at       When, as a Unix time.
     */
    public function __construct(public readonly string $way, public readonly string $version, public readonly array $findings, public readonly AccountRef $account, public readonly int $at)
    {
    }
}
