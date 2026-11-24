<?php

/**
 * What the plugin's settings page shows about linking the own administrator account.
 *
 * Use case UC-08, steps 1 and 3, errors F4 and F6. Requirements ANF-KERN-118 (both accounts shown and
 * the warning said before the confirmation; the way only while no other usable administrator account
 * is linked), ANF-KERN-429 (every action is a form with a protection value), ANF-KERN-432 and
 * ANF-KERN-610.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Protection\Api\PageHeaders;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\TuurioAccountId;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Tells the system binding which part to show, in the host's markup.
 *
 * {@see self::STATE_OFFER}: a form sent with `POST` to the binding's address that calls
 * {@see OwnAdminLink::start()}, with the hidden field {@see FormTokens::FIELD} and the button
 * {@see UserMessage::OwnLinkStartButton}. {@see self::STATE_CONFIRM}: the website account
 * {@see self::$account} and the Tuurio account {@see self::$tuurioAccount} with its e-mail address,
 * then {@see self::messages()} in their order, the warning before the buttons; a form sent with
 * `POST` to the binding's address that calls {@see OwnAdminLink::confirm()}, with the hidden field and
 * one button for each value of {@see OwnAdminLink::CHOICE_FIELD}. {@see self::STATE_LINKED}: the own
 * account is linked; the binding shows the checklist to secure the access instead.
 * {@see self::STATE_UNAVAILABLE}: the binding shows {@see self::$message}. {@see self::STATE_NONE}:
 * nothing; the account is no administrator of the installation. `%1$s` in the texts is
 * {@see self::$serviceName}, or the text of {@see UserMessage::ServiceNeutral} if it is null; the
 * configured tenant domain {@see self::$tenantDomain} is shown with the texts, so a person who signed
 * in with an account of another tenant sees which one is set up (UC-08 F2). The page sends
 * {@see self::headers()} and {@see self::setCookies()}.
 */
