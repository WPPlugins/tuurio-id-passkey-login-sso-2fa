<?php

/**
 * Check of the diagnosis: whether new customers of the shop get in at once.
 *
 * Use cases UC-03 and UC-10 F1. Requirement ANF-WP-502 (e) (with WooCommerce active, the diagnosis names
 * as a hint that the tenant lets nobody register at Tuurio, or that an entry point of WooCommerce puts new
 * accounts into the waiting room).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\Core\Diagnostics\Api\DiagnosisStatus;
use TuurioId\Core\Diagnostics\Api\HostCheckOutcome;
use TuurioId\Core\Diagnostics\Api\HostDiagnosisCheck;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\EntryPointList;
/**
 * Reads the setting of the entry point of WooCommerce; whether the tenant lets new customers register at
 * Tuurio the plugin cannot read, so that part says what to check at Tuurio.
 */
final class ShopRegistrationCheck implements HostDiagnosisCheck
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
        return 'setting of the entry point of WooCommerce';
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        if (!class_exists(\WooCommerce::class, \false)) {
            return new HostCheckOutcome(DiagnosisStatus::Ok, 'shop_none');
        }
        if (!CoreServices::instance()->accounts->settings->autoCreate((string) get_current_blog_id(), \TuurioId\WordPress\OtherPlugins\Families::WOOCOMMERCE_ENTRY)) {
            return new HostCheckOutcome(DiagnosisStatus::Hint, 'shop_entry_waiting_room');
        }
        return new HostCheckOutcome(DiagnosisStatus::NotChecked, 'shop_self_registration');
    }
}
