<?php

/**
 * How a text names changed settings: the interface the module Protection declares to name them in a
 * four-eyes request and a mail, without knowing how the administration words them.
 *
 * Use case UC-25 step 4. Requirements ANF-KERN-608 (a weakening change names the changed settings) and
 * ANF-KERN-703 (the administration words the page and its texts; a domain module uses it only through a
 * declared interface).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Settings\Api\HostSettings;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
/**
 * Writes changed settings for the placeholder {@see MessagePlaceholder::SettingNames}.
 *
 * The core's implementation is `Admin\Api\SettingsChangeTexts`; the binding hands it to
 * {@see SettingsChanges} when it builds the core's services. The text is stored with a
 * four-eyes request and shown again later, so an implementation must keep its form stable.
 *
 * Example:
 *
 * ```php
 * $text = $changeText->describe([CoreSettings::FOUR_EYES => false]);
 * ```
 */
interface SettingsChangeText
{
    /**
     * Describes changed settings for a text: each with its label and its new value.
     *
     * @param array<string, mixed> $changes      The changed settings in their stored form.
     * @param HostSettings|null    $hostSettings The settings the binding registered; their changes follow
     *                                           the core's, each with the label of its registration
     *                                           (ANF-KERN-734).
     *
     * @return string The value of a {@see MessagePlaceholder::SettingNames}.
     */
    public function describe(array $changes, ?HostSettings $hostSettings = null): string;
}
