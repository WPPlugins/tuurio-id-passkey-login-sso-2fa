<?php

/**
 * The check step of the setup: the other plugins that take hold of the sign-in, before the consent.
 *
 * Use case UC-01 step 1a, error F10. Requirements ANF-KERN-636 (each plugin with its state; with
 * "prevents" the setup stops until that is resolved; with "needs a decision" the administrator
 * cancels or confirms expressly that the warning was read), ANF-WP-210, ANF-WP-211 (words a
 * layperson understands: occasion, consequence, next step), ANF-WP-402 and ANF-WP-413.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Settings\Api\ExtensionState;
use TuurioId\Core\Settings\Api\ReviewedExtension;
use TuurioId\Core\Settings\Api\SetupReview;
use TuurioId\Core\Settings\Api\SetupState;
use TuurioId\WordPress\AdminPages;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\OtherPlugins\Review;
use TuurioId\WordPress\SetupForms;
/**
 * Writes one table of the plugins, each with a state in words, and below it the one thing to do.
 *
 * While a plugin prevents the sign-in the card offers no way on: it names the plugin, leads to the
 * plugins of WordPress and checks again. Otherwise it shows the warning with a confirmation that is
 * a required field, the button that starts the setup, and the way out. The card stands in the place
 * of the step, so the page never shows buttons the server would refuse.
 */
