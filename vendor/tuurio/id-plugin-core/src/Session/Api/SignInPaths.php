<?php

/**
 * The website's ways in: two-step sign-in page and the own password sign-in.
 *
 * Use case UC-12, step 0, and UC-08, error F6. Requirements ANF-KERN-401 (the sign-in page first asks
 * only for the e-mail address; the password field appears only for an account without a link while
 * the own password sign-in is on), ANF-KERN-402 (the website's own sign-in refuses linked accounts on
 * the server, and every account while it is off; the emergency access arrives with UC-24),
 * ANF-KERN-403 (at most 10 queries per IP address and 5 per e-mail address in 10 minutes),
 * ANF-KERN-404 (an administrator switches the own password sign-in off only with the own account
 * linked; an "off" stored during the setup takes effect only once an administrator is linked),
 * ANF-KERN-122 (an account that is "address unchecked" gets no password field and no password sign-in)
 * and ANF-KERN-140; E-06, variant 4.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Api;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AccountLinks;
use TuurioId\Core\AccountLink\Api\AddressStates;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\ClientAddressSource;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Protection\Api\ClientIp;
use TuurioId\Core\Protection\Api\RateLimiter;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\SettingsWriter;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\GuardedLogger;
/**
 * Decides the next step of the sign-in page and whether an account may use the website's password.
 *
 * Every other case than "an account without a link exists, is not 'address unchecked' and the own
 * password sign-in is on" goes to Tuurio, also an address the website does not know (E-06,
 * ANF-KERN-401, ANF-KERN-122). The system binding enforces
 * {@see self::mayUsePassword()} in every own sign-in path of the host: the password check, "forgot
 * password", sign-in links and application passwords.
 *
 * While the initial setup lasts (no account linked, {@see AccountLinks::isInitialSetup()}), the own
 * password sign-in stays on whatever is stored, so the administrator who set the plugin up can still
 * sign in and link the own account (ANF-KERN-404 (2)). Switching it off is possible only for an
 * administrator of the whole installation whose own account is a usable linked account with backend
 * access (ANF-KERN-404 (1), ANF-KERN-140). Switching it back on weakens the protection and needs the
 * renewed sign-in of ANF-KERN-608; it arrives with the change of settings (UC-02).
 */
