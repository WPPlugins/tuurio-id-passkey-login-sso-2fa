<?php

/**
 * An answer from Tuurio, read within the core's limits.
 *
 * Use cases UC-12 and UC-14. Requirements ANF-KERN-433 and ANF-KERN-501.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Internal;

use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
/**
 * Holds status, media type and body of one answer.
 */
final class FetchResult
{
    /**
     * Creates the result.
     *
     * @param int    $status      HTTP status.
     * @param string $contentType Media type in lower case, without parameters.
     * @param string $body        The body, at most {@see HttpFetcher::MAX_BODY_BYTES} bytes.
     */
    public function __construct(public readonly int $status, public readonly string $contentType, public readonly string $body)
    {
    }
    /**
     * Decodes the body as a JSON object.
     *
     * @return array<array-key, mixed> The members.
     *
     * @throws InvalidInput If the body is not a strict JSON object.
     */
    public function json(): array
    {
        return StrictJson::decodeObject($this->body);
    }
    /**
     * Returns the details of the answer that the log may contain (ANF-KERN-501).
     *
     * @return array{status: int, content_type: string, length: int} Status, media type and length.
     */
    public function logDetails(): array
    {
        return ['status' => $this->status, 'content_type' => $this->contentType, 'length' => strlen($this->body)];
    }
}
