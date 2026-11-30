<?php

/**
 * The list of plugins known to influence the sign-in through Tuurio.
 *
 * Use case UC-03, step 2. Requirements ANF-WP-211 (per known plugin what it influences, whether the
 * combination is tested, what to do; the list kept and tested with every version), ANF-WP-207 (sign-in
 * ways past `authenticate`), ANF-WP-204 (login forms of their own that cannot be made two-step),
 * ANF-WP-210 (3) (plugins that cannot cope with a sign-in through another service), ANF-WP-202 (a cache
 * that ignores `Cache-Control`) and ANF-WP-402 (2) (a firewall that overwrites security headers).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\WordPress\Database;
use TuurioId\WordPress\HostDiagnosisTexts;
use TuurioId\WordPress\Plugin;
/**
 * Holds the known plugins with their main files, category, properties and test state.
 *
 * How the list is kept: every release checks each entry against the plugin's current version on
 * wordpress.org or its vendor (main file, properties) and sets `tested` to true only for a
 * combination a test of the release proves with the real plugin installed; a plugin found in the
 * field that influences the sign-in gets an entry with its texts in {@see HostDiagnosisTexts}
 * (keys `plugin.<slug>` and `plugin_next.<slug>`). A plugin is detected by its main file in the list
 * of active plugins of the site or the network.
 *
 * Every main file, option and key used here is taken from the plugin's own code. The comment above
 * each entry names its source: a path relative to
 * `https://plugins.svn.wordpress.org/<folder>/tags/<version>/` (the version is the stable tag
 * checked), or the vendor's official repository where the plugin is not on wordpress.org. Files of
 * paid editions are listed only where the vendor's public code names them; a paid edition in another
 * folder is named as an unknown plugin if it hangs on a sign-in hook ({@see \TuurioId\WordPress\Checks\PluginsCheck}).
 */
