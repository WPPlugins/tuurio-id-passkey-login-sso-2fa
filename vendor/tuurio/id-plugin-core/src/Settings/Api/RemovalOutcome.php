<?php

/**
 * How a removal through the plugin's page ended.
 *
 * Use case UC-05, step 6. Requirement ANF-KERN-629 (3): at the end the notice that the website is still
 * registered at Tuurio, with the link to the clients in the tenant's administration (ANF-KERN-505,
 * ANF-KERN-748).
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
     * @param string|null            $adminUrl The address of the clients in the tenant's administration,
     *                                         formed before the tenant domain was deleted; null if the
     *                                         website was not connected.
     * @param int|null               $waitSeconds Seconds the data must still stay, if the removal was
     *                                         postponed because the host cannot forget the ended
     *                                         sessions at once (ANF-KERN-739); null otherwise.
     */
    private function __construct(public readonly bool $removed, public readonly ?ResponseInterface $refusal, public readonly ?UserMessage $notice, public readonly ?string $adminUrl, public readonly ?int $waitSeconds = null)
    {
    }
    /**
     * The removal is done.
     *
     * @param string|null $adminUrl The address of the clients in the tenant's administration, if the
     *                              website was connected.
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
    /**
     * The removal is postponed: the accounts are locked and the sessions ended, the data stay.
     *
     * The binding shows the time left in its own words; the redirect carries the core's general
     * message that the data were not removed (ANF-KERN-739).
     *
     * @param ResponseInterface $answer      The redirect to the page with the message.
     * @param int               $waitSeconds Seconds until the removal can be asked for again; above 0.
     *
     * @return self The outcome.
     */
    public static function postponed(ResponseInterface $answer, int $waitSeconds): self
    {
        return new self(\false, $answer, null, null, max(1, $waitSeconds));
    }
}
