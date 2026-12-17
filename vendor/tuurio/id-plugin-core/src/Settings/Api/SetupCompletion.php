<?php

/**
 * The completion of the setup.
 *
 * Use case UC-01 step 9. Requirements ANF-KERN-637 (c) (the last step ends with "Complete setup",
 * which leads to the start page that confirms the completion once; no line of the list holds the
 * completion back; four prerequisites stay, checked again at the moment of the completion at the state
 * of the website, without a request to Tuurio; a missing one is named with its link and the completion
 * fails), (d) (after the completion the setup page shows what is set up), ANF-KERN-634 (1) (the
 * confirmation of the limits does not hold the completion back) and ANF-KERN-615 (one write path).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Diagnostics\Api\CredentialsCheck;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Tells which prerequisites of the completion are missing, completes the setup and remembers that it
 * is complete.
 *
 * The prerequisites are read fresh at every call: what the page showed does not decide, the state at
 * the moment of the click does. The completion stores its time in {@see CoreSettings::SETUP_COMPLETED}
 * through the one write path; a later change of the connection does not take it back, because the
 * setup page then shows the steps of the connection again on its own ({@see SetupState}).
 *
 * ```php
 * $token = $completion->form($request);          // for the button "Complete setup"
 * $response = $completion->complete($request, $setupPage, $startPage);
 * ```
 */
