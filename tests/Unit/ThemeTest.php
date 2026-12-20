<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem\Tests\Unit;

use GouveaTech\DesignSystem\ExtensionScope;
use GouveaTech\DesignSystem\InvalidTokenException;
use GouveaTech\DesignSystem\Mode;
use GouveaTech\DesignSystem\Theme;
use GouveaTech\DesignSystem\ThemeSet;
use GouveaTech\DesignSystem\TokenRegistry;
use PHPUnit\Framework\TestCase;

final class ThemeTest extends TestCase
{
    public function testDefaultsPopulateEveryTokenInRegistryOrder(): void
    {
        foreach ([Mode::Light, Mode::Dark] as $mode) {
            $theme = Theme::defaults($mode);
            self::assertSame($mode, $theme->mode);
            self::assertSame(array_keys(TokenRegistry::all()), array_keys($theme->values()));
        }
        self::assertSame('var(--gt-primitive-white)', Theme::defaults(Mode::Light)->value('--gt-color-page'));
        self::assertSame('var(--gt-primitive-navy-950)', Theme::defaults(Mode::Dark)->value('--gt-color-page'));
        self::assertSame('0.5rem', Theme::defaults(Mode::Light)->value('--gt-space-1'));
        self::assertSame('0.5rem', Theme::defaults(Mode::Dark)->value('--gt-space-1'));
    }

    public function testOverrideReturnsANewThemeAndNeverMutatesTheOriginal(): void
    {
        $base = Theme::defaults(Mode::Light);
        $before = $base->values();
        $derived = $base->with(['--gt-color-action-bg' => '#123456'], ExtensionScope::Application);
        self::assertNotSame($base, $derived);
        self::assertSame($before, $base->values());
        self::assertSame('#123456', $derived->value('--gt-color-action-bg'));
        self::assertSame('var(--gt-primitive-blue-700)', $base->value('--gt-color-action-bg'));
    }

    public function testOverridesAreCanonicalisedAndResolveThroughReferences(): void
    {
        $theme = Theme::defaults(Mode::Light)->with(['--gt-color-text' => '#ABC', '--gt-color-link' => 'var(--gt-primitive-blue-800)'], ExtensionScope::Application);
        self::assertSame('#aabbcc', $theme->value('--gt-color-text'));
        self::assertSame('#0e3f8c', $theme->resolve('--gt-color-link'));
        self::assertSame('#0e3f8c', $theme->color('--gt-color-link')->toHex());
    }

    public function testChangingAPrimitiveFlowsThroughEverySemanticReference(): void
    {
        $base = Theme::defaults(Mode::Light);
        $rebranded = $base->with(['--gt-primitive-blue-700' => '#0a5c36'], ExtensionScope::Application);
        self::assertSame('#124fb0', $base->resolve('--gt-color-action-bg'));
        self::assertSame('#0a5c36', $rebranded->resolve('--gt-color-action-bg'));
        self::assertSame('var(--gt-primitive-blue-700)', $rebranded->value('--gt-color-action-bg'), 'the role keeps pointing at the primitive');
        self::assertSame($base->resolve('--gt-color-link-hover'), $rebranded->resolve('--gt-color-link-hover'), 'unrelated roles are untouched');
    }

    public function testApplicationScopeMayRestyleLayoutTokensButTenantScopeMayNot(): void
    {
        $theme = Theme::defaults(Mode::Light)->with(['--gt-space-1' => '0.75rem', '--gt-z-modal' => '2000'], ExtensionScope::Application);
        self::assertSame('0.75rem', $theme->value('--gt-space-1'));
        foreach (['--gt-space-1' => '1rem', '--gt-z-modal' => '5', '--gt-focus-ring-width' => '1px', '--gt-primitive-blue-700' => '#000', '--gt-container-xl' => '2000px', '--gt-breakpoint-md' => '1px', '--gt-shadow-sm' => 'none', '--gt-font-size-md' => '2rem'] as $name => $value) {
            try {
                Theme::defaults(Mode::Light)->with([$name => $value], ExtensionScope::Tenant);
                self::fail($name . ' must not be tenant-overridable');
            } catch (InvalidTokenException) {
                $this->addToAssertionCount(1);
            }
        }
        $ok = Theme::defaults(Mode::Light)->with(['--gt-color-action-bg' => '#0b5a3c', '--gt-font-family-ui' => 'Lato, sans-serif', '--gt-radius-md' => '1rem'], ExtensionScope::Tenant);
        self::assertSame('"Lato", sans-serif', $ok->value('--gt-font-family-ui'));
    }