final class SetupReviewCard
{
    /**
     * Creates the card.
     *
     * @param array<int, ReviewedExtension> $extensions The plugins, the preventing ones first.
     * @param array<string, string>         $sentences  Identifier of a plugin to what it means and what to do.
     * @param bool                          $prevented  True while a plugin prevents the sign-in.
     * @param FormToken|null                $token      The protection value of the form, unless prevented.
     * @param string                        $service    The name of the sign-in service.
     *
     * @phpstan-param list<ReviewedExtension> $extensions
     */
    private function __construct(private readonly array $extensions, private readonly array $sentences, private readonly bool $prevented, private readonly ?FormToken $token, private readonly string $service)
    {
    }
    /**
     * Returns the card if the setup has to show it now.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request of the page.
     * @param SetupState|null        $state   The state of the setup, or null for an account that may
     *                                        not set up.
     *
     * @return self|null The card while a plugin prevents the sign-in, and before the consent while a
     *                   plugin needs a decision that is not confirmed; otherwise null.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    public static function prepare(CoreServices $core, ServerRequestInterface $request, ?SetupState $state): ?self
    {
        if (null === $state || SetupState::Connected === $state) {
            return null;
        }
        $extensions = $core->setup_review->extensions();
        $prevented = $core->setup_review->prevented($extensions);
        if (!$prevented && (SetupState::ConsentMissing !== $state || $core->setup_review->passed($extensions))) {
            return null;
        }
        return new self($extensions, Review::sentences(), $prevented, $prevented ? null : $core->setup_review->form($request, $extensions), \TuurioId\WordPress\Admin\Html::service());
    }
    /**
     * Returns the cookie of the protection value.
     *
     * @return list<string> Values of `Set-Cookie`.
     */
    public function set_cookies(): array
    {
        // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The property of the core's object keeps the core's name.
        return null === $this->token ? array() : array($this->token->bindingCookie);
    }
    /**
     * Writes the card.
     *
     * Below the lead one line counts the plugins of each state. The plugins follow in three groups in
     * this order: those that must be switched off first, those that need a decision, and those that
     * work together, which stand folded; each plugin with its state and what it means and what to do
     * (ANF-KERN-636 criterion (5), ANF-WP-211).
     */
    public function render(): void
    {
        echo '<div class="card tuurio-id-setup-review"><h2>' . esc_html(\TuurioId\WordPress\Admin\SetupFlowTexts::setup_review('heading')) . '</h2>';
        echo '<p>' . esc_html(\TuurioId\WordPress\Admin\SetupFlowTexts::setup_review('lead', $this->service)) . '</p>';
        $groups = array();
        foreach ($this->extensions as $extension) {
            $groups[$extension->state->value][] = $extension;
        }
        echo '<p class="tuurio-id-review-glance"><strong>' . esc_html(\TuurioId\WordPress\Admin\SetupFlowTexts::setup_flow('review_glance')) . ':</strong>';
        foreach (array(ExtensionState::Prevents, ExtensionState::NeedsDecision, ExtensionState::Compatible) as $state) {
            if (isset($groups[$state->value])) {
                echo ' <span class="tuurio-id-review-count ' . esc_attr('is-' . $state->value) . '"><span class="dashicons ' . esc_attr(self::mark($state)) . '" aria-hidden="true"></span> ' . esc_html(number_format_i18n(count($groups[$state->value])) . ' × ' . \TuurioId\WordPress\Admin\SetupFlowTexts::setup_review('state_' . $state->value)) . '</span>';
            }
        }
        echo '</p>';
        foreach (array(ExtensionState::Prevents, ExtensionState::NeedsDecision) as $state) {
            if (isset($groups[$state->value])) {
                echo '<h3 class="' . esc_attr('tuurio-id-review-group is-' . $state->value) . '">' . esc_html(\TuurioId\WordPress\Admin\SetupFlowTexts::setup_review('state_' . $state->value)) . '</h3>';
                $this->group($groups[$state->value]);
            }
        }
        if (isset($groups[ExtensionState::Compatible->value])) {
            echo '<details class="tuurio-id-review-group is-compatible"><summary>' . esc_html(\TuurioId\WordPress\Admin\SetupFlowTexts::setup_flow('review_compatible_more', number_format_i18n(count($groups[ExtensionState::Compatible->value])))) . '</summary>';
            $this->group($groups[ExtensionState::Compatible->value]);
            echo '</details>';
        }
        if ($this->prevented || null === $this->token) {
            \TuurioId\WordPress\Admin\Html::notice('error', \TuurioId\WordPress\Admin\SetupFlowTexts::setup_review('prevented'), \true);
            echo '<p class="tuurio-id-actions"><a class="button button-primary" href="' . esc_url(self_admin_url('plugins.php')) . '">' . esc_html(\TuurioId\WordPress\Admin\SetupFlowTexts::setup_review('plugins')) . '</a> <a class="button" href="' . esc_url(AdminPages::url(AdminPages::SETUP)) . '">' . esc_html(\TuurioId\WordPress\Admin\SetupFlowTexts::setup_review('again')) . '</a></p></div>';
            return;
        }
        \TuurioId\WordPress\Admin\Html::notice('warning', \TuurioId\WordPress\Admin\SetupFlowTexts::setup_review('warning', $this->service));
        $this->open(SetupReview::CONFIRM);
        echo '<p><label><input type="checkbox" name="' . esc_attr(SetupReview::CONFIRM_FIELD) . '" value="1" required> ' . esc_html(\TuurioId\WordPress\Admin\SetupFlowTexts::setup_review('confirm', $this->service)) . '</label></p>';
        echo '<p class="tuurio-id-actions"><button type="submit" class="button button-primary">' . esc_html(\TuurioId\WordPress\Admin\SetupFlowTexts::setup_review('continue')) . '</button> <a class="button" href="' . esc_url(self_admin_url('plugins.php')) . '">' . esc_html(\TuurioId\WordPress\Admin\SetupFlowTexts::setup_review('plugins')) . '</a></p></form>';
        $this->open(SetupReview::CANCEL);
        echo '<p class="tuurio-id-actions"><button type="submit" class="button-link">' . esc_html(\TuurioId\WordPress\Admin\SetupFlowTexts::setup_review('cancel')) . '</button> — ' . esc_html(\TuurioId\WordPress\Admin\SetupFlowTexts::setup_review('cancel_note', $this->service)) . '</p></form></div>';
    }
    /**
     * Writes the plugins of one state as a table: the plugin, its state, and what it means and what to
     * do.
     *
     * @param ReviewedExtension[] $extensions The plugins of the group.
     *
     * @phpstan-param list<ReviewedExtension> $extensions
     */
    private function group(array $extensions): void
    {
        echo '<table class="widefat striped tuurio-id-plugins-table"><thead><tr>';
        foreach (array('column_plugin', 'column_state', 'column_meaning') as $column) {
            echo '<th scope="col">' . esc_html(\TuurioId\WordPress\Admin\SetupFlowTexts::setup_review($column)) . '</th>';
        }
        echo '</tr></thead><tbody>';
        foreach ($extensions as $extension) {
            echo '<tr class="' . esc_attr('is-' . $extension->state->value) . '"><th scope="row">' . esc_html($extension->name) . '</th>';
            echo '<td><span class="dashicons ' . esc_attr(self::mark($extension->state)) . '" aria-hidden="true"></span> <strong>' . esc_html(\TuurioId\WordPress\Admin\SetupFlowTexts::setup_review('state_' . $extension->state->value)) . '</strong></td>';
            echo '<td>' . esc_html($this->sentences[$extension->id] ?? '') . '</td></tr>';
        }
        echo '</tbody></table>';
    }
    /**
     * Returns the sign of a state.
     *
     * @param ExtensionState $state The state.
     *
     * @return string The class of the icon.
     */
    private static function mark(ExtensionState $state): string
    {
        return match ($state) {
            ExtensionState::Prevents => 'dashicons-dismiss',
            ExtensionState::NeedsDecision => 'dashicons-warning',
            ExtensionState::Compatible => 'dashicons-yes-alt',
        };
    }
    /**
     * Opens the form of one choice.
     *
     * @param string $choice {@see SetupReview::CONFIRM} or {@see SetupReview::CANCEL}.
     */
    private function open(string $choice): void
    {
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        \TuurioId\WordPress\Admin\Html::hidden('action', SetupForms::ACTION_PREFIX . SetupForms::REVIEW);
        wp_nonce_field(SetupForms::ACTION_PREFIX . SetupForms::REVIEW);
        \TuurioId\WordPress\Admin\Html::hidden(FormTokens::FIELD, null === $this->token ? '' : $this->token->value);
        \TuurioId\WordPress\Admin\Html::hidden(SetupReview::CHOICE_FIELD, $choice);
    }
}
