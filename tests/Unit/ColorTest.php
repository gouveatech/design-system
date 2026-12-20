<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem\Tests\Unit;

use GouveaTech\DesignSystem\Color;
use GouveaTech\DesignSystem\InvalidTokenException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ColorTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function validHex(): array
    {
        return [
            'short' => ['#fff', '#ffffff'],
            'short upper' => ['#ABC', '#aabbcc'],
            'short with alpha' => ['#f008', '#ff000088'],
            'long' => ['#1C76F9', '#1c76f9'],
            'long with alpha' => ['#0D1F3C99', '#0d1f3c99'],
            'opaque alpha dropped' => ['#112233ff', '#112233'],
            'black' => ['#000', '#000000'],
        ];
    }

    #[DataProvider('validHex')]
    public function testHexIsParsedAndCanonicalised(string $input, string $canonical): void
    {
        self::assertSame($canonical, Color::fromHex($input)->toHex());
    }

    /** @return array<string, array{string}> */
    public static function invalidHex(): array
    {
        $values = [
            '', '#', '#f', '#ff', '#fffff', '#fffffff', '#fffffffff', 'fff', '#ggg', '#12345g',
            'red', 'rgb(0,0,0)', 'rgb(0 0 0)', 'hsl(0,0%,0%)', 'transparent', 'currentColor', 'var(--x)',
            ' #fff', '#fff ', "#fff\n", "#fff\0", '#fff;', '#fff}', '#fff;color:red', '#fff /* x */',
            '#ffffff;}body{display:none}', "#fff\u{202e}", '＃fff', '#٣٣٣',
        ];

        return array_combine($values, array_map(static fn (string $v): array => [$v], $values));
    }

    #[DataProvider('invalidHex')]
    public function testMalformedColoursAreRejected(string $input): void
    {
        $this->expectException(InvalidTokenException::class);
        Color::fromHex($input);
    }

    public function testRgbChannelsAreBounded(): void
    {
        self::assertSame('#0a141e', Color::fromRgb(10, 20, 30)->toHex());
        foreach ([[-1, 0, 0, 255], [0, 256, 0, 255], [0, 0, 0, 300], [0, 0, -5, 255]] as [$r, $g, $b, $a]) {
            try {
                Color::fromRgb($r, $g, $b, $a);
                self::fail('Out-of-range channel accepted.');
            } catch (InvalidTokenException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testBrandBlueConvertsToTheDocumentedHsl(): void
    {
        // docs/brand/PALETA_OFICIAL_GOUVEATECH.md: 216 degrees, 94.8 %, 54.3 %.
        [$h, $s, $l] = Color::fromHex('#1c76f9')->toHsl();
        self::assertEqualsWithDelta(216.0, $h, 0.5);
        self::assertEqualsWithDelta(0.948, $s, 0.001);
        self::assertEqualsWithDelta(0.543, $l, 0.001);
        [$h, $s, $l] = Color::fromHex('#0d1f3c')->toHsl();
        self::assertEqualsWithDelta(217.0, $h, 0.5);
        self::assertEqualsWithDelta(0.644, $s, 0.001);
        self::assertEqualsWithDelta(0.143, $l, 0.001);
    }

    public function testHslRoundTripIsLosslessForEveryChannelLattice(): void
    {
        foreach ([0, 1, 17, 64, 127, 128, 200, 254, 255] as $r) {
            foreach ([0, 5, 99, 128, 255] as $g) {
                foreach ([0, 33, 128, 250, 255] as $b) {
                    $original = Color::fromRgb($r, $g, $b);
                    [$h, $s, $l] = $original->toHsl();
                    self::assertSame($original->toHex(), Color::fromHsl($h, $s, $l)->toHex(), "rgb($r,$g,$b)");
                }
            }
        }
    }

    public function testPrimaryHslVectors(): void
    {
        self::assertSame('#ff0000', Color::fromHsl(0, 1, 0.5)->toHex());
        self::assertSame('#00ff00', Color::fromHsl(120, 1, 0.5)->toHex());
        self::assertSame('#0000ff', Color::fromHsl(240, 1, 0.5)->toHex());
        self::assertSame('#ffffff', Color::fromHsl(0, 0, 1)->toHex());
        self::assertSame('#000000', Color::fromHsl(0, 0, 0)->toHex());
        self::assertSame('#ff0000', Color::fromHsl(360, 1, 0.5)->toHex(), '360 degrees wraps to 0');
        self::assertSame('#0000ff', Color::fromHsl(-120, 1, 0.5)->toHex(), 'negative hue wraps');
        self::assertSame('#80808080', Color::fromHsl(0, 0, 0.5, 128 / 255)->toHex());
    }

    public function testHslRangesAreEnforced(): void
    {
        foreach ([
            [0, 1.1, 0.5, 1], [0, -0.1, 0.5, 1], [0, 0.5, 1.1, 1], [0, 0.5, 0.5, 1.5],
            [INF, 0.5, 0.5, 1], [NAN, 0.5, 0.5, 1], [0, NAN, 0.5, 1], [0, 0.5, NAN, 1], [0, 0.5, 0.5, NAN],
        ] as [$h, $s, $l, $a]) {
            try {
                Color::fromHsl($h, $s, $l, $a);
                self::fail('Out-of-range HSL accepted.');
            } catch (InvalidTokenException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testRelativeLuminanceVectors(): void
    {
        self::assertSame(0.0, Color::fromHex('#000')->relativeLuminance());
        self::assertEqualsWithDelta(1.0, Color::fromHex('#fff')->relativeLuminance(), 1e-12);
        self::assertEqualsWithDelta(0.2159, Color::fromHex('#808080')->relativeLuminance(), 0.0001);
        self::assertEqualsWithDelta(0.2126, Color::fromHex('#f00')->relativeLuminance(), 1e-9);
        self::assertEqualsWithDelta(0.7152, Color::fromHex('#0f0')->relativeLuminance(), 1e-9);
        self::assertEqualsWithDelta(0.0722, Color::fromHex('#00f')->relativeLuminance(), 1e-9);
    }

    public function testBothPublishedLinearisationThresholdsAgreeForEveryEightBitValue(): void
    {
        // WCAG text uses 0.03928; the sRGB standard uses 0.04045. No 8-bit channel falls between them.
        for ($value = 0; $value <= 255; ++$value) {
            $c = $value / 255;
            self::assertSame($c <= 0.03928, $c <= 0.04045, 'channel ' . $value);
        }
    }

    public function testLuminanceOfATranslucentColourIsRefused(): void
    {
        $this->expectException(InvalidTokenException::class);
        Color::fromHex('#00000080')->relativeLuminance();
    }

    public function testCompositingFollowsSourceOverArithmetic(): void
    {
        $white = Color::fromHex('#fff');
        $black = Color::fromHex('#000');
        self::assertSame('#7f7f7f', Color::fromHex('#00000080')->over($white)->toHex());
        self::assertSame('#808080', Color::fromHex('#ffffff80')->over($black)->toHex());
        self::assertSame('#ffffff', Color::fromHex('#ffffff00')->over($white)->toHex(), 'alpha 0 shows the background');
        self::assertSame('#000000', Color::fromHex('#00000000')->over($black)->toHex());
        self::assertSame('#112233', Color::fromHex('#112233')->over($white)->toHex(), 'opaque is unchanged');
        $mixed = Color::fromHex('#ff000080')->over(Color::fromHex('#0000ff'));
        self::assertSame('#80007f', $mixed->toHex());
        self::assertTrue($mixed->isOpaque());
    }

    public function testCompositingOverATranslucentBackgroundIsRefused(): void
    {
        $this->expectException(InvalidTokenException::class);
        Color::fromHex('#00000080')->over(Color::fromHex('#ffffff80'));
    }

    public function testEquality(): void
    {
        self::assertTrue(Color::fromHex('#FFF')->equals(Color::fromHex('#ffffff')));
        self::assertFalse(Color::fromHex('#fff')->equals(Color::fromHex('#fffe')));
    }
}
