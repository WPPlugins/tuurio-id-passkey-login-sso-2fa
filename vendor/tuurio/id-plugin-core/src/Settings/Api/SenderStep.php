<?php

/**
 * The step of the setup on the sender details of the e-mails.
 *
 * Use case UC-01 step 8a. Requirements ANF-KERN-742 (a), (d), (e) (the step after the own account is
 * connected, with the field of the sender details, the address of the imprint, a preview and three
 * ways on, each of which goes on; one entry for every area; the address of the imprint only for the
 * areas it belongs to), ANF-KERN-607 (the setup does not require the design of the e-mails),
 * ANF-KERN-616 (10), (11) and ANF-KERN-615 (one write path).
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
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SiteAreas;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Settings\Internal\SiteChoices;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Shows and takes the step "Sender of your e-mails".
 *
 * The step offers three ways, and each goes on to the next step of the setup:
 *
 * - "Save and continue" stores the sender details for every area that lacks them, and the address of
 *   the imprint for the one area whose website it belongs to ({@see CoreSettings::imprintArea()}); the
 *   other areas keep their open item until they have details of their own (ANF-KERN-742 (e)).
 * - "Do this later" stores the time of the choice; the setup no longer leads to the step, the open
 *   item of the start page stays (ANF-KERN-742 (a)).
 * - "I do not need sender details" confirms that for every area that lacks them (ANF-KERN-742 (b)).
 *
 * What an area has already keeps its value: the step fills in what is missing and never overwrites. A
 * refused entry comes back once with its message, for this session only.
 */
