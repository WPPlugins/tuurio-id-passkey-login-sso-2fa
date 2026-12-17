<?php

/**
 * What the page of the guided setup shows.
 *
 * Use case UC-01, step 3, and the change to a new client of the same tenant. Requirements
 * ANF-KERN-602 (1) (b) (addresses approved and not changed afterwards), ANF-KERN-749 (a), (e) and
 * ANF-KERN-746 (c) (only the page that offers the change asks for it), E-A3 and ANF-KERN-136 (the
 * forms of a run act only on that run).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Internal;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Settings\Api\ClientRenewal;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\GuidedSetup;
use TuurioId\Core\Settings\Api\GuidedSetupPage;
use TuurioId\Core\Settings\Api\GuidedStep;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Builds the step of the page with its forms from the stored run and the settings, read fresh.
 *
 * Example:
 *
 * ```php
 * $page = $pages->page($request, false);
 * ```
 */
final class GuidedPages
{
    /**
     * Creates the builder.
     *
     * @param CoreSettings       $settings   The settings.
     * @param AccountDirectory   $accounts   The website's accounts.
     * @param HostSessions       $sessions   The host's sessions.
     * @param ShortLivedStore    $store      Holds the run and the mark that Tuurio does not offer the way.
     * @param FormTokens         $formTokens Protection values of the core's forms.
     * @param GuidedAnswers      $answers    Builds the plan of the addresses.
     * @param ClientRenewal|null $renewal    The change to a new client; null where it is not wired.
     */
    public function __construct(private readonly CoreSettings $settings, private readonly AccountDirectory $accounts, private readonly HostSessions $sessions, private readonly ShortLivedStore $store, private readonly FormTokens $formTokens, private readonly \TuurioId\Core\Settings\Internal\GuidedAnswers $answers, private readonly ?ClientRenewal $renewal = null)
    {
    }
    /**
     * Tells the page of the guided way what to show ({@see GuidedSetup::page()}).
     *
     * @param ServerRequestInterface $request The request of the page.
     * @param bool                   $change  True for the page that offers the change to a new client
     *                                        of the same tenant on a connected website.
     *
     * @return GuidedSetupPage The step with its forms; {@see GuidedStep::None} for an account that is
     *                         no administrator of the installation, or before the consent.
     *
     * @throws \RuntimeException If the store or the settings fail.
     */
    public function page(ServerRequestInterface $request, bool $change): GuidedSetupPage
    {
        $current = $this->sessions->current();
        if ($current === null || !$this->accounts->status($current->account)->administersInstallation() || !$this->settings->consentGiven()) {
            return new GuidedSetupPage(GuidedStep::None);
        }
        $stored = $this->store->get(\TuurioId\Core\Settings\Internal\GuidedRun::KEY);
        $run = $stored === null ? null : \TuurioId\Core\Settings\Internal\GuidedRun::decode($stored);
        $newClient = $this->settings->wasConnected();
        $outcome = $this->renewal?->outcome();
        if ($newClient) {
            // On a connected website the guided way only changes to a new client of the same tenant,
            // and only where it is wired: at Tuurio the administrator could pick another tenant, whose
            // accounts the account links of this website do not know (UC-01 F8, ANF-KERN-749).
            if ($this->renewal === null || !$change) {
                return new GuidedSetupPage(GuidedStep::Unavailable, UserMessage::SetupTenantFixed);
            }
            $run = $run?->change === null ? null : $run;
            $refusal = $run === null ? $this->renewal->refusal($current->account) : null;
            if ($refusal !== null) {
                return new GuidedSetupPage(GuidedStep::Unavailable, $refusal, newClient: \true, outcome: $outcome);
            }
        }
        if ($run !== null && $run->change?->newClientId !== null) {
            $continue = $this->formTokens->issue($request, \TuurioId\Core\Settings\Internal\GuidedRuns::bound(GuidedSetup::PURPOSE_CONTINUE, $run), $current->id, GuidedSetup::FORM_SECONDS);
            // Both forms of the page are bound to the same browser: the second one sees the first one's cookie.
            [$name, $value] = explode('=', explode(';', $continue->bindingCookie, 2)[0], 2) + ['', ''];
            return new GuidedSetupPage(
                GuidedStep::Probe,
                continueToken: $continue,
                cancelToken: $this->formTokens->issue($request->withCookieParams([$name => $value] + $request->getCookieParams()), \TuurioId\Core\Settings\Internal\GuidedRuns::bound(GuidedSetup::PURPOSE_CANCEL, $run), $current->id, GuidedSetup::FORM_SECONDS),
                newClient: \true,
                // The outcome kept for a probe that never ends belongs to this open run: it is shown
                // only once the run has ended or expired (ANF-KERN-749 (e)).
                outcome: $outcome?->message === UserMessage::ClientRenewalProbeMissing ? null : $outcome
            );
        }
        if ($run !== null) {
            $continue = $this->formTokens->issue($request, \TuurioId\Core\Settings\Internal\GuidedRuns::bound(GuidedSetup::PURPOSE_CONTINUE, $run), $current->id, GuidedSetup::FORM_SECONDS);
            // Both forms of the page are bound to the same browser: the second one sees the first one's cookie.
            [$name, $value] = explode('=', explode(';', $continue->bindingCookie, 2)[0], 2) + ['', ''];
            $sameBrowser = $request->withCookieParams([$name => $value] + $request->getCookieParams());
            $plan = $this->answers->plan();
            $plan = $plan instanceof \TuurioId\Core\Settings\Internal\GuidedPlan ? $plan : null;
            return new GuidedSetupPage($run->commandId === null ? GuidedStep::Approval : GuidedStep::Confirmation, main: $plan?->main, additional: $plan->additional ?? [], fingerprint: $plan?->fingerprint(), startToken: $plan === null ? null : $this->formTokens->issue($sameBrowser, GuidedSetup::PURPOSE_START, $current->id, GuidedSetup::FORM_SECONDS), continueToken: $continue, cancelToken: $this->formTokens->issue($sameBrowser, \TuurioId\Core\Settings\Internal\GuidedRuns::bound(GuidedSetup::PURPOSE_CANCEL, $run), $current->id, GuidedSetup::FORM_SECONDS), browserUrl: $run->confirmationUrl ?? $run->browserUrl, validUntil: $run->validUntil, interval: $run->interval, newClient: $newClient, outcome: $outcome);
        }
        $plan = $this->answers->plan();
        if (!$plan instanceof \TuurioId\Core\Settings\Internal\GuidedPlan) {
            return new GuidedSetupPage(GuidedStep::Unavailable, $plan, newClient: $newClient, outcome: $outcome);
        }
        if ($this->store->get(GuidedSetup::UNSUPPORTED_KEY) !== null) {
            return new GuidedSetupPage(GuidedStep::Unavailable, UserMessage::GuidedUnsupported, newClient: $newClient, outcome: $outcome);
        }
        return new GuidedSetupPage(GuidedStep::Ready, main: $plan->main, additional: $plan->additional, fingerprint: $plan->fingerprint(), startToken: $this->formTokens->issue($request, GuidedSetup::PURPOSE_START, $current->id, GuidedSetup::FORM_SECONDS), newClient: $newClient, outcome: $outcome);
    }
}
