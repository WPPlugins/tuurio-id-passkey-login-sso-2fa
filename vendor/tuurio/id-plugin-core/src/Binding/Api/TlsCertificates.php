<?php

/**
 * The check of Tuurio's certificate that only the system binding can make.
 *
 * Use cases UC-03 (D3) and UC-30 (errors F1, F2). Requirements ANF-KERN-621 D3 (certificate of Tuurio
 * and its remaining validity, told apart after ANF-KERN-507), ANF-KERN-507 (an invalid certificate of
 * Tuurio is told apart from an outdated list of trusted authorities on the server, which names the
 * host) and ANF-KERN-314 (the check of certificates cannot be switched off).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Implemented by the system binding with the TLS library of its host.
 *
 * A PSR-18 client tells neither the remaining validity of a certificate nor why it did not verify, so
 * the core asks the binding. The binding connects to the host with TLS 1.2 or later and verifies the
 * certificate with the list of trusted authorities the server uses for every call to Tuurio. If that
 * fails, it verifies once more with a current list it ships (for example the one of its host system
 * or of Mozilla): if the certificate verifies only then, the server's list is outdated; if it does not
 * verify with either, Tuurio's certificate is invalid. The inspection never changes how the
 * {@see HttpServices} client verifies certificates; the second list only explains a failure. The
 * contract test `TlsCertificatesContract` holds the guarantees.
 */
interface TlsCertificates
{
    /**
     * Inspects the certificate a host presents on port 443.
     *
     * @param string $host The host name of the tenant domain, without scheme and port.
     *
     * @return CertificateReport What the inspection found; never an exception for a failed
     *                           connection, which is {@see CertificateStatus::NotChecked}.
     */
    public function inspect(string $host): \TuurioId\Core\Binding\Api\CertificateReport;
}
