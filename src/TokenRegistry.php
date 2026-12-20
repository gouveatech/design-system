<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem;

/**
 * The complete, ordered token contract. Order is part of the contract: it is the order declarations are
 * written to CSS, which is what keeps the output byte-stable.
 */
final class TokenRegistry
{
    /** Official brand colours (docs/brand/PALETA_OFICIAL_GOUVEATECH.md): blue-500 and navy-900. */
    public const BRAND_BLUE = '#1c76f9';
    public const BRAND_NAVY = '#0d1f3c';

    /** Test viewports required by the framework roadmap. */
    public const RESPONSIVE_WIDTHS = [1920, 1440, 1366, 1280, 1024, 768, 390];

    /** Breakpoints in pixels. Media queries cannot read custom properties, so CSS uses these same numbers. */
    public const BREAKPOINTS = ['sm' => 640, 'md' => 768, 'lg' => 1024, 'xl' => 1280, '2xl' => 1536];

    /** @var array<string, TokenDefinition>|null */
    private static ?array $definitions = null;

    private function __construct()
    {
    }

    /** @return array<string, TokenDefinition> keyed by token name, in canonical order */
    public static function all(): array
    {
        return self::$definitions ??= self::build();
    }

    public static function has(string $name): bool
    {
        return isset(self::all()[$name]);
    }

    public static function get(string $name): TokenDefinition
    {
        return self::all()[$name] ?? throw new InvalidTokenException('Unknown design token.');
    }

    /** @return array<string, TokenDefinition> */
    public static function layer(TokenLayer $layer): array
    {
        return array_filter(self::all(), static fn (TokenDefinition $d): bool => $d->layer === $layer);
    }

