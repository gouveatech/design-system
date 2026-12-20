<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem\Tests\Unit;

use GouveaTech\DesignSystem\CssRenderer;
use GouveaTech\DesignSystem\InvalidTokenException;
use GouveaTech\DesignSystem\Mode;
use GouveaTech\DesignSystem\Tests\Fixture\CssParser;
use GouveaTech\DesignSystem\TenantTheme;
use GouveaTech\DesignSystem\ThemeSet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TenantIsolationTest extends TestCase
{
    private static function acme(): TenantTheme
    {
        return TenantTheme::create('acme', null, ['--gt-radius-md' => '1rem'], ['--gt-color-action-bg' => '#0b5a3c'], ['--gt-color-action-bg' => '#7be0b0']);
    }

    private static function globex(): TenantTheme
    {
        return TenantTheme::create('globex', null, ['--gt-font-family-ui' => 'Lato, sans-serif'], ['--gt-color-action-bg' => '#7a1d1d'], ['--gt-color-action-bg' => '#ffb4b4']);
    }

    public function testTenantCssOnlyEverTargetsItsOwnScope(): void
    {
        $css = CssRenderer::tenant(self::acme())->css;
        $rules = CssParser::parse($css);
        self::assertNotSame([], $rules);
        foreach ($rules as $rule) {
            self::assertStringStartsWith('[data-gt-tenant="acme"]', $rule['selector']);
            foreach ($rule['declarations'] as [$property]) {
                self::assertStringStartsWith('--gt-', $property, 'a tenant only ever sets design tokens');
            }
        }
        self::assertStringNotContainsString(':root', $css);
        self::assertStringNotContainsString('globex', $css);
        foreach ($rules as $rule) {
            self::assertDoesNotMatchRegularExpression('/[*>+~]|\bbody\b|\bhtml\b/', $rule['selector']);
        }
    }

    public function testTenantsDoNotLeakIntoEachOtherOrIntoTheBase(): void
    {
        $foundationBefore = CssRenderer::foundation()->css;
        $acme = CssRenderer::tenant(self::acme())->css;
        $globex = CssRenderer::tenant(self::globex())->css;

        self::assertStringContainsString('#0b5a3c', $acme);
        self::assertStringNotContainsString('#7a1d1d', $acme);
        self::assertStringNotContainsString('#0b5a3c', $globex);
        self::assertStringNotContainsString('Lato', $acme);
        self::assertStringContainsString('"Lato"', $globex);
        self::assertSame($foundationBefore, CssRenderer::foundation()->css, 'building tenants never changes the foundation');
        self::assertSame($acme, CssRenderer::tenant(self::acme())->css, 'a tenant renders the same regardless of other tenants');
    }

    public function testTenantContributesOnlyItsDifferencesFromTheBase(): void
    {
        $tenant = self::acme();
        self::assertSame(['--gt-radius-md' => '1rem'], array_intersect_key($tenant->differences(Mode::Light), ['--gt-radius-md' => 1]));
        self::assertSame(['--gt-radius-md', '--gt-color-action-bg'], array_keys($tenant->differences(Mode::Light)), 'differences follow registry order');
        self::assertCount(2, $tenant->differences(Mode::Light));
        self::assertCount(2, $tenant->differences(Mode::Dark));
        $none = TenantTheme::create('plain');
        self::assertSame([], $none->differences(Mode::Light));
        self::assertSame("/*! GouveaTech Design System 0.1.0 | tenant plain */\n", CssRenderer::tenant($none)->css);
    }

    public function testTenantCreationLeavesTheBaseThemeSetUntouched(): void
    {
        $base = ThemeSet::defaults();
        $before = $base->light->values();
        TenantTheme::create('acme', $base, ['--gt-radius-md' => '1rem'], ['--gt-color-action-bg' => '#0b5a3c'], ['--gt-color-action-bg' => '#7be0b0']);
        self::assertSame($before, $base->light->values());
    }

    /** @return array<string, array{string}> */
    public static function badIds(): array
    {
        $ids = [
            '', 'Acme', 'ac me', 'acme"', 'acme"]{', 'acme]', '-acme', 'acme-', str_repeat('a', 33), 'acmé', "acme\n", 'acme;', 'acme}', 'a/b', 'a\\b',
            '"] body { display:none } [x="', 'acme,globex', '*', '.acme', '#acme', 'acme_corp',
        ];

        return array_combine(array_map(static fn (string $i): string => json_encode($i, JSON_THROW_ON_ERROR), $ids), array_map(static fn (string $i): array => [$i], $ids));
    }

    #[DataProvider('badIds')]
    public function testTenantIdsThatCouldBreakTheSelectorAreRefused(string $id): void
    {
        $this->expectException(InvalidTokenException::class);
        TenantTheme::create($id);
    }

    public function testValidIdsAreAccepted(): void
    {
        foreach (['a', 'acme', 'acme-labs', 'tenant-0042', str_repeat('a', 32)] as $id) {
            self::assertSame($id, TenantTheme::create($id)->id);
        }
    }

    /** @return array<string, array{array<string, string>}> */
    public static function forbiddenTenantOverrides(): array
    {
        return [
            'stacking' => [['--gt-z-modal' => '99999']],
            'spacing' => [['--gt-space-4' => '0']],
            'focus geometry' => [['--gt-focus-ring-width' => '0']],
            'primitive palette' => [['--gt-primitive-white' => '#000000']],
            'container' => [['--gt-container-xl' => '100vw']],
            'touch target' => [['--gt-touch-target' => '1px']],
            'shadow' => [['--gt-shadow-lg' => '0 0 100px 100px #000']],
            'unknown' => [['--gt-evil' => '#000']],
            'plain css property' => [['display' => 'none']],
        ];
    }

    /** @param array<string, string> $overrides */
    #[DataProvider('forbiddenTenantOverrides')]
    public function testTenantsCannotTouchStructuralTokens(array $overrides): void
    {
        $this->expectException(InvalidTokenException::class);
        TenantTheme::create('acme', null, $overrides);
    }

    public function testTenantInjectionAttemptsNeverReachTheOutput(): void
    {
        $payloads = ['red;}body{display:none}', '#fff;}[data-gt-tenant="globex"]{--gt-color-text:#fff', 'url(//evil.example/x)', "#fff\n}", '</style><script>x</script>'];
        foreach ($payloads as $payload) {
            try {
                TenantTheme::create('acme', null, [], ['--gt-color-action-bg' => $payload]);
                self::fail('Accepted ' . $payload);
            } catch (InvalidTokenException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testTenantsThatBreakContrastAreRejectedUnlessExplicitlyAllowed(): void
    {
        // Brand yellow with white button text is about 1.07:1.
        try {
            TenantTheme::create('bright', null, [], ['--gt-color-action-bg' => '#ffff00']);
            self::fail('A low-contrast tenant must be rejected.');
        } catch (InvalidTokenException $exception) {
            self::assertStringContainsString('light contrast audit', $exception->getMessage());
            self::assertStringContainsString('action-text-on-action-bg', $exception->getMessage());
        }
        // Only the dark mode is broken: the audit covers both.
        try {
            TenantTheme::create('bright', null, [], [], ['--gt-color-action-bg' => '#0d1f3c']);
            self::fail('A low-contrast dark tenant must be rejected.');
        } catch (InvalidTokenException $exception) {
            self::assertStringContainsString('dark contrast audit', $exception->getMessage());
        }
        $allowed = TenantTheme::create('bright', null, [], ['--gt-color-action-bg' => '#ffff00'], [], false);
        self::assertSame('#ffff00', $allowed->themes->light->value('--gt-color-action-bg'));
    }

    public function testTenantRulesCoverExplicitAndAutomaticModes(): void
    {
        $css = CssRenderer::tenant(self::acme())->css;
        self::assertStringContainsString('[data-gt-tenant="acme"][data-gt-theme="light"]', $css);
        self::assertStringContainsString('[data-gt-tenant="acme"][data-gt-theme="dark"]', $css);
        self::assertStringContainsString("@media (prefers-color-scheme: dark) {\n  [data-gt-tenant=\"acme\"]:not([data-gt-theme])", $css);
        self::assertStringContainsString('@media not all and (prefers-color-scheme: dark)', $css);
    }
}
