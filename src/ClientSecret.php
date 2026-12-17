<?php

/**
 * The website's client secret at Tuurio, encrypted in the plugin's settings.
 *
 * Use cases UC-01 (way by hand) and UC-12. Requirements ANF-WP-404 (stored encrypted with a key from
 * an own constant in `wp-config.php`, or else from the security keys of WordPress if they are set as
 * constants, distinct and not the sample text; otherwise not stored at all), ANF-KERN-431 (never shown
 * again in plain text), ANF-KERN-602 (supplement N2: the core stores the access data in one step) and
 * ANF-WP-410 (3).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\ClientSecretProtection;
use TuurioId\Core\Binding\Api\ClientSecretSource;
use TuurioId\Core\Settings\Api\CoreSettings;
/**
 * Encrypts the secret with XChaCha20-Poly1305 under a key derived from constants only.
 *
 * The core hands the secret to {@see self::protect()} and stores the result with the other access
 * data in one write of the settings, as the setting `client_secret` ({@see Settings::write()}), so
 * tenant domain, client ID and secret are stored at once or not at all. {@see self::clientSecret()}
 * reads that setting back. The key never comes from the database: `wp_salt()` would fall back to keys
 * it keeps there, so the constants are read directly. A copy of the database alone therefore does not
 * reveal the secret. The stored value names which source the key came from, so that adding the own
 * constant later does not make a secret stored before unreadable; changing the keys of that source
 * does, and the secret has to be entered again. WordPress provides the Sodium functions on every
 * server (`compat.php`).
 */
