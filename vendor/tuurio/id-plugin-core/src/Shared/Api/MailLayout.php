<?php

/**
 * The one layout of the core's e-mails: a text part and an equal HTML version.
 *
 * Use cases UC-08 (step 5), UC-11 (step 4), UC-22 (steps 3 and 4), UC-03 (D13) and every other use
 * case with an e-mail of the core. Requirements ANF-KERN-616 (`multipart/alternative`, text first;
 * the same statements and links in the same order in both parts; every link on a line of its own in
 * the text part; head with the website's name, heading with the case only, short paragraphs, lists,
 * heads on a line of their own, at most one button for the main action that names its target, the
 * links to copy at the end, footer as one block with the note on frequency and recipients, the sender
 * details and the imprint; nothing loaded from other addresses; values as text), ANF-KERN-610 (the
 * name of the sign-in service stays apart from the website's) and ANF-KERN-612.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Builds both parts of an e-mail from its translated subject and text.
 *
 * Every system binding calls {@see self::compose()} with the keys of the texts and its own translation,
 * so that the e-mails look alike in every system and every text reaches people only as a key of the
 * message list (ANF-KERN-613). The text keeps its order and its paragraphs (a blank line separates
 * them). A text of the message list marks its structure with a few plain signs, which a translation
 * keeps:
 *
 * - A paragraph whose lines all begin with `- ` is a list; each line is an item. A value of a list may
 *   hold several items, separated by {@see self::ITEM_SEPARATOR}; an empty item is left out, and a list
 *   without items is left out entirely.
 * - A paragraph that begins with `**…**` begins with a head ("What does this mean?"): a line of its
 *   own in both parts, highlighted in the HTML version, and the rest of the paragraph below it. A head
 *   whose paragraph is empty, because a value is missing, is left out with it, unless a list with
 *   items follows directly; that list is then its paragraph.
 * - A paragraph that is only `[name](address)`, with an address the text marks as such, is a named
 *   link. The first one whose address is a {@see MessagePlaceholder::Link} or
 *   {@see MessagePlaceholder::ConfirmationAddress} is the one button for the main action, labelled
 *   with that name; every other is a link with its name in the HTML version. In the text part each
 *   stands as its name and, on the next line, the full address.
 * - A paragraph that is only `--` ends the text; what follows is the note on frequency and recipients,
 *   the first part of the footer.
 *
 * A sentence never falls apart at an address:
 *
 * - Only the values the text marks as an address ({@see MessagePlaceholder::Link},
 *   {@see MessagePlaceholder::ConfirmationAddress}, {@see MessagePlaceholder::WebsiteAddress},
 *   {@see MessagePlaceholder::TenantDomain}, the targets ANF-KERN-616 names) are web addresses here.
 *   Anything else that looks like one, inside a name, an e-mail address or a summary, stays text in its
 *   sentence: a value never chooses the target of a link (ANF-KERN-616).
 * - In the text part each web address stands on a line of its own, inside its paragraph. Where a
 *   punctuation mark follows it directly, the address is written in angle brackets with the mark
 *   behind them (`<https://shop.example/>.`, as RFC 3986 Appendix C suggests for addresses in plain
 *   text), so the mark is never taken as part of the address and no line begins with it.
 * - In the HTML version an address stays in its sentence: every `https://` address, the website's own
 *   among them, is a link in the text; an address of another scheme stays plain text.
 *
 * At the end, before the footer, both parts list every `https://` link of the text once, with its name
 * where the text gives one (the website's own address with the website's name) and its full address,
 * to copy; no address stands under the button. A text
 * without a named link keeps the earlier form of its main action: the first `https://` value it marks
 * as {@see MessagePlaceholder::ConfirmationAddress} or {@see MessagePlaceholder::Link} is the button,
 * with the general label, and its paragraph goes on after the button without a punctuation mark that
 * followed the address.
 *
 * The values are text on one line ({@see self::plain()}): every control character, line or paragraph
 * separator and item separator in a value becomes a space, also in the values of a sentence inside a
 * value ({@see MessageValues::fill()}); only a value of a list ({@see self::LIST_KINDS}) keeps the item
 * separators the core put between its items. So a value can never begin a paragraph, a list item or
 * the footer of its own, nor split one item into several. The signs above count only where the
 * translated text has them; a named link needs an address the text marks as one, so a value cannot add
 * a link to another target, and the name of a named link may hold brackets of a value.
 *
 * An item of a list may hold a named link `[Name](%n$s)` in its sentence: it is a link with its name in
 * the HTML version and its name and address in the text part, never the button.
 *
 * The HTML version has its styles on the elements, loads nothing, and holds no script, form or frame;
 * the only image is the embedded logo (`cid:`), with the website's name as its alternative text.
 */
