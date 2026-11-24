<?php

/**
 * Counts refused sign-ins by their reason.
 *
 * Use cases UC-03 (trigger, D7), UC-31 and UC-32. Requirements ANF-KERN-510 (refused sign-ins are
 * counted per reason; 10 with the same reason in 15 minutes are an accumulation the diagnosis shows,
 * "Fristen Block 5") and ANF-KERN-509 (a key that keeps not fitting after the reload).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Binding\Api\ShortLivedStore;
/**
 * Keeps one counter per reason in the short-lived store; each counter lasts for the window that began
 * with its first refusal.
 *
 * Only reasons from {@see self::REASONS} are counted, so no value from a request names a key of the
 * store. The counters hold numbers only, nothing about the person.
 */
final class RefusalCounts
{
    /**
     * Length of the window ("Fristen Block 5": 15 minutes).
     */
    public const WINDOW_SECONDS = 900;
    /**
     * Number of refusals with the same reason within the window that is an accumulation ("Fristen
     * Block 5": 10).
     */
    public const ACCUMULATION = 10;
    /**
     * Number of refusals because of a key that does not fit, after the reload the key set allows,
     * within the window that counts as "repeatedly" for ANF-KERN-509 (every sign-in fails
     * then, so a few in a row already show it).
     */
    public const KEY_MISMATCH_REPEATS = 3;
    /**
     * The reasons that are counted: the kinds of failure of a flow, the reasons a verified sign-in is
     * refused for, and the key that does not fit.
     */
    public const REASONS = ['cancelled', 'expired', 'rejected', 'unreachable', 'access_denied', 'not_configured', 'misconfigured', 'credentials_rejected', 'key_mismatch', 'not_linked', 'account_unusable', 'connection_changed', 'other'];
    /**
     * Creates the counts.
     *
     * @param ShortLivedStore $store Holds the counters.
     */
    public function __construct(private readonly ShortLivedStore $store)
    {
    }
    /**
     * Counts one refusal.
     *
     * @param string $reason One of {@see self::REASONS}; any other counts as `other`.
     *
     * @return int The number of refusals with this reason in the current window.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function count(string $reason): int
    {
        return $this->store->increment(self::key(self::known($reason)), self::WINDOW_SECONDS);
    }
    /**
     * Returns the counters of the current windows.
     *
     * @return array<string, int> The number of refusals per reason; reasons without one are left out.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function counts(): array
    {
        $counts = [];
        foreach (self::REASONS as $reason) {
            $value = $this->store->get(self::key($reason));
            if ($value !== null && preg_match('/^[1-9][0-9]{0,9}$/D', $value) === 1) {
                $counts[$reason] = (int) $value;
            }
        }
        return $counts;
    }
    /**
     * Returns the reasons that reached an accumulation.
     *
     * @return array<string, int> The number per reason with at least {@see self::ACCUMULATION}.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function accumulations(): array
    {
        return array_filter($this->counts(), static fn(int $count): bool => $count >= self::ACCUMULATION);
    }
    /**
     * Returns the reason itself if it is counted, else `other`.
     *
     * @param string $reason The reason.
     *
     * @return string A reason of {@see self::REASONS}.
     */
    private static function known(string $reason): string
    {
        return in_array($reason, self::REASONS, \true) ? $reason : 'other';
    }
    /**
     * Returns the key of a reason's counter.
     *
     * @param string $reason A reason of {@see self::REASONS}.
     *
     * @return string The key.
     */
    private static function key(string $reason): string
    {
        return 'tuurio-id:refusals:' . $reason;
    }
}
