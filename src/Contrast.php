<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem;

/**
 * WCAG 2.x contrast arithmetic (success criteria 1.4.3, 1.4.6 and 1.4.11).
 *
 * Ratios are never rounded before they are compared: 4.499 fails the 4.5 threshold.
 */
final class Contrast
{
    public const AA_NORMAL_TEXT = 4.5;
    public const AA_LARGE_TEXT = 3.0;
    public const AAA_NORMAL_TEXT = 7.0;
    public const AAA_LARGE_TEXT = 4.5;
    public const NON_TEXT = 3.0;

    private function __construct()
    {
    }

    /**
     * Contrast ratio from 1 to 21. A translucent foreground is composited over the background first; the
     * background must be opaque.
     */
    public static function ratio(Color $foreground, Color $background): float
    {
        if (!$background->isOpaque()) {
            throw new InvalidTokenException('The background of a contrast check must be opaque.');
        }
        $a = $foreground->over($background)->relativeLuminance();
        $b = $background->relativeLuminance();

        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }

    public static function meetsAaText(float $ratio, bool $largeText = false): bool
    {
        return $ratio >= ($largeText ? self::AA_LARGE_TEXT : self::AA_NORMAL_TEXT);
    }

    public static function meetsAaaText(float $ratio, bool $largeText = false): bool
    {
        return $ratio >= ($largeText ? self::AAA_LARGE_TEXT : self::AAA_NORMAL_TEXT);
    }

    public static function meetsNonText(float $ratio): bool
    {
        return $ratio >= self::NON_TEXT;
    }
}
