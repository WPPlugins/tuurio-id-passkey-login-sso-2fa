<?php

/**
 * The account pool of WordPress, its roles and the one definition of "backend access".
 *
 * Use cases UC-02, UC-10, UC-11 and UC-20. Requirements ANF-WP-101 (when an account has backend
 * access), ANF-WP-102 (the default role of new accounts is WordPress's own `default_role`, fixed, and
 * checked before every creation), ANF-WP-509 (capabilities a supported plugin gives for the frontend
 * only),
 * ANF-WP-114 (one account pool for the whole installation), ANF-KERN-105, ANF-KERN-141 and
 * ANF-KERN-607.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\WordPress\OtherPlugins\Additions;
use TuurioId\Core\Binding\Api\AccountPoolInfo;
use TuurioId\Core\Binding\Api\AccountPools;
use TuurioId\Core\Binding\Api\RoleInfo;
/**
 * Reads roles and capabilities from WordPress at every query, never from a copy of its own.
 *
 * {@see self::has_backend_access()} and {@see self::capabilities_give_backend_access()} are the single
 * definition of "backend access" in the binding: a super administrator of the
 * network, or an account that has any capability other than those of {@see self::FRONTEND_CAPABILITIES}
 * and {@see self::FRONTEND_ONLY_CAPABILITIES} on a site it belongs to, through a role or granted on its
 * own. Capabilities the binding does not know count, so an account or role of doubtful rights is
 * treated as one with backend access, never the other way round. In a network a role gives backend
 * access if it does so on any site, because the core treats backend access in one area as backend
 * access everywhere (ANF-KERN-138 (3), ANF-WP-112).
 */
