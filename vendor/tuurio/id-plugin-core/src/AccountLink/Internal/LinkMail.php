<?php

/**
 * The service named in notifications sent to the owner of a linked account.
 *
 * Use cases UC-08, UC-11, UC-20 and UC-22. Requirements ANF-KERN-111, ANF-KERN-126,
 * ANF-KERN-601, ANF-KERN-610 and ANF-KERN-616.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Internal;

use TuurioId\Core\Binding\Api\Mailer;
use TuurioId\Core\Binding\Api\NamedMail;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Oidc\Api\ProviderDirectory;
use TuurioId\Core\Settings\Api\Connection;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * The own administrator link and the other ways of linking send the same message.
 * The warning about a pending address uses the same service name.
 *
 * Example: $notify = $mail->prepareNotice($account, $identity->issuer); $notify();
 */
final class LinkMail
{
    /**
     * Creates the sender.
     *
     * @param Mailer            $mailer   The site's mailer.
     * @param SiteContext       $site     The website of the request.
     * @param CoreSettings      $settings The current consent and connection.
     * @param ProviderDirectory $provider The tenant's checked discovery.
     */
    public function __construct(private readonly Mailer $mailer, private readonly SiteContext $site, private readonly CoreSettings $settings, private readonly ProviderDirectory $provider)
    {
    }
    /**
     * Prepares the notice before the write. Only the returned action may read discovery or send
     * mail, once the link is confirmed and the transaction has ended.
     *
     * @param AccountRef      $account    The linked website account.
     * @param Issuer          $issuer     The issuer of the link.
     * @param Connection|null $connection The connection of the confirmed administrator link, if given.
     *
     * @return \Closure(): bool The action reporting whether the mailer accepted the message.
     */
    public function prepareNotice(AccountRef $account, Issuer $issuer, ?Connection $connection = null): \Closure
    {
        $name = $this->prepareName($issuer, $connection);
        return function () use ($account, $issuer, $name): bool {
            $values = MailValues::website($this->site->currentSite()->homeUrl)->with(MessagePlaceholder::TenantDomain, $issuer->value)->with(MessagePlaceholder::ServiceName, $name());
            return NamedMail::toAccount($this->mailer, $account, UserMessage::OwnLinkNoticeSubject, UserMessage::OwnLinkNoticeBody, $values);
        };
    }
    /**
     * Reads the visitor name only for the connection of this notification. Missing branding or a
     * failed lookup must leave the notification deliverable. The binding translates the empty value
     * in the recipient's language when it fills the text.
     *
     * @param Issuer          $issuer     The issuer of the link.
     * @param Connection|null $connection The connection of the confirmed administrator link, if given.
     *
     * @return \Closure(): string Looks up the name later, or returns an empty string for neutral wording.
     */
    public function prepareName(Issuer $issuer, ?Connection $connection = null): \Closure
    {
        $neutral = static fn(): string => '';
        try {
            $stored = $this->settings->snapshot();
            $current = CoreSettings::connectionIn($stored);
            if ($current === null || !$issuer->equals($current->issuer->value) || $connection !== null && !$current->equals($connection) || !CoreSettings::consentGivenIn($stored)) {
                return $neutral;
            }
            $setup = CoreSettings::setupIdIn($stored);
        } catch (\Throwable) {
            return $neutral;
        }
        return function () use ($current, $setup): string {
            try {
                if (!$this->unchanged($current, $setup)) {
                    return '';
                }
                $name = $this->provider->signInButton($current->issuer)->serviceName();
                return $name !== null && $this->unchanged($current, $setup) ? $name : '';
            } catch (\Throwable) {
                return '';
            }
        };
    }
    /**
     * Checks consent, client and setup together before and after the lookup.
     *
     * @param Connection  $connection The original connection.
     * @param string|null $setup      The original setup identifier, absent on older installations.
     *
     * @return bool Whether this connection may still supply the name.
     *
     * @phpstan-impure
     */
    private function unchanged(Connection $connection, ?string $setup): bool
    {
        $stored = $this->settings->snapshot();
        $current = CoreSettings::connectionIn($stored);
        return $current !== null && $current->equals($connection) && CoreSettings::consentGivenIn($stored) && CoreSettings::setupIdIn($stored) === $setup;
    }
}
