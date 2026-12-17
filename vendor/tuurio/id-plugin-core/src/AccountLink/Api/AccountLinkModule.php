<?php

/**
 * Module description of AccountLink, account links and the waiting room.
 *
 * Use cases UC-40, UC-08, UC-10, UC-11, UC-20, UC-21, UC-22, UC-23, UC-26. Requirements ANF-KERN-703
 * (module with fixed boundaries) and ANF-KERN-704 (module description).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\Shared\Api\ModuleDescriptor;
/**
 * AccountLink: account links and the waiting room.
 *
 * Purpose: Links a website account permanently to a Tuurio account through the account ID and the tenant domain, never through the e-mail address, and keeps doubtful cases in the waiting room for an administrator.
 *
 * Requirements: ANF-KERN-101 to ANF-KERN-142.
 *
 * Interfaces: {@see AccountLinks} (lookup of links in both directions; the one definition of a usable linked account with backend access; whether the initial setup lasts), {@see AdministratorMail} (the one definition of the administrators an e-mail goes to), {@see OwnAdminLink} (an administrator links the own account, UC-08; page state {@see OwnAdminLinkPage}), {@see AccountServices} (wires every service below from the binding's interfaces), {@see SignInAccounts} (a sign-in without a link: new account, confirmation link or waiting room; admission to an area; address after the sign-in), {@see ConfirmationLinks} (UC-11; page {@see ConfirmationPage}), {@see WaitingRoom} (UC-20; page {@see WaitingRoomPage}, {@see WaitingItem}, {@see WaitingCandidate}, reasons {@see WaitingReason}), {@see Unlinking} (UC-21; question {@see UnlinkQuestion}; the one definition of an access path to the backend), {@see EmailReconciliation} (UC-22; page {@see AddressConfirmationPage}), {@see AddressStates} ("address unchecked", "address reconciliation open" and "link pending"), {@see FormRegistrations} (UC-10 step 5c: a sign-in kept for the registration form of another extension, the link of the account that extension creates, also for a registration it holds back; outcome {@see FormRegistrationLink}, kept state {@see RegistrationBegun}), {@see AccountEvents} (reports of the host: deleted, locked, rights raised, question before a change), {@see LinkOverview} (overview and orphaned links; rows {@see LinkOverviewRow}), {@see ForgottenPassword} (the host's "forgot password"; answer with the texts of the hint for the host's own e-mail {@see ForgottenPasswordAnswer}), {@see RenewedSignIns} (renewed sign-ins before account decisions; proof {@see RenewedProof}), {@see AccountSettings} (reads the settings of linking and creating).
 *
 * Dependencies: Shared, Binding and the `Api` namespace of other modules (Oidc for flows, Protection for protection values and renewed sign-ins, Session for ending sessions and the sign-in paths, Settings for the connection); never another module's `Internal` namespace, and no class or function of a host system (checked by the architecture rules). Between the modules the floor order of the architecture check applies (README, "Floors"): the lookup of the links, the mail to the administrators and the details of a link form a floor below the stored sessions and the protection; the rest of the module sits above the protection, together with the sign-in paths.
 *
 * Errors: a missing link is answered with null; the page services answer every refusal with a fixed message ({@see \TuurioId\Core\Shared\Api\UserMessage}) and link nothing; a failure of the store or the host while storing a link removes the own link and throws; a failing reconciliation of an address is logged and never stops the sign-in.
 *
 * Side effects: links are created only by {@see OwnAdminLink} and by the one internal writer of the ways confirmation link, waiting room and new account, and removed by those for their own link, by {@see Unlinking}, {@see AccountEvents} and {@see LinkOverview}; accounts are created, withdrawn or disabled through the binding; records of the waiting room, the confirmation links and the address states live in the durable store with their deadlines; e-mails go through the binding's mailer; every event is written to the log store and the PSR-3 log.
 *
 * Example:
 *
 * ```php
 * $module = \TuurioId\Core\AccountLink\Api\AccountLinkModule::descriptor();
 * echo $module->name . ': ' . $module->purpose;
 * ```
 */
final class AccountLinkModule
{
    /**
     * Prevents instances; the class offers its descriptor only.
     */
    private function __construct()
    {
    }
    /**
     * Describes the module.
     *
     * @return ModuleDescriptor Name, purpose and requirements of AccountLink.
     */
    public static function descriptor(): ModuleDescriptor
    {
        return new ModuleDescriptor('AccountLink', 'Links a website account permanently to a Tuurio account through the account ID and the tenant domain, never through the e-mail address, and keeps doubtful cases in the waiting room for an administrator.', 'ANF-KERN-101 to ANF-KERN-142');
    }
}
