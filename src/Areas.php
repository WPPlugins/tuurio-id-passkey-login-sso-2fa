<?php

/**
 * The areas of the installation: the single site, or every site of a network.
 *
 * Use cases UC-10, UC-12, UC-14 and UC-20. Requirements ANF-WP-114 (a single site is one area; in a
 * network every site is an area with its own address, domain and path, custom domains included;
 * accounts are shared across the network; membership of a site and admission with a role; the
 * administrators of a site are those with `manage_options` there, the super administrators administer
 * every site), ANF-WP-112 (an account with backend access on any site is never admitted
 * automatically), ANF-KERN-138, ANF-KERN-139 and ANF-KERN-140.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\AreaMembership;
use TuurioId\Core\Binding\Api\SiteArea;
use TuurioId\Core\Binding\Api\DividedInstallation;
use TuurioId\Core\Binding\Api\SiteAreas;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\InvalidInput;
/**
 * Reads sites, members and administrators from WordPress at every query, never from the request.
 *
 * The identifier of an area is the ID of its site as a decimal number, `1` for a single site; it stays
 * the same as long as the site exists. The address of an area is the address of its site as
 * {@see Site::currentSite()} builds it from the site's stored settings. On a single site every existing
 * account is a member, and the administrators of the one area are those of the whole installation, so
 * {@see self::administrators()} names none there (the interface leaves those out).
 *
 * @implements \IteratorAggregate<string, \Closure(): list<string>>
 */
