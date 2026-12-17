<?php

/**
 * E-mail to the address the website stores for an account, or to its previous address.
 *
 * Use cases UC-08 (step 5), UC-10 and UC-22. Requirements ANF-WP-105 (the core's e-mails go through
 * `wp_mail()`; `false` or `wp_mail_failed` is a failed dispatch), ANF-KERN-106 (confirmation links only
 * to the stored address), ANF-KERN-111 (after every link a notification goes to the address of the
 * linked website account), ANF-KERN-128 (after an address was taken over, a message to the previous
 * one), ANF-KERN-613 and ANF-WP-416 (texts through the translation of WordPress); an
 * e-mail after the effective write may fail without undoing it. ANF-KERN-616 and ANF-WP-105 (baseline
 * 1.1.0): the core's layout as `multipart/alternative`, text first, with the logo of the media library
 * embedded; the changes stay with this one e-mail.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\Mailer;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\MailBranding;
use TuurioId\Core\Shared\Api\MailLayout;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Sends the core's e-mails with `wp_mail()` in the language of the recipient, as text and HTML.
 *
 * The core builds both parts ({@see MailLayout}); this class translates, sends the HTML version as the
 * body with `Content-Type: text/html` in the headers of this one call, and sets the text part as
 * `AltBody` and the logo as an embedded image only in a hook added for this call and removed after
 * it; afterwards it empties `AltBody` and the attachments of the shared mailer again, so that no later
 * e-mail of WordPress or of another plugin takes anything over. The logo is an image of the media
 * library of the current site, PNG or JPEG up to 100 KB; any other file is left out. A mail plugin
 * that replaces `wp_mail()` gets the HTML version; the text part then depends on it.
 *
 * The address is the one the website stores for the account, never one from Tuurio; only the previous
 * address of an account is named by the core. Line breaks and other control characters are removed
 * from the values before they are put into the texts, so no value can add a header or a line of its
 * own. A dispatch counts as failed if `wp_mail()` returns false or WordPress reports `wp_mail_failed`
 * while it runs, for example through a plugin that replaces the sending. A dispatch that counts as
 * done only shows that WordPress accepted the e-mail for sending, not that it was delivered
 * (ANF-WP-105).
 *
 * The sender's name is the name of the website, so that the person recognises whom the e-mail is
 * from; it replaces only WordPress's own default "WordPress", never a name another plugin or the
 * operator set, and only for the plugin's own e-mails. The sender's address stays the one WordPress
 * or a mail plugin chose.
 */
