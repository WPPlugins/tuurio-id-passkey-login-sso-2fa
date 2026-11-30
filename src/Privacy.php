<?php

/**
 * The plugin in the privacy tools of WordPress: export, erasure and the suggested privacy text.
 *
 * Use case UC-26. Requirements ANF-WP-418 and ANF-KERN-633 (information and deletion about a person
 * through "Export Personal Data" and "Erase Personal Data", by the e-mail address WordPress passes,
 * also for persons without an account; the export comes in parts and says "done" only with the last
 * one; the erasure names what it keeps and why; in a network only super admins reach the tools),
 * ANF-WP-419 (a translatable suggestion for the privacy policy: what goes to Tuurio, which cookies and
 * for how long, what the log keeps and for how long), ANF-KERN-631 (periods of the log) and
 * ANF-KERN-433 (values are escaped for the page they appear on).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\PersonalDataItem;
use TuurioId\Core\Binding\Api\PersonalDataReport;
use TuurioId\Core\Binding\Api\PersonQuery;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Diagnostics\Api\AuditPersonalData;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Connects the core's {@see \TuurioId\Core\Binding\Api\PersonalDataRequests} to the exporter and
 * eraser lists of WordPress and adds the suggested privacy text.
 *
 * WordPress calls an exporter and an eraser page by page with the e-mail address of the request
 * until one answers "done". The core answers with the data of every source; a source with many
 * entries, the log, answers part and names where it goes on. That place is kept in a short-lived
 * entry for the next page, keyed by the kind of request, a hash of the address and the page number,
 * so the address itself is not stored again. In a network the tools need the capabilities
 * `export_others_personal_data` and `erase_others_personal_data`, which WordPress gives only to super
 * admins there; the callbacks check the same capabilities, because the plugin's tables hold the data
 * of the whole network (ANF-WP-112, ANF-WP-113).
 */
