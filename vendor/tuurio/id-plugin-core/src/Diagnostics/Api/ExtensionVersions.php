<?php

/**
 * The installed versions of the other extensions that take hold of the sign-in, and the time to decide.
 *
 * Use cases UC-03 (step 2) and UC-04. Requirements of the system bindings that keep the installed
 * version of every detected extension, compare it and give the administrators a time to decide about
 * a version that is not approved, for example ANF-WP-216, with ANF-KERN-631 (what happens is logged)
 * and ANF-KERN-703 (the core holds no term of a host system: which extensions there are, which
 * version is approved and what an extension does, the binding says).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AdministratorMail;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\MessageValues;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Stores the version of every extension the binding detects at its first detection, notes a new
 * version, mails the administrators once per version that needs a decision, with the day it should be
 * decided by, and reminds them once a week after that day.
 *
 * The binding hands in all detected extensions whenever it looks: at its periodic run and after an
 * update. For each it says whether the installed version needs a decision now. What follows:
 *
 * - An extension seen for the first time is stored with its version and the time.
 * - A version that differs from the stored one replaces it; what was mailed for the old version no
 *   longer counts, so the new version is mailed anew if it needs a decision.
 * - A version that needs a decision is mailed once, several extensions of one look in one e-mail. The
 *   day to decide by is {@see self::DEADLINE} seconds after that e-mail.
 * - From that day on the administrators are reminded every {@see self::REMINDER} seconds while the
 *   decision is open.
 * - A version that no longer needs a decision, because it was decided or because an update of the
 *   plugin approves it, ends notice and reminder at the next look.
 * - An extension that is no longer detected is forgotten.
 *
 * Nothing here switches anything off: the service stores, compares and mails.
 *
 * Every step that leads to an e-mail is written with the store's `replace()` before the e-mail is
 * sent, so of two requests that look at the same moment exactly one sends it. If the e-mail reaches
 * nobody, the step is taken back and the next look tries again.
 *
 * Errors: `\RuntimeException` of the binding's store passes through. Side effects: entries in
 * {@see self::COLLECTION}, e-mails, log entries.
 *
 * Example:
 *
 * ```php
 * $versions = new ExtensionVersions($durable, $administratorMail, $clock, $logger);
 * $versions->look(
 *     ['shield' => ['version' => '4.3.0', 'pending' => true, 'sentence' => 'Shield 4.3.0 is newer than the tested 4.2.1.']],
 *     'https://shop.example',
 *     'https://shop.example/admin/extensions',
 *     static fn(int $time): string => gmdate('Y-m-d', $time),
 * );
 * ```
 */
