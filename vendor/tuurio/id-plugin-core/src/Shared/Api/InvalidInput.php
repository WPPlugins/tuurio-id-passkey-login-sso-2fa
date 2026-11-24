<?php

/**
 * Rejection of an input the core does not accept.
 *
 * Use cases UC-12, UC-13, UC-14 and UC-08. Requirement ANF-KERN-433: every input is checked against a
 * fixed list of fields with type and format, and anything else is rejected, never rewritten.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Thrown when a value fails the core's checks.
 *
 * The message names the check that failed, for the log only. It never contains the rejected value
 * itself, because that value may be a token, a code or a secret (ANF-KERN-501).
 */
final class InvalidInput extends \RuntimeException
{
}
