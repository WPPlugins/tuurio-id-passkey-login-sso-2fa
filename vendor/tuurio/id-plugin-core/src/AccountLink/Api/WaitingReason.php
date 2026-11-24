<?php

/**
 * Why a sign-in waits for an administrator.
 *
 * Use cases UC-10 step 5b, UC-11 step 3 and F2 to F6, UC-20 step 1. Requirements ANF-KERN-104 (a) to
 * (f) in their order, ANF-KERN-112 (the reason in one sentence), ANF-KERN-113 (the warning for an
 * account linked to another Tuurio account), ANF-KERN-116 (2), ANF-KERN-139 (2), (3) and ANF-KERN-141
 * (3).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Names each reason with the sentence the waiting room shows for it.
 *
 * The waiting person never sees the reason: every reason gives the same message
 * ({@see UserMessage::AccessUnderReview}, ANF-KERN-120).
 */
enum WaitingReason : string
{
    /**
     * (a) Linking accounts automatically is switched off.
     */
    case AutoLinkOff = 'auto_link_off';
    /**
     * (b) The website account with this address is linked to another Tuurio account (ANF-KERN-113).
     */
    case AlreadyLinked = 'already_linked';
    /**
     * (c) The website account with this address has backend access.
     */
    case BackendAccess = 'backend_access';
    /**
     * (d) The website account was unlinked and no administrator has confirmed its address.
     */
    case AddressUnverified = 'address_unverified';
    /**
     * (e) Several website accounts of the pool have this address.
     */
    case SeveralAccounts = 'several_accounts';
    /**
     * (f) The website account has no stored address, or the confirmation e-mail could not be sent.
     */
    case NoAddress = 'no_address';
    /**
     * No account has the address and creating accounts automatically is switched off (UC-10 5b).
     */
    case AutoCreateOff = 'auto_create_off';
    /**
     * No account has the address and no default role for new accounts is set.
     */
    case NoDefaultRole = 'no_default_role';
    /**
     * The default role gives backend access now; no account is created or admitted (ANF-KERN-116 (2),
     * ANF-KERN-139 (3)).
     */
    case DefaultRoleBackend = 'default_role_backend';
    /**
     * Every account of the pool has backend access; the core creates none (ANF-KERN-141 (3)).
     */
    case PoolAlwaysBackend = 'pool_always_backend';
    /**
     * The linked account is no member of the area and the area admits no one automatically
     * (ANF-KERN-139 (2)).
     */
    case NotMember = 'not_member';
    /**
     * The registration form of another extension created the account after a sign-in with Tuurio, and
     * it was not linked at once: its entry point puts new accounts into the waiting room, or a check
     * after the creation failed (ANF-KERN-145). The account is "link pending".
     */
    case FormRegistration = 'form_registration';
    /**
     * Returns the sentence the waiting room shows for this reason.
     *
     * @return UserMessage The sentence.
     */
    public function message(): UserMessage
    {
        return match ($this) {
            self::AutoLinkOff => UserMessage::WaitingReasonAutoLinkOff,
            self::AlreadyLinked => UserMessage::WaitingReasonAlreadyLinked,
            self::BackendAccess => UserMessage::WaitingReasonBackendAccess,
            self::AddressUnverified => UserMessage::WaitingReasonAddressUnverified,
            self::SeveralAccounts => UserMessage::WaitingReasonSeveralAccounts,
            self::NoAddress => UserMessage::WaitingReasonNoAddress,
            self::AutoCreateOff => UserMessage::WaitingReasonAutoCreateOff,
            self::NoDefaultRole => UserMessage::WaitingReasonNoDefaultRole,
            self::DefaultRoleBackend => UserMessage::WaitingReasonDefaultRoleBackend,
            self::PoolAlwaysBackend => UserMessage::WaitingReasonPoolAlwaysBackend,
            self::NotMember => UserMessage::WaitingReasonNotMember,
            self::FormRegistration => UserMessage::WaitingReasonFormRegistration,
        };
    }
}
