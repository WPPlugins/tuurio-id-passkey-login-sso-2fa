<?php

/**
 * The values of an e-mail, named by what they hold instead of by the position of a placeholder.
 *
 * Use cases UC-08, UC-12 and UC-13 and every other use case that sends an e-mail. Requirements
 * ANF-KERN-616 (the core builds the parts of an e-mail), ANF-KERN-613 (every text goes through the
 * host's translation, each placeholder declares what it holds) and ANF-KERN-703 (modules work
 * together through declared interfaces): the module that sends an e-mail names the data of its
 * occasion, and the texts map that data onto their own numbered placeholders.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Immutable set of named values for the subject and the text of one e-mail.
 *
 * Why: a list in the order of the placeholders ties every sender to the wording of its texts; a
 * changed order in a text would need a change in the module that sends it. Named values leave the
 * order to the texts, which declare what each placeholder holds ({@see UserMessage::placeholders()}).
 *
 * How: {@see self::with()} adds a value of one kind. Where a text holds a kind more than once, for
 * example two links, the values of that kind fill its placeholders in the order of their numbers.
 * A kind with a value that is the same everywhere ({@see MessagePlaceholder::fixedValue()}) is filled
 * in without being given. {@see self::parametersFor()} builds the list the
 * {@see \TuurioId\Core\Binding\Api\Mailer} takes and refuses a set that does not fit the texts, so
 * a mistake shows as an error instead of as a wrong value in an e-mail.
 *
 * Example:
 *
 * ```php
 * $values = MailValues::website($home)->with(MessagePlaceholder::TenantDomain, $issuer);
 * $parameters = $values->parametersFor(UserMessage::UnlinkNoticeSubject, UserMessage::UnlinkNoticeBody);
 * ```
 */
final class MailValues
{
    /**
     * Creates a set.
     *
     * @param list<array{MessagePlaceholder, string}> $values The values in the order they were added.
     */
    private function __construct(private readonly array $values)
    {
    }
    /**
     * Returns the empty set, for texts without placeholders or as a start for {@see self::with()}.
     *
     * @return self A set without values.
     */
    public static function none(): self
    {
        return new self([]);
    }
    /**
     * Returns a set with the address of the website, as the start of an e-mail of the core.
     *
     * Every e-mail of the core names the website by its address and starts its subject with that
     * address without its scheme ({@see MessageValues::host()}); both come from the same address.
     *
     * @param string $address The address of the website, for example `https://www.example.org`.
     *
     * @return self A set with {@see MessagePlaceholder::WebsiteHost} and
     *              {@see MessagePlaceholder::WebsiteAddress}.
     */
    public static function website(string $address): self
    {
        return self::none()->with(\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessageValues::host($address))->with(\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, $address);
    }
    /**
     * Returns a copy with one more value of a kind.
     *
     * @param MessagePlaceholder $placeholder What the value holds.
     * @param string             $value       The value; it may be empty where the text allows it,
     *                                        for example a sentence without anything to add.
     *
     * @return self The copy; this set stays unchanged.
     */
    public function with(\TuurioId\Core\Shared\Api\MessagePlaceholder $placeholder, string $value): self
    {
        return new self([...$this->values, [$placeholder, $value]]);
    }
    /**
     * Builds the values for `%1$s`, `%2$s` and so on of a subject and a text.
     *
     * The placeholder at a position is the one the text declares there, else the one the subject
     * declares there. Each takes the next value of its kind.
     *
     * @param UserMessage $subject The subject line.
     * @param UserMessage $body    The text of the e-mail.
     *
     * @return list<string> One value per position, in the order of the numbers.
     *
     * @throws \LogicException If subject and text declare different kinds at the same position, a
     *                         declared placeholder has no value, or a value is left over that no
     *                         placeholder of either text takes; each is a mistake in the code.
     */
    public function parametersFor(\TuurioId\Core\Shared\Api\UserMessage $subject, \TuurioId\Core\Shared\Api\UserMessage $body): array
    {
        $given = [];
        foreach ($this->values as [$placeholder, $value]) {
            $given[$placeholder->value][] = $value;
        }
        $used = [];
        $parameters = [];
        foreach (self::declared($subject, $body) as $placeholder) {
            $kind = $placeholder->value;
            $number = $used[$kind] ?? 0;
            $used[$kind] = $number + 1;
            $fixed = $placeholder->fixedValue();
            if (isset($given[$kind][$number])) {
                $parameters[] = $given[$kind][$number];
            } elseif ($fixed !== null && !isset($given[$kind])) {
                $parameters[] = $fixed;
            } else {
                throw new \LogicException(sprintf('The e-mail %s has no value for its placeholder %s number %d', $body->value, $kind, $number + 1));
            }
        }
        foreach ($given as $kind => $values) {
            if (count($values) > ($used[$kind] ?? 0)) {
                throw new \LogicException(sprintf('The e-mail %s has no placeholder for a value of %s', $body->value, $kind));
            }
        }
        return $parameters;
    }
    /**
     * Lists the placeholders of an e-mail: the text's, extended by those of the subject beyond them.
     *
     * @param UserMessage $subject The subject line.
     * @param UserMessage $body    The text of the e-mail.
     *
     * @return list<MessagePlaceholder> One kind per position.
     *
     * @throws \LogicException If subject and text declare different kinds at the same position.
     */
    private static function declared(\TuurioId\Core\Shared\Api\UserMessage $subject, \TuurioId\Core\Shared\Api\UserMessage $body): array
    {
        $inSubject = $subject->placeholders();
        $inBody = $body->placeholders();
        $declared = [];
        for ($position = 0, $count = max(count($inSubject), count($inBody)); $position < $count; $position++) {
            $placeholder = $inBody[$position] ?? $inSubject[$position];
            if (isset($inSubject[$position]) && $inSubject[$position] !== $placeholder) {
                throw new \LogicException(sprintf('The subject %s and the text %s hold different values at %%%d$s', $subject->value, $body->value, $position + 1));
            }
            $declared[] = $placeholder;
        }
        return $declared;
    }
}
