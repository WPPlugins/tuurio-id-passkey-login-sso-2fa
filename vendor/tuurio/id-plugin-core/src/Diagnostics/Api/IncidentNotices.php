<?php

/**
 * Tells every account with backend access by e-mail about a disruption that stops every sign-in.
 *
 * Use cases UC-30 (step 4), UC-31 (step 3), UC-32 (error F1) and UC-03 (step 5). Requirements
 * ANF-KERN-505 (once per disruption, one sentence on the cause, the next step and its link; at most
 * one reminder after 24 hours; a short all-clear once it ends; the link to the tenant's
 * administration only with the address from the guided setup; if no e-mail reaches anybody, the
 * diagnosis shows it), ANF-KERN-506, ANF-KERN-508, ANF-KERN-509 and ANF-KERN-623 (the disruptions
 * they name are reported here).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AdministratorMail;
use TuurioId\Core\Binding\Api\AdminPage;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Settings\Api\TuurioTarget;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\MessageValues;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Keeps one entry per open disruption in the durable store and sends the e-mails it allows.
 *
 * {@see self::report()} is called every time a disruption is found again, by the periodic checks and
 * by sign-ins; it sends the first e-mail once, tries again while it reached nobody, and the reminder
 * once after {@see self::REMINDER_SECONDS}. {@see self::resolve()} ends the disruption with an
 * all-clear, if the first e-mail went out. The step that may send is claimed in the store first (an
 * indivisible add or replace), so two requests that find the same disruption at once send one
 * e-mail. The recipients are all usable accounts with backend access, as
 * ANF-KERN-505 says ({@see AdministratorMail::ALL_BACKEND_ACCOUNTS}).
 *
 * Example, in a periodic check:
 *
 * ```php
 * $failed ? $notices->report(Incident::TuurioUnreachable) : $notices->resolve(Incident::TuurioUnreachable);
 * ```
 */
