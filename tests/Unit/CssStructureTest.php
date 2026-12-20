<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem\Tests\Unit;

use GouveaTech\DesignSystem\BaseStyles;
use GouveaTech\DesignSystem\CssRenderer;
use GouveaTech\DesignSystem\InvalidTokenException;
use GouveaTech\DesignSystem\Mode;
use GouveaTech\DesignSystem\Stylesheet;
use GouveaTech\DesignSystem\TenantTheme;
use GouveaTech\DesignSystem\Tests\Fixture\CssParser;
use GouveaTech\DesignSystem\ThemeSet;
use GouveaTech\DesignSystem\TokenRegistry;
use GouveaTech\DesignSystem\TokenValidator;
use PHPUnit\Framework\TestCase;

final class CssStructureTest extends TestCase
{
    /** @return list<Stylesheet> */
    private static function sheets(): array
    {
        $tenant = TenantTheme::create('acme', null, ['--gt-radius-md' => '1rem'], ['--gt-color-action-bg' => '#0b5a3c'], ['--gt-color-action-bg' => '#7be0b0']);

        return [CssRenderer::tokens(), CssRenderer::foundation(), CssRenderer::tenant($tenant)];
    }

    public function testGeneratedCssParsesAndNeverContainsExecutableOrExternalConstructs(): void
    {
        foreach (self::sheets() as $sheet) {
            CssParser::parse($sheet->css);
            self::assertDoesNotMatchRegularExpression('/@import|@charset|@font-face|@namespace|url\s*\(|expression\s*\(|javascript:|(?<![-\w])behavior\s*:|-moz-binding|<\/?[a-z]|\\\\/i', $sheet->css);
            self::assertStringNotContainsString("\r", $sheet->css);
            self::assertStringNotContainsString("\0", $sheet->css);
            self::assertStringEndsWith("\n", $sheet->css);
        }
    }

    public function testEveryCustomPropertyDeclarationIsADeclaredTokenWithASafeValue(): void
    {
        $declared = TokenRegistry::all();
        foreach (self::sheets() as $sheet) {
            foreach (CssParser::parse($sheet->css) as $rule) {
                foreach ($rule['declarations'] as [$property, $value]) {
                    if (!str_starts_with($property, '--')) {
                        continue;
                    }
                    self::assertArrayHasKey($property, $declared, $property);
                    if (TokenValidator::isReference($value)) {
                        self::assertArrayHasKey(TokenValidator::referencedName($value), $declared);
                    } else {
                        TokenValidator::assertSafe($value);
                    }
                }
            }
        }
    }

    public function testTokenSheetDeclaresEveryTokenExactlyWhereItBelongs(): void
    {
        $rules = CssParser::parse(CssRenderer::tokens()->css);
        $perSelector = [];
        foreach ($rules as $rule) {
            $key = implode('|', $rule['context']) . ' => ' . $rule['selector'];
            foreach ($rule['declarations'] as [$property]) {
                $perSelector[$key][] = $property;
            }
        }
        self::assertSame(
            array_keys(array_filter(TokenRegistry::all(), static fn ($d): bool => !$d->isThemed())),
            $perSelector[' => :root'],
        );
        $themed = array_keys(array_filter(TokenRegistry::all(), static fn ($d): bool => $d->isThemed()));
        $themedWithScheme = array_merge(['color-scheme'], $themed);
        self::assertSame($themedWithScheme, $perSelector[' => :root, [data-gt-theme="light"]']);
        self::assertSame($themedWithScheme, $perSelector['@media (prefers-color-scheme: dark) => :root:not([data-gt-theme])']);
        self::assertSame($themedWithScheme, $perSelector[' => [data-gt-theme="dark"]']);
    }

    public function testAutomaticThemeNeedsNoJavaScriptOrAttribute(): void
    {
        $css = CssRenderer::tokens()->css;
        self::assertStringContainsString("@media (prefers-color-scheme: dark) {\n  :root:not([data-gt-theme]) {", $css);
        self::assertStringContainsString("color-scheme: light;", $css);
        self::assertStringContainsString("color-scheme: dark;", $css);
    }

