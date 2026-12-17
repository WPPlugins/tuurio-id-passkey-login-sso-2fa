<?php

/**
 * Frames a page of the plugin with the active theme and sends it.
 *
 * Use cases UC-11, UC-13, UC-24 and UC-25. Requirements ANF-KERN-614 and ANF-WP-413 (the theme's
 * header, footer and classes; no stylesheet of the plugin), ANF-WP-202 (no cache layer keeps the page;
 * `Cache-Control: no-store` last) and ANF-WP-402 (the headers of ANF-KERN-313 and 432 last).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Pages;

defined('ABSPATH') || exit;
use TuurioId\WordPress\AdminPages;
use TuurioId\WordPress\Checks\PageTemplateCheck;
use TuurioId\WordPress\Plugin;
use TuurioId\WordPress\Response;
use TuurioId\WordPress\SignOutHeaders;
use TuurioId\WordPress\StyleHashes;
/**
 * Writes the document around the content and sends it with its headers.
 *
 * The page is built into a buffer first; only then are status, headers and cookies sent, so a header
 * that another plugin sets while the theme writes its header or footer is replaced by the plugin's
 * own. The buffer is then released as it is: the theme and WordPress wrote the document, and the
 * plugin's content in it is escaped where it is written. A block theme gets the page as its template
 * `page` renders it, written by WordPress's own canvas ({@see PageTemplate}, ANF-WP-413); if it has none
 * that can take the page, it gets its template parts `header` and `footer` inside `wp-site-blocks`, as WordPress's own canvas writes them, around
 * a `<main>` of the plugin. A classic theme gets its `header.php` and `footer.php` and the content in a
 * `<main>` with the classes themes give the content of a page.
 */
