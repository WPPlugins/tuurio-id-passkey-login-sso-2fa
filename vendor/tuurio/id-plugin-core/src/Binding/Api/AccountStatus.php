<?php

/**
 * State of a website account as the system binding reports it at the moment of the query.
 *
 * Use cases UC-12, UC-08 and UC-01. Requirements ANF-KERN-132 (a locked account is not signed in),
 * ANF-KERN-136 (state checked immediately before the effect), ANF-KERN-206 (limits for accounts
 * with and without backend access), ANF-KERN-118 and ANF-KERN-140 (only an administrator of the
 * whole installation links the own account as the first one), ANF-KERN-602 (only administrators of
 * the website reach the setup).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Says whether an account exists, is locked by the website, has backend access and administers the
 * whole installation.
 *
 * The values hold only for the moment the binding answered; the core asks again
 * immediately before every effect instead of keeping them.
 */
final class AccountStatus
{
    /**
     * Creates the state.
     *
     * @param bool $exists        True if the website still has the account.
     * @param bool $locked        True if the website has locked the account; a locked account is not
     *                            signed in (ANF-KERN-132).
     * @param bool $backendAccess     True if the account may enter the website's backend (term
     *                                "backend access" of the baseline) in any area of the installation,
     *                                not only in the area of the current request; the core treats
     *                                backend access in one area as backend access everywhere
     *                                (ANF-KERN-138 (3)).
     * @param bool $installationAdmin True if the account administers the whole installation and may
     *                                open the plugin's settings, not only one area of it
     *                                (ANF-KERN-118, ANF-KERN-140). A demoted administrator keeps
     *                                backend access but loses this, so only this value shows it.
     */
    public function __construct(public readonly bool $exists, public readonly bool $locked, public readonly bool $backendAccess, public readonly bool $installationAdmin)
    {
    }
    /**
     * Returns the state of an account the website does not have.
     *
     * @return self Not existing, not locked, without backend access, no administrator.
     */
    public static function missing(): self
    {
        return new self(\false, \false, \false, \false);
    }
    /**
     * Tells whether the account may be signed in at all.
     *
     * @return bool True if it exists and is not locked.
     */
    public function isUsable(): bool
    {
        return $this->exists && !$this->locked;
    }
    /**
     * Tells whether the account is an administrator of the whole installation who may act now.
     *
     * The one definition of "administrator of the installation" in the core: it
     * exists, is not locked, has backend access and administers the whole installation. Linking the
     * own account (ANF-KERN-118, ANF-KERN-140), ticking the checklist to secure the access
     * (ANF-KERN-426), switching off the own password sign-in (ANF-KERN-404) and the setup
     * (ANF-KERN-602) all ask this; a demoted administrator keeps backend access and fails it.
     *
     * @return bool True if all holds.
     */
    public function administersInstallation(): bool
    {
        return $this->isUsable() && $this->backendAccess && $this->installationAdmin;
    }
}
