<?php

/**
 * Every session of WordPress of one account, for the core.
 *
 * Use cases UC-08 step 4, UC-11 step 6, UC-20 step 4, UC-24 step 5 and UC-06 step 7. Requirements
 * ANF-KERN-729 (when an account is linked, linked anew or the tenant domain changes, every session of
 * the account ends, also the ones of a password sign-in), ANF-WP-308 (no session of an earlier
 * password sign-in goes on after linking) and ANF-KERN-204.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\HostAccountSessions;
use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Ends the sessions of an account through the session handling of WordPress.
 *
 * The core calls it through its link store ({@see \TuurioId\Core\Session\Api\SessionEndingLinks}),
 * so every way of linking ends the sessions at one place, and a failure takes the new link back. A
 * session is named by the check value WordPress stores for its token, as
 * {@see SessionTable::current()} names it.
 */
final class AccountSessions implements HostAccountSessions
{
    /**
     * {@inheritDoc}
     *
     * An account WordPress does not have has no session; nothing is ended.
     *
     * @param AccountRef  $account         The website account.
     * @param string|null $keep_session_id The check value of the one session that stays, or null.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function endAllOf(AccountRef $account, ?string $keep_session_id): int
    {
        $user = \TuurioId\WordPress\Accounts::user($account);
        return null === $user ? 0 : \TuurioId\WordPress\PasswordGuard::end_sessions_except($user->ID, $keep_session_id);
    }
}