    public function testUnknownInvalidAndMistypedOverridesAreRefused(): void
    {
        $theme = Theme::defaults(Mode::Light);
        $cases = [
            ['--gt-color-nope' => '#fff'],
            ['color' => '#fff'],
            ['--gt-color-text' => 'red'],
            ['--gt-color-text' => '#fff;}'],
            ['--gt-space-1' => '#fff'],
            ['--gt-color-text' => 'var(--gt-space-1)'],
            ['--gt-color-text' => 'var(--gt-nope)'],
            ['--gt-color-text' => 'var(--gt-color-text)'],
            ['--gt-color-text' => 'var(--gt-color-text, red)'],
        ];
        foreach ($cases as $overrides) {
            try {
                $theme->with($overrides, ExtensionScope::Application);
                self::fail('Accepted ' . json_encode($overrides));
            } catch (InvalidTokenException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->expectException(InvalidTokenException::class);
        $theme->with(['--gt-color-text' => 5], ExtensionScope::Application); // @phpstan-ignore argument.type
    }

    public function testReferenceCyclesAreDetected(): void
    {
        $this->expectException(InvalidTokenException::class);
        Theme::defaults(Mode::Light)->with([
            '--gt-color-text' => 'var(--gt-color-surface)',
            '--gt-color-surface' => 'var(--gt-color-text)',
        ], ExtensionScope::Application);
    }

    public function testLongReferenceChainsAreBounded(): void
    {
        $this->expectException(InvalidTokenException::class);
        // text -> a -> b -> ... would exceed the depth limit once chained through ten roles.
        $roles = ['--gt-color-text', '--gt-color-text-muted', '--gt-color-border', '--gt-color-border-strong', '--gt-color-brand', '--gt-color-link', '--gt-color-link-hover', '--gt-color-action-bg', '--gt-color-action-bg-hover', '--gt-color-action-bg-active', '--gt-color-action-text'];
        $overrides = [];
        for ($i = 0; $i < count($roles) - 1; ++$i) {
            $overrides[$roles[$i]] = 'var(' . $roles[$i + 1] . ')';
        }
        Theme::defaults(Mode::Light)->with($overrides, ExtensionScope::Application);
    }

    public function testColourAccessorRejectsNonColourTokens(): void
    {
        $this->expectException(InvalidTokenException::class);
        Theme::defaults(Mode::Light)->color('--gt-space-1');
    }

    public function testUnknownReadsFail(): void
    {
        $this->expectException(InvalidTokenException::class);
        Theme::defaults(Mode::Light)->value('--gt-nope');
    }

    public function testThemeSetAppliesSharedAndPerModeOverrides(): void
    {
        $set = ThemeSet::defaults()->extend(
            ['--gt-radius-md' => '1rem', '--gt-primitive-blue-700' => '#0a5c36'],
            ['--gt-color-page' => '#fafafa'],
            ['--gt-color-page' => '#000000'],
        );
        self::assertSame('1rem', $set->light->value('--gt-radius-md'));
        self::assertSame('1rem', $set->dark->value('--gt-radius-md'));
        self::assertSame('#fafafa', $set->theme(Mode::Light)->value('--gt-color-page'));
        self::assertSame('#000000', $set->theme(Mode::Dark)->value('--gt-color-page'));
        self::assertSame('var(--gt-primitive-white)', ThemeSet::defaults()->light->value('--gt-color-page'));
    }

    public function testModeOnlyOverridesMustTargetThemedTokens(): void
    {
        $this->expectException(InvalidTokenException::class);
        ThemeSet::defaults()->extend([], ['--gt-space-1' => '1rem']);
    }
}
