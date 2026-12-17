<?php

/**
 * The box in the profile of a linked website account: which service it is linked with, the e-mail
 * address managed there, the link to the account page and what deleting means.
 *
 * Use cases UC-16 (steps 2 and 4, F2) and UC-22 (step 5). Requirements ANF-KERN-611 (the box with its
 * sentences, the address only for reading, the link to `/` of the tenant domain, no management of
 * passkeys, password or address of its own), ANF-KERN-610 (the service's name as the sign-in button
 * names it) and ANF-KERN-613 (every text a key of {@see UserMessage}).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\Binding\Api\AccountProfile;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Oidc\Api\ProviderDirectory;
use TuurioId\Core\Settings\Api\TuurioLinks;
use TuurioId\Core\Settings\Api\TuurioTarget;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Describes the box for the system binding, which shows it in the host's profile page with the host's
 * markup (ANF-KERN-614) and, while the box is shown, offers no field to change the e-mail address.
 *
 * The box exists only for an account linked now (read fresh from the link store). The account page it
 * links to comes from the one place that forms the links to Tuurio ({@see TuurioLinks}, ANF-KERN-748):
 * `/` of the stored tenant domain; a website that is not connected shows the box without the link. The
 * service's name comes from the branding of the configured tenant, as for the sign-in button; without a
 * branding the texts use {@see UserMessage::ServiceNeutral}.
 *
 * Example, in the binding's profile page:
 *
 * ```php
 * $box = $profileBox->forAccount($account);
 * if ($box !== null) {
 *     // show $box->texts with $box->serviceName, $box->email read-only and, unless it is null, a
 *     // link to $box->accountPage
 * }
 * ```
 */
final class ProfileBox
{
    /**
     * Creates the box's source.
     *
     * @param LinkStore         $links    The binding's links.
     * @param AccountProfile    $profiles The binding's stored addresses.
     * @param ProviderDirectory $provider Tuurio's discovery, for the branding.
     * @param TuurioLinks       $tuurio   Forms the address of the account page.
     */
    public function __construct(private readonly LinkStore $links, private readonly AccountProfile $profiles, private readonly ProviderDirectory $provider, private readonly TuurioLinks $tuurio)
    {
    }
    /**
     * Describes the box for an account.
     *
     * @param AccountRef $account The website account whose profile is shown.
     *
     * @return ProfileBoxView|null The box, or null if the account is not linked; then the profile shows
     *                             no box and the host's own fields.
     *
     * @throws \RuntimeException If the binding's storage fails.
     */
    public function forAccount(AccountRef $account): ?\TuurioId\Core\AccountLink\Api\ProfileBoxView
    {
        $tuurio = $this->links->findByAccount($account);
        if ($tuurio === null) {
            return null;
        }
        return new \TuurioId\Core\AccountLink\Api\ProfileBoxView($this->provider->signInButton($tuurio->issuer)->serviceName(), $this->profiles->profile($account)?->email, $this->tuurio->url(TuurioTarget::Account));
    }
    /**
     * Tells whether the host's field for the e-mail address of an account must be read-only.
     *
     * @param AccountRef $account The account.
     *
     * @return bool True while the account is linked: the address is managed at the sign-in service and
     *              taken over from there (ANF-KERN-611, ANF-KERN-125).
     *
     * @throws \RuntimeException If the binding's storage fails.
     */
    public function emailIsReadOnly(AccountRef $account): bool
    {
        return $this->links->findByAccount($account) !== null;
    }
}
