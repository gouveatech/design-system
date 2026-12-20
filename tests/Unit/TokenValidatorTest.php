<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem\Tests\Unit;

use GouveaTech\DesignSystem\InvalidTokenException;
use GouveaTech\DesignSystem\TokenType;
use GouveaTech\DesignSystem\TokenValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TokenValidatorTest extends TestCase
{
    /** @return array<string, array{TokenType, string, string}> */
    public static function valid(): array
    {
        return [
            'colour' => [TokenType::Color, '#ABCDEF', '#abcdef'],
            'length zero' => [TokenType::Length, '0', '0'],
            'length zero with unit' => [TokenType::Length, '0px', '0px'],
            'length negative zero' => [TokenType::Length, '-0px', '0px'],
            'length rem' => [TokenType::Length, '1.5rem', '1.5rem'],
            'length trailing zeros trimmed' => [TokenType::Length, '1.5000rem', '1.5rem'],
            'length percent' => [TokenType::Length, '50%', '50%'],
            'length ch' => [TokenType::Length, '68ch', '68ch'],
            'number' => [TokenType::Number, '1.50', '1.5'],
            'integer' => [TokenType::Integer, '1300', '1300'],
            'negative integer' => [TokenType::Integer, '-1', '-1'],
            'duration' => [TokenType::Duration, '120ms', '120ms'],
            'duration seconds' => [TokenType::Duration, '0.2s', '0.2s'],
            'font weight' => [TokenType::FontWeight, '700', '700'],
            'font stack' => [TokenType::FontFamily, "Open Sans, Arial,sans-serif", '"Open Sans", "Arial", sans-serif'],
            'quoted family' => [TokenType::FontFamily, '"Montserrat"', '"Montserrat"'],
            'generic is case-folded' => [TokenType::FontFamily, 'SANS-SERIF', 'sans-serif'],
            'shadow none' => [TokenType::Shadow, 'none', 'none'],
            'shadow one layer' => [TokenType::Shadow, '0 1px  2px 0 #0D1F3C1F', '0 1px 2px 0 #0d1f3c1f'],
            'shadow two layers' => [TokenType::Shadow, '0 1px 2px 0 #000, 0 8px 16px -4px #00000040', '0 1px 2px 0 #000000, 0 8px 16px -4px #00000040'],
        ];
    }

    #[DataProvider('valid')]
    public function testValidValuesAreCanonicalised(TokenType $type, string $input, string $expected): void
    {
        self::assertSame($expected, TokenValidator::canonical($type, $input));
    }

    /** @return array<string, array{TokenType, string}> */
    public static function injectionAndMalformed(): array
    {
        $payloads = [
            'closing brace' => 'red;}body{display:none}',
            'declaration break' => '1px;color:red',
            'url' => 'url(https://evil.example/x.png)',
            'expression' => 'expression(alert(1))',
            'import' => '@import "https://evil.example/x.css"',
            'comment' => '1px/*x*/',
            'style close' => '</style><script>alert(1)</script>',
            'newline' => "1px\ncolor:red",
            'nul' => "1px\0",
            'backslash escape' => '\\31 px',
            'calc' => 'calc(100% - 1px)',
            'var' => 'var(--gt-space-1)',
            'unicode digit' => '١px',
            'exponent' => '1e3px',
            'leading zero' => '01px',
            'too many digits' => '12345px',
            'huge integer' => '9999999',
            'empty' => '',
            'space only' => ' ',
            'important' => '1px !important',
            'attribute break' => '1px"onload="x',
            'long' => str_repeat('1', 600),
        ];
        $cases = [];
        foreach ([TokenType::Color, TokenType::Length, TokenType::Number, TokenType::Integer, TokenType::Duration, TokenType::FontWeight, TokenType::Shadow] as $type) {
            foreach ($payloads as $label => $payload) {
                $cases[$type->value . ': ' . $label] = [$type, $payload];
            }
        }
        $families = [
            'font semicolon' => 'Arial; } body { display:none',
            'font url' => 'url(x)',
            'font quote break' => 'Arial", "x',
            'font single quote' => "O'Reilly",
            'font css keyword' => 'inherit',
            'font initial' => '"Initial"',
            'font empty item' => 'Arial,,sans-serif',
            'font leading digit' => '1Arial',
            'font backslash' => 'Ar\\ial',
            'font newline' => "Arial\nsans-serif",
            'font nine families' => 'a,b,c,d,e,f,g,h,i',
            'font double space' => 'Open  Sans',
            'font unicode' => 'Ünicode',
            'font angle' => 'Arial<b>',
        ];
        foreach ($families as $label => $payload) {
            $cases[$label] = [TokenType::FontFamily, $payload];
        }
        $shadows = [
            'shadow too few parts' => '0 1px 2px #000',
            'shadow too many parts' => '0 1px 2px 0 #000 inset',
            'shadow named colour' => '0 1px 2px 0 red',
            'shadow rgb colour' => '0 1px 2px 0 rgb(0,0,0)',
            'shadow url colour' => '0 1px 2px 0 url(x)',
            'shadow five layers' => implode(',', array_fill(0, 5, '0 1px 2px 0 #000')),
            'shadow semicolon' => '0 1px 2px 0 #000;color:red',
        ];
        foreach ($shadows as $label => $payload) {
            $cases[$label] = [TokenType::Shadow, $payload];
        }

        return $cases;
    }

    #[DataProvider('injectionAndMalformed')]
    public function testInjectionPayloadsAndMalformedValuesAreRefused(TokenType $type, string $value): void
    {
        $this->expectException(InvalidTokenException::class);
        TokenValidator::canonical($type, $value);
    }

    /** @return array<string, array{string}> */
    public static function badNames(): array
    {
        $names = [
            '', '--gt-', '--gt--x', '--gt-x-', '--gt-X', '--gt-a_b', '--gt-a b', '--gt-a;b', '--gt-a:b', '--gt-a}',
            '--gt-é', 'gt-x', '-gt-x', '--x', '--GT-x', '--gt-' . str_repeat('a', 60), "--gt-a\n", '--gt-a/*', 'var(--gt-x)',
        ];

        return array_combine(array_map(static fn (string $n): string => 'name ' . json_encode($n), $names), array_map(static fn (string $n): array => [$n], $names));
    }

    #[DataProvider('badNames')]
    public function testInvalidNamesAreRefused(string $name): void
    {
        $this->expectException(InvalidTokenException::class);
        TokenValidator::assertName($name);
    }

    public function testValidNamesAndReferences(): void
    {
        TokenValidator::assertName('--gt-color-text');
        TokenValidator::assertName('--gt-breakpoint-2xl');
        self::assertTrue(TokenValidator::isReference('var(--gt-color-text)'));
        self::assertSame('--gt-color-text', TokenValidator::referencedName('var(--gt-color-text)'));
        foreach (['var(--other)', 'var(--gt-x, red)', 'var( --gt-x )', 'VAR(--gt-x)', 'var(--gt-x) ', 'calc(var(--gt-x))', 'var(--gt-x);'] as $notReference) {
            self::assertFalse(TokenValidator::isReference($notReference), $notReference);
        }
        $this->expectException(InvalidTokenException::class);
        TokenValidator::referencedName('red');
    }

    public function testSafetyNetRefusesStructuralCharacters(): void
    {
        foreach (['a;b', 'a{b', 'a}b', 'a\\b', 'a/b', "a'b", 'a<b', 'a@b', 'a:b', "a\nb", '', str_repeat('a', 513)] as $css) {
            try {
                TokenValidator::assertSafe($css);
                self::fail('Unsafe text accepted: ' . json_encode($css));
            } catch (InvalidTokenException) {
                $this->addToAssertionCount(1);
            }
        }
        TokenValidator::assertSafe('0 1px 2px 0 #00000040, "Open Sans", var(--gt-x) 50%');
    }
}
