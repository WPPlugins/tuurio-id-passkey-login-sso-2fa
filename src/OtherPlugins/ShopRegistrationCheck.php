<?php

/**
 * Check of the diagnosis: whether the settings for new customers of the shop fit together.
 *
 * Use cases UC-03 and UC-10 F1. Requirements ANF-WP-502 (e) and (f) (while the shop offers its
 * registration, the line always says that new customers get in only if the tenant at Tuurio lets people
 * register themselves, with the way to the tenant's administration, and that every new customer waits
 * for an administrator while an entry point of WooCommerce is on "waiting room"; a settings question,
 * in the second block of the start page) and ANF-KERN-746 (a) and (f) (no line without content, and none
 * called "in order" for what was not checked).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\Core\Diagnostics\Api\ConditionalHostCheck;
use TuurioId\Core\Diagnostics\Api\DiagnosisStatus;
use TuurioId\Core\Diagnostics\Api\HostCheckOutcome;
use TuurioId\Core\Settings\Api\TuurioLinks;
use TuurioId\Core\Settings\Api\TuurioTarget;
use TuurioId\WordPress\CoreServices;
/**
 * Has a line while the shop offers its registration, as a hint that can wait.
 *
 * Whether the tenant lets new customers register at Tuurio the plugin cannot read yet. So the line
 * never says "in order": it says what decides and where to look, as long as the shop offers its
 * registration. Without WooCommerce, or with the shop's registration off, it has no line; then the
 * shop opens no new accounts at all (ANF-WP-502 (i)). The manual names both settings for shops.
 */
final class ShopRegistrationCheck implements ConditionalHostCheck
{
    /**
     * The check's identifier in the diagnosis.
     */
    public const ID = 'WP-502-SHOP';
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return self::ID;
    }
    /**
     * {@inheritDoc}
     */
    public function source(): string
    {
        return 'registration of the shop and setting of the entry point of WooCommerce';
    }
    /**
     * Tells whether WooCommerce is active and offers its registration.
     *
     * @return bool True if the check has a line.
     */
    public function applies(): bool
    {
        return class_exists(\WooCommerce::class, \false) && \TuurioId\WordPress\OtherPlugins\Additions::shop_registers();
    }
    /**
     * {@inheritDoc}
     *
     * The diagnosis runs it only while {@see self::applies()} is true; the hint names WooCommerce, so
     * that it stands with WooCommerce on the page "Other plugins" and in its tab (ANF-WP-502 (f)).
     *
     * @throws \RuntimeException If the settings cannot be read.
     */
    public function run(): HostCheckOutcome
    {
        $core = CoreServices::instance();
        $waits = !$core->accounts->settings->autoCreate((string) get_current_blog_id(), \TuurioId\WordPress\OtherPlugins\Families::WOOCOMMERCE_ENTRY);
        $address = TuurioLinks::in($core->settings->snapshot(), TuurioTarget::TenantSettings) ?? '';
        return new HostCheckOutcome(DiagnosisStatus::Hint, $waits ? 'shop_registration_tenant_waiting' : 'shop_registration_tenant', array($address), array('plugins' => array('woocommerce')));
    }
}
