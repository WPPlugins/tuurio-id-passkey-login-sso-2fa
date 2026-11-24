<?php

/**
 * The sign-out button for the frontend: menu entry, block and shortcode.
 *
 * Use case UC-13, step 1. Requirements ANF-WP-305 (signing out through WordPress's own way, with the
 * address of `wp_logout_url()` and its nonce; a button for the frontend as menu entry, block and
 * shortcode), ANF-KERN-614 and ANF-WP-413 (markup and classes of WordPress and the theme, no
 * stylesheet).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Pages\Markup;
/**
 * Offers the one link that signs out, in three places.
 *
 * Every place uses {@see self::url()}, WordPress's sign-out address with its nonce; signing out then
 * runs through `wp-login.php`, where the plugin asks the core's question for a Tuurio session. A
 * visitor who is not signed in sees nothing. The menu entry is a custom link with the address
 * {@see self::MENU_URL}, which the classic menus and the navigation block both turn into the
 * sign-out address when they are written.
 */
final class SignOutButton
{
    /**
     * Name of the shortcode.
     */
    public const SHORTCODE = 'tuurio_id_sign_out';
    /**
     * Name of the block.
     */
    public const BLOCK = 'tuurio-id/sign-out';
    /**
     * Handle of the block's script in the editor, named in its `block.json`.
     */
    public const EDITOR_SCRIPT = 'tuurio-id-sign-out-editor';
    /**
     * Address of the menu entry, replaced by the sign-out address when the menu is written.
     */
    public const MENU_URL = '#tuurio-id-sign-out';
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Registers shortcode, block and menu entry.
     */
    public static function register(): void
    {
        add_shortcode(self::SHORTCODE, array(self::class, 'shortcode'));
        add_action('init', array(self::class, 'register_block'));
        add_filter('wp_nav_menu_objects', array(self::class, 'menu_items'), 10, 1);
        add_filter('render_block_core/navigation-link', array(self::class, 'navigation_link'), 10, 1);
        add_action('admin_head-nav-menus.php', array(self::class, 'add_menu_box'));
    }
    /**
     * Returns the sign-out address with its nonce.
     *
     * @return string The address of `wp_logout_url()`.
     */
    public static function url(): string
    {
        return wp_logout_url();
    }
    /**
     * Returns the button for a signed-in visitor.
     *
     * @param string $wrapper Attributes of the wrapping element, already escaped.
     *
     * @return string The markup, or an empty string for a visitor who is not signed in.
     */
    public static function markup(string $wrapper = 'class="tuurio-id-sign-out"'): string
    {
        if (!is_user_logged_in()) {
            return '';
        }
        return '<div ' . $wrapper . '><a class="wp-block-button__link wp-element-button button" href="' . esc_url(self::url()) . '">' . esc_html(Markup::text(UserMessage::SignOutButton)) . '</a></div>';
    }
    /**
     * Writes the shortcode `[tuurio_id_sign_out]`.
     *
     * @return string The markup.
     */
    public static function shortcode(): string
    {
        return self::markup();
    }
    /**
     * Registers the block from its metadata and its script for the editor; hooked into `init`.
     */
    public static function register_block(): void
    {
        $source = plugins_url('blocks/sign-out/index.js', dirname(__DIR__) . '/' . \TuurioId\WordPress\Plugin::TEXT_DOMAIN . '.php');
        if ('' !== $source) {
            wp_register_script(self::EDITOR_SCRIPT, $source, array('wp-blocks', 'wp-element', 'wp-block-editor', 'wp-i18n'), \TuurioId\WordPress\Plugin::VERSION, array('in_footer' => \true));
        }
        wp_set_script_translations(self::EDITOR_SCRIPT, \TuurioId\WordPress\Plugin::TEXT_DOMAIN);
        register_block_type(dirname(__DIR__) . '/blocks/sign-out', array('render_callback' => array(self::class, 'render_block')));
    }
    /**
     * Writes the block.
     *
     * @return string The markup.
     */
    public static function render_block(): string
    {
        return self::markup(get_block_wrapper_attributes(array('class' => 'wp-block-buttons')));
    }
    /**
     * Turns the menu entry into the sign-out address, or removes it for a visitor who is not signed
     * in; hooked into `wp_nav_menu_objects`.
     *
     * @param mixed $items The menu's entries.
     *
     * @return mixed The entries.
     */
    public static function menu_items(mixed $items): mixed
    {
        if (!is_array($items)) {
            return $items;
        }
        $kept = array();
        foreach ($items as $key => $item) {
            if (is_object($item) && isset($item->url) && self::MENU_URL === $item->url) {
                if (!is_user_logged_in()) {
                    continue;
                }
                $item->url = self::url();
            }
            $kept[$key] = $item;
        }
        return $kept;
    }
    /**
     * Does the same for a link of the navigation block; hooked into
     * `render_block_core/navigation-link`.
     *
     * @param mixed $content The written link.
     *
     * @return mixed The link with the sign-out address, or nothing for a visitor who is not signed in.
     */
    public static function navigation_link(mixed $content): mixed
    {
        if (!is_string($content) || !str_contains($content, 'href="' . self::MENU_URL . '"')) {
            return $content;
        }
        return is_user_logged_in() ? str_replace('href="' . self::MENU_URL . '"', 'href="' . esc_url(self::url()) . '"', $content) : '';
    }
    /**
     * Adds the box with the menu entry to Appearance → Menus; hooked into `admin_head-nav-menus.php`.
     */
    public static function add_menu_box(): void
    {
        add_meta_box('tuurio-id-sign-out', \TuurioId\WordPress\Wording::product(), array(self::class, 'menu_box'), 'nav-menus', 'side', 'low');
    }
    /**
     * Writes the box with the menu entry, in the markup of WordPress's own boxes.
     */
    public static function menu_box(): void
    {
        $label = Markup::text(UserMessage::SignOutButton);
        ?>
		<div id="posttype-tuurio-id" class="posttypediv">
			<div class="tabs-panel tabs-panel-active">
				<ul class="categorychecklist form-no-clear">
					<li>
						<label class="menu-item-title"><input type="checkbox" class="menu-item-checkbox" name="menu-item[-1][menu-item-object-id]" value="-1" /> <?php 
        echo esc_html($label);
        ?></label>
						<input type="hidden" class="menu-item-type" name="menu-item[-1][menu-item-type]" value="custom" />
						<input type="hidden" class="menu-item-title" name="menu-item[-1][menu-item-title]" value="<?php 
        echo esc_attr($label);
        ?>" />
						<input type="hidden" class="menu-item-url" name="menu-item[-1][menu-item-url]" value="<?php 
        echo esc_attr(self::MENU_URL);
        ?>" />
					</li>
				</ul>
			</div>
			<p class="button-controls">
				<span class="add-to-menu">
					<input type="submit" class="button submit-add-to-menu right" value="<?php 
        esc_attr_e('Add to Menu', 'tuurio-id-passkey-login-sso-2fa');
        ?>" name="add-post-type-menu-item" id="submit-posttype-tuurio-id" />
					<span class="spinner"></span>
				</span>
			</p>
		</div>
		<?php 
    }
}
