<?php

/**
 * How a removal through the plugin's page ended.
 *
 * Use case UC-05, step 6. Requirement ANF-KERN-629 (3): at the end the notice that the website is still
 * registered at Tuurio, with the link to the tenant's administration Tuurio named (ANF-KERN-505).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Either the redirect of a refusal, or the final notice with its link.
 *
 * After a removal the plugin's own pages are gone with its data; the binding shows
 * {@see self::$notice} on the host's page that confirms the removal, with {@see self::$adminUrl} as a
 * link where it is known.
 */
final class RemovalOutcome
{
    /**
     * Creates the outcome.
     *
     * @param bool                   $removed  True if every piece of data was deleted.
     * @param ResponseInterface|null $refusal  The redirect to the page with a message, if nothing was
     *                                         removed.
     * @param UserMessage|null       $notice   The final notice after the removal.
     * @param string|null            $adminUrl The address of the tenant's administration Tuurio named in
     *                                         the guided setup, if any; never derived.
     */
    private function __construct(public readonly bool $removed, public readonly ?ResponseInterface $refusal, public readonly ?UserMessage $notice, public readonly ?string $adminUrl)
    {
    }
    /**
     * The removal is done.
     *
     * @param string|null $adminUrl The address of the tenant's administration, if known.
     *
     * @return self The outcome with {@see UserMessage::RemovedStillAtTuurio}.
     */
    public static function removed(?string $adminUrl): self
    {
        return new self(\true, null, UserMessage::RemovedStillAtTuurio, $adminUrl);
    }
    /**
     * Nothing was removed.
     *
     * @param ResponseInterface $refusal The redirect with the message.
     *
     * @return self The outcome.
     */
    public static function refused(ResponseInterface $refusal): self
    {
        return new self(\false, $refusal, null, null);
    }
}
