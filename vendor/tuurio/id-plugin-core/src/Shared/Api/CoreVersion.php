<?php

/**
 * Version of the core.
 *
 * Use cases UC-04 (update) and UC-40 (an expert finds the version). Requirement ANF-KERN-707: every
 * version is numbered according to Semantic Versioning 2.0.0 and has an entry in CHANGELOG.md.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Holds the version number of the core.
 *
 * Before a release the number carries the pre-release label `dev`, and CHANGELOG.md collects the
 * changes under "Unreleased". A release removes the label and gives the changelog section the same
 * number; a test checks that both agree.
 */
final class CoreVersion
{
    /**
     * The version according to Semantic Versioning 2.0.0.
     */
    public const VERSION = '0.9.0';
    /**
     * Prevents instances; the class holds a constant only.
     */
    private function __construct()
    {
    }
}
