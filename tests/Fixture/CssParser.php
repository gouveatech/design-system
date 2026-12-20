<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem\Tests\Fixture;

use RuntimeException;

/**
 * A deliberately small CSS structure reader for tests: strips comments, tracks nested blocks, and returns
 * every style rule with its at-rule context and declarations. It throws on unbalanced braces, so a
 * successful parse is itself evidence that nothing escaped a declaration.
 */
final class CssParser
{
    /**
     * @return list<array{context: list<string>, selector: string, declarations: list<array{0: string, 1: string}>}>
     */
    public static function parse(string $css): array
    {
        $css = preg_replace('~/\*.*?\*/~s', '', $css) ?? '';
        $rules = [];
        /** @var list<string> $preludes */
        $preludes = [];
        /** @var list<list<array{0: string, 1: string}>> $declarations */
        $declarations = [];
        $buffer = '';
        $length = strlen($css);
        for ($i = 0; $i < $length; ++$i) {
            $char = $css[$i];
            if ($char === '{') {
                $preludes[] = trim($buffer);
                $declarations[] = [];
                $buffer = '';
            } elseif ($char === ';') {
                if ($preludes !== []) {
                    $declarations[count($declarations) - 1][] = self::declaration($buffer);
                }
                $buffer = '';
            } elseif ($char === '}') {
                if ($preludes === []) {
                    throw new RuntimeException('Unbalanced closing brace.');
                }
                if (trim($buffer) !== '') {
                    $declarations[count($declarations) - 1][] = self::declaration($buffer);
                }
                $buffer = '';
                $prelude = (string) array_pop($preludes);
                $own = (array) array_pop($declarations);
                if (!str_starts_with($prelude, '@')) {
                    /** @var list<array{0: string, 1: string}> $own */
                    $rules[] = [
                        'context' => $preludes,
                        'selector' => (string) preg_replace('/\s+/', ' ', $prelude),
                        'declarations' => $own,
                    ];
                }
            } else {
                $buffer .= $char;
            }
        }
        if ($preludes !== [] || trim($buffer) !== '') {
            throw new RuntimeException('Unbalanced opening brace or trailing text.');
        }

        return $rules;
    }

    /** @return array{0: string, 1: string} */
    private static function declaration(string $text): array
    {
        $position = strpos($text, ':');
        if ($position === false) {
            throw new RuntimeException('Declaration without a colon: ' . trim($text));
        }

        return [trim(substr($text, 0, $position)), trim(substr($text, $position + 1))];
    }
}