final class ClientSecret implements ClientSecretSource, ClientSecretProtection
{
    /**
     * Option that holds the encrypted secret: the option of the setting `client_secret`.
     */
    public const OPTION = \TuurioId\WordPress\Settings::OPTION_PREFIX . CoreSettings::CLIENT_SECRET;
    /**
     * The own constant for the key, set in `wp-config.php`.
     */
    public const KEY_CONSTANT = 'TUURIO_ID_ENCRYPTION_KEY';
    /**
     * Least length of the own key, in characters.
     */
    public const MIN_KEY_LENGTH = 32;
    /**
     * The security keys of WordPress, in a fixed order.
     */
    public const WORDPRESS_KEYS = array('AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT');
    /**
     * The sample text of `wp-config-sample.php`, which no key may be.
     */
    private const SAMPLE_TEXT = 'put your unique phrase here';
    /**
     * Additional data bound to every encryption, so that a value of another purpose cannot pass.
     */
    private const ADDITIONAL_DATA = 'tuurio_id_client_secret:1';
    /**
     * Creates the source from the values of the constants.
     *
     * @param string|null          $own_key        The own constant's value, or null if it is not set.
     * @param array<string, mixed> $wordpress_keys The security keys of WordPress by name; a key
     *                                             that is not set is missing or null.
     */
    public function __construct(private readonly ?string $own_key, private readonly array $wordpress_keys)
    {
    }
    /**
     * Creates the source from the constants WordPress has defined.
     *
     * @return self The source.
     */
    public static function from_constants(): self
    {
        $own = defined(self::KEY_CONSTANT) ? constant(self::KEY_CONSTANT) : null;
        $keys = array();
        foreach (self::WORDPRESS_KEYS as $name) {
            $keys[$name] = defined($name) ? constant($name) : null;
        }
        return new self(is_string($own) ? $own : null, $keys);
    }
    /**
     * {@inheritDoc}
     *
     * @return bool True if the own constant or the security keys of WordPress qualify.
     */
    public function canProtect(): bool
    {
        return null !== $this->own_material() || null !== $this->wordpress_material();
    }
    /**
     * {@inheritDoc}
     *
     * @param string $secret The client secret as entered.
     *
     * @return string JSON with the version, the source of the key, the nonce and the cipher text.
     *
     * @throws \RuntimeException If no key qualifies.
     */
    public function protect(
        #[\SensitiveParameter]
        string $secret
    ): string
    {
        $source = null !== $this->own_material() ? 'own' : 'salts';
        $material = 'own' === $source ? $this->own_material() : $this->wordpress_material();
        if (null === $material) {
            throw new \RuntimeException('No key qualifies to protect the client secret');
        }
        $nonce = random_bytes(\SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $cipher = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($secret, self::ADDITIONAL_DATA, $nonce, self::key($material));
        // phpcs:disable WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Binary bytes as text in a setting.
        return (string) wp_json_encode(array('v' => 1, 'k' => $source, 'n' => base64_encode($nonce), 'c' => base64_encode($cipher)));
        // phpcs:enable WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
    }
    /**
     * {@inheritDoc}
     *
     * @throws \RuntimeException If the stored secret cannot be decrypted, for example because the
     *                           keys of its source changed.
     */
    public function clientSecret(): string
    {
        $stored = self::stored();
        if (null === $stored) {
            return '';
        }
        return $this->decrypt($stored);
    }
    /**
     * {@inheritDoc}
     *
     * Reads the protected form the core holds before a takeover: the secret of a new client during its
     * proof with Tuurio and the probe sign-in (ANF-KERN-749 (d), (e)). The core passes the result only
     * to Tuurio's token endpoint; nothing is stored, logged or shown. Not for the stored secret, which
     * {@see self::clientSecret()} reads; a failure ends the change without a takeover, without a fallback
     * in plain text.
     *
     * @param string $held A form {@see self::protect()} returned.
     *
     * @return string The secret.
     *
     * @throws \RuntimeException If the form is not the plugin's or cannot be decrypted.
     */
    public function reveal(
        #[\SensitiveParameter]
        string $held
    ): string
    {
        $parts = self::decode($held);
        if (null === $parts) {
            throw new \RuntimeException('The held client secret is not in the form of the plugin');
        }
        return $this->decrypt($parts);
    }
    /**
     * Decrypts the parts of a protected secret with the key of their source.
     *
     * @param array{k: string, n: string, c: string} $stored The parts {@see self::decode()} returned.
     *
     * @return string The secret.
     *
     * @throws \RuntimeException If the key of the source is missing or changed.
     */
    private function decrypt(array $stored): string
    {
        $material = 'own' === $stored['k'] ? $this->own_material() : $this->wordpress_material();
        $secret = null === $material ? \false : sodium_crypto_aead_xchacha20poly1305_ietf_decrypt($stored['c'], self::ADDITIONAL_DATA, $stored['n'], self::key($material));
        if (!is_string($secret)) {
            throw new \RuntimeException('The client secret cannot be decrypted; it has to be entered again');
        }
        return $secret;
    }
    /**
     * Cleans the stored value of the setting `client_secret`: only JSON of an encrypted secret in the
     * plugin's form is kept. The option itself is cleaned by {@see Settings::keep_stored()}, which keeps
     * what the table holds.
     *
     * @param mixed $value The value to store, as the settings keep it.
     *
     * @return string The value, or an empty string, which counts as not stored, for anything else.
     */
    public static function sanitize_stored(mixed $value): string
    {
        $protected = is_string($value) ? json_decode($value, \true) : null;
        return is_string($protected) && null !== self::decode($protected) ? $value : '';
    }
    /**
     * Returns the key material of the own constant, if it qualifies.
     *
     * @return string|null The material, or null if the constant is not set or too short.
     */
    private function own_material(): ?string
    {
        return null !== $this->own_key && strlen($this->own_key) >= self::MIN_KEY_LENGTH ? $this->own_key : null;
    }
    /**
     * Returns the key material of the security keys of WordPress, if they qualify.
     *
     * @return string|null The eight keys joined, or null if one is not set, empty, the sample text,
     *                     or equal to another one.
     */
    private function wordpress_material(): ?string
    {
        $values = array();
        foreach (self::WORDPRESS_KEYS as $name) {
            $value = $this->wordpress_keys[$name] ?? null;
            if (!is_string($value) || '' === trim($value) || self::SAMPLE_TEXT === $value) {
                return null;
            }
            $values[] = $value;
        }
        return count(array_unique($values)) === count($values) ? implode("\n", $values) : null;
    }
    /**
     * Derives the encryption key from key material.
     *
     * @param string $material The material.
     *
     * @return string 32 bytes.
     */
    private static function key(string $material): string
    {
        return hash_hkdf('sha256', $material, \SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES, self::ADDITIONAL_DATA);
    }
    /**
     * Reads and decodes the stored setting, past the object cache.
     *
     * @return array{k: string, n: string, c: string}|null The key source, the nonce and the cipher
     *                                                      text, or null if nothing valid is stored.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    private static function stored(): ?array
    {
        $value = (new \TuurioId\WordPress\Settings())->read()[CoreSettings::CLIENT_SECRET] ?? null;
        return is_string($value) ? self::decode($value) : null;
    }
    /**
     * Decodes a protected secret.
     *
     * @param string $value The protected form {@see self::protect()} returned.
     *
     * @return array{k: string, n: string, c: string}|null The parts, or null if the value is not in
     *                                                      the plugin's form.
     */
    private static function decode(string $value): ?array
    {
        $data = json_decode($value, \true);
        if (!is_array($data) || 1 !== ($data['v'] ?? null) || !in_array($data['k'] ?? null, array('own', 'salts'), \true) || !is_string($data['n'] ?? null) || !is_string($data['c'] ?? null)) {
            return null;
        }
        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Binary bytes stored as text.
        $nonce = base64_decode($data['n'], \true);
        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- See above.
        $cipher = base64_decode($data['c'], \true);
        if (!is_string($nonce) || \SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES !== strlen($nonce) || !is_string($cipher) || '' === $cipher) {
            return null;
        }
        return array('k' => (string) $data['k'], 'n' => $nonce, 'c' => $cipher);
    }
}
