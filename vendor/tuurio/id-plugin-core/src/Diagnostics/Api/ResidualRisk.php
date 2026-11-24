<?php

/**
 * One entry of the limits and residual risks the administrator of a website must know.
 *
 * Use cases UC-01 (end of the setup), UC-03 (diagnosis), UC-04 (update), UC-05 (switching off) and UC-40.
 * Requirement ANF-KERN-634 (every entry for the system, each with a sentence of what the administrator can
 * do) and the file `05_Grenzen-und-Restrisiken.md` of the baseline (entries `GR-nn`, column "Wo").
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Names an entry by its fixed identifier, where it is shown, and its two sentences.
 *
 * An entry that holds for every system has its sentences in {@see UserMessage}
 * ({@see ResidualRisks::coreEntries()}). An entry that names a host system belongs to that system's
 * binding: the binding creates it with the keys of its own translated sentences, because the core holds
 * no term of a host system (ANF-KERN-703).
 */
final class ResidualRisk
{
    /**
     * Shown at the end of the setup (column "Wo": E).
     */
    public const AT_SETUP_END = 'setup_end';
    /**
     * Shown in the diagnosis and mailed when the case occurs (column "Wo": D).
     */
    public const IN_DIAGNOSIS = 'diagnosis';
    /**
     * Shown when the plugin is switched off (column "Wo": A).
     */
    public const AT_SWITCH_OFF = 'switch_off';
    /**
     * Named in the handbook (column "Wo": H).
     */
    public const IN_HANDBOOK = 'handbook';
    /**
     * Named in the audit report (column "Wo": P).
     */
    public const IN_REPORT = 'report';
    /**
     * Every place an entry can be shown.
     */
    public const PLACES = [self::AT_SETUP_END, self::IN_DIAGNOSIS, self::AT_SWITCH_OFF, self::IN_HANDBOOK, self::IN_REPORT];
    /**
     * Pattern of an identifier.
     */
    public const ID_PATTERN = '/^GR-\d{2}$/D';
    /**
     * Pattern of a key of the binding's own translated sentence.
     */
    public const HOST_KEY_PATTERN = '/^[a-z][a-z0-9_.-]{0,127}$/D';
    /**
     * Creates the entry after checking it.
     *
     * @param string           $id            The identifier, for example `GR-04`; it never changes.
     * @param list<string>     $places        Where it is shown, from {@see self::PLACES}.
     * @param UserMessage|null $risk          The sentence that states the case, for an entry of the core.
     * @param UserMessage|null $remedy        The sentence of what the administrator can do, or null if
     *                                        there is nothing to do.
     * @param string|null      $hostRiskKey   For an entry of the binding: the key of its own translated
     *                                        sentence that states the case.
     * @param string|null      $hostRemedyKey For an entry of the binding: the key of its sentence of what
     *                                        to do, or null.
     * @param UserMessage|null $title         The short heading of an entry of the core, so that a page
     *                                        can be skimmed by the headings; null for none.
     *
     * @throws InvalidInput If the identifier or a place has another form, or the entry has no sentence
     *                      that states the case, or has one of the core and one of the binding.
     */
    public function __construct(public readonly string $id, public readonly array $places, public readonly ?UserMessage $risk = null, public readonly ?UserMessage $remedy = null, public readonly ?string $hostRiskKey = null, public readonly ?string $hostRemedyKey = null, public readonly ?UserMessage $title = null)
    {
        if (preg_match(self::ID_PATTERN, $id) !== 1 || $places === [] || array_diff($places, self::PLACES) !== []) {
            throw new InvalidInput('A residual risk has an identifier or a place of another form');
        }
        if (($risk === null) === ($hostRiskKey === null) || $risk !== null && $hostRemedyKey !== null || $hostRiskKey !== null && ($remedy !== null || $title !== null)) {
            throw new InvalidInput('A residual risk has its sentences either from the core or from the binding');
        }
        foreach ([$hostRiskKey, $hostRemedyKey] as $key) {
            if ($key !== null && preg_match(self::HOST_KEY_PATTERN, $key) !== 1) {
                throw new InvalidInput('A residual risk names a key of the binding of another form');
            }
        }
    }
    /**
     * Tells whether the entry is shown at a place.
     *
     * @param string $place One of {@see self::PLACES}.
     *
     * @return bool True if it is.
     */
    public function isShownAt(string $place): bool
    {
        return in_array($place, $this->places, \true);
    }
}