final class Layout
{
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Sends the page framed by the theme and ends the request.
     *
     * @param PageView $page The page.
     */
    public static function send(\TuurioId\WordPress\Pages\PageView $page): never
    {
        Response::no_cache();
        foreach ($page->scripts as $handle) {
            if ('' !== $handle) {
                wp_enqueue_script($handle);
            }
        }
        ob_start();
        self::render($page);
        if (!headers_sent()) {
            $headers = array('Content-Type' => 'text/html; charset=' . get_bloginfo('charset')) + $page->headers + array('Cache-Control' => 'no-store');
            if (isset($headers['Content-Security-Policy'])) {
                // The theme's inline styles of exactly this document, by their hashes, as far as the
                // headers stay within the buffer of the web server (StyleHashes). The document is only
                // read here; it leaves through the buffer below.
                $headers['Content-Security-Policy'] = StyleHashes::policy($headers['Content-Security-Policy'], (string) ob_get_contents(), self::room_for_policy($headers, $page->cookies));
            }
            status_header($page->status);
            Response::headers($headers, $page->cookies);
        }
        ob_end_flush();
        exit;
    }
    /**
     * Returns how many bytes the policy may take so that the answer's headers stay within
     * {@see SignOutHeaders::BUDGET}: the lines sent so far that keep their place, the headers and
     * cookies of the page and the lines that follow later.
     *
     * @param array<string, string> $headers The page's headers, the policy included.
     * @param string[]              $cookies The page's `Set-Cookie` values.
     *
     * @return int The bytes left for the value of the policy.
     */
    private static function room_for_policy(array $headers, array $cookies): int
    {
        $replaced = array_map('strtolower', array_keys($headers));
        $lines = array();
        foreach (headers_list() as $line) {
            $colon = strpos($line, ':');
            $name = strtolower(trim(\false === $colon ? $line : substr($line, 0, $colon)));
            if (!in_array($name, $replaced, \true)) {
                $lines[] = $line;
            }
        }
        foreach ($headers as $name => $value) {
            if ('Content-Security-Policy' !== $name) {
                $lines[] = $name . ': ' . $value;
            }
        }
        foreach ($cookies as $cookie) {
            $lines[] = 'Set-Cookie: ' . $cookie;
        }
        return SignOutHeaders::BUDGET - SignOutHeaders::bytes($lines) - SignOutHeaders::LATER_LINES - strlen('Content-Security-Policy: ') - 2;
    }
    /**
     * Writes the page framed by the active theme.
     *
     * @param PageView $page The page.
     */
    public static function render(\TuurioId\WordPress\Pages\PageView $page): void
    {
        $title = static fn(): string => $page->title . ' – ' . get_bloginfo('name', 'display');
        add_filter('pre_get_document_title', $title, \PHP_INT_MAX);
        add_filter('wp_robots', 'wp_robots_sensitive_page');
        $content = '<main id="main" class="site-main wp-block-group is-layout-constrained"><article class="page type-page hentry"><header class="entry-header"><h1 class="entry-title wp-block-post-title">' . esc_html($page->title) . '</h1></header><div class="entry-content wp-block-post-content">' . $page->body . '</div></article></main>';
        if (wp_is_block_theme()) {
            if (!\TuurioId\WordPress\Pages\PageTemplate::write($page)) {
                self::block_theme(str_replace('</article></main>', self::fallback_note() . '</article></main>', $content));
            }
        } else {
            get_header();
            echo wp_kses($content, \TuurioId\WordPress\Pages\Markup::ALLOWED_HTML);
            get_footer();
        }
        remove_filter('pre_get_document_title', $title, \PHP_INT_MAX);
    }
    /**
     * Returns the quiet note for administrators that the page is shown in the simple layout because the
     * theme's template did not show it (ANF-WP-413, {@see PageTemplateCheck}); visitors see nothing.
     *
     * @return string The note's markup, escaped; empty when there is nothing to note or for a visitor.
     */
    private static function fallback_note(): string
    {
        if (!is_array(get_site_option(PageTemplateCheck::OPTION, null)) || !current_user_can(AdminPages::capability(AdminPages::DIAGNOSIS))) {
            return '';
        }
        return '<p class="has-small-font-size">' . esc_html__('The page uses the simple layout because your theme\'s page template didn\'t show its title or text. Only administrators see this note.', 'tuurio-id-passkey-login-sso-2fa') . ' <a href="' . esc_url(AdminPages::url(AdminPages::DIAGNOSIS)) . '">' . esc_html__('Open the diagnostics', 'tuurio-id-passkey-login-sso-2fa') . '</a>' . ' · <a href="' . esc_url('mailto:' . Plugin::SUPPORT_ADDRESS) . '">' . esc_html(Plugin::SUPPORT_ADDRESS) . '</a></p>';
    }
    /**
     * Writes the document of a block theme that has no template `page` the page can use: its header and
     * footer parts around the plugin's own `<main>`.
     *
     * The styles of the parts' blocks must be enqueued before `wp_head()` prints them, while the parts
     * themselves stand after it. So both parts are rendered once before `wp_head()` into a buffer that is
     * thrown away, which enqueues their styles, and WordPress writes them a second time at their place.
     * The two renderings give the same markup and the same styles; only the running numbers WordPress
     * gives a navigation (its `id` and the number in its label) are those of the second rendering. The
     * document always has its title, as WordPress's canvas of block
     * templates writes it whether the theme declares `title-tag` or not (WCAG 2.2 SC 2.4.2): this page
     * does not go through that canvas, so it writes the title itself, unless `wp_head()` already does.
     *
     * @param string $content The content as escaped HTML, framed by the plugin's own `<main>`.
     */
    private static function block_theme(string $content): void
    {
        $own_title = !(current_theme_supports('title-tag') && \false !== has_action('wp_head', '_wp_render_title_tag'));
        ob_start();
        block_template_part('header');
        block_template_part('footer');
        ob_end_clean();
        ?>
<!DOCTYPE html>
<html <?php 
        language_attributes();
        ?>>
<head>
<meta charset="<?php 
        bloginfo('charset');
        ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
		<?php 
        if ($own_title) {
            ?>
<title><?php 
            echo esc_html(wp_get_document_title());
            ?></title>
		<?php 
        }
        ?>
		<?php 
        wp_head();
        ?>
</head>
<body <?php 
        body_class();
        ?>>
		<?php 
        wp_body_open();
        ?>
<div class="wp-site-blocks">
		<?php 
        block_template_part('header');
        echo wp_kses($content, \TuurioId\WordPress\Pages\Markup::ALLOWED_HTML);
        block_template_part('footer');
        ?>
</div>
		<?php 
        wp_footer();
        ?>
</body>
</html>
		<?php 
    }
}
