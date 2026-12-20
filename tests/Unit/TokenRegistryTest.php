<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem\Tests\Unit;

use GouveaTech\DesignSystem\Color;
use GouveaTech\DesignSystem\InvalidTokenException;
use GouveaTech\DesignSystem\Mode;
use GouveaTech\DesignSystem\Theme;
use GouveaTech\DesignSystem\TokenLayer;
use GouveaTech\DesignSystem\TokenRegistry;
use GouveaTech\DesignSystem\TokenType;
use GouveaTech\DesignSystem\TokenValidator;
use PHPUnit\Framework\TestCase;

final class TokenRegistryTest extends TestCase
{
    public function testEveryTokenIsNamedWithTheGtPrefixAndIsCanonical(): void
    {
        self::assertGreaterThan(100, count(TokenRegistry::all()));
        foreach (TokenRegistry::all() as $name => $definition) {
            TokenValidator::assertName($name);
            self::assertSame($name, $definition->name);
            foreach ([Mode::Light, Mode::Dark] as $mode) {
                $value = $definition->defaultFor($mode);
                if (!TokenValidator::isReference($value)) {
                    self::assertSame($value, TokenValidator::canonical($definition->type, $value), $name);
                }
            }
        }
    }

    public function testPrimitiveAndSemanticLayersAreSeparated(): void
    {
        foreach (TokenRegistry::all() as $name => $definition) {
            if ($definition->layer === TokenLayer::Primitive) {
                self::assertStringStartsWith('--gt-primitive-', $name);
                self::assertFalse($definition->isThemed(), $name . ' primitives are mode-independent');
                self::assertFalse(TokenValidator::isReference($definition->light), $name . ' primitives hold literal values');
            } else {
                self::assertStringStartsNotWith('--gt-primitive-', $name);
            }
        }
        self::assertNotSame([], TokenRegistry::layer(TokenLayer::Primitive));
        self::assertNotSame([], TokenRegistry::layer(TokenLayer::Semantic));
    }

    public function testThemedColourRolesReferencePrimitivesUnlessTranslucent(): void
    {
        foreach (TokenRegistry::layer(TokenLayer::Semantic) as $name => $definition) {
            if ($definition->type !== TokenType::Color) {
                continue;
            }
            foreach ([Mode::Light, Mode::Dark] as $mode) {
                $value = $definition->defaultFor($mode);
                if (TokenValidator::isReference($value)) {
                    $target = TokenValidator::referencedName($value);
                    self::assertSame(TokenLayer::Primitive, TokenRegistry::get($target)->layer, $name . ' must reference a primitive');
                } else {
                    self::assertFalse(Color::fromHex($value)->isOpaque(), $name . ' literal colour roles are the translucent ones');
                }
            }
        }
    }

    public function testEveryReferenceTargetExistsHasTheSameTypeAndNothingIsCyclic(): void
    {
        foreach ([Theme::defaults(Mode::Light), Theme::defaults(Mode::Dark)] as $theme) {
            foreach (array_keys(TokenRegistry::all()) as $name) {
                self::assertFalse(TokenValidator::isReference($theme->resolve($name)), $name);
            }
        }
        foreach (TokenRegistry::all() as $name => $definition) {
            foreach ([Mode::Light, Mode::Dark] as $mode) {
                $value = $definition->defaultFor($mode);
                if (TokenValidator::isReference($value)) {
                    $target = TokenValidator::referencedName($value);
                    self::assertTrue(TokenRegistry::has($target), $name);
                    self::assertSame($definition->type, TokenRegistry::get($target)->type, $name);
                }
            }
        }
    }

    public function testOfficialBrandColoursAreTheDocumentedHex(): void
    {
        self::assertSame('#1c76f9', TokenRegistry::get('--gt-primitive-blue-500')->light);
        self::assertSame('#0d1f3c', TokenRegistry::get('--gt-primitive-navy-900')->light);
        self::assertSame('#ffffff', TokenRegistry::get('--gt-primitive-white')->light);
    }

    public function testSpacingScaleIsBasedOnEightPixels(): void
    {
        $steps = [];
        foreach (TokenRegistry::all() as $name => $definition) {
            if ($definition->group !== 'space') {
                continue;
            }
            self::assertSame(TokenType::Length, $definition->type);
            if ($name === '--gt-space-0') {
                self::assertSame('0', $definition->light);
                continue;
            }
            self::assertMatchesRegularExpression('/\A[0-9.]+rem\z/', $definition->light);
            $pixels = (float) $definition->light * 16;
            if ($name === '--gt-space-half') {
                self::assertSame(4.0, $pixels);
                continue;
            }
            self::assertSame(0.0, fmod($pixels, 8.0), $name . ' is a multiple of 8px');
            $steps[(int) substr($name, strlen('--gt-space-'))] = $pixels;
        }
        self::assertSame(8.0, $steps[1]);
        ksort($steps);
        self::assertSame(array_values($steps), array_values(array_unique($steps)));
        $previous = 0.0;
        foreach ($steps as $pixels) {
            self::assertGreaterThan($previous, $pixels);
            $previous = $pixels;
        }
    }

    public function testScalesAreMonotonic(): void
    {
        $groups = ['z-index' => [], 'container' => [], 'breakpoint' => []];
        foreach (TokenRegistry::all() as $definition) {
            if (isset($groups[$definition->group])) {
                $groups[$definition->group][] = (int) $definition->light;
            }
        }
        foreach ($groups as $group => $values) {
            self::assertGreaterThanOrEqual(5, count($values), $group);
            $sorted = $values;
            sort($sorted);
            self::assertSame($sorted, $values, $group . ' must be ascending');
            self::assertSame($values, array_values(array_unique($values)), $group . ' has no duplicates');
        }
        self::assertSame(array_values(TokenRegistry::BREAKPOINTS), array_map(
            static fn ($d): int => (int) $d->light,
            array_values(array_filter(TokenRegistry::all(), static fn ($d): bool => $d->group === 'breakpoint')),
        ));
    }

    public function testEveryRequiredTokenFamilyExists(): void
    {
        $groups = [];
        foreach (TokenRegistry::all() as $definition) {
            $groups[$definition->group] = true;
        }
        foreach (['color', 'font-family', 'font-size', 'font-weight', 'line-height', 'space', 'radius', 'shadow', 'z-index', 'container', 'breakpoint', 'responsive', 'focus', 'motion'] as $group) {
            self::assertArrayHasKey($group, $groups, $group);
        }
        foreach (['hover', 'active', 'disabled'] as $state) {
            self::assertTrue(TokenRegistry::has('--gt-color-action-bg' . ($state === 'hover' ? '-hover' : ($state === 'active' ? '-active' : '-disabled'))), $state);
        }
        self::assertTrue(TokenRegistry::has('--gt-color-focus-ring'));
        self::assertTrue(TokenRegistry::has('--gt-focus-ring-width'));
        self::assertSame([1920, 1440, 1366, 1280, 1024, 768, 390], TokenRegistry::RESPONSIVE_WIDTHS);
    }

    public function testUnknownTokenLookupFails(): void
    {
        self::assertFalse(TokenRegistry::has('--gt-nope'));
        $this->expectException(InvalidTokenException::class);
        TokenRegistry::get('--gt-nope');
    }
}
