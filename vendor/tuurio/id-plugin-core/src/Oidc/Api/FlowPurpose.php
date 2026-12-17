<?php

/**
 * What a flow to Tuurio is for.
 *
 * Use cases UC-12, UC-08, UC-11, UC-15, UC-20, UC-21, UC-22, UC-25 and UC-03 (D10). Requirements
 * ANF-KERN-136 (every flow records its purpose), ANF-KERN-207 (check at Tuurio during a session),
 * ANF-KERN-421 (renewed sign-in before linking the own account and before every other critical
 * operation), ANF-KERN-108, ANF-KERN-114 (2), ANF-KERN-121, ANF-KERN-126 (2) (renewed sign-in before
 * an account decision) and ANF-KERN-622 (test sign-in of the diagnosis).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

/**
 * The purposes of flows; a flow's answer is used for its own purpose only.
 */
enum FlowPurpose : string
{
    /**
     * A person signs in (UC-12).
     */
    case SignIn = 'sign_in';
    /**
     * A running session is checked at Tuurio with `prompt=none` (ANF-KERN-207).
     */
    case SessionCheck = 'session_check';
    /**
     * An administrator signs in again at Tuurio to link the own account (UC-08, ANF-KERN-118,
     * ANF-KERN-421).
     */
    case OwnAdminLink = 'own_admin_link';
    /**
     * An administrator signs in again at Tuurio before a critical operation, to approve one or to
     * confirm one in another browser (UC-15, UC-25, ANF-KERN-421, ANF-KERN-423, ANF-KERN-425).
     */
    case Reauthentication = 'reauthentication';
    /**
     * A person signs in again at Tuurio before an account decision: confirming a link in another
     * browser, deciding in the waiting room for an account with backend access, unlinking such an
     * account, or confirming a new address (ANF-KERN-108, ANF-KERN-114 (2), ANF-KERN-121,
     * ANF-KERN-126 (2), ANF-KERN-421).
     */
    case RenewedSignIn = 'renewed_sign_in';
    /**
     * An administrator signs in through the new tenant domain before the links move to it (UC-06,
     * ANF-KERN-133 (2), (3)): the code is redeemed only at the new address, and the ID token is checked
     * with the key of the previous address.
     */
    case TenantChange = 'tenant_change';
    /**
     * An administrator signs in afresh at Tuurio to test every step of the sign-in, without a session
     * or a link changing (UC-03 D10, ANF-KERN-622, ANF-KERN-201 (2)).
     */
    case TestSignIn = 'test_sign_in';
    /**
     * The acting administrator signs in once through a new client whose access data are held back, before
     * the core takes them over (UC-01 F8, ANF-KERN-749 (e)); the change to the new client completes it.
     */
    case ClientProbe = 'client_probe';
}
