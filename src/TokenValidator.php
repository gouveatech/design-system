<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem;

/**
 * Turns an untrusted token value into its canonical CSS text, or throws. Every grammar is a whitelist;
 * nothing is escaped or "sanitised", because a value either matches a grammar exactly or is refused.
 * A canonical value only ever contains letters, digits and the characters # % . , ( ) " space and -.
 */
final class TokenValidator
{
    public const NAME_PATTERN = '/\A--gt-[a-z0-9]+(?:-[a-z0-9]+)*\z/D';

    private const GENERIC_FAMILIES = [
        'sans-serif', 'serif', 'monospace', 'system-ui', 'ui-sans-serif', 'ui-serif', 'ui-monospace',
    ];

    private const RESERVED_FAMILY_NAMES = [
        'inherit', 'initial', 'unset', 'revert', 'revert-layer', 'default',
    ];

    private const LENGTH_UNITS = 'px|rem|em|%|vw|vh|ch';

    private function __construct()
    {
    }

    public static function assertName(string $name): void
    {
        if (strlen($name) > 64 || preg_match(self::NAME_PATTERN, $name) !== 1) {
            throw new InvalidTokenException('A token name must match --gt-[a-z0-9-]+ and be at most 64 characters.');
        }
    }

    /** True for a reference to another token: var(--gt-name). */
    public static function isReference(string $value): bool
    {
        return preg_match('/\Avar\((--gt-[a-z0-9]+(?:-[a-z0-9]+)*)\)\z/D', $value) === 1;
    }

    public static function referencedName(string $value): string
    {
        if (preg_match('/\Avar\((--gt-[a-z0-9]+(?:-[a-z0-9]+)*)\)\z/D', $value, $match) !== 1) {
            throw new InvalidTokenException('The value is not a token reference.');
        }

        return $match[1];
    }

    /** Canonical text for a literal (non-reference) value. */
    public static function canonical(TokenType $type, string $value): string
    {
        $canonical = match ($type) {
            TokenType::Color => Color::fromHex($value)->toHex(),
            TokenType::Length => self::length($value),
            TokenType::Number => self::number($value),
            TokenType::Integer => self::integer($value),
            TokenType::Duration => self::duration($value),
            TokenType::FontWeight => self::fontWeight($value),
            TokenType::FontFamily => self::fontFamily($value),
            TokenType::Shadow => self::shadow($value),
        };
        self::assertSafe($canonical);

        return $canonical;
    }

    /** Last line of defence: no canonical value may contain a character that could end a declaration. */
    public static function assertSafe(string $css): void
    {
        if ($css === '' || strlen($css) > 512 || preg_match('/\A[A-Za-z0-9#%.,()" \-]+\z/D', $css) !== 1) {
            throw new InvalidTokenException('The value contains characters that are not allowed in a token.');
        }
    }

    private static function length(string $value): string
    {
        if ($value === '0') {
            return '0';
        }
        if (preg_match('/\A(-?(?:0|[1-9][0-9]{0,3})(?:\.[0-9]{1,4})?)(' . self::LENGTH_UNITS . ')\z/D', $value, $match) !== 1) {
            throw new InvalidTokenException('A length must be a bounded number with px, rem, em, %, vw, vh or ch.');
        }

        return self::trimNumber($match[1]) . $match[2];
    }

    private static function number(string $value): string
    {
        if (preg_match('/\A-?(?:0|[1-9][0-9]{0,3})(?:\.[0-9]{1,4})?\z/D', $value) !== 1) {
            throw new InvalidTokenException('A number must be a bounded decimal.');
        }

        return self::trimNumber($value);
    }

    private static function integer(string $value): string
    {
        if (preg_match('/\A-?(?:0|[1-9][0-9]{0,4})\z/D', $value) !== 1) {
            throw new InvalidTokenException('An integer must be a bounded whole number.');
        }

        return $value;
    }

    private static function duration(string $value): string
    {
        if (preg_match('/\A((?:0|[1-9][0-9]{0,4})(?:\.[0-9]{1,3})?)(ms|s)\z/D', $value, $match) !== 1) {
            throw new InvalidTokenException('A duration must be a bounded number with ms or s.');
        }

        return self::trimNumber($match[1]) . $match[2];
    }

    private static function fontWeight(string $value): string
    {
        if (preg_match('/\A[1-9]00\z/D', $value) !== 1) {
            throw new InvalidTokenException('A font weight must be 100, 200, ... 900.');
        }

        return $value;
    }

    private static function fontFamily(string $value): string
    {
        $items = explode(',', $value);
        if (count($items) > 8) {
            throw new InvalidTokenException('A font stack can list at most eight families.');
        }
        $canonical = [];
        foreach ($items as $item) {
            $item = trim($item);
            if (in_array(strtolower($item), self::GENERIC_FAMILIES, true)) {
                $canonical[] = strtolower($item);
                continue;
            }
            if (strlen($item) >= 2 && $item[0] === '"' && str_ends_with($item, '"')) {
                $item = substr($item, 1, -1);
            }
            if (preg_match('/\A[A-Za-z][A-Za-z0-9 \-]{0,63}\z/D', $item) !== 1
                || str_contains($item, '  ')
                || str_ends_with($item, ' ')
                || in_array(strtolower($item), self::RESERVED_FAMILY_NAMES, true)
            ) {
                throw new InvalidTokenException('A font family must be a plain name or a generic family keyword.');
            }
            $canonical[] = '"' . $item . '"';
        }

        return implode(', ', $canonical);
    }

    private static function shadow(string $value): string
    {
        if ($value === 'none') {
            return 'none';
        }
        $layers = explode(',', $value);
        if (count($layers) > 4) {
            throw new InvalidTokenException('A shadow can have at most four layers.');
        }
        $canonical = [];
        foreach ($layers as $layer) {
            $parts = preg_split('/ +/', trim($layer));
            if ($parts === false || count($parts) !== 5) {
                throw new InvalidTokenException('A shadow layer is "x y blur spread #colour".');
            }
            $color = Color::fromHex($parts[4]);
            $canonical[] = self::length($parts[0]) . ' ' . self::length($parts[1]) . ' '
                . self::length($parts[2]) . ' ' . self::length($parts[3]) . ' ' . $color->toHex();
        }

        return implode(', ', $canonical);
    }

    private static function trimNumber(string $number): string
    {
        if (str_contains($number, '.')) {
            $number = rtrim(rtrim($number, '0'), '.');
        }

        return $number === '-0' ? '0' : $number;
    }
}
