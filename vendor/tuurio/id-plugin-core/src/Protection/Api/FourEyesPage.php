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

use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * The open requests the current account may decide on or withdraw, the warning after the approval
 * switched itself off, the hints about lapsed requests, and what the page says at the switch.
 */
final class FourEyesPage
{
    /**
     * Creates the page.
     *
     * @param list<FourEyesItem>   $items      The requests.
     * @param UserMessage|null     $notice     {@see UserMessage::FourEyesSwitchedOff} from the moment the
     *                                         approval switched itself off until an administrator
     *                                         switches it on again; otherwise null (ANF-KERN-425).
     * @param list<string>         $setCookies The binding cookies of the forms' protection values.
     * @param list<FourEyesLapsed> $lapsed     The hints for the current account: its requests that
     *                                         lapsed, the newest first (ANF-KERN-424).
     * @param list<UserMessage>    $facts      What the page says at the switch, in order
     *                                         ({@see FourEyesApproval::facts()}, ANF-KERN-423).
     * @param list<AccountRef>     $approvers  The accounts that can approve a request of the current
     *                                         account; the values of
     *                                         {@see UserMessage::FourEyesFactApprovers} are their number
     *                                         and their names.
     */
    public function __construct(public readonly array $items, public readonly ?UserMessage $notice, private readonly array $setCookies, public readonly array $lapsed = [], public readonly array $facts = [], public readonly array $approvers = [])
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