final class MailLayout
{
    /**
     * Separates the items of a value that a list paragraph shows as several items (U+2063, invisible
     * separator: not a control character, so no binding takes it out of a value, and no name holds it).
     */
    public const ITEM_SEPARATOR = "⁣";
    /**
     * The kinds of placeholder whose value may be a list, its items separated by
     * {@see self::ITEM_SEPARATOR} ({@see self::items()}).
     */
    public const LIST_KINDS = [\TuurioId\Core\Shared\Api\MessagePlaceholder::AccountList, \TuurioId\Core\Shared\Api\MessagePlaceholder::ExtensionList, \TuurioId\Core\Shared\Api\MessagePlaceholder::ExtensionName];
    /**
     * A web address in a text; trailing punctuation is not part of it.
     */
    private const ADDRESS = '#https?://[^\s<>"\']+[^\s<>"\'.,;:!?)]#u';
    /**
     * The kinds of placeholder whose value is an address of the flow: the website, the tenant's pages,
     * a confirmation link and the place of the next step (ANF-KERN-616, ANF-KERN-505).
     */
    public const ADDRESS_KINDS = [\TuurioId\Core\Shared\Api\MessagePlaceholder::ConfirmationAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::TenantDomain];
    /**
     * The kinds of placeholder whose value can be the main action.
     */
    private const ACTION_KINDS = [\TuurioId\Core\Shared\Api\MessagePlaceholder::ConfirmationAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link];
    /**
     * Punctuation marks at the start of a piece of text: the end of the sentence of the address before.
     */
    private const LEADING_MARKS = '/^([.,;:!?)]+)\s*/u';
    /**
     * A paragraph that is only a named link: its name and its address.
     */
    private const NAMED_LINK = '/^\[([^\n]+)\]\((\S+)\)$/Du';
    /**
     * A highlighted start of a paragraph and the rest of it.
     */
    private const LEAD = '/^\*\*([^*\n]+)\*\*\s*(.*)$/Dsu';
    /**
     * The paragraph that ends the text and begins the footer.
     */
    private const FOOTER_MARK = '--';
    /**
     * The style of a paragraph of the HTML version.
     */
    private const PARAGRAPH = '<tr><td style="padding:0 32px 16px;font-size:16px;line-height:1.55;color:#1d2327">';
    /**
     * Prevents instances; the class offers static helpers only.
     */
    private function __construct()
    {
    }
    /**
     * Builds the text part and the HTML version.
     *
     * @param UserMessage                                 $subject   The subject. Without the website's
     *                                                               host at its start, also the heading.
     * @param UserMessage                                 $body      The text of the e-mail.
     * @param list<string>                                $values    Values for `%1$s`, `%2$s` and so
     *                                                               on in subject and text.
     * @param \Closure(UserMessage, list<string>): string $translate The binding's translation of a text
     *                                                               with its values filled in.
     * @param MailBranding                                $branding  The look the operator set.
     * @param string                                      $language The language of the texts, for
     *                                                               example `de` or `en-GB`.
     *
     * @return array{text: string, html: string} Both parts.
     */
    public static function compose(\TuurioId\Core\Shared\Api\UserMessage $subject, \TuurioId\Core\Shared\Api\UserMessage $body, array $values, \Closure $translate, \TuurioId\Core\Shared\Api\MailBranding $branding, string $language): array
    {
        // A value is text on one line: no value begins a paragraph, an item or the footer.
        $kinds = $body->placeholders();
        foreach ($values as $index => $value) {
            $values[$index] = self::plain($value, in_array($kinds[$index] ?? null, self::LIST_KINDS, \true));
        }
        $title = $translate($subject, $values);
        $heading = self::heading($title, $subject, $values);
        $legacyMain = null;
        $addresses = [];
        $actions = [];
        foreach ($body->placeholders() as $index => $placeholder) {
            $value = $values[$index] ?? '';
            if (in_array($placeholder, self::ADDRESS_KINDS, \true) && preg_match(self::ADDRESS, $value, $found) === 1) {
                $addresses[] = $found[0];
            }
            if (in_array($placeholder, self::ACTION_KINDS, \true) && str_starts_with($value, 'https://')) {
                $actions[] = $value;
                $legacyMain ??= $value;
            }
        }
        [$content, $notes] = self::split($translate($body, $values));
        $named = array_filter($content, static fn(string $paragraph): bool => self::namedLink($paragraph, $addresses) !== null);
        $main = $named === [] ? $legacyMain : null;
        $button = $translate(\TuurioId\Core\Shared\Api\UserMessage::MailButton, []);
        // Both parts begin with the website's name and the heading (ANF-KERN-616: the same layout).
        $text = [$branding->siteName, $heading];
        $html = [];
        $links = [];
        $buttonDone = \false;
        foreach ($content as $position => $paragraph) {
            $link = self::namedLink($paragraph, $addresses);
            if ($link !== null) {
                [$name, $address] = $link;
                $links[$address] ??= $name;
                $text[] = $name . "\n" . $address;
                if (!$buttonDone && in_array($address, $actions, \true)) {
                    $buttonDone = \true;
                    $html[] = self::button($address, $name, $branding->color);
                    continue;
                }
                $html[] = self::PARAGRAPH . '<a href="' . self::escape($address) . '" style="color:' . $branding->color . ';font-weight:bold">' . self::escape($name) . '</a></td></tr>';
                continue;
            }
            $items = self::items($paragraph);
            if ($items !== null) {
                if ($items === []) {
                    continue;
                }
                $lines = [];
                $entries = [];
                foreach ($items as $item) {
                    [$itemLines, $itemHtml] = self::inline(self::pieces($item, $addresses), $branding, null, \false, $links, $buttonDone, $button);
                    $lines[] = '- ' . implode("\n  ", $itemLines);
                    $entries[] = '<li style="margin:0 0 4px">' . implode('', array_map(static fn(array $piece): string => $piece[1], $itemHtml)) . '</li>';
                }
                $text[] = implode("\n", $lines);
                $html[] = '<tr><td style="padding:0 32px 16px;font-size:16px;line-height:1.55;color:#1d2327"><ul style="margin:0;padding:0 0 0 24px">' . implode('', $entries) . '</ul></td></tr>';
                continue;
            }
            $lead = '';
            if (preg_match(self::LEAD, self::flat($paragraph), $found) === 1) {
                $lead = trim($found[1]);
                $paragraph = $found[2];
            }
            [$lines, $parts] = self::inline(self::pieces($paragraph, $addresses), $branding, $main, \true, $links, $buttonDone, $button);
            if ($lead !== '') {
                // A head without its paragraph goes with it, unless a list with items follows directly:
                // then the list is its paragraph (ANF-KERN-616: a missing value leaves out its sentence).
                if ($lines === [] && $parts === [] && !self::listFollows($content, $position)) {
                    continue;
                }
                // The head stands as a line of its own before its paragraph, in both parts
                // (ANF-KERN-616 (12)).
                $lines = array_merge([$lead], $lines);
                $strong = '<strong>' . self::escape($lead) . '</strong>';
                if ($parts !== [] && $parts[0][0] === 'paragraph') {
                    $parts[0][1] = $strong . ($parts[0][1] === '' ? '' : '<br>' . $parts[0][1]);
                } else {
                    array_unshift($parts, ['paragraph', $strong]);
                }
            }
            foreach ($parts as [$kind, $part]) {
                $html[] = $kind === 'paragraph' ? self::PARAGRAPH . $part . '</td></tr>' : $part;
            }
            if ($lines !== []) {
                $text[] = implode("\n", $lines);
            }
        }
        if ($links !== []) {
            $copy = $translate(\TuurioId\Core\Shared\Api\UserMessage::MailCopyLink, []);
            $textLinks = [$copy];
            $htmlLinks = [];
            foreach ($links as $address => $name) {
                // Every link at the end has a name (ANF-KERN-616): the website's own address, which a
                // text names without one, carries the name of the website.
                $name = $name === '' && self::sameAddress((string) $address, $branding->siteAddress) ? $branding->siteName : $name;
                $textLinks[] = $name === '' ? $address : $name . ":\n" . $address;
                $htmlLinks[] = ($name === '' ? '' : self::escape($name) . ':<br>') . '<span style="word-break:break-all;color:#1d2327">' . self::escape((string) $address) . '</span>';
            }
            $text[] = implode("\n", $textLinks);
            $html[] = '<tr><td style="padding:8px 32px 16px;font-size:13px;line-height:1.5;color:#50575e">' . self::escape($copy) . '<br>' . implode('<br>', $htmlLinks) . '</td></tr>';
        }
        $footerText = [];
        $footerHtml = [];
        foreach ($notes as $note) {
            $footerText[] = self::flat($note);
            $footerHtml[] = self::escape(self::flat($note));
        }
        $sender = self::cut($branding->footer);
        if ($sender !== '') {
            $footerText[] = $sender;
            $footerHtml[] = str_replace("\n", '<br>', self::escape($sender));
        }
        if (str_starts_with($branding->imprint, 'https://') && preg_match(self::ADDRESS, $branding->imprint, $found) === 1 && $found[0] === $branding->imprint) {
            $imprint = $translate(\TuurioId\Core\Shared\Api\UserMessage::MailImprint, []);
            $footerText[] = $imprint . ":\n" . $branding->imprint;
            $footerHtml[] = '<a href="' . self::escape($branding->imprint) . '" style="color:#50575e">' . self::escape($imprint) . '</a>';
        }
        $text[] = '-- ' . "\n" . implode("\n\n", $footerText);
        $head = $branding->logo ? '<img src="cid:' . \TuurioId\Core\Shared\Api\MailBranding::LOGO_CID . '" alt="' . self::escape($branding->siteName) . '" style="display:block;max-height:48px;max-width:200px;border:0">' : self::escape($branding->siteName);
        $document = '<!doctype html><html lang="' . self::escape($language) . '"><head><meta charset="utf-8">' . '<meta name="viewport" content="width=device-width, initial-scale=1"><title>' . self::escape($heading) . '</title></head>' . '<body style="margin:0;padding:0;background:#f0f0f1">' . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f0f0f1;padding:24px 0"><tr><td align="center">' . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border:1px solid #dcdcde;font-family:Arial,Helvetica,sans-serif">' . '<tr><td style="padding:20px 32px;border-bottom:4px solid ' . $branding->color . ';font-size:18px;font-weight:bold;color:#1d2327">' . $head . '</td></tr>' . '<tr><td style="padding:24px 32px 12px;font-size:21px;font-weight:bold;line-height:1.3;color:#1d2327">' . self::escape($heading) . '</td></tr>' . implode('', $html) . '<tr><td style="padding:16px 32px;border-top:1px solid #dcdcde;font-size:13px;line-height:1.5;color:#50575e">' . implode('<br><br>', $footerHtml) . '</td></tr>' . '</table></td></tr></table></body></html>';
        return ['text' => implode("\n\n", $text) . "\n", 'html' => $document];
    }
    /**
     * Gives the heading of an e-mail: its subject without the website's host at the start.
     *
     * The subject of an e-mail to administrators begins with the website's host, so that a person who
     * looks after several websites tells them apart in the inbox; the head of the e-mail already names
     * the website, so the heading names the case only (ANF-KERN-616).
     *
     * @param string       $title   The translated subject.
     * @param UserMessage  $subject The key of the subject.
     * @param list<string> $values  The values of the subject.
     *
     * @return string The heading; the subject as it is where it does not begin with the host.
     */
    private static function heading(string $title, \TuurioId\Core\Shared\Api\UserMessage $subject, array $values): string
    {
        $host = $values[0] ?? '';
        if (($subject->placeholders()[0] ?? null) !== \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost || $host === '' || preg_match('/^' . preg_quote($host, '/') . '\s*:\s*(.+)$/Dsu', $title, $found) !== 1) {
            return $title;
        }
        $rest = $found[1];
        // The case begins the heading: its first letter as a capital, where it is a plain one.
        return preg_match('/^[a-z]/', $rest) === 1 ? ucfirst($rest) : $rest;
    }
    /**
     * Splits a text into the paragraphs of its content and those of the footer note.
     *
     * @param string $body The translated text.
     *
     * @return array{0: list<string>, 1: list<string>} The paragraphs before the footer mark, and after it.
     */
    private static function split(string $body): array
    {
        $content = [];
        $notes = [];
        $inFooter = \false;
        foreach (preg_split('/\n[ \t]*\n/', str_replace("\r\n", "\n", $body)) ?: [] as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }
            if ($paragraph === self::FOOTER_MARK) {
                $inFooter = \true;
                continue;
            }
            if ($inFooter) {
                $notes[] = $paragraph;
            } else {
                $content[] = $paragraph;
            }
        }
        return [$content, $notes];
    }
    /**
     * Reads a paragraph that is only a named link.
     *
     * @param string       $paragraph The paragraph.
     * @param list<string> $addresses The addresses the text's values mark as such.
     *
     * @return array{0: string, 1: string}|null The name and the address, or null for another paragraph
     *                                          or an address the text does not mark or that is not
     *                                          `https://`.
     */
    private static function namedLink(string $paragraph, array $addresses): ?array
    {
        if (preg_match(self::NAMED_LINK, trim($paragraph), $found) !== 1) {
            return null;
        }
        $name = trim($found[1]);
        if ($name === '' || !str_starts_with($found[2], 'https://') || !in_array($found[2], $addresses, \true)) {
            return null;
        }
        return [$name, $found[2]];
    }
    /**
     * Tells whether the paragraph after a position is a list with at least one item.
     *
     * A head whose own paragraph is empty stays only where such a list follows it, because the list
     * then is what the head introduces ("What can you do?" before the ways to go on).
     *
     * @param list<string> $content  The paragraphs of the text.
     * @param int          $position The position of the head's paragraph.
     *
     * @return bool True if a list with items follows directly.
     */
    private static function listFollows(array $content, int $position): bool
    {
        $next = $content[$position + 1] ?? null;
        if ($next === null) {
            return \false;
        }
        $items = self::items($next);
        return $items !== null && $items !== [];
    }
    /**
     * Tells whether two web addresses name the same place, apart from a closing slash.
     *
     * @param string $one   An address.
     * @param string $other Another address.
     *
     * @return bool True for the same address; false if either is empty.
     */
    private static function sameAddress(string $one, string $other): bool
    {
        return $one !== '' && $other !== '' && rtrim($one, '/') === rtrim($other, '/');
    }
    /**
     * Reads a paragraph that is a list.
     *
     * @param string $paragraph The paragraph.
     *
     * @return list<string>|null The items, without empty ones; null for a paragraph that is no list.
     */
    private static function items(string $paragraph): ?array
    {
        $lines = explode("\n", $paragraph);
        $items = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line !== '-' && !str_starts_with($line, '- ')) {
                return null;
            }
            foreach (explode(self::ITEM_SEPARATOR, substr($line, 1)) as $item) {
                $item = trim($item);
                if ($item !== '') {
                    $items[] = $item;
                }
            }
        }
        return $items;
    }
    /**
     * Makes the white space of a paragraph single, so its lines run on as one sentence.
     *
     * @param string $paragraph The paragraph.
     *
     * @return string The paragraph on one line; items of a list value outside a list joined by commas.
     */
    private static function flat(string $paragraph): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', str_replace(self::ITEM_SEPARATOR, ', ', $paragraph)));
    }
    /**
     * Cuts a paragraph at its web addresses, in order.
     *
     * @param string       $paragraph The paragraph.
     * @param list<string> $addresses The addresses the text's values mark as such; anything else that
     *                                looks like an address stays text.
     *
     * @return list<array{0: 'text'|'address'|'named', 1: string, 2?: string}> Its pieces of text, its
     *                                                                         addresses and its named
     *                                                                         links with their names.
     */
    private static function pieces(string $paragraph, array $addresses): array
    {
        $paragraph = self::flat($paragraph);
        $pieces = [];
        $offset = 0;
        $matches = [];
        preg_match_all(self::ADDRESS, $paragraph, $matches, \PREG_OFFSET_CAPTURE);
        foreach ($matches[0] as [$address, $at]) {
            if (!in_array($address, $addresses, \true) || $at < $offset) {
                continue;
            }
            $before = substr($paragraph, $offset, $at - $offset);
            $end = $at + strlen($address);
            // A named link in the sentence: `[Name](address)`.
            $open = str_ends_with($before, '](') && ($paragraph[$end] ?? '') === ')' ? strrpos(substr($before, 0, -2), '[') : \false;
            $name = $open === \false ? '' : trim(substr($before, $open + 1, -2));
            if ($open !== \false && $name !== '') {
                self::piece(substr($before, 0, $open), $pieces);
                $pieces[] = ['named', $address, $name];
                $offset = $end + 1;
                continue;
            }
            self::piece($before, $pieces);
            $pieces[] = ['address', $address];
            $offset = $end;
        }
        self::piece(substr($paragraph, $offset), $pieces);
        return $pieces;
    }
    /**
     * Lays out the pieces of a paragraph or an item: the lines of the text part and the rows of the HTML
     * version, with the addresses as links and, in the earlier form, the main action as the button.
     *
     * @param list<array{0: 'text'|'address'|'named', 1: string, 2?: string}> $pieces The pieces.
     * @param MailBranding                                 $branding   The look.
     * @param string|null                                  $main       The main action in the earlier
     *                                                                 form, or null.
     * @param bool                                         $rows       True for a paragraph, false for an
     *                                                                 item of a list.
     * @param array<string, string>                        $links      The links so far with their names;
     *                                                                 gets the addresses of the pieces.
     * @param bool                                         $buttonDone True once the button is placed.
     * @param string                                       $button     The general label of the button.
     *
     * @param-out array<string, string> $links
     *
     * @return array{0: list<string>, 1: list<array{0: 'paragraph'|'row', 1: string}>} The lines and the
     *                                                                                   HTML parts.
     */
    private static function inline(array $pieces, \TuurioId\Core\Shared\Api\MailBranding $branding, ?string $main, bool $rows, array &$links, bool &$buttonDone, string $button): array
    {
        $lines = [];
        $parts = [];
        $sentence = '';
        $afterButton = \false;
        // By index: an address takes the punctuation mark off the start of the piece after it.
        for ($index = 0, $count = count($pieces); $index < $count; $index++) {
            [$kind, $value] = $pieces[$index];
            if ($kind === 'named') {
                // A link with its name inside the sentence: the name runs on in the sentence, the address
                // stands on a line of its own in the text part; it is never the button.
                $name = $pieces[$index][2] ?? $value;
                $afterButton = \false;
                $next = $pieces[$index + 1] ?? null;
                $marks = $next !== null && $next[0] === 'text' && preg_match(self::LEADING_MARKS, $next[1], $found) === 1 ? $found[1] : '';
                if ($marks !== '') {
                    $pieces[$index + 1][1] = (string) preg_replace(self::LEADING_MARKS, '', $pieces[$index + 1][1]);
                }
                $last = array_key_last($lines);
                if ($last !== null) {
                    $lines[$last] .= ' ' . $name . $marks;
                } else {
                    $lines[] = $name . $marks;
                }
                $lines[] = $value;
                if (($links[$value] ?? '') === '') {
                    $links[$value] = $name;
                }
                $sentence .= ($sentence === '' ? '' : ' ') . '<a href="' . self::escape($value) . '" style="color:' . $branding->color . ';font-weight:bold">' . self::escape($name) . '</a>' . self::escape($marks);
                continue;
            }
            if ($kind === 'text') {
                $value = $afterButton ? (string) preg_replace(self::LEADING_MARKS, '', $value) : $value;
                $afterButton = \false;
                if ($value === '') {
                    continue;
                }
                $lines[] = $value;
                $sentence .= ($sentence === '' || preg_match(self::LEADING_MARKS, $value) === 1 ? '' : ' ') . self::escape($value);
                continue;
            }
            $next = $pieces[$index + 1] ?? null;
            $marks = $next !== null && $next[0] === 'text' && preg_match(self::LEADING_MARKS, $next[1], $found) === 1 ? $found[1] : '';
            $lines[] = $marks === '' ? $value : '<' . $value . '>' . $marks;
            if ($marks !== '') {
                $pieces[$index + 1][1] = (string) preg_replace(self::LEADING_MARKS, '', $pieces[$index + 1][1]);
            }
            if (str_starts_with($value, 'https://')) {
                $links[$value] ??= '';
            }
            if ($rows && !$buttonDone && $value === $main) {
                $buttonDone = \true;
                $afterButton = \true;
                if ($sentence !== '') {
                    $parts[] = self::part(\false, $sentence);
                    $sentence = '';
                }
                $parts[] = self::part(\true, self::button($value, $button, $branding->color));
                continue;
            }
            $shown = str_starts_with($value, 'https://') ? '<a href="' . self::escape($value) . '" style="color:' . $branding->color . ';word-break:break-all">' . self::escape($value) . '</a>' : '<span style="word-break:break-all">' . self::escape($value) . '</span>';
            $sentence .= ($sentence === '' ? '' : ' ') . $shown . self::escape($marks);
        }
        if ($sentence !== '') {
            $parts[] = self::part(\false, $sentence);
        }
        return [$lines, $parts];
    }
    /**
     * Gives a part of the HTML version of a paragraph.
     *
     * @param bool   $row  True for a row of its own, such as the button; false for the text of a
     *                     paragraph.
     * @param string $html The HTML.
     *
     * @return array{0: 'paragraph'|'row', 1: string} The kind of the part and its HTML.
     */
    private static function part(bool $row, string $html): array
    {
        return [$row ? 'row' : 'paragraph', $html];
    }
    /**
     * Writes the one button of an e-mail.
     *
     * @param string $address The address of the main action.
     * @param string $label   The name of its target.
     * @param string $color   The accent colour.
     *
     * @return string The row of the HTML version.
     */
    private static function button(string $address, string $label, string $color): string
    {
        return '<tr><td style="padding:4px 32px 16px"><a href="' . self::escape($address) . '" style="display:inline-block;background:' . $color . ';color:#ffffff;text-decoration:none;font-size:16px;font-weight:bold;padding:12px 24px;border-radius:4px">' . self::escape($label) . '</a></td></tr>';
    }
    /**
     * Adds a piece of text of a paragraph.
     *
     * @param string                                         $text   The piece.
     * @param list<array{0: 'text'|'address'|'named', 1: string, 2?: string}> $pieces The pieces so far.
     *
     * @param-out list<array{0: 'text'|'address'|'named', 1: string, 2?: string}> $pieces
     */
    private static function piece(string $text, array &$pieces): void
    {
        $text = trim($text);
        if ($text !== '') {
            $pieces[] = ['text', $text];
        }
    }
    /**
     * Makes a value text on one line, the one rule for every value of an e-mail.
     *
     * Every control character, line or paragraph separator and item separator becomes a space, and
     * runs of white space become one; a value of a list keeps the separators between its items and has
     * each item cleaned alike. A value thus never begins a paragraph, an item or the footer, and never
     * splits an item (ANF-KERN-616: values are text; ANF-KERN-628).
     *
     * @param string $value The value.
     * @param bool   $list  True for a value of a list ({@see self::LIST_KINDS}).
     *
     * @return string The value on one line.
     */
    public static function plain(string $value, bool $list = \false): string
    {
        if ($list) {
            return implode(self::ITEM_SEPARATOR, array_map(static fn(string $item): string => self::plain($item), explode(self::ITEM_SEPARATOR, $value)));
        }
        return trim((string) preg_replace('/[\p{Cc}\p{Zl}\p{Zp}\x{2063}\s]+/u', ' ', $value));
    }
    /**
     * Joins the items of a list value, each made text on one line; empty items are left out.
     *
     * @param array<string> $items The items, in their order.
     *
     * @return string The value, the items separated by {@see self::ITEM_SEPARATOR}.
     */
    public static function listOf(array $items): string
    {
        return implode(self::ITEM_SEPARATOR, array_values(array_filter(array_map(static fn(string $item): string => self::plain($item), $items), static fn(string $item): bool => $item !== '')));
    }
    /**
     * Cuts the sender details to their longest form.
     *
     * @param string $footer The sender details.
     *
     * @return string At most {@see MailBranding::MAX_FOOTER} characters on at most
     *                {@see MailBranding::MAX_FOOTER_LINES} lines; line breaks stay, every other control
     *                character becomes a space, and empty lines at the edges go.
     */
    public static function cut(string $footer): string
    {
        $lines = [];
        foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", $footer)) as $line) {
            $lines[] = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $line));
        }
        $clean = trim(implode("\n", array_slice(array_values(array_filter($lines, static fn(string $line): bool => $line !== '')), 0, \TuurioId\Core\Shared\Api\MailBranding::MAX_FOOTER_LINES)));
        // Characters, not bytes, without a dependency on mbstring.
        return preg_match('/^.{0,' . \TuurioId\Core\Shared\Api\MailBranding::MAX_FOOTER . '}/su', $clean, $cut) === 1 ? rtrim($cut[0]) : '';
    }
    /**
     * Encodes a value for HTML.
     *
     * @param string $value The value.
     *
     * @return string The value as text in HTML.
     */
    private static function escape(string $value): string
    {
        return htmlspecialchars($value, \ENT_QUOTES | \ENT_HTML5 | \ENT_SUBSTITUTE, 'UTF-8');
    }
}
