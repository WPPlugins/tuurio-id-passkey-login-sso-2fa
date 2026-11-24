<?php

/**
 * Exact reading of named fields from a query string or a form body.
 *
 * Use cases UC-12, UC-13 and UC-14. Requirement ANF-KERN-433 (a fixed list of fields; unknown fields
 * are ignored; a security-relevant field that occurs twice rejects the request); one definition of reading a
 * parameter, used by the return page, the logout address and the
 * core's forms.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
/**
 * Reads the raw text itself instead of PHP's parsed arrays, which keep only the last of two equal
 * names and turn `name[]` into arrays.
 *
 * Names and values are decoded as `application/x-www-form-urlencoded`: percent-encoding, and `+` for
 * a space. A requested value must be valid UTF-8; its format is checked by the caller. A form is
 * accepted only as `POST` with that media type and a bounded body, so a link or a request of another
 * kind never reaches a form handler of the core (ANF-KERN-429).
 */
final class FormFields
{
    /**
     * Prevents instances; the class offers static helpers only.
     */
    private function __construct()
    {
    }
    /**
     * Reads the named fields of a form sent with `POST`.
     *
     * @param ServerRequestInterface $request  The request.
     * @param list<string>           $names    The fields to read; every other field is ignored.
     * @param positive-int           $maxBytes Largest body accepted.
     *
     * @return array<string, string> The value of each named field that occurs, by name.
     *
     * @throws InvalidInput If the request is not a `POST`, not form-encoded, its body is longer than
     *                      the limit, or a named field occurs twice or is not valid UTF-8.
     * @throws \RuntimeException If the body cannot be read.
     */
    public static function fromPost(ServerRequestInterface $request, array $names, int $maxBytes): array
    {
        if ($request->getMethod() !== 'POST') {
            throw new \TuurioId\Core\Shared\Api\InvalidInput('The request is not a POST');
        }
        $mediaType = strtolower(trim(explode(';', $request->getHeaderLine('Content-Type'), 2)[0]));
        if ($mediaType !== 'application/x-www-form-urlencoded') {
            throw new \TuurioId\Core\Shared\Api\InvalidInput('The request is not form-encoded');
        }
        $body = $request->getBody();
        $size = $body->getSize();
        if ($size !== null && $size > $maxBytes) {
            throw new \TuurioId\Core\Shared\Api\InvalidInput('The request body is too large');
        }
        if ($body->isSeekable()) {
            $body->rewind();
        }
        $text = '';
        while (!$body->eof() && strlen($text) <= $maxBytes) {
            $chunk = $body->read(8192);
            if ($chunk === '') {
                break;
            }
            $text .= $chunk;
        }
        if (strlen($text) > $maxBytes) {
            throw new \TuurioId\Core\Shared\Api\InvalidInput('The request body is too large');
        }
        return self::read($text, $names);
    }
    /**
     * Reads the named fields.
     *
     * @param string       $encoded The query string without `?`, or the request body.
     * @param list<string> $names   The fields to read; every other field is ignored.
     *
     * @return array<string, string> The value of each named field that occurs, by name.
     *
     * @throws InvalidInput If a named field occurs twice or its value is not valid UTF-8.
     */
    public static function read(string $encoded, array $names): array
    {
        $values = [];
        foreach ($encoded === '' ? [] : explode('&', $encoded) as $pair) {
            $separator = strpos($pair, '=');
            $name = urldecode($separator === \false ? $pair : substr($pair, 0, $separator));
            if (!in_array($name, $names, \true)) {
                continue;
            }
            if (array_key_exists($name, $values)) {
                throw new \TuurioId\Core\Shared\Api\InvalidInput('Field "' . $name . '" occurs twice');
            }
            $value = $separator === \false ? '' : urldecode(substr($pair, $separator + 1));
            if (preg_match('//u', $value) !== 1) {
                throw new \TuurioId\Core\Shared\Api\InvalidInput('Field "' . $name . '" is not valid UTF-8');
            }
            $values[$name] = $value;
        }
        return $values;
    }
}
