<?php

/**
 * A file the core hands to an administrator for download: a report, an overview or the settings.
 *
 * Use cases UC-33, UC-34 and UC-02. Requirements ANF-KERN-624 (the report for the support is downloaded
 * from the diagnosis), ANF-KERN-625 (the audit report), ANF-KERN-626 (the hand-over overview),
 * ANF-KERN-609 (settings as a file) and ANF-KERN-428 and ANF-KERN-432 (the core's answers carry headers
 * that keep the browser from running or embedding them).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseFactoryInterface;
use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\StreamFactoryInterface;
/**
 * Holds name, type and content of a file and turns it into the answer the binding sends unchanged.
 *
 * The answer makes the browser save the file instead of showing it, and never run it: the type is one
 * of {@see self::MEDIA_TYPES}, `X-Content-Type-Options: nosniff`, a `Content-Security-Policy` that
 * allows nothing, no caching and no referrer. Who may download is checked before the file is made.
 */
final class DownloadFile
{
    /**
     * The types a file of the core can have.
     */
    public const MEDIA_TYPES = ['application/json', 'text/plain; charset=utf-8', 'text/markdown; charset=utf-8', 'text/csv; charset=utf-8'];
    /**
     * Creates the file after checking it.
     *
     * @param string $fileName  The name offered for saving: 1 to 100 letters, digits, `.`, `_` or `-`,
     *                          starting with a letter or digit.
     * @param string $mediaType One of {@see self::MEDIA_TYPES}.
     * @param string $content   The content; at most 16 MiB.
     *
     * @throws InvalidInput If the name, the type or the size is not allowed.
     */
    public function __construct(public readonly string $fileName, public readonly string $mediaType, public readonly string $content)
    {
        if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,99}$/D', $fileName) !== 1 || !in_array($mediaType, self::MEDIA_TYPES, \true) || strlen($content) > 16 * 1024 * 1024) {
            throw new \TuurioId\Core\Shared\Api\InvalidInput('A file for download needs a plain name, an allowed type and at most 16 MiB');
        }
    }
    /**
     * Builds the answer that hands the file to the browser.
     *
     * @param ResponseFactoryInterface $responses PSR-17 factory for answers.
     * @param StreamFactoryInterface   $streams   PSR-17 factory for bodies.
     *
     * @return ResponseInterface Status 200 with the file as attachment.
     */
    public function toResponse(ResponseFactoryInterface $responses, StreamFactoryInterface $streams): ResponseInterface
    {
        return $responses->createResponse(200)->withHeader('Content-Type', $this->mediaType)->withHeader('Content-Disposition', 'attachment; filename="' . $this->fileName . '"')->withHeader('Content-Length', (string) strlen($this->content))->withHeader('X-Content-Type-Options', 'nosniff')->withHeader('Content-Security-Policy', "default-src 'none'; sandbox")->withHeader('Cache-Control', 'no-store')->withHeader('Referrer-Policy', 'no-referrer')->withBody($streams->createStream($this->content));
    }
}
