<?php

/**
 * One piece of data the core keeps about a person, as a module reports it for information or deletion.
 *
 * Use case UC-26. Requirement ANF-KERN-633 (all data the core keeps about a person are listed; what it
 * must keep is named with its reason, for example a block against reuse after ANF-KERN-137 or log
 * entries within their period after ANF-KERN-631).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Names the kind of data, its values and, for data kept, the reason.
 */
final class PersonalDataItem
{
    /**
     * Creates the item.
     *
     * @param string                $kind         What it is, for example `account_link`; the
     *                                            binding shows it translated where it can.
     * @param array<string, string> $values       The values by name, never a secret or a token.
     * @param string|null           $keptBecause  Why the data stay after a deletion, as the key of a
     *                                            {@see \TuurioId\Core\Shared\Api\UserMessage} that the
     *                                            binding shows translated (ANF-KERN-613), or null for
     *                                            data that are listed or deleted.
     */
    public function __construct(public readonly string $kind, public readonly array $values, public readonly ?string $keptBecause = null)
    {
    }
}
