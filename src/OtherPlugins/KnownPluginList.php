<?php

/**
 * The data of the known plugins: one entry per plugin, read from the plugin's own code.
 *
 * Use case UC-03, step 2. Requirements ANF-WP-211 (per known plugin what it influences, whether the
 * combination is tested, what to do), ANF-WP-215 (every entry in the same form, with its fixed rule)
 * and ANF-WP-216 (the approved versions come with the plugin). The lookups on the entries are in
 * {@see KnownPlugins}; this file holds the list only, so that a new entry changes data, not code.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
/**
 * Holds the entries of the known plugins by slug, in the form {@see KnownPlugins::PLUGINS} describes.
 *
 * The comment above each entry names its source: a path relative to
 * `https://plugins.svn.wordpress.org/<folder>/tags/<version>/` (the version is the stable tag
 * checked), or the vendor's official repository where the plugin is not on wordpress.org.
 */
final class KnownPluginList
{
    /**
     * The known plugins by slug; the meaning of each key is described at {@see KnownPlugins::PLUGINS}.
     *
     * @var array<string, array{name: string, files: list<string>, category: string, flags: list<string>, tested: bool, kinds: list<string>, switches: array<string, string>, approved: string|null, testing?: array{version: string, as_of: string}, rule: string, read: string, standard: bool, oldest: string|null, identifiers: list<string>}>
     */
    public const PLUGINS = array(
        // Source: woocommerce/woocommerce.php:3 and 6 (header) and :54 (`WC()`) of 11.2.1 in the test
        // installation. The approved version is the one the tests run with (ANF-WP-216); the oldest
        // supported one is the previous major version (ANF-WP-415, OP-WP-05). Its sign-in and
        // registration forms, password reset, keys of its REST API and the declaration for its order
        // storage are developments of its own in this building block (ANF-WP-501 to 510).
        'woocommerce' => array('name' => 'WooCommerce', 'files' => array('woocommerce/woocommerce.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_SIGN_IN, 'flags' => array(), 'tested' => \true, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_OWN_REGISTRATION), 'switches' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_OWN_REGISTRATION => 'options woocommerce_enable_myaccount_registration, woocommerce_enable_signup_and_login_from_checkout'), 'approved' => '11.2', 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_REGISTRATION, 'read' => '11.2.1', 'standard' => \false, 'oldest' => '11.1', 'identifiers' => array('woocommerce_', 'wc_', 'WC_', '\WooCommerce')),
        // Source: dokan-lite/dokan.php (header: name Dokan, version 5.3.4) and :90 (`dokan()`) in the test
        // installation. Dokan hands its vendor form to the registration of WooCommerce, so it belongs to
        // WooCommerce's family ({@see Families}); no combination is tested in operation yet.
        'dokan' => array('name' => 'Dokan', 'files' => array('dokan-lite/dokan.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_SIGN_IN, 'flags' => array(), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_OWN_REGISTRATION), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_REGISTRATION, 'read' => '5.3.4', 'standard' => \false, 'oldest' => null, 'identifiers' => array('dokan_', 'WeDevs_Dokan')),
        // Source: buddypress/bp-loader.php (header: name BuddyPress, version 14.5.4) and :48
        // (`buddypress()`) in the test installation. It takes the registration of WordPress over; its form
        // is a development of its own ({@see BuddyPressRegistration}); no combination is tested in
        // operation yet.
        'buddypress' => array('name' => 'BuddyPress', 'files' => array('buddypress/bp-loader.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_SIGN_IN, 'flags' => array(), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_OWN_REGISTRATION), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_REGISTRATION, 'read' => '14.5.4', 'standard' => \false, 'oldest' => null, 'identifiers' => array('bp_', 'BP_')),
        // Source: wps-hide-login.php:3 (header), 1.9.19.
        'wps-hide-login' => array('name' => 'WPS Hide Login', 'files' => array('wps-hide-login/wps-hide-login.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_LOGIN_ADDRESS, 'flags' => array(), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_LOGIN_ADDRESS), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_NONE, 'read' => '1.9.19', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: wp-security.php:4 (header), 5.5.1.
        'all-in-one-wp-security' => array('name' => 'All-In-One Security (AIOS)', 'files' => array('all-in-one-wp-security-and-firewall/wp-security.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_LOGIN_ADDRESS, 'flags' => array(), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_LOGIN_ADDRESS), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_NONE, 'read' => '5.5.1', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: index.php:3 (header), 3.3.8.
        'translatepress' => array('name' => 'TranslatePress', 'files' => array('translatepress-multilingual/index.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_LANGUAGE, 'flags' => array(), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_LOGIN_ADDRESS), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_NONE, 'read' => '3.3.8', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: not on wordpress.org in a current version; the vendor's own plugin WooCommerce Multilingual
        // names the file: woocommerce-multilingual/tags/5.6.3/inc/class-wcml-dependencies.php:40.
        'wpml' => array('name' => 'WPML', 'files' => array('sitepress-multilingual-cms/sitepress.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_LANGUAGE, 'flags' => array(), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_LOGIN_ADDRESS), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_NONE, 'read' => '5.6.3', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: polylang.php:10 (header), 3.9.1.
        'polylang' => array('name' => 'Polylang', 'files' => array('polylang/polylang.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_LANGUAGE, 'flags' => array(), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_LOGIN_ADDRESS), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_NONE, 'read' => '3.9.1', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: litespeed-cache.php:3 (header), 7.9.2.
        'litespeed-cache' => array('name' => 'LiteSpeed Cache', 'files' => array('litespeed-cache/litespeed-cache.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_CACHE, 'flags' => array(), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_CACHE), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_NONE, 'read' => '7.9.2', 'standard' => \true, 'oldest' => null, 'identifiers' => array('litespeed_')),
        // Source: not on wordpress.org; github.com/wp-media/wp-rocket, tag v3.24, wp-rocket.php:3 (header).
        'wp-rocket' => array('name' => 'WP Rocket', 'files' => array('wp-rocket/wp-rocket.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_CACHE, 'flags' => array(), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_CACHE), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_NONE, 'read' => '3.24', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: w3-total-cache.php:3 (header), 2.11.0.
        'w3-total-cache' => array('name' => 'W3 Total Cache', 'files' => array('w3-total-cache/w3-total-cache.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_CACHE, 'flags' => array(), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_CACHE), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_NONE, 'read' => '2.11.0', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: cloudflare.php:4 (header), 4.14.5.
        'cloudflare' => array('name' => 'Cloudflare', 'files' => array('cloudflare/cloudflare.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_CACHE, 'flags' => array(), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_CACHE), 'switches' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_CACHE => 'option automatic_platform_optimization'), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_HINT, 'read' => '4.14.5', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: wordfence/tags/9.0.2/wordfence.php:3 and
        // wordfence-login-security/tags/1.1.18/wordfence-login-security.php:3 (headers).
        'wordfence' => array('name' => 'Wordfence', 'files' => array('wordfence/wordfence.php', 'wordfence-login-security/wordfence-login-security.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_SIGN_IN, 'flags' => array(), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN, \TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SECOND_STEP), 'switches' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SECOND_STEP => 'table wfls_settings, row enable-2fa'), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_LOCK, 'read' => '9.1.0', 'standard' => \true, 'oldest' => null, 'identifiers' => array('wfls_')),
        // Source: sg-security.php:10 and 13 (header), 1.7.0. Its second step depends on a setting
        // ({@see self::security_optimizer_two_factor_on()}).
        'security-optimizer' => array('name' => 'Security Optimizer', 'files' => array('sg-security/sg-security.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_SIGN_IN, 'flags' => array(), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN, \TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SECOND_STEP), 'switches' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SECOND_STEP => 'option sg_security_sg2fa'), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_LOCK, 'read' => '1.7.0', 'standard' => \true, 'oldest' => null, 'identifiers' => array('sg_security_')),
        // Source: two-factor.php:11 (header), 0.17.0. Its second step hangs on `wp_login`
        // (class-two-factor-core.php:143) and has no switch for the whole website.
        'two-factor' => array('name' => 'Two Factor', 'files' => array('two-factor/two-factor.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_SIGN_IN, 'flags' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::SECOND_STEP), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN, \TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SECOND_STEP), 'switches' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SECOND_STEP => ''), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_LOCK, 'read' => '0.17.0', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: wp-2fa.php:9 (header), 4.2.1; the premium file is named by the free one, wp-2fa.php:335.
        // Its second step hangs on `wp_login` (includes/classes/class-wp2fa.php:407 of 4.3.0); no switch
        // for the whole website was found.
        'wp-2fa' => array('name' => 'WP 2FA', 'files' => array('wp-2fa/wp-2fa.php', 'wp-2fa-premium/wp-2fa.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_SIGN_IN, 'flags' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::SECOND_STEP), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN, \TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SECOND_STEP), 'switches' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SECOND_STEP => ''), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_LOCK, 'read' => '4.3.0', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: rlrsssl-really-simple-ssl.php:3 (header), 9.8.4; the Pro files are named by the free one,
        // deactivate-alternate.php:107-112.
        'really-simple-security' => array('name' => 'Really Simple Security', 'files' => array('really-simple-ssl/rlrsssl-really-simple-ssl.php', 'really-simple-ssl-pro/really-simple-ssl-pro.php', 'really-simple-ssl-pro-multisite/really-simple-ssl-pro-multisite.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_SIGN_IN, 'flags' => array(), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN, \TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SECOND_STEP), 'switches' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SECOND_STEP => 'option rsssl_options, key login_protection_enabled'), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_LOCK, 'read' => '9.8.4', 'standard' => \true, 'oldest' => null, 'identifiers' => array('rsssl_')),
        // Source: simple-cloudflare-turnstile.php:3 (header), 1.44.5.
        'cloudflare-turnstile' => array('name' => 'Simple Cloudflare Turnstile', 'files' => array('simple-cloudflare-turnstile/simple-cloudflare-turnstile.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_SIGN_IN, 'flags' => array(), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_NONE, 'read' => '1.44.5', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: advanced-google-recaptcha/tags/5.42/advanced-google-recaptcha.php:3,
        // login-recaptcha/tags/1.8.1/login-nocaptcha.php:3, google-captcha/tags/2.0/google-captcha.php:3
        // (headers).
        'recaptcha' => array('name' => 'reCAPTCHA', 'files' => array('advanced-google-recaptcha/advanced-google-recaptcha.php', 'login-recaptcha/login-nocaptcha.php', 'google-captcha/google-captcha.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_SIGN_IN, 'flags' => array(), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_NONE, 'read' => '5.42', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: ninjafirewall.php:3 (header), 4.9.2; the header rewriting lib/firewall.php:1315-1468. Its
        // constant NFW_ENGINE_VERSION is defined by the main file itself (ninjafirewall.php:14), not by the
        // firewall ahead of WordPress, so it says nothing the main file does not.
        'ninjafirewall' => array('name' => 'NinjaFirewall', 'files' => array('ninjafirewall/ninjafirewall.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_SECURITY_HEADERS, 'flags' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::OVERWRITES_HEADERS), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_HEADERS), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_HINT, 'read' => '4.9.2', 'standard' => \true, 'oldest' => null, 'identifiers' => array('NFW_')),
        // Source: loggedin.php:20 (header), 3.3.1.
        'loggedin' => array('name' => 'Loggedin – Limit Active Logins', 'files' => array('loggedin/loggedin.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_SESSIONS, 'flags' => array(), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SESSIONS), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_NONE, 'read' => '3.3.1', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: not on wordpress.org; github.com/buddyboss/buddyboss-platform, branch release, version
        // 3.7.0: bp-loader.php:3 (header), src/bp-core/bp-core-actions.php:635 (folder and file).
        'buddyboss' => array('name' => 'BuddyBoss Platform', 'files' => array('buddyboss-platform/bp-loader.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_SIGN_IN_WAY_PAST, 'flags' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::SIGN_IN_WAY_PAST), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN_WAY_PAST), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_HINT, 'read' => '3.7.0', 'standard' => \false, 'oldest' => null, 'identifiers' => array('bb_')),
        // Source: user-switching.php:11 (header), 1.12.2.
        'user-switching' => array('name' => 'User Switching', 'files' => array('user-switching/user-switching.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_SIGN_IN_WAY_PAST, 'flags' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::SIGN_IN_WAY_PAST), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN_WAY_PAST), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_HINT, 'read' => '1.12.2', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: plugin.php:3 (header), 2.8.1.
        'magic-login' => array('name' => 'Magic Login', 'files' => array('magic-login/plugin.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_SIGN_IN_WAY_PAST, 'flags' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::SIGN_IN_WAY_PAST, \TuurioId\WordPress\OtherPlugins\KnownPlugins::OWN_LOGIN_FORM), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN_WAY_PAST, \TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_HINT, 'read' => '2.8.1', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: passwordless_login.php:3 (header), 1.1.4.
        'passwordless-login' => array('name' => 'Passwordless Login', 'files' => array('passwordless-login/passwordless_login.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_SIGN_IN_WAY_PAST, 'flags' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::SIGN_IN_WAY_PAST, \TuurioId\WordPress\OtherPlugins\KnownPlugins::OWN_LOGIN_FORM), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN_WAY_PAST, \TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_HINT, 'read' => '1.1.4', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: temporary-login-without-password.php:3 (header), 1.9.10.
        'temporary-login-without-password' => array('name' => 'Temporary Login Without Password', 'files' => array('temporary-login-without-password/temporary-login-without-password.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_SIGN_IN_WAY_PAST, 'flags' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::SIGN_IN_WAY_PAST), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN_WAY_PAST), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_HINT, 'read' => '1.9.10', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: ultimate-member.php:3 (header), 2.14.1.
        'ultimate-member' => array('name' => 'Ultimate Member', 'files' => array('ultimate-member/ultimate-member.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_SIGN_IN, 'flags' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::OWN_LOGIN_FORM), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_HINT, 'read' => '2.14.1', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: theme-my-login/trunk/theme-my-login.php:10 (header), 7.3.1 (its stable tag is trunk).
        'theme-my-login' => array('name' => 'Theme My Login', 'files' => array('theme-my-login/theme-my-login.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_SIGN_IN, 'flags' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::OWN_LOGIN_FORM), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_HINT, 'read' => '7.3.1', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: nextend-facebook-connect.php:3 (header), 3.1.26.
        'nextend-social-login' => array('name' => 'Nextend Social Login', 'files' => array('nextend-facebook-connect/nextend-facebook-connect.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_OTHER_SERVICE, 'flags' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::SIGN_IN_WAY_PAST), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN, \TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN_WAY_PAST), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_HINT, 'read' => '3.1.26', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: openid-connect-generic.php:16 (header), 3.11.3.
        'openid-connect-generic' => array('name' => 'OpenID Connect Generic Client', 'files' => array('daggerhart-openid-connect-generic/openid-connect-generic.php'), 'category' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::CATEGORY_OTHER_SERVICE, 'flags' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::SIGN_IN_WAY_PAST), 'tested' => \false, 'kinds' => array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN, \TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN_WAY_PAST), 'switches' => array(), 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_HINT, 'read' => '3.11.3', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
    );
    /**
     * Prevents instances; the class holds data only.
     */
    private function __construct()
    {
    }
}
