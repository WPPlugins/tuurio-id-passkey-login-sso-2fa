<?php

/**
 * Tells every account with backend access that Tuurio refuses `profile`, while it does.
 *
 * Use cases UC-10 (step 5a) and UC-12. Requirements ANF-KERN-143 (an e-mail at the first refusal,
 * then at most one reminder a day while `profile` is missing; at most one e-mail in 24 hours, counted
 * from the last one, also when the state ends and begins again in between; the state ends with a
 * sign-in that asked for `profile`) and ANF-KERN-301 (the restart without `profile` that reports the
 * refusal).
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
 * Keeps the state "profile is missing" and sends the e-mails it allows.
 *
 * {@see self::refused()} is called on every refusal of `profile`. It keeps one state entry and claims
 * the right to send with an indivisible add of a mark: only the request that adds the mark sends, so
 * two refusals at once send one e-mail, and an end and a new beginning within the 24 hours send none. The
 * mark is added for twice {@see self::MAIL_SECONDS}; once the sending is
 * over, it is set to last {@see self::MAIL_SECONDS} from that moment, so the 24 hours count from the
 * e-mail sent, however long the sending took. If that second write fails, the longer mark stays: the
 * next e-mail comes a day later, never too early. The mark stays when the state
 * ends and also when the e-mail reaches nobody; then the next refusal after the 24 hours tries again. {@see self::granted()} ends the state; it sends
 * nothing. The recipients are all
 * usable accounts with backend access ({@see AdministratorMail::ALL_BACKEND_ACCOUNTS}).
 *
 * A forged return with `invalid_scope` from any visitor's own browser can set the state; it then
 * causes at most one e-mail a day and the notice until the next sign-in with `profile`. That residual
 * risk is accepted; the refusal changes nothing else (ANF-KERN-301).
 *
 * Example, where a restart without `profile` began:
 *
 * ```php
 * $notices->refused();
 * ```
 */
