<?php

/**
 * The other extensions of the system that can affect the sign-in: the e-mail to the administrators
 * when one becomes active, and whether an administrator has looked at it.
 *
 * Use cases UC-03 and UC-08. Requirements of the system bindings that name the other extensions in
 * mail a new one and let an administrator decide how to go on with it, for example ANF-WP-211
 * (e-mail for a new plugin) and ANF-WP-217 (the decision), with ANF-KERN-429
 * (protection value), ANF-KERN-631 (the notice, the decision and every refusal are logged) and
 * ANF-KERN-703 (the core holds no term of a host system: which extensions there are and what they
 * do, the binding says).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AdministratorMail;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\MailLayout;
use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Mails every account with access to the administration once per extension that became active, and
 * keeps per extension whether an administrator of the installation settled it.
 *
 * The binding reports the extensions that are active now and can affect the sign-in, whenever it
 * looks: when its system tells it of an activation, and at its periodic run for every other way an
 * extension becomes active. An extension reported for the first time is mailed, several of one report
 * in one e-mail; an extension that is reported again is not; one that is no longer reported is
 * forgotten, so that it is mailed again, and open again, when it comes back. Nothing is refused or
 * switched off.
 *
 * An extension the binding names as needing it waits for the decision of an administrator
 * ({@see self::choose()}): one of the ways of {@see ExtensionDecision::WAYS}. The decision holds for
 * the version and the findings the extension had then ({@see self::decisions()}): with a finding it
 * did not have, a version the binding no longer counts as covered or a way that is no longer
 * offered it falls back without anybody acting. The core cannot check what the administrator did;
 * it keeps and logs their decision.
 *
 * Why the list is kept here and not compared by the binding: the store's `add()` writes only if the
 * entry is not there yet, so two requests that report the same extension at the same time send one
 * e-mail, not two; and a decision is written with `replace()` against the value read, so two
 * decisions at once do not overwrite each other unseen.
 *
 * A value stored by an earlier version, which only said that an administrator had looked at the
 * extension, names no way and no version and is no decision.
 *
 * Errors: `\RuntimeException` of the binding's store passes through. Side effects: entries in the
 * collection {@see self::COLLECTION}, e-mails, log entries.
 *
 * Example:
 *
 * ```php
 * $notices = new ExtensionNotices($durable, $administratorMail, $formTokens, $sessions, $accounts, $clock, $logger);
 * $notices->report(['second-step' => 'The extension Second Step adds a second step to the login.'], 'https://shop.example', 'https://shop.example/admin/extensions');
 * $held = $notices->decisions(['second-step' => ['findings' => [], 'version' => '1.2.0', 'ways' => [ExtensionDecision::WAY_CONTINUE]]], static fn(string $id, string $then, string $now): bool => $then === $now);
 * ```
 */
