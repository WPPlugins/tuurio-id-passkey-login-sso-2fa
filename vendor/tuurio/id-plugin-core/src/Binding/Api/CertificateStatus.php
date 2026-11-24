<?php

/**
 * What the inspection of Tuurio's certificate found.
 *
 * Use cases UC-03 (D3) and UC-30 (errors F1, F2). Requirements ANF-KERN-621 D3 and ANF-KERN-507.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * The four outcomes of {@see TlsCertificates::inspect()}.
 */
enum CertificateStatus : string
{
    /**
     * The certificate verifies with the server's list of trusted authorities.
     */
    case Valid = 'valid';
    /**
     * The certificate does not verify, neither with the server's list nor with a current one.
     */
    case TuurioInvalid = 'tuurio_invalid';
    /**
     * The certificate verifies only with a current list: the server's list is outdated.
     */
    case ServerTrustOutdated = 'server_trust_outdated';
    /**
     * No TLS connection came about, or the host cannot inspect certificates.
     */
    case NotChecked = 'not_checked';
}
