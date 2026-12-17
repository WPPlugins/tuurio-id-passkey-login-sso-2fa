<?php

/**
 * The note after the update about the sign-in page and the registration form of WordPress.
 *
 * Use case UC-02. Requirements ANF-KERN-607 "Update" (a changed setting of a site, or a removed value of
 * one of them that differed, is shown until an administrator confirms it), ANF-KERN-638 (b) (the start page
 * lists it in its second block and leads here) and ANF-WP-516 (a) (the tab "New accounts").
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\Texts;
/**
 * Shows the sentences of the note above the settings of the tab "New accounts", with the button that
 * confirms it.
 *
 * The core keeps the note ({@see \TuurioId\Core\Settings\Api\SystemEntryUpdate}); this box only shows it.
 * A note that cannot be read is not shown here; the start page reports the failure of its source.
 */
final class UpdateNoteBox
{
    /**
     * Identifier of the box on the page, the jump mark of the line on the start page.
     */
    public const ANCHOR = 'tuurio-id-update-note';
    /**
     * Creates the box.
     *
     * @param UserMessage[]  $facts The sentences of the note.
     * @param FormToken|null $token The protection value of the form that confirms it, or null without a
     *                              session.
     */
    private function __construct(private readonly array $facts, private readonly ?FormToken $token)
    {
    }
    /**
     * Prepares the box while a note is open.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request of the page.
     * @param string[]               $cookies The binding cookies of the forms before it on the page, so that
     *                                        every form of the page is bound to the same browser.
     *
     * @return self|null The box, or null if no note is open or it cannot be read.
     */
    public static function prepare(CoreServices $core, ServerRequestInterface $request, array $cookies): ?self
    {
        try {
            $facts = $core->system_entries->facts();
        } catch (\RuntimeException) {
            return null;
        }
        if (array() === $facts) {
            return null;
        }
        return new self($facts, \TuurioId\WordPress\Admin\Forms::issue($core, \TuurioId\WordPress\Admin\Html::same_browser($request, $cookies), 'update_note_done'));
    }
    /**
     * Returns the cookies the box sends.
     *
     * @return list<string> Values of `Set-Cookie` for the protection value of its form.
     */
    public function set_cookies(): array
    {
        return null === $this->token ? array() : array($this->token->bindingCookie);
    }
    /**
     * Writes the box.
     *
     * @param string $service The name of the sign-in service.
     */
    public function render(string $service): void
    {
        echo '<div class="notice notice-info inline tuurio-id-update-note" id="' . esc_attr(self::ANCHOR) . '"><h3>' . esc_html(Texts::text(UserMessage::UpdateNoteEntriesTitle)) . '</h3>';
        foreach ($this->facts as $fact) {
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\Html::say($fact, $service)) . '</p>';
        }
        if (null !== $this->token) {
            \TuurioId\WordPress\Admin\Html::form('update_note_done', $this->token);
            echo '<p class="tuurio-id-actions">';
            \TuurioId\WordPress\Admin\Html::submit(Texts::text(UserMessage::UpdateNoteEntriesDone), \true);
            echo '</p></form>';
        }
        echo '</div>';
    }
}
