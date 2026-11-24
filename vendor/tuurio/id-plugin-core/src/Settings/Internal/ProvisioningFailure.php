<?php

/**
 * A call to Tuurio's provisioning interface that gave no usable answer.
 *
 * Use case UC-01, step 3, error F5. Requirements ANF-KERN-602 (1), (c) and ANF-KERN-501 (of Tuurio's
 * answers only status, content type and length are kept, never the text).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Internal;

/**
 * Carries the status of the answer and its key data for the log; never the body.
 */
final class ProvisioningFailure extends \RuntimeException
{
    /**
     * Status for an answer that did not arrive (network failure).
     */
    public const UNREACHABLE = 0;
    /**
     * Creates the failure.
     *
     * @param int    $status      The HTTP status, or {@see self::UNREACHABLE}.
     * @param string $contentType The content type of the answer, at most 100 characters.
     * @param int    $length      The length of the answer's body in bytes.
     */
    public function __construct(public readonly int $status, public readonly string $contentType = '', public readonly int $length = 0)
    {
        parent::__construct('Tuurio provisioning call failed with status ' . $status);
    }
    /**
     * Returns the key data for the log (ANF-KERN-501).
     *
     * @return array{status: int, content_type: string, length: int} The data.
     */
    public function logDetails(): array
    {
        return ['status' => $this->status, 'content_type' => $this->contentType, 'length' => $this->length];
    }
}
