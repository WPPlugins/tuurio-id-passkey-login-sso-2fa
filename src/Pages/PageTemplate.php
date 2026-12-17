<?php

/**
 * Renders a page of the plugin through the page template of the active block theme.
 *
 * Use cases UC-11, UC-13, UC-24 and UC-25. Requirements ANF-WP-413 (page template of the theme),
 * ANF-KERN-614 (markup and classes of the theme, no stylesheet of the plugin) and ANF-KERN-612
 * (landmarks: the theme's header and footer stand as `<header>` and `<footer>` in the document).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Pages;

defined('ABSPATH') || exit;
use TuurioId\WordPress\Checks\PageTemplateCheck;
use WP_Block_Template;
/**
 * Puts the title and the content of a page of the plugin into the blocks "Title" and "Content" of the
 * theme's template `page` and lets WordPress write the document.
 *
 * WordPress resolves the template and sets what its canvas needs ({@see locate_block_template()}); the
 * canvas file `template-canvas.php` then writes the whole document, as it does for every page of a block
 * theme: the template parts as `<header>` and `<footer>` with the theme's classes, the theme's own groups,
 * spacing and widths, the skip link, `wp-site-blocks`, shortcodes, embeds and the attributes of images.
 * The plugin brings nothing to it but two values and writes no markup of the page itself.
 *
 * How the two values get in without a post: the blocks only render when their context holds a post
 * identifier, so the first block "Title" and the first block "Content" outside a query loop get one, also
 * where the request has a post of its own that another plugin set up (the page must never show that
 * post's title or content). The blocks then ask for the title with `get_the_title()` and for the content
 * with `get_the_content()` and pass both through the filters `the_title` and `the_content`; the plugin
 * answers there, last in the chain, and only while one of these two blocks renders (tracked by the
 * instance). A block inside a query loop shows the post of its loop and is left alone, as is every further
 * title or content block. Whatever other plugins add to the title or the content on the way is dropped: the
 * page's content is the plugin's own and stays as it was built.
 *
 * The title is escaped and the content passes the allowed list of the plugin ({@see Markup::ALLOWED_HTML}) at
 * the moment they are inserted. The plugin writes no global variable of WordPress itself; the variables
 * `$_wp_current_template_id` and `$_wp_current_template_content` are set by WordPress inside
 * `locate_block_template()`.
 */