final class ExtensionVersions
{
    /**
     * The collection of the durable store: one entry per detected extension.
     */
    public const COLLECTION = 'extension-versions';
    /**
     * Seconds from the e-mail about a version to the day it should be decided by: 14 days.
     */
    public const DEADLINE = 1209600;
    /**
     * Seconds between two reminders after that day: one week.
     */
    public const REMINDER = 604800;
    /**
     * How many entries one page of the collection holds.
     */
    private const PAGE = 100;
    /**
     * The log, guarded so that a failing log changes no answer.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the service.
     *
     * @param DurableStore      $durable The binding's durable store.
     * @param AdministratorMail $mail    The e-mail to the administrators.
     * @param Clock             $clock   The binding's clock.
     * @param LoggerInterface   $logger  The core's log.
     */
    public function __construct(private readonly DurableStore $durable, private readonly AdministratorMail $mail, private readonly Clock $clock, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Takes the extensions detected now, stores and compares their versions and sends what is due.
     *
     * Each extension due gets an e-mail of its own: its name and version in the subject, the version
     * tested with the sign-in service, the day to decide by and its page as the button.
     *
     * @param array<int|string, array{version: string, pending: bool, name: string, approved: string}> $extensions By
     *                                               the binding's identifier of an extension (PHP keeps
     *                                               one made of digits as a number): the installed
     *                                               version (an empty text if it cannot be read),
     *                                               whether this version needs a decision now, the
     *                                               extension's name and the version tested with the
     *                                               sign-in service. All detected extensions, not only
     *                                               the changed ones.
     * @param string                                                                     $websiteAddress The
     *                                               website's address for the e-mails.
     * @param string                                                                     $listAddress    The
     *                                               address of the binding's page with the extensions.
     * @param \Closure(int): string                                                      $date           Writes
     *                                               a time as a day in the way of the website, for the
     *                                               day to decide by.
     *
     * @return array{first: int, reminded: int} How many extensions were mailed for the first time for
     *                                          their version, and how many were reminded of.
     *
     * @throws \RuntimeException If the binding's store fails.
     */
    public function look(array $extensions, string $websiteAddress, string $listAddress, \Closure $date): array
    {
        $now = $this->clock->now();
        $keys = [];
        $first = [];
        $reminders = [];
        foreach ($extensions as $id => $extension) {
            $id = (string) $id;
            $key = self::key($id);
            $keys[$key] = \true;
            $entry = $this->durable->get(self::COLLECTION, $key);
            $state = $entry === null ? null : self::decode($entry->value);
            if ($entry === null || $state === null) {
                $state = ['id' => $id, 'version' => $extension['version'], 'first' => $now, 'since' => $now, 'noticed' => null, 'reminded' => null];
                $stored = self::encode($state);
                if ($entry !== null) {
                    // An entry that cannot be read is replaced: the extension counts as seen now.
                    $this->durable->put(self::COLLECTION, $key, $stored, null);
                } elseif (!$this->durable->add(self::COLLECTION, $key, $stored, null)) {
                    // Another request stores it at this moment and goes on from there.
                    continue;
                }
            } else {
                $stored = $entry->value;
            }
            $next = $state;
            if ($state['version'] !== $extension['version']) {
                $next = ['id' => $id, 'version' => $extension['version'], 'first' => $state['first'], 'since' => $now, 'noticed' => null, 'reminded' => null];
                $this->logger->info('tuurio-id.extension-version.changed', ['extension' => $id, 'version' => $extension['version']]);
            }
            $kind = null;
            if (!$extension['pending']) {
                if ($next['noticed'] !== null) {
                    $this->logger->info('tuurio-id.extension-version.ended', ['extension' => $id]);
                }
                $next['noticed'] = null;
                $next['reminded'] = null;
            } elseif ($next['noticed'] === null) {
                $next['noticed'] = $now;
                $kind = 'first';
            } elseif ($now >= $next['noticed'] + self::DEADLINE && $now >= ($next['reminded'] ?? 0) + self::REMINDER) {
                $kind = 'reminder';
            }
            $before = self::encode($next);
            if ($kind === 'reminder') {
                $next['reminded'] = $now;
            } elseif ($kind === 'first') {
                $before = self::encode(['noticed' => null] + $next);
            }
            $after = self::encode($next);
            if ($after === $stored) {
                continue;
            }
            if (!$this->durable->replace(self::COLLECTION, $key, $stored, $after, null)) {
                // Another request changed the entry at this moment; it sends what is due.
                continue;
            }
            if ($kind === 'first') {
                $first[$key] = ['parameters' => $this->values($id, $extension, \true, $date($now + self::DEADLINE), $websiteAddress, $listAddress), 'after' => $after, 'before' => $before];
            } elseif ($kind === 'reminder') {
                $reminders[$key] = ['parameters' => $this->values($id, $extension, \false, $date((int) $next['noticed'] + self::DEADLINE), $websiteAddress, $listAddress), 'after' => $after, 'before' => $before];
            }
        }
        $this->forgetAllBut($keys);
        return ['first' => $this->send($first, 'first', UserMessage::ExtensionVersionMailSubject, UserMessage::ExtensionVersionMailBody), 'reminded' => $this->send($reminders, 'reminder', UserMessage::ExtensionVersionReminderSubject, UserMessage::ExtensionVersionReminderBody)];
    }
    /**
     * Returns what is stored about every extension, for the binding's pages and notices.
     *
     * @return array<int|string, array{version: string, first: int, since: int, noticed: int|null, deadline: int|null, reminded: int|null}>
     *         By the binding's identifier (PHP keeps one made of digits as a number): the stored version, when the extension was first detected,
     *         since when it has this version, when the version was mailed as needing a decision (null
     *         while it needs none), the day to decide by (null likewise) and the time of the last
     *         reminder.
     *
     * @throws \RuntimeException If the binding's store fails.
     */
    public function known(): array
    {
        $known = [];
        $after = null;
        do {
            $page = $this->durable->entries(self::COLLECTION, $after, self::PAGE);
            foreach ($page as $entry) {
                $after = $entry->key;
                $state = self::decode($entry->value);
                if ($state !== null) {
                    $known[$state['id']] = ['version' => $state['version'], 'first' => $state['first'], 'since' => $state['since'], 'noticed' => $state['noticed'], 'deadline' => $state['noticed'] === null ? null : $state['noticed'] + self::DEADLINE, 'reminded' => $state['reminded']];
                }
            }
        } while (count($page) === self::PAGE);
        return $known;
    }
    /**
     * Sends one e-mail per extension of one kind and takes the step of an extension back if its
     * e-mail reached nobody; one e-mail per extension and version, as before.
     *
     * @param array<string, array{parameters: list<string>, after: string, before: string}> $due By key of
     *                                                      the store: the values of the e-mail, the
     *                                                      entry as written and the entry to go back to.
     * @param string                                                                $kind       `first`
     *                                                      or `reminder`, for the log.
     * @param UserMessage                                                           $subject    The
     *                                                      subject.
     * @param UserMessage                                                           $body       The text.
     *
     * @return int How many extensions were mailed; 0 if none was due or nobody got an e-mail.
     *
     * @throws \RuntimeException If the binding's store fails.
     */
    private function send(array $due, string $kind, UserMessage $subject, UserMessage $body): int
    {
        $mailed = 0;
        foreach ($due as $key => $step) {
            $result = $this->mail->send(AdministratorMail::ALL_BACKEND_ACCOUNTS, null, null, $subject, $body, $step['parameters']);
            $this->logger->warning('tuurio-id.extension-version.reported', ['kind' => $kind, 'extensions' => 1, 'sent' => $result['sent'], 'failed' => $result['failed']]);
            if ($result['sent'] > 0) {
                $mailed++;
                continue;
            }
            // No administrator got it: the next look tries again.
            $this->durable->replace(self::COLLECTION, (string) $key, $step['after'], $step['before'], null);
        }
        return $mailed;
    }
    /**
     * Returns the values of the e-mail about one extension: its name and version, what was tested,
     * the day to decide by and its page (ANF-WP-216).
     *
     * @param string                                                                     $id             The binding's identifier.
     * @param array{version: string, pending: bool, name: string, approved: string} $extension      The extension.
     * @param bool                                                                       $first          True for the first e-mail, false for the reminder.
     * @param string                                                                     $day            The day to decide by, as the website writes it.
     * @param string                                                                     $websiteAddress The website's address.
     * @param string                                                                     $listAddress    The address of the binding's page with the extensions.
     *
     * @return list<string> The values in the order of the text's placeholders.
     */
    private function values(string $id, array $extension, bool $first, string $day, string $websiteAddress, string $listAddress): array
    {
        $tested = $extension['version'] === '' ? MessageValues::sentence(UserMessage::ExtensionVersionUnreadable, [$extension['name'], $extension['approved']]) : MessageValues::sentence(UserMessage::ExtensionVersionInstalled, [$extension['name'], $extension['version'], $extension['approved']]);
        $named = \TuurioId\Core\Diagnostics\Api\ExtensionNotices::named($extension);
        $page = $this->mail->extensionAddress($id) ?: $listAddress;
        $host = MessageValues::host($websiteAddress);
        return $first ? [$host, $named, MessageValues::provider(), $websiteAddress, $tested, $day, $page, $listAddress] : [$host, $named, $websiteAddress, $day, $tested, $page, $listAddress, MessageValues::provider()];
    }
    /**
     * Forgets every extension that is no longer detected.
     *
     * @param array<string, true> $keys The keys of the extensions detected now.
     *
     * @throws \RuntimeException If the binding's store fails.
     */
    private function forgetAllBut(array $keys): void
    {
        $after = null;
        do {
            $page = $this->durable->entries(self::COLLECTION, $after, self::PAGE);
            foreach ($page as $entry) {
                $after = $entry->key;
                if (!isset($keys[$entry->key])) {
                    $this->durable->delete(self::COLLECTION, $entry->key);
                }
            }
        } while (count($page) === self::PAGE);
    }
    /**
     * Returns the key of the store for an identifier: the identifier itself where the store takes it,
     * otherwise its hash, because a binding's identifier may be longer or hold other characters than a
     * key of the store allows.
     *
     * @param string $id The binding's identifier.
     *
     * @return string The key.
     */
    private static function key(string $id): string
    {
        return preg_match('/^[\x21-\x7e]{1,100}$/D', $id) === 1 && !str_starts_with($id, 'sha256:') ? $id : 'sha256:' . hash('sha256', $id);
    }
    /**
     * Writes an entry as the text the store keeps, always with the same order of its fields, so that
     * two equal entries are equal texts.
     *
     * @param array{id: string, version: string, first: int, since: int, noticed: int|null, reminded: int|null} $state The entry.
     *
     * @return string The text.
     */
    private static function encode(array $state): string
    {
        return json_encode(['id' => $state['id'], 'version' => $state['version'], 'first' => $state['first'], 'since' => $state['since'], 'noticed' => $state['noticed'], 'reminded' => $state['reminded']], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_INVALID_UTF8_SUBSTITUTE);
    }
    /**
     * Reads an entry of the store.
     *
     * @param string $value The stored text.
     *
     * @return array{id: string, version: string, first: int, since: int, noticed: int|null, reminded: int|null}|null
     *         The entry, or null if the text is none.
     */
    private static function decode(string $value): ?array
    {
        $read = json_decode($value, \true);
        if (!is_array($read)) {
            return null;
        }
        $id = $read['id'] ?? null;
        $version = $read['version'] ?? null;
        $first = $read['first'] ?? null;
        $since = $read['since'] ?? null;
        $noticed = $read['noticed'] ?? null;
        $reminded = $read['reminded'] ?? null;
        if (!is_string($id) || !is_string($version) || !is_int($first) || !is_int($since) || !($noticed === null || is_int($noticed)) || !($reminded === null || is_int($reminded))) {
            return null;
        }
        return ['id' => $id, 'version' => $version, 'first' => $first, 'since' => $since, 'noticed' => $noticed, 'reminded' => $reminded];
    }
}
