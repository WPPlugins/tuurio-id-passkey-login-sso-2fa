<?php

/**
 * The addresses of pages that only the system binding knows: the public handbook page on the
 * emergency access, the host's page where an account gets administrator rights, the sign-in page and
 * the plugin's page of the linked accounts.
 *
 * Use cases UC-24 (step 2), UC-08 (step 6, error F5) and UC-03 (D5). Requirements ANF-KERN-405 (the hint
 * "Locked out as an administrator?" at the entrance to the backend links the public handbook) and
 * ANF-KERN-426 (each point of the checklist to secure the access leads to its place: the handbook for
 * the emergency access; for point (d) the page of the linked accounts, with the way to a further linked
 * administrator).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Implemented by the system binding.
 *
 * The core names these places as `Protection\Api\HardeningLink::Handbook` and
 * `HardeningLink::LinkedAccounts` (also `BackendEntryNotice::handbookLink()`); the binding shows them
 * with the addresses from here. What an implementation must deliver:
 *
 * - {@see self::handbookPage()}: an absolute `https://` address of the handbook page on the emergency
 *   access of this plugin's version, readable without signing in anywhere, because a person who is
 *   locked out needs it (ANF-KERN-405); never an address of the website's administration.
 * - {@see self::addAdministratorPage()}: the host's own page in its administration where an
 *   administrator gives a further account administrator rights or creates one, as a page of this
 *   website (ANF-KERN-426 (d): the plugin gives no rights itself and names this place for step 1 of
 *   the way).
 * - {@see self::signInPage()}: the website's own sign-in page, where a person signs in with the sign-in
 *   service, as a page of this website (ANF-KERN-426 (d): step 2 of the way).
 * - {@see self::linkedAccountsPage()}: the plugin's page in the administration that lists the linked
 *   accounts, marks the ones that administer the installation and names the next step for those that
 *   are not linked, as a page of this website (ANF-KERN-426 (d), criterion (7)). There is no page of
 *   its own for a second administrator.
 * - {@see self::adminPage()}: the page of the plugin in the administration that a name of
 *   {@see AdminPage} stands for, as a page of this website; {@see self::extensionPage()} the page of one
 *   other extension, by the binding's identifier; {@see self::accountPage()} the host's page where an
 *   administrator edits one account. The e-mails to administrators lead there (ANF-KERN-616,
 *   ANF-WP-211). They carry no secret; the account page names the account by the host's identifier
 *   only, the extension page the extension's identifier.
 * - All are fixed for the installation, carry no secret, and change nothing when read. The contract
 *   test `PluginPagesContract` holds these guarantees.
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
     * Returns the address of the host's page where an account gets administrator rights.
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
     * Returns the address of the plugin's page of the linked accounts in the administration.
     *
     * @return string An absolute address of a page of this website, without a value of a person.
     */
    public function linkedAccountsPage(): string;
    /**
     * Returns the address of a page of the plugin in the administration.
     *
     * @param AdminPage $page The page.
     *
     * @return string An absolute address of a page of this website, without a value of a person.
     */
    public function adminPage(\TuurioId\Core\Binding\Api\AdminPage $page): string;
    /**
     * Returns the address of the page of one other extension of the system in the plugin.
     *
     * @param string $id The binding's identifier of the extension, as it reports it to the core.
     *
     * @return string An absolute address of a page of this website.
     */
    public function extensionPage(string $id): string;
    /**
     * Returns the address of the host's page where an administrator edits an account.
     *
     * @param \TuurioId\Core\Shared\Api\AccountRef $account The account.
     *
     * @return string An absolute address of a page of this website that names the account by the
     *                host's identifier only.
     */
    public function accountPage(\TuurioId\Core\Shared\Api\AccountRef $account): string;
}