final class Privacy
{
    /**
     * Key of the exporter and of the eraser in the lists of WordPress.
     */
    public const KEY = 'tuurio-id';
    /**
     * Group of the exported data.
     */
    public const GROUP = 'tuurio-id';
    /**
     * Lifetime of the place where the next page goes on, in seconds (the pages of one
     * request follow each other within seconds; an hour leaves room for a slow server).
     */
    public const CONTINUATION_SECONDS = 3600;
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Adds the exporter, the eraser and the suggested privacy text.
     */
    public static function register(): void
    {
        add_filter('wp_privacy_personal_data_exporters', array(self::class, 'exporters'));
        add_filter('wp_privacy_personal_data_erasers', array(self::class, 'erasers'));
        add_action('admin_init', array(self::class, 'add_policy_content'));
    }
    /**
     * Adds the plugin's exporter to the list of WordPress.
     *
     * @param mixed $exporters The list so far.
     *
     * @return mixed The list with the exporter; anything else unchanged.
     */
    public static function exporters(mixed $exporters): mixed
    {
        if (is_array($exporters)) {
            $exporters[self::KEY] = array('exporter_friendly_name' => \TuurioId\WordPress\Wording::product(), 'callback' => array(self::class, 'export'));
        }
        return $exporters;
    }
    /**
     * Adds the plugin's eraser to the list of WordPress.
     *
     * @param mixed $erasers The list so far.
     *
     * @return mixed The list with the eraser; anything else unchanged.
     */
    public static function erasers(mixed $erasers): mixed
    {
        if (is_array($erasers)) {
            $erasers[self::KEY] = array('eraser_friendly_name' => \TuurioId\WordPress\Wording::product(), 'callback' => array(self::class, 'erase'));
        }
        return $erasers;
    }
    /**
     * Exports one page of what the plugin keeps about the person with the address.
     *
     * A source that could not be read is named in an item of its own, so the export is never
     * incomplete without notice (ANF-KERN-633).
     *
     * @param string $email The address of the request.
     * @param int    $page  The page, from 1.
     *
     * @return array{data: list<array{group_id: string, group_label: string, group_description: string, item_id: string, data: list<array{name: string, value: string}>}>, done: bool}|\WP_Error
     *         The data of this page and whether it was the last one; an error if the account may
     *         not use the tools or the place to go on is lost.
     */
    public static function export(string $email, int $page = 1): array|\WP_Error
    {
        if (!current_user_can('export_others_personal_data')) {
            return self::forbidden();
        }
        $services = \TuurioId\WordPress\CoreServices::instance();
        $store = $services->parts->short_lived;
        try {
            $person = self::person('export', $email, $page, $store);
            if (null === $person) {
                return self::lost();
            }
            $report = $services->personal_data->export($person);
            $done = self::remember('export', $email, $page, $report, $person, $store);
        } catch (\RuntimeException $failure) {
            unset($failure);
            return self::unavailable();
        }
        // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- A property of the core, named in the core's style.
        $failed = $report->failedSources;
        $data = array();
        foreach ($report->items as $source => $items) {
            foreach ($items as $index => $item) {
                $data[] = self::group_item(sprintf('%s-%s-%d-%d', self::GROUP, $source, $page, $index), self::rows($item));
            }
        }
        if (array() !== $failed) {
            $data[] = self::group_item(sprintf('%s-incomplete-%d', self::GROUP, $page), array(array('name' => esc_html__('Notice', 'tuurio-id-passkey-login-sso-2fa'), 'value' => esc_html(self::incomplete($failed)))));
        }
        return array('data' => $data, 'done' => $done);
    }
    /**
     * Erases one page of what the plugin keeps about the person with the address.
     *
     * The core deletes what it may and lists what it keeps, each with its reason; the answer names
     * them as messages. Whether this page removed data is not told by the list of kept data: a removed
     * link leaves a kept block in its place, and a deletion that waited for the log happens on a later
     * page. So on every page the person's data are listed right before and right after the deletion,
     * with the same request, and the page reports a removal exactly when a record listed before is no
     * longer listed unchanged ({@see self::removed()}; ANF-KERN-633). A part
     * whose data could not be listed for that comparison is named as not processed, so the answer never
     * says "nothing removed" without notice.
     *
     * @param string $email The address of the request.
     * @param int    $page  The page, from 1.
     *
     * @return array{items_removed: bool, items_retained: bool, messages: list<string>, done: bool}|\WP_Error
     *         The answer for WordPress; an error if the account may not use the tools or the place to
     *         go on is lost.
     */
    public static function erase(string $email, int $page = 1): array|\WP_Error
    {
        if (!current_user_can('erase_others_personal_data')) {
            return self::forbidden();
        }
        $services = \TuurioId\WordPress\CoreServices::instance();
        $store = $services->parts->short_lived;
        try {
            $person = self::person('erase', $email, $page, $store);
            if (null === $person) {
                return self::lost();
            }
            $before = $services->personal_data->export($person);
            $report = $services->personal_data->erase($person);
            $after = $services->personal_data->export($person);
            $done = self::remember('erase', $email, $page, $report, $person, $store);
        } catch (\RuntimeException $failure) {
            unset($failure);
            return self::unavailable();
        }
        // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- A property of the core, named in the core's style.
        $failed = array_values(array_unique(array_merge($report->failedSources, self::not_compared($before, $after))));
        $messages = array();
        $retained = \false;
        foreach ($report->items as $items) {
            foreach ($items as $item) {
                $retained = \true;
                // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- A property of the core, named in the core's style.
                $messages[] = sprintf(
                    /* translators: 1: A kind of data, for example "Account link". 2: Why it is kept. */
                    __('Kept: %1$s. %2$s', 'tuurio-id-passkey-login-sso-2fa'),
                    self::kind_label($item->kind),
                    self::reason($item->keptBecause)
                );
                // phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
            }
        }
        if (array() !== $failed) {
            $retained = \true;
            $messages[] = self::incomplete($failed);
        }
        return array('items_removed' => self::removed($before, $after), 'items_retained' => $retained, 'messages' => array_values(array_unique($messages)), 'done' => $done);
    }
    /**
     * Adds the suggested text for the privacy policy; hooked into `admin_init`.
     *
     * The text is only a suggestion under Settings → Privacy; the privacy policy itself stays as the
     * operator wrote it (ANF-WP-419).
     */
    public static function add_policy_content(): void
    {
        if (function_exists('wp_add_privacy_policy_content')) {
            wp_add_privacy_policy_content(\TuurioId\WordPress\Wording::product(), self::policy_text());
        }
    }
    /**
     * Returns the suggested text for the privacy policy, translated into the language of the
     * administration.
     *
     * Derived from the description of the data that go to Tuurio in the handbook (ANF-WP-408); the
     * periods are the core's: the cookie `__Host-tuurio-id-binding` lasts two hours (ANF-KERN-209),
     * e-mail addresses leave the log after 30 days and entries are deleted after 90 days
     * (ANF-KERN-631), a waiting-room entry lasts 30 days, a session through Tuurio at most 30 days, or
     * 24 hours with access to the administration (ANF-KERN-212).
     *
     * @return string HTML paragraphs.
     */
    public static function policy_text(): string
    {
        $provider = \TuurioId\WordPress\Wording::provider();
        $paragraphs = array(sprintf(
            /* translators: 1: The name of the product, Tuurio ID. 2: The name of the provider of the sign-in service, Tuurio. */
            __('This website offers the sign-in with %1$s, a service of %2$s. When you sign in, your browser is sent to %2$s together with the address of this website, random protection values and the language of the page; if you first entered your e-mail address on this website, it is passed on so that you need not type it again. %2$s tells this website the identifier of your %2$s account, your e-mail address and whether that address has been confirmed. While you are signed in, this website regularly asks %2$s whether your sign-in is still valid, and %2$s tells this website when you sign out there. If you sign out of this website and choose to sign out of %2$s as well, your browser is sent to %2$s to end your session there. Your orders, your profile and the content of this website are not sent to %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            \TuurioId\WordPress\Wording::product(),
            $provider
        ), __('Cookies: the plugin sets one cookie of its own, __Host-tuurio-id-binding. It holds a random value that binds a sign-in to the browser in which it began, and it is deleted after two hours at the latest. After the sign-in, the website keeps you signed in with the login cookies of WordPress (their names begin with wordpress_ and wordpress_logged_in_), as with any sign-in to WordPress. A session that began through the sign-in service ends after 30 days at the latest, or after 24 hours for accounts with access to the administration.', 'tuurio-id-passkey-login-sso-2fa'), sprintf(
            /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
            __('Stored on this website: which %1$s account belongs to which account of this website, with the last e-mail address %1$s reported and the time of the last sign-in, until the link is removed. If a sign-in cannot be assigned to an account automatically, the identifier and the e-mail address wait for a decision of the administrators for up to 30 days.', 'tuurio-id-passkey-login-sso-2fa'),
            $provider
        ), __('Log: the plugin keeps a log of sign-ins and of security-related events, for example a refused sign-in, with the time, the account concerned, the shortened IP address and, where it matters, the e-mail address. E-mail addresses are removed from the entries after 30 days; entries are deleted after 90 days.', 'tuurio-id-passkey-login-sso-2fa'));
        return implode('', array_map(static fn(string $paragraph): string => '<p>' . esc_html($paragraph) . '</p>', $paragraphs));
    }
    /**
     * Returns the translated name of a kind of data the core reports.
     *
     * @param string $kind The core's kind, for example `account_link`.
     *
     * @return string The translated name; the kind itself for one the binding does not know.
     */
    public static function kind_label(string $kind): string
    {
        return match ($kind) {
            'account_link' => __('Account connection', 'tuurio-id-passkey-login-sso-2fa'),
            'address_unverified' => __('Address not yet checked', 'tuurio-id-passkey-login-sso-2fa'),
            'address_conflict' => __('Address conflict not yet checked', 'tuurio-id-passkey-login-sso-2fa'),
            'address_pending' => __('New address awaiting confirmation', 'tuurio-id-passkey-login-sso-2fa'),
            'address_rejected' => __('Rejected new address (digest only)', 'tuurio-id-passkey-login-sso-2fa'),
            'waiting_room_entry' => __('Waiting-room entry', 'tuurio-id-passkey-login-sso-2fa'),
            'waiting_room_refusal' => __('Rejected waiting-room entry', 'tuurio-id-passkey-login-sso-2fa'),
            'confirmation_link' => __('Confirmation link', 'tuurio-id-passkey-login-sso-2fa'),
            'confirmation_link_count' => __('Number of confirmation links sent', 'tuurio-id-passkey-login-sso-2fa'),
            'locked_at_switch_off' => __('Account locked when the plugin was switched off', 'tuurio-id-passkey-login-sso-2fa'),
            'critical_operation' => __('Change waiting for you to sign in again', 'tuurio-id-passkey-login-sso-2fa'),
            'four_eyes_request' => __('Request for approval by a second administrator', 'tuurio-id-passkey-login-sso-2fa'),
            'four_eyes_link' => __('Approval link', 'tuurio-id-passkey-login-sso-2fa'),
            'four_eyes_lapsed' => __('Hint about a request for approval that lapsed', 'tuurio-id-passkey-login-sso-2fa'),
            'further_administrator' => __('Connected administrator in the stored list of administrators', 'tuurio-id-passkey-login-sso-2fa'),
            'further_administrator_unseen' => __('Note that the administrator did not sign in for long', 'tuurio-id-passkey-login-sso-2fa'),
            'log_entry' => __('Log entry', 'tuurio-id-passkey-login-sso-2fa'),
            'log_entries' => __('Log entries', 'tuurio-id-passkey-login-sso-2fa'),
            default => $kind,
        };
    }
    /**
     * Builds the request about the person for a page, with the place where the previous page stopped.
     *
     * @param string          $request `export` or `erase`.
     * @param string          $email   The address of the request.
     * @param int             $page    The page.
     * @param ShortLivedStore $store   Holds the places to go on.
     *
     * @return PersonQuery|null The request; null if the place for a later page is lost.
     *
     * @throws \RuntimeException If the address is empty or the store fails.
     */
    private static function person(string $request, string $email, int $page, ShortLivedStore $store): ?PersonQuery
    {
        $resume = array();
        if ($page > 1) {
            $stored = $store->get(self::continuation_key($request, $email, $page));
            $decoded = null === $stored ? null : json_decode($stored, \true);
            if (!is_array($decoded)) {
                return null;
            }
            foreach ($decoded as $source => $marker) {
                if (is_string($source) && is_string($marker)) {
                    $resume[$source] = $marker;
                }
            }
        }
        $user = get_user_by('email', $email);
        $account = $user instanceof \WP_User ? new AccountRef((string) $user->ID, \TuurioId\WordPress\Plugin::ACCOUNT_POOL) : null;
        return new PersonQuery($account, '' === $email ? null : $email, $resume);
    }
    /**
     * Keeps the place where the next page goes on, if the report must be continued.
     *
     * @param string             $request `export` or `erase`.
     * @param string             $email   The address of the request.
     * @param int                $page    The page just answered.
     * @param PersonalDataReport $report  The core's answer for it.
     * @param PersonQuery        $person  The request it answered.
     * @param ShortLivedStore    $store   Holds the places to go on.
     *
     * @return bool True if this page is the last one.
     *
     * @throws \RuntimeException If the store fails.
     */
    private static function remember(string $request, string $email, int $page, PersonalDataReport $report, PersonQuery $person, ShortLivedStore $store): bool
    {
        if (!$report->mustContinue()) {
            return \true;
        }
        $store->put(self::continuation_key($request, $email, $page + 1), (string) wp_json_encode($report->continuation($person)->resumeAfter), self::CONTINUATION_SECONDS);
        return \false;
    }
    /**
     * Returns the key of the place to go on for a page.
     *
     * @param string $request `export` or `erase`.
     * @param string $email   The address of the request; only its hash is part of the key.
     * @param int    $page    The page that goes on there.
     *
     * @return string The key.
     */
    private static function continuation_key(string $request, string $email, int $page): string
    {
        return 'tuurio-id:privacy:' . $request . ':' . hash('sha256', strtolower($email)) . ':' . $page;
    }
    /**
     * Tells whether an erasure removed data: some source other than the log listed a record before the
     * erasure that it does not list unchanged after it (ANF-WP-418, ANF-KERN-633).
     *
     * Records are compared, never counted: removing a link puts a block "address unchecked" in its
     * place, so the number of records can stay the same although the link is gone. A record reduced to
     * what must stay counts as removed data too. The rule needs no knowledge of the single sources: a
     * source whose deletion waits until every other source has finished
     * ({@see \TuurioId\Core\Binding\Api\PersonalDataRequests::AFTER_OTHER_SOURCES}) lists the same
     * records before and after and so has removed nothing yet, and a source that failed part-way shows
     * what it removed before it failed. The log keeps its entries until their period
     * ends and writes new ones during an erasure, so it is left out. A source that could not be listed
     * before or after tells nothing here; {@see self::not_compared()} names it.
     * Public so that the rule can be checked on its own, without a person in the database.
     *
     * @param PersonalDataReport $before What the core listed about the person right before the erasure.
     * @param PersonalDataReport $after  What it lists right after it, asked with the same request.
     *
     * @return bool True if something was removed.
     */
    public static function removed(PersonalDataReport $before, PersonalDataReport $after): bool
    {
        foreach ($before->items as $source => $items) {
            if (AuditPersonalData::NAME === $source || !isset($after->items[$source])) {
                continue;
            }
            $left = array_count_values(array_map(array(self::class, 'record'), $after->items[$source]));
            foreach ($items as $item) {
                $record = self::record($item);
                if (($left[$record] ?? 0) < 1) {
                    return \true;
                }
                --$left[$record];
            }
        }
        return \false;
    }
    /**
     * Lists the sources whose data could not be listed before or after an erasure, so that the
     * comparison of {@see self::removed()} says nothing about them (ANF-KERN-633: never incomplete
     * without notice).
     *
     * The log is left out, because the comparison does not use it.
     * Public so that the rule can be checked on its own, without a failing database.
     *
     * @param PersonalDataReport $before What the core listed right before the erasure.
     * @param PersonalDataReport $after  What it lists right after it.
     *
     * @return list<string> The names of the core's sources, each once.
     */
    public static function not_compared(PersonalDataReport $before, PersonalDataReport $after): array
    {
        // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- A property of the core, named in the core's style.
        $sources = array_unique(array_merge($before->failedSources, $after->failedSources));
        return array_values(array_filter($sources, static fn(string $source): bool => AuditPersonalData::NAME !== $source));
    }
    /**
     * Writes one record of a source as a text that is the same exactly for the same kind and values,
     * whatever the order of the values.
     *
     * @param PersonalDataItem $item The record.
     *
     * @return string The text; used only to compare records within one request, never stored or shown.
     */
    private static function record(PersonalDataItem $item): string
    {
        $values = $item->values;
        ksort($values);
        return (string) wp_json_encode(array($item->kind, $values));
    }
    /**
     * Builds one item of the export in the form of WordPress.
     *
     * @param string                                   $item_id The item's identifier, unique in the export.
     * @param list<array{name: string, value: string}> $rows    The escaped rows.
     *
     * @return array{group_id: string, group_label: string, group_description: string, item_id: string, data: list<array{name: string, value: string}>}
     *         The item.
     */
    private static function group_item(string $item_id, array $rows): array
    {
        return array('group_id' => self::GROUP, 'group_label' => esc_html(\TuurioId\WordPress\Wording::product()), 'group_description' => esc_html(sprintf(
            /* translators: 1: The name of the product, Tuurio ID. */
            __('What the sign-in with %1$s keeps about you on this website.', 'tuurio-id-passkey-login-sso-2fa'),
            \TuurioId\WordPress\Wording::product()
        )), 'item_id' => $item_id, 'data' => $rows);
    }
    /**
     * Turns one item of the core into rows of the export, every value escaped for the page of the
     * export (ANF-KERN-433).
     *
     * @param PersonalDataItem $item The item.
     *
     * @return list<array{name: string, value: string}> The kind first, then each value by its name.
     */
    private static function rows(PersonalDataItem $item): array
    {
        $rows = array(array('name' => esc_html__('Kind of data', 'tuurio-id-passkey-login-sso-2fa'), 'value' => esc_html(self::kind_label($item->kind))));
        foreach ($item->values as $name => $value) {
            $rows[] = array('name' => esc_html($name), 'value' => esc_html($value));
        }
        return $rows;
    }
    /**
     * Returns the translated reason why an item is kept.
     *
     * @param string|null $kept_because The key of the core's text.
     *
     * @return string The text; a general sentence for a key the binding cannot show.
     */
    private static function reason(?string $kept_because): string
    {
        $message = null === $kept_because ? null : UserMessage::tryFrom($kept_because);
        if (null !== $message) {
            try {
                return \TuurioId\WordPress\Wording::text($message);
            } catch (\InvalidArgumentException $failure) {
                unset($failure);
            }
        }
        return __('It has to be kept; the plugin is not allowed to delete it.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the sentence that names the parts that could not be read or deleted.
     *
     * @param string[] $sources The names of the core's sources.
     *
     * @phpstan-param list<string> $sources
     *
     * @return string The sentence.
     */
    private static function incomplete(array $sources): string
    {
        return sprintf(
            /* translators: 1: A list of parts of the plugin's data, separated by commas. */
            __('The answer is incomplete. These parts could not be processed: %1$s. Please run the request again.', 'tuurio-id-passkey-login-sso-2fa'),
            implode(', ', $sources)
        );
    }
    /**
     * Returns the error for an account that may not use the privacy tools.
     *
     * @return \WP_Error The error.
     */
    private static function forbidden(): \WP_Error
    {
        return new \WP_Error('tuurio_id_privacy_forbidden', __('Only administrators who may handle privacy requests for the whole installation can do this.', 'tuurio-id-passkey-login-sso-2fa'));
    }
    /**
     * Returns the error for a later page whose place to go on is lost.
     *
     * @return \WP_Error The error.
     */
    private static function lost(): \WP_Error
    {
        return new \WP_Error('tuurio_id_privacy_restart', __('The request took too long and must be started again.', 'tuurio-id-passkey-login-sso-2fa'));
    }
    /**
     * Returns the error for a request the plugin could not process at all.
     *
     * @return \WP_Error The error.
     */
    private static function unavailable(): \WP_Error
    {
        return new \WP_Error('tuurio_id_privacy_failed', __('The plugin\'s data could not be processed. Please try again later.', 'tuurio-id-passkey-login-sso-2fa'));
    }
}
