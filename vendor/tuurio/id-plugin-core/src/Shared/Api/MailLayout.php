<?php

/**
 * The one layout of the core's e-mails: a text part and an equal HTML version.
 *
 * Use cases UC-08 (step 5), UC-11 (step 4), UC-22 (steps 3 and 4), UC-03 (D13) and every other use
 * case with an e-mail of the core. Requirements ANF-KERN-616 (`multipart/alternative`, text first;
 * the same statements and links in the same order in both parts; every link on a line of its own in
 * the text part; head with the website's name, heading, short paragraphs, at most one button for the
 * main action with its address to copy, footer; nothing loaded from other addresses; values as text),
 * ANF-KERN-610 (the name of the sign-in service stays apart from the website's) and ANF-KERN-612.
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
 * them); a sentence never falls apart at an address:
 *
 * - Only the values the text marks as an address ({@see MessagePlaceholder::Link},
 *   {@see MessagePlaceholder::ConfirmationAddress}, {@see MessagePlaceholder::WebsiteAddress},
 *   {@see MessagePlaceholder::TenantDomain}, the targets ANF-KERN-616 names) are web addresses here. Anything else that looks like one, inside a name, an e-mail address or a summary,
 *   stays text in its sentence: a value never chooses the target of a link (ANF-KERN-616).
 * - In the text part each web address stands on a line of its own, inside its paragraph. Where a
 *   punctuation mark follows it directly, the address is written in angle brackets with the mark
 *   behind them (`<https://shop.example/>.`, as RFC 3986 Appendix C suggests for addresses in plain
 *   text), so the mark is never taken as part of the address and no line begins with it.
 * - In the HTML version an address stays in its sentence: every `https://` address, the website's own
 *   among them, is a link in the text; an address of another scheme stays plain text.
 * - The main action is the value the text marks as its {@see MessagePlaceholder::ConfirmationAddress}
 *   or {@see MessagePlaceholder::Link}, if it is an `https://` address: the HTML version shows it as
 *   the one button and again as the full address to copy, and its paragraph goes on after the button,
 *   without a punctuation mark that followed the address. A text without such a value has no button.
 *
 * The HTML version has its styles on the elements, loads nothing, and holds no script, form or frame;
 * the only image is the embedded logo (`cid:`), with the website's name as its alternative text.
 */
