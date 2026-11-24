<?php

/**
 * The parameters of the return from Tuurio, read from the raw query string.
 *
 * Use case UC-12, steps 3 and 4. Requirements ANF-KERN-303 (`state` first; `error` aborts) and
 * ANF-KERN-433 (fixed list of fields with format; a security parameter that occurs twice rejects the
 * request; read through the one definition in {@see FormFields}).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Internal;

use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\InvalidInput;
/**
 * Reads `code`, `state` and `error` exactly as sent.
 *
 * The core parses the query string itself instead of using the host's parsed parameters, because
 * those may merge duplicates or rewrite names (for example `code.x` to `code_x`). Names are compared
 * exactly after form decoding: `STATE` or `code!` is not `state` or `code` and is ignored like every
 * other unknown name, so the request then lacks the real parameter. Values are used unchanged after
 * form decoding; percent signs and other printable characters stay as they are, a value with a
 * non-printable character rejects the request. `error_description` is never read, so Tuurio's free
 * text reaches neither a page nor the log (ANF-KERN-501).
 */
final class CallbackParameters
{
    /**
     * The names this class reads.
     */
    private const NAMES = ['code', 'state', 'error'];
    /**
     * Creates the parameters.
     *
     * @param string|null $code  The authorization code, if sent.
     * @param string|null $state The state, if sent.
     * @param string|null $error Tuurio's error code, if sent.
     */
    private function __construct(public readonly ?string $code, public readonly ?string $state, public readonly ?string $error)
    {
    }
    /**
     * Parses a raw query string.
     *
     * @param string $query The query string without `?`, as the browser sent it.
     *
     * @return self The parameters.
     *
     * @throws InvalidInput If `code`, `state` or `error` occurs twice or has a malformed value.
     */
    public static function fromQuery(string $query): self
    {
        $values = FormFields::read($query, self::NAMES);
        $code = $values['code'] ?? null;
        $state = $values['state'] ?? null;
        $error = $values['error'] ?? null;
        if ($code !== null && preg_match('/^[\x20-\x7E]{1,2048}$/D', $code) !== 1) {
            throw new InvalidInput('Return parameter "code" is malformed');
        }
        if ($state !== null && preg_match('/^[\x20-\x7E]{1,512}$/D', $state) !== 1) {
            throw new InvalidInput('Return parameter "state" is malformed');
        }
        if ($error !== null && preg_match('/^[\x20\x21\x23-\x5B\x5D-\x7E]{1,64}$/D', $error) !== 1) {
            throw new InvalidInput('Return parameter "error" is malformed');
        }
        return new self($code, $state, $error);
    }
}
