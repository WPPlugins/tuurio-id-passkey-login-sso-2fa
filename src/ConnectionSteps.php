<?php

/**
 * Steps 3 and 4 of the setup: the access data by hand and the check of the connection.
 *
 * Use case UC-01, steps 4 to 7 on the way by hand, errors F3, F4 and F8. Requirements ANF-KERN-602
 * (the way by hand: the addresses to enter at Tuurio, the access data entered here), ANF-KERN-603
 * (the three lines of the check, connected only once it passed), ANF-KERN-604, ANF-KERN-605 (the
 * fixed hints on Tuurio and the name of the plan), ANF-KERN-135 (1) (the warning about passkeys
 * before the field of the tenant domain), ANF-KERN-431 (the client secret never shown again), ANF-KERN-612,
 * ANF-WP-404 (the own constant when no key qualifies), ANF-WP-405 (3) and ANF-WP-413.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Oidc\Api\ConnectionCheck;
use TuurioId\Core\Settings\Api\Setup;
use TuurioId\Core\Settings\Api\SetupPage;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Admin\ConnectionTab;
use TuurioId\WordPress\Admin\GuidedSetupTexts;
use TuurioId\WordPress\Admin\SettingsTexts;
/**
 * Writes the steps whose forms take over and check the access data.
 *
 * The client secret's field stays empty; while a secret is stored the page says "saved". Without a
 * key that qualifies, the page shows the line for `wp-config.php` with a new random key and cannot be
 * sent, because the core would store nothing. "Check again" appears where checking again can help:
 * when Tuurio did not answer or offered no key, or no result of a check is known.
 */
