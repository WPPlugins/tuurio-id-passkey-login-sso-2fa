<?php

/**
 * The register of critical operations and their handlers.
 *
 * Use cases UC-15 (further operations that the website or an agency fixes, through a declared
 * interface) and UC-25. Requirement ANF-KERN-422 (exactly the listed operations are critical;
 * extensions can mark further operations as critical through a declared interface, but remove none of
 * the list; the four-eyes approval applies to all of them except linking the own account and confirming
 * the own new e-mail address).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Binding\Api\AccountStatus;
/**
 * Knows which operations are critical, whether each needs the four-eyes approval, and which handler
 * runs it.
 *
 * The operations of {@see CriticalOperation} are critical from the start, whether a handler is
 * registered or not; the register has no way to remove one or to switch off its four-eyes approval, and
 * an extension cannot register an operation under one of their names (ANF-KERN-422 (3)). An extension
 * adds an operation of its own with {@see self::registerExtension()}, and from then on the renewed
 * sign-in and, if it says so, the four-eyes approval apply to it (ANF-KERN-422 (2)). A handler is
 * registered once; a second registration under the same name is refused, so that nobody can replace
 * the handler of an operation on the way.
 */
final class CriticalOperationRegistry
{
    /**
     * The handlers by operation name.
     *
     * @var array<string, CriticalOperationHandler>
     */
    private array $handlers = [];
    /**
     * Whether each operation an extension registered needs the four-eyes approval.
     *
     * @var array<string, bool>
     */
    private array $extensions = [];
    /**
     * Registers the handler of an operation of the fixed list.
     *
     * @param CriticalOperation        $operation The operation.
     * @param CriticalOperationHandler $handler   Its handler.
     *
     * @throws \LogicException If the operation has a handler already.
     */
    public function registerCore(\TuurioId\Core\Protection\Api\CriticalOperation $operation, \TuurioId\Core\Protection\Api\CriticalOperationHandler $handler): void
    {
        $this->add($operation->value, $handler);
    }
    /**
     * Registers an operation of an extension as critical.
     *
     * @param string                   $name      The operation's name, matching
     *                                            {@see OperationRequest::NAME_PATTERN} and not a name of
     *                                            the fixed list.
     * @param bool                     $fourEyes  True if a second administrator must approve it while
     *                                            the four-eyes approval is switched on.
     * @param CriticalOperationHandler $handler   Its handler.
     *
     * @throws \InvalidArgumentException If the name is malformed or belongs to the fixed list.
     * @throws \LogicException           If an operation of that name is registered already.
     */
    public function registerExtension(string $name, bool $fourEyes, \TuurioId\Core\Protection\Api\CriticalOperationHandler $handler): void
    {
        if (preg_match(\TuurioId\Core\Protection\Api\OperationRequest::NAME_PATTERN, $name) !== 1 || \TuurioId\Core\Protection\Api\CriticalOperation::tryFrom($name) !== null) {
            throw new \InvalidArgumentException('An extension can add a critical operation under a name of its own only');
        }
        $this->add($name, $handler);
        $this->extensions[$name] = $fourEyes;
    }
    /**
     * Tells whether an operation is critical.
     *
     * @param string $name The operation's name.
     *
     * @return bool True for every operation of the fixed list and every registered extension.
     */
    public function isCritical(string $name): bool
    {
        return \TuurioId\Core\Protection\Api\CriticalOperation::tryFrom($name) !== null || isset($this->extensions[$name]);
    }
    /**
     * Tells whether an operation needs the approval of a second administrator while the four-eyes
     * approval is switched on.
     *
     * @param string $name The operation's name.
     *
     * @return bool The value of {@see CriticalOperation::needsFourEyes()} for the fixed list, the
     *              registered value for an extension, false for an unknown name.
     */
    public function needsFourEyes(string $name): bool
    {
        return \TuurioId\Core\Protection\Api\CriticalOperation::tryFrom($name)?->needsFourEyes() ?? $this->extensions[$name] ?? \false;
    }
    /**
     * Tells whether only administrators of the whole installation may approve an operation.
     *
     * @param string      $name The operation's name.
     * @param string|null $area The area the operation concerns, or null for the whole installation.
     *
     * @return bool True for changing settings of the installation, changing the tenant domain and
     *              removing the plugin (ANF-KERN-140 (2)), and for linking or unlinking an account with
     *              backend access that belongs to no single area, such as an account of several areas
     *              (ANF-KERN-140, supplement of 14.12.2026); false for a change of settings or of a link
     *              that concerns one area only, which the administrators of that area may decide as well. The one
     *              definition for approving; who may ask says
     *              {@see self::requesterFailure()}.
     */
    public static function forInstallationAdministrators(string $name, ?string $area = null): bool
    {
        return match (\TuurioId\Core\Protection\Api\CriticalOperation::tryFrom($name)) {
            \TuurioId\Core\Protection\Api\CriticalOperation::WeakenSettings, \TuurioId\Core\Protection\Api\CriticalOperation::LinkOrUnlinkBackendAccount => $area === null,
            \TuurioId\Core\Protection\Api\CriticalOperation::ChangeTenantDomain, \TuurioId\Core\Protection\Api\CriticalOperation::RemovePlugin => \true,
            default => \false,
        };
    }
    /**
     * Tells whether an account may ask for an operation, from its rights read now.
     *
     * The one definition for the requester: it is checked when the operation is asked
     * for and again right before the operation runs, after a renewed sign-in, an approval or a
     * confirmation by link, so that a requester who lost the rights in between gets nothing done
     * (ANF-KERN-140, ANF-KERN-423). The account must exist, be unlocked and have backend access. The
     * operations {@see self::forInstallationAdministrators()} names need an administrator of the whole
     * installation, and so does every change of settings, also one that concerns one area only: only
     * such administrators change the settings ({@see SettingsChanges::submit()}), the administrators of
     * the area may only approve it.
     *
     * @param AccountStatus    $status  The requester's status, read now.
     * @param OperationRequest $request The operation.
     *
     * @return string|null Why the account may not ask, for the log; null if it may.
     */
    public static function requesterFailure(AccountStatus $status, \TuurioId\Core\Protection\Api\OperationRequest $request): ?string
    {
        if (!$status->isUsable() || !$status->backendAccess) {
            return 'acting account missing, locked or without backend access';
        }
        $forInstallation = $request->operation === \TuurioId\Core\Protection\Api\CriticalOperation::WeakenSettings->value || self::forInstallationAdministrators($request->operation, $request->area);
        if ($forInstallation && !$status->administersInstallation()) {
            return 'operation is for administrators of the whole installation';
        }
        return null;
    }
    /**
     * Returns the handler of an operation.
     *
     * @param string $name The operation's name.
     *
     * @return CriticalOperationHandler|null The handler, or null if none is registered; then the
     *                                       operation cannot run.
     */
    public function handler(string $name): ?\TuurioId\Core\Protection\Api\CriticalOperationHandler
    {
        return $this->handlers[$name] ?? null;
    }
    /**
     * Adds a handler.
     *
     * @param string                   $name    The operation's name.
     * @param CriticalOperationHandler $handler The handler.
     *
     * @throws \LogicException If the name has a handler already.
     */
    private function add(string $name, \TuurioId\Core\Protection\Api\CriticalOperationHandler $handler): void
    {
        if (isset($this->handlers[$name])) {
            throw new \LogicException('A critical operation has a handler already');
        }
        $this->handlers[$name] = $handler;
    }
}