final class Roles implements AccountPools
{
    /**
     * The roles of the network read in this request, by the site they were read on; empty until read.
     *
     * In a network reading them visits every site, so they are read once per request and site and read
     * again as soon as a role, a default role or the list of sites changes ({@see self::forget()}).
     * Nothing is kept between requests (network review M-5).
     *
     * @var array<int, array<string, array{name: string, backend: bool}>>
     */
    private static array $definitions = array();
    /**
     * The default roles of every site read in this request, or null until read; see
     * {@see self::$definitions}.
     *
     * @var array<string, string>|null
     */
    private static ?array $fixed = null;
    /**
     * Counts the calls of {@see self::forget()}: a reading that saw it change while it visited the sites
     * keeps its result for itself and does not store it.
     *
     * @var int
     */
    private static int $generation = 0;
    /**
     * Capabilities of WordPress that do not open the backend beyond the dashboard and the own profile
     * (ANF-WP-101).
     */
    public const FRONTEND_CAPABILITIES = array('read', 'level_0');
    /**
     * Capabilities that other plugins give for their frontend only and whose effect is checked
     * (ANF-WP-509, an exception to ANF-WP-101).
     *
     * The list belongs to the building block of other plugins ({@see Additions::FRONTEND_ONLY_CAPABILITIES}),
     * where each capability is explained with its source. Every capability not named there or in
     * {@see self::FRONTEND_CAPABILITIES} counts as backend access.
     */
    public const FRONTEND_ONLY_CAPABILITIES = Additions::FRONTEND_ONLY_CAPABILITIES;
    /**
     * {@inheritDoc}
     *
     * WordPress has one account pool: the user table, shared by every site of a network (ANF-WP-114).
     * Its accounts do not always have backend access.
     */
    public function pools(): array
    {
        return array(new AccountPoolInfo(\TuurioId\WordPress\Plugin::ACCOUNT_POOL, __('Website accounts', 'tuurio-id-passkey-login-sso-2fa'), \false));
    }
    /**
     * {@inheritDoc}
     *
     * Every role of the current site, in a network also the roles only other sites define, each with
     * whether it gives backend access on any site.
     *
     * @param string $pool The pool's identifier.
     */
    public function roles(string $pool): array
    {
        if (\TuurioId\WordPress\Plugin::ACCOUNT_POOL !== $pool) {
            return array();
        }
        $roles = array();
        foreach (self::role_definitions() as $role => $definition) {
            $roles[] = new RoleInfo($role, $definition['name'], $definition['backend']);
        }
        return $roles;
    }
    /**
     * Tells whether an account has backend access (ANF-WP-101).
     *
     * The account is read for every site it belongs to, with the roles of that site. A role name among
     * the capabilities is recognised by the roles WordPress found for the account on that site, not by
     * the roles of the current site: a role that only another site defines names a role there, while a
     * name that site does not define as a role stays a capability and counts.
     *
     * @param \WP_User $user The account.
     *
     * @return bool True for a super administrator, or for an account with a capability that gives
     *              backend access on any site it belongs to.
     */
    public static function has_backend_access(\WP_User $user): bool
    {
        if (is_super_admin($user->ID)) {
            return \true;
        }
        foreach (self::site_ids_of($user) as $site_id) {
            $on_site = \TuurioId\WordPress\NetworkSites::on_site($site_id, static fn(): \WP_User => new \WP_User($user->ID, '', $site_id));
            $capabilities = array();
            foreach ($on_site->allcaps as $capability => $granted) {
                // A role name among the capabilities only names the role, whose capabilities are listed as well.
                if (!in_array((string) $capability, $on_site->roles, \true)) {
                    $capabilities[(string) $capability] = $granted;
                }
            }
            if (self::capabilities_give_backend_access($capabilities)) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Tells whether a set of capabilities gives backend access (ANF-WP-101, ANF-WP-509).
     *
     * @param array<array-key, mixed> $capabilities Capability names mapped to whether they are granted.
     *
     * @return bool True if any granted capability is neither a frontend capability of WordPress nor one
     *              of the checked frontend-only capabilities of a supported plugin.
     */
    public static function capabilities_give_backend_access(array $capabilities): bool
    {
        $frontend = array_merge(self::FRONTEND_CAPABILITIES, self::FRONTEND_ONLY_CAPABILITIES);
        foreach ($capabilities as $capability => $granted) {
            if ((bool) $granted && !in_array((string) $capability, $frontend, \true)) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Tells whether a role gives backend access now, read fresh (ANF-WP-102: immediately before every
     * creation).
     *
     * @param string $role The role's identifier.
     *
     * @return bool|null True if it gives backend access on any site that defines it; false if it does
     *                   nowhere; null if no site defines the role.
     */
    public static function role_gives_backend_access(string $role): ?bool
    {
        $definitions = self::role_definitions();
        return isset($definitions[$role]) ? $definitions[$role]['backend'] : null;
    }
    /**
     * Lists the roles of the current site whose capabilities do not open the backend.
     *
     * @return list<string> Role identifiers.
     */
    public static function roles_without_backend_access(): array
    {
        $plain = array();
        foreach (self::role_definitions() as $role => $definition) {
            if (!$definition['backend']) {
                $plain[] = $role;
            }
        }
        return $plain;
    }
    /**
     * Returns the role new accounts of the current site get: WordPress's own setting `default_role`
     * (ANF-WP-102).
     *
     * The plugin offers no choice of its own: WordPress gives this role to the accounts of its own
     * registration as well, so every way gives the same role, and administrators give more rights under
     * "Users". Whether the role may be used is decided before every creation (ANF-WP-101,
     * ANF-KERN-116), not here.
     *
     * @return string The role's identifier, or an empty string if WordPress names none.
     */
    public static function fixed_role(): string
    {
        $role = get_option('default_role');
        return is_string($role) ? $role : '';
    }
    /**
     * Returns the default role of new accounts of every site, in the form the core reads it
     * (`area|pool`; ANF-WP-102, ANF-KERN-607 "fixed default role").
     *
     * On a single site the role of the site; in a network the role of every site that is not deleted,
     * each from that site's own `default_role`.
     *
     * @return array<string, string> `area|pool` mapped to the role's identifier; a site without a role
     *                               is left out.
     */
    public static function fixed_roles(): array
    {
        if (!is_multisite()) {
            $role = self::fixed_role();
            return '' === $role ? array() : array(get_current_blog_id() . '|' . \TuurioId\WordPress\Plugin::ACCOUNT_POOL => $role);
        }
        self::watch();
        if (null !== self::$fixed) {
            return self::$fixed;
        }
        $generation = self::$generation;
        $roles = array();
        foreach (\TuurioId\WordPress\NetworkSites::query(array('deleted' => 0))->ids() as $site_id) {
            $role = \TuurioId\WordPress\NetworkSites::on_site($site_id, static fn(): mixed => get_blog_option($site_id, 'default_role'));
            if (is_string($role) && '' !== $role) {
                $roles[$site_id . '|' . \TuurioId\WordPress\Plugin::ACCOUNT_POOL] = $role;
            }
        }
        if (self::$generation === $generation) {
            self::$fixed = $roles;
        }
        return $roles;
    }
    /**
     * Forgets the roles read in this request, so that the next read visits the sites again.
     *
     * Hooked to the change of any option that holds roles or a default role, on any site, and to the
     * creation, change and deletion of a site.
     *
     * @param mixed $option The option's name, for the hooks of options; anything else for the hooks of sites.
     */
    public static function forget(mixed $option = null): void
    {
        if (is_string($option) && 'default_role' !== $option && !str_ends_with($option, 'user_roles')) {
            return;
        }
        self::$definitions = array();
        self::$fixed = null;
        ++self::$generation;
    }
    /**
     * Puts the hooks of {@see self::forget()} in place, and forgets what was read while they were not.
     */
    private static function watch(): void
    {
        // Asked every time: whoever removes the hooks, what was read is forgotten and read again.
        if (\false !== has_action('updated_option', array(self::class, 'forget'))) {
            return;
        }
        self::forget();
        foreach (array('added_option', 'updated_option', 'deleted_option') as $hook) {
            add_action($hook, array(self::class, 'forget'), 10, 1);
        }
        foreach (array('wp_initialize_site', 'wp_update_site', 'wp_delete_site') as $hook) {
            add_action($hook, array(self::class, 'forget'), 10, 0);
        }
    }
    /**
     * Returns the name WordPress shows for a role.
     *
     * @param string $role The role's identifier.
     *
     * @return string The translated name, or the identifier for a role no site defines.
     */
    public static function role_name(string $role): string
    {
        return self::role_definitions()[$role]['name'] ?? $role;
    }
    /**
     * Reads every role with its name and whether it gives backend access.
     *
     * On a single site the roles of the site; in a network the roles of every site, a role that gives
     * backend access on one site counting as one with backend access, and the name of the current site
     * first.
     *
     * @return array<string, array{name: string, backend: bool}> Role identifier mapped to its name and
     *                                                         whether it gives backend access.
     */
    private static function role_definitions(): array
    {
        if (!is_multisite()) {
            return self::roles_of_current_site();
        }
        self::watch();
        $current = get_current_blog_id();
        if (isset(self::$definitions[$current])) {
            return self::$definitions[$current];
        }
        // Taken before the first role is read: a change while any site is read, the current one
        // included, keeps this reading out of the cache.
        $generation = self::$generation;
        $definitions = self::roles_of_current_site();
        foreach (\TuurioId\WordPress\NetworkSites::query()->ids() as $site_id) {
            if ($site_id === $current) {
                continue;
            }
            $site_roles = \TuurioId\WordPress\NetworkSites::on_site($site_id, static fn(): array => self::roles_of_current_site());
            foreach ($site_roles as $role => $definition) {
                $definitions[$role] = array('name' => $definitions[$role]['name'] ?? $definition['name'], 'backend' => ($definitions[$role]['backend'] ?? \false) || $definition['backend']);
            }
        }
        if (self::$generation === $generation) {
            self::$definitions[$current] = $definitions;
        }
        return $definitions;
    }
    /**
     * Reads the roles of the current site.
     *
     * @return array<string, array{name: string, backend: bool}> Role identifier mapped to its
     *                                                         translated name and whether it gives
     *                                                         backend access.
     */
    private static function roles_of_current_site(): array
    {
        $definitions = array();
        foreach (wp_roles()->roles as $role => $definition) {
            $name = is_string($definition['name'] ?? null) ? $definition['name'] : (string) $role;
            $capabilities = is_array($definition['capabilities'] ?? null) ? $definition['capabilities'] : array();
            $definitions[(string) $role] = array('name' => translate_user_role($name), 'backend' => self::capabilities_give_backend_access($capabilities));
        }
        return $definitions;
    }
    /**
     * Lists the sites an account belongs to: on a single site the site, in a network every site of
     * the account.
     *
     * @param \WP_User $user The account.
     *
     * @return list<int> Site IDs.
     */
    private static function site_ids_of(\WP_User $user): array
    {
        if (!is_multisite()) {
            return array(get_current_blog_id());
        }
        return \TuurioId\WordPress\NetworkSites::memberships($user->ID)->ids();
    }
}
