<?php

/**
 * Check D5 of the diagnosis: a usable linked administrator account and the open points to secure the
 * access.
 *
 * Use cases UC-03 (D5) and UC-08, step 8, errors F1 and F5. Requirements ANF-KERN-621 (D5: at least one
 * usable linked account with backend access, and the open points of the checklist; the diagnosis
 * changes nothing), ANF-KERN-117 (during the initial setup "setup not completed", later "no
 * administrator connected") and ANF-KERN-426 (open points stay visible in the diagnosis).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\AccountLink\Api\AccountLinks;
use TuurioId\Core\Protection\Api\HardeningChecklist;
use TuurioId\Core\Protection\Api\FurtherAdministratorsState;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Reads the links, the accounts and the checklist, and writes nothing.
 *
 * The check uses the one definition of a usable linked account with backend access and of the
 * initial setup ({@see AccountLinks}), so it agrees with the rules of linking. During the initial
 * setup it reports an error, because nobody but the administrator can sign in yet; later, without a
 * usable linked administrator account, also an error, while linked people keep signing in; with one,
 * a hint as long as a point of the checklist is open, otherwise in order.
 *
 * Module description: see {@see DiagnosticsModule}.
 */
final class AdminConnectionCheck implements \TuurioId\Core\Diagnostics\Api\DiagnosisCheck
{
    /**
     * Identifier of the check (UC-03).
     */
    public const CHECK = 'D5';
    /**
     * Creates the check.
     *
     * @param AccountLinks       $links     Links and the shared definitions about them.
     * @param HardeningChecklist $hardening The checklist to secure the access.
     * @param Clock              $clock     The clock.
     */
    public function __construct(private readonly AccountLinks $links, private readonly HardeningChecklist $hardening, private readonly Clock $clock)
    {
    }
    /**
     * {@inheritDoc}
     */
    public function identifiers(): array
    {
        return [self::CHECK];
    }
    /**
     * {@inheritDoc}
     */
    public function results(): array
    {
        return [$this->run()];
    }
    /**
     * Runs the check.
     *
     * @return DiagnosisResult State, sentence and details: the number of usable linked accounts with
     *                         backend access, which the sentence names as its value, the open points of
     *                         the checklist and the state of the point "further linked administrator". A
     *                         linked administrator who has not signed in for a long time makes the check
     *                         a hint, never an error (ANF-KERN-426 (d), criterion (8)).
     */
    public function run(): \TuurioId\Core\Diagnostics\Api\DiagnosisResult
    {
        $initialSetup = $this->links->isInitialSetup();
        $administrators = count($this->links->usableLinkedBackendAccounts());
        $open = [];
        $further = null;
        foreach ($this->hardening->points() as $point) {
            if ($point->isOpen()) {
                $open[] = $point->item->value;
            }
            $further = $point->state ?? $further;
        }
        [$status, $message, $values] = match (\true) {
            $initialSetup => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error, UserMessage::DiagnosisSetupIncomplete, []],
            $administrators === 0 => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error, UserMessage::DiagnosisNoAdminConnected, []],
            $open !== [] => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Hint, UserMessage::DiagnosisHardeningOpen, [(string) $administrators]],
            $further === FurtherAdministratorsState::Attention => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Hint, UserMessage::DiagnosisAdminLongUnseen, [(string) $administrators]],
            default => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok, UserMessage::DiagnosisAdminConnected, [(string) $administrators]],
        };
        return new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, $status, $message, ['usable_linked_backend_accounts' => $administrators, 'open_hardening_points' => $open, 'further_administrators' => $further === null ? 'open' : $further->value], $this->clock->now(), 'links, accounts and settings of the website', $values);
    }
}