final class ExtensionNotices
{
    /**
     * The collection of the durable store: one entry per known extension, the identifier as its key.
     */
    public const COLLECTION = 'extension-notices';
    /**
     * The purpose of the protection value of the form that decides about an extension.
     */
    public const PURPOSE = 'extension-notices';
    /**
     * The field that names the extension of the decision.
     */
    public const ID_FIELD = 'tuurio-id-extension';
    /**
     * The field that names the way of a decision, one of {@see ExtensionDecision::WAYS}.
     */
    public const WAY_FIELD = 'tuurio-id-extension-way';
    /**
     * The field that confirms with the value `1` that the warning was read.
     */
    public const CONFIRM_FIELD = 'tuurio-id-extension-confirmed';
    /**
     * How long the form stays valid, in seconds.
     */
    public const FORM_SECONDS = 1800;
    /**
     * The largest body of the form, in bytes.
     */
    public const MAX_BODY_BYTES = 4096;
    /**
     * How many entries one page of the collection holds.
     */
    private const PAGE = 100;
    /**
     * How often a decision retries when another one changed the value meanwhile.
     */
    private const ATTEMPTS = 3;
    /**
     * The log, guarded so that a failing log changes no answer.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the service.
     *
     * @param DurableStore      $durable    The binding's durable store.
     * @param AdministratorMail $mail       The e-mail to the administrators.
     * @param FormTokens        $formTokens The protection values of forms.
     * @param HostSessions      $sessions   The binding's sessions, for the account that decides.
     * @param AccountDirectory  $accounts   The binding's accounts, for its rights.
     * @param Clock             $clock      The binding's clock.
     * @param LoggerInterface   $logger     The core's log.
     */
    public function __construct(private readonly DurableStore $durable, private readonly AdministratorMail $mail, private readonly FormTokens $formTokens, private readonly HostSessions $sessions, private readonly AccountDirectory $accounts, private readonly Clock $clock, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Takes the extensions that are active now and mails those reported for the first time, except
     * those the binding hands in without an e-mail.
     *
     * One new extension gets an e-mail of its own: its name and version in the subject, what it
     * means and what to do in paragraphs of their own, and its page as the button. Several new at
     * once come in one e-mail (ANF-WP-211), each with its name, what it means and what to do, and the
     * list of the other extensions as the button. New entries that lead to the same page of the
     * binding and read the same (name, version, what it means, what to do, whether it needs a
     * decision) stand in the e-mail once, so a binding can hand in one entry per kind of conflict and
     * mail each kind once without naming an extension twice; entries of different pages, or without
     * a page, are never merged.
     *
     * @param array<int|string, array{name: string, version: string, meaning: string, next: string, decision: bool, mail?: bool}> $active
     *        By the binding's identifier of an extension (PHP keeps one made of digits as a number):
     *        its name, its installed version (an empty text if it cannot be read), what it means for
     *        the sign-in and what to do, as sentences of the binding in the words of a layperson,
     *        whether it needs a decision of the administrators, and whether it is mailed when it is new
     *        (default true; false keeps it without an e-mail). All active extensions that can affect
     *        the sign-in, not only the new ones.
     * @param string $websiteAddress The website's address for the e-mail.
     * @param string $listAddress    The address of the binding's list of the other extensions.
     *
     * @return int How many entries the e-mail named now; 0 if none is new or no administrator got the
     *             e-mail, in which case the next report tries again.
     *
     * @throws \RuntimeException If the binding's store fails.
     */
    public function report(array $active, string $websiteAddress, string $listAddress): int
    {
        $this->forgetAllBut($active);
        $new = [];
        foreach ($active as $id => $extension) {
            // An extension the binding hands in without an e-mail is kept, so that its decision stays,
            // and is never mailed (ANF-WP-211: an e-mail only for a measured conflict).
            if ($this->durable->add(self::COLLECTION, (string) $id, (string) $this->clock->now(), null) && ($extension['mail'] ?? \true)) {
                $new[(string) $id] = $extension;
            }
        }
        if ($new === []) {
            return 0;
        }
        // New entries of one extension that read the same, such as one handed in once per kind of
        // conflict, stand in the e-mail once: by the first identifier that carries them. One extension
        // means one page of the binding; entries without a page are never merged, and two extensions
        // with the same name and texts stay two.
        $mailed = [];
        foreach ($new as $id => $extension) {
            $page = $this->mail->extensionAddress((string) $id);
            $same = ($page === '' ? "\x00" . $id : $page) . "\n" . self::named($extension) . "\n" . $extension['meaning'] . "\n" . $extension['next'] . "\n" . ($extension['decision'] ? '1' : '0');
            $mailed[$same] ??= [$id, $extension];
        }
        $mailed = array_column(array_values($mailed), 1, 0);
        if (count($mailed) === 1) {
            $id = (string) array_key_first($mailed);
            $extension = $mailed[$id];
            $result = $this->mail->send(AdministratorMail::ALL_BACKEND_ACCOUNTS, null, null, $extension['decision'] ? UserMessage::ExtensionMailSubject : UserMessage::ExtensionMailInfoSubject, UserMessage::ExtensionMailBody, MailValues::website($websiteAddress)->with(MessagePlaceholder::ExtensionName, self::named($extension))->with(MessagePlaceholder::ExtensionList, $extension['meaning'])->with(MessagePlaceholder::ExtensionList, $extension['next'])->with(MessagePlaceholder::Link, $this->mail->extensionAddress($id) ?: $listAddress)->with(MessagePlaceholder::Link, $listAddress));
        } else {
            $blocks = array_map(static fn(array $extension): string => self::named($extension) . ': ' . $extension['meaning'] . ' ' . $extension['next'], $mailed);
            $result = $this->mail->send(
                AdministratorMail::ALL_BACKEND_ACCOUNTS,
                null,
                null,
                UserMessage::ExtensionMailSeveralSubject,
                UserMessage::ExtensionMailSeveralBody,
                // One plugin per line of the list (draft of the mails, rule N-3).
                MailValues::website($websiteAddress)->with(MessagePlaceholder::Number, (string) count($mailed))->with(MessagePlaceholder::ExtensionList, MailLayout::listOf($blocks))->with(MessagePlaceholder::Link, $listAddress)
            );
        }
        $this->logger->notice('tuurio-id.extension-notices.reported', ['extensions' => implode(',', array_keys($new)), 'sent' => $result['sent'], 'failed' => $result['failed']]);
        if ($result['sent'] === 0) {
            // No administrator got it: the next report tries again.
            foreach (array_keys($new) as $id) {
                $this->durable->delete(self::COLLECTION, $id);
            }
            return 0;
        }
        return count($mailed);
    }
    /**
     * Names an extension with its version for an e-mail.
     *
     * @param array{name: string, version: string} $extension The extension.
     *
     * @return string Its name, followed by its version where it is known.
     */
    public static function named(array $extension): string
    {
        return trim($extension['name'] . ' ' . $extension['version']);
    }
    /**
     * Issues the protection value for the extension version and findings shown (ANF-WP-217).
     *
     * @param ServerRequestInterface $request The request of the page.
     * @param string $id The displayed extension.
     * @param string $version Its displayed version.
     * @param list<string> $findings Its displayed findings.
     *
     * @return FormToken The value for the hidden field {@see FormTokens::FIELD} and the cookie that binds
     *                   it to the browser; the form also names the extension in {@see self::ID_FIELD}
     *                   and the way in {@see self::WAY_FIELD}.
     */
    public function form(ServerRequestInterface $request, string $id, string $version, array $findings): FormToken
    {
        return $this->formTokens->issue($request, self::PURPOSE, self::snapshot($id, $version, $findings), self::FORM_SECONDS);
    }
    /**
     * Returns the decisions that hold now, and takes back those that do not hold any more.
     *
     * A decision holds for the extension as it was when the administrator decided. It falls back to
     * "needs a decision" without anybody acting if the extension has a finding it did not have then,
     * if its version is no longer covered by the version the decision was taken for, or if its way
     * is no longer offered; an extension that was not active in between is forgotten by
     * {@see self::report()} and with it its decision. What "covered" means the binding says, because
     * it knows which extensions it has an entry for: the core only hands it both versions.
     *
     * The store is changed only if the entry is still the one read, so a decision taken at the same
     * moment is kept; the fall-back is logged as `tuurio-id.extension-notices.reopened` with the
     * reason. A stored value of the earlier rule "an administrator has looked at it" names no way
     * and no version: it is no decision.
     *
     * @param array<int|string, array{findings: list<string>, version: string, ways: list<string>}> $extensions
     *        By identifier, for every extension that is active now: the binding's identifiers of the
     *        findings it has, its installed version (an empty text if it cannot be read) and the
     *        ways it offers now, of {@see ExtensionDecision::WAYS}.
     * @param \Closure(string, string, string): bool                                               $covers
     *        Tells for an identifier, the version a decision was taken for and the installed version
     *        whether the decision still covers the installed one.
     *
     * @return array<string, ExtensionDecision> By identifier: the decisions that hold.
     *
     * @throws \RuntimeException If the binding's store fails.
     */
    public function decisions(array $extensions, \Closure $covers): array
    {
        $decisions = [];
        foreach ($extensions as $id => $extension) {
            $id = (string) $id;
            $entry = $this->durable->get(self::COLLECTION, $id);
            $decision = $entry === null ? null : self::decisionOf($entry->value);
            if ($entry === null || $decision === null) {
                continue;
            }
            $reason = match (\true) {
                array_diff($extension['findings'], $decision->findings) !== [] => 'new finding',
                !in_array($decision->way, $extension['ways'], \true) => 'way no longer offered',
                !$covers($id, $decision->version, $extension['version']) => 'new version',
                default => null,
            };
            if ($reason === null) {
                $decisions[$id] = $decision;
                continue;
            }
            if ($this->durable->replace(self::COLLECTION, $id, $entry->value, self::since($entry->value), null)) {
                $this->logger->info('tuurio-id.extension-notices.reopened', ['extension' => $id, 'reason' => $reason, 'way' => $decision->way, 'version' => $extension['version']]);
            }
        }
        return $decisions;
    }
    /**
     * Carries the entries the binding stored under an earlier identifier of an extension to the
     * identifier it uses now (ANF-KERN-627: the stored data of the earlier version are taken over).
     *
     * A binding that changes how it names an extension calls this in its update, before it reports
     * again, because {@see self::report()} forgets every identifier it is not given. Per pair:
     *
     * - without an entry under the earlier identifier nothing happens;
     * - without an entry under the current one the earlier entry moves there unchanged, decision,
     *   version and findings included, so the decision holds as before and nobody is mailed again;
     * - an entry under the current one that holds a decision is newer and stays; one without a
     *   decision takes the decision of the earlier entry;
     * - the earlier entry is deleted afterwards. If another request wrote the current entry in
     *   between, its value is the newer one and stays.
     *
     * Calling it again changes nothing, so an interrupted update can run it once more. Each carried
     * entry is logged as `tuurio-id.extension-notices.carried-over`.
     *
     * @param array<string, string> $renamed By earlier identifier: the identifier used now.
     *
     * @return int How many entries were carried over.
     *
     * @throws \RuntimeException If the binding's store fails.
     */
    public function carryOver(array $renamed): int
    {
        $carried = 0;
        foreach ($renamed as $from => $to) {
            $from = (string) $from;
            $to = (string) $to;
            if ($from === $to) {
                continue;
            }
            $earlier = $this->durable->get(self::COLLECTION, $from);
            if ($earlier === null) {
                continue;
            }
            $current = $this->durable->get(self::COLLECTION, $to);
            $moved = match (\true) {
                $current === null => $this->durable->add(self::COLLECTION, $to, $earlier->value, null),
                self::decisionOf($current->value) === null && self::decisionOf($earlier->value) !== null => $this->durable->replace(self::COLLECTION, $to, $current->value, $earlier->value, null),
                default => \false,
            };
            $this->durable->delete(self::COLLECTION, $from);
            if ($moved) {
                ++$carried;
                $this->logger->info('tuurio-id.extension-notices.carried-over', ['from' => $from, 'to' => $to]);
            }
        }
        return $carried;
    }
    /**
     * Keeps the decision of an administrator about an extension, as the form says.
     *
     * The form names the extension in {@see self::ID_FIELD} and the way in {@see self::WAY_FIELD}. The
     * way {@see ExtensionDecision::WAY_CONTINUE} also needs {@see self::CONFIRM_FIELD} with the value
     * `1`: the administrator ticked that they read the warning. A decision replaces the one before;
     * each is logged with account, extension, version and way as
     * `tuurio-id.extension-notices.decided`, the time being the one of the log entry.
     *
     * Who may decide: an administrator of the installation, always. For an extension that belongs to
     * one area of the installation only, the binding may add `areaAdministrator`: the acting account
     * administers that area. The core then still asks that the account exists, is not locked and has
     * backend access.
     *
     * The core switches nothing on or off. What a way means for the sign-in, the binding carries out
     * by reading {@see self::decisions()} at every request.
     *
     * @param ServerRequestInterface                                                                                          $request    The form's request.
     * @param array<int|string, array{findings: list<string>, version: string, ways: list<string>, areaAdministrator?: bool}> $extensions
     *        By identifier, for every extension that is active now and needs a decision: its
     *        findings, its installed version, the ways it offers now and, where it applies, that
     *        the acting account administers the area the extension belongs to.
     *
     * @return bool True if the decision is kept; false if the protection value, the rights, the
     *              extension, the way or the confirmation did not fit, or another decision kept
     *              changing the value; the refusal is logged.
     *
     * @throws \RuntimeException If the binding's store fails.
     */
    public function choose(ServerRequestInterface $request, array $extensions): bool
    {
        try {
            $fields = FormFields::fromPost($request, [FormTokens::FIELD, self::ID_FIELD, self::WAY_FIELD, self::CONFIRM_FIELD], self::MAX_BODY_BYTES);
        } catch (InvalidInput $invalid) {
            return $this->refused($invalid->getMessage(), null);
        }
        $shown = $this->formTokens->redeem($request, self::PURPOSE, $fields[FormTokens::FIELD] ?? '');
        if ($shown === null) {
            return $this->refused('protection value missing, used, expired or from another browser', null);
        }
        $current = $this->sessions->current();
        if ($current === null) {
            return $this->refused('nobody is signed in', null);
        }
        $id = $fields[self::ID_FIELD] ?? '';
        $way = $fields[self::WAY_FIELD] ?? '';
        if ($id === '' || !isset($extensions[$id])) {
            return $this->refused('the form named an extension that is not active or needs no decision', $current->account);
        }
        $extension = $extensions[$id];
        if (!hash_equals($shown, self::snapshot($id, $extension['version'], $extension['findings']))) {
            return $this->refused('the extension changed since the form was shown', $current->account);
        }
        $status = $this->accounts->status($current->account);
        $ofArea = ($extension['areaAdministrator'] ?? \false) && $status->isUsable() && $status->backendAccess;
        if (!$status->administersInstallation() && !$ofArea) {
            return $this->refused('acting account may not decide about this extension', $current->account);
        }
        if (!in_array($way, \TuurioId\Core\Diagnostics\Api\ExtensionDecision::WAYS, \true) || !in_array($way, $extension['ways'], \true)) {
            return $this->refused('the form named no way this extension offers', $current->account);
        }
        if ($way === \TuurioId\Core\Diagnostics\Api\ExtensionDecision::WAY_CONTINUE && ($fields[self::CONFIRM_FIELD] ?? '') !== '1') {
            return $this->refused('the warning was not confirmed', $current->account);
        }
        for ($attempt = 0; $attempt < self::ATTEMPTS; $attempt++) {
            $now = $this->clock->now();
            $stored = $this->durable->get(self::COLLECTION, $id);
            $value = json_encode(['since' => $stored === null ? (string) $now : self::since($stored->value), 'way' => $way, 'version' => $extension['version'], 'findings' => $extension['findings'], 'account' => $current->account->id, 'pool' => $current->account->pool, 'at' => $now], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
            $written = $stored === null ? $this->durable->add(self::COLLECTION, $id, $value, null) : $this->durable->replace(self::COLLECTION, $id, $stored->value, $value, null);
            if ($written) {
                $this->logger->info('tuurio-id.extension-notices.decided', ['extension' => $id, 'version' => $extension['version'], 'way' => $way, 'account' => $current->account->id, 'pool' => $current->account->pool]);
                return \true;
            }
        }
        return $this->refused('another decision changed the value meanwhile', $current->account);
    }
    /**
     * Identifies the warning the administrator saw, independently of finding order.
     *
     * @param list<string> $findings The finding identifiers.
     */
    private static function snapshot(string $id, string $version, array $findings): string
    {
        sort($findings, \SORT_STRING);
        return hash('sha256', json_encode([$id, $version, $findings], \JSON_THROW_ON_ERROR));
    }
    /**
     * Reads the decision of a stored value.
     *
     * @param string $value The stored value.
     *
     * @return ExtensionDecision|null The decision; null for an extension without one, for a value of
     *                                the earlier rule and for a value that cannot be read, which all
     *                                count as "needs a decision".
     */
    private static function decisionOf(string $value): ?\TuurioId\Core\Diagnostics\Api\ExtensionDecision
    {
        if (!str_starts_with($value, '{')) {
            return null;
        }
        $read = json_decode($value, \true);
        if (!is_array($read)) {
            return null;
        }
        $way = $read['way'] ?? null;
        $version = $read['version'] ?? null;
        $findings = $read['findings'] ?? null;
        $account = $read['account'] ?? null;
        $pool = $read['pool'] ?? null;
        $at = $read['at'] ?? null;
        if (!is_string($way) || !in_array($way, \TuurioId\Core\Diagnostics\Api\ExtensionDecision::WAYS, \true) || !is_string($version) || !is_array($findings) || !is_string($account) || !is_string($pool) || !is_int($at)) {
            return null;
        }
        try {
            return new \TuurioId\Core\Diagnostics\Api\ExtensionDecision($way, $version, array_values(array_filter($findings, 'is_string')), new AccountRef($account, $pool), $at);
        } catch (InvalidInput) {
            return null;
        }
    }
    /**
     * Reads since when an extension is known from a stored value of either form.
     *
     * @param string $value The stored value: the time alone, the JSON object of a decision, or the
     *                      time followed by `|` and more from an earlier version.
     *
     * @return string The time as stored.
     */
    private static function since(string $value): string
    {
        if (str_starts_with($value, '{')) {
            $read = json_decode($value, \true);
            $since = is_array($read) ? $read['since'] ?? null : null;
            return is_string($since) ? $since : '0';
        }
        return explode('|', $value)[0];
    }
    /**
     * Forgets every extension that is no longer active, so that it is mailed again, and open again,
     * when it becomes active once more.
     *
     * @param array<int|string, mixed> $active The extensions that are active now, by identifier.
     *
     * @throws \RuntimeException If the binding's store fails.
     */
    private function forgetAllBut(array $active): void
    {
        $after = null;
        do {
            $page = $this->durable->entries(self::COLLECTION, $after, self::PAGE);
            foreach ($page as $entry) {
                $after = $entry->key;
                if (!isset($active[$entry->key])) {
                    $this->durable->delete(self::COLLECTION, $entry->key);
                }
            }
        } while (count($page) === self::PAGE);
    }
    /**
     * Logs a refused decision.
     *
     * @param string          $reason  Why it was refused.
     * @param AccountRef|null $account The acting account, if known.
     *
     * @return bool Always false.
     */
    private function refused(string $reason, ?AccountRef $account): bool
    {
        $this->logger->notice('tuurio-id.extension-notices.refused', ['reason' => $reason, 'account' => $account?->id, 'pool' => $account?->pool]);
        return \false;
    }
}
