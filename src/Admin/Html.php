<?php

/**
 * Small building blocks of the plugin's pages in the administration.
 *
 * Use cases UC-01 to UC-03, UC-05, UC-08, UC-20 to UC-22 and UC-25. Requirements ANF-WP-402 and
 * ANF-WP-106 (2) (every form carries a nonce of WordPress), ANF-KERN-429 (and the core's protection
 * value), ANF-KERN-433 (every value from outside escaped for its place), ANF-KERN-610 (the name of the
 * sign-in service in every text), ANF-KERN-612 (labels, errors as text) and ANF-WP-413 (components of
 * the administration).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\Texts;
use TuurioId\WordPress\Wording;
/**
 * Writes forms, notices and texts in one way on every page of the plugin.
 *
 * Every form goes to `admin-post.php` with the action of {@see Forms}, the nonce of WordPress for
 * that action and the core's protection value; WordPress refuses a wrong nonce, the core everything
 * else. A message in an address is shown only if it is one of the messages the page expects, so that
 * an address cannot put another text of the plugin on the page.
 */
final class Html
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    /**
     * The messages a critical operation leads back with, on whichever page it began (ANF-KERN-421 to
     * ANF-KERN-425).
     */
    public const OPERATION_MESSAGES = array(UserMessage::CriticalOperationSignInAgain, UserMessage::CriticalOperationDone, UserMessage::CriticalOperationNotAllowed, UserMessage::CriticalOperationNeedsLink, UserMessage::CriticalOperationExpired, UserMessage::CriticalOperationOtherPerson, UserMessage::CriticalOperationCancelled, UserMessage::CriticalOperationStateChanged, UserMessage::CriticalOperationFailed, UserMessage::FourEyesWaiting, UserMessage::FourEyesRequestOpen, UserMessage::SetupExpired, UserMessage::SetupSaveFailed);
    /**
     * The messages that report success; every other message is shown as an error.
     */
    public const SUCCESS_MESSAGES = array(UserMessage::CriticalOperationDone, UserMessage::SetupCompleted, UserMessage::GuidedConnected, UserMessage::GuidedConnectedReplaced, UserMessage::FourEyesWaiting, UserMessage::SettingsSaved, UserMessage::WaitingRejected, UserMessage::WaitingRefusalRevoked, UserMessage::WaitingLinked, UserMessage::WaitingCreated, UserMessage::Unlinked, UserMessage::AddressConfirmed, UserMessage::OwnLinkCompleted, UserMessage::FourEyesWithdrawn, UserMessage::FourEyesRejected, UserMessage::AccountUnlocked, UserMessage::DiagnosisTestMailSent, UserMessage::CriticalOperationSignInAgain);
    /**
     * Messages that report a state to wait for, not a fault: shown as information.
     */
    public const INFO_MESSAGES = array(UserMessage::GuidedStillWaiting, UserMessage::GuidedWait, UserMessage::GuidedRunOpen);
    /**
     * Messages after which nothing is broken and the next step is clear: shown as a warning.
     */
    public const WARNING_MESSAGES = array(UserMessage::SetupPrerequisitesMissing, UserMessage::GuidedTryAgain, UserMessage::GuidedCancelled, UserMessage::GuidedExpired, UserMessage::OwnLinkCancelled, UserMessage::OwnLinkExpired, UserMessage::OwnLinkReplaced, UserMessage::OwnLinkNotAssigned, UserMessage::OwnLinkConfirmationExpired, UserMessage::SetupExpired);
    /**
     * Prevents instances; the class offers static helpers only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the name of the sign-in service in the texts of the administration.
     *
     * Only accounts with access to the administration read these texts; they name the service
     * `Tuurio ID` whatever the tenant's branding, so the one name stands here once (ANF-KERN-610).
     * Texts that visitors see take the tenant's name instead ({@see \TuurioId\WordPress\Router::service_name()}).
     *
     * @return string `Tuurio ID`.
     */
    public static function service(): string
    {
        return Wording::product();
    }
    /**
     * Returns a text of the core, translated, with every placeholder filled.
     *
     * Fixed names come from the core, the name of the sign-in service from the page, every other
     * placeholder takes the given values in their order. A list of values that already fills every
     * placeholder without a fixed value is taken as it is.
     *
     * @param UserMessage $message The text.
     * @param string      $service The name of the sign-in service.
     * @param string[]    $values  The values of the other placeholders, in their order.
     *
     * @return string The text; not escaped.
     */
    public static function say(UserMessage $message, string $service, array $values = array()): string
    {
        $placeholders = $message->placeholders();
        if (array() === $placeholders) {
            return Texts::text($message);
        }
        $open = array_filter($placeholders, static fn(MessagePlaceholder $placeholder): bool => null === $placeholder->fixedValue());
        $all = count($values) === count($open);
        $fill = array();
        foreach ($placeholders as $placeholder) {
            $fixed = $placeholder->fixedValue();
            if (null !== $fixed) {
                $fill[] = $fixed;
            } elseif (!$all && MessagePlaceholder::ServiceName === $placeholder) {
                $fill[] = $service;
            } else {
                $fill[] = (string) array_shift($values);
            }
        }
        return Texts::format($message, $fill);
    }
    /**
     * Writes the notice that a change of the current account waits for its renewed sign-in at Tuurio,
     * if one does (ANF-KERN-608, UC-15 F1).
     *
     * The core keeps such a change until the return from Tuurio; a person who cancelled there, or
     * went back in the browser, learns on the plugin's pages that nothing was changed.
     *
     * @param CoreServices $core    The core's services.
     * @param string       $service The name of the sign-in service.
     */
    public static function pending_operation(CoreServices $core, string $service): void
    {
        try {
            $current = $core->parts->sessions->current();
            $pending = null === $current ? null : $core->critical->pendingOperation($current->account);
        } catch (\RuntimeException) {
            $pending = null;
        }
        if (null !== $pending) {
            self::notice('info', self::say(UserMessage::CriticalOperationPending, $service));
        }
    }
    /**
     * Writes the head of a page of the plugin: the band with the sign of the product, the page's title
     * and, where the page knows it, the tenant the website is connected with.
     *
     * The band is one of the three components the administration does not offer (ANF-KERN-612,
     * the Tuurio ID design system): the title stays the page's only heading of the first level, the sign is
     * decoration hidden from assistive technology, and the connection is a sentence, not a colour.
     * The line `wp-header-end` after the band is the place where WordPress moves its notices; without
     * it WordPress would put them after the first heading, inside the band. The product's name stands
     * above the title only where the title does not already name it. Without the plugin's stylesheet
     * the head is a plain heading with a paragraph (ANF-KERN-612 (e)).
     *
     * @param string $title     The page's title; it is escaped here.
     * @param string $connected The sentence naming the connected tenant, or an empty string for none;
     *                          it is escaped here.
     */
    public static function head(string $title, string $connected = ''): void
    {
        $product = Wording::product();
        // A title "Tuurio ID – Diagnosis" shows as the product above and "Diagnosis" as the heading, as
        // on every other page of the plugin.
        $prefix = $product . ' – ';
        if (str_starts_with($title, $prefix)) {
            $title = substr($title, strlen($prefix));
        }
        echo '<div class="tuurio-id-band"><div class="tuurio-id-brand"><span class="tuurio-id-emblem" aria-hidden="true"><span class="dashicons dashicons-shield-alt"></span></span><div>';
        if ($title !== $product) {
            echo '<p class="tuurio-id-kicker">' . esc_html($product) . '</p>';
        }
        echo '<h1>' . esc_html($title) . '</h1></div></div>';
        if ('' !== $connected) {
            echo '<p class="tuurio-id-chip-connected"><span class="dashicons dashicons-admin-links" aria-hidden="true"></span><span>' . esc_html($connected) . '</span></p>';
        }
        echo '</div><hr class="wp-header-end">';
    }
    /**
     * Writes a notice inside the page, in the classes of the administration.
     *
     * An error, or a notice the caller marks as urgent, is announced at once (`role="alert"`); a
     * success is announced politely as a status (`role="status"`), so that a person using assistive
     * technology learns the result of a form without searching for it (ANF-KERN-612,
     * the Tuurio ID design system, component "notice"). The plugin's stylesheet adds the sign of the kind;
     * the text says it.
     *
     * @param string $type  `error`, `warning`, `success` or `info`.
     * @param string $text  The text; it is escaped here.
     * @param bool   $alert True to announce it to assistive technology at once.
     */
    public static function notice(string $type, string $text, bool $alert = \false): void
    {
        echo '<div class="notice notice-' . esc_attr($type) . ' inline"' . ($alert ? ' role="alert"' : ('success' === $type ? ' role="status"' : '')) . '><p>' . esc_html($text) . '</p></div>';
    }
    /**
     * Writes the message of the previous form: a success as such, a state to wait for as information,
     * a step to take again as a warning, everything else as an error.
     *
     * @param UserMessage|null $message The message, or null for none.
     * @param string           $service The name of the sign-in service.
     */
    public static function message(?UserMessage $message, string $service): void
    {
        if (null === $message) {
            return;
        }
        $type = match (\true) {
            in_array($message, self::SUCCESS_MESSAGES, \true) => 'success',
            in_array($message, self::INFO_MESSAGES, \true) => 'info',
            in_array($message, self::WARNING_MESSAGES, \true) => 'warning',
            default => 'error',
        };
        self::notice($type, self::say($message, $service), 'error' === $type || 'warning' === $type);
    }
    /**
     * Opens a form of the plugin: to `admin-post.php`, with action, nonce and protection value.
     *
     * The caller writes the fields and closes the form.
     *
     * @param string                $form   One of {@see Forms::FORMS}.
     * @param FormToken|null        $token  The core's protection value, or null for a form the core
     *                                      does not check (the dismissal of a notice).
     * @param array<string, string> $hidden Further hidden fields by name.
     * @param array<string, string> $query  Values of the form's address, for example the tab the
     *                                      answer leads back to.
     * @param bool                  $file   True for a form that sends a file.
     * @param array<string, string> $data   Attributes `data-…` of the form for the plugin's script, by
     *                                      their name without `data-`: an address, or an empty string
     *                                      for an attribute without a value, which comes first in the
     *                                      tag. They are escaped here.
     */
    public static function form(string $form, ?FormToken $token, array $hidden = array(), array $query = array(), bool $file = \false, array $data = array()): void
    {
        $action = add_query_arg(array_map('rawurlencode', $query), admin_url('admin-post.php'));
        echo '<form';
        foreach (array_keys($data, '', \true) as $name) {
            echo ' data-' . esc_attr($name);
        }
        echo ' method="post" action="' . esc_url($action) . '"' . ($file ? ' enctype="multipart/form-data"' : '');
        foreach ($data as $name => $address) {
            if ('' !== $address) {
                echo ' data-' . esc_attr($name) . '="' . esc_url($address) . '"';
            }
        }
        echo '>';
        self::hidden('action', \TuurioId\WordPress\Admin\Forms::ACTION_PREFIX . $form);
        wp_nonce_field(\TuurioId\WordPress\Admin\Forms::ACTION_PREFIX . $form);
        if (null !== $token) {
            self::hidden(FormTokens::FIELD, $token->value);
        }
        foreach ($hidden as $name => $value) {
            self::hidden($name, $value);
        }
    }
    /**
     * Writes a hidden field.
     *
     * @param string $name  The field's name.
     * @param string $value The value.
     */
    public static function hidden(string $name, string $value): void
    {
        echo '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '">';
    }
    /**
     * Writes a button that sends its form.
     *
     * @param string $label   The visible label, which says what the button does.
     * @param bool   $primary True for the primary button of the form.
     * @param string $name    The name the button sends, or an empty string.
     * @param string $value   The value the button sends.
     */
    public static function submit(string $label, bool $primary = \false, string $name = '', string $value = ''): void
    {
        echo '<button type="submit" class="button' . ($primary ? ' button-primary' : '') . '"' . ('' === $name ? '' : ' name="' . esc_attr($name) . '" value="' . esc_attr($value) . '"') . '>' . esc_html($label) . '</button> ';
    }
    /**
     * Formats a time in UTC (ANF-WP-414).
     *
     * @param int $time Unix time.
     *
     * @return string For example `2026-11-01 10:00 UTC`.
     */
    public static function utc(int $time): string
    {
        return gmdate('Y-m-d H:i', $time) . ' UTC';
    }
    /**
     * Returns a value of the current address, cleaned to a key.
     *
     * @param string $name The parameter's name.
     *
     * @return string The value, or an empty string.
     */
    public static function requested(string $name): string
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects what to show; nothing changes.
        return isset($_GET[$name]) && is_string($_GET[$name]) ? sanitize_key(wp_unslash($_GET[$name])) : '';
    }
    /**
     * Returns a value of the current address as text.
     *
     * @param string $name The parameter's name.
     *
     * @return string The value, or an empty string.
     */
    public static function requested_text(string $name): string
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects what to show; nothing changes.
        return isset($_GET[$name]) && is_string($_GET[$name]) ? sanitize_text_field(wp_unslash($_GET[$name])) : '';
    }
    /**
     * Returns the message of the current address, if the page expects it.
     *
     * @param UserMessage[] $expected The messages the page's forms send back.
     *
     * @return UserMessage|null The message, or null for none or any other key.
     */
    public static function requested_message(array $expected): ?UserMessage
    {
        return self::message_of(self::requested(CoreResponses::MESSAGE_PARAMETER), $expected);
    }
    /**
     * Returns the message a key names, if it is one of the expected ones.
     *
     * @param string        $key      The key of the address.
     * @param UserMessage[] $expected The messages the page's forms send back.
     *
     * @return UserMessage|null The message, or null.
     */
    public static function message_of(string $key, array $expected): ?UserMessage
    {
        $message = UserMessage::tryFrom($key);
        // Every page a form leads back to shows the answer of a form that failed unexpectedly
        // (ANF-KERN-502), whatever its own forms send back.
        $expected[] = \TuurioId\WordPress\Admin\FormFailure::MESSAGE;
        return in_array($message, $expected, \true) ? $message : null;
    }
    /**
     * Writes the tabs of a page (`nav-tab-wrapper`).
     *
     * @param array<string, array{0: string, 1: string}> $tabs   Tab key mapped to label and address.
     * @param string                                     $active The key of the shown tab.
     */
    public static function tabs(array $tabs, string $active): void
    {
        echo '<nav class="nav-tab-wrapper">';
        foreach ($tabs as $key => $tab) {
            $current = $key === $active;
            echo '<a class="nav-tab' . ($current ? ' nav-tab-active' : '') . '"' . ($current ? ' aria-current="page"' : '') . ' href="' . esc_url($tab[1]) . '">' . esc_html($tab[0]) . '</a>';
        }
        echo '</nav>';
    }
    /**
     * Returns the request as the browser will send it once it holds the cookies of a page's forms.
     *
     * Every protection value of a page must be bound to the same browser: a value issued after another
     * one sees the cookie the first one sets, as the core does for the forms of one page.
     *
     * @param ServerRequestInterface $request The request of the page.
     * @param string[]               $cookies Values of `Set-Cookie` the page sends.
     *
     * @return ServerRequestInterface The request with these cookies.
     */
    public static function same_browser(ServerRequestInterface $request, array $cookies): ServerRequestInterface
    {
        $params = $request->getCookieParams();
        foreach ($cookies as $cookie) {
            $pair = explode('=', explode(';', $cookie, 2)[0], 2);
            if (2 === count($pair)) {
                $params[$pair[0]] = $pair[1];
            }
        }
        return $request->withCookieParams($params);
    }
    /**
     * Keeps the cookies of a page's forms once each.
     *
     * @param array<int, string> ...$lists Lists of `Set-Cookie` values.
     *
     * @return list<string> The values, without repetitions.
     */
    public static function cookies(array ...$lists): array
    {
        return array_values(array_unique(array_merge(...$lists)));
    }
    // phpcs:enable
    /**
     * Writes the references to the code behind the properties of a registration, folded under their
     * own heading, apart from its sentences (ANF-WP-511 (5)); nothing for an empty list.
     *
     * @param array<int, string> $sources The references, not escaped.
     */
    public static function sources(array $sources): void
    {
        if (array() === $sources) {
            return;
        }
        echo '<details class="tuurio-id-registration-sources"><summary>' . esc_html(\TuurioId\WordPress\Admin\SettingsTexts::registration_sources()) . '</summary><ul>';
        foreach ($sources as $source) {
            echo '<li><code>' . esc_html($source) . '</code></li>';
        }
        echo '</ul></details>';
    }
}
