<?php

/**
 * Site identities for addresses, account rights and network clean-up (UC-02, UC-05, UC-10, UC-12).
 *
 * Requirements ANF-WP-101, ANF-WP-102, ANF-WP-112, ANF-WP-114, ANF-WP-407 and ANF-KERN-502.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
/**
 * Checks the entire filtered result before any site is used. Only clean-up can make partial progress.
 */
final class NetworkSites
{
    /**
     * Keeps each unambiguous ID once, in query order.
     *
     * @param array<array-key, mixed> $sites       IDs or membership records keyed by site.
     * @param bool                    $memberships Whether the key and the record must agree.
     */
    private function __construct(array $sites, bool $memberships)
    {
        // An account can belong to no sites. A network query here always includes at least one.
        $this->complete = $memberships || array() !== $sites;
        foreach ($sites as $key => $site) {
            $value = $memberships && is_object($site) ? $site->userblog_id ?? null : null;
            $id = self::id($memberships ? $value : $site);
            if (null === $id || $memberships && self::id($key) !== $id || isset($this->sites[$id])) {
                $this->complete = \false;
                continue;
            }
            $this->sites[$id] = $id;
        }
    }
    /**
     * Valid IDs by site.
     *
     * @var array<int, int>
     */
    private array $sites = array();
    /**
     * Whether every entry was valid and distinct.
     *
     * @var bool
     */
    private bool $complete;
    /**
     * Accepts positive integers and their exact decimal spelling, including older stored IDs.
     *
     * @param mixed $value A site ID from WordPress or a filter.
     * @return int|null The ID, or null if converting it would change its meaning.
     */
    public static function id(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }
        if (!is_string($value)) {
            return null;
        }
        $id = (int) $value;
        return $id > 0 && (string) $id === $value ? $id : null;
    }
    /**
     * Reads all matching site IDs, including results supplied by filters.
     *
     * @param array<string, int> $criteria The caller's network and site status restrictions.
     * @return self The checked result.
     */
    public static function query(array $criteria = array()): self
    {
        $query = array('fields' => 'ids', 'number' => 0);
        return self::on_site(get_current_blog_id(), static fn(): self => new self(get_sites($query + $criteria), \false));
    }
    /**
     * Reads every site on which an account can hold rights (ANF-WP-101).
     *
     * @param int $user_id The account.
     * @return self The checked memberships.
     */
    public static function memberships(int $user_id): self
    {
        return self::on_site(get_current_blog_id(), static fn(): self => new self(get_blogs_of_user($user_id, \true), \true));
    }
    /**
     * Supplies addresses and permission checks with a complete result only.
     *
     * @return list<int> The sites in query order.
     * @throws \RuntimeException If the result is ambiguous.
     */
    public function ids(): array
    {
        if (!$this->complete) {
            throw new \RuntimeException('Invalid network site identifiers');
        }
        return array_values($this->sites);
    }
    /**
     * Tries every distinct valid site before reporting a partial failure (UC-05, ANF-KERN-502).
     *
     * @param callable(): bool $step The operation on the current site.
     * @return bool Whether every entry was valid and every operation succeeded.
     * @throws \Throwable The first failure of a site operation.
     */
    public function clean(callable $step): bool
    {
        $done = $this->complete;
        $failure = null;
        $caller = get_current_blog_id();
        $depth = self::switch_depth();
        foreach ($this->sites as $id) {
            try {
                $done = self::on_site($id, $step) && $done;
            } catch (\Throwable $thrown) {
                $failure ??= $thrown;
                if (get_current_blog_id() !== $caller || self::switch_depth() !== $depth) {
                    break;
                }
            }
        }
        if (null !== $failure) {
            throw $failure;
        }
        return $done;
    }
    /**
     * Rejects a switch redirected by another hook and unwinds interrupted switches (ANF-WP-114).
     *
     * @template T
     * @param int           $id   The selected site.
     * @param callable(): T $step The operation on that site.
     * @return T The result for the selected site.
     * @throws \RuntimeException If the selected site changes or the caller cannot be restored.
     */
    public static function on_site(int $id, callable $step): mixed
    {
        $caller = get_current_blog_id();
        $depth = self::switch_depth();
        try {
            if ($caller !== $id) {
                switch_to_blog($id);
            }
            if (get_current_blog_id() !== $id) {
                throw new \RuntimeException('WordPress switched to a different site');
            }
            $result = $step();
            if (get_current_blog_id() !== $id) {
                throw new \RuntimeException('The selected site changed during the operation');
            }
            return $result;
        } finally {
            self::restore_site($depth);
            if (get_current_blog_id() !== $caller || self::switch_depth() !== $depth) {
                throw new \RuntimeException('WordPress could not restore the caller site');
            }
        }
    }
    /**
     * Stops a host operation before it can continue on a different site (ANF-KERN-142, ANF-WP-407).
     *
     * Call inside on_site(), only for steps that must stay on that site. Remove the guard before
     * on_site() unwinds any interrupted switch. Ordinary network reads may visit other sites.
     *
     * @template T
     * @param callable(): T $step An operation bound to the current site.
     * @return T The result for that site.
     * @throws \RuntimeException If a hook switches sites during the operation.
     */
    public static function without_switch(callable $step): mixed
    {
        if (!is_multisite()) {
            return $step();
        }
        $site = get_current_blog_id();
        $guard = static function () use ($site): void {
            if (get_current_blog_id() !== $site) {
                throw new \RuntimeException('The operation cannot continue on another site');
            }
        };
        add_action('switch_blog', $guard, \PHP_INT_MIN, 0);
        try {
            return $step();
        } finally {
            remove_action('switch_blog', $guard, \PHP_INT_MIN);
        }
    }
    /**
     * Counts the sites WordPress is switched through at this moment.
     *
     * @return int The depth of WordPress's stack of switched sites; 0 if it is on the site of the request.
     */
    public static function switch_depth(): int
    {
        $stack = $GLOBALS['_wp_switched_stack'] ?? null;
        return is_array($stack) ? count($stack) : 0;
    }
    /**
     * Switches back until WordPress is no deeper in switched sites than a caller was.
     *
     * `add_user_to_blog()` and `remove_user_from_blog()` switch to the site and switch back at their
     * end; a hook that throws in between skips that, and a hook that throws while WordPress switches
     * leaves the switch standing as well. Switching back as often as the stack grew restores
     * the caller's site, the roles of that site and the current account's view of it, which WordPress
     * all moves with every switch (ANF-KERN-502).
     *
     * The first error from a return hook is rethrown after the remaining switches are unwound.
     *
     * @param int $depth The depth to return to ({@see self::switch_depth()}).
     * @throws \RuntimeException If the host cannot unwind its switches.
     */
    public static function restore_site(int $depth): void
    {
        $failure = null;
        $retry = \true;
        while (self::switch_depth() > $depth) {
            $before = self::switch_depth();
            try {
                restore_current_blog();
            } catch (\Throwable $thrown) {
                $failure ??= $thrown;
            }
            // A restore hook can switch again. Allow one retry without looping indefinitely.
            if (self::switch_depth() >= $before) {
                if (!$retry) {
                    throw new \RuntimeException('WordPress could not unwind site switches');
                }
                $retry = \false;
            }
        }
        if (null !== $failure) {
            throw $failure;
        }
    }
}
