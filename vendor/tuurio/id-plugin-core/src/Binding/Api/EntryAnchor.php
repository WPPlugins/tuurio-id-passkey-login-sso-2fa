<?php

/**
 * The marks of single entries on the pages of the plugin, so that a link in an e-mail leads straight
 * to the entry it is about.
 *
 * Use cases UC-03, UC-10, UC-25 and UC-30. Requirements ANF-KERN-616 (links lead to the target the flow
 * provides, with the name of that target) and ANF-WP-211 (the e-mail names where the list stands); the
 * recipient lands on the entry the e-mail names instead of on the top of a long list.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Gives the one mark of an entry that both the e-mail and the page use.
 *
 * Why one definition here: the core writes the mark into the link of an e-mail
 * ({@see \TuurioId\Core\AccountLink\Api\AdministratorMail::entryAddress()}) and the system binding
 * writes the same mark as the `id` of the entry on its page; a mark worked out in two places would drift
 * apart and the link would silently land on the top of the page.
 *
 * Why a hash: the address of a page carries no value of a person ({@see PluginPages::adminPage()}), and
 * an e-mail is kept in mailboxes. The mark therefore names the entry by a shortened SHA-256 of its
 * identifier, never by the identifier itself. The prefix keeps the marks of the three kinds apart and
 * apart from the other `id` attributes of a page; the result is a valid HTML `id` and URL fragment.
 *
 * Example: `EntryAnchor::account(new AccountRef('42', 'users'))` gives `tuurio-id-account-` followed by
 * 20 hexadecimal digits; a page writes it as `id` of the account's row, the e-mail links to
 * `<page>#tuurio-id-account-…`.
 */
final class EntryAnchor
{
    /**
     * The number of hexadecimal digits of the hash in a mark: 80 bits keep the marks of one page apart.
     */
    private const DIGITS = 20;
    /**
     * Not to be created: the class only holds the definition.
     */
    private function __construct()
    {
    }
    /**
     * Returns the mark of a linked account on the page of the linked accounts.
     *
     * @param AccountRef $account The account of the website.
     *
     * @return string The mark, without the leading `#`.
     */
    public static function account(AccountRef $account): string
    {
        return self::mark('account', $account->pool . '|' . $account->id);
    }
    /**
     * Returns the mark of an entry of the waiting room.
     *
     * @param string $key The key of the entry, as the waiting room hands it out.
     *
     * @return string The mark, without the leading `#`.
     */
    public static function waiting(string $key): string
    {
        return self::mark('waiting', $key);
    }
    /**
     * Returns the mark of a request of the two-person approval.
     *
     * @param string $id The identifier of the request.
     *
     * @return string The mark, without the leading `#`.
     */
    public static function approval(string $id): string
    {
        return self::mark('approval', $id);
    }
    /**
     * Builds a mark from its kind and the identifier of the entry.
     *
     * @param string $kind       The kind of entry.
     * @param string $identifier The identifier.
     *
     * @return string The mark.
     */
    private static function mark(string $kind, string $identifier): string
    {
        return 'tuurio-id-' . $kind . '-' . substr(hash('sha256', $kind . '|' . $identifier), 0, self::DIGITS);
    }
}
