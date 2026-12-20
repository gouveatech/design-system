<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem\Tests\Unit;

use GouveaTech\DesignSystem\Color;
use GouveaTech\DesignSystem\Contrast;
use GouveaTech\DesignSystem\InvalidTokenException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ContrastTest extends TestCase
{
    /** @return array<string, array{string, string, float}> */
    public static function knownRatios(): array
    {
        return [
            'black on white' => ['#000000', '#ffffff', 21.0],
            'identical colours' => ['#336699', '#336699', 1.0],
            '#767676 on white (AA boundary)' => ['#767676', '#ffffff', 4.5422],
            '#777777 on white' => ['#777777', '#ffffff', 4.4781],
            '#595959 on white (AAA boundary)' => ['#595959', '#ffffff', 7.0047],
            '#949494 on white (3:1 boundary)' => ['#949494', '#ffffff', 3.0335],
            '#959595 on white' => ['#959595', '#ffffff', 2.9953],
            'blue on white' => ['#0000ff', '#ffffff', 8.5925],
            'red on white' => ['#ff0000', '#ffffff', 3.9985],
            // docs/brand/PALETA_OFICIAL_GOUVEATECH.md section 4
            'brand navy on white' => ['#0d1f3c', '#ffffff', 16.4273],
            'brand blue on white' => ['#1c76f9', '#ffffff', 4.1927],
            'brand blue on navy' => ['#1c76f9', '#0d1f3c', 3.918],
        ];
    }

    #[DataProvider('knownRatios')]
    public function testKnownVectors(string $foreground, string $background, float $expected): void
    {
        self::assertEqualsWithDelta($expected, Contrast::ratio(Color::fromHex($foreground), Color::fromHex($background)), 0.0001);
    }

    public function testRatioIsSymmetricAndBounded(): void
    {
        $colors = ['#000000', '#ffffff', '#1c76f9', '#0d1f3c', '#ff0000', '#00ff00', '#7f7f7f', '#fdf6e3'];
        foreach ($colors as $a) {
            foreach ($colors as $b) {
                $ab = Contrast::ratio(Color::fromHex($a), Color::fromHex($b));
                $ba = Contrast::ratio(Color::fromHex($b), Color::fromHex($a));
                self::assertEqualsWithDelta($ab, $ba, 1e-12);
                self::assertGreaterThanOrEqual(1.0, $ab);
                self::assertLessThanOrEqual(21.0, $ab);
            }
        }
    }

    public function testThresholdsAreExactAndNeverRounded(): void
    {
        self::assertTrue(Contrast::meetsAaText(4.5));
        self::assertFalse(Contrast::meetsAaText(4.4999));
        self::assertTrue(Contrast::meetsAaText(3.0, true));
        self::assertFalse(Contrast::meetsAaText(2.9999, true));
        self::assertTrue(Contrast::meetsAaaText(7.0));
        self::assertFalse(Contrast::meetsAaaText(6.9999));
        self::assertTrue(Contrast::meetsAaaText(4.5, true));
        self::assertFalse(Contrast::meetsAaaText(4.4999, true));
        self::assertTrue(Contrast::meetsNonText(3.0));
        self::assertFalse(Contrast::meetsNonText(2.9999));
    }

    public function testBoundaryColoursLandOnTheCorrectSideOfTheirThresholds(): void
    {
        $white = Color::fromHex('#fff');
        self::assertTrue(Contrast::meetsAaText(Contrast::ratio(Color::fromHex('#767676'), $white)));
        self::assertFalse(Contrast::meetsAaText(Contrast::ratio(Color::fromHex('#777777'), $white)));
        self::assertTrue(Contrast::meetsAaaText(Contrast::ratio(Color::fromHex('#595959'), $white)));
        self::assertFalse(Contrast::meetsAaaText(Contrast::ratio(Color::fromHex('#5a5a5a'), $white)));
        self::assertTrue(Contrast::meetsNonText(Contrast::ratio(Color::fromHex('#949494'), $white)));
        self::assertFalse(Contrast::meetsNonText(Contrast::ratio(Color::fromHex('#959595'), $white)));
        // Brand blue is documented as large-text only on white.
        $brand = Contrast::ratio(Color::fromHex('#1c76f9'), $white);
        self::assertFalse(Contrast::meetsAaText($brand));
        self::assertTrue(Contrast::meetsAaText($brand, true));
        self::assertTrue(Contrast::meetsNonText($brand));
    }

    public function testTranslucentForegroundIsCompositedOverTheBackgroundFirst(): void
    {
        $white = Color::fromHex('#ffffff');
        $half = Color::fromHex('#00000080');
        // 50 % black on white paints #7f7f7f, not black.
        self::assertEqualsWithDelta(4.0041, Contrast::ratio($half, $white), 0.0001);
        self::assertEqualsWithDelta(Contrast::ratio(Color::fromHex('#7f7f7f'), $white), Contrast::ratio($half, $white), 1e-12);
        // The same translucent colour has a different contrast on a different background.
        self::assertNotEqualsWithDelta(Contrast::ratio($half, $white), Contrast::ratio($half, Color::fromHex('#444444')), 0.5);
        // Fully transparent text is invisible.
        self::assertEqualsWithDelta(1.0, Contrast::ratio(Color::fromHex('#00000000'), $white), 1e-12);
    }

    public function testTranslucentBackgroundIsRefused(): void
    {
        $this->expectException(InvalidTokenException::class);
        Contrast::ratio(Color::fromHex('#000'), Color::fromHex('#ffffff80'));
    }
}
