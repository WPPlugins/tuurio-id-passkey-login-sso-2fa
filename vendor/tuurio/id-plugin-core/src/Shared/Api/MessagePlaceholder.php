<?php

/**
 * What a placeholder in a text of the core holds.
 *
 * Use cases UC-08, UC-12 and UC-13. Requirements ANF-KERN-613 (every text goes through the host's
 * translation, English is the source language) and ANF-KERN-610 (the name of the sign-in service in
 * every text): a translator needs to know what each numbered placeholder holds to put it where the
 * grammar of the language needs it, and the system binding needs to know which value to fill in.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Names the kind of value of one placeholder, with a note for translators.
 *
 * The placeholders of a text are numbered `%1$s`, `%2$s` and so on, so that every language can put
 * them in its own order; {@see UserMessage::placeholders()} lists them in the order of their numbers.
 * A name stands in a text only as a placeholder, never as part of the wording, so that one text
 * holds for every branding (ANF-KERN-610) and every language (ANF-KERN-613).
 */
enum MessagePlaceholder : string
{
    /**
     * The name of the sign-in service: the tenant's own name, or the text of
     * {@see UserMessage::ServiceNeutral} when the tenant names none (ANF-KERN-610).
     */
    case ServiceName = 'service_name';
    /**
     * The tenant's display name as the name of its sign-in page, in the addition
     * {@see UserMessage::ServiceSignInPage} of a text of the administration (ANF-KERN-610).
     */
    case SignInPageName = 'sign_in_page_name';
    /**
     * The address of the website, for example `https://www.example.org`.
     */
    case WebsiteAddress = 'website_address';
    /**
     * The name of the website, for example `My shop`.
     */
    case WebsiteName = 'website_name';
    /**
     * The tenant domain at Tuurio, for example `example.id.tuurio.com`.
     */
    case TenantDomain = 'tenant_domain';
    /**
     * The name of the product, `Tuurio ID`; used where the setup names the product.
     */
    case ProductName = 'product_name';
    /**
     * The name of the provider, `Tuurio`; used in the setup, before the tenant names the service.
     */
    case ProviderName = 'provider_name';
    /**
     * A number, formatted for the language by the system.
     */
    case Number = 'number';
    /**
     * Where the setup can be found in the administration, for example `Tuurio ID → Setup`.
     */
    case SetupLocation = 'setup_location';
    /**
     * A list of accounts of this website, each with its identifier and name, never an e-mail address
     * (ANF-KERN-628 (5)).
     */
    case AccountList = 'account_list';
    /**
     * The name of an account on this website, for example in a mail to the administrators: the one
     * definition of {@see \TuurioId\Core\Binding\Api\AccountProfileData::label()}.
     */
    case AccountName = 'account_name';
    /**
     * A web address or an e-mail address: one the person opens, for example the confirmation link in
     * a mail, or the place of the next step a text names (ANF-KERN-505).
     */
    case Link = 'link';
    /**
     * The changed settings, each with its label and its new value.
     *
     * The value is the description {@see MessageValues::settings()} writes; every system binding
     * fills it in through {@see MessageValues::fill()}, in its language.
     */
    case SettingNames = 'setting_names';
    /**
     * An e-mail address shown as text, for example the address of a person at the sign-in service.
     */
    case EmailAddress = 'email_address';
    /**
     * What a requested change does: the summary of a critical operation, one sentence without its full
     * stop.
     *
     * The value is the reference {@see MessageValues::change()} writes; every system binding fills it
     * in through {@see MessageValues::fill()}, in its language.
     */
    case ChangeSummary = 'change_summary';
    /**
     * The address of a confirmation link in an e-mail (ANF-KERN-106).
     */
    case ConfirmationAddress = 'confirmation_address';
    /**
     * An IP address or a network (ANF-KERN-632).
     */
    case NetworkAddress = 'network_address';
    /**
     * A date (ANF-KERN-632).
     */
    case Date = 'date';
    /**
     * A version number (ANF-KERN-621 D9).
     */
    case Version = 'version';
    /**
     * The other extensions of the system an e-mail is about, each with its name, what it does to the
     * sign-in and what to do, as sentences of the system binding
     * ({@see \TuurioId\Core\Diagnostics\Api\ExtensionNotices}).
     */
    case ExtensionList = 'extension_list';
    /**
     * The address of the website without its scheme and closing slash, at the start of the subject of
     * an e-mail to administrators, so that a person who looks after several websites sees which one it
     * is about (ANF-KERN-616, so that the recipient understands the e-mail).
     */
    case WebsiteHost = 'website_host';
    /**
     * A sentence of the core that depends on the case, as the key of its text with its values
     * ({@see MessageValues::sentence()}); it is translated with the e-mail, into the recipient's
     * language, and is empty where the case has nothing to add.
     */
    case Sentence = 'sentence';
    /**
     * The name of a user role of the website, as the system shows it (ANF-KERN-116).
     */
    case RoleName = 'role_name';
    /**
     * The name of another extension of the system, with its version where the e-mail names it
     * (ANF-WP-211, ANF-WP-216).
     */
    case ExtensionName = 'extension_name';
    /**
     * The main domain of the website, without its subdomains, for example `example.org` for
     * `https://shop.example.org`; it follows the `@` of the example address under the sender details
     * of the e-mails (ANF-KERN-742 (d)), so that the example looks like the operator's own address
     * ({@see MessageValues::domain()}).
     */
    case WebsiteDomain = 'website_domain';
    /**
     * Returns the note that tells translators what the placeholder holds.
     *
     * @return string One English sentence, shown to translators next to the text.
     */
    public function translatorNote(): string
    {
        return match ($this) {
            self::ServiceName => 'The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".',
            self::SignInPageName => 'The name the sign-in pages of the tenant show, for example Member Login; keep it inside the quotation marks of your language.',
            self::WebsiteAddress => 'The address of this website, for example https://www.example.org.',
            self::WebsiteName => 'The name of this website, for example My shop.',
            self::TenantDomain => 'The domain of the tenant at the sign-in service, for example example.id.tuurio.com.',
            self::ProductName => 'The name of the product, Tuurio ID.',
            self::ProviderName => 'The name of the provider of the sign-in service, Tuurio.',
            self::Number => 'A number, written as is usual in the language.',
            self::SetupLocation => 'Where the setup can be found in the administration, for example Tuurio ID → Setup.',
            self::AccountList => 'A list of accounts of this website, each as area/identifier with the name in brackets, separated by commas, for example customers/42 (Jane Doe).',
            self::AccountName => 'The name of an account on this website: its display name, with its user name in brackets when the two differ, for example Jane Smith (jsmith).',
            self::SettingNames => 'The changed settings, each with its label and its new value, for example "Four-eyes approval: off".',
            self::EmailAddress => 'An e-mail address, inserted exactly as given, for example jane@example.org.',
            self::ChangeSummary => 'What the requested change does, as one sentence of the plugin without its full stop, for example "Remove the connection of the website account jsmith, which has access to the admin area".',
            self::Link => 'A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that.',
            self::ConfirmationAddress => 'The address of the confirmation link; it must stay complete and unchanged.',
            self::NetworkAddress => 'An IP address or a network, inserted exactly as given, for example 192.0.2.1/32.',
            self::Date => 'A date given as YYYY-MM-DD, for example 2026-10-13; it may be written as is usual in the language.',
            self::Version => 'A version number, inserted exactly as given, for example 1.4.2.',
            self::ExtensionList => 'One or more complete sentences about other extensions, each naming the extension, what it does to the sign-in and what to do; inserted as given, so put a space before and after it.',
            self::WebsiteHost => 'The address of this website without https:// and without the closing slash, for example www.example.org.',
            self::ExtensionName => 'The name of another plugin of this website, with its version where it is known, for example Example plugin 2.10.1.',
            self::WebsiteDomain => 'The main domain of this website without subdomains, for example example.org; it follows the @ of an example e-mail address, so keep the @ right before it.',
            self::RoleName => 'The name of a user role of this website as the system shows it, for example Customer.',
            self::Sentence => 'A complete sentence that depends on the case, translated on its own; it may be empty, so keep it apart from the sentences around it.',
        };
    }
    /**
     * Returns the value of a placeholder that is the same on every website and in every language.
     *
     * The names of the product and of the provider are fixed (ANF-KERN-610) and defined here once, so
     * that every system binding fills them in alike.
     *
     * @return string|null `Tuurio ID` for {@see self::ProductName}, `Tuurio` for
     *                     {@see self::ProviderName}; null for every kind whose value depends on the
     *                     website, the tenant or the text.
     */
    public function fixedValue(): ?string
    {
        return match ($this) {
            self::ProductName => 'Tuurio ID',
            self::ProviderName => 'Tuurio',
            default => null,
        };
    }
}