final class SenderStep
{
    /**
     * Purpose of the protection value of the form.
     */
    public const PURPOSE = 'setup_sender';
    /**
     * Field of the sender details.
     */
    public const SENDER_FIELD = 'tuurio-id-sender';
    /**
     * Field of the address of the imprint.
     */
    public const IMPRINT_FIELD = 'tuurio-id-imprint';
    /**
     * Field of the way on the administrator chose.
     */
    public const CHOICE_FIELD = 'tuurio-id-sender-choice';
    /**
     * Way on: save the entries and continue.
     */
    public const SAVE = 'save';
    /**
     * Way on: do this later.
     */
    public const LATER = 'later';
    /**
     * Way on: no sender details are needed.
     */
    public const NONE = 'none';
    /**
     * Validity of the protection value: two hours, like the other steps of the setup.
     */
    public const FORM_SECONDS = 7200;
    /**
     * How long a refused entry waits for the next view of the step.
     */
    private const STATE_SECONDS = 600;
    /**
     * The largest body of the form: the details with their room to spare.
     */
    private const MAX_BODY_BYTES = 16384;
    /**
     * The guarded logger.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the step.
     *
     * @param CoreSettings     $settings   The stored settings.
     * @param SettingsWriter   $writer     The one write path (ANF-KERN-615).
     * @param AccountDirectory $accounts   Who administers the installation.
     * @param HostSessions     $sessions   The current session.
     * @param ShortLivedStore  $store      Keeps a refused entry for the next view.
     * @param FormTokens       $formTokens The protection values of the form.
     * @param SiteContext      $site       The current website, for the pages an answer leads to.
     * @param SiteAreas        $areas      The areas of the installation.
     * @param CoreResponses    $responses  The answers.
     * @param Clock            $clock      The time of "Do this later".
     * @param LoggerInterface  $logger     The log; the step of the setup is an event the start page
     *                                     shows (ANF-KERN-638 (c)).
     */
    public function __construct(private readonly \TuurioId\Core\Settings\Api\CoreSettings $settings, private readonly \TuurioId\Core\Settings\Api\SettingsWriter $writer, private readonly AccountDirectory $accounts, private readonly HostSessions $sessions, private readonly ShortLivedStore $store, private readonly FormTokens $formTokens, private readonly SiteContext $site, private readonly SiteAreas $areas, private readonly CoreResponses $responses, private readonly Clock $clock, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Tells whether the setup leads to the step.
     *
     * @return bool True while an area lacks sender details and nobody chose "Do this later"
     *              ({@see CoreSettings::senderStepDueIn()}).
     *
     * @throws \RuntimeException If the settings or the areas cannot be read.
     */
    public function due(): bool
    {
        return \TuurioId\Core\Settings\Api\CoreSettings::senderStepDueIn($this->settings->snapshot(), $this->areaIds());
    }
    /**
     * Returns what the step shows.
     *
     * @param ServerRequestInterface $request The request of the page.
     *
     * @return SenderStepPage|null The step, or null for an account that is no administrator of the
     *                             installation.
     *
     * @throws \RuntimeException If a protection value cannot be stored.
     */
    public function page(ServerRequestInterface $request): ?\TuurioId\Core\Settings\Api\SenderStepPage
    {
        $current = $this->sessions->current();
        if ($current === null || !$this->accounts->status($current->account)->administersInstallation()) {
            return null;
        }
        $kept = $this->store->take(self::stateKey($current->id));
        $state = [];
        if ($kept !== null) {
            try {
                $state = StrictJson::decodeObject($kept);
            } catch (InvalidInput) {
                $state = [];
            }
        }
        $errors = [];
        foreach (is_array($state['e'] ?? null) ? $state['e'] : [] as $field => $message) {
            $known = is_string($message) ? UserMessage::tryFrom($message) : null;
            if ($known !== null && in_array($field, [self::SENDER_FIELD, self::IMPRINT_FIELD], \true)) {
                $errors[$field] = $known;
            }
        }
        return new \TuurioId\Core\Settings\Api\SenderStepPage($this->formTokens->issue($request, self::PURPOSE, $current->id, self::FORM_SECONDS), is_string($state['s'] ?? null) ? $state['s'] : '', is_string($state['i'] ?? null) ? $state['i'] : '', $errors, count($this->areaIds()) > 1);
    }
    /**
     * Takes the form of the step.
     *
     * @param ServerRequestInterface $request   The submission of the form.
     * @param string                 $setupPage The step's page; a refused entry leads back there.
     * @param string                 $nextPage  The next page of the setup; every way on leads there.
     *
     * @return ResponseInterface The redirect to the next page; to the step's page with the refused
     *                           entry; with {@see UserMessage::SetupExpired} for an expired, used or
     *                           foreign form or an account that is no administrator of the
     *                           installation; with {@see UserMessage::SetupSaveFailed} if nothing
     *                           could be stored.
     */
    public function submit(ServerRequestInterface $request, string $setupPage, string $nextPage): ResponseInterface
    {
        $back = $this->target($setupPage);
        $next = $this->target($nextPage);
        try {
            try {
                $fields = FormFields::fromPost($request, [FormTokens::FIELD, self::SENDER_FIELD, self::IMPRINT_FIELD, self::CHOICE_FIELD], self::MAX_BODY_BYTES);
            } catch (InvalidInput) {
                return $this->responses->withMessage($back, UserMessage::SetupExpired);
            }
            $issuedFor = $this->formTokens->redeem($request, self::PURPOSE, $fields[FormTokens::FIELD] ?? '');
            $current = $this->sessions->current();
            if ($issuedFor === null || $current === null || !hash_equals($issuedFor, $current->id) || !$this->accounts->status($current->account)->administersInstallation()) {
                $this->logger->notice('tuurio-id.setup.refused', ['reason' => 'sender details: protection value or rights missing']);
                return $this->responses->withMessage($back, UserMessage::SetupExpired);
            }
            $context = ['account' => $current->account->id, 'pool' => $current->account->pool];
            $choice = $fields[self::CHOICE_FIELD] ?? '';
            $ids = $this->areaIds();
            if ($choice === self::LATER) {
                $now = $this->clock->now();
                $this->writer->change(static fn(array $stored): array => [\TuurioId\Core\Settings\Api\CoreSettings::MAIL_SENDER_LATER => $now]);
                $this->logger->info('tuurio-id.setup.sender-later', $context);
                return $this->responses->redirect($next);
            }
            if ($choice === self::NONE) {
                $this->writer->change(static fn(array $stored): array => [\TuurioId\Core\Settings\Api\CoreSettings::MAIL_SENDER_NONE => self::filled($stored, \TuurioId\Core\Settings\Api\CoreSettings::MAIL_SENDER_NONE, \TuurioId\Core\Settings\Api\CoreSettings::senderMissingIn($stored, $ids), $ids, \true)]);
                $this->logger->info('tuurio-id.setup.sender-not-needed', $context);
                return $this->responses->redirect($next);
            }
            if ($choice !== self::SAVE) {
                return $this->responses->withMessage($back, UserMessage::SetupExpired);
            }
            $sender = trim(str_replace(["\r\n", "\r"], "\n", $fields[self::SENDER_FIELD] ?? ''));
            // An entry without a scheme is read with `https://` in front, as the settings read it.
            $imprint = \TuurioId\Core\Settings\Api\CoreSettings::imprintAddress(trim($fields[self::IMPRINT_FIELD] ?? ''));
            $definition = \TuurioId\Core\Settings\Api\SettingsCatalog::find(\TuurioId\Core\Settings\Api\CoreSettings::MAIL_FOOTER);
            $address = \TuurioId\Core\Settings\Api\SettingsCatalog::find(\TuurioId\Core\Settings\Api\CoreSettings::MAIL_IMPRINT);
            $errors = [];
            if ($sender === '') {
                $errors[self::SENDER_FIELD] = UserMessage::FieldRequired->value;
            } elseif ($definition === null || !$definition->accepts($sender)) {
                $errors[self::SENDER_FIELD] = UserMessage::FieldInvalid->value;
            }
            $imprintArea = null;
            if ($imprint !== '') {
                $imprintArea = SiteChoices::imprintArea($imprint, $this->areas);
                if ($address === null || !$address->accepts($imprint) || $imprintArea === null) {
                    // Only a page of this website over HTTPS (ANF-KERN-616 (3)); the message names the
                    // address every accepted entry starts with.
                    $errors[self::IMPRINT_FIELD] = UserMessage::ImprintNotOwnSite->value;
                }
            }
            if ($errors !== []) {
                $this->store->put(self::stateKey($current->id), StrictJson::encode(['e' => $errors, 's' => $sender, 'i' => $imprint]), self::STATE_SECONDS);
                return $this->responses->redirect($back);
            }
            $this->writer->change(static function (array $stored) use ($sender, $imprint, $imprintArea, $ids): array {
                $missing = array_values(array_filter($ids, static fn(string $id): bool => \TuurioId\Core\Settings\Api\CoreSettings::valueIn($stored, \TuurioId\Core\Settings\Api\CoreSettings::MAIL_FOOTER, $id) === null));
                $fields = [\TuurioId\Core\Settings\Api\CoreSettings::MAIL_FOOTER => self::filled($stored, \TuurioId\Core\Settings\Api\CoreSettings::MAIL_FOOTER, $missing, $ids, $sender)];
                if ($imprintArea !== null && \TuurioId\Core\Settings\Api\CoreSettings::valueIn($stored, \TuurioId\Core\Settings\Api\CoreSettings::MAIL_IMPRINT, $imprintArea) === null) {
                    $fields[\TuurioId\Core\Settings\Api\CoreSettings::MAIL_IMPRINT] = self::filled($stored, \TuurioId\Core\Settings\Api\CoreSettings::MAIL_IMPRINT, [$imprintArea], $ids, $imprint);
                }
                return $fields;
            });
            $this->logger->info('tuurio-id.setup.sender-saved', $context + ['imprint' => $imprintArea !== null]);
            return $this->responses->redirect($next);
        } catch (\Throwable $unexpected) {
            $this->logger->error('tuurio-id.setup.unexpected-error', ['error' => $unexpected::class]);
            return $this->responses->withMessage($back, UserMessage::SetupSaveFailed);
        }
    }
    /**
     * Gives the stored form of a setting of the area with a value filled in for some areas.
     *
     * @param array<string, mixed> $stored The settings as stored.
     * @param string               $name   The setting.
     * @param list<string>         $fill   The areas that get the value.
     * @param list<string>         $ids    Every area of the installation.
     * @param string|bool          $value  The value.
     *
     * @return mixed The one value if every area then has it, otherwise the map from every area with a
     *               value to that value; the stored value where nothing is to fill in.
     */
    private static function filled(array $stored, string $name, array $fill, array $ids, string|bool $value): mixed
    {
        if ($fill === []) {
            return $stored[$name] ?? null;
        }
        $map = [];
        foreach ($ids as $id) {
            $current = in_array($id, $fill, \true) ? $value : \TuurioId\Core\Settings\Api\CoreSettings::valueIn($stored, $name, $id);
            $setting = \TuurioId\Core\Settings\Api\SettingsCatalog::find($name);
            if ($current !== null && $current !== $setting?->default) {
                $map[$id] = $current;
            }
        }
        $values = array_values(array_unique(array_map(static fn(mixed $one): string => StrictJson::encode([$one]), $map)));
        return count($map) === count($ids) && count($values) === 1 ? $value : $map;
    }
    /**
     * Lists the identifiers of the areas.
     *
     * @return list<string> The areas, the main area first.
     *
     * @throws \RuntimeException If the binding fails.
     */
    private function areaIds(): array
    {
        return SiteChoices::activeIds($this->areas);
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
    /**
     * Returns the key under which a refused entry waits.
     *
     * @param string $sessionId The session.
     *
     * @return string The key of the short-lived store.
     */
    private static function stateKey(string $sessionId): string
    {
        return 'tuurio-id:sender-step:' . hash('sha256', $sessionId);
    }
}
