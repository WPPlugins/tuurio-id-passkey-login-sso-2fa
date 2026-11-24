<?php

/**
 * Limits how often something may happen per subject and period.
 *
 * Use case UC-12, step 0. Requirement ANF-KERN-403: the query of the e-mail address on the sign-in
 * page is limited per device (IP address) and per e-mail address ("Fristen Block 4a").
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Binding\Api\ShortLivedStore;
/**
 * Counts attempts in fixed windows with the indivisible counter of the short-lived store.
 *
 * The store keeps only the SHA-256 digest of the subject, so no e-mail address or IP address is
 * stored in the clear for this purpose.
 */
final class RateLimiter
{
    /**
     * Creates the limiter.
     *
     * @param ShortLivedStore $store Holds the counters.
     */
    public function __construct(private readonly ShortLivedStore $store)
    {
    }
    /**
     * Counts one attempt and tells whether it is within the limit.
     *
     * @param string       $bucket        What is limited, for example `sign-in-ip`; at most 32
     *                                    characters.
     * @param string       $subject       Who is limited, for example an IP address.
     * @param positive-int $limit         Attempts allowed per window.
     * @param positive-int $windowSeconds Length of the window.
     *
     * @return bool True if this attempt is within the limit.
     */
    public function allow(string $bucket, string $subject, int $limit, int $windowSeconds): bool
    {
        return $this->store->increment('tuurio-id:limit:' . $bucket . ':' . hash('sha256', $subject), $windowSeconds) <= $limit;
    }
}