final class OwnAdminLinkPage
{
    /**
     * Nothing to show.
     */
    public const STATE_NONE = 'none';
    /**
     * The own account is linked.
     */
    public const STATE_LINKED = 'linked';
    /**
     * The way is not available now.
     */
    public const STATE_UNAVAILABLE = 'unavailable';
    /**
     * Linking the own account can start.
     */
    public const STATE_OFFER = 'offer';
    /**
     * The renewed sign-in succeeded; the administrator confirms or cancels.
     */
    public const STATE_CONFIRM = 'confirm';
    /**
     * Creates the page state.
     *
     * @param string               $state         One of the `STATE_` constants.
     * @param FormToken|null       $formToken     The protection value of the form, for
     *                                            {@see self::STATE_OFFER} and {@see self::STATE_CONFIRM}.
     * @param UserMessage|null     $message       The reason for {@see self::STATE_UNAVAILABLE}.
     * @param string|null          $serviceName   The name of the sign-in service for `%1$s`, or null
     *                                            for the neutral wording (ANF-KERN-610).
     * @param string|null          $tenantDomain  The configured tenant domain, if any.
     * @param AccountRef|null      $account       The administrator's website account.
     * @param TuurioAccountId|null $tuurioAccount The Tuurio account that signed in, for
     *                                            {@see self::STATE_CONFIRM}.
     * @param string|null          $tuurioEmail   Its e-mail address at Tuurio, if Tuurio named one.
     * @param int|null             $attemptStarted For {@see self::STATE_OFFER}: when the open or last
     *                                             attempt of this session started (UTC seconds).
     * @param int|null             $attemptUntil   Until when its sign-in at Tuurio can come back.
     */
    private function __construct(public readonly string $state, public readonly ?FormToken $formToken = null, public readonly ?UserMessage $message = null, public readonly ?string $serviceName = null, public readonly ?string $tenantDomain = null, public readonly ?AccountRef $account = null, public readonly ?TuurioAccountId $tuurioAccount = null, public readonly ?string $tuurioEmail = null, public readonly ?int $attemptStarted = null, public readonly ?int $attemptUntil = null)
    {
    }
    /**
     * Nothing to show.
     *
     * @return self The state.
     */
    public static function none(): self
    {
        return new self(self::STATE_NONE);
    }
    /**
     * The own account is linked.
     *
     * @param AccountRef  $account      The administrator's website account.
     * @param string|null $serviceName  The name of the sign-in service, or null.
     * @param string|null $tenantDomain The configured tenant domain, if any.
     *
     * @return self The state.
     */
    public static function linked(AccountRef $account, ?string $serviceName, ?string $tenantDomain): self
    {
        return new self(self::STATE_LINKED, null, null, $serviceName, $tenantDomain, $account);
    }
    /**
     * The way is not available now.
     *
     * @param UserMessage $message      The reason.
     * @param string|null $serviceName  The name of the sign-in service, or null.
     * @param string|null $tenantDomain The configured tenant domain, if any.
     *
     * @return self The state.
     */
    public static function unavailable(UserMessage $message, ?string $serviceName, ?string $tenantDomain): self
    {
        return new self(self::STATE_UNAVAILABLE, null, $message, $serviceName, $tenantDomain);
    }
    /**
     * Linking can start.
     *
     * @param FormToken   $formToken    The protection value of the start form.
     * @param AccountRef  $account      The administrator's website account.
     * @param string|null $serviceName  The name of the sign-in service, or null.
     * @param string      $tenantDomain The configured tenant domain.
     * @param int|null    $started      When the open or last attempt of this session started, if any.
     * @param int|null    $until        Until when its sign-in can come back, if any.
     * @param UserMessage|null $notice  A message about the last attempt, for example that its
     *                                  confirmation took too long.
     *
     * @return self The state.
     */
    public static function offer(FormToken $formToken, AccountRef $account, ?string $serviceName, string $tenantDomain, ?int $started = null, ?int $until = null, ?UserMessage $notice = null): self
    {
        return new self(self::STATE_OFFER, $formToken, $notice, $serviceName, $tenantDomain, $account, null, null, $started, $until);
    }
    /**
     * The administrator confirms or cancels.
     *
     * @param FormToken       $formToken     The protection value of the confirmation form.
     * @param AccountRef      $account       The administrator's website account.
     * @param TuurioAccountId $tuurioAccount The Tuurio account that signed in.
     * @param string|null     $tuurioEmail   Its e-mail address at Tuurio, if named.
     * @param string|null     $serviceName   The name of the sign-in service, or null.
     *
     * @return self The state.
     */
    public static function confirm(FormToken $formToken, AccountRef $account, TuurioAccountId $tuurioAccount, ?string $tuurioEmail, ?string $serviceName): self
    {
        return new self(self::STATE_CONFIRM, $formToken, null, $serviceName, $tuurioAccount->issuer->value, $account, $tuurioAccount, $tuurioEmail);
    }
    /**
     * Returns the texts of the part, in the order the binding shows them.
     *
     * @return list<UserMessage> For {@see self::STATE_CONFIRM} the question, the warning and the two
     *                           buttons; for {@see self::STATE_OFFER} the start button; for
     *                           {@see self::STATE_UNAVAILABLE} the reason; otherwise none.
     */
    public function messages(): array
    {
        return match ($this->state) {
            self::STATE_CONFIRM => [UserMessage::OwnLinkConfirmQuestion, UserMessage::OwnLinkWarning, UserMessage::OwnLinkConfirmButton, UserMessage::OwnLinkCancelButton],
            self::STATE_OFFER => [UserMessage::OwnLinkStartButton],
            default => $this->message === null ? [] : [$this->message],
        };
    }
    /**
     * Returns the headers the page sends, as far as the host lets the binding set them.
     *
     * @return array<string, string> The core's page headers while a form is shown; empty otherwise.
     */
    public function headers(): array
    {
        return $this->formToken === null ? [] : PageHeaders::forCorePage();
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