final class SetupCompletion
{
    /**
     * Purpose of the protection value of the form.
     */
    public const PURPOSE = 'setup_complete';
    /**
     * Lifetime of the protection value of the form.
     */
    public const FORM_SECONDS = 7200;
    /**
     * Largest body the form accepts.
     */
    private const MAX_BODY_BYTES = 4096;
    /**
     * The guarded logger.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the completion.
     *
     * @param CoreSettings     $settings    The stored settings.
     * @param SettingsWriter   $writer      The one write path (ANF-KERN-615).
     * @param SetupReview      $review      The check step of the other extensions.
     * @param SenderStep       $sender      The step on the sender details.
     * @param LinkStore        $links       Which accounts are linked.
     * @param AccountDirectory $accounts    Who administers the installation.
     * @param HostSessions     $sessions    The current session.
     * @param FormTokens       $formTokens  The protection value of the form.
     * @param SiteContext      $site        The current website, for the pages an answer leads to.
     * @param CoreResponses    $responses   The answers.
     * @param Clock            $clock       The time of the completion.
     * @param CredentialsCheck $credentials D12, which the short check runs once while it has never
     *                                      checked the access data.
     * @param LoggerInterface  $logger      The log; the completion is an event the start page shows
     *                                      (ANF-KERN-638 (c)).
     */
    public function __construct(private readonly \TuurioId\Core\Settings\Api\CoreSettings $settings, private readonly \TuurioId\Core\Settings\Api\SettingsWriter $writer, private readonly \TuurioId\Core\Settings\Api\SetupReview $review, private readonly \TuurioId\Core\Settings\Api\SenderStep $sender, private readonly LinkStore $links, private readonly AccountDirectory $accounts, private readonly HostSessions $sessions, private readonly FormTokens $formTokens, private readonly SiteContext $site, private readonly CoreResponses $responses, private readonly Clock $clock, private readonly CredentialsCheck $credentials, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Tells whether the setup is complete.
     *
     * @return bool True once an administrator completed it, or once an update from a version without
     *              the completion found the website connected ({@see SetupCompletedUpdate}).
     *
     * @throws \RuntimeException If the settings cannot be read.
     */
    public function completed(): bool
    {
        return \TuurioId\Core\Settings\Api\CoreSettings::setupCompletedIn($this->settings->snapshot());
    }
    /**
     * Lists the prerequisites that are missing now, for the person of the current session.
     *
     * Nothing here asks Tuurio: the connection counts as set up from the stored settings
     * ({@see CoreSettings::setupStateIn()}).
     *
     * @return list<SetupPrerequisite> The missing ones, in the order of the steps of the setup; empty
     *                                 if the setup can be completed.
     *
     * @throws \RuntimeException If the settings or a store of the binding cannot be read.
     */
    public function missing(): array
    {
        $missing = [];
        if (!$this->review->passed()) {
            $missing[] = \TuurioId\Core\Settings\Api\SetupPrerequisite::Review;
        }
        if (\TuurioId\Core\Settings\Api\CoreSettings::setupStateIn($this->settings->snapshot()) !== \TuurioId\Core\Settings\Api\SetupState::Connected) {
            $missing[] = \TuurioId\Core\Settings\Api\SetupPrerequisite::Connection;
        }
        $current = $this->sessions->current();
        if ($current === null || $this->links->findByAccount($current->account) === null) {
            $missing[] = \TuurioId\Core\Settings\Api\SetupPrerequisite::OwnAccount;
        }
        if ($this->sender->due()) {
            $missing[] = \TuurioId\Core\Settings\Api\SetupPrerequisite::Sender;
        }
        return $missing;
    }
    /**
     * Probes the access data once for the short check, while D12 has never checked them.
     *
     * Without it a website set up a minute ago would show "could not be checked" until the first
     * periodic run of D12. A stored result is never replaced here: the short check repeats nothing the
     * diagnosis already knows.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function checkCredentialsOnce(): void
    {
        $this->credentials->probeIfNeverChecked();
    }
    /**
     * Issues the protection value of the button "Complete setup".
     *
     * @param ServerRequestInterface $request The request of the page.
     *
     * @return FormToken|null The value, or null for an account that is no administrator of the
     *                        installation.
     *
     * @throws \RuntimeException If the protection value cannot be stored.
     */
    public function form(ServerRequestInterface $request): ?FormToken
    {
        $current = $this->sessions->current();
        if ($current === null || !$this->accounts->status($current->account)->administersInstallation()) {
            return null;
        }
        return $this->formTokens->issue($request, self::PURPOSE, $current->id, self::FORM_SECONDS);
    }
    /**
     * Takes the button "Complete setup".
     *
     * @param ServerRequestInterface $request   The submission of the form.
     * @param string                 $setupPage The last step of the setup; a refusal leads back there.
     * @param string                 $startPage The start page of the plugin.
     *
     * @return ResponseInterface The redirect to the start page with {@see UserMessage::SetupCompleted};
     *                           back to the last step with {@see UserMessage::SetupPrerequisitesMissing}
     *                           while a prerequisite is missing, with {@see UserMessage::SetupExpired}
     *                           for an expired, used or foreign form or an account that is no
     *                           administrator of the installation, with
     *                           {@see UserMessage::SetupSaveFailed} if nothing could be stored.
     */
    public function complete(ServerRequestInterface $request, string $setupPage, string $startPage): ResponseInterface
    {
        $back = $this->target($setupPage);
        try {
            try {
                $fields = FormFields::fromPost($request, [FormTokens::FIELD], self::MAX_BODY_BYTES);
            } catch (InvalidInput) {
                return $this->responses->withMessage($back, UserMessage::SetupExpired);
            }
            $issuedFor = $this->formTokens->redeem($request, self::PURPOSE, $fields[FormTokens::FIELD] ?? '');
            $current = $this->sessions->current();
            if ($issuedFor === null || $current === null || !hash_equals($issuedFor, $current->id) || !$this->accounts->status($current->account)->administersInstallation()) {
                $this->logger->notice('tuurio-id.setup.refused', ['reason' => 'completion: protection value or rights missing']);
                return $this->responses->withMessage($back, UserMessage::SetupExpired);
            }
            $missing = $this->missing();
            if ($missing !== []) {
                $this->logger->notice('tuurio-id.setup.completion-refused', ['missing' => implode(',', array_map(static fn(\TuurioId\Core\Settings\Api\SetupPrerequisite $one): string => $one->value, $missing))]);
                return $this->responses->withMessage($back, UserMessage::SetupPrerequisitesMissing);
            }
            $now = $this->clock->now();
            $this->writer->change(static fn(array $stored): array => \TuurioId\Core\Settings\Api\CoreSettings::setupCompletedIn($stored) ? [] : [\TuurioId\Core\Settings\Api\CoreSettings::SETUP_COMPLETED => $now]);
            $this->logger->info('tuurio-id.setup.completed', ['account' => $current->account->id, 'pool' => $current->account->pool]);
            return $this->responses->withMessage($this->target($startPage), UserMessage::SetupCompleted);
        } catch (\Throwable $unexpected) {
            $this->logger->error('tuurio-id.setup.unexpected-error', ['error' => $unexpected::class]);
            return $this->responses->withMessage($back, UserMessage::SetupSaveFailed);
        }
    }
    /**
     * Returns the page an answer leads to.
     *
     * @param string $page The page the binding named.
     *
     * @return string The page if it belongs to this website; otherwise the start page (ANF-KERN-312).
     */
    private function target(string $page): string
    {
        $site = $this->site->currentSite();
        return $site->contains($page) ? $page : $site->homeUrl;
    }
}
