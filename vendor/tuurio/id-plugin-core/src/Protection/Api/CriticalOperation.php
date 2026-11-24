<?php

/**
 * The fixed list of critical operations.
 *
 * Use cases UC-02, UC-05, UC-06, UC-08, UC-09, UC-20, UC-21 and UC-22. Requirements ANF-KERN-422
 * (exactly these operations are critical; the four-eyes approval applies to all of them except
 * linking the own account and confirming the own new e-mail address) and ANF-KERN-421 (a website
 * account without a link can run no critical operation except linking itself).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

/**
 * Names each critical operation once; the list in the README of the core repeats it.
 *
 * Before any of them the core asks for a renewed Tuurio sign-in ({@see Reauthentication}). An
 * extension may later mark operations of its own as critical through a declared interface, but it
 * cannot remove one of these (ANF-KERN-422 (2), (3); with the remaining critical operations).
 */
enum CriticalOperation : string
{
    /**
     * Change a setting in the weaker direction (UC-02, ANF-KERN-608).
     */
    case WeakenSettings = 'weaken_settings';
    /**
     * Remove the plugin (UC-05).
     */
    case RemovePlugin = 'remove_plugin';
    /**
     * Change the tenant domain (UC-06).
     */
    case ChangeTenantDomain = 'change_tenant_domain';
    /**
     * Link the own account with Tuurio (UC-08; after the emergency access ANF-KERN-408).
     */
    case LinkOwnAccount = 'link_own_account';
    /**
     * Link an account with backend access, or remove its link (UC-09, UC-20, UC-21).
     */
    case LinkOrUnlinkBackendAccount = 'link_or_unlink_backend_account';
    /**
     * Confirm the new e-mail address Tuurio reported for an account with backend access
     * (ANF-KERN-126).
     */
    case ConfirmBackendEmail = 'confirm_backend_email';
    /**
     * Tells whether the operation needs the approval of a second administrator when the four-eyes
     * approval is switched on (ANF-KERN-423).
     *
     * @return bool False for linking the own account and confirming the own new e-mail address, where
     *              the owner acts on the own account; true for every other operation.
     */
    public function needsFourEyes(): bool
    {
        return match ($this) {
            self::LinkOwnAccount, self::ConfirmBackendEmail => \false,
            self::WeakenSettings, self::RemovePlugin, self::ChangeTenantDomain, self::LinkOrUnlinkBackendAccount => \true,
        };
    }
}