final class ConnectionSteps
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's SetupPage keep the core's names.
    /**
     * The failures of the check after which checking again can help.
     */
    private const RETRYABLE = array(UserMessage::CheckNoTenant, UserMessage::CheckNoKey);
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Writes step 3, the access data entered by hand, with the addresses to enter at Tuurio.
     *
     * Once the setup is complete the page is opened from the tab of the configuration to enter new access
     * data; its way back then leads there instead of to the choice of the way (UC-01 F8).
     *
     * @param SetupPage $page          What the core says the page shows.
     * @param bool      $from_settings True once the setup is complete.
     */
    public static function access_data(SetupPage $page, bool $from_settings = \false): void
    {
        echo '<h2>' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SetupManualHeading)) . '</h2>';
        echo '<ol><li>' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::SetupManualOpenClients)) . '</li><li>' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SetupManualEnterAddresses)) . '</li><li>' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SetupManualCopyAccessData)) . '</li></ol>';
        if (null !== $page->addresses) {
            \TuurioId\WordPress\AddressList::render($page->addresses);
        }
        $fields = GuidedSetupTexts::manual_client_fields();
        echo '<p>' . esc_html((string) array_shift($fields)) . '</p><ul class="ul-disc">';
        foreach ($fields as $field) {
            echo '<li>' . esc_html($field) . '</li>';
        }
        echo '</ul>';
        if (!$page->secretProtectable) {
            echo '<div class="notice notice-warning inline"><p>' . esc_html(\TuurioId\WordPress\HostTexts::secret_key_hint()) . '</p>';
            echo '<p><code id="tuurio-id-key-line">' . esc_html("define( '" . \TuurioId\WordPress\ClientSecret::KEY_CONSTANT . "', '" . bin2hex(random_bytes(32)) . "' );") . '</code> ';
            \TuurioId\WordPress\AddressList::copy_button('tuurio-id-key-line', 'tuurio-id-key-line');
            echo '</p></div>';
        }
        foreach ($page->domainNotices as $notice) {
            echo '<div class="notice notice-warning inline"><p>' . esc_html(\TuurioId\WordPress\Wording::text($notice)) . '</p></div>';
        }
        \TuurioId\WordPress\SetupForms::open(\TuurioId\WordPress\SetupForms::ACCESS_DATA, $page);
        echo '<table class="form-table" role="presentation"><tbody>';
        if ($page->tenantFixed) {
            self::fixed_tenant_domain($page);
        } else {
            self::tenant_domain_field($page);
        }
        self::text_field($page, Setup::CLIENT_ID_FIELD, \TuurioId\WordPress\Wording::text(UserMessage::FieldClientId), $page->clientId ?? '', '');
        self::secret_field($page);
        echo '</tbody></table>';
        echo '<p class="tuurio-id-actions"><a class="button" href="' . esc_url($from_settings ? ConnectionTab::renewal_page() : \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, \TuurioId\WordPress\SetupScreen::STEP_WAY)) . '">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SetupBack)) . '</a> ';
        echo '<button type="submit" class="button button-primary"' . ($page->secretProtectable ? '' : ' disabled') . '>' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SaveAndCheck)) . '</button></p>';
        echo '</form>';
    }
    /**
     * Writes step 4, the three lines of the check with their results.
     *
     * Once the setup is complete, new access data entered from the settings are checked here as well;
     * the way on then leads back to the tab of the configuration, not to the next step of the setup
     * (UC-01 F8).
     *
     * @param SetupPage $page          What the core says the page shows.
     * @param bool      $from_settings True once the setup is complete.
     */
    public static function check(SetupPage $page, bool $from_settings = \false): void
    {
        echo '<h2>' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::CheckHeading)) . '</h2>';
        $check = $page->check;
        echo '<ul class="tuurio-id-check-lines">';
        foreach (ConnectionCheck::success()->lines() as $index => $line) {
            $result = null === $check ? null : $check->lines()[$index][1];
            list($icon, $status) = match ($result) {
                \true => array('dashicons-yes', UserMessage::StatusOk),
                \false => array('dashicons-no', UserMessage::StatusError),
                null => array('dashicons-minus', UserMessage::StatusNotChecked),
            };
            echo '<li><span class="dashicons ' . esc_attr($icon) . '" aria-hidden="true"></span> <strong>' . esc_html(\TuurioId\WordPress\Texts::text($status)) . '</strong> · ' . esc_html(\TuurioId\WordPress\Wording::text($line[0])) . '</li>';
        }
        echo '</ul>';
        $failure = null === $check ? null : $check->failure;
        if (null !== $failure) {
            echo '<div class="notice notice-error inline" role="alert"><p>' . esc_html(\TuurioId\WordPress\Wording::text($failure)) . '</p></div>';
        }
        $passed = null !== $check && $check->passed();
        if (null !== $check) {
            if (null !== $page->planName) {
                echo '<p>' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SetupHintPlanName)) . ': <strong>' . esc_html($page->planName) . '</strong></p>';
            }
            foreach ($page->hints as $hint) {
                echo '<p class="description">' . esc_html(\TuurioId\WordPress\Wording::text($hint)) . '</p>';
            }
        }
        if ($passed) {
            if (!in_array(UserMessage::CheckRegistrationHint, $page->hints, \true)) {
                echo '<p>' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::CheckRegistrationHint)) . '</p>';
            }
            echo '<div class="notice notice-info inline"><p>' . esc_html(\TuurioId\WordPress\HostTexts::cron_recommendation()) . '</p></div>';
        }
        $again = !$passed && (null === $failure || in_array($failure, self::RETRYABLE, \true));
        if ($again) {
            \TuurioId\WordPress\SetupForms::open(\TuurioId\WordPress\SetupForms::CHECK, $page);
        }
        echo '<p class="tuurio-id-actions"><a class="button" href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, \TuurioId\WordPress\SetupScreen::STEP_MANUAL)) . '">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SetupBack)) . '</a> ';
        if ($passed) {
            echo '<a class="button button-primary" href="' . esc_url($from_settings ? ConnectionTab::renewal_page() : \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP, \TuurioId\WordPress\SetupScreen::STEP_OWN_ACCOUNT)) . '">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SetupContinue)) . '</a>';
        } elseif ($again) {
            echo '<button type="submit" class="button button-primary">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::CheckAgain)) . '</button>';
        }
        echo '</p>';
        if ($again) {
            echo '</form>';
        }
    }
    /**
     * Writes a text field of the access data in a row of the form table.
     *
     * @param SetupPage $page  What the core says the page shows.
     * @param string    $name  The field's name in the core's form.
     * @param string    $label The label.
     * @param string    $value The value to show.
     * @param string    $help  A sentence below the field, or an empty string.
     */
    private static function text_field(SetupPage $page, string $name, string $label, string $value, string $help): void
    {
        $error = $page->fieldErrors[$name] ?? null;
        echo '<tr><th scope="row"><label for="' . esc_attr($name) . '">' . esc_html($label) . '</label></th><td>';
        echo '<input type="text" class="regular-text" id="' . esc_attr($name) . '" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" autocomplete="off" spellcheck="false"' . (null === $error ? '' : ' aria-invalid="true"') . (null === $error && '' === $help ? '' : ' aria-describedby="' . esc_attr(\TuurioId\WordPress\FieldMarkup::described_ids($name, $error, '' !== $help)) . '"') . '>';
        \TuurioId\WordPress\FieldMarkup::error($name, $error);
        if ('' !== $help) {
            echo '<p class="description" id="' . esc_attr($name . '-help') . '">' . esc_html($help) . '</p>';
        }
        echo '</td></tr>';
    }
    /**
     * Writes the field of the tenant domain: `https://` in front of it, an example inside it.
     *
     * Use case UC-01, step 4 and error F3 (ANF-KERN-602 (17)): the field asks for the domain without
     * `https://` and shows the value in the core's one spelling ({@see Setup::tenantEntry()}). The
     * page's script brings the entry into that spelling while it is typed and shows the sentence of
     * `data-tuurio-id-tenant-domain` in the element `…-format` as soon as a character does not belong
     * to a domain; it deletes no such character. Where it can name the character it shows the sentence
     * of `data-tuurio-id-tenant-character` instead, for an underscore the one of
     * `data-tuurio-id-tenant-underscore`, which says that this may be the name of the client. The field
     * shows one message at a time: the script hides the message the server wrote as soon as it shows
     * its own or the entry changes. Without the script the field is a plain field, and the core checks
     * the entry all the same.
     *
     * @param SetupPage $page What the core says the page shows.
     */
    private static function tenant_domain_field(SetupPage $page): void
    {
        $name = Setup::TENANT_DOMAIN_FIELD;
        $error = $page->fieldErrors[$name] ?? null;
        $ids = array_merge(null === $error ? array() : array($name . '-error'), array($name . '-format', $name . '-help'));
        echo '<tr><th scope="row"><label for="' . esc_attr($name) . '">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::FieldTenantDomain)) . '</label></th><td>';
        echo '<span class="tuurio-id-prefixed"><span class="tuurio-id-prefix">https://</span>';
        echo '<input type="text" class="regular-text" id="' . esc_attr($name) . '" name="' . esc_attr($name) . '" value="' . esc_attr(Setup::tenantEntry($page->tenantDomain ?? '')) . '" placeholder="' . esc_attr(\TuurioId\WordPress\Texts::text(UserMessage::FieldTenantDomainExample)) . '" autocomplete="off" autocapitalize="none" spellcheck="false" data-tuurio-id-tenant-domain="' . esc_attr(\TuurioId\WordPress\Texts::text(UserMessage::CheckTenantFormat)) . '" data-tuurio-id-tenant-character="' . esc_attr(SettingsTexts::tenant_domain_character()) . '" data-tuurio-id-tenant-underscore="' . esc_attr(SettingsTexts::tenant_domain_underscore()) . '"' . (null === $error ? '' : ' aria-invalid="true"') . ' aria-describedby="' . esc_attr(implode(' ', $ids)) . '"></span>';
        \TuurioId\WordPress\FieldMarkup::error($name, $error);
        echo '<p class="tuurio-id-field-error" id="' . esc_attr($name . '-format') . '" role="status" hidden></p>';
        echo '<p class="description" id="' . esc_attr($name . '-help') . '">' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::FieldTenantDomainHelp)) . '</p>';
        echo '</td></tr>';
    }
    /**
     * Writes the tenant domain of a website that was connected once: as text, without a field.
     *
     * Use case UC-01, error F8 (ANF-KERN-602): the form does not send the tenant domain, and the core
     * takes the stored one. A refusal of the core for this field is still shown here.
     *
     * @param SetupPage $page What the core says the page shows.
     */
    private static function fixed_tenant_domain(SetupPage $page): void
    {
        $name = Setup::TENANT_DOMAIN_FIELD;
        $error = $page->fieldErrors[$name] ?? null;
        echo '<tr><th scope="row">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::FieldTenantDomain)) . '</th><td>';
        echo '<code id="' . esc_attr($name) . '">' . esc_html($page->tenantDomain ?? '') . '</code>';
        \TuurioId\WordPress\FieldMarkup::error($name, $error);
        echo '</td></tr>';
    }
    /**
     * Writes the field of the client secret: always empty, with "saved" while one is stored.
     *
     * @param SetupPage $page What the core says the page shows.
     */
    private static function secret_field(SetupPage $page): void
    {
        $name = Setup::CLIENT_SECRET_FIELD;
        $error = $page->fieldErrors[$name] ?? null;
        echo '<tr><th scope="row"><label for="' . esc_attr($name) . '">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::FieldClientSecret)) . '</label></th><td>';
        echo '<input type="password" class="regular-text" id="' . esc_attr($name) . '" name="' . esc_attr($name) . '" value="" autocomplete="new-password" spellcheck="false"' . (null === $error ? '' : ' aria-invalid="true"') . ' aria-describedby="' . esc_attr(\TuurioId\WordPress\FieldMarkup::described_ids($name, $error, \true)) . '">';
        \TuurioId\WordPress\FieldMarkup::error($name, $error);
        if ($page->secretStored) {
            echo '<p><strong>' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::SecretSaved)) . '</strong></p>';
        }
        echo '<p class="description" id="' . esc_attr($name . '-help') . '">' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::FieldClientSecretHelp)) . '</p>';
        echo '</td></tr>';
    }
    // phpcs:enable
}
