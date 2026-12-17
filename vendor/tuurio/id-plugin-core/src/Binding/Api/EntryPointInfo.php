<?php

/**
 * One entry point of the installation, as the system binding reports it.
 *
 * Use cases UC-02 and UC-10. Requirements ANF-KERN-144 (the place where a sign-in with Tuurio begins,
 * bound to the sign-in at its start) and ANF-KERN-607 (settings per entry point, falling back to those of
 * the area).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Names an entry point, its pool and the presets the binding proposes for it.
 *
 * An entry point is a place where a sign-in with Tuurio can begin: the sign-in page or the registration of
 * the system, or a form of another extension the binding supports. It is no protection: a person who
 * wants to avoid the waiting room can take an entry point that admits at once, which is why the settings
 * page says so (ANF-KERN-607).
 */
final class EntryPointInfo
{
    /**
     * The form of an identifier: lower case letters, digits and hyphens, at most 64 characters.
     */
    public const ID_PATTERN = '/^[a-z0-9][a-z0-9-]{0,63}$/D';
    /**
     * Key under which a sign-in keeps its entry point among the values of its flow, bound at the start
     * and never taken from the return (ANF-KERN-144, ANF-KERN-302).
     */
    public const FLOW_VALUE = 'entry';
    /**
     * Creates the description of an entry point.
     *
     * @param string       $id               The identifier, of the form {@see self::ID_PATTERN}; it is
     *                                       stored with the sign-in and in the settings.
     * @param string       $name             The name the host shows for it, already in the language of the
     *                                       page.
     * @param string       $pool             The pool new accounts from this entry point belong to.
     * @param bool|null    $presetAutoCreate The preset of "admit at once" (true) or "waiting room"
     *                                       (false); null to follow the area.
     * @param string|null  $presetRole       The preset role of accounts the core creates from this entry
     *                                       point; null to follow the area. A role with backend access is
     *                                       never used (ANF-KERN-105).
     * @param bool         $roleByExtension  True if accounts from this entry point are created by the other
     *                                       extension, which sets their role itself; the settings then show
     *                                       the role and offer no choice (ANF-KERN-145, ANF-KERN-607).
     * @param list<string> $facts            Sentences the settings show unchanged and read-only: what the
     *                                       other extension decides about its registration, with the way to
     *                                       its setting (ANF-KERN-607); already in the language of the page.
     * @param bool         $newAccounts      False if the other extension behind this entry point has its
     *                                       own registration switched off: the core then creates no new
     *                                       account from it, whatever the settings say, and answers with
     *                                       {@see \TuurioId\Core\Shared\Api\UserMessage::NoNewAccountsHere};
     *                                       existing accounts still sign in (ANF-WP-502 (i)).
     *
     * @throws \InvalidArgumentException If the identifier is not of the form {@see self::ID_PATTERN}.
     */
    public function __construct(public readonly string $id, public readonly string $name, public readonly string $pool, public readonly ?bool $presetAutoCreate = null, public readonly ?string $presetRole = null, public readonly bool $roleByExtension = \false, public readonly array $facts = [], public readonly bool $newAccounts = \true)
    {
        if (preg_match(self::ID_PATTERN, $id) !== 1) {
            throw new \InvalidArgumentException('An entry point needs an identifier of the declared form');
        }
    }
}
