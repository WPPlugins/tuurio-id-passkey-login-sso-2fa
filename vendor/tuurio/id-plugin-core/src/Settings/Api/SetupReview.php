<?php

/**
 * The check step of the setup: the other extensions of the system, before anything is connected.
 *
 * Use case UC-01 step 1a, error F10. Requirement ANF-KERN-636 (before the consent the setup shows the
 * extensions that affect the sign-in, each with its state; with "prevents" it stops until that is
 * resolved; with "needs a decision" the administrator cancels or confirms expressly that the warning
 * was read, and the confirmation is logged; no connection to the outside; without extensions the
 * step does not appear), with ANF-KERN-429, ANF-KERN-631 and ANF-KERN-703.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
/**
 * Says whether the setup may go on, and keeps the confirmation of the administrator.
 *
 * The binding reports the extensions ({@see ExtensionReview}). {@see self::passed()} is the one
 * answer the setup asks: false while an extension prevents the sign-in, and false while an extension
 * needs a decision the administrator has not confirmed. The confirmation names the extensions it was
 * given for; an extension that needs a decision and was not among them asks again.
 *
 * Nothing here contacts anything outside the website, and nothing is switched off: the administrator
 * resolves a preventing extension in the system itself.
 *
 * Errors: `\RuntimeException` of the binding's stores passes through. Side effects: one entry in the
 * collection {@see self::COLLECTION}, log entries.
 *
 * Example:
 *
 * ```php
 * $review = new SetupReview($binding, $durable, $formTokens, $sessions, $accounts, $logger);
 * if (!$review->passed()) { $token = $review->form($request); }
 * ```
 */