final class SignInPaths
{
    /**
     * Queries per IP address and window ("Fristen Block 4a").
     */
    public const LIMIT_PER_IP = 10;
    /**
     * Queries per e-mail address and window ("Fristen Block 4a").
     */
    public const LIMIT_PER_EMAIL = 5;
    /**
     * Length of the window in seconds ("Fristen Block 4a").
     */
    public const WINDOW_SECONDS = 600;
    /**
     * The log; a failing log changes nothing ({@see GuardedLogger}).
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the sign-in paths.
     *
     * @param CoreSettings     $settings The settings.
     * @param AccountDirectory $accounts The website's accounts.
     * @param AccountLinks     $links    Lookup of account links.
     * @param RateLimiter      $limiter  The limiter.
     * @param SiteContext      $site     The website and the current request.
     * @param SettingsWriter     $writer   The one write path of the settings.
     * @param LoggerInterface    $logger   The log.
     * @param AddressStates|null $states   The state "address unchecked" (ANF-KERN-122); null for a
     *                                     binding without the account module, then no account has it.
     * @param ClientAddressSource|null $addresses The host's own resolution of the visitor's address for
     *                                           the limit per address, if the binding offers one; it
     *                                           then counts alone ({@see ClientIp}).
     */
    public function __construct(private readonly CoreSettings $settings, private readonly AccountDirectory $accounts, private readonly AccountLinks $links, private readonly RateLimiter $limiter, private readonly SiteContext $site, private readonly SettingsWriter $writer, LoggerInterface $logger, private readonly ?AddressStates $states = null, private readonly ?ClientAddressSource $addresses = null)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Decides the step after the e-mail address.
     *
     * @param ServerRequestInterface $request The request of the sign-in page.
     * @param string                 $email   The address the person entered.
     *
     * @return SignInRoute The password field, the Tuurio sign-in with the address as hint, or a pause;
     *                     a pause as well if the visitor's address cannot be resolved, logged as an
     *                     unexpected error (ANF-KERN-502).
     */
    public function route(ServerRequestInterface $request, string $email): \TuurioId\Core\Session\Api\SignInRoute
    {
        $email = trim($email);
        try {
            $ip = ClientIp::resolve($request, $this->settings->trustedProxies(), $this->addresses) ?? 'unknown';
        } catch (\Throwable $unexpected) {
            // No address means no limit to count against, and the request's headers are no substitute.
            $this->logger->error('tuurio-id.sign-in.unexpected-error', ['error' => $unexpected::class]);
            return \TuurioId\Core\Session\Api\SignInRoute::paused();
        }
        if (!$this->limiter->allow('sign-in-ip', $ip, self::LIMIT_PER_IP, self::WINDOW_SECONDS) || !$this->limiter->allow('sign-in-email', strtolower($email), self::LIMIT_PER_EMAIL, self::WINDOW_SECONDS)) {
            return \TuurioId\Core\Session\Api\SignInRoute::paused();
        }
        if ($email === '' || strlen($email) > 254 || preg_match('/^[^\x00-\x20\x7F]+$/Du', $email) !== 1) {
            return \TuurioId\Core\Session\Api\SignInRoute::tuurio(null);
        }
        if ($this->passwordSignInIsOn()) {
            foreach ($this->accounts->findByEmail($email, $this->site->accountPool()) as $account) {
                if ($this->links->tuurioAccountFor($account) === null && !$this->isUnverified($account)) {
                    return \TuurioId\Core\Session\Api\SignInRoute::password();
                }
            }
        }
        return \TuurioId\Core\Session\Api\SignInRoute::tuurio($email);
    }
    /**
     * Decides whether a plain call of the sign-in page goes straight to Tuurio, while the own password
     * sign-in is off.
     *
     * Every such call starts a flow, which keeps an entry for a while; so the call counts against the
     * same limit per device as step 1, and above it the page shows step 1 with the pause instead
     * (ANF-KERN-401, ANF-KERN-403; E-06, addition). The limit per e-mail address does not apply: the
     * call carries none.
     *
     * @param ServerRequestInterface $request The request of the sign-in page.
     *
     * @return SignInRoute The Tuurio sign-in without a hint, or a pause; a pause as well if the
     *                     visitor's address cannot be resolved, logged as an unexpected error
     *                     (ANF-KERN-502).
     */
    public function direct(ServerRequestInterface $request): \TuurioId\Core\Session\Api\SignInRoute
    {
        try {
            $ip = ClientIp::resolve($request, $this->settings->trustedProxies(), $this->addresses) ?? 'unknown';
        } catch (\Throwable $unexpected) {
            $this->logger->error('tuurio-id.sign-in.unexpected-error', ['error' => $unexpected::class]);
            return \TuurioId\Core\Session\Api\SignInRoute::paused();
        }
        return $this->limiter->allow('sign-in-ip', $ip, self::LIMIT_PER_IP, self::WINDOW_SECONDS) ? \TuurioId\Core\Session\Api\SignInRoute::tuurio(null) : \TuurioId\Core\Session\Api\SignInRoute::paused();
    }
    /**
     * Tells whether an account may sign in with the website's own password.
     *
     * @param AccountRef $account The account.
     *
     * @return bool False for a linked account, for an account that is "address unchecked"
     *              (ANF-KERN-122, ANF-KERN-402), and for every account while the own password sign-in
     *              is off.
     */
    public function mayUsePassword(AccountRef $account): bool
    {
        return $this->passwordSignInIsOn() && $this->links->tuurioAccountFor($account) === null && !$this->isUnverified($account);
    }
    /**
     * Tells whether an account is "address unchecked" or "link pending"; both refuse every own sign-in
     * of the website (ANF-KERN-402, ANF-KERN-145): one definition for both states.
     *
     * @param AccountRef $account The account.
     *
     * @return bool True if the account module marks it so.
     */
    private function isUnverified(AccountRef $account): bool
    {
        return $this->states !== null && ($this->states->isUnverified($account) || $this->states->isLinkPending($account));
    }
    /**
     * Tells whether the website's own password sign-in for accounts without a link is in effect.
     *
     * @return bool The stored setting; during the initial setup always true (ANF-KERN-404 (2)).
     */
    public function passwordSignInIsOn(): bool
    {
        return $this->settings->passwordLoginForUnlinked() || $this->links->isInitialSetup();
    }
    /**
     * Switches the own password sign-in for accounts without a link off.
     *
     * @param AccountRef $actor The administrator who switches it off.
     *
     * @return bool True if it is off now; false if the actor is no administrator of the whole
     *              installation or the own account is no usable linked account with backend access
     *              (ANF-KERN-404 (1)).
     *
     * @throws \RuntimeException If the settings cannot be stored.
     */
    public function switchOffPasswordSignIn(AccountRef $actor): bool
    {
        $logContext = ['account' => $actor->id, 'pool' => $actor->pool];
        if (!$this->accounts->status($actor)->administersInstallation() || !$this->links->isUsableLinkedBackendAccount($actor)) {
            $this->logger->notice('tuurio-id.settings.refused', ['setting' => CoreSettings::PASSWORD_LOGIN_FOR_UNLINKED, 'reason' => 'own account not linked, or no administrator of the installation'] + $logContext);
            return \false;
        }
        // The log names the value before and after the change (ANF-KERN-608), the one before read from
        // the settings as the write path stores them now.
        $previous = \true;
        $this->writer->change(static function (array $stored) use (&$previous): array {
            $previous = CoreSettings::passwordLoginForUnlinkedIn($stored);
            return [CoreSettings::PASSWORD_LOGIN_FOR_UNLINKED => \false];
        });
        $this->logger->info('tuurio-id.settings.changed', ['setting' => CoreSettings::PASSWORD_LOGIN_FOR_UNLINKED, 'previous' => $previous, 'value' => \false] + $logContext);
        return \true;
    }
}