final class Areas implements SiteAreas, AreaMembership, DividedInstallation, \IteratorAggregate
{
    /**
     * The actions of WordPress that report a stored change of a value of an account.
     *
     * @var list<string>
     */
    private const MEMBERSHIP_WRITES = array('added_user_meta', 'updated_user_meta', 'deleted_user_meta');
    /**
     * The code with which {@see self::admit()} keeps WordPress from writing a role for an account that
     * another operation has made a member meanwhile.
     */
    private const MEMBER_ALREADY = 'tuurio_id_member_already';
    /**
     * {@inheritDoc}
     *
     * A network of sites is divided into sites, also while one site is active (ANF-KERN-140).
     */
    public function dividedIntoAreas(): bool
    {
        return is_multisite();
    }
    /**
     * {@inheritDoc}
     *
     * In a network every site that is neither deleted, archived nor marked as spam, because only those
     * answer requests. The main site of the network comes first (`get_main_site_id()`), whatever its
     * ID: its first address is the main address whose logout notification address is registered at
     * Tuurio (ANF-KERN-138 (1), ANF-WP-112). The order of `get_sites()` alone, by ID, does not ensure
     * that, as the main site of a network need not have the lowest ID.
     *
     * Only sites with valid addresses can be return targets. Never silently designate a different
     * main site for logout notifications (ANF-KERN-138). The network check lists faulty site IDs.
     *
     * @throws InvalidInput If the main site or the single site has no usable address.
     */
    public function areas(): array
    {
        if (!is_multisite()) {
            return array(self::area_of_current_site());
        }
        $network = self::network_sites();
        if (($network['areas'][0]->area ?? null) !== $network['main']) {
            throw new InvalidInput('The main site has no usable address');
        }
        return $network['areas'];
    }
    /**
     * Returns the site IDs for the network diagnosis, without publishing any invalid URL.
     *
     * @return list<string> The affected sites, in network order.
     */
    public static function invalid_sites(): array
    {
        return is_multisite() ? self::network_sites()['invalid'] : array();
    }
    /**
     * Lists all active site IDs without depending on their addresses (ANF-KERN-140, ANF-KERN-615).
     *
     * @return \Traversable<string, \Closure(): list<string>> Active IDs and lazy base addresses for imprints.
     */
    public function getIterator(): \Traversable
    {
        if (!is_multisite()) {
            yield $this->currentArea() => static fn(): array => array(\TuurioId\WordPress\Site::base_url());
            return;
        }
        foreach (self::active_sites(get_main_site_id()) as $id) {
            yield (string) $id => static function () use ($id): array {
                $home = self::site_option($id, 'home');
                return is_string($home) && '' !== $home ? array(trailingslashit($home)) : array();
            };
        }
    }
    /**
     * Identifies the selected site when it cannot supply a usable sign-in address (UC-02).
     *
     * @param string $area The active site ID from the settings form.
     * @return string The name and ID, or just the ID if the name is missing.
     */
    public static function site_label(string $area): string
    {
        $id = \TuurioId\WordPress\NetworkSites::id($area);
        $name = null === $id ? null : self::site_option($id, 'blogname');
        return is_string($name) && '' !== $name ? html_entity_decode($name, \ENT_QUOTES, 'UTF-8') . ' (#' . $area . ')' : '#' . $area;
    }
    /**
     * Restores the caller's site if a callback interrupts the host's own switch back (ANF-WP-114).
     *
     * @param int    $id  The active site ID.
     * @param string $key The site option.
     * @return mixed The option as stored by the host.
     */
    private static function site_option(int $id, string $key): mixed
    {
        return \TuurioId\WordPress\NetworkSites::on_site($id, static fn(): mixed => get_blog_option($id, $key));
    }
    /**
     * Reads the network in the same order for identifiers and addresses.
     *
     * @param int $main The main site ID.
     * @return list<int> Every active site once, main site first.
     */
    private static function active_sites(int $main): array
    {
        $ids = \TuurioId\WordPress\NetworkSites::query(array('deleted' => 0, 'archived' => 0, 'spam' => 0))->ids();
        $first = array_values(array_filter($ids, static fn(int $id): bool => $id === $main));
        return array_merge($first, array_values(array_diff($ids, $first)));
    }
    /**
     * Reads addresses afresh so that repairing a site takes effect on the next query.
     *
     * @return array{main: string, areas: list<SiteArea>, invalid: list<string>} Main ID, usable areas and rejected site IDs.
     */
    private static function network_sites(): array
    {
        $main = get_main_site_id();
        $areas = array();
        $invalid = array();
        foreach (self::active_sites($main) as $site_id) {
            try {
                $areas[] = \TuurioId\WordPress\NetworkSites::on_site($site_id, static fn(): SiteArea => self::area_of_current_site());
            } catch (InvalidInput) {
                $invalid[] = (string) $site_id;
            }
        }
        return array('main' => (string) $main, 'areas' => $areas, 'invalid' => $invalid);
    }
    /**
     * {@inheritDoc}
     *
     * @return string The ID of the current site.
     */
    public function currentArea(): string
    {
        return (string) get_current_blog_id();
    }
    /**
     * {@inheritDoc}
     *
     * WordPress has one user table for every site of a network (ANF-WP-114).
     */
    public function accountsShared(): bool
    {
        return \true;
    }
    /**
     * {@inheritDoc}
     *
     * @param AccountRef $account The account.
     * @param string     $area    The area's identifier.
     */
    public function isMember(AccountRef $account, string $area): bool
    {
        $site_id = self::site_id($area);
        $user = \TuurioId\WordPress\Accounts::user($account);
        if (null === $site_id || null === $user) {
            return \false;
        }
        return !is_multisite() || is_user_member_of_blog($user->ID, $site_id);
    }
    /**
     * {@inheritDoc}
     *
     * The role must exist on the site and give backend access on none (ANF-WP-112). A member stays as
     * it is. Otherwise `add_user_to_blog()` adds the account with the role, under four rules.
     *
     * Every decision of the admission reads the membership as it is stored, from the database itself
     * ({@see self::stored_membership()}): the cache of WordPress and the filters other plugins put on
     * the values of an account can both answer with an earlier state, and neither may decide what is
     * written or removed (ANF-KERN-142).
     *
     * The admission is decided on the membership read at the moment of the write (ANF-KERN-142): as the last
     * filter on `can_add_user_to_blog`, right before WordPress
     * stores the role, the stored membership is read again. An account another operation has made a
     * member since the first check stays as that operation left it and counts as admitted; WordPress
     * writes nothing then. The filter decides for this account and this site only, and only once: what
     * a hook admits on the way, another account or another site, is left to WordPress.
     *
     * The result is checked after writing: the stored membership must name exactly the requested role
     * and give no backend access on that site, also when the account has backend access on another
     * site already. The operation's own change is the membership this request stored during the
     * admission: the role WordPress wrote and whatever hooks of other plugins made of it on the way. If
     * that own change does not fit the purpose, it is undone and answered as
     * {@see self::ROLE_GIVES_BACKEND_ACCESS}. A stored membership that is not the own change is the
     * change of another operation and stays untouched; unless it is exactly the requested admission,
     * the operation ends as a failure (safety stop), and so it does if the membership is gone.
     * A check after writing that cannot be made, because the stored membership cannot be read or a
     * hook throws, is a failure as well: the own change is undone under the same condition before the
     * failure goes on, so that no admission stays that was not checked (ANF-KERN-142, ANF-KERN-502).
     *
     * If a hook of another plugin throws while WordPress admits the account, the own change is undone
     * before the failure goes on, so a failure leaves the membership unchanged, as the interface
     * promises (ANF-KERN-502). WordPress switches to the site to read its roles, for the admission and
     * for its undoing, and does not switch back when a hook throws; every way out of this method
     * therefore ends on the site and with the stack of switched sites it began with, also when undoing
     * fails. On a single site every account is a member already.
     *
     * @param AccountRef $account The account.
     * @param string     $area    The area's identifier.
     * @param string     $role    The role.
     *
     * @throws \RuntimeException If WordPress refuses the admission or cannot undo it, if the stored
     *                           membership cannot be read, or if another operation changed the
     *                           membership meanwhile to something else than the requested admission.
     * @throws \Throwable        What a hook of another plugin threw, after the admission is undone.
     */
    public function admit(AccountRef $account, string $area, string $role): string
    {
        $depth = \TuurioId\WordPress\NetworkSites::switch_depth();
        try {
            $site_id = self::site_id($area);
            $user = \TuurioId\WordPress\Accounts::user($account);
            if (null === $site_id || null === $user || !isset(self::roles_on($site_id)[$role])) {
                return self::UNKNOWN;
            }
            if (\false !== \TuurioId\WordPress\Roles::role_gives_backend_access($role)) {
                return self::ROLE_GIVES_BACKEND_ACCESS;
            }
            $user_id = $user->ID;
            if (!is_multisite() || array() !== self::stored_membership($user_id, $site_id)) {
                return self::ADMITTED;
            }
            return self::admit_to_site($user_id, $site_id, $role);
        } finally {
            \TuurioId\WordPress\NetworkSites::restore_site($depth);
        }
    }
    /**
     * Lets WordPress add an account that is no member to a site and checks what is stored afterwards.
     *
     * The rules are those of {@see self::admit()}, which also restores the site of the caller.
     *
     * @param int    $user_id The account.
     * @param int    $site_id The site.
     * @param string $role    The role, which exists on the site and gives no backend access.
     *
     * @return string {@see self::ADMITTED} or {@see self::ROLE_GIVES_BACKEND_ACCESS}.
     *
     * @throws \RuntimeException As {@see self::admit()}.
     * @throws \Throwable        What a hook of another plugin threw, after the admission is undone.
     */
    private static function admit_to_site(int $user_id, int $site_id, string $role): string
    {
        $own = null;
        $writing = \false;
        $guard = static function (mixed $allowed, mixed $for_user = 0, mixed $for_role = '', mixed $for_site = 0) use ($user_id, $site_id, &$writing): mixed {
            if (\true !== $allowed || $writing || !is_numeric($for_user) || (int) $for_user !== $user_id || \TuurioId\WordPress\NetworkSites::id($for_site) !== $site_id) {
                return $allowed;
            }
            if (get_current_blog_id() !== $site_id) {
                return new \WP_Error('tuurio_id_site_changed', 'The selected site changed during admission');
            }
            if (array() !== self::stored_membership($user_id, $site_id)) {
                return new \WP_Error(self::MEMBER_ALREADY, 'The account is a member of the site already');
            }
            $writing = \true;
            return $allowed;
        };
        $key = self::membership_key($site_id);
        $record = static function (mixed $ids, mixed $object_id, mixed $meta_key, mixed $value = null) use ($user_id, $key, &$own, &$writing): void {
            if ($writing && is_numeric($object_id) && (int) $object_id === $user_id && $key === $meta_key) {
                $own = 'deleted_user_meta' === current_action() ? null : self::stored_form($value);
            }
        };
        add_filter('can_add_user_to_blog', $guard, \PHP_INT_MAX, 4);
        foreach (self::MEMBERSHIP_WRITES as $written) {
            add_action($written, $record, \PHP_INT_MIN, 4);
        }
        try {
            $added = add_user_to_blog($site_id, $user_id, $role);
        } catch (\Throwable $failure) {
            // A hook of another plugin on `add_user_to_blog` threw after WordPress stored the role.
            $writing = \false;
            self::undo_admission($user_id, $site_id, $own, $failure);
            throw $failure;
        } finally {
            $writing = \false;
            remove_filter('can_add_user_to_blog', $guard, \PHP_INT_MAX);
            foreach (self::MEMBERSHIP_WRITES as $written) {
                remove_action($written, $record, \PHP_INT_MIN);
            }
        }
        if (is_wp_error($added)) {
            if (self::MEMBER_ALREADY === $added->get_error_code()) {
                return self::ADMITTED;
            }
            $refused = new \RuntimeException('WordPress did not admit the account');
            self::undo_admission($user_id, $site_id, $own, $refused);
            throw $refused;
        }
        try {
            clean_user_cache($user_id);
            $stored = self::stored_membership($user_id, $site_id);
            if (null === $own || array($own) !== $stored) {
                if (array() === $stored) {
                    throw new \RuntimeException('The account is no member of the site after the admission');
                }
                if (1 !== count($stored) || !self::fits($stored[0], $user_id, $site_id, $role)) {
                    throw new \RuntimeException('Another operation changed the membership during the admission');
                }
                return self::ADMITTED;
            }
            $fits = self::fits($own, $user_id, $site_id, $role);
        } catch (\Throwable $failure) {
            // The result could not be checked, or is not this operation's: an own change does not stay unchecked.
            self::undo_admission($user_id, $site_id, $own, $failure);
            throw $failure;
        }
        if (!$fits) {
            self::undo_admission($user_id, $site_id, $own, new \RuntimeException('The admission does not fit its purpose'));
            return self::ROLE_GIVES_BACKEND_ACCESS;
        }
        return self::ADMITTED;
    }
    /**
     * Tells whether a stored membership names exactly a role on a site and gives no backend access.
     *
     * The stored value is read as WordPress reads it for the account on that site: every name in it
     * that is a role of the site is a role of the account, whatever is stored with it, and the
     * capabilities are those of the role with the other stored entries on top. It is judged from the
     * stored value itself and not through the account as WordPress loads it, because that goes through
     * the cache and the filters of other plugins (ANF-KERN-142, ANF-WP-112).
     *
     * @param string $stored  The stored membership ({@see self::stored_membership()}).
     * @param int    $user_id The account.
     * @param int    $site_id The site.
     * @param string $role    The requested role.
     *
     * @return bool True if the role is the only role stored and the capabilities it gives there with
     *              the stored ones give no backend access, and the account is no super administrator.
     */
    private static function fits(string $stored, int $user_id, int $site_id, string $role): bool
    {
        $membership = maybe_unserialize($stored);
        $roles = self::roles_on($site_id);
        if (!is_array($membership) || !isset($roles[$role]) || is_super_admin($user_id)) {
            return \false;
        }
        $capabilities = $roles[$role];
        $named = array();
        foreach ($membership as $name => $granted) {
            if (isset($roles[(string) $name])) {
                // A role name among the capabilities only names the role, whose capabilities are listed as well.
                $named[] = (string) $name;
                unset($capabilities[(string) $name]);
            } else {
                $capabilities[(string) $name] = $granted;
            }
        }
        return array($role) === $named && !\TuurioId\WordPress\Roles::capabilities_give_backend_access($capabilities);
    }
    /**
     * Names the stored value that makes an account a member of a site.
     *
     * WordPress keeps the membership of a site as the account's roles and capabilities there, one value
     * of the account per site.
     *
     * @param int $site_id The site.
     *
     * @return string The name of the value.
     */
    private static function membership_key(int $site_id): string
    {
        global $wpdb;
        return $wpdb->get_blog_prefix($site_id) . 'capabilities';
    }
    /**
     * Reads the membership of an account on a site as it is stored at this moment.
     *
     * Read from the database itself, past the cache of WordPress and past the filters other plugins put
     * on the values of an account, so that a change another request stored meanwhile is seen and an
     * earlier state nobody stores any more is not (ANF-KERN-142).
     *
     * @param int $user_id The account.
     * @param int $site_id The site.
     *
     * @return list<string> The stored values in their stored form: none if the account is no member,
     *                      one for a member.
     *
     * @throws \RuntimeException If the database does not answer or a query filter changes sites.
     *
     * @phpstan-impure
     */
    private static function stored_membership(int $user_id, int $site_id): array
    {
        global $wpdb;
        $caller = get_current_blog_id();
        $stored = array();
        foreach (\TuurioId\WordPress\Database::column($wpdb->prepare('SELECT meta_value FROM %i WHERE user_id = %d AND meta_key = %s ORDER BY umeta_id', $wpdb->usermeta, $user_id, self::membership_key($site_id))) as $value) {
            $stored[] = is_scalar($value) ? (string) $value : '';
        }
        // Both admission and rollback use this result immediately before WordPress writes.
        if (get_current_blog_id() !== $caller) {
            throw new \RuntimeException('The current site changed while reading membership');
        }
        return $stored;
    }
    /**
     * Returns a membership in the form WordPress stores it in, to compare two of them exactly.
     *
     * @param mixed $membership The roles and capabilities of an account on a site.
     *
     * @return string|null The stored form; null for a value that is no membership, which WordPress
     *                     always stores as a list of roles and capabilities.
     */
    private static function stored_form(mixed $membership): ?string
    {
        return is_array($membership) ? (string) maybe_serialize($membership) : null;
    }
    /**
     * Takes back the membership this operation stored, and only that one.
     *
     * The undoing is decided on the stored state read right before the removal (ANF-KERN-142): WordPress
     * removes the membership only while the stored value is still the
     * operation's own change. A membership another operation has stored or changed meanwhile stays as
     * it is, and nothing is removed; so does one this operation never stored.
     *
     * @param int         $user_id The account.
     * @param int         $site_id The site.
     * @param string|null $own     The membership this operation stored, in its stored form; null if it
     *                             stored none.
     * @param \Throwable  $cause   The failure during the admission.
     *
     * @throws \RuntimeException If WordPress cannot remove it or the stored membership cannot be read.
     */
    private static function undo_admission(int $user_id, int $site_id, ?string $own, \Throwable $cause): void
    {
        if (null === $own || array($own) !== self::stored_membership($user_id, $site_id)) {
            return;
        }
        clean_user_cache($user_id);
        // Role checks may visit other sites and return. Check the target after those callbacks,
        // immediately before WordPress takes the membership away.
        $guard = static function (int $account, int $site) use ($user_id, $site_id, $own): void {
            if ($account === $user_id && $site === $site_id && (get_current_blog_id() !== $site_id || array($own) !== self::stored_membership($user_id, $site_id))) {
                throw new \RuntimeException('The membership changed during rollback');
            }
        };
        add_action('remove_user_from_blog', $guard, \PHP_INT_MAX, 2);
        try {
            $removed = \TuurioId\WordPress\NetworkSites::on_site($site_id, static fn() => remove_user_from_blog($user_id, $site_id));
        } catch (\Throwable $failure) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- A fixed message; the previous failure is kept for the log, never shown.
            throw new \RuntimeException('WordPress could not undo the admission', 0, $failure);
        } finally {
            remove_action('remove_user_from_blog', $guard, \PHP_INT_MAX);
        }
        clean_user_cache($user_id);
        if (is_wp_error($removed) || array() !== self::stored_membership($user_id, $site_id)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- A fixed message; the previous failure is kept for the log, never shown.
            throw new \RuntimeException('WordPress could not undo the admission', 0, $cause);
        }
    }
    /**
     * {@inheritDoc}
     *
     * In a network the accounts that may manage the options of that site (`manage_options`), without the
     * super administrators; on a single site none, because those accounts administer the installation.
     *
     * @param string $area The area's identifier.
     */
    public function administrators(string $area): array
    {
        $site_id = self::site_id($area);
        if (null === $site_id || !is_multisite()) {
            return array();
        }
        return \TuurioId\WordPress\NetworkSites::on_site($site_id, static function () use ($site_id): array {
            $administrators = array();
            foreach (get_users(array('blog_id' => $site_id, 'capability' => \TuurioId\WordPress\Plugin::ADMIN_CAPABILITY, 'fields' => 'ID')) as $id) {
                $user = new \WP_User((int) $id);
                if ($user->exists() && !is_super_admin($user->ID) && user_can($user, \TuurioId\WordPress\Plugin::ADMIN_CAPABILITY)) {
                    $administrators[] = new AccountRef((string) $user->ID, \TuurioId\WordPress\Plugin::ACCOUNT_POOL);
                }
            }
            return $administrators;
        });
    }
    /**
     * Returns the site of an area.
     *
     * @param string $area The area's identifier.
     *
     * @return int|null The site ID; null if no site of the installation has this identifier, in a
     *                  network also for a deleted site.
     */
    public static function site_id(string $area): ?int
    {
        $site_id = \TuurioId\WordPress\NetworkSites::id($area);
        if (null === $site_id) {
            return null;
        }
        if (!is_multisite()) {
            return get_current_blog_id() === $site_id ? $site_id : null;
        }
        $site = \TuurioId\WordPress\NetworkSites::on_site(get_current_blog_id(), static fn() => get_site($site_id));
        return $site instanceof \WP_Site && \TuurioId\WordPress\NetworkSites::id($site->blog_id) === $site_id && '1' !== (string) $site->deleted ? $site_id : null;
    }
    /**
     * Describes the current site as an area.
     *
     * @return SiteArea The area with the site's ID, name and address.
     */
    private static function area_of_current_site(): SiteArea
    {
        $name = get_option('blogname');
        return new SiteArea((string) get_current_blog_id(), html_entity_decode(is_string($name) ? $name : '', \ENT_QUOTES, 'UTF-8'), array((new \TuurioId\WordPress\Site())->currentSite()));
    }
    /**
     * Reads the roles of a site with their capabilities.
     *
     * @param int $site_id The site.
     *
     * @return array<string, array<array-key, mixed>> Role identifier mapped to the capabilities the
     *                                                role gives on that site.
     */
    private static function roles_on(int $site_id): array
    {
        return \TuurioId\WordPress\NetworkSites::on_site($site_id, static function (): array {
            $roles = array();
            foreach (wp_roles()->roles as $role => $definition) {
                $roles[(string) $role] = is_array($definition['capabilities'] ?? null) ? $definition['capabilities'] : array();
            }
            return $roles;
        });
    }
}