final class KnownPlugins
{
    /**
     * Category: sign-in and second factor, CAPTCHA and lockouts on the login form.
     */
    public const CATEGORY_SIGN_IN = 'sign-in';
    /**
     * Category: the address of the login page and blocked paths.
     */
    public const CATEGORY_LOGIN_ADDRESS = 'login-address';
    /**
     * Category: ways to sign in past `authenticate` (ANF-WP-207).
     */
    public const CATEGORY_SIGN_IN_WAY_PAST = 'sign-in-way-past';
    /**
     * Category: sessions and cookies.
     */
    public const CATEGORY_SESSIONS = 'sessions';
    /**
     * Category: security headers.
     */
    public const CATEGORY_SECURITY_HEADERS = 'security-headers';
    /**
     * Category: caches.
     */
    public const CATEGORY_CACHE = 'cache';
    /**
     * Category: language prefixes in the addresses.
     */
    public const CATEGORY_LANGUAGE = 'language';
    /**
     * Category: other sign-in services.
     */
    public const CATEGORY_OTHER_SERVICE = 'other-sign-in-service';
    /**
     * Property: offers a way to sign in that does not go through `authenticate` (ANF-WP-207).
     */
    public const SIGN_IN_WAY_PAST = 'sign-in-way-past';
    /**
     * Property: has a login form of its own the plugin cannot make two-step (ANF-WP-204).
     */
    public const OWN_LOGIN_FORM = 'own-login-form';
    /**
     * Property: cannot cope with a sign-in through another service (ANF-WP-210 (3)).
     */
    public const FOREIGN_SIGN_IN_CONFLICT = 'foreign-sign-in-conflict';
    /**
     * Property: caches pages past the `Cache-Control` header (ANF-WP-202).
     */
    public const IGNORES_CACHE_CONTROL = 'ignores-cache-control';
    /**
     * Property: overwrites the security headers the plugin sets (ANF-WP-402 (2)).
     */
    public const OVERWRITES_HEADERS = 'overwrites-headers';
    /**
     * Property: has a second step of its own switched on that hangs on the signal of a completed
     * sign-in, so that people who sign in through the sign-in service are asked for it as well
     * (ANF-WP-210).
     *
     * A plugin gets it in one of two ways: in its entry of {@see self::PLUGINS}, if it has no switch
     * for the whole website and its second step is on whenever it is active, or through
     * {@see self::flags()}, if a setting of the plugin switches the step. A further plugin is added the
     * same way, with the place in its source that proves it.
     */
    public const SECOND_STEP = 'second-step';
    /**
     * Property: has a second step of its own switched on that hangs on the password check of
     * WordPress. A sign-in through the sign-in service does not pass that check (ANF-WP-203), so the
     * step is not asked for such a sign-in, although the operator switched it on (ANF-WP-210).
     */
    public const SECOND_STEP_NOT_ASKED = 'second-step-not-asked';
    /**
     * Kind: takes part in the sign-in of WordPress (login form, CAPTCHA, lockouts, another service).
     */
    public const KIND_SIGN_IN = 'sign-in';
    /**
     * Kind: a second step of its own.
     */
    public const KIND_SECOND_STEP = 'second-step';
    /**
     * Kind: passkeys of its own.
     */
    public const KIND_OWN_PASSKEYS = 'own-passkeys';
    /**
     * Kind: a registration of its own.
     */
    public const KIND_OWN_REGISTRATION = 'own-registration';
    /**
     * Kind: a way to sign in past the sign-in of WordPress.
     */
    public const KIND_SIGN_IN_WAY_PAST = 'sign-in-way-past';
    /**
     * Kind: remote maintenance, which works through an account of the website.
     */
    public const KIND_REMOTE_MAINTENANCE = 'remote-maintenance';
    /**
     * Kind: changes the address of the login page or the addresses of the website's pages.
     */
    public const KIND_LOGIN_ADDRESS = 'login-address';
    /**
     * Kind: changes sessions or cookies.
     */
    public const KIND_SESSIONS = 'sessions';
    /**
     * Kind: changes response headers.
     */
    public const KIND_HEADERS = 'headers';
    /**
     * Kind: caches pages.
     */
    public const KIND_CACHE = 'cache';
    /**
     * Kind: deletes or locks accounts.
     */
    public const KIND_LOCKS_ACCOUNTS = 'locks-accounts';
    /**
     * Every kind an entry may name (ANF-WP-215).
     */
    public const KINDS = array(self::KIND_SIGN_IN, self::KIND_SECOND_STEP, self::KIND_OWN_PASSKEYS, self::KIND_OWN_REGISTRATION, self::KIND_SIGN_IN_WAY_PAST, self::KIND_REMOTE_MAINTENANCE, self::KIND_LOGIN_ADDRESS, self::KIND_SESSIONS, self::KIND_HEADERS, self::KIND_CACHE, self::KIND_LOCKS_ACCOUNTS);
    /**
     * Fixed rule: none; the plugin is named, and an administrator decides (ANF-WP-217).
     */
    public const RULE_NONE = 'none';
    /**
     * Fixed rule: a hint in the diagnosis with what to do.
     */
    public const RULE_HINT = 'hint';
    /**
     * Fixed rule: its second step locks the sign-in through the sign-in service (ANF-WP-210).
     */
    public const RULE_LOCK = 'lock';
    /**
     * Fixed rule: its registration is taken over (ANF-WP-511).
     */
    public const RULE_REGISTRATION = 'registration';
    /**
     * Every fixed rule an entry may name (ANF-WP-215).
     */
    public const RULES = array(self::RULE_NONE, self::RULE_HINT, self::RULE_LOCK, self::RULE_REGISTRATION);
    /**
     * The known plugins by slug.
     *
     * Every entry has the same form (ANF-WP-215). `files` are main files as WordPress lists them in the
     * option `active_plugins`, the plugin's identifier; `category` groups it in the diagnosis; `flags`
     * are properties that hold whenever the plugin is active (properties that depend on its settings
     * come from {@see self::flags()}); `tested` is true only where a test of this version proves the
     * combination. `kinds` are the ways it takes hold of the sign-in, one or more of the `KIND_`
     * constants; `switches` name, per kind, the switch of the website that turns it on (an empty text:
     * the plugin has no such switch, so it counts as on while it is active); `approved` is the highest
     * version the combination is tested with in operation, or null while there is none (ANF-WP-216);
     * `rule` is its fixed rule, one of the `RULE_` constants; `read` is the version whose source the
     * entry was read from, the state of its check while `approved` is null; `standard` says whether
     * the standard ways of WordPress are enough for it, false for a plugin that needs a development of
     * its own in this building block; `oldest` is the oldest version the diagnosis supports without a
     * warning, or null where the entry names none (ANF-WP-415); `identifiers` are the beginnings of the
     * plugin's hooks, functions, classes, options and tables, the marks in code the check of the
     * building block's boundary searches for (ANF-WP-215, ANF-KERN-728), empty where none was read.
     *
     * No plugin is left out of the detection, the comparison of versions and the decision of an
     * administrator (ANF-WP-215): a plugin is treated in a special way only through its fixed rule
     * and the development of its own that hangs on its entry.
     *
     * @var array<string, array{name: string, files: list<string>, category: string, flags: list<string>, tested: bool, kinds: list<string>, switches: array<string, string>, approved: string|null, rule: string, read: string, standard: bool, oldest: string|null, identifiers: list<string>}>
     */
    public const PLUGINS = array(
        // Source: woocommerce/woocommerce.php:3 and 6 (header) and :54 (`WC()`) of 11.2.1 in the test
        // installation. The approved version is the one the tests run with (ANF-WP-216); the oldest
        // supported one is the previous major version (ANF-WP-415, OP-WP-05). Its sign-in and
        // registration forms, password reset, keys of its REST API and the declaration for its order
        // storage are developments of its own in this building block (ANF-WP-501 to 510).
        'woocommerce' => array('name' => 'WooCommerce', 'files' => array('woocommerce/woocommerce.php'), 'category' => self::CATEGORY_SIGN_IN, 'flags' => array(), 'tested' => \true, 'kinds' => array(self::KIND_OWN_REGISTRATION), 'switches' => array(self::KIND_OWN_REGISTRATION => 'options woocommerce_enable_myaccount_registration, woocommerce_enable_signup_and_login_from_checkout'), 'approved' => '11.2', 'rule' => self::RULE_REGISTRATION, 'read' => '11.2.1', 'standard' => \false, 'oldest' => '11.1', 'identifiers' => array('woocommerce_', 'wc_', 'WC_', '\WooCommerce')),
        // Source: dokan-lite/dokan.php (header: name Dokan, version 5.3.4) and :90 (`dokan()`) in the test
        // installation. Dokan hands its vendor form to the registration of WooCommerce, so it belongs to
        // WooCommerce's family ({@see Families}); no combination is tested in operation yet.
        'dokan' => array('name' => 'Dokan', 'files' => array('dokan-lite/dokan.php'), 'category' => self::CATEGORY_SIGN_IN, 'flags' => array(), 'tested' => \false, 'kinds' => array(self::KIND_OWN_REGISTRATION), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_REGISTRATION, 'read' => '5.3.4', 'standard' => \false, 'oldest' => null, 'identifiers' => array('dokan_', 'WeDevs_Dokan')),
        // Source: buddypress/bp-loader.php (header: name BuddyPress, version 14.5.4) and :48
        // (`buddypress()`) in the test installation. It takes the registration of WordPress over; its form
        // is a development of its own ({@see BuddyPressRegistration}); no combination is tested in
        // operation yet.
        'buddypress' => array('name' => 'BuddyPress', 'files' => array('buddypress/bp-loader.php'), 'category' => self::CATEGORY_SIGN_IN, 'flags' => array(), 'tested' => \false, 'kinds' => array(self::KIND_OWN_REGISTRATION), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_REGISTRATION, 'read' => '14.5.4', 'standard' => \false, 'oldest' => null, 'identifiers' => array('bp_', 'BP_')),
        // Source: wps-hide-login.php:3 (header), 1.9.19.
        'wps-hide-login' => array('name' => 'WPS Hide Login', 'files' => array('wps-hide-login/wps-hide-login.php'), 'category' => self::CATEGORY_LOGIN_ADDRESS, 'flags' => array(), 'tested' => \false, 'kinds' => array(self::KIND_LOGIN_ADDRESS), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_NONE, 'read' => '1.9.19', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: wp-security.php:4 (header), 5.5.1.
        'all-in-one-wp-security' => array('name' => 'All-In-One Security (AIOS)', 'files' => array('all-in-one-wp-security-and-firewall/wp-security.php'), 'category' => self::CATEGORY_LOGIN_ADDRESS, 'flags' => array(), 'tested' => \false, 'kinds' => array(self::KIND_LOGIN_ADDRESS), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_NONE, 'read' => '5.5.1', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: index.php:3 (header), 3.3.8.
        'translatepress' => array('name' => 'TranslatePress', 'files' => array('translatepress-multilingual/index.php'), 'category' => self::CATEGORY_LANGUAGE, 'flags' => array(), 'tested' => \false, 'kinds' => array(self::KIND_LOGIN_ADDRESS), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_NONE, 'read' => '3.3.8', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: not on wordpress.org in a current version; the vendor's own plugin WooCommerce Multilingual
        // names the file: woocommerce-multilingual/tags/5.6.3/inc/class-wcml-dependencies.php:40.
        'wpml' => array('name' => 'WPML', 'files' => array('sitepress-multilingual-cms/sitepress.php'), 'category' => self::CATEGORY_LANGUAGE, 'flags' => array(), 'tested' => \false, 'kinds' => array(self::KIND_LOGIN_ADDRESS), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_NONE, 'read' => '5.6.3', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: polylang.php:10 (header), 3.9.1.
        'polylang' => array('name' => 'Polylang', 'files' => array('polylang/polylang.php'), 'category' => self::CATEGORY_LANGUAGE, 'flags' => array(), 'tested' => \false, 'kinds' => array(self::KIND_LOGIN_ADDRESS), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_NONE, 'read' => '3.9.1', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: litespeed-cache.php:3 (header), 7.9.2.
        'litespeed-cache' => array('name' => 'LiteSpeed Cache', 'files' => array('litespeed-cache/litespeed-cache.php'), 'category' => self::CATEGORY_CACHE, 'flags' => array(), 'tested' => \false, 'kinds' => array(self::KIND_CACHE), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_NONE, 'read' => '7.9.2', 'standard' => \true, 'oldest' => null, 'identifiers' => array('litespeed_')),
        // Source: not on wordpress.org; github.com/wp-media/wp-rocket, tag v3.24, wp-rocket.php:3 (header).
        'wp-rocket' => array('name' => 'WP Rocket', 'files' => array('wp-rocket/wp-rocket.php'), 'category' => self::CATEGORY_CACHE, 'flags' => array(), 'tested' => \false, 'kinds' => array(self::KIND_CACHE), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_NONE, 'read' => '3.24', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: w3-total-cache.php:3 (header), 2.11.0.
        'w3-total-cache' => array('name' => 'W3 Total Cache', 'files' => array('w3-total-cache/w3-total-cache.php'), 'category' => self::CATEGORY_CACHE, 'flags' => array(), 'tested' => \false, 'kinds' => array(self::KIND_CACHE), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_NONE, 'read' => '2.11.0', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: cloudflare.php:4 (header), 4.14.5.
        'cloudflare' => array('name' => 'Cloudflare', 'files' => array('cloudflare/cloudflare.php'), 'category' => self::CATEGORY_CACHE, 'flags' => array(), 'tested' => \false, 'kinds' => array(self::KIND_CACHE), 'switches' => array(self::KIND_CACHE => 'option automatic_platform_optimization'), 'approved' => null, 'rule' => self::RULE_HINT, 'read' => '4.14.5', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: wordfence/tags/9.0.2/wordfence.php:3 and
        // wordfence-login-security/tags/1.1.18/wordfence-login-security.php:3 (headers).
        'wordfence' => array('name' => 'Wordfence', 'files' => array('wordfence/wordfence.php', 'wordfence-login-security/wordfence-login-security.php'), 'category' => self::CATEGORY_SIGN_IN, 'flags' => array(), 'tested' => \false, 'kinds' => array(self::KIND_SIGN_IN, self::KIND_SECOND_STEP), 'switches' => array(self::KIND_SECOND_STEP => 'table wfls_settings, row enable-2fa'), 'approved' => null, 'rule' => self::RULE_LOCK, 'read' => '9.1.0', 'standard' => \true, 'oldest' => null, 'identifiers' => array('wfls_')),
        // Source: sg-security.php:10 and 13 (header), 1.7.0. Its second step depends on a setting
        // ({@see self::security_optimizer_two_factor_on()}).
        'security-optimizer' => array('name' => 'Security Optimizer', 'files' => array('sg-security/sg-security.php'), 'category' => self::CATEGORY_SIGN_IN, 'flags' => array(), 'tested' => \false, 'kinds' => array(self::KIND_SIGN_IN, self::KIND_SECOND_STEP), 'switches' => array(self::KIND_SECOND_STEP => 'option sg_security_sg2fa'), 'approved' => null, 'rule' => self::RULE_LOCK, 'read' => '1.7.0', 'standard' => \true, 'oldest' => null, 'identifiers' => array('sg_security_')),
        // Source: two-factor.php:11 (header), 0.17.0. Its second step hangs on `wp_login`
        // (class-two-factor-core.php:143) and has no switch for the whole website.
        'two-factor' => array('name' => 'Two Factor', 'files' => array('two-factor/two-factor.php'), 'category' => self::CATEGORY_SIGN_IN, 'flags' => array(self::SECOND_STEP), 'tested' => \false, 'kinds' => array(self::KIND_SIGN_IN, self::KIND_SECOND_STEP), 'switches' => array(self::KIND_SECOND_STEP => ''), 'approved' => null, 'rule' => self::RULE_LOCK, 'read' => '0.17.0', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: wp-2fa.php:9 (header), 4.2.1; the premium file is named by the free one, wp-2fa.php:335.
        // Its second step hangs on `wp_login` (includes/classes/class-wp2fa.php:407 of 4.3.0); no switch
        // for the whole website was found.
        'wp-2fa' => array('name' => 'WP 2FA', 'files' => array('wp-2fa/wp-2fa.php', 'wp-2fa-premium/wp-2fa.php'), 'category' => self::CATEGORY_SIGN_IN, 'flags' => array(self::SECOND_STEP), 'tested' => \false, 'kinds' => array(self::KIND_SIGN_IN, self::KIND_SECOND_STEP), 'switches' => array(self::KIND_SECOND_STEP => ''), 'approved' => null, 'rule' => self::RULE_LOCK, 'read' => '4.3.0', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: rlrsssl-really-simple-ssl.php:3 (header), 9.8.4; the Pro files are named by the free one,
        // deactivate-alternate.php:107-112.
        'really-simple-security' => array('name' => 'Really Simple Security', 'files' => array('really-simple-ssl/rlrsssl-really-simple-ssl.php', 'really-simple-ssl-pro/really-simple-ssl-pro.php', 'really-simple-ssl-pro-multisite/really-simple-ssl-pro-multisite.php'), 'category' => self::CATEGORY_SIGN_IN, 'flags' => array(), 'tested' => \false, 'kinds' => array(self::KIND_SIGN_IN, self::KIND_SECOND_STEP), 'switches' => array(self::KIND_SECOND_STEP => 'option rsssl_options, key login_protection_enabled'), 'approved' => null, 'rule' => self::RULE_LOCK, 'read' => '9.8.4', 'standard' => \true, 'oldest' => null, 'identifiers' => array('rsssl_')),
        // Source: simple-cloudflare-turnstile.php:3 (header), 1.44.5.
        'cloudflare-turnstile' => array('name' => 'Simple Cloudflare Turnstile', 'files' => array('simple-cloudflare-turnstile/simple-cloudflare-turnstile.php'), 'category' => self::CATEGORY_SIGN_IN, 'flags' => array(), 'tested' => \false, 'kinds' => array(self::KIND_SIGN_IN), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_NONE, 'read' => '1.44.5', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: advanced-google-recaptcha/tags/5.42/advanced-google-recaptcha.php:3,
        // login-recaptcha/tags/1.8.1/login-nocaptcha.php:3, google-captcha/tags/2.0/google-captcha.php:3
        // (headers).
        'recaptcha' => array('name' => 'reCAPTCHA', 'files' => array('advanced-google-recaptcha/advanced-google-recaptcha.php', 'login-recaptcha/login-nocaptcha.php', 'google-captcha/google-captcha.php'), 'category' => self::CATEGORY_SIGN_IN, 'flags' => array(), 'tested' => \false, 'kinds' => array(self::KIND_SIGN_IN), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_NONE, 'read' => '5.42', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: ninjafirewall.php:3 (header), 4.9.2; the header rewriting lib/firewall.php:1315-1468. Its
        // constant NFW_ENGINE_VERSION is defined by the main file itself (ninjafirewall.php:14), not by the
        // firewall ahead of WordPress, so it says nothing the main file does not.
        'ninjafirewall' => array('name' => 'NinjaFirewall', 'files' => array('ninjafirewall/ninjafirewall.php'), 'category' => self::CATEGORY_SECURITY_HEADERS, 'flags' => array(self::OVERWRITES_HEADERS), 'tested' => \false, 'kinds' => array(self::KIND_HEADERS), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_HINT, 'read' => '4.9.2', 'standard' => \true, 'oldest' => null, 'identifiers' => array('NFW_')),
        // Source: loggedin.php:20 (header), 3.3.1.
        'loggedin' => array('name' => 'Loggedin – Limit Active Logins', 'files' => array('loggedin/loggedin.php'), 'category' => self::CATEGORY_SESSIONS, 'flags' => array(), 'tested' => \false, 'kinds' => array(self::KIND_SESSIONS), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_NONE, 'read' => '3.3.1', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: not on wordpress.org; github.com/buddyboss/buddyboss-platform, branch release, version
        // 3.7.0: bp-loader.php:3 (header), src/bp-core/bp-core-actions.php:635 (folder and file).
        'buddyboss' => array('name' => 'BuddyBoss Platform', 'files' => array('buddyboss-platform/bp-loader.php'), 'category' => self::CATEGORY_SIGN_IN_WAY_PAST, 'flags' => array(self::SIGN_IN_WAY_PAST), 'tested' => \false, 'kinds' => array(self::KIND_SIGN_IN_WAY_PAST), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_HINT, 'read' => '3.7.0', 'standard' => \false, 'oldest' => null, 'identifiers' => array('bb_')),
        // Source: user-switching.php:11 (header), 1.12.2.
        'user-switching' => array('name' => 'User Switching', 'files' => array('user-switching/user-switching.php'), 'category' => self::CATEGORY_SIGN_IN_WAY_PAST, 'flags' => array(self::SIGN_IN_WAY_PAST), 'tested' => \false, 'kinds' => array(self::KIND_SIGN_IN_WAY_PAST), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_HINT, 'read' => '1.12.2', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: plugin.php:3 (header), 2.8.1.
        'magic-login' => array('name' => 'Magic Login', 'files' => array('magic-login/plugin.php'), 'category' => self::CATEGORY_SIGN_IN_WAY_PAST, 'flags' => array(self::SIGN_IN_WAY_PAST, self::OWN_LOGIN_FORM), 'tested' => \false, 'kinds' => array(self::KIND_SIGN_IN_WAY_PAST, self::KIND_SIGN_IN), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_HINT, 'read' => '2.8.1', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: passwordless_login.php:3 (header), 1.1.4.
        'passwordless-login' => array('name' => 'Passwordless Login', 'files' => array('passwordless-login/passwordless_login.php'), 'category' => self::CATEGORY_SIGN_IN_WAY_PAST, 'flags' => array(self::SIGN_IN_WAY_PAST, self::OWN_LOGIN_FORM), 'tested' => \false, 'kinds' => array(self::KIND_SIGN_IN_WAY_PAST, self::KIND_SIGN_IN), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_HINT, 'read' => '1.1.4', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: temporary-login-without-password.php:3 (header), 1.9.10.
        'temporary-login-without-password' => array('name' => 'Temporary Login Without Password', 'files' => array('temporary-login-without-password/temporary-login-without-password.php'), 'category' => self::CATEGORY_SIGN_IN_WAY_PAST, 'flags' => array(self::SIGN_IN_WAY_PAST), 'tested' => \false, 'kinds' => array(self::KIND_SIGN_IN_WAY_PAST), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_HINT, 'read' => '1.9.10', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: ultimate-member.php:3 (header), 2.14.1.
        'ultimate-member' => array('name' => 'Ultimate Member', 'files' => array('ultimate-member/ultimate-member.php'), 'category' => self::CATEGORY_SIGN_IN, 'flags' => array(self::OWN_LOGIN_FORM), 'tested' => \false, 'kinds' => array(self::KIND_SIGN_IN), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_HINT, 'read' => '2.14.1', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: theme-my-login/trunk/theme-my-login.php:10 (header), 7.3.1 (its stable tag is trunk).
        'theme-my-login' => array('name' => 'Theme My Login', 'files' => array('theme-my-login/theme-my-login.php'), 'category' => self::CATEGORY_SIGN_IN, 'flags' => array(self::OWN_LOGIN_FORM), 'tested' => \false, 'kinds' => array(self::KIND_SIGN_IN), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_HINT, 'read' => '7.3.1', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: nextend-facebook-connect.php:3 (header), 3.1.26.
        'nextend-social-login' => array('name' => 'Nextend Social Login', 'files' => array('nextend-facebook-connect/nextend-facebook-connect.php'), 'category' => self::CATEGORY_OTHER_SERVICE, 'flags' => array(self::SIGN_IN_WAY_PAST), 'tested' => \false, 'kinds' => array(self::KIND_SIGN_IN, self::KIND_SIGN_IN_WAY_PAST), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_HINT, 'read' => '3.1.26', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
        // Source: openid-connect-generic.php:16 (header), 3.11.3.
        'openid-connect-generic' => array('name' => 'OpenID Connect Generic Client', 'files' => array('daggerhart-openid-connect-generic/openid-connect-generic.php'), 'category' => self::CATEGORY_OTHER_SERVICE, 'flags' => array(self::SIGN_IN_WAY_PAST), 'tested' => \false, 'kinds' => array(self::KIND_SIGN_IN, self::KIND_SIGN_IN_WAY_PAST), 'switches' => array(), 'approved' => null, 'rule' => self::RULE_HINT, 'read' => '3.11.3', 'standard' => \true, 'oldest' => null, 'identifiers' => array()),
    );
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the entries of the known plugins, each in the fixed form (ANF-WP-215).
     *
     * For every reader that handles the entries as data: the building block of the other plugins, the
     * documentation and the checks of the form.
     *
     * @return array<string, array{name: string, files: list<string>, category: string, flags: list<string>, tested: bool, kinds: list<string>, switches: array<string, string>, approved: string|null, rule: string, read: string, standard: bool, oldest: string|null, identifiers: list<string>}> The entries by slug.
     */
    public static function entries(): array
    {
        return self::PLUGINS;
    }
    /**
     * Returns the known plugins that are active on this site or the whole network.
     *
     * @return array<string, string> The main file found active, by slug.
     */
    public static function active(): array
    {
        $active = self::active_files();
        $found = array();
        foreach (self::PLUGINS as $slug => $plugin) {
            foreach ($plugin['files'] as $file) {
                if (in_array($file, $active, \true)) {
                    $found[$slug] = $file;
                    continue 2;
                }
            }
        }
        return $found;
    }
    /**
     * Returns the main files of the active plugins of this site and, in a network, of the whole network.
     *
     * The files are not checked on disk: a plugin listed active counts, as WordPress loads it.
     *
     * @return list<string> The main files, relative to the plugin folder.
     */
    public static function active_files(): array
    {
        $files = array();
        $site = get_option('active_plugins', array());
        foreach (is_array($site) ? $site : array() as $file) {
            if (is_string($file)) {
                $files[] = $file;
            }
        }
        if (is_multisite()) {
            $network = get_site_option('active_sitewide_plugins', array());
            foreach (array_keys(is_array($network) ? $network : array()) as $file) {
                if (is_string($file)) {
                    $files[] = $file;
                }
            }
        }
        return array_values(array_unique($files));
    }
    /**
     * Returns the properties of a known plugin with its current settings.
     *
     * Three properties depend on the plugin's settings: Really Simple Security cannot cope with a sign-in
     * through another service only while its two-factor step is on (ANF-WP-210 (3)); the Cloudflare
     * plugin lets Cloudflare cache pages past `Cache-Control` only with its setting for Automatic
     * Platform Optimization on (ANF-WP-202); Security Optimizer has a second step of its own only with
     * its setting for two-factor authentication on, and so has Wordfence, whose step hangs on the
     * password check (ANF-WP-210).
     *
     * @param string $slug The plugin's slug, a key of {@see self::PLUGINS}.
     *
     * @return list<string> The properties.
     */
    public static function flags(string $slug): array
    {
        $flags = self::PLUGINS[$slug]['flags'] ?? array();
        if ('really-simple-security' === $slug && self::switch_on(self::really_simple_security_two_factor_on(...))) {
            $flags[] = self::FOREIGN_SIGN_IN_CONFLICT;
        }
        if ('cloudflare' === $slug && self::switch_on(self::cloudflare_apo_on(...))) {
            $flags[] = self::IGNORES_CACHE_CONTROL;
        }
        if ('security-optimizer' === $slug && self::switch_on(self::security_optimizer_two_factor_on(...))) {
            $flags[] = self::SECOND_STEP;
        }
        if ('wordfence' === $slug && self::switch_on(self::wordfence_two_factor_on(...))) {
            $flags[] = self::SECOND_STEP_NOT_ASKED;
        }
        return $flags;
    }
    /**
     * Reads a switch of another plugin; a switch that cannot be read counts as off.
     *
     * The one place where a failure while reading another plugin's setting is caught: nothing is
     * reported that was not read (rule of class 1), and one unreadable plugin never ends the reading of
     * the others, in the lock, the diagnosis, the notices or the decisions (class 3, ANF-WP-210).
     *
     * @param \Closure $read Reads the switch and tells whether it is on.
     *
     * @phpstan-param \Closure(): bool $read
     *
     * @return bool True only if the switch was read as on.
     */
    private static function switch_on(\Closure $read): bool
    {
        try {
            return $read();
        } catch (\Throwable) {
            return \false;
        }
    }
    /**
     * Tells whether a known plugin has a second step of its own switched on now (ANF-WP-210).
     *
     * The one definition every rule about "a second step of another plugin" uses: the step hangs on
     * the signal of a completed sign-in ({@see self::SECOND_STEP}) or on the password check
     * ({@see self::SECOND_STEP_NOT_ASKED}), or it is the two-factor step of Really Simple Security,
     * which is on with that plugin's switch and then cannot cope with a sign-in through another
     * service. "Switched on" is read at the switch of the website the plugin's entry names; a plugin
     * without such a switch counts as switched on while it is active.
     *
     * @param string $slug The plugin's slug, a key of {@see self::PLUGINS}.
     *
     * @return bool True if its second step is on.
     */
    public static function second_step_on(string $slug): bool
    {
        $flags = self::flags($slug);
        if (in_array(self::SECOND_STEP, $flags, \true) || in_array(self::SECOND_STEP_NOT_ASKED, $flags, \true)) {
            return \true;
        }
        return 'really-simple-security' === $slug && in_array(self::FOREIGN_SIGN_IN_CONFLICT, $flags, \true);
    }
    /**
     * Tells whether a test of this version proves the combination with a known plugin (ANF-WP-211).
     *
     * @param string $slug The plugin's slug.
     *
     * @return bool True if the combination is tested; false for an untested or unknown plugin.
     */
    public static function is_tested(string $slug): bool
    {
        return self::PLUGINS[$slug]['tested'] ?? \false;
    }
    /**
     * Returns the slug of the known plugin a folder in the plugin folder belongs to.
     *
     * @param string $folder The folder (or the file name without `.php` of a plugin of one file).
     *
     * @return string|null The slug, or null if no known plugin lies in that folder.
     */
    public static function slug_of_folder(string $folder): ?string
    {
        foreach (self::PLUGINS as $slug => $plugin) {
            foreach ($plugin['files'] as $file) {
                if (strtok($file, '/') === $folder) {
                    return $slug;
                }
            }
        }
        return null;
    }
    /**
     * Tells whether the two-factor step of Really Simple Security is on.
     *
     * Really Simple Security keeps its settings in the option `rsssl_options`, in a network where it is
     * active for the whole network in the network option of that name (functions.php:17-23 of version
     * 9.8.4, with `rsssl_plugin` the main file of the edition in use, rlrsssl-really-simple-ssl.php:35-36
     * and functions.php:316-328). It loads its two-factor module only while the key
     * `login_protection_enabled` is set (security/integrations.php:56-60 and 86-110); the roles with a
     * second factor
     * (`two_fa_enabled_roles_<method>`) take effect only through that module, so they do not count on
     * their own.
     *
     * @return bool True if the switch is on.
     */
    private static function really_simple_security_two_factor_on(): bool
    {
        $network = \false;
        if (is_multisite()) {
            $sitewide = get_site_option('active_sitewide_plugins', array());
            $sitewide = is_array($sitewide) ? array_keys($sitewide) : array();
            $network = array() !== array_intersect(self::PLUGINS['really-simple-security']['files'], $sitewide);
        }
        $options = $network ? get_site_option('rsssl_options', array()) : get_option('rsssl_options', array());
        return is_array($options) && !empty($options['login_protection_enabled']);
    }
    /**
     * Tells whether the two-factor authentication of Security Optimizer is on.
     *
     * Security Optimizer keeps the setting in the option `sg_security_sg2fa` of the site (version
     * 1.7.0: core/Config/Config.php:35 names the option, core/Options_Service/Options_Service.php:24-33
     * reads it with `get_option()` and takes exactly the value 1 for on). It hooks its second step into
     * `wp_login` only while the setting is on (core/Loader/Loader.php:342-349).
     *
     * @return bool True if the setting is on.
     */
    private static function security_optimizer_two_factor_on(): bool
    {
        $setting = get_option('sg_security_sg2fa');
        return is_scalar($setting) && 1 === (int) $setting;
    }
    /**
     * Tells whether the two-factor authentication of Wordfence is on.
     *
     * Wordfence keeps the settings of its login security in a table of its own, `wfls_settings` with
     * the prefix of the main site, as rows of `name` and `value` (version 9.1.0, below
     * modules/login-security/classes: controller/db.php:10, 35-48 and 145-150). The row `enable-2fa`
     * holds the switch (controller/settings.php:12); Wordfence takes a missing row for on
     * (settings.php:16 and 582-584) and reads the value as utility/number.php:25-45 does: a number is
     * on unless it is zero, `f`, `false`, `n`, `no` and `off` are off, every other text that is not
     * empty is on. The decision here follows that reading. Wordfence asks for its second step in the
     * filter `authenticate` (controller/wordfencels.php:74).
     *
     * Without the table, or if it cannot be read, the switch counts as off: the diagnosis then names
     * Wordfence as a known plugin only, and reports nothing it could not read.
     *
     * @return bool True if the switch is on.
     */
    private static function wordfence_two_factor_on(): bool
    {
        global $wpdb;
        $table = $wpdb->base_prefix . 'wfls_settings';
        try {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Whether the table of Wordfence exists, asked fresh.
            if (Database::value($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) !== $table) {
                return \false;
            }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One setting of Wordfence, read fresh from its own table.
            $row = Database::row($wpdb->prepare('SELECT `value` FROM %i WHERE `name` = %s', $table, 'enable-2fa'));
        } catch (\RuntimeException) {
            return \false;
        }
        if (null === $row) {
            return \true;
        }
        $value = $row['value'] ?? null;
        if (null === $value) {
            return \false;
        }
        $value = is_scalar($value) ? (string) $value : '';
        if (is_numeric($value)) {
            return 0.0 !== (float) $value;
        }
        return '' !== $value && 1 !== preg_match('/^(?:f(?:alse)?|no?|off)$/i', $value);
    }
    /**
     * Tells whether Automatic Platform Optimization of the Cloudflare plugin is on.
     *
     * The Cloudflare plugin keeps the setting in the option `automatic_platform_optimization`, without a
     * prefix, as an array with the key `value` (version 4.14.5: src/API/Plugin.php:18 and 22,
     * src/WordPress/DataStore.php:136-160, src/WordPress/WordPressWrapper.php:9-12). The decision
     * follows the plugin's own: an empty or missing setting is off, otherwise every value but `false`
     * and `'off'` is on (src/WordPress/Hooks.php:398-410).
     *
     * @return bool True if the setting is on.
     */
    private static function cloudflare_apo_on(): bool
    {
        $setting = get_option('automatic_platform_optimization', null);
        if (!is_array($setting) || array() === $setting) {
            return \false;
        }
        $value = $setting['value'] ?? null;
        return \false !== $value && 'off' !== $value;
    }
}
