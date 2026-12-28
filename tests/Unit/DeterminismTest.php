<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem\Tests\Unit;

use GouveaTech\DesignSystem\CssRenderer;
use GouveaTech\DesignSystem\TenantTheme;
use GouveaTech\DesignSystem\ThemeSet;
use PHPUnit\Framework\TestCase;

final class DeterminismTest extends TestCase
{
    public function testRepeatedRenderingIsByteIdentical(): void
    {
        self::assertSame(CssRenderer::foundation()->css, CssRenderer::foundation()->css);
        self::assertSame(CssRenderer::foundation()->sha256(), CssRenderer::foundation()->sha256());
        self::assertSame(CssRenderer::tokens()->integrity(), CssRenderer::tokens()->integrity());
    }

    public function testOverrideInsertionOrderDoesNotChangeTheOutput(): void
    {
        $forward = ['--gt-radius-md' => '1rem', '--gt-color-link' => '#0b5a3c', '--gt-font-family-ui' => 'Lato, sans-serif', '--gt-color-action-bg' => '#0a4d33'];
        $reverse = array_reverse($forward, true);
        $a = CssRenderer::foundation(ThemeSet::defaults()->extend($forward))->css;
        $b = CssRenderer::foundation(ThemeSet::defaults()->extend($reverse))->css;
        self::assertSame($a, $b);

        $tenantA = TenantTheme::create('acme', null, [], ['--gt-color-action-bg' => '#0b5a3c', '--gt-color-link' => '#0b5a3c'], [], false);
        $tenantB = TenantTheme::create('acme', null, [], ['--gt-color-link' => '#0b5a3c', '--gt-color-action-bg' => '#0b5a3c'], [], false);
        self::assertSame(CssRenderer::tenant($tenantA)->css, CssRenderer::tenant($tenantB)->css);
    }

    public function testEquivalentSpellingsCanonicaliseToTheSameOutput(): void
    {
        $a = CssRenderer::foundation(ThemeSet::defaults()->extend(['--gt-color-link' => '#0B5A3C', '--gt-radius-md' => '1.0rem', '--gt-font-family-ui' => 'Lato,SANS-SERIF']))->css;
        $b = CssRenderer::foundation(ThemeSet::defaults()->extend(['--gt-color-link' => '#0b5a3c', '--gt-radius-md' => '1rem', '--gt-font-family-ui' => '"Lato", sans-serif']))->css;
        self::assertSame($a, $b);
    }

    public function testOutputCarriesNoTimestampsPathsOrEnvironmentData(): void
    {
        foreach ([CssRenderer::foundation()->css, CssRenderer::tokens()->css] as $css) {
            self::assertDoesNotMatchRegularExpression('/20[0-9]{2}-[0-9]{2}-[0-9]{2}/', $css);
            self::assertStringNotContainsString(__DIR__, $css);
            self::assertStringNotContainsString(PHP_VERSION, $css);
            self::assertStringStartsWith('/*! GouveaTech Design System ' . CssRenderer::VERSION . ' | source-available */', $css);
        }
    }

    public function testChangingATokenChangesTheHashSoCachesInvalidate(): void
    {
        self::assertNotSame(
            CssRenderer::foundation()->sha256(),
            CssRenderer::foundation(ThemeSet::defaults()->extend(['--gt-radius-md' => '0.75rem']))->sha256(),
        );
    }
}
