<?php

/**
 * What the emergency access page shows.
 *
 * Use case UC-24, step 5. Requirements ANF-KERN-406 (1) (no page without a set value), ANF-KERN-428
 * and ANF-KERN-432 (headers of a page the core delivers) and ANF-KERN-429 (the form carries a protection
 * value).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Either the form of the open emergency access or nothing.
 *
 * While {@see self::$open} is false the system binding answers the page's address as an unknown page
 * (status 404), the same for every reason, so that nobody learns from outside whether a code is set.
 * While it is true the binding shows {@see self::title()}, {@see self::intro()} and a form sent with
 * `POST` to its address that calls {@see EmergencyAccess::submit()}: hidden field
 * {@see FormTokens::FIELD} with {@see self::$formToken}, field {@see EmergencyAccess::CODE_FIELD}
 * (type `password`, no autocomplete) and field {@see EmergencyAccess::ACCOUNT_FIELD}. In both cases the
 * answer carries {@see self::headers()} and the cookies {@see self::setCookies()}.
 */
final class EmergencyAccessPage
{
    /**
     * Creates the page.
     *
     * @param bool           $open      True if the form is shown.
     * @param FormToken|null $formToken The protection value of the form, while open.
     */
    private function __construct(public readonly bool $open, public readonly ?\TuurioId\Core\Protection\Api\FormToken $formToken)
    {
    }
    /**
     * The open emergency access.
     *
     * @param FormToken $formToken The protection value of the form.
     *
     * @return self The page with the form.
     */
    public static function open(\TuurioId\Core\Protection\Api\FormToken $formToken): self
    {
        return new self(\true, $formToken);
    }
    /**
     * No emergency access page.
     *
     * @return self The page the binding answers with status 404.
     */
    public static function closed(): self
    {
        return new self(\false, null);
    }
    /**
     * Returns the title.
     *
     * @return UserMessage {@see UserMessage::EmergencyAccessTitle}.
     */
    public function title(): UserMessage
    {
        return UserMessage::EmergencyAccessTitle;
    }
    /**
     * Returns the explanation above the form.
     *
     * @return UserMessage {@see UserMessage::EmergencyAccessIntro}.
     */
    public function intro(): UserMessage
    {
        return UserMessage::EmergencyAccessIntro;
    }
    /**
     * Returns the headers of the answer.
     *
     * @return array<string, string> The headers of every page the core delivers ({@see PageHeaders}).
     */
    public function headers(): array
    {
        return \TuurioId\Core\Protection\Api\PageHeaders::forCorePage();
    }
    /**
     * Returns the cookies the answer sets.
     *
     * @return list<string> The binding cookie of the protection value while open; none otherwise.
     */
    public function setCookies(): array
    {
        return $this->formToken === null ? [] : [$this->formToken->bindingCookie];
    }
}