    public function testBaseStylesReadOnlyDeclaredTokensAndKeepBreakpointsInSyncWithTheRegistry(): void
    {
        $css = BaseStyles::css();
        preg_match_all('/var\((--[a-z0-9-]+)\)/', $css, $matches);
        self::assertNotSame([], $matches[1]);
        foreach (array_unique($matches[1]) as $name) {
            self::assertTrue(TokenRegistry::has($name), $name . ' is used by the base styles but is not a token');
            self::assertStringNotContainsString('--gt-primitive-', $name, 'components read semantic tokens only');
        }
        self::assertStringContainsString('@media (min-width: ' . TokenRegistry::BREAKPOINTS['md'] . 'px)', $css);
        self::assertStringContainsString('@media (min-width: ' . TokenRegistry::BREAKPOINTS['lg'] . 'px)', $css);
        self::assertStringNotContainsString('{md}', $css);
        self::assertStringNotContainsString('{lg}', $css);
        CssParser::parse($css);
    }

    public function testBaseStylesCoverFocusStatesReducedMotionAndForcedColours(): void
    {
        $css = BaseStyles::css();
        self::assertStringContainsString(':focus-visible', $css);
        self::assertStringContainsString('--gt-focus-ring-width', $css);
        self::assertStringContainsString('box-shadow: 0 0 0 var(--gt-focus-ring-width) var(--gt-color-focus-ring);', $css);
        self::assertStringContainsString('appearance: none;', $css);
        self::assertStringContainsString('prefers-reduced-motion: reduce', $css);
        self::assertStringContainsString('forced-colors: active', $css);
        self::assertStringContainsString('outline: var(--gt-focus-ring-width) solid Highlight;', $css);
        self::assertStringContainsString('box-shadow: none;', $css);
        foreach ([':hover', ':active', ':disabled', '[aria-disabled="true"]', '[aria-invalid="true"]'] as $state) {
            self::assertStringContainsString($state, $css, $state);
        }
    }

    public function testValuesWithStructuralCharactersCannotBeRenderedEvenIfTheyReachTheRenderer(): void
    {
        // Overrides are validated on the way in, so this proves the defence in depth: a theme built through
        // the public API cannot contain anything the renderer's own safety net would reject.
        $set = ThemeSet::defaults()->extend(['--gt-font-family-ui' => 'Lato, sans-serif', '--gt-shadow-sm' => '0 1px 2px 0 #000'], ['--gt-color-text' => '#111'], ['--gt-color-text' => '#eee']);
        $css = CssRenderer::foundation($set)->css;
        CssParser::parse($css);
        foreach ($set->theme(Mode::Light)->values() as $value) {
            if (!TokenValidator::isReference($value)) {
                TokenValidator::assertSafe($value);
            }
        }
        $this->expectException(InvalidTokenException::class);
        ThemeSet::defaults()->extend(['--gt-font-family-ui' => 'Lato; } body { background: red']);
    }

    public function testStylesheetLinkTagIsSafeAndCarriesIntegrity(): void
    {
        $sheet = new Stylesheet("a{}\n");
        $tag = $sheet->linkTag('/assets/gt.css?v=0.1.0');
        self::assertSame('<link rel="stylesheet" href="/assets/gt.css?v=0.1.0" integrity="' . $sheet->integrity() . '" crossorigin="anonymous">', $tag);
        self::assertSame('sha384-' . base64_encode(hash('sha384', "a{}\n", true)), $sheet->integrity());
        self::assertSame(hash('sha256', "a{}\n"), $sheet->sha256());
        foreach (['', '"><script>', 'a b.css', "a.css\n", 'a.css" onload="x', "a'.css", 'javascript:alert(1)', '/a.css?x=1&y=2', 'a<b.css'] as $href) {
            try {
                $sheet->linkTag($href);
                self::fail('Accepted href ' . json_encode($href));
            } catch (InvalidTokenException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