final class IncidentNotices
{
    /**
     * Collection of the durable store with one entry per open disruption.
     */
    public const COLLECTION = 'incidents';
    /**
     * Time after the first e-mail at which the one reminder follows ("Fristen Block 5": 24 hours).
     */
    public const REMINDER_SECONDS = 86400;
    /**
     * Collection of the durable store that notes, per disruption, that it was found within
     * {@see self::QUIET_SECONDS}; each entry expires then.
     */
    public const SEEN_COLLECTION = 'incidents-seen';
    /**
     * Time without a new finding after which {@see self::resolveUnseen()} ends a disruption.
     */
    public const QUIET_SECONDS = 86400;
    /**
     * The log, guarded so that a failing log changes nothing.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the notices.
     *
     * @param DurableStore       $durable      Holds the open disruptions.
     * @param AdministratorMail  $mail         Sends to the administrators.
     * @param SiteContext        $site         The website's address, named in every e-mail.
     * @param RegistrationRecord $registration Names the address at Tuurio for the next step, if the
     *                                         website is connected.
     * @param Clock              $clock        The current time.
     * @param LoggerInterface    $logger       The binding's log; not a {@see SignInWatch}.
     * @param string|null        $supportAddress The support address of the plugin, which its binding
     *                                         defines (ANF-KERN-711); the e-mails about a disruption
     *                                         name it. Null, or a value that is no e-mail address,
     *                                         names the core's fallback (ANF-KERN-741).
     */
    public function __construct(private readonly DurableStore $durable, private readonly AdministratorMail $mail, private readonly SiteContext $site, private readonly \TuurioId\Core\Diagnostics\Api\RegistrationRecord $registration, private readonly Clock $clock, LoggerInterface $logger, private readonly ?string $supportAddress = null)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Reports that a disruption lasts.
     *
     * @param Incident $incident The disruption.
     *
     * @throws \RuntimeException If the durable store fails; nothing was sent then, or the e-mail went
     *                           out and its note is missing, so the next report may send it again.
     */
    public function report(\TuurioId\Core\Diagnostics\Api\Incident $incident): void
    {
        $now = $this->clock->now();
        $this->durable->put(self::SEEN_COLLECTION, $incident->value, (string) $now, $now + self::QUIET_SECONDS);
        $entry = $this->durable->get(self::COLLECTION, $incident->value);
        if ($entry === null) {
            $state = new \TuurioId\Core\Diagnostics\Api\IncidentState($incident, $now, null, \false, \false, $now);
            if (!$this->durable->add(self::COLLECTION, $incident->value, $state->encode(), null)) {
                return;
            }
            $this->logger->warning('tuurio-id.incident.found', ['incident' => $incident->value]);
            $this->sendFirst($state, $state->encode());
            return;
        }
        $state = $this->decode($incident, $entry->value);
        if ($state->mailedAt === null) {
            $claimed = $state->afterFirstMail($now, \false);
            if ($this->durable->replace(self::COLLECTION, $incident->value, $entry->value, $claimed->encode(), null)) {
                $this->sendFirst($claimed, $claimed->encode());
            }
            return;
        }
        if (!$state->reminded && $now - $state->mailedAt >= self::REMINDER_SECONDS) {
            if ($this->durable->replace(self::COLLECTION, $incident->value, $entry->value, $state->withReminder()->encode(), null)) {
                $this->send($incident, UserMessage::IncidentReminderSubject, $incident->body($this->tenantLink($incident) !== null), 'reminder', $state->since);
            }
        }
    }
    /**
     * Reports that a disruption has ended.
     *
     * @param Incident $incident The disruption.
     *
     * @throws \RuntimeException If the durable store fails; the disruption stays open then.
     */
    public function resolve(\TuurioId\Core\Diagnostics\Api\Incident $incident): void
    {
        $entry = $this->durable->get(self::COLLECTION, $incident->value);
        if ($entry === null) {
            return;
        }
        $this->durable->delete(self::COLLECTION, $incident->value);
        $this->logger->info('tuurio-id.incident.resolved', ['incident' => $incident->value]);
        try {
            $mailed = $this->decode($incident, $entry->value)->mailedAt !== null;
        } catch (\RuntimeException) {
            $mailed = \false;
        }
        if ($mailed) {
            $this->send($incident, UserMessage::IncidentResolvedSubject, UserMessage::IncidentResolvedBody, 'all-clear');
        }
    }
    /**
     * Ends a disruption that no request has found for {@see self::QUIET_SECONDS}.
     *
     * For a disruption that only sign-ins show and that no check can confirm as ended, such as the
     * user limit: a sign-in of an account Tuurio already counts proves nothing about it, but a day
     * without a refusal does.
     *
     * @param Incident $incident The disruption.
     *
     * @return bool True if it was open and has now ended.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function resolveUnseen(\TuurioId\Core\Diagnostics\Api\Incident $incident): bool
    {
        if ($this->durable->get(self::COLLECTION, $incident->value) === null || $this->durable->get(self::SEEN_COLLECTION, $incident->value) !== null) {
            return \false;
        }
        $this->resolve($incident);
        return \true;
    }
    /**
     * Returns the open disruptions.
     *
     * @return list<IncidentState> One state per open disruption, in the order of {@see Incident}.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function open(): array
    {
        $open = [];
        foreach (\TuurioId\Core\Diagnostics\Api\Incident::cases() as $incident) {
            $entry = $this->durable->get(self::COLLECTION, $incident->value);
            if ($entry !== null) {
                $open[] = $this->decode($incident, $entry->value);
            }
        }
        return $open;
    }
    /**
     * Sends the first e-mail and stores whether it reached anybody.
     *
     * @param IncidentState $state  The claimed state.
     * @param string        $stored The stored value of the claimed state.
     */
    private function sendFirst(\TuurioId\Core\Diagnostics\Api\IncidentState $state, string $stored): void
    {
        $reached = $this->send($state->incident, UserMessage::IncidentSubject, $state->incident->body($this->tenantLink($state->incident) !== null), 'first');
        $this->durable->replace(self::COLLECTION, $state->incident->value, $stored, $state->afterFirstMail($this->clock->now(), $reached)->encode(), null);
    }
    /**
     * Sends one e-mail about a disruption to the administrators.
     *
     * @param Incident    $incident The disruption.
     * @param UserMessage $subject  The subject line.
     * @param UserMessage $body     The text.
     * @param string      $kind     `first`, `reminder` or `all-clear`, for the log.
     *
     * @return bool True if it reached at least one administrator.
     */
    private function send(\TuurioId\Core\Diagnostics\Api\Incident $incident, UserMessage $subject, UserMessage $body, string $kind, ?int $since = null): bool
    {
        $result = $this->mail->send(AdministratorMail::ALL_BACKEND_ACCOUNTS, null, null, $subject, $body, $this->values($incident, $body, $since));
        $this->logger->notice('tuurio-id.incident.mail', ['incident' => $incident->value, 'kind' => $kind] + $result);
        return $result['sent'] > 0;
    }
    /**
     * Returns the values of the placeholders of a text.
     *
     * @param Incident    $incident The disruption, which decides the links.
     * @param UserMessage $body     The text.
     *
     * @return MailValues The website's address, the provider's name and the links the text names, named
     *                    by what they hold.
     */
    private function values(\TuurioId\Core\Diagnostics\Api\Incident $incident, UserMessage $body, ?int $since = null): MailValues
    {
        $base = $this->site->currentSite()->baseUrl;
        // The first link is the diagnosis, the button of the e-mail; the places of the cause follow.
        $links = [$this->mail->pageAddress(AdminPage::Diagnosis) ?: $base, ...match ($incident->nextStepAt()) {
            'tuurio' => [\TuurioId\Core\Diagnostics\Api\Incident::STATUS_PAGE, \TuurioId\Core\Diagnostics\Api\Incident::supportAddress($this->supportAddress)],
            'tenant' => [(string) $this->tenantLink($incident)],
            default => [],
        }];
        $values = MailValues::none();
        foreach ($body->placeholders() as $placeholder) {
            $values = $values->with($placeholder, match ($placeholder) {
                MessagePlaceholder::WebsiteHost => MessageValues::host($base),
                MessagePlaceholder::WebsiteAddress => $base,
                MessagePlaceholder::Link => array_shift($links) ?? '',
                MessagePlaceholder::Sentence => $since === null ? '' : MessageValues::sentence(UserMessage::IncidentReminderSince, [gmdate('Y-m-d', $since)]),
                default => $placeholder->fixedValue() ?? '',
            });
        }
        return $values;
    }
    /**
     * Returns the address at Tuurio where the next step of a disruption is taken.
     *
     * A disruption of the website's client (its addresses, its access data, its permissions) leads to
     * the clients; the user limit has no target of its own and leads to the start page of the tenant's
     * administration (ANF-KERN-748).
     *
     * @param Incident $incident The disruption.
     *
     * @return string|null The address, or null if the website is not connected or the record cannot be
     *                     read; the e-mail then names the administration without a link (ANF-KERN-505).
     */
    private function tenantLink(\TuurioId\Core\Diagnostics\Api\Incident $incident): ?string
    {
        try {
            return $this->registration->tuurioLink($incident === \TuurioId\Core\Diagnostics\Api\Incident::UserLimit ? TuurioTarget::Administration : TuurioTarget::Clients);
        } catch (\RuntimeException) {
            return null;
        }
    }
    /**
     * Reads a stored state.
     *
     * @param Incident $incident The disruption.
     * @param string   $stored   The stored value.
     *
     * @return IncidentState The state; an unreadable value counts as a disruption found now that was
     *                       not yet mailed, so its e-mail is sent rather than lost.
     */
    private function decode(\TuurioId\Core\Diagnostics\Api\Incident $incident, string $stored): \TuurioId\Core\Diagnostics\Api\IncidentState
    {
        try {
            return \TuurioId\Core\Diagnostics\Api\IncidentState::decode($incident, $stored);
        } catch (InvalidInput) {
            $now = $this->clock->now();
            return new \TuurioId\Core\Diagnostics\Api\IncidentState($incident, $now, null, \false, \false, $now);
        }
    }
}
