<?php

/**
 * The names a text gives the sign-in service, chosen by who reads the text.
 *
 * Use cases UC-01, UC-12 and UC-16. Requirement ANF-KERN-610: a text that visitors and accounts
 * without access to the administration read names the service as the tenant's branding says, or not
 * at all; a text that only accounts with access to the administration read names the product in every
 * case and may add the tenant's display name as the name of its sign-in page.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Holds the name of the service for visitors and the tenant's display name as two separate values.
 *
 * An administrator knows the product by its name and often does not know the display name of the
 * tenant, which is made for visitors. One value for both readers would therefore show an
 * administrator a name they cannot place, or show visitors of a tenant with its own branding the
 * name of the provider. The caller knows which page or e-mail it builds and passes the readers; the
 * class then answers three questions alike for every system binding: which name fills
 * {@see MessagePlaceholder::ServiceName}, which form of a text is shown, and whether the text may
 * carry the addition {@see UserMessage::ServiceSignInPage}.
 *
 * Both values are plain text from the tenant; the system binding encodes them for the output
 * (ANF-KERN-433).
 */
final class ServiceNames
{
    /**
     * Creates the names.
     *
     * @param string|null $forVisitors The name of the service in texts that visitors read: the
     *                                 provider's name, the tenant's display name, or null if the
     *                                 tenant's branding is not known.
     * @param string|null $signInPage  The tenant's display name whatever the branding says about the
     *                                 provider's name, or null if the branding is not known.
     */
    public function __construct(public readonly ?string $forVisitors, public readonly ?string $signInPage)
    {
    }
    /**
     * Returns the names for a tenant whose branding is not known.
     *
     * @return self Names without a value: texts for visitors name no service, texts of the
     *              administration name the product without an addition.
     */
    public static function unknown(): self
    {
        return new self(null, null);
    }
    /**
     * Returns the value of {@see MessagePlaceholder::ServiceName} for the readers of a text.
     *
     * A text that both groups read follows the rule for visitors, so the caller passes
     * {@see TextAudience::Visitors} for it.
     *
     * @param TextAudience $audience Who reads the page or e-mail the text stands in.
     *
     * @return string|null The product's name for the administration in every case; for visitors the
     *                     name the branding gives, or null if the text names no service.
     */
    public function name(\TuurioId\Core\Shared\Api\TextAudience $audience): ?string
    {
        return $audience === \TuurioId\Core\Shared\Api\TextAudience::Administration ? \TuurioId\Core\Shared\Api\MessagePlaceholder::ProductName->fixedValue() : $this->forVisitors;
    }
    /**
     * Returns the form of a text to show to its readers.
     *
     * With a name the text is shown as it is. Without one, visitors get the form of the text that
     * names no service ({@see UserMessage::withoutServiceName()}). A text that has no such form is
     * returned unchanged; the system binding then fills its placeholder with the text of
     * {@see UserMessage::ServiceNeutral}.
     *
     * @param UserMessage  $message  The text.
     * @param TextAudience $audience Who reads the page or e-mail the text stands in.
     *
     * @return UserMessage The text itself, or its form without the name of the service.
     */
    public function form(\TuurioId\Core\Shared\Api\UserMessage $message, \TuurioId\Core\Shared\Api\TextAudience $audience): \TuurioId\Core\Shared\Api\UserMessage
    {
        if ($this->name($audience) !== null) {
            return $message;
        }
        return $message->withoutServiceName() ?? $message;
    }
    /**
     * Returns the value of the addition that names the tenant's sign-in page.
     *
     * Only a text of the administration may carry it: there the name of the service is the product's
     * name, and the display name tells an administrator which sign-in page of the tenant is meant.
     * For visitors the display name is the name of the service itself or is not shown at all. The
     * value fills {@see UserMessage::ServiceSignInPage}; a page or an e-mail shows the addition at
     * most once, which the caller that builds it keeps.
     *
     * @param TextAudience $audience Who reads the page or e-mail the text stands in.
     *
     * @return string|null The tenant's display name, or null if the readers are visitors or the
     *                     branding is not known; then there is no addition.
     */
    public function addition(\TuurioId\Core\Shared\Api\TextAudience $audience): ?string
    {
        return $audience === \TuurioId\Core\Shared\Api\TextAudience::Administration ? $this->signInPage : null;
    }
}
