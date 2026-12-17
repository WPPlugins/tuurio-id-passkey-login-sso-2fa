<?php

/**
 * The check whether the plugin's pages could use the page template of the block theme.
 *
 * Use cases UC-11 and UC-13. Requirement ANF-WP-413 (page template of the theme): when the template
 * `page` did not show the title or the content of a page of the plugin, for example because another
 * plugin replaced its blocks, the page was built the old way and the diagnosis gives a hint once.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Checks;

defined('ABSPATH') || exit;
use TuurioId\Core\Diagnostics\Api\DiagnosisStatus;
use TuurioId\Core\Diagnostics\Api\HostCheckOutcome;
use TuurioId\Core\Diagnostics\Api\HostDiagnosisCheck;
use TuurioId\WordPress\CoreServices;
/**
 * Reads the last case recorded by {@see \TuurioId\WordPress\Pages\PageTemplate::write()}.
 *
 * The record holds the time and the template's identifier, no visitor and no page. The first case of a
 * cause is logged and mailed once to every account with access to the administration
 * ({@see \TuurioId\Core\Diagnostics\Api\PageLayoutNotices}). A page that writes through the template
 * again removes the record, the hint ends, and the next case is mailed anew.
 */
final class PageTemplateCheck implements HostDiagnosisCheck
{
    /**
     * The check's identifier in the diagnosis.
     */
    public const ID = 'WP-413-TEMPLATE';
    /**
     * The network option that keeps the last case.
     */
    public const OPTION = 'tuurio_id_page_template_fallback';
    /**
     * Records that the template did not show a page; the first case after a working page also goes to
     * the log, later ones do not.
     *
     * @param string $template The identifier of the template, such as `theme//page`.
     */
    public static function record(string $template): void
    {
        if (is_array(get_site_option(self::OPTION, null))) {
            return;
        }
        update_site_option(self::OPTION, array('at' => time(), 'template' => $template));
        $core = CoreServices::instance();
        $core->log->log('warning', 'tuurio-id.wp-page.template-fallback', array('template' => $template));
        $core->page_layout_notices->report(self::cause($template), home_url('/'));
    }
    /**
     * Names the cause of a template for the e-mail to the administrators.
     *
     * @param string $template The identifier of the template.
     *
     * @return string The cause.
     */
    private static function cause(string $template): string
    {
        return 'template:' . $template;
    }
    /**
     * Removes the record after a page was written through the template.
     */
    public static function clear(): void
    {
        $record = get_site_option(self::OPTION, null);
        if (null === $record) {
            return;
        }
        delete_site_option(self::OPTION);
        if (is_array($record) && is_string($record['template'] ?? null)) {
            // The next time the template fails, the administrators are mailed again.
            CoreServices::instance()->page_layout_notices->ended(self::cause($record['template']));
        }
    }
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
        return 'record of the page template of the theme';
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        $record = get_site_option(self::OPTION, null);
        if (!is_array($record) || !is_int($record['at'] ?? null) || $record['at'] <= 0) {
            return new HostCheckOutcome(DiagnosisStatus::Ok, 'page_template_used');
        }
        $date = get_option('date_format');
        $time = get_option('time_format');
        $when = (string) wp_date((is_string($date) && '' !== $date ? $date : 'Y-m-d') . ' ' . (is_string($time) && '' !== $time ? $time : 'H:i'), $record['at']);
        $template = is_string($record['template'] ?? null) ? $record['template'] : '';
        return new HostCheckOutcome(DiagnosisStatus::Hint, 'page_template_fallback', array($when, $template), array('at' => $record['at']));
    }
}