final class SetupReview
{
    /**
     * The collection of the durable store with the confirmation.
     */
    public const COLLECTION = 'setup-review';
    /**
     * The key of the confirmation in the collection.
     */
    public const KEY = 'confirmed';
    /**
     * The purpose of the protection value of the form.
     */
    public const PURPOSE = 'setup-review';
    /**
     * The field that names what the administrator chose: {@see self::CONFIRM} or {@see self::CANCEL}.
     */
    public const CHOICE_FIELD = 'tuurio-id-review';
    /**
     * The field that confirms with the value `1` that the warning was read.
     */
    public const CONFIRM_FIELD = 'tuurio-id-review-confirmed';
    /**
     * The choice "go on with the setup".
     */
    public const CONFIRM = 'confirm';
    /**
     * The choice "do not set up".
     */
    public const CANCEL = 'cancel';
    /**
     * How long the form stays valid, in seconds.
     */
    public const FORM_SECONDS = 1800;
    /**
     * The largest body of the form, in bytes.
     */
    public const MAX_BODY_BYTES = 4096;
    /**
     * The log, guarded so that a failing log changes no answer.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the service.
     *
     * @param ExtensionReview  $review     The binding's extensions.
     * @param DurableStore     $durable    The binding's durable store.
     * @param FormTokens       $formTokens The protection values of forms.
     * @param HostSessions     $sessions   The binding's sessions, for the account that decides.
     * @param AccountDirectory $accounts   The binding's accounts, for its rights.
     * @param LoggerInterface  $logger     The core's log.
     */
    public function __construct(private readonly \TuurioId\Core\Settings\Api\ExtensionReview $review, private readonly DurableStore $durable, private readonly FormTokens $formTokens, private readonly HostSessions $sessions, private readonly AccountDirectory $accounts, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Returns the extensions the check step shows, the preventing ones first, then those that need a
     * decision, then the compatible ones.
     *
     * @return list<ReviewedExtension> The extensions, possibly none.
     *
     * @throws \RuntimeException If the binding's stores fail.
     */
    public function extensions(): array
    {
        $order = [\TuurioId\Core\Settings\Api\ExtensionState::Prevents->value => 0, \TuurioId\Core\Settings\Api\ExtensionState::NeedsDecision->value => 1, \TuurioId\Core\Settings\Api\ExtensionState::Compatible->value => 2];
        $extensions = $this->review->extensions();
        usort($extensions, static fn(\TuurioId\Core\Settings\Api\ReviewedExtension $one, \TuurioId\Core\Settings\Api\ReviewedExtension $other): int => [$order[$one->state->value], $one->name] <=> [$order[$other->state->value], $other->name]);
        return $extensions;
    }
    /**
     * Tells whether an extension prevents the sign-in now: the setup stops until that is resolved.
     *
     * @param list<ReviewedExtension>|null $extensions The list being displayed, or null to read it now.
     *
     * @return bool True while at least one does.
     *
     * @throws \RuntimeException If the binding's stores fail.
     */
    public function prevented(?array $extensions = null): bool
    {
        foreach ($extensions ?? $this->review->extensions() as $extension) {
            if ($extension->state === \TuurioId\Core\Settings\Api\ExtensionState::Prevents) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Tells whether the setup may go on.
     *
     * @param list<ReviewedExtension>|null $extensions The list being displayed, or null to read it now.
     *
     * @return bool True if no extension prevents the sign-in and every extension that needs a
     *              decision is among those the administrator confirmed; also true without extensions.
     *
     * @throws \RuntimeException If the binding's stores fail.
     */
    public function passed(?array $extensions = null): bool
    {
        $open = [];
        foreach ($extensions ?? $this->review->extensions() as $extension) {
            if ($extension->state === \TuurioId\Core\Settings\Api\ExtensionState::Prevents) {
                return \false;
            }
            if ($extension->state === \TuurioId\Core\Settings\Api\ExtensionState::NeedsDecision) {
                $open[] = $extension->id;
            }
        }
        return $open === [] || array_diff($open, $this->confirmed()) === [];
    }
    /**
     * Issues the protection value of the form of the check step.
     *
     * @param ServerRequestInterface $request The request of the page.
     * @param list<ReviewedExtension> $extensions The extensions displayed on the page.
     *
     * @return FormToken The value for the hidden field {@see FormTokens::FIELD} and the cookie that binds
     *                   it to the browser.
     */
    public function form(ServerRequestInterface $request, array $extensions): FormToken
    {
        return $this->formTokens->issue($request, self::PURPOSE, self::snapshot($extensions), self::FORM_SECONDS);
    }
    /**
     * Takes what the administrator chose in the check step.
     *
     * {@see self::CONFIRM} needs {@see self::CONFIRM_FIELD} with the value `1` and is refused while an
     * extension prevents the sign-in; it keeps the extensions that need a decision now and logs them
     * with the account (`tuurio-id.setup.review-confirmed`). {@see self::CANCEL} stores nothing, takes
     * an earlier confirmation back and is logged (`tuurio-id.setup.review-cancelled`): no consent, no
     * connection.
     *
     * @param ServerRequestInterface $request The form's request.
     *
     * @return string|null {@see self::CONFIRM} or {@see self::CANCEL} as taken; null if the protection
     *                     value, the rights, the choice or the confirmation did not fit, or an
     *                     extension prevents the sign-in; the refusal is logged.
     *
     * @throws \RuntimeException If the binding's stores fail.
     */
    public function decide(ServerRequestInterface $request): ?string
    {
        try {
            $fields = FormFields::fromPost($request, [FormTokens::FIELD, self::CHOICE_FIELD, self::CONFIRM_FIELD], self::MAX_BODY_BYTES);
        } catch (InvalidInput $invalid) {
            return $this->refused($invalid->getMessage(), null);
        }
        $shown = $this->formTokens->redeem($request, self::PURPOSE, $fields[FormTokens::FIELD] ?? '');
        if ($shown === null) {
            return $this->refused('protection value missing, used, expired or from another browser', null);
        }
        $current = $this->sessions->current();
        if ($current === null || !$this->accounts->status($current->account)->administersInstallation()) {
            return $this->refused('acting account is no administrator of the installation', $current?->account);
        }
        $extensions = $this->review->extensions();
        if (!hash_equals($shown, self::snapshot($extensions))) {
            return $this->refused('the extensions changed since the form was shown', $current->account);
        }
        $choice = $fields[self::CHOICE_FIELD] ?? '';
        if ($choice === self::CANCEL) {
            $this->durable->delete(self::COLLECTION, self::KEY);
            $this->logger->notice('tuurio-id.setup.review-cancelled', ['account' => $current->account->id, 'pool' => $current->account->pool]);
            return self::CANCEL;
        }
        if ($choice !== self::CONFIRM) {
            return $this->refused('the form named no choice', $current->account);
        }
        if (($fields[self::CONFIRM_FIELD] ?? '') !== '1') {
            return $this->refused('the warning was not confirmed', $current->account);
        }
        $open = [];
        foreach ($extensions as $extension) {
            if ($extension->state === \TuurioId\Core\Settings\Api\ExtensionState::Prevents) {
                return $this->refused('an extension prevents the sign-in', $current->account);
            }
            if ($extension->state === \TuurioId\Core\Settings\Api\ExtensionState::NeedsDecision) {
                $open[] = $extension->id;
            }
        }
        sort($open);
        $this->durable->put(self::COLLECTION, self::KEY, json_encode($open, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE), null);
        $this->logger->notice('tuurio-id.setup.review-confirmed', ['extensions' => implode(',', $open), 'account' => $current->account->id, 'pool' => $current->account->pool]);
        return self::CONFIRM;
    }
    /**
     * Identifies the active extensions and their decision states independently of display order.
     *
     * @param list<ReviewedExtension> $extensions The extensions in this review.
     */
    private static function snapshot(array $extensions): string
    {
        $states = [];
        foreach ($extensions as $extension) {
            $states[$extension->id] = $extension->state->value;
        }
        ksort($states, \SORT_STRING);
        return hash('sha256', json_encode($states, \JSON_THROW_ON_ERROR));
    }
    /**
     * Reads the extensions the administrator confirmed.
     *
     * @return list<string> Their identifiers; none without a confirmation or for a value that cannot
     *                      be read, which asks again.
     *
     * @throws \RuntimeException If the binding's stores fail.
     */
    private function confirmed(): array
    {
        $entry = $this->durable->get(self::COLLECTION, self::KEY);
        $read = $entry === null ? null : json_decode($entry->value, \true);
        return is_array($read) ? array_values(array_filter($read, 'is_string')) : [];
    }
    /**
     * Logs a refused choice.
     *
     * @param string          $reason  Why it was refused.
     * @param AccountRef|null $account The acting account, if known.
     *
     * @return null Always null.
     */
    private function refused(string $reason, ?AccountRef $account): null
    {
        $this->logger->notice('tuurio-id.setup.review-refused', ['reason' => $reason, 'account' => $account?->id, 'pool' => $account?->pool]);
        return null;
    }
}
