<?php

/**
 * The data of a sign-out flow, kept on the server while the person answers the question.
 *
 * Use case UC-13, steps 3 to 4b. Requirements ANF-KERN-205 (a flow of its own, with the ID token as
 * hint), ANF-KERN-208 (the ID token stays on the server, only until the flow ends) and ANF-KERN-138
 * (the return page is the one of the website address on which the sign-out began).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Internal;

use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\StrictJson;
/**
 * Holds what the answer "Yes" needs, bound when the website session ended: the
 * connection, the ID token, the return page and the language of the page. A language the page does
 * not name is left out of the stored text, not stored as `null`, so the record reads back as it was
 * written.
 */
final class SignOutFlow
{
    /**
     * Version of the flow's format.
     */
    private const FORMAT = 1;
    /**
     * Creates the flow.
     *
     * @param Issuer      $issuer        The tenant domain of the connection at the sign-out.
     * @param string      $clientId      The client ID of the connection at the sign-out.
     * @param string      $idToken       The ID token of the website session that ended.
     * @param string      $postLogoutUrl The return page after the sign-out at Tuurio.
     * @param string|null $language      The language of the page on which the sign-out began.
     */
    public function __construct(
        public readonly Issuer $issuer,
        public readonly string $clientId,
        #[\SensitiveParameter]
        public readonly string $idToken,
        public readonly string $postLogoutUrl,
        public readonly ?string $language
    )
    {
    }
    /**
     * Encodes the flow.
     *
     * @return string The JSON text.
     *
     * @throws InvalidInput If a value cannot be encoded.
     */
    public function encode(): string
    {
        $flow = ['f' => self::FORMAT, 'iss' => $this->issuer->value, 'clientId' => $this->clientId, 'idToken' => $this->idToken, 'postLogoutUrl' => $this->postLogoutUrl];
        if ($this->language !== null) {
            $flow['language'] = $this->language;
        }
        return StrictJson::encode($flow);
    }
    /**
     * Decodes a stored flow.
     *
     * @param string $json The stored text.
     *
     * @return self The flow.
     *
     * @throws InvalidInput If the text is not a flow of the current format.
     */
    public static function decode(string $json): self
    {
        $flow = StrictJson::decodeObject($json);
        if (StrictJson::requiredInt($flow, 'f') !== self::FORMAT) {
            throw new InvalidInput('Sign-out flow has another format');
        }
        return new self(Issuer::fromString(StrictJson::requiredString($flow, 'iss')), StrictJson::requiredString($flow, 'clientId'), StrictJson::requiredString($flow, 'idToken'), StrictJson::requiredString($flow, 'postLogoutUrl'), StrictJson::optionalString($flow, 'language'));
    }
}
