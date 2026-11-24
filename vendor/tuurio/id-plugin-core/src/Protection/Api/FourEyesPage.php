<?php

/**
 * What the settings page shows of the four-eyes approval.
 *
 * Use case UC-25, steps 4 and 6, error F6. Requirements ANF-KERN-423, ANF-KERN-425 (the notice
 * "four-eyes approval not possible, only one administrator") and ANF-KERN-432 (headers of the core's
 * content).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Shared\Api\UserMessage;
/**
 * The open requests the current account may decide on or withdraw, and the notice for a single
 * administrator.
 */
final class FourEyesPage
{
    /**
     * Creates the page.
     *
     * @param list<FourEyesItem> $items      The requests.
     * @param UserMessage|null   $notice     {@see UserMessage::FourEyesOnlyOneAdmin}, or null.
     * @param list<string>       $setCookies The binding cookies of the forms' protection values.
     */
    public function __construct(public readonly array $items, public readonly ?UserMessage $notice, private readonly array $setCookies)
    {
    }
    /**
     * Returns the headers of the answer, where the host lets the binding set them.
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
     * @return list<string> The binding cookies of the forms.
     */
    public function setCookies(): array
    {
        return $this->setCookies;
    }
}
