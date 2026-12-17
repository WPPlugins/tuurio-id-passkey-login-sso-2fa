<?php

/**
 * Module description of Shared, the value types several modules use.
 *
 * Use case UC-40. Requirements ANF-KERN-703 and ANF-KERN-704.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Shared: value types that several modules use, and the version of the core.
 *
 * Purpose: one definition of every value that more than one module needs, so that each notion is
 * defined once.
 *
 * Requirements: ANF-KERN-707 (version); values used by the other modules.
 *
 * Interfaces: {@see ModuleDescriptor}, {@see CoreVersion}, {@see Clock} and {@see SystemClock}, {@see RandomSource} and {@see SystemRandom}, {@see Issuer}, {@see TuurioAccountId}, {@see AccountRef}, {@see SiteAddress}, {@see AddressQuery}, {@see UserMessage} with {@see MessagePlaceholder}, {@see TextKind} and {@see TextAudience} (where a text stands and who reads it, ANF-KERN-744), {@see ServiceNames} (the name of the sign-in service by the readers of a text, ANF-KERN-610), {@see MailLayout} with {@see MailBranding} (the one layout of the e-mails, ANF-KERN-616), {@see StrictJson}, {@see Base64Url}, {@see InvalidInput}, {@see DownloadFile} (a file handed to an administrator as attachment that the browser never shows or runs), {@see GuardedLogger} (the binding's PSR-3 log, so that a failing log never changes what the core does).
 *
 * Dependencies: none inside the core; the architecture check rejects a dependency of Shared on any
 * other module.
 *
 * Errors: {@see InvalidInput} for values that fail their checks; the message names the check, never the value.
 *
 * Side effects: none, except that {@see GuardedLogger} writes to the binding's log.
 *
 * Example:
 *
 * ```php
 * $module = \TuurioId\Core\Shared\Api\SharedModule::descriptor();
 * echo $module->name . ': ' . $module->purpose;
 * ```
 */
final class SharedModule
{
    /**
     * Prevents instances; the class offers its descriptor only.
     */
    private function __construct()
    {
    }
    /**
     * Describes the module.
     *
     * @return ModuleDescriptor Name, purpose and requirements of Shared.
     */
    public static function descriptor(): \TuurioId\Core\Shared\Api\ModuleDescriptor
    {
        return new \TuurioId\Core\Shared\Api\ModuleDescriptor('Shared', 'Value types that several modules use, and the version of the core.', 'ANF-KERN-707 (version); values used by the other modules');
    }
}
