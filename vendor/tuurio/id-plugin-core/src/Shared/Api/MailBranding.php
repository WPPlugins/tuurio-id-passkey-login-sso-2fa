<?php

/**
 * The look of the core's e-mails, as the operator set it for an area.
 *
 * Use cases UC-02 (settings) and every use case with an e-mail of the core. Requirements ANF-KERN-616
 * (name of the website, optional logo embedded in the e-mail, accent colour that keeps a contrast of
 * 4.5:1 for the text of the button, footer of plain text up to 300 characters) and ANF-KERN-607.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Name, address, footer, accent colour and whether a logo goes with the e-mail.
 *
 * The values are text: the layout encodes them for HTML. A colour that is not of the form `#rrggbb`, or
 * with which white text on the button stays below the contrast ratio 4.5:1 (WCAG 2.2, success criterion
 * 1.4.3), gives way to the neutral default. The logo itself, its file and its type are the binding's;
 * the branding only says whether one is embedded under {@see self::LOGO_CID}.
 */
final class MailBranding
{
    /**
     * The neutral accent colour; white text on it has a contrast ratio above 10:1.
     */
    public const DEFAULT_COLOR = '#2c3338';
    /**
     * The content ID under which the binding embeds the logo.
     */
    public const LOGO_CID = 'tuurio-id-logo';
    /**
     * The largest logo file, in bytes (ANF-KERN-616: 100 KB).
     */
    public const MAX_LOGO_BYTES = 102400;
    /**
     * The longest footer, in characters (ANF-KERN-616).
     */
    public const MAX_FOOTER = 300;
    /**
     * The lowest contrast ratio of the white text on the button.
     */
    public const MIN_CONTRAST = 4.5;
    /**
     * The accent colour the layout uses: the chosen one, or the default.
     */
    public readonly string $color;
    /**
     * Creates the branding.
     *
     * @param string      $siteName    The name of the website, shown in the head of the e-mail.
     * @param string      $siteAddress The address of the website.
     * @param string      $footer      The footer, plain text; cut to {@see self::MAX_FOOTER} characters.
     * @param string|null $color       The chosen accent colour as `#rrggbb`, or null for the default.
     * @param bool        $logo        True if the binding embeds a logo under {@see self::LOGO_CID}.
     */
    public function __construct(public readonly string $siteName, public readonly string $siteAddress, public readonly string $footer, ?string $color = null, public readonly bool $logo = \false)
    {
        $this->color = $color !== null && self::readable($color) ? strtolower($color) : self::DEFAULT_COLOR;
    }
    /**
     * Tells whether white text on a colour reaches the contrast ratio {@see self::MIN_CONTRAST}.
     *
     * @param string $color The colour as `#rrggbb`.
     *
     * @return bool True if the colour has that form and the contrast is high enough.
     */
    public static function readable(string $color): bool
    {
        if (preg_match('/^#[0-9a-fA-F]{6}$/D', $color) !== 1) {
            return \false;
        }
        $luminance = 0.0;
        foreach ([0.2126, 0.7151999999999999, 0.0722] as $index => $weight) {
            $channel = hexdec(substr($color, 1 + 2 * $index, 2)) / 255;
            $linear = $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
            $luminance += $weight * $linear;
        }
        return (1.0 + 0.05) / ($luminance + 0.05) >= self::MIN_CONTRAST;
    }
}
