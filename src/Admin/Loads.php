<?php

/**
 * The load hook and the menu callback of a page of the plugin.
 *
 * Use cases UC-02, UC-03, UC-05, UC-20 to UC-22 and UC-25. Requirements ANF-WP-402 (the headers last
 * on the page's load hook) and ANF-WP-106 (WordPress checks the capability before the page loads).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\WordPress\AdminPages;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\Request;
/**
 * Prepares the page on its load hook, sends headers and cookies, and writes it from the menu.
 *
 * Each class that uses it keeps its own prepared page and names its slug in the constant `PAGE`.
 */
trait Loads
{
    /**
     * The page prepared by the load hook of this request.
     *
     * @var Screen|null
     */
    private static ?\TuurioId\WordPress\Admin\Screen $current = null;
    /**
     * Asks the core what the page shows.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request of the page.
     *
     * @return Screen The page.
     */
    abstract public static function prepare(CoreServices $core, ServerRequestInterface $request): \TuurioId\WordPress\Admin\Screen;
    /**
     * Prepares the page and sends its headers; hooked last into the page's load hook
     * ({@see AdminPages::LOAD_PRIORITY}).
     */
    public static function load(): void
    {
        self::$current = static::prepare(CoreServices::instance(), Request::from_globals(AdminPages::url(static::PAGE)));
        AdminPages::send_headers(self::$current->set_cookies());
    }
    /**
     * Writes the page prepared by the load hook; the callback of the menu entry.
     */
    public static function show(): void
    {
        if (null !== self::$current) {
            self::$current->render();
        }
    }
}