    /** @return array<string, TokenDefinition> */
    private static function build(): array
    {
        $list = [];
        $add = static function (string $name, TokenType $type, TokenLayer $layer, string $group, string $light, ?string $dark = null) use (&$list): void {
            TokenValidator::assertName($name);
            if (isset($list[$name])) {
                throw new InvalidTokenException('Duplicate token definition.');
            }
            $light = self::canonicalDefault($type, $light);
            $dark = $dark === null ? null : self::canonicalDefault($type, $dark);
            $list[$name] = new TokenDefinition($name, $type, $layer, $group, $light, $dark);
        };
        $primitive = static function (string $name, TokenType $type, string $group, string $value) use ($add): void {
            $add($name, $type, TokenLayer::Primitive, $group, $value);
        };
        $fixed = static function (string $name, TokenType $type, string $group, string $value) use ($add): void {
            $add($name, $type, TokenLayer::Semantic, $group, $value);
        };
        $themed = static function (string $name, TokenType $type, string $group, string $light, string $dark) use ($add): void {
            $add($name, $type, TokenLayer::Semantic, $group, $light, $dark);
        };

        // ---- Primitive palette. Blue-500 and navy-900 are the official brand colours; every other step is a
        // functional tint or shade derived for interface states and is not a brand colour.
        $palette = [
            'white' => '#ffffff',
            'blue-50' => '#eef5ff', 'blue-100' => '#d9e8ff', 'blue-200' => '#b3d0ff', 'blue-300' => '#86b2ff',
            'blue-400' => '#5593fc', 'blue-500' => self::BRAND_BLUE, 'blue-600' => '#1762d6', 'blue-700' => '#124fb0',
            'blue-800' => '#0e3f8c', 'blue-900' => '#0b2f6a',
            'navy-950' => '#081428', 'navy-900' => self::BRAND_NAVY, 'navy-800' => '#14294d', 'navy-700' => '#1f3a63',
            'gray-50' => '#f6f8fb', 'gray-100' => '#edf1f6', 'gray-200' => '#dde3ec', 'gray-300' => '#c3ccd9',
            'gray-400' => '#9aa7ba', 'gray-500' => '#718096', 'gray-600' => '#56657c', 'gray-700' => '#3d4b61',
            'green-100' => '#e3f6ea', 'green-300' => '#6fd08c', 'green-700' => '#14662f',
            'amber-100' => '#fff3d6', 'amber-300' => '#ffc95c', 'amber-800' => '#7a4a00',
            'red-100' => '#fde6e6', 'red-300' => '#ff9a90', 'red-700' => '#b42318',
        ];
        foreach ($palette as $step => $hex) {
            $primitive('--gt-primitive-' . $step, TokenType::Color, 'color', $hex);
        }

        // ---- Typography. Montserrat for institutional text, Open Sans for interfaces (brand guide 7.1).
        // The package ships no font files; the stacks degrade to Arial and generic families.
        $themedFamily = [
            '--gt-font-family-brand' => '"Montserrat", "Arial", sans-serif',
            '--gt-font-family-ui' => '"Open Sans", "Arial", "Helvetica", sans-serif',
            '--gt-font-family-mono' => 'ui-monospace, "Cascadia Mono", "Consolas", monospace',
        ];
        foreach ($themedFamily as $name => $stack) {
            $fixed($name, TokenType::FontFamily, 'font-family', $stack);
        }
        foreach (['xs' => '0.75rem', 'sm' => '0.875rem', 'md' => '1rem', 'lg' => '1.25rem', 'xl' => '1.5rem', '2xl' => '2rem', '3xl' => '2.5rem'] as $step => $size) {
            $fixed('--gt-font-size-' . $step, TokenType::Length, 'font-size', $size);
        }
        foreach (['regular' => '400', 'semibold' => '600', 'bold' => '700', 'extrabold' => '800'] as $step => $weight) {
            $fixed('--gt-font-weight-' . $step, TokenType::FontWeight, 'font-weight', $weight);
        }
        foreach (['tight' => '1.2', 'normal' => '1.5', 'relaxed' => '1.7'] as $step => $height) {
            $fixed('--gt-line-height-' . $step, TokenType::Number, 'line-height', $height);
        }
        $fixed('--gt-measure', TokenType::Length, 'measure', '68ch');

        // ---- Spacing: an 8px base (0.5rem) with a 4px half step.
        $fixed('--gt-space-0', TokenType::Length, 'space', '0');
        $fixed('--gt-space-half', TokenType::Length, 'space', '0.25rem');
        foreach ([1 => '0.5rem', 2 => '1rem', 3 => '1.5rem', 4 => '2rem', 5 => '2.5rem', 6 => '3rem', 8 => '4rem', 10 => '5rem', 12 => '6rem'] as $step => $size) {
            $fixed('--gt-space-' . $step, TokenType::Length, 'space', $size);
        }

        // ---- Radius, stacking, containers, breakpoints and responsive dimensions.
        foreach (['none' => '0', 'sm' => '0.25rem', 'md' => '0.5rem', 'lg' => '0.75rem', 'xl' => '1rem', 'pill' => '9999px'] as $step => $size) {
            $fixed('--gt-radius-' . $step, TokenType::Length, 'radius', $size);
        }
        foreach (['base' => '0', 'raised' => '10', 'dropdown' => '1000', 'sticky' => '1100', 'overlay' => '1200', 'modal' => '1300', 'toast' => '1400', 'tooltip' => '1500'] as $step => $index) {
            $fixed('--gt-z-' . $step, TokenType::Integer, 'z-index', $index);
        }
        foreach (['sm' => '640px', 'md' => '768px', 'lg' => '1024px', 'xl' => '1200px', '2xl' => '1440px'] as $step => $width) {
            $fixed('--gt-container-' . $step, TokenType::Length, 'container', $width);
        }
        foreach (self::BREAKPOINTS as $step => $width) {
            $fixed('--gt-breakpoint-' . $step, TokenType::Length, 'breakpoint', $width . 'px');
        }
        $fixed('--gt-gutter', TokenType::Length, 'responsive', '1rem');
        $fixed('--gt-gutter-wide', TokenType::Length, 'responsive', '2rem');
        $fixed('--gt-touch-target', TokenType::Length, 'responsive', '2.75rem');

        // ---- Interaction: focus geometry and motion. Colour of the ring is themed below.
        $fixed('--gt-focus-ring-width', TokenType::Length, 'focus', '3px');
        $fixed('--gt-focus-ring-offset', TokenType::Length, 'focus', '2px');
        $fixed('--gt-duration-fast', TokenType::Duration, 'motion', '120ms');
        $fixed('--gt-duration-base', TokenType::Duration, 'motion', '200ms');

        // ---- Themed semantic colour roles. Each pair is (light, dark).
        $ref = static fn (string $step): string => 'var(--gt-primitive-' . $step . ')';
        $roles = [
            '--gt-color-page' => [$ref('white'), $ref('navy-950')],
            '--gt-color-surface' => [$ref('white'), $ref('navy-900')],
            '--gt-color-surface-raised' => [$ref('white'), $ref('navy-800')],
            '--gt-color-surface-sunken' => [$ref('gray-50'), $ref('navy-950')],
            '--gt-color-text' => [$ref('navy-900'), $ref('white')],
            '--gt-color-text-muted' => [$ref('gray-700'), '#ffffffb8'],
            '--gt-color-border' => ['#0d1f3c33', '#ffffff33'],
            '--gt-color-border-strong' => [$ref('gray-500'), $ref('gray-400')],
            '--gt-color-brand' => [$ref('blue-500'), $ref('blue-400')],
            '--gt-color-link' => [$ref('blue-700'), $ref('blue-300')],
            '--gt-color-link-hover' => [$ref('blue-800'), $ref('blue-200')],
            '--gt-color-action-bg' => [$ref('blue-700'), $ref('blue-300')],
            '--gt-color-action-bg-hover' => [$ref('blue-800'), $ref('blue-200')],
            '--gt-color-action-bg-active' => [$ref('blue-900'), $ref('blue-100')],
            '--gt-color-action-text' => [$ref('white'), $ref('navy-950')],
            '--gt-color-action-bg-disabled' => [$ref('gray-200'), $ref('navy-700')],
            '--gt-color-action-text-disabled' => [$ref('gray-600'), $ref('gray-300')],
            '--gt-color-focus-ring' => [$ref('blue-600'), $ref('blue-300')],
            '--gt-color-overlay' => ['#0d1f3c99', '#081428cc'],
            '--gt-color-success-bg' => [$ref('green-100'), $ref('navy-800')],
            '--gt-color-success-text' => [$ref('green-700'), $ref('green-300')],
            '--gt-color-warning-bg' => [$ref('amber-100'), $ref('navy-800')],
            '--gt-color-warning-text' => [$ref('amber-800'), $ref('amber-300')],
            '--gt-color-danger-bg' => [$ref('red-100'), $ref('navy-800')],
            '--gt-color-danger-text' => [$ref('red-700'), $ref('red-300')],
            '--gt-color-info-bg' => [$ref('blue-50'), $ref('navy-800')],
            '--gt-color-info-text' => [$ref('blue-800'), $ref('blue-200')],
        ];
        foreach ($roles as $name => [$light, $dark]) {
            $themed($name, TokenType::Color, 'color', $light, $dark);
        }

        // ---- Themed elevation: shadows read weaker on dark surfaces, so the dark values are stronger.
        $themed('--gt-shadow-none', TokenType::Shadow, 'shadow', 'none', 'none');
        $themed('--gt-shadow-sm', TokenType::Shadow, 'shadow', '0 1px 2px 0 #0d1f3c1f', '0 1px 2px 0 #00000066');
        $themed('--gt-shadow-md', TokenType::Shadow, 'shadow', '0 4px 12px 0 #0d1f3c26', '0 4px 12px 0 #00000080');
        $themed('--gt-shadow-lg', TokenType::Shadow, 'shadow', '0 12px 32px 0 #0d1f3c33', '0 12px 32px 0 #000000a6');

        return $list;
    }

    private static function canonicalDefault(TokenType $type, string $value): string
    {
        return TokenValidator::isReference($value) ? $value : TokenValidator::canonical($type, $value);
    }
}