final class PageTemplate
{
    /**
     * Identifier of the block "Title".
     */
    private const TITLE_BLOCK = 'core/post-title';
    /**
     * Identifier of the block "Post template", the loop of posts of a query.
     */
    private const LOOP_BLOCK = 'core/post-template';
    /**
     * Identifier of the block "Content".
     */
    private const CONTENT_BLOCK = 'core/post-content';
    /**
     * The block that renders right now, or an empty string.
     *
     * @var string
     */
    private string $active = '';
    /**
     * Whether the title stands in a block.
     *
     * @var bool
     */
    private bool $title_written = \false;
    /**
     * Whether the content stands in a block.
     *
     * @var bool
     */
    private bool $content_written = \false;
    /**
     * How many loops of posts (block "Post template") are rendering right now.
     *
     * @var int
     */
    private int $loops = 0;
    /**
     * Creates the renderer of one page.
     *
     * @param PageView $page The page.
     */
    private function __construct(private readonly \TuurioId\WordPress\Pages\PageView $page)
    {
    }
    /**
     * Writes the page through the template `page` of the active theme, with WordPress's own canvas.
     *
     * Returns false without writing anything when the page cannot take that route, and the caller builds the
     * page as before: the theme has no template `page`, the template lacks the block "Title" or the block
     * "Content", or WordPress finds no canvas for it. The check happens before the first byte is written,
     * because the document of a request cannot be written twice.
     *
     * The document is written into a buffer first. When the template turned out not to show the title or the
     * content, because another plugin or a filter replaced its blocks, the buffer is thrown away, the case is
     * recorded once for the diagnosis ({@see PageTemplateCheck}) and the caller builds the page as before: a
     * visitor never gets a page without its content.
     *
     * @param PageView $page The page.
     *
     * @return bool True when the document was written; false for the old route.
     *
     * @throws \Throwable What the canvas threw, after its buffer was dropped.
     */
    public static function write(\TuurioId\WordPress\Pages\PageView $page): bool
    {
        $template = resolve_block_template('page', array('page'), '');
        if (!$template instanceof WP_Block_Template || !self::takes_page((string) $template->content)) {
            // Without a template that holds both blocks the simple layout is the intended one, not a fallback.
            PageTemplateCheck::clear();
            return \false;
        }
        $canvas = locate_block_template('', 'page', array('page'));
        if ('' === $canvas) {
            return \false;
        }
        $renderer = new self($page);
        add_filter('pre_render_block', array($renderer, 'open'), \PHP_INT_MAX, 2);
        add_filter('render_block_context', array($renderer, 'enter'), \PHP_INT_MAX, 2);
        add_filter('render_block', array($renderer, 'leave'), \PHP_INT_MIN, 2);
        add_filter('the_title', array($renderer, 'title'), \PHP_INT_MAX, 1);
        add_filter('the_content', array($renderer, 'content'), \PHP_INT_MAX, 1);
        // The one buffer of the plugin: opened and closed here, its content sent unchanged or dropped,
        // never rewritten (id_plugins/AGENTS.md section 6, rule 3).
        ob_start();
        try {
            include $canvas;
        } catch (\Throwable $failure) {
            ob_end_clean();
            throw $failure;
        } finally {
            remove_filter('pre_render_block', array($renderer, 'open'), \PHP_INT_MAX);
            remove_filter('render_block_context', array($renderer, 'enter'), \PHP_INT_MAX);
            remove_filter('render_block', array($renderer, 'leave'), \PHP_INT_MIN);
            remove_filter('the_title', array($renderer, 'title'), \PHP_INT_MAX);
            remove_filter('the_content', array($renderer, 'content'), \PHP_INT_MAX);
        }
        if (!$renderer->title_written || !$renderer->content_written) {
            ob_end_clean();
            PageTemplateCheck::record((string) $template->id);
            return \false;
        }
        ob_end_flush();
        PageTemplateCheck::clear();
        return \true;
    }
    /**
     * Tells whether a template content holds the two blocks the page needs.
     *
     * Only blocks outside a loop of posts count, because the page fills only those ({@see self::enter()});
     * a template with them only inside a loop would show the page without its content.
     *
     * @param string $content The template's content.
     *
     * @return bool True when the blocks "Title" and "Content" both occur outside a loop.
     */
    private static function takes_page(string $content): bool
    {
        // A theme can supply the whole page through a pattern. Inspect the same tree WordPress
        // renders, keeping the surrounding query loops intact (ANF-WP-413).
        $found = self::blocks_outside_loops(resolve_pattern_blocks(parse_blocks($content)));
        return isset($found[self::TITLE_BLOCK], $found[self::CONTENT_BLOCK]);
    }
    /**
     * Collects the names of the blocks of a tree that stand outside a loop of posts.
     *
     * @param array<int|string, mixed> $blocks The parsed blocks.
     *
     * @return array<string, true> The names found.
     */
    private static function blocks_outside_loops(array $blocks): array
    {
        $found = array();
        foreach ($blocks as $block) {
            $name = is_array($block) ? $block['blockName'] ?? null : null;
            if (!is_string($name)) {
                $name = '';
            }
            if (self::LOOP_BLOCK === $name) {
                continue;
            }
            if ('' !== $name) {
                $found[$name] = \true;
            }
            $inner = is_array($block) ? $block['innerBlocks'] ?? array() : array();
            if (is_array($inner) && array() !== $inner) {
                $found += self::blocks_outside_loops($inner);
            }
        }
        return $found;
    }
    /**
     * Gives the first block "Title" and the first block "Content" outside a query loop the identifier they
     * need to render, whatever post the request has; hooked into `render_block_context`.
     *
     * @param array<string, mixed> $context The block's context.
     * @param array<string, mixed> $block   The parsed block.
     *
     * @return array<string, mixed> The context, with a post identifier for those two blocks.
     */
    public function enter(array $context, array $block): array
    {
        $name = $block['blockName'] ?? null;
        if ($this->loops > 0) {
            return $context;
        }
        if (self::TITLE_BLOCK === $name && !$this->title_written || self::CONTENT_BLOCK === $name && !$this->content_written) {
            $this->active = $name;
            $context['postId'] = 0;
            $context['postType'] = 'page';
        }
        return $context;
    }
    /**
     * Notes that a loop of posts starts rendering; hooked into `pre_render_block`, last in line.
     *
     * Blocks inside such a loop have a post of their own, which neither the title nor the content of the
     * page may replace. WordPress hands a block its context without telling whether a loop provides it, and
     * a global post of the request gives the page's own blocks the same context keys as the loop's blocks;
     * counting the loops that render is the one test that settles both. A loop another plugin renders in
     * place of WordPress (a non-null result) does not run its blocks, so it is not counted.
     *
     * @param mixed                $pre_render The markup another plugin put in place of the block, or null.
     * @param array<string, mixed> $block      The parsed block.
     *
     * @return mixed The value as it came.
     */
    public function open(mixed $pre_render, array $block): mixed
    {
        if (null === $pre_render && ($block['blockName'] ?? null) === self::LOOP_BLOCK) {
            ++$this->loops;
        }
        return $pre_render;
    }
    /**
     * Ends the span of the block that is rendering; hooked into `render_block`.
     *
     * @param string               $html  The block's markup.
     * @param array<string, mixed> $block The parsed block.
     *
     * @return string The markup unchanged.
     */
    public function leave(string $html, array $block): string
    {
        $name = $block['blockName'] ?? null;
        if ($name === $this->active) {
            $this->active = '';
        }
        if (self::LOOP_BLOCK === $name && $this->loops > 0) {
            --$this->loops;
        }
        return $html;
    }
    /**
     * Answers the title while the block "Title" renders; hooked into `the_title`.
     *
     * @param string $title The title as WordPress has it.
     *
     * @return string The page's title, escaped, inside the block; otherwise the title unchanged.
     */
    public function title(string $title): string
    {
        if (self::TITLE_BLOCK !== $this->active || $this->title_written) {
            return $title;
        }
        $this->title_written = \true;
        return esc_html($this->page->title);
    }
    /**
     * Answers the content while the block "Content" renders; hooked into `the_content`.
     *
     * @param string $content The content as WordPress has it.
     *
     * @return string The page's content, filtered through the allowed list, inside the block; otherwise the
     *                content unchanged.
     */
    public function content(string $content): string
    {
        if (self::CONTENT_BLOCK !== $this->active || $this->content_written) {
            return $content;
        }
        $this->content_written = \true;
        return wp_kses($this->page->body, \TuurioId\WordPress\Pages\Markup::ALLOWED_HTML);
    }
}
