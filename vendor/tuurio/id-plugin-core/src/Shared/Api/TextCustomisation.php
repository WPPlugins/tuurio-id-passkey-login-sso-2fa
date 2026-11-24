<?php

/**
 * The declared interface through which agencies adjust the core's texts.
 *
 * Use cases UC-01, UC-12 and UC-16. Requirements ANF-KERN-610 (agencies may adjust the texts through a
 * declared interface) and ANF-KERN-613 (every text keeps its translation and its numbered placeholders).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Implemented by the system binding on top of the host's way to adjust texts, for example a filter or
 * a setting an agency fills in.
 *
 * The binding asks it for every text it shows and passes the answer to {@see CustomText::choose()},
 * which takes it only if it keeps the placeholders of the original; otherwise the translated text
 * stays. So an adjusted text can change the wording, but never drop the name of the sign-in service or
 * an address the original shows, and never add a value the core does not fill in.
 */
interface TextCustomisation
{
    /**
     * Returns an agency's own wording of a text.
     *
     * @param UserMessage $message  The text.
     * @param string      $language The language of the page as a language tag, for example `de-DE`.
     *
     * @return string|null The adjusted text with the same numbered placeholders, or null to keep the
     *                     translated one.
     */
    public function customText(\TuurioId\Core\Shared\Api\UserMessage $message, string $language): ?string;
}
