<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem;

/**
 * An immutable sRGB colour with straight (non-premultiplied) alpha.
 *
 * Channels are 8-bit integers and alpha is an 8-bit integer too, so every value round-trips through
 * the canonical hexadecimal form without drift. Only hexadecimal input is accepted: it is the single
 * colour syntax that cannot carry CSS punctuation.
 */
final class Color
{
    private function __construct(
        public readonly int $red,
        public readonly int $green,
        public readonly int $blue,
        public readonly int $alpha = 255,
    ) {
    }

    public static function fromRgb(int $red, int $green, int $blue, int $alpha = 255): self
    {
        foreach ([$red, $green, $blue, $alpha] as $channel) {
            if ($channel < 0 || $channel > 255) {
                throw new InvalidTokenException('Colour channels must be integers from 0 to 255.');
            }
        }

        return new self($red, $green, $blue, $alpha);
    }

    /** Accepts #rgb, #rgba, #rrggbb and #rrggbbaa (case-insensitive). */
    public static function fromHex(string $hex): self
    {
        if (preg_match('/\A#(?:[0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})\z/D', $hex) !== 1) {
            throw new InvalidTokenException('A colour must be a #rgb, #rgba, #rrggbb or #rrggbbaa hexadecimal value.');
        }
        $digits = substr($hex, 1);
        if (strlen($digits) <= 4) {
            $digits = implode('', array_map(static fn (string $digit): string => $digit . $digit, str_split($digits)));
        }
        $channels = array_map(static fn (string $pair): int => (int) hexdec($pair), str_split($digits, 2));

        return new self($channels[0], $channels[1], $channels[2], $channels[3] ?? 255);
    }

    /**
     * @param float $hue Degrees; any finite value is normalised into [0, 360).
     * @param float $saturation 0..1
     * @param float $lightness 0..1
     * @param float $alpha 0..1
     */
    public static function fromHsl(float $hue, float $saturation, float $lightness, float $alpha = 1.0): self
    {
        if (!is_finite($hue) || !is_finite($saturation) || !is_finite($lightness) || !is_finite($alpha)
            || $saturation < 0 || $saturation > 1 || $lightness < 0 || $lightness > 1
            || $alpha < 0 || $alpha > 1
        ) {
            throw new InvalidTokenException('HSL components are out of range.');
        }
        $hue = fmod(fmod($hue, 360.0) + 360.0, 360.0);
        $chroma = (1 - abs(2 * $lightness - 1)) * $saturation;
        $segment = $hue / 60;
        $x = $chroma * (1 - abs(fmod($segment, 2) - 1));
        [$r, $g, $b] = match (true) {
            $segment < 1 => [$chroma, $x, 0.0],
            $segment < 2 => [$x, $chroma, 0.0],
            $segment < 3 => [0.0, $chroma, $x],
            $segment < 4 => [0.0, $x, $chroma],
            $segment < 5 => [$x, 0.0, $chroma],
            default => [$chroma, 0.0, $x],
        };
        $match = $lightness - $chroma / 2;

        return new self(
            (int) round(($r + $match) * 255),
            (int) round(($g + $match) * 255),
            (int) round(($b + $match) * 255),
            (int) round($alpha * 255),
        );
    }

    public function isOpaque(): bool
    {
        return $this->alpha === 255;
    }

    /** Canonical lower-case hex; the alpha pair is emitted only when the colour is translucent. */
    public function toHex(): string
    {
        $hex = sprintf('#%02x%02x%02x', $this->red, $this->green, $this->blue);

        return $this->isOpaque() ? $hex : $hex . sprintf('%02x', $this->alpha);
    }

    /** @return array{0: float, 1: float, 2: float} hue in degrees, saturation and lightness in 0..1 */
    public function toHsl(): array
    {
        $r = $this->red / 255;
        $g = $this->green / 255;
        $b = $this->blue / 255;
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $lightness = ($max + $min) / 2;
        $delta = $max - $min;
        if ($delta == 0.0) {
            return [0.0, 0.0, $lightness];
        }
        $saturation = $delta / (1 - abs(2 * $lightness - 1));
        $hue = match (true) {
            $max === $r => 60 * fmod((($g - $b) / $delta) + 6, 6),
            $max === $g => 60 * ((($b - $r) / $delta) + 2),
            default => 60 * ((($r - $g) / $delta) + 4),
        };

        // Float rounding can land a hair outside the mathematical range; keep the contract exact.
        return [fmod($hue, 360.0), min(1.0, max(0.0, $saturation)), min(1.0, max(0.0, $lightness))];
    }

    /** Alpha as 0..1. */
    public function opacity(): float
    {
        return $this->alpha / 255;
    }

    /**
     * Source-over compositing in gamma-encoded sRGB, the arithmetic browsers use when painting, with the
     * result quantised to 8 bits as it is on screen. The background must itself be opaque; flatten a
     * stack of translucent layers from the bottom up.
     */
    public function over(self $background): self
    {
        if (!$background->isOpaque()) {
            throw new InvalidTokenException('A colour can only be composited over an opaque background.');
        }
        if ($this->isOpaque()) {
            return $this;
        }
        $a = $this->opacity();
        $mix = static fn (int $foreground, int $backdrop): int => (int) round($foreground * $a + $backdrop * (1 - $a));

        return new self(
            $mix($this->red, $background->red),
            $mix($this->green, $background->green),
            $mix($this->blue, $background->blue),
        );
    }

    /**
     * WCAG 2.x relative luminance of an opaque colour. The 0.04045 sRGB threshold is used; it gives the
     * same result as WCAG's historical 0.03928 for every 8-bit channel value.
     */
    public function relativeLuminance(): float
    {
        if (!$this->isOpaque()) {
            throw new InvalidTokenException('Luminance is only defined for an opaque colour; composite it first.');
        }
        $linear = static function (int $channel): float {
            $value = $channel / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        };

        return 0.2126 * $linear($this->red) + 0.7152 * $linear($this->green) + 0.0722 * $linear($this->blue);
    }

    public function equals(self $other): bool
    {
        return $this->red === $other->red && $this->green === $other->green
            && $this->blue === $other->blue && $this->alpha === $other->alpha;
    }
}
