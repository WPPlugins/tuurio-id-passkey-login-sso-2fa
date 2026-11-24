<?php

/**
 * What a page of the setup shows.
 *
 * Use case UC-01, steps 1 to 7. Requirements ANF-KERN-601, ANF-KERN-602 (only administrators of the
 * website reach the setup), ANF-KERN-603 (the three lines of the check), ANF-KERN-604 (the three
 * addresses with the hint), ANF-KERN-429 (every action is a form with a protection value),
 * ANF-KERN-431 (the client secret is never shown again), ANF-KERN-432 and ANF-KERN-612 (errors at the
 * field).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Oidc\Api\ConnectionCheck;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Protection\Api\PageHeaders;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Tells the system binding which step to show and what belongs on it, in the host's markup.
 *
 * {@see self::$state} null: nothing; the account is no administrator of the installation. Otherwise
 * the binding shows the step {@see self::$step} of the setup with its texts, and the form of that
 * step sent with `POST` to the binding's address that calls the matching method of {@see Setup},
 * with the hidden field {@see FormTokens::FIELD} holding {@see self::$formToken}:
 * {@see SetupStep::Consent} the tick box {@see Setup::CONSENT_FIELD}; {@see SetupStep::AccessData}
 * the addresses for Tuurio with {@see TuurioAddresses::hint()}, the fields {@see Setup::TENANT_DOMAIN_FIELD}
 * and {@see Setup::CLIENT_ID_FIELD} filled with {@see self::$tenantDomain} and {@see self::$clientId}
 * (while {@see self::$tenantFixed}, the tenant domain as text without a field, which the form then
 * does not send),
 * and the empty field {@see Setup::CLIENT_SECRET_FIELD} with "saved" while {@see self::$secretStored};
 * the binding's own hint on providing a key while {@see self::$secretProtectable} is false;
 * {@see SetupStep::Check} the lines of {@see self::$check} with their results and its message, and
 * the button that checks again, with the hints {@see self::$hints} and the name of the tenant's plan
 * {@see self::$planName} where Tuurio named one (ANF-KERN-605). Each entry of {@see self::$fieldErrors} is shown at its field and as
 * text (ANF-KERN-612). A message of the previous action arrives as the parameter `tuurio-id-message`
 * of the address, as on the core's other pages. The page sends {@see self::headers()} and
 * {@see self::setCookies()}.
 */
final class SetupPage
{
    /**
     * Creates the page state.
     *
     * @param SetupState|null            $state             The state of the setup, or null for nothing
     *                                                      to show.
     * @param SetupStep|null             $step              The step to show.
     * @param FormToken|null             $formToken         The protection value of the step's form.
     * @param TuurioAddresses|null       $addresses         The addresses for Tuurio, of every area.
     * @param array<string, UserMessage> $fieldErrors       The message of each refused field of the
     *                                                      previous submission, by field name.
     * @param string|null                $tenantDomain      The tenant domain to show in its field: as
     *                                                      entered in a refused submission, else as
     *                                                      stored.
     * @param string|null                $clientId          The client ID to show in its field, likewise.
     * @param bool                       $secretStored      True if a client secret is stored; its field
     *                                                      stays empty all the same.
     * @param bool                       $secretProtectable True if the binding has a key to protect a
     *                                                      client secret.
     * @param ConnectionCheck|null       $check             The result of the last check of the stored
     *                                                      access data, if one is known.
     * @param list<UserMessage>          $hints             The hints on the settings and limits at
     *                                                      Tuurio, on the check's step.
     * @param string|null                $planName          The name of the tenant's plan Tuurio named
     *                                                      in the guided setup, if any.
     * @param list<UserMessage>          $domainNotices     The notices on the tenant domain to show
     *                                                      before its field: the warning that Tuurio
     *                                                      deletes every passkey when an own domain is
     *                                                      activated (ANF-KERN-135 (1)), or, while the
     *                                                      tenant domain is fixed, what can be changed
     *                                                      and how (UC-01 F8).
     * @param bool                       $tenantFixed       True if the website was connected once: the
     *                                                      tenant domain is shown without a field, and
     *                                                      only client ID and client secret of the
     *                                                      same tenant domain are entered (UC-01 F8).
     */
    public function __construct(public readonly ?\TuurioId\Core\Settings\Api\SetupState $state, public readonly ?\TuurioId\Core\Settings\Api\SetupStep $step = null, public readonly ?FormToken $formToken = null, public readonly ?\TuurioId\Core\Settings\Api\TuurioAddresses $addresses = null, public readonly array $fieldErrors = [], public readonly ?string $tenantDomain = null, public readonly ?string $clientId = null, public readonly bool $secretStored = \false, public readonly bool $secretProtectable = \false, public readonly ?ConnectionCheck $check = null, public readonly array $hints = [], public readonly ?string $planName = null, public readonly array $domainNotices = [], public readonly bool $tenantFixed = \false)
    {
    }
    /**
     * Nothing to show.
     *
     * @return self The page state for an account that is no administrator of the installation.
     */
    public static function none(): self
    {
        return new self(null);
    }
    /**
     * Returns the headers the page sends, as far as the host lets the binding set them.
     *
     * @return array<string, string> The core's page headers while a step is shown; empty otherwise.
     */
    public function headers(): array
    {
        return $this->state === null ? [] : PageHeaders::forCorePage();
    }
    /**
     * Returns the cookies the page sends.
     *
     * @return list<string> The binding cookie of the form, if there is a form.
     */
    public function setCookies(): array
    {
        return $this->formToken === null ? [] : [$this->formToken->bindingCookie];
    }
}