final class ProfileNotices
{
    /**
     * Collection of the durable store with the state and the mark of the last e-mail.
     */
    public const COLLECTION = 'profile-missing';
    /**
     * Key of the state.
     */
    public const STATE = 'state';
    /**
     * Key of the mark of the last e-mail.
     */
    public const MAIL = 'mail';
    /**
     * Time from one e-mail on during which no other one goes out (ANF-KERN-143: 24 hours).
     */
    public const MAIL_SECONDS = 86400;
    /**
     * The log, guarded against secrets.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the notices.
     *
     * @param DurableStore       $durable      Holds the state and the mark.
     * @param AdministratorMail  $mail         Sends to the accounts with backend access.
     * @param SiteContext        $site         The website address for the e-mail.
     * @param RegistrationRecord $registration Names the address of the clients at Tuurio, if the website
     *                                         is connected.
     * @param Clock              $clock        The clock.
     * @param LoggerInterface    $logger       The log.
     */
    public function __construct(private readonly DurableStore $durable, private readonly AdministratorMail $mail, private readonly SiteContext $site, private readonly \TuurioId\Core\Diagnostics\Api\RegistrationRecord $registration, private readonly Clock $clock, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Notes a refusal of `profile` and sends the e-mail if one is due.
     *
     * @throws \RuntimeException If the store fails; the caller logs it, the sign-in goes on.
     */
    public function refused(): void
    {
        $now = $this->clock->now();
        $entry = $this->durable->get(self::COLLECTION, self::STATE);
        if ($entry === null) {
            if ($this->durable->add(self::COLLECTION, self::STATE, (new \TuurioId\Core\Diagnostics\Api\ProfileState($now, null))->encode(), null)) {
                $this->logger->warning('tuurio-id.profile.missing', ['next_step' => 'switch on the permission profile for the client of this website at Tuurio']);
            }
            $entry = $this->durable->get(self::COLLECTION, self::STATE);
            if ($entry === null) {
                return;
            }
        }
        if (!$this->durable->add(self::COLLECTION, self::MAIL, (string) $now, $now + 2 * self::MAIL_SECONDS)) {
            return;
        }
        $state = $this->decode($entry->value);
        $first = $state->mailedAt === null;
        $body = $this->tenantLink() !== null ? UserMessage::ProfileMissingBodyLink : UserMessage::ProfileMissingBody;
        $result = $this->mail->send(AdministratorMail::ALL_BACKEND_ACCOUNTS, null, null, $first ? UserMessage::ProfileMissingSubject : UserMessage::ProfileMissingReminderSubject, $body, $this->values($body, $first ? null : $state->since));
        $sentAt = $this->clock->now();
        $this->durable->put(self::COLLECTION, self::MAIL, (string) $sentAt, $sentAt + self::MAIL_SECONDS);
        $this->logger->notice('tuurio-id.profile.mail', ['kind' => $first ? 'first' : 'reminder'] + $result);
        if ($result['sent'] > 0) {
            $this->durable->replace(self::COLLECTION, self::STATE, $entry->value, $state->mailed($sentAt)->encode(), null);
        }
    }
    /**
     * Ends the state after a sign-in that asked for `profile`; the mark of the last e-mail stays.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function granted(): void
    {
        if ($this->durable->get(self::COLLECTION, self::STATE) === null) {
            return;
        }
        $this->durable->delete(self::COLLECTION, self::STATE);
        $this->logger->info('tuurio-id.profile.present');
    }
    /**
     * Returns the state, if `profile` is missing.
     *
     * @return ProfileState|null The state, or null if no refusal is open.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function missing(): ?\TuurioId\Core\Diagnostics\Api\ProfileState
    {
        $entry = $this->durable->get(self::COLLECTION, self::STATE);
        return $entry === null ? null : $this->decode($entry->value);
    }
    /**
     * Returns the values of the placeholders of an e-mail text.
     *
     * @param UserMessage $body The text of the e-mail.
     *
     * @return MailValues The values of the placeholders the text declares, named by what they hold.
     */
    private function values(UserMessage $body, ?int $since = null): MailValues
    {
        $base = $this->site->currentSite()->baseUrl;
        // The administration of the tenant, where the permission is switched on, is the button; the
        // diagnosis follows.
        $links = [...$this->tenantLink() === null ? [] : [(string) $this->tenantLink()], $this->mail->pageAddress(AdminPage::Diagnosis) ?: $base];
        $values = MailValues::none();
        foreach ($body->placeholders() as $placeholder) {
            $values = $values->with($placeholder, match ($placeholder) {
                MessagePlaceholder::WebsiteHost => MessageValues::host($base),
                MessagePlaceholder::WebsiteAddress => $base,
                MessagePlaceholder::Link => array_shift($links) ?? '',
                MessagePlaceholder::Sentence => $since === null ? '' : MessageValues::sentence(UserMessage::ProfileMissingSince, [gmdate('Y-m-d', $since)]),
                default => $placeholder->fixedValue() ?? '',
            });
        }
        return $values;
    }
    /**
     * Returns the address of the clients in the tenant's administration, where the permission of the
     * website's client is switched on (ANF-KERN-748).
     *
     * @return string|null The address, or null if the website is not connected or the record cannot be
     *                     read.
     */
    private function tenantLink(): ?string
    {
        try {
            return $this->registration->tuurioLink(TuurioTarget::Clients);
        } catch (\RuntimeException) {
            return null;
        }
    }
    /**
     * Reads the stored state; one of another form counts as beginning now.
     *
     * @param string $stored The stored form.
     *
     * @return ProfileState The state.
     */
    private function decode(string $stored): \TuurioId\Core\Diagnostics\Api\ProfileState
    {
        try {
            return \TuurioId\Core\Diagnostics\Api\ProfileState::decode($stored);
        } catch (InvalidInput) {
            return new \TuurioId\Core\Diagnostics\Api\ProfileState($this->clock->now(), null);
        }
    }
}
