<?php

/**
 * What the box in the profile of a linked account shows.
 *
 * Use case UC-16. Requirements ANF-KERN-611 and ANF-KERN-610.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Names the values and the texts of the box, in the order the binding shows them.
 */
final class ProfileBoxView
{
    /**
     * The texts of the box in their order: the connection, the address with the note where it is
     * managed, the link to the account page, and what deleting means. Each holds the service's name as
     * `%1$s`.
     */
    public const TEXTS = [UserMessage::ProfileBoxConnected, UserMessage::ProfileBoxEmailNote, UserMessage::ProfileBoxAccountPage, UserMessage::ProfileBoxDeletion];
    /**
     * The texts of the box, as {@see self::TEXTS}.
     *
     * @var list<UserMessage>
     */
    public readonly array $texts;
    /**
     * Creates the view.
     *
     * @param string|null $serviceName The service's name for `%1$s`, or null to use
     *                                 {@see UserMessage::ServiceNeutral}.
     * @param string|null $email       The e-mail address the website stores, shown only for reading,
     *                                 or null if it has none.
     * @param string|null $accountPage The account page at the tenant: `/` of the stored tenant domain
     *                                 (ANF-KERN-748), or null while the website is not connected; the
     *                                 box then names the page without a link.
     */
    public function __construct(public readonly ?string $serviceName, public readonly ?string $email, public readonly ?string $accountPage)
    {
        $this->texts = self::TEXTS;
    }
}
