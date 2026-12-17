<?php

/**
 * The kind of a text a plugin shows or sends.
 *
 * Use cases UC-04 and UC-40. Requirements ANF-KERN-744 (every text states its kind and its readers; a
 * text without one of them is an error) and ANF-KERN-743 (every kind of text has an upper limit of
 * characters and sentences).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Names where a text stands, so that the text check can hold it against the limit of its kind.
 *
 * The limits differ by kind: a label has to fit on a button, a notice may take two sentences. A check
 * that does not know the kind of a text can therefore not decide whether the text is too long, which
 * is why the kind is stated with the text and not guessed from its wording. The requirement names
 * five kinds; the e-mail is split into subject and body here, because only the subject has a limit of
 * characters while the body follows the fixed structure of the e-mails (ANF-KERN-616).
 */
enum TextKind : string
{
    /**
     * A label: the text of a button, a heading, the name of a field or of a column.
     */
    case Label = 'label';
    /**
     * A help text: the explanation below a field or on a card.
     */
    case Help = 'help';
    /**
     * A notice: a result of the diagnosis, a note on the start page or under "good to know".
     */
    case Notice = 'notice';
    /**
     * A message: what a person reads after an action, for example after signing in or saving.
     */
    case Message = 'message';
    /**
     * The subject of an e-mail.
     */
    case MailSubject = 'mail_subject';
    /**
     * The text of an e-mail below its subject.
     */
    case MailBody = 'mail_body';
}
