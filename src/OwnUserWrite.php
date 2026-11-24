<?php

/**
 * What one own call of `wp_insert_user()` or `wp_update_user()` really wrote, captured before the
 * hooks of other plugins run.
 *
 * Use cases UC-04 and UC-11. Requirements ANF-KERN-142 (check the result after writing; undo only the
 * own change), ANF-KERN-502 and ANF-KERN-116.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
/**
 * Captures, for one own write of an account, the values WordPress stores and the account's ID, so that
 * a clean-up or an undo after a failing hook of another plugin acts on exactly that write.
 *
 * Other plugins can change the values on the way (`pre_user_login`, `pre_user_email`,
 * `wp_pre_insert_user_data`) and can write further accounts from their own callbacks. So the plugin
 * neither trusts the values it asked for nor the last values it saw. Armed right before the own call
 * ({@see self::arm()}), two hooks fire once each and remove themselves:
 *
 * - `wp_pre_insert_user_data` with the last priority: the values the own call is about to store, after
 *   every filter, and for an update the account's ID; it fires before any action of that call.
 * - `user_register` (insert) or `profile_update` (update) with the earliest priority: the account's ID
 *   and its row read back from the database, before any other callback of that action runs.
 *
 * Both are taken only if they belong to the own write. The values are recognised by what the own call
 * was given (`$userdata`, the filter's fourth parameter): for an insert the login asked for, for an
 * update the account's ID. The closing action is recognised by the account: for an insert, the row read
 * back has the login the own call stored; for an update, the ID is the one the own call updates. A
 * write a callback of another plugin starts before or in between — for example from `set_user_role`,
 * which WordPress fires before `user_register` — has other values and another account and is passed
 * over.
 * The clean-up and the undo act only on what was captured, and only conditionally against it.
 *
 * Example:
 *
 *     $write = OwnUserWrite::arm( OwnUserWrite::UPDATE, (string) $id );
 *     try {
 *         wp_update_user( array( 'ID' => $id, 'user_email' => $email ) );
 *     } catch ( \Throwable $failure ) {
 *         $written = $write->email(); // null if nothing was written
 *         throw $failure;
 *     } finally {
 *         $write->disarm();
 *     }
 */
final class OwnUserWrite
{
    /**
     * The action that ends an own insert.
     */
    public const INSERT = 'user_register';
    /**
     * The action that ends an own update.
     */
    public const UPDATE = 'profile_update';
    /**
     * The values the own call was about to store, after every filter, or null before.
     *
     * @var array<mixed>|null
     */
    private ?array $data = null;
    /**
     * The account's ID from the closing action, or null before it fired.
     *
     * @var int|null
     */
    private ?int $user_id = null;
    /**
     * The account's login and address read back when the closing action fired, or null before.
     *
     * @var array{login: string, email: string}|null
     */
    private ?array $row = null;
    /**
     * The one-shot filter on `wp_pre_insert_user_data`.
     *
     * @var \Closure
     */
    private \Closure $on_data;
    /**
     * The one-shot callback on the closing action.
     *
     * @var \Closure
     */
    private \Closure $on_done;
    /**
     * Creates the capture for one closing action; use {@see self::arm()}.
     *
     * @param string $action {@see self::INSERT} or {@see self::UPDATE}.
     * @param string $own    What the own call is given: for an insert the login asked for, for an
     *                       update the account's ID.
     */
    private function __construct(private readonly string $action, private readonly string $own)
    {
        $this->on_data = function (mixed $data, mixed $update = \false, mixed $user_id = null, mixed $userdata = null): mixed {
            unset($user_id);
            $given = is_array($userdata) ? $userdata : array();
            $own = self::UPDATE === $this->action ? \true === $update && is_scalar($given['ID'] ?? null) && $this->own === (string) $given['ID'] : \false === $update && is_string($given['user_login'] ?? null) && $this->own === $given['user_login'];
            if (!$own || !is_array($data)) {
                return $data;
            }
            remove_filter('wp_pre_insert_user_data', $this->on_data, \PHP_INT_MAX);
            $this->data = $data;
            return $data;
        };
        $this->on_done = function (mixed $user_id): void {
            if (null === $this->data || !is_numeric($user_id) || (int) $user_id <= 0) {
                return;
            }
            $row = self::read_row((int) $user_id);
            $own = self::UPDATE === $this->action ? $this->own === (string) $user_id : null !== $row && self::text($this->data['user_login'] ?? null) === $row['login'];
            if (!$own) {
                return;
            }
            remove_action($this->action, $this->on_done, \PHP_INT_MIN);
            $this->user_id = (int) $user_id;
            $this->row = $row;
        };
    }
    /**
     * Arms the capture right before the own call of `wp_insert_user()` or `wp_update_user()`.
     *
     * @param string $action {@see self::INSERT} or {@see self::UPDATE}.
     * @param string $own    What the own call is given: for an insert the login it asks for, for an
     *                       update the account's ID.
     *
     * @return self The capture; call {@see self::disarm()} after the own call, in a `finally` block.
     */
    public static function arm(string $action, string $own): self
    {
        $write = new self($action, $own);
        add_filter('wp_pre_insert_user_data', $write->on_data, \PHP_INT_MAX, 4);
        add_action($action, $write->on_done, \PHP_INT_MIN);
        return $write;
    }
    /**
     * Removes both hooks if they did not fire, for example because the call stopped early.
     */
    public function disarm(): void
    {
        remove_filter('wp_pre_insert_user_data', $this->on_data, \PHP_INT_MAX);
        remove_action($this->action, $this->on_done, \PHP_INT_MIN);
    }
    /**
     * Returns the ID of the account the own call wrote, once its closing action fired.
     *
     * @return int|null The ID, or null if the action did not fire.
     */
    public function user_id(): ?int
    {
        return $this->user_id;
    }
    /**
     * Returns the login the own call stored: read back from the row, or the value it was about to store.
     *
     * @return string|null The login, or null if the own call stored nothing yet.
     */
    public function login(): ?string
    {
        return $this->row['login'] ?? self::text($this->data['user_login'] ?? null);
    }
    /**
     * Returns the address the own call stored: read back from the row, or the value it was about to
     * store.
     *
     * @return string|null The address, or null if the own call stored nothing yet.
     */
    public function email(): ?string
    {
        return $this->row['email'] ?? self::text($this->data['user_email'] ?? null);
    }
    /**
     * Reads an account's login and address from the table, past the cache.
     *
     * @param int $user_id The account.
     *
     * @return array{login: string, email: string}|null The values, or null if there is no such row.
     *
     * @throws \RuntimeException If the table cannot be read; the own call then fails and is undone.
     */
    private static function read_row(int $user_id): ?array
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- What the own write really stored, past the cache.
        $row = \TuurioId\WordPress\Database::row($wpdb->prepare('SELECT user_login, user_email FROM %i WHERE ID = %d', $wpdb->users, $user_id));
        if (!is_array($row) || !is_string($row['user_login'] ?? null) || !is_string($row['user_email'] ?? null)) {
            return null;
        }
        return array('login' => $row['user_login'], 'email' => $row['user_email']);
    }
    /**
     * Returns a value as text if it is one.
     *
     * @param mixed $value The value.
     *
     * @return string|null The text, or null.
     */
    private static function text(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}
