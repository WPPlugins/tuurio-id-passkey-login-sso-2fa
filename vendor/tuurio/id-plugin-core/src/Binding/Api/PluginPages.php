<?php

/**
 * The addresses of pages that only the system binding knows: the public handbook page on the
 * emergency access, the host's page to set up a further administrator, the sign-in page and the
 * plugin's page of the own account.
 *
 * Use cases UC-24 (step 2), UC-08 (error F5) and UC-03 (D5). Requirements ANF-KERN-405 (the hint "Locked
 * out as an administrator?" at the entrance to the backend links the public handbook) and ANF-KERN-426
 * (each point of the checklist to secure the access leads to its place: the handbook for the emergency
 * access, the page to set up a second administrator).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Implemented by the system binding.
 *
 * The core names these places as `Protection\Api\HardeningLink::Handbook` and
 * `HardeningLink::SecondAdmin` (also `BackendEntryNotice::handbookLink()`); the binding shows them with
 * the addresses from here. What an implementation must deliver:
 *
 * - {@see self::handbookPage()}: an absolute `https://` address of the handbook page on the emergency
 *   access of this plugin's version, readable without signing in anywhere, because a person who is
 *   locked out needs it (ANF-KERN-405); never an address of the website's administration.
 * - {@see self::addAdministratorPage()}: the host's own page in its administration where an
 *   administrator gives a further account administrator rights or creates one, as a page of this
 *   website (ANF-KERN-426).
 * - {@see self::signInPage()}: the website's own sign-in page, where a person signs in with the sign-in
 *   service, as a page of this website (ANF-KERN-426 (d): the notification to the chosen second
 *   administrator names it).
 * - {@see self::ownAccountPage()}: the plugin's page in the administration where a signed-in person
 *   sees the own account and accepts the office of the second administrator, as a page of this website
 *   (ANF-KERN-426 (d)).
 * - All are fixed for the installation, carry no value of a person or a secret, and change nothing
 *   when read. The contract test `PluginPagesContract` holds these guarantees.
 */
interface PluginPages
{
    /**
     * Returns the address of the public handbook page on the emergency access.
     *
     * @return string An absolute `https://` address outside the website's administration.
     */
    public function handbookPage(): string;
    /**
     * Returns the address of the host's page to set up a further administrator.
     *
     * @return string An absolute address of a page of this website.
     */
    public function addAdministratorPage(): string;
    /**
     * Returns the address of the website's own sign-in page.
     *
     * @return string An absolute address of a page of this website, without a value of a person.
     */
    public function signInPage(): string;
    /**
     * Returns the address of the plugin's page of the own account in the administration.
     *
     * @return string An absolute address of a page of this website, without a value of a person.
     */
    public function ownAccountPage(): string;
}