final class MailLayout
{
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
     * Punctuation marks at the start of a piece of text: the end of the sentence of the address before.
     */
    private const LEADING_MARKS = '/^([.,;:!?)]+)\s*/u';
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
     * @param UserMessage                                 $subject   The subject; also the heading.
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
        $heading = $translate($subject, $values);
        $main = null;
        $addresses = [];
        foreach ($body->placeholders() as $index => $placeholder) {
            $value = $values[$index] ?? '';
            if (in_array($placeholder, self::ADDRESS_KINDS, \true) && preg_match(self::ADDRESS, $value, $found) === 1) {
                $addresses[] = $found[0];
            }
            if ($main === null && in_array($placeholder, [\TuurioId\Core\Shared\Api\MessagePlaceholder::ConfirmationAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link], \true) && str_starts_with($value, 'https://')) {
                $main = $value;
            }
        }
        $button = $translate(\TuurioId\Core\Shared\Api\UserMessage::MailButton, []);
        $copy = $translate(\TuurioId\Core\Shared\Api\UserMessage::MailCopyLink, []);
        // Both parts begin with the website's name and the heading (ANF-KERN-616: the same layout).
        $text = [$branding->siteName, $heading];
        $html = [];
        $action = \false;
        foreach (self::paragraphs($translate($body, $values), $addresses) as $pieces) {
            $lines = [];
            $sentence = '';
            $afterButton = \false;
            // By index: an address takes the punctuation mark off the start of the piece after it.
            for ($index = 0, $count = count($pieces); $index < $count; $index++) {
                [$kind, $value] = $pieces[$index];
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
                if (!$action && $value === $main) {
                    $action = \true;
                    $afterButton = \true;
                    if ($sentence !== '') {
                        $html[] = self::PARAGRAPH . $sentence . '</td></tr>';
                        $sentence = '';
                    }
                    $html[] = '<tr><td style="padding:4px 32px 12px"><a href="' . self::escape($value) . '" style="display:inline-block;background:' . $branding->color . ';color:#ffffff;text-decoration:none;font-size:16px;font-weight:bold;padding:12px 24px;border-radius:4px">' . self::escape($button) . '</a></td></tr>';
                    $html[] = '<tr><td style="padding:0 32px 16px;font-size:13px;line-height:1.5;color:#50575e">' . self::escape($copy) . '<br><span style="word-break:break-all;color:#1d2327">' . self::escape($value) . '</span></td></tr>';
                    continue;
                }
                $shown = str_starts_with($value, 'https://') ? '<a href="' . self::escape($value) . '" style="color:' . $branding->color . ';word-break:break-all">' . self::escape($value) . '</a>' : '<span style="word-break:break-all">' . self::escape($value) . '</span>';
                $sentence .= ($sentence === '' ? '' : ' ') . $shown . self::escape($marks);
            }
            if ($sentence !== '') {
                $html[] = self::PARAGRAPH . $sentence . '</td></tr>';
            }
            if ($lines !== []) {
                $text[] = implode("\n", $lines);
            }
        }
        $footer = self::cut($branding->footer);
        $text[] = '-- ' . "\n" . $footer;
        $head = $branding->logo ? '<img src="cid:' . \TuurioId\Core\Shared\Api\MailBranding::LOGO_CID . '" alt="' . self::escape($branding->siteName) . '" style="display:block;max-height:48px;max-width:200px;border:0">' : self::escape($branding->siteName);
        $document = '<!doctype html><html lang="' . self::escape($language) . '"><head><meta charset="utf-8">' . '<meta name="viewport" content="width=device-width, initial-scale=1"><title>' . self::escape($heading) . '</title></head>' . '<body style="margin:0;padding:0;background:#f0f0f1">' . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f0f0f1;padding:24px 0"><tr><td align="center">' . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border:1px solid #dcdcde;font-family:Arial,Helvetica,sans-serif">' . '<tr><td style="padding:20px 32px;border-bottom:4px solid ' . $branding->color . ';font-size:18px;font-weight:bold;color:#1d2327">' . $head . '</td></tr>' . '<tr><td style="padding:24px 32px 12px;font-size:21px;font-weight:bold;line-height:1.3;color:#1d2327">' . self::escape($heading) . '</td></tr>' . implode('', $html) . '<tr><td style="padding:16px 32px;border-top:1px solid #dcdcde;font-size:13px;line-height:1.5;color:#50575e">' . self::escape($footer) . '</td></tr>' . '</table></td></tr></table></body></html>';
        return ['text' => implode("\n\n", $text) . "\n", 'html' => $document];
    }
    /**
     * Cuts a text into its paragraphs, and each paragraph at its web addresses, in order.
     *
     * @param string       $body      The text.
     * @param list<string> $addresses The addresses the text's values mark as such; anything else that
     *                                looks like an address stays text.
     *
     * @return list<list<array{0: 'text'|'address', 1: string}>> The paragraphs, each as its pieces of
     *                                                          text and its addresses.
     */
    private static function paragraphs(string $body, array $addresses): array
    {
        $paragraphs = [];
        foreach (preg_split('/\n\s*\n/', $body) ?: [] as $paragraph) {
            $pieces = [];
            $offset = 0;
            $matches = [];
            preg_match_all(self::ADDRESS, $paragraph, $matches, \PREG_OFFSET_CAPTURE);
            foreach ($matches[0] as [$address, $at]) {
                if (!in_array($address, $addresses, \true)) {
                    continue;
                }
                self::piece(substr($paragraph, $offset, $at - $offset), $pieces);
                $pieces[] = ['address', $address];
                $offset = $at + strlen($address);
            }
            self::piece(substr($paragraph, $offset), $pieces);
            if ($pieces !== []) {
                $paragraphs[] = $pieces;
            }
        }
        return $paragraphs;
    }
    /**
     * Adds a piece of text of a paragraph, with its white space made single.
     *
     * @param string                                         $text   The piece.
     * @param list<array{0: 'text'|'address', 1: string}> $pieces The pieces so far.
     *
     * @param-out list<array{0: 'text'|'address', 1: string}> $pieces
     */
    private static function piece(string $text, array &$pieces): void
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        if ($text !== '') {
            $pieces[] = ['text', $text];
        }
    }
    /**
     * Cuts a footer to its longest length.
     *
     * @param string $footer The footer.
     *
     * @return string At most {@see MailBranding::MAX_FOOTER} characters, without control characters.
     */
    private static function cut(string $footer): string
    {
        $clean = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $footer));
        // Characters, not bytes, without a dependency on mbstring.
        return preg_match('/^.{0,' . \TuurioId\Core\Shared\Api\MailBranding::MAX_FOOTER . '}/su', $clean, $cut) === 1 ? $cut[0] : '';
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
