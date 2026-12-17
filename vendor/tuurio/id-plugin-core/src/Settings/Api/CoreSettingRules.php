<?php

/**
 * The forms and safe defaults of the settings the core stores.
 *
 * Use cases UC-12 and UC-01. Requirements ANF-KERN-206 (session limits are defaults that an admin can
 * shorten but not extend), ANF-KERN-431 (the client secret only in its protected form) and
 * ANF-KERN-603; the intervals of the check at Tuurio follow OP-18, variant A.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

/**
 * Declares the form a stored value must have and the defaults that apply without one.
 *
 * The values are read through {@see CoreSettings}, which implements this interface, for example
 * `CoreSettings::DEFAULT_MAX_WITH_BACKEND`; the interface holds no behaviour.
 */
interface CoreSettingRules
{
    /**
     * Form of a stored address from Tuurio: `https://`, printable ASCII, at most 2 048 characters.
     */
    public const URL_PATTERN = '#^https://[\x21-\x7E]{1,2040}$#D';
    /**
     * Form of a client ID: 1 to 255 visible ASCII characters.
     */
    public const CLIENT_ID_PATTERN = '/^[\x21-\x7E]{1,255}$/D';
    /**
     * Form of a protected client secret: 1 to 4096 visible ASCII characters.
     */
    public const PROTECTED_SECRET_PATTERN = '/^[\x21-\x7E]{1,4096}$/D';
    /**
     * Form of a {@see CoreSettingNames::SETUP_ID}: 32 lower-case hexadecimal digits.
     */
    public const SETUP_ID_PATTERN = '/^[0-9a-f]{32}$/D';
    /**
     * Form of a {@see CoreSettingNames::TENANT_ID}: 1 to 255 visible ASCII characters, the form of an opaque
     * identifier in Tuurio's ID token.
     */
    public const TENANT_ID_PATTERN = '/^[\x21-\x7E]{1,255}$/D';
    /**
     * Form of a stored text such as an account identifier: 1 to 255 bytes of UTF-8 without control
     * characters.
     */
    public const TEXT_PATTERN = '/^[^\x00-\x1F\x7F]{1,255}$/Du';
    /**
     * Default maximum duration without backend access: 30 days (NIST SP 800-63B-4 level 1).
     */
    public const DEFAULT_MAX_WITHOUT_BACKEND = 2592000;
    /**
     * Default maximum duration with backend access: 24 hours (NIST SP 800-63B-4 level 2).
     */
    public const DEFAULT_MAX_WITH_BACKEND = 86400;
    /**
     * Default inactivity limit with backend access: 1 hour; without backend access there is none.
     */
    public const DEFAULT_IDLE_WITH_BACKEND = 3600;
    /**
     * Interval of the check at Tuurio without backend access: 24 hours (OP-18, variant A).
     */
    public const CHECK_INTERVAL_WITHOUT_BACKEND = 86400;
    /**
     * Interval of the check at Tuurio with backend access: 1 hour (OP-18, variant A).
     */
    public const CHECK_INTERVAL_WITH_BACKEND = 3600;
}
