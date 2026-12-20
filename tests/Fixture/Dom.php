<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem\Tests\Fixture;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/** Typed access to DOM queries so tests never handle `DOMNodeList|false` or namespace nodes. */
final class Dom
{
    private function __construct()
    {
    }

    public static function parse(string $html): DOMDocument
    {
        $document = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML($html, LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $document;
    }

    /** @return list<DOMNode> */
    public static function nodes(DOMXPath $xpath, string $expression, ?DOMNode $context = null): array
    {
        $result = $xpath->query($expression, $context);
        $nodes = [];
        if ($result === false) {
            return $nodes;
        }
        foreach ($result as $node) {
            if ($node instanceof DOMNode) {
                $nodes[] = $node;
            }
        }

        return $nodes;
    }

    /** @return list<DOMElement> */
    public static function elements(DOMXPath $xpath, string $expression, ?DOMNode $context = null): array
    {
        return array_values(array_filter(self::nodes($xpath, $expression, $context), static fn (DOMNode $n): bool => $n instanceof DOMElement));
    }

    public static function firstValue(DOMXPath $xpath, string $expression): string
    {
        $nodes = self::nodes($xpath, $expression);

        return $nodes === [] ? '' : (string) $nodes[0]->nodeValue;
    }

    public static function firstText(DOMXPath $xpath, string $expression): string
    {
        $nodes = self::nodes($xpath, $expression);

        return $nodes === [] ? '' : (string) $nodes[0]->textContent;
    }
}
