<?php

/**
 * What the waiting room shows to one administrator.
 *
 * Use case UC-20. Requirements ANF-KERN-112, ANF-KERN-114 (decide each entry, reject several at once),
 * ANF-KERN-115 (take back a refusal), ANF-KERN-140 (1) (only entries of the areas the administrator is
 * responsible for) and ANF-KERN-429 (every form carries a protection value).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\Protection\Api\FormToken;
/**
 * Holds the entries, the remembered refusals and the protection value of the page's forms.
 */
final class WaitingRoomPage
{
    /**
     * Creates the page.
     *
     * @param list<WaitingItem> $items     The open entries.
     * @param list<WaitingItem> $refusals  The remembered refusals, which can be taken back.
     * @param FormToken|null    $formToken The protection value of the forms; null if the viewer may not
     *                                     decide, then the page shows nothing.
     */
    public function __construct(public readonly array $items, public readonly array $refusals, public readonly ?FormToken $formToken)
    {
    }
    /**
     * Returns the cookies the page sets.
     *
     * @return list<string> The `Set-Cookie` values; empty without a form.
     */
    public function setCookies(): array
    {
        return $this->formToken === null ? [] : [$this->formToken->bindingCookie];
    }
}
