<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem;

/**
 * Turns validated themes into CSS custom properties. Output is a pure function of its input: same themes,
 * same bytes (LF endings, registry order, no timestamps). Every value was canonicalised by TokenValidator
 * and every selector is built from a fixed string or a validated tenant id; no caller-supplied text is
 * ever concatenated into the output.
 */
final class CssRenderer
{
    public const VERSION = '0.2.0';

    private const MODE_SCHEME = ['light' => 'light', 'dark' => 'dark'];

    private function __construct()
    {
    }

    /** Token declarations only (no component styles). */
    public static function tokens(?ThemeSet $themes = null): Stylesheet
    {
        return new Stylesheet(self::tokenCss($themes ?? ThemeSet::defaults()));
    }

    /** Tokens, both themes and the base/component styles. */
    public static function foundation(?ThemeSet $themes = null): Stylesheet
    {
        return new Stylesheet(self::tokenCss($themes ?? ThemeSet::defaults()) . "\n" . BaseStyles::css());
    }

    /** The tenant's differences, scoped to [data-gt-tenant="<id>"]. Load it after the foundation sheet. */
    public static function tenant(TenantTheme $tenant): Stylesheet
    {
        $scope = '[data-gt-tenant="' . $tenant->id . '"]';
        $shared = [];
        $perMode = [Mode::Light->value => [], Mode::Dark->value => []];
        foreach ([Mode::Light, Mode::Dark] as $mode) {
            foreach ($tenant->differences($mode) as $name => $value) {
                if (TokenRegistry::get($name)->isThemed()) {
                    $perMode[$mode->value][$name] = $value;
                } else {
                    $shared[$name] = $value;
                }
            }
        }

        $css = "/*! GouveaTech Design System " . self::VERSION . " | tenant " . $tenant->id . " */\n";
        if ($shared !== []) {
            $css .= self::rule($scope, $shared);
        }
        if ($perMode['light'] !== []) {
            $css .= self::rule($scope . '[data-gt-theme="light"]', $perMode['light']);
            $css .= "@media not all and (prefers-color-scheme: dark) {\n"
                . self::rule($scope . ':not([data-gt-theme])', $perMode['light'], '  ') . "}\n";
        }
        if ($perMode['dark'] !== []) {
            $css .= "@media (prefers-color-scheme: dark) {\n"
                . self::rule($scope . ':not([data-gt-theme])', $perMode['dark'], '  ') . "}\n";
            $css .= self::rule($scope . '[data-gt-theme="dark"]', $perMode['dark']);
        }

        return new Stylesheet($css);
    }

    private static function tokenCss(ThemeSet $themes): string
    {
        $light = $themes->light->values();
        $dark = $themes->dark->values();
        $fixed = [];
        $themedLight = [];
        $themedDark = [];
        foreach (TokenRegistry::all() as $name => $definition) {
            if ($definition->isThemed()) {
                $themedLight[$name] = $light[$name];
                $themedDark[$name] = $dark[$name];
                continue;
            }
            if ($light[$name] !== $dark[$name]) {
                throw new InvalidTokenException('A mode-independent token has different light and dark values.');
            }
            $fixed[$name] = $light[$name];
        }

        $css = "/*! GouveaTech Design System " . self::VERSION . " | source-available */\n";
        $css .= self::rule(':root', $fixed);
        $css .= self::rule(':root,' . "\n" . '[data-gt-theme="light"]', $themedLight, '', 'light');
        $css .= "@media (prefers-color-scheme: dark) {\n"
            . self::rule(':root:not([data-gt-theme])', $themedDark, '  ', 'dark') . "}\n";
        $css .= self::rule('[data-gt-theme="dark"]', $themedDark, '', 'dark');

        return $css;
    }

    /** @param array<string, string> $declarations */
    private static function rule(string $selector, array $declarations, string $indent = '', ?string $colorScheme = null): string
    {
        $css = '';
        foreach (explode("\n", $selector) as $index => $line) {
            $css .= ($index === 0 ? $indent : "\n" . $indent) . $line;
        }
        $css .= " {\n";
        if ($colorScheme !== null) {
            $css .= $indent . '  color-scheme: ' . self::MODE_SCHEME[$colorScheme] . ";\n";
        }
        foreach ($declarations as $name => $value) {
            TokenValidator::assertName($name);
            if (!TokenValidator::isReference($value)) {
                TokenValidator::assertSafe($value);
            }
            $css .= $indent . '  ' . $name . ': ' . $value . ";\n";
        }

        return $css . $indent . "}\n";
    }
}
