<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem;

/** Generated CSS plus the integrity data needed to version, cache and pin it. Immutable. */
final class Stylesheet
{
    public function __construct(public readonly string $css)
    {
    }

    public function sha256(): string
    {
        return hash('sha256', $this->css);
    }

    /** Subresource Integrity value (sha384 is the algorithm browsers prefer). */
    public function integrity(): string
    {
        return 'sha384-' . base64_encode(hash('sha384', $this->css, true));
    }

    /**
     * A strict-CSP-compatible tag: an external stylesheet with integrity and no inline style. The href is
     * limited to a conservative URL alphabet so it can never break out of the attribute.
     */
    public function linkTag(string $href): string
    {
        if (preg_match('~\A[A-Za-z0-9._/\-]+(?:\?[A-Za-z0-9._=\-]+)?\z~D', $href) !== 1) {
            throw new InvalidTokenException('The stylesheet href contains characters that are not allowed.');
        }

        return '<link rel="stylesheet" href="' . $href . '" integrity="' . $this->integrity() . '" crossorigin="anonymous">';
    }
}
