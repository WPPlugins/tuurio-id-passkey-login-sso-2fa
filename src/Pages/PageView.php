<?php

/**
 * One page of the plugin in the frontend, ready to be sent.
 *
 * Use cases UC-11, UC-13, UC-24 and UC-25. Requirements ANF-KERN-432 and ANF-WP-402 (the page's
 * headers travel with it, so they are sent last), ANF-KERN-614 (the body is the plugin's content only;
 * the theme frames it).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Pages;

defined('ABSPATH') || exit;
/**
 * Holds title, escaped body, status, headers, cookies and scripts of a page.
 */
final class PageView
{
    /**
     * Creates the page.
     *
     * @param string                $title   The title, not escaped.
     * @param string                $body    The content as escaped HTML.
     * @param array<string, string> $headers Headers the answer carries, sent after the page is built.
     * @param string[]              $cookies `Set-Cookie` values.
     * @param int                   $status  The HTTP status.
     * @param string[]              $scripts Handles of scripts registered with WordPress to enqueue.
     */
    public function __construct(public readonly string $title, public readonly string $body, public readonly array $headers, public readonly array $cookies = array(), public readonly int $status = 200, public readonly array $scripts = array())
    {
    }
}
