<?php

/**
 * What the system binding shows on the plugin's settings page.
 *
 * Use cases UC-01 step 8, UC-02 and UC-17. Requirements ANF-KERN-607 (exactly the points of the
 * catalog, each with its sentence on the effect and its safe default; only roles without backend access
 * as the default role; the installation and each area apart), ANF-KERN-609, ANF-KERN-612 and
 * ANF-KERN-429.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Binding\Api\AccountPoolInfo;
use TuurioId\Core\Binding\Api\EntryPointInfo;
use TuurioId\Core\Binding\Api\RoleInfo;
use TuurioId\Core\Binding\Api\SiteArea;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Protection\Api\PageHeaders;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * One form per scope: the installation, or one area.
 *
 * The binding shows, per entry of {@see self::$settings}, the label, the sentence on the effect (which
 * the module Admin names, as it puts the settings in the order of the page) and a field named
 * {@see SettingsEditor::fieldName()} filled with {@see self::$values}: a tick box for a setting of the form {@see SettingDefinition::BOOL} (sent as {@see SettingsEditor::ON} when ticked), a
 * number field for seconds and limits, a text field for the contact and the IP addresses (separated by
 * commas or spaces). For the default role it shows one choice per pool of {@see self::$pools}, named
 * {@see SettingsEditor::roleField()} with the pool's place, offering the roles of
 * {@see self::$roles} for that pool and "none"; {@see self::$values} holds the chosen role per pool.
 * The form carries {@see FormTokens::FIELD} = {@see self::$formToken} and
 * {@see SettingsEditor::AREA_FIELD} = {@see self::$area}. Each entry of {@see self::$fieldErrors} is
 * shown at its field and as text. The binding offers {@see self::$areas} to switch to the form of
 * another area, the download of the settings file and the form that takes one over
 * ({@see self::$importToken}).
 *
 * On the form of an area it shows, after {@see UserMessage::SettingEntryNoProtection}, one block per entry
 * point of {@see self::$entries} (ANF-KERN-144, ANF-KERN-607): a choice named
 * {@see SettingsEditor::entryField()} for {@see CoreSettings::ENTRY_AUTO_CREATE} with "like the area"
 * (empty), {@see SettingsEditor::ON} and {@see SettingsEditor::OFF}; unless the entry point's accounts are
 * created by another extension ({@see EntryPointInfo::$roleByExtension}), a choice for
 * {@see CoreSettings::ENTRY_DEFAULT_ROLE} with "like the area" and the roles of {@see self::$entryRoles};
 * and the entry point's facts read-only. {@see self::$values} holds, under the two names, the stored value
 * per entry point identifier or null.
 */
final class SettingsForm
{
    /**
     * Creates the page state.
     *
     * @param bool                              $shown           False for an account that is no
     *                                                           administrator of the installation.
     * @param string|null                       $area            The area of the form, or null for the
     *                                                           installation.
     * @param list<SettingDefinition>           $settings        The settings of the scope, in order.
     * @param array<string, mixed>              $values          The value of each, stored or default,
     *                                                           by name; for the default role a map
     *                                                           from pool to role or null.
     * @param list<AccountPoolInfo>             $pools           The pools that can get new accounts, in
     *                                                           the order of their role fields.
     * @param array<string, list<RoleInfo>>     $roles           The roles that can be the default role,
     *                                                           by pool, none with backend access.
     * @param list<SiteArea>                    $areas           The areas of the installation.
     * @param array<string, UserMessage>        $fieldErrors     The message of each refused field of the
     *                                                           previous submission, by setting name.
     * @param bool                              $suggestFourEyes True if the four-eyes approval is off
     *                                                           and another connected administrator
     *                                                           of the installation could approve
     *                                                           (ANF-KERN-607, ANF-KERN-425).
     * @param list<UserMessage>                 $tenantChange    On the form of the installation of a
     *                                                           connected website: the warning that
     *                                                           Tuurio deletes every passkey when an own
     *                                                           domain is activated, then the offer to
     *                                                           change the tenant domain, in this order,
     *                                                           where the binding links to the page of
     *                                                           the change (ANF-KERN-135 (1), UC-06).
     * @param FormToken|null                    $formToken       The protection value of the form.
     * @param FormToken|null                    $importToken     The protection value of the form that
     *                                                           takes a file over.
     * @param list<EntryPointInfo>              $entries         On the form of an area: the entry points
     *                                                           of the installation, in the order of
     *                                                           their fields.
     * @param array<string, list<RoleInfo>>     $entryRoles      The roles that can be chosen for each
     *                                                           entry point, by its identifier, none with
     *                                                           backend access.
     */
    public function __construct(public readonly bool $shown, public readonly ?string $area = null, public readonly array $settings = [], public readonly array $values = [], public readonly array $pools = [], public readonly array $roles = [], public readonly array $areas = [], public readonly array $fieldErrors = [], public readonly bool $suggestFourEyes = \false, public readonly array $tenantChange = [], public readonly ?FormToken $formToken = null, public readonly ?FormToken $importToken = null, public readonly array $entries = [], public readonly array $entryRoles = [])
    {
    }
    /**
     * Returns the headers the page sends.
     *
     * @return array<string, string> The core's page headers while the page is shown; empty otherwise.
     */
    public function headers(): array
    {
        return $this->shown ? PageHeaders::forCorePage() : [];
    }
    /**
     * Returns the cookies the page sends.
     *
     * @return list<string> The binding cookie of the forms, once.
     */
    public function setCookies(): array
    {
        $cookies = [];
        foreach ([$this->formToken, $this->importToken] as $token) {
            if ($token !== null) {
                $cookies[] = $token->bindingCookie;
            }
        }
        return array_values(array_unique($cookies));
    }
}
