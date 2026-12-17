<?php

/**
 * What the system binding shows on the page of the guided setup.
 *
 * Use case UC-01, step 3, errors F5 and F6. Requirements ANF-KERN-602 (1), (a), (b), (c), (i), E-A3
 * and the warning before a new guided setup, ANF-KERN-604, ANF-KERN-612 and ANF-KERN-429.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Protection\Api\PageHeaders;
use TuurioId\Core\Shared\Api\SiteAddress;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Tells the binding which step of the guided way to show and what belongs on it, in the host's markup.
 *
 * {@see GuidedStep::Ready}: the addresses of {@see self::$main} and {@see self::$additional} with
 * {@see UserMessage::GuidedAddressesHeading} and a form to the
 * binding's address that calls {@see GuidedSetup::start()} with the hidden fields
 * {@see FormTokens::FIELD} = {@see self::$startToken} and {@see GuidedSetup::ADDRESSES_FIELD} =
 * {@see self::$fingerprint}. {@see GuidedStep::Approval} and {@see GuidedStep::Confirmation}: the
 * link {@see self::$browserUrl}, opened exactly as given, a form that calls
 * {@see GuidedSetup::proceed()} with {@see self::$continueToken}, one that calls
 * {@see GuidedSetup::cancel()} with {@see self::$cancelToken}, and the form that starts again with
 * {@see self::$startToken}, the addresses and the tick box {@see GuidedSetup::REPLACE_RUN_FIELD}
 * ({@see UserMessage::GuidedReplaceRunConfirm}): an open run is replaced only with it (ANF-KERN-136). {@see GuidedStep::Unavailable}: the
 * text {@see self::$reason}. The way by hand ({@see Setup}) stays offered on every step. A message of
 * the previous action arrives as the parameter `tuurio-id-message` of the address. The page never
 * holds the provisioning session, the device code or a proof of Tuurio (ANF-KERN-602 (c)).
 */
final class GuidedSetupPage
{
    /**
     * Creates the page state.
     *
     * @param GuidedStep        $step           The step to show.
     * @param UserMessage|null  $reason         Why the guided way is not offered.
     * @param SiteAddress|null  $main           The main address to register.
     * @param list<SiteAddress> $additional     The further addresses to register, one per further
     *                                          domain.
     * @param string|null       $fingerprint    The fingerprint of the shown addresses.
     * @param FormToken|null    $startToken     The protection value of the form that starts.
     * @param FormToken|null    $continueToken  The protection value of the form that asks again.
     * @param FormToken|null    $cancelToken    The protection value of the form that cancels.
     * @param string|null       $browserUrl     The address at Tuurio to open: the confirmation in the
     *                                          browser or the confirmation of the write.
     * @param int|null          $validUntil     Until when the current step of an open run holds, as
     *                                          Unix time, so that the page can show it (UC-01 step 3).
     * @param int|null          $interval       Seconds Tuurio asks to wait between two requests of an
     *                                          open run, so that a page asking by itself keeps it.
     * @param bool              $newClient      True on a connected website: the guided way changes it
     *                                          to a new client of the same tenant (ANF-KERN-749).
     * @param ClientRenewalOutcome|null $outcome How the last change to a new client ended, with the
     *                                          values to show under its message.
     */
    public function __construct(public readonly \TuurioId\Core\Settings\Api\GuidedStep $step, public readonly ?UserMessage $reason = null, public readonly ?SiteAddress $main = null, public readonly array $additional = [], public readonly ?string $fingerprint = null, public readonly ?FormToken $startToken = null, public readonly ?FormToken $continueToken = null, public readonly ?FormToken $cancelToken = null, public readonly ?string $browserUrl = null, public readonly ?int $validUntil = null, public readonly ?int $interval = null, public readonly bool $newClient = \false, public readonly ?\TuurioId\Core\Settings\Api\ClientRenewalOutcome $outcome = null)
    {
    }
    /**
     * Returns the headers the page sends.
     *
     * @return array<string, string> The core's page headers while a step is shown; empty otherwise.
     */
    public function headers(): array
    {
        return $this->step === \TuurioId\Core\Settings\Api\GuidedStep::None ? [] : PageHeaders::forCorePage();
    }
    /**
     * Returns the cookies the page sends.
     *
     * @return list<string> The binding cookies of the forms, once each.
     */
    public function setCookies(): array
    {
        $cookies = [];
        foreach ([$this->startToken, $this->continueToken, $this->cancelToken] as $token) {
            if ($token !== null) {
                $cookies[] = $token->bindingCookie;
            }
        }
        return array_values(array_unique($cookies));
    }
}
