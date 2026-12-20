<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem\Tests\Unit;

use DOMDocument;
use DOMElement;
use DOMXPath;
use GouveaTech\DesignSystem\Tests\Fixture\CssParser;
use GouveaTech\DesignSystem\Tests\Fixture\Dom;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Checks the real demo pages against the real generated CSS: structure, strict-CSP hygiene and class coverage. */
final class HtmlIntegrationTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';

    /** @return array<string, array{string}> */
    public static function pages(): array
    {
        $pages = [];
        foreach (['light', 'dark', 'auto', 'tenant-light', 'tenant-dark'] as $slug) {
            $pages[$slug] = [$slug];
        }

        return $pages;
    }

    private static function load(string $slug): DOMDocument
    {
        $path = self::ROOT . '/examples/demo/' . $slug . '.html';
        self::assertFileExists($path);
        $html = (string) file_get_contents($path);
        self::assertStringStartsWith("<!doctype html>\n", $html);
        return Dom::parse($html);
    }

    #[DataProvider('pages')]
    public function testStrictCspHygieneHasNoInlineScriptStyleOrHandlers(string $slug): void
    {
        $document = self::load($slug);
        $xpath = new DOMXPath($document);
        self::assertSame(0, count(Dom::nodes($xpath, '//script')));
        self::assertSame(0, count(Dom::nodes($xpath, '//style')));
        self::assertSame(0, count(Dom::nodes($xpath, '//*[@style]')));
        self::assertSame(0, count(Dom::nodes($xpath, '//iframe|//object|//embed|//base')));
        foreach (Dom::nodes($xpath, '//@*') as $attribute) {
            self::assertStringStartsNotWith('on', strtolower($attribute->nodeName), 'event handler attribute ' . $attribute->nodeName);
            self::assertStringNotContainsStringIgnoringCase('javascript:', $attribute->nodeValue ?? '');
        }
        $csp = Dom::firstValue($xpath, '//meta[@http-equiv="Content-Security-Policy"]/@content');
        self::assertStringContainsString("default-src 'none'", $csp);
        self::assertStringContainsString("style-src 'self'", $csp);
        self::assertStringNotContainsString('unsafe-inline', $csp);
        self::assertStringNotContainsString('unsafe-eval', $csp);
        self::assertStringNotContainsString('script-src', $csp, 'there are no scripts to allow');
    }

    #[DataProvider('pages')]
    public function testDocumentStructureAndLandmarks(string $slug): void
    {
        $document = self::load($slug);
        $xpath = new DOMXPath($document);
        $root = $document->documentElement;
        self::assertInstanceOf(DOMElement::class, $root);
        self::assertSame('en', $root->getAttribute('lang'));
        self::assertNotSame('', trim(Dom::firstText($xpath, '//title')));
        self::assertStringContainsString('width=device-width', Dom::firstValue($xpath, '//meta[@name="viewport"]/@content'));
        self::assertCount(1, Dom::nodes($xpath, '//h1'));
        self::assertCount(1, Dom::nodes($xpath, '//main'));
        self::assertCount(1, Dom::nodes($xpath, '//header'));
        self::assertCount(1, Dom::nodes($xpath, '//footer'));
        foreach (Dom::elements($xpath, '//nav') as $nav) {
            self::assertNotSame('', $nav->getAttribute('aria-label'));
        }
        $skips = Dom::elements($xpath, '//a[contains(concat(" ", normalize-space(@class), " "), " gt-skip-link ")]');
        self::assertCount(1, $skips);
        self::assertSame('#main', $skips[0]->getAttribute('href'));
        self::assertSame(1, count(Dom::nodes($xpath, '//*[@id="main"]')));

        $previous = 0;
        foreach (Dom::nodes($xpath, '//h1|//h2|//h3|//h4|//h5|//h6') as $heading) {
            $level = (int) substr($heading->nodeName, 1);
            self::assertLessThanOrEqual($previous + 1, $level, 'heading levels must not skip downward');
            $previous = $level;
        }
        $theme = $root->getAttribute('data-gt-theme');
        self::assertContains($theme, $slug === 'auto' ? [''] : ['light', 'dark']);
        if (str_starts_with($slug, 'tenant-')) {
            self::assertSame('acme-labs', $root->getAttribute('data-gt-tenant'));
        } else {
            self::assertFalse($root->hasAttribute('data-gt-tenant'));
        }
    }

    #[DataProvider('pages')]
    public function testIdsLabelsAndAccessibleNamesResolve(string $slug): void
    {
        $document = self::load($slug);
        $xpath = new DOMXPath($document);
        $ids = [];
        foreach (Dom::elements($xpath, '//*[@id]') as $element) {
            $id = $element->getAttribute('id');
            self::assertArrayNotHasKey($id, $ids, 'duplicate id ' . $id);
            $ids[$id] = true;
        }
        foreach (Dom::nodes($xpath, '//@for|//@aria-labelledby|//@aria-describedby') as $reference) {
            foreach (preg_split('/\s+/', trim((string) $reference->nodeValue)) ?: [] as $target) {
                self::assertArrayHasKey($target, $ids, $reference->nodeName . '=' . $target);
            }
        }
        foreach (Dom::elements($xpath, '//input[not(@type="hidden") and not(@type="submit")]|//select|//textarea') as $control) {
            self::assertCount(1, Dom::nodes($xpath, '//label[@for="' . $control->getAttribute('id') . '"]'), 'control without a label');
        }
        foreach (Dom::nodes($xpath, '//button|//a[@href]') as $interactive) {
            self::assertNotSame('', trim($interactive->textContent), 'interactive element without a name');
        }
        foreach (Dom::elements($xpath, '//*[@role="img"]') as $image) {
            self::assertNotSame('', $image->getAttribute('aria-label'));
        }
        foreach (Dom::nodes($xpath, '//table') as $table) {
            self::assertGreaterThan(0, count(Dom::nodes($xpath, './/caption', $table)));
            self::assertGreaterThan(0, count(Dom::nodes($xpath, './/th[@scope]', $table)));
        }
        foreach (Dom::elements($xpath, '//*[@tabindex]') as $focusable) {
            self::assertSame('0', $focusable->getAttribute('tabindex'), 'positive tabindex breaks focus order');
            self::assertNotSame('', $focusable->getAttribute('aria-labelledby') . $focusable->getAttribute('aria-label'));
        }
    }

    #[DataProvider('pages')]
    public function testStylesheetLinksPointAtRealFilesWithMatchingIntegrity(string $slug): void
    {
        $document = self::load($slug);
        $xpath = new DOMXPath($document);
        $links = Dom::elements($xpath, '//link[@rel="stylesheet"]');
        self::assertGreaterThanOrEqual(2, count($links));
        $hrefs = [];
        foreach ($links as $link) {
            $href = $link->getAttribute('href');
            $hrefs[] = $href;
            $path = self::ROOT . '/examples/demo/' . $href;
            self::assertFileExists($path, $href);
            $bytes = (string) file_get_contents($path);
            self::assertSame('sha384-' . base64_encode(hash('sha384', $bytes, true)), $link->getAttribute('integrity'), $href);
            self::assertSame('anonymous', $link->getAttribute('crossorigin'));
        }
        self::assertContains('../../dist/gouveatech-design-system.css', $hrefs);
        self::assertSame(str_starts_with($slug, 'tenant-'), in_array('tenant-acme-labs.css', $hrefs, true));
    }

    #[DataProvider('pages')]
    public function testEveryClassUsedByThePageIsDefinedByTheShippedCss(string $slug): void
    {
        $css = '';
        foreach (['/dist/gouveatech-design-system.css', '/examples/demo/demo.css'] as $file) {
            $css .= (string) file_get_contents(self::ROOT . $file) . "\n";
        }
        preg_match_all('/\.((?:gt|demo)-[a-z0-9_-]+)/', $css, $defined);
        $defined = array_flip($defined[1]);

        $xpath = new DOMXPath(self::load($slug));
        foreach (Dom::nodes($xpath, '//@class') as $attribute) {
            foreach (preg_split('/\s+/', trim((string) $attribute->nodeValue)) ?: [] as $class) {
                self::assertMatchesRegularExpression('/\A(?:gt|demo)-/', $class, 'unprefixed class ' . $class);
                self::assertArrayHasKey($class, $defined, $class . ' is used but not defined in the CSS');
            }
        }
    }

    public function testShippedCssFilesParseAndOnlyReadDeclaredTokens(): void
    {
        $tokens = [];
        foreach (CssParser::parse((string) file_get_contents(self::ROOT . '/dist/gouveatech-design-system.css')) as $rule) {
            foreach ($rule['declarations'] as [$property]) {
                if (str_starts_with($property, '--')) {
                    $tokens[$property] = true;
                }
            }
        }
        foreach (['/dist/gouveatech-design-system.css', '/examples/demo/demo.css', '/examples/demo/tenant-acme-labs.css'] as $file) {
            $css = (string) file_get_contents(self::ROOT . $file);
            CssParser::parse($css);
            preg_match_all('/var\((--[a-z0-9-]+)\)/', $css, $used);
            foreach (array_unique($used[1]) as $name) {
                self::assertArrayHasKey($name, $tokens, $file . ' reads undeclared ' . $name);
            }
        }
    }
}
