<?php

/**
 * The page before switching the plugin off, and the link to it in the plugin list.
 *
 * Use case UC-05, steps 1, 2 and 4, error F2. Requirements ANF-WP-407 (1) (the link next to
 * "Deactivate" only while accounts would be affected or the own password sign-in is off, naming
 * reason and number; the page says what applies afterwards, names the affected accounts, offers the
 * acting administrator to set a password and warns if they would be locked out; in a network the lock
 * through "spam"), ANF-WP-407 (the link "Deactivate" is never redirected and never held up),
 * ANF-WP-306, ANF-KERN-628 (1), (2), ANF-KERN-630 (1) (accounts locked at switching off stay locked
 * until an administrator lifts the lock), ANF-KERN-433, ANF-WP-106 and ANF-WP-413.
 * Use case UC-05, steps 3, 5 and 6: the form "Remove all data of the plugin" and the final notice,
 * requirements ANF-KERN-422, ANF-KERN-629 and ANF-KERN-505 (see {@see RemovePluginOperation}).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Settings\Api\SwitchOff;
use TuurioId\Core\Settings\Api\SwitchOffPage;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Accounts;
use TuurioId\WordPress\AdminPages;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\Plugin;
use TuurioId\WordPress\RemovePluginOperation;
use TuurioId\WordPress\Request;
use TuurioId\WordPress\Texts;
/**
 * Shows the core's notices and lock list before switching off; the plugin list only links to it.
 *
 * The page never stands between the administrator and "Deactivate": the link in the plugin list sits
 * beside it, and the page offers WordPress's own deactivation as well. Its form locks the chosen
 * accounts first (in a network through the mark "spam", which WordPress enforces without the plugin)
 * and then leads to the deactivation of WordPress.
 *
 * A second form removes every piece of the plugin's data as the critical operation `remove_plugin`
 * ({@see RemovePluginOperation}). It is sent to this page itself and handled on its load hook, before
 * any output; afterwards the page shows the final notice the answer carries in its address.
 */