final class Mail implements Mailer
{
    /**
     * The header that marks the plugin's own message for the hook of this one call; it never leaves
     * the website.
     */
    private const MARKER_HEADER = 'X-Tuurio-Id-Mail';
    /**
     * {@inheritDoc}
     *
     * @param AccountRef  $account    The account.
     * @param UserMessage $subject    The subject line.
     * @param UserMessage $body       The text of the e-mail.
     * @param string[]    $parameters Values for `%1$s`, `%2$s` and so on in both texts.
     */
    public function sendToAccount(AccountRef $account, UserMessage $subject, UserMessage $body, array $parameters): bool
    {
        try {
            $user = \TuurioId\WordPress\Accounts::user($account);
            return null !== $user && self::send((string) $user->user_email, $user, $subject, $body, $parameters);
        } catch (\Throwable) {
            // A hook can interrupt the lookup, the language switch or the dispatch (ANF-WP-105).
            return \false;
        }
    }
    /**
     * {@inheritDoc}
     *
     * In the language of the account if it still exists, otherwise in the language of the website.
     *
     * @param string      $address    The previous address.
     * @param AccountRef  $account    The account that had it.
     * @param UserMessage $subject    The subject line.
     * @param UserMessage $body       The text of the e-mail.
     * @param string[]    $parameters Values for `%1$s`, `%2$s` and so on in both texts.
     */
    public function sendToAddress(string $address, AccountRef $account, UserMessage $subject, UserMessage $body, array $parameters): bool
    {
        try {
            return self::send($address, \TuurioId\WordPress\Accounts::user($account), $subject, $body, $parameters);
        } catch (\Throwable) {
            // The same failure contract applies to a previous address.
            return \false;
        }
    }
    /**
     * Sends one e-mail and tells whether WordPress accepted it.
     *
     * @param string        $address    The recipient's address.
     * @param \WP_User|null $recipient  The account whose language the texts take, or null for the
     *                                  language of the website.
     * @param UserMessage   $subject    The subject line.
     * @param UserMessage   $body       The text of the e-mail.
     * @param string[]      $parameters Values for `%1$s`, `%2$s` and so on in both texts.
     *
     * @return bool True if `wp_mail()` accepted it and WordPress reported no failure; false for an
     *              address that is no e-mail address, too few values or a failed dispatch.
     */
    private static function send(string $address, ?\WP_User $recipient, UserMessage $subject, UserMessage $body, array $parameters): bool
    {
        if (\false === is_email($address)) {
            return \false;
        }
        $values = array_values(array_map(static fn(string $value): string => (string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $value), $parameters));
        $language = \TuurioId\WordPress\MailLanguage::current();
        $failed = \false;
        $watch = static function () use (&$failed): void {
            $failed = \true;
        };
        // The sender's name is the website's name of the e-mails' look (ANF-KERN-616: the setting "Name of
        // the website in e-mails", by default the name in the system); a name another plugin set stays.
        $from_name = '';
        $sender = static function (mixed $name) use (&$from_name): mixed {
            $site = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $from_name));
            return 'WordPress' === $name && '' !== $site ? $site : $name;
        };
        try {
            if (null !== $recipient) {
                switch_to_user_locale($recipient->ID);
            }
            $translate = static fn(UserMessage $message, array $filled): string => \TuurioId\WordPress\Texts::format($message, array_values(array_map('strval', $filled)));
            [$branding, $logo] = self::branding($translate);
            // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- A property of the core, named in the core's style.
            $from_name = $branding->siteName;
            $parts = MailLayout::compose($subject, $body, $values, $translate, $branding, str_replace('_', '-', determine_locale()));
            $text = $parts['text'];
            $html = $parts['html'];
            $done = \false;
            $marker = bin2hex(random_bytes(16));
            // Only the plugin's own message gets the text part and the logo: the one that carries the
            // marker header of this call, sent to this address, once. A message another plugin sends
            // from a hook while this one is on its way has no marker and gets nothing, and a filter that
            // changes the body does not lose the assignment (ANF-WP-105). The marker is removed again
            // before the message goes.
            $embed = static function (mixed $mailer) use ($text, $logo, $address, $marker, &$done): void {
                // By its properties, not its class: the package puts bundled names under a prefix of its own.
                if ($done || !is_object($mailer) || !property_exists($mailer, 'AltBody') || !method_exists($mailer, 'getToAddresses') || !method_exists($mailer, 'addEmbeddedImage') || !method_exists($mailer, 'getCustomHeaders') || !method_exists($mailer, 'clearCustomHeaders') || !method_exists($mailer, 'addCustomHeader')) {
                    return;
                }
                $headers = (array) $mailer->getCustomHeaders();
                $others = array();
                $found = \false;
                foreach ($headers as $header) {
                    $name = is_array($header) && is_string($header[0] ?? null) ? $header[0] : '';
                    $value = is_array($header) && is_string($header[1] ?? null) ? trim($header[1]) : '';
                    if (self::MARKER_HEADER === $name && $value === $marker) {
                        $found = \true;
                    } elseif ('' !== $name) {
                        $others[] = array($name, $value);
                    }
                }
                if (!$found) {
                    return;
                }
                $mailer->clearCustomHeaders();
                foreach ($others as [$name, $value]) {
                    $mailer->addCustomHeader($name, $value);
                }
                $to = array();
                foreach ((array) $mailer->getToAddresses() as $recipient) {
                    $to[] = strtolower(is_array($recipient) && is_string($recipient[0] ?? null) ? $recipient[0] : '');
                }
                if (array(strtolower($address)) !== $to) {
                    return;
                }
                $done = \true;
                // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The property of PHPMailer.
                $mailer->AltBody = $text;
                if (null !== $logo) {
                    $mailer->addEmbeddedImage($logo['file'], MailBranding::LOGO_CID, $logo['name'], 'base64', $logo['type']);
                }
            };
            // A language or translation hook can send a different message before this one.
            $title = \TuurioId\WordPress\Texts::format($subject, $values);
            add_action('wp_mail_failed', $watch);
            add_filter('wp_mail_from_name', $sender, \PHP_INT_MAX, 1);
            // Late, after the mailer's own settings of other plugins; a check after it still sees the parts.
            add_action('phpmailer_init', $embed, \PHP_INT_MAX - 100);
            try {
                return wp_mail($address, $title, $html, array('Content-Type: text/html; charset=UTF-8', self::MARKER_HEADER . ': ' . $marker)) && !$failed;
            } finally {
                remove_action('phpmailer_init', $embed, \PHP_INT_MAX - 100);
                remove_filter('wp_mail_from_name', $sender, \PHP_INT_MAX);
                remove_action('wp_mail_failed', $watch);
                try {
                    self::reset_mailer();
                } catch (\Throwable $failure) {
                    self::cleanup_failed($failure);
                }
            }
        } finally {
            try {
                $language->restore();
            } catch (\Throwable $failure) {
                self::cleanup_failed($failure);
            }
        }
    }
    /**
     * Reports a failure after dispatch without invalidating a link in an already accepted message.
     *
     * @param \Throwable $failure The failure, of which only the class is recorded (ANF-KERN-631).
     */
    private static function cleanup_failed(\Throwable $failure): void
    {
        try {
            \TuurioId\WordPress\CoreServices::instance()->log->warning('tuurio-id.wp.mail-cleanup-failed', array('failure' => $failure::class));
        } catch (\Throwable) {
            // A failure of the log does not change the result of dispatch either.
            return;
        }
    }
    /**
     * Returns the look of the e-mails for the current site and the logo to embed.
     *
     * The settings of the area come from the core's settings (ANF-KERN-607); without them the name is
     * the website's, the footer the default sentence, the colour the neutral one and there is no logo
     * and no link to an imprint. Sender details and the address of the imprint are those of the area
     * the e-mail is sent from (ANF-KERN-742 (e)).
     *
     * @param \Closure $translate The translation of the core's texts: a text and its values give the
     *                           translated text with the values filled in.
     *
     * @return array{0: MailBranding, 1: array{file: string, name: string, type: string}|null} The look,
     *         and the logo's file, name and type if one is embedded.
     */
    private static function branding(\Closure $translate): array
    {
        try {
            $stored = (new \TuurioId\WordPress\Settings())->read();
        } catch (\RuntimeException) {
            $stored = array();
        }
        $areas = new \TuurioId\WordPress\Areas();
        $area = $areas->currentArea();
        $read = static function (string $name) use ($stored, $area): mixed {
            try {
                return CoreSettings::valueIn($stored, $name, $area);
            } catch (\InvalidArgumentException) {
                return null;
            }
        };
        $name = $read(CoreSettings::MAIL_SITE_NAME);
        $site = is_string($name) && '' !== $name ? $name : wp_specialchars_decode((string) get_bloginfo('name'), \ENT_QUOTES);
        $address = \TuurioId\WordPress\Site::base_url();
        $footer = $read(CoreSettings::MAIL_FOOTER);
        $color = $read(CoreSettings::MAIL_COLOR);
        $logo = self::logo($read(CoreSettings::MAIL_LOGO));
        $imprint = $read(CoreSettings::MAIL_IMPRINT);
        // Only an address of this site's own website is linked (ANF-KERN-616, ANF-KERN-742 (e)): a stored
        // address of another website, for example from an imported file or after a change of the
        // domain, is left out of the e-mail.
        try {
            $imprint = is_string($imprint) && CoreSettings::imprintArea($imprint, iterator_to_array($areas)) === $area ? $imprint : null;
        } catch (\RuntimeException) {
            $imprint = null;
        }
        return array(new MailBranding($site, $address, is_string($footer) && '' !== $footer ? $footer : $translate(UserMessage::MailFooterDefault, array($site, $address)), is_string($color) ? $color : null, null !== $logo, is_string($imprint) ? $imprint : ''), $logo);
    }
    /**
     * Returns the logo's file if the setting names a fitting image of the media library.
     *
     * @param mixed $attachment The setting: the ID of an attachment of the current site.
     *
     * @return array{file: string, name: string, type: string}|null The file, or null for none: no ID,
     *         no attachment, another type than PNG or JPEG, more than 100 KB or no readable file.
     */
    public static function logo(mixed $attachment): ?array
    {
        if (!is_int($attachment) || $attachment < 1 || 'attachment' !== get_post_type($attachment)) {
            return null;
        }
        $type = get_post_mime_type($attachment);
        $file = get_attached_file($attachment);
        if (!in_array($type, array('image/png', 'image/jpeg'), \true) || !is_string($file) || !is_readable($file)) {
            return null;
        }
        $size = filesize($file);
        if (\false === $size || $size > MailBranding::MAX_LOGO_BYTES) {
            return null;
        }
        return array('file' => $file, 'name' => 'logo.' . ('image/png' === $type ? 'png' : 'jpg'), 'type' => $type);
    }
    /**
     * Empties the text part and the attachments of the shared mailer of WordPress after the plugin's
     * e-mail, so that a later e-mail takes nothing over (ANF-WP-105).
     */
    private static function reset_mailer(): void
    {
        global $phpmailer;
        if (is_object($phpmailer) && property_exists($phpmailer, 'AltBody')) {
            // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The property of PHPMailer.
            $phpmailer->AltBody = '';
            if (method_exists($phpmailer, 'clearAttachments')) {
                $phpmailer->clearAttachments();
            }
        }
    }
}
