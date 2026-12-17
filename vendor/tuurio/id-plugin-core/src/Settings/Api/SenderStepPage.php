<?php

/**
 * What the step of the setup on the sender details shows.
 *
 * Use case UC-01 step 8a. Requirement ANF-KERN-742 (a), (d), (e).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * The form of the step, an entry that came back refused, and whether the installation has areas.
 *
 * The texts of the step are keys of the message list (`SenderStep*`); the system binding shows them,
 * the preview of the footer ({@see \TuurioId\Core\Shared\Api\MailLayout::cut()}) and, where
 * {@see self::$severalAreas} is true, its own sentence that the entry applies to every area.
 */
final class SenderStepPage
{
    /**
     * Creates the page.
     *
     * @param FormToken                  $formToken    The protection value of the form
     *                                                 ({@see SenderStep::PURPOSE}).
     * @param string                     $sender       The sender details to show again after a
     *                                                 refusal; empty otherwise.
     * @param string                     $imprint      The address of the imprint to show again; empty
     *                                                 otherwise.
     * @param array<string, UserMessage> $errors       The message of each refused field by its name
     *                                                 ({@see SenderStep::SENDER_FIELD},
     *                                                 {@see SenderStep::IMPRINT_FIELD}).
     * @param bool                       $severalAreas True if the installation has more than one area;
     *                                                 the step then says that the entry applies to all
     *                                                 (ANF-KERN-742 (e)).
     */
    public function __construct(public readonly FormToken $formToken, public readonly string $sender, public readonly string $imprint, public readonly array $errors, public readonly bool $severalAreas)
    {
    }
}