final class SwitchOffScreen implements \TuurioId\WordPress\Admin\Screen
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    use \TuurioId\WordPress\Admin\Loads {
        load as private load_page;
    }
    /**
     * The page's slug.
     */
    public const PAGE = AdminPages::SWITCH_OFF;
    /**
     * The most affected accounts the page names one by one.
     */
    public const NAMED = 200;
    /**
     * The messages the page's forms send back.
     */
    private const MESSAGES = array(UserMessage::SwitchOffListChanged, UserMessage::SwitchOffLockFailed, UserMessage::AccountUnlocked, UserMessage::SetupExpired, UserMessage::SetupSaveFailed, UserMessage::RemovalFailed, UserMessage::CriticalOperationDone, UserMessage::CriticalOperationNotAllowed, UserMessage::CriticalOperationNeedsLink, UserMessage::CriticalOperationExpired, UserMessage::CriticalOperationOtherPerson, UserMessage::CriticalOperationCancelled, UserMessage::CriticalOperationStateChanged, UserMessage::CriticalOperationFailed, UserMessage::FourEyesWaiting, UserMessage::FourEyesRequestOpen, UserMessage::TuurioUnreachable, UserMessage::SignInUnavailable);
    /**
     * Creates the page.
     *
     * @param SwitchOffPage                                   $page     What the core says the page shows.
     * @param string[]                                        $affected The names of the affected accounts.
     * @param int                                             $count    The number of affected accounts.
     * @param string                                          $service  The name of the sign-in service.
     * @param UserMessage|null                                $message  The message of the previous form.
     * @param array{service: string, admin: string|null}|null $removed  The outcome of a removal the
     *                                                               address carries, or null.
     */
    private function __construct(private readonly SwitchOffPage $page, private readonly array $affected, private readonly int $count, private readonly string $service, private readonly ?UserMessage $message, private readonly ?array $removed = null)
    {
    }
    /**
     * Handles the form that removes the plugin's data, otherwise prepares the page; hooked last into
     * the page's load hook ({@see AdminPages::LOAD_PRIORITY}).
     *
     * The answer to the form is sent here, before WordPress writes any output, and ends the request.
     */
    public static function load(): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only selects the handler; remove_plugin() checks the nonce first.
        $action = isset($_POST['action']) && is_string($_POST['action']) ? sanitize_key(wp_unslash($_POST['action'])) : '';
        if (\TuurioId\WordPress\Admin\Forms::ACTION_PREFIX . RemovePluginOperation::FORM === $action) {
            \TuurioId\WordPress\Admin\Forms::send(self::remove_plugin(CoreServices::instance(), Request::from_globals(AdminPages::url(self::PAGE))));
        }
        self::load_page();
    }
    /**
     * Checks nonce and capability of the form "Remove all data of the plugin" and hands it to the
     * critical operation (ANF-WP-106, ANF-WP-402, ANF-KERN-422).
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The form as sent.
     *
     * @return ResponseInterface The redirect to Tuurio for the renewed sign-in, or back to this page.
     */
    public static function remove_plugin(CoreServices $core, ServerRequestInterface $request): ResponseInterface
    {
        check_admin_referer(\TuurioId\WordPress\Admin\Forms::ACTION_PREFIX . RemovePluginOperation::FORM);
        if (!\TuurioId\WordPress\Admin\Forms::installation_admin()) {
            wp_die(esc_html(\TuurioId\WordPress\Admin\CheckTexts::not_allowed()), 403);
        }
        return RemovePluginOperation::ask($core, $request, AdminPages::url(self::PAGE));
    }
    /**
     * {@inheritDoc}
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request of the page.
     *
     * @throws \RuntimeException If a store fails.
     */
    public static function prepare(CoreServices $core, ServerRequestInterface $request): \TuurioId\WordPress\Admin\Screen
    {
        return self::read($core, $request, \TuurioId\WordPress\Admin\Html::requested_message(self::MESSAGES));
    }
    /**
     * Asks the core what the page shows.
     *
     * After a removal the address carries its outcome ({@see RemovePluginOperation::outcome_from_address()}),
     * which the page shows in place of the message.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request of the page.
     * @param UserMessage|null       $message The message of the previous form.
     *
     * @return self The page.
     *
     * @throws \RuntimeException If a store fails.
     */
    public static function read(CoreServices $core, ServerRequestInterface $request, ?UserMessage $message): self
    {
        $affected = self::affected($core);
        $names = array();
        foreach (array_slice($affected, 0, self::NAMED) as $account) {
            $user = Accounts::user($account);
            $names[] = null === $user ? \TuurioId\WordPress\Admin\LinksTexts::account_gone() : Accounts::name($user);
        }
        return new self($core->switch_off->page($request), $names, count($affected), \TuurioId\WordPress\Admin\Html::service(), $message, RemovePluginOperation::outcome_from_address($message));
    }
    /**
     * Lists the accounts switching off would affect (ANF-KERN-628 (1)): every linked account and every
     * account that is "address unchecked" or "address reconciliation open".
     *
     * @param CoreServices $core The core's services.
     *
     * @return list<AccountRef> The accounts, each once.
     *
     * @throws \RuntimeException If a store fails.
     */
    public static function affected(CoreServices $core): array
    {
        $accounts = array();
        $after = null;
        do {
            $batch = $core->parts->link_store->listLinks($after, 100);
            $full = 100 === count($batch);
            foreach ($batch as $link) {
                $accounts[$link->account->pool . '|' . $link->account->id] = $link->account;
                $after = $link->account;
            }
        } while ($full);
        foreach ($core->accounts->states->accounts() as $account) {
            $accounts[$account->pool . '|' . $account->id] = $account;
        }
        return array_values($accounts);
    }
    /**
     * Adds the link next to "Deactivate" while switching off would affect accounts; the filter
     * `plugin_action_links_{$plugin_file}` (ANF-WP-407 (1)).
     *
     * The links of WordPress stay as they are, "Deactivate" among them; the plugin's link only joins them.
     *
     * @param mixed $links The links of the plugin's row.
     *
     * @return mixed The links, with the plugin's link added when it applies.
     */
    public static function action_link(mixed $links): mixed
    {
        if (!is_array($links) || !\TuurioId\WordPress\Admin\Forms::installation_admin()) {
            return $links;
        }
        try {
            $text = self::link_text(CoreServices::instance());
        } catch (\RuntimeException) {
            return $links;
        }
        if (null !== $text) {
            $links['tuurio-id-before-deactivating'] = '<a href="' . esc_url(AdminPages::url(self::PAGE)) . '">' . esc_html($text) . '</a>';
        }
        return $links;
    }
    /**
     * Returns the text of the link next to "Deactivate", if switching off would affect accounts.
     *
     * @param CoreServices $core The core's services.
     *
     * @return string|null The text with reason and number, or null while nothing is affected and the
     *                     own password sign-in is on.
     *
     * @throws \RuntimeException If a store fails.
     */
    public static function link_text(CoreServices $core): ?string
    {
        $count = count(self::affected($core));
        if ($count > 0) {
            return \TuurioId\WordPress\Admin\SwitchOffTexts::before_deactivating_accounts($count, \TuurioId\WordPress\Admin\Html::service());
        }
        return $core->settings->passwordLoginForUnlinked() ? null : \TuurioId\WordPress\Admin\SwitchOffTexts::before_deactivating_password_off(\TuurioId\WordPress\Admin\Html::service());
    }
    /**
     * Returns the address of WordPress's own deactivation of the plugin, with its nonce.
     *
     * The address is plain, not escaped for HTML: the core sends it as the redirect after the lock
     * form, where `&amp;` would reach WordPress as part of the parameter names, so the nonce would
     * fail and the plugin would stay active. `wp_nonce_url()` escapes for HTML and is therefore not
     * used; a page escapes the address where it writes it (`esc_url()`).
     *
     * @return string The address in the plugin list of the administration that holds the plugin.
     */
    public static function deactivation_url(): string
    {
        $file = self::plugin_file();
        $base = is_multisite() ? network_admin_url('plugins.php') : admin_url('plugins.php');
        return add_query_arg(array('action' => 'deactivate', 'plugin' => rawurlencode($file), '_wpnonce' => wp_create_nonce('deactivate-plugin_' . $file)), $base);
    }
    /**
     * Returns the plugin's file as WordPress names it.
     *
     * @return string For example `tuurio-id-passkey-login-sso-2fa/tuurio-id-passkey-login-sso-2fa.php`.
     */
    public static function plugin_file(): string
    {
        return plugin_basename(dirname(__DIR__, 2) . '/' . Plugin::TEXT_DOMAIN . '.php');
    }
    /**
     * {@inheritDoc}
     */
    public function set_cookies(): array
    {
        return $this->page->setCookies();
    }
    /**
     * {@inheritDoc}
     */
    public function render(): void
    {
        $page = $this->page;
        echo '<div class="wrap tuurio-id-switch-off">';
        \TuurioId\WordPress\Admin\Html::head(\TuurioId\WordPress\Admin\SwitchOffTexts::switch_off_title());
        if (null === $this->removed) {
            \TuurioId\WordPress\Admin\Html::message($this->message, $this->service);
            \TuurioId\WordPress\Admin\Html::pending_operation(CoreServices::instance(), $this->service);
        } else {
            $this->removal_outcome($this->removed);
        }
        if (!$page->shown) {
            \TuurioId\WordPress\Admin\Html::notice('error', Texts::text(UserMessage::OwnLinkNotAllowed));
            echo '</div>';
            return;
        }
        foreach ($page->notices as $notice) {
            $warning = UserMessage::SwitchOffWhatApplies !== $notice;
            if ($warning) {
                \TuurioId\WordPress\Admin\Html::notice(UserMessage::SwitchOffOwnAccessMissing === $notice ? 'error' : 'warning', \TuurioId\WordPress\Admin\Html::say($notice, $this->service));
            } else {
                echo '<p>' . esc_html(\TuurioId\WordPress\Admin\Html::say($notice, $this->service)) . '</p>';
            }
        }
        echo '<div class="card"><h2>' . esc_html(\TuurioId\WordPress\Admin\SwitchOffTexts::own_password_heading()) . '</h2><p>' . esc_html(\TuurioId\WordPress\Admin\SwitchOffTexts::own_password_offer()) . '</p>';
        echo '<p><a class="button" href="' . esc_url(self_admin_url('profile.php') . '#password') . '">' . esc_html(\TuurioId\WordPress\Admin\SwitchOffTexts::set_password()) . '</a></p></div>';
        echo '<h2>' . esc_html(\TuurioId\WordPress\Admin\SwitchOffTexts::affected_heading($this->count)) . '</h2>';
        if (array() === $this->affected) {
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\SwitchOffTexts::affected_none()) . '</p>';
        } else {
            echo '<ul class="ul-disc">';
            foreach ($this->affected as $name) {
                echo '<li>' . esc_html($name) . '</li>';
            }
            echo '</ul>';
            if ($this->count > count($this->affected)) {
                echo '<p>' . esc_html(\TuurioId\WordPress\Admin\SwitchOffTexts::affected_more($this->count - count($this->affected))) . '</p>';
            }
        }
        $this->switch_off_form($page);
        $this->remove_form($page);
        $this->locked($page);
        echo '</div>';
    }
    /**
     * Writes the final notice of a removal: the website stays registered at Tuurio, with the link to
     * the tenant's administration where Tuurio named it (ANF-KERN-629 (3), ANF-KERN-505).
     *
     * @param array{service: string, admin: string|null} $removed The outcome the address carries.
     */
    private function removal_outcome(array $removed): void
    {
        $service = '' === $removed['service'] ? $this->service : $removed['service'];
        echo '<div class="notice notice-success inline"><p>' . esc_html(\TuurioId\WordPress\Admin\Html::say(UserMessage::RemovedStillAtTuurio, $service)) . '</p>';
        if (null !== $removed['admin']) {
            echo '<p>';
            \TuurioId\WordPress\Admin\ExternalLink::write($removed['admin'], self::open_tenant_admin(), 'button');
            echo '</p>';
        }
        echo '<p>' . esc_html(self::still_installed()) . ' <a href="' . esc_url(self_admin_url('plugins.php')) . '">' . esc_html(self::to_plugin_list()) . '</a></p></div>';
    }
    /**
     * Writes the form that removes every piece of the plugin's data, with the same lock list as the
     * form that switches off (ANF-KERN-628 (1), ANF-KERN-629).
     *
     * The form is sent to this page and carries WordPress's nonce, the core's protection value of the
     * removal, the fingerprint of the list and one tick box per account, ticked for "lock".
     *
     * @param SwitchOffPage $page What the core says the page shows.
     */
    private function remove_form(SwitchOffPage $page): void
    {
        $token = $page->removeToken;
        if (null === $token) {
            return;
        }
        echo '<div class="card tuurio-id-remove"><h2>' . esc_html(self::remove_heading()) . '</h2>';
        echo '<p>' . esc_html(self::remove_effect($this->service)) . '</p>';
        echo '<p>' . esc_html(self::remove_checks($this->service)) . '</p>';
        echo '<form method="post" action="' . esc_url(AdminPages::url(self::PAGE)) . '">';
        \TuurioId\WordPress\Admin\Html::hidden('action', \TuurioId\WordPress\Admin\Forms::ACTION_PREFIX . RemovePluginOperation::FORM);
        wp_nonce_field(\TuurioId\WordPress\Admin\Forms::ACTION_PREFIX . RemovePluginOperation::FORM);
        \TuurioId\WordPress\Admin\Html::hidden(FormTokens::FIELD, $token->value);
        \TuurioId\WordPress\Admin\Html::hidden(SwitchOff::LIST_FIELD, (string) $page->fingerprint);
        if (array() !== $page->lockable) {
            echo '<fieldset><legend>' . esc_html(\TuurioId\WordPress\Admin\SwitchOffTexts::lock_legend()) . '</legend>';
            foreach ($page->lockable as $index => $account) {
                $name = $page->names[$account->pool . '|' . $account->id] ?? '';
                echo '<p><label><input type="checkbox" name="' . esc_attr(SwitchOff::keepField($index)) . '" value="' . esc_attr(SwitchOff::KEEP_YES) . '"> ' . esc_html(\TuurioId\WordPress\Admin\SwitchOffTexts::keep_unlocked('' === $name ? '#' . $account->id : $name)) . '</label></p>';
            }
            echo '</fieldset>';
        }
        echo '<p class="tuurio-id-actions"><button type="submit" class="button button-link-delete">' . esc_html(self::remove_heading()) . '</button></p></form></div>';
    }
    /**
     * Returns the heading and the button of the form that removes the data.
     *
     * @return string The text.
     */
    private static function remove_heading(): string
    {
        return __('Remove all plugin data', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns what the removal deletes and what stays (ANF-KERN-629).
     *
     * @param string $service The name of the sign-in service.
     *
     * @return string The text.
     */
    private static function remove_effect(string $service): string
    {
        /* translators: %1$s: name of the sign-in service */
        return sprintf(__('The plugin deletes account links, logins awaiting approval, requests, settings, client credentials and the activity log. All sessions started with %1$s end, but user accounts are kept. On multisite, the plugin locks the listed accounts unless exempted below.', 'tuurio-id-passkey-login-sso-2fa'), $service);
    }
    /**
     * Returns the checks before the removal (ANF-KERN-421, ANF-KERN-423).
     *
     * @param string $service The name of the sign-in service.
     *
     * @return string The text.
     */
    private static function remove_checks(string $service): string
    {
        /* translators: %1$s: name of the sign-in service */
        return sprintf(__('First, you\'ll be asked to log in again with %1$s. With two-person approval on, data is deleted only after another administrator approves.', 'tuurio-id-passkey-login-sso-2fa'), $service);
    }
    /**
     * Returns the label of the link to the tenant's administration.
     *
     * @return string The text.
     */
    private static function open_tenant_admin(): string
    {
        return __('Open the Tuurio ID admin dashboard', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns what applies to the plugin after the removal of its data.
     *
     * @return string The text.
     */
    private static function still_installed(): string
    {
        return __('The plugin stays active without data, as if newly installed. You can set it up again, or deactivate and delete it under Plugins.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the label of the link to the list of plugins.
     *
     * @return string The text.
     */
    private static function to_plugin_list(): string
    {
        return __('Go to the WordPress Plugins page', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Writes the lock list with the form that locks and leads to the deactivation of WordPress.
     *
     * @param SwitchOffPage $page What the core says the page shows.
     */
    private function switch_off_form(SwitchOffPage $page): void
    {
        $token = $page->switchOffToken;
        $lock = null !== $token && array() !== $page->lockable;
        echo '<div class="card">';
        if ($lock) {
            echo '<h2>' . esc_html(\TuurioId\WordPress\Admin\SwitchOffTexts::lock_heading()) . '</h2>';
            \TuurioId\WordPress\Admin\Html::form('switch_off', $token, array(SwitchOff::LIST_FIELD => (string) $page->fingerprint));
            echo '<fieldset><legend>' . esc_html(\TuurioId\WordPress\Admin\SwitchOffTexts::lock_legend()) . '</legend>';
            foreach ($page->lockable as $index => $account) {
                $name = $page->names[$account->pool . '|' . $account->id] ?? '';
                echo '<p><label><input type="checkbox" name="' . esc_attr(SwitchOff::keepField($index)) . '" value="' . esc_attr(SwitchOff::KEEP_YES) . '"> ' . esc_html(\TuurioId\WordPress\Admin\SwitchOffTexts::keep_unlocked('' === $name ? '#' . $account->id : $name)) . '</label></p>';
            }
            echo '</fieldset><p class="tuurio-id-actions">';
            \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\SwitchOffTexts::lock_and_deactivate(), \true);
            echo '</p></form>';
        }
        // The direct way locks the whole list with the default "lock" ({@see PluginLifecycle::lock_past_page()}),
        // so its label says so whenever the list offers a lock (ANF-KERN-628).
        echo '<p><a class="button" href="' . esc_url(self::deactivation_url()) . '">' . esc_html($lock ? \TuurioId\WordPress\Admin\SwitchOffTexts::deactivate_locking_all() : \TuurioId\WordPress\Admin\SwitchOffTexts::deactivate_now()) . '</a></p></div>';
    }
    /**
     * Writes the accounts locked at switching off, each with the form that lifts its lock.
     *
     * @param SwitchOffPage $page What the core says the page shows.
     */
    private function locked(SwitchOffPage $page): void
    {
        $token = $page->unlockToken;
        if (array() === $page->locked || null === $token) {
            return;
        }
        echo '<h2>' . esc_html(Texts::text(UserMessage::LockedAtSwitchOff)) . '</h2><ul>';
        foreach ($page->locked as $account) {
            $user = Accounts::user($account);
            echo '<li>' . esc_html(null === $user ? \TuurioId\WordPress\Admin\LinksTexts::account_gone() : Accounts::name($user)) . ' ';
            \TuurioId\WordPress\Admin\Html::form('unlock_account', $token, array(SwitchOff::ACCOUNT_FIELD => SwitchOff::lockKey($account)));
            \TuurioId\WordPress\Admin\Html::submit(Texts::text(UserMessage::UnlockAfterCheck));
            echo '</form></li>';
        }
        echo '</ul>';
    }
    // phpcs:enable
}
