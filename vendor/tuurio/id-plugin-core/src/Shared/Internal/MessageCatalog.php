<?php

/**
 * One part of the message list of the core.
 *
 * Use cases UC-12 and UC-13. Requirements ANF-KERN-613 (English is the source language; every text
 * goes through the host's translation) and ANF-KERN-744 (every text states its kind and its readers).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Internal;

use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\TextAudience;
use TuurioId\Core\Shared\Api\TextKind;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Names what each part of {@see UserMessage} holds for its texts.
 *
 * Every case of {@see UserMessage} belongs to exactly one part; a part answers null, or an empty list
 * of placeholders, for a text of another part.
 *
 * Example:
 *
 * ```php
 * $kind = SignInTexts::kind(UserMessage::SignInExpired);
 * ```
 */
interface MessageCatalog
{
    /**
     * Returns the kind of a text of this part.
     *
     * @param UserMessage $message The text.
     *
     * @return TextKind|null The kind, or null if the text belongs to another part.
     */
    public static function kind(UserMessage $message): ?TextKind;
    /**
     * Returns the readers of a text of this part.
     *
     * @param UserMessage $message The text.
     *
     * @return TextAudience|null The readers, or null if the text belongs to another part.
     */
    public static function audience(UserMessage $message): ?TextAudience;
    /**
     * Returns what each placeholder of a text of this part holds, in the order of their numbers.
     *
     * @param UserMessage $message The text.
     *
     * @return list<MessagePlaceholder> One entry per numbered placeholder; empty for a text without
     *                                  placeholders or of another part.
     */
    public static function placeholders(UserMessage $message): array;
}
