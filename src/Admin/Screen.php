<?php

/**
 * A page of the plugin in the administration, prepared before WordPress writes any output.
 *
 * Use cases UC-01 to UC-03, UC-05, UC-08, UC-20 to UC-22 and UC-25. Requirements ANF-WP-402 (the
 * headers and cookies of a page are sent by its load hook, before any output) and ANF-WP-413.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
/**
 * What every page of the plugin offers: the cookies its forms need and the writing of its markup.
 *
 * The load hook asks the core what the page shows and keeps the answer; the menu callback writes it.
 * The core issues the forms' protection values while the page is prepared, so their cookies go out
 * with the headers.
 */
interface Screen
{
    /**
     * Returns the cookies the page sends.
     *
     * @return list<string> Values of `Set-Cookie`: the cookies that bind the protection values of the
     *                      page's forms to the browser.
     */
    public function set_cookies(): array;
    /**
     * Writes the page.
     */
    public function render(): void;
}
