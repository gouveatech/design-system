<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem;

/** The outcome of one foreground/background contrast requirement. */
final class ContrastCheck
{
    public function __construct(
        public readonly string $id,
        public readonly string $foreground,
        public readonly string $background,
        public readonly string $kind,
        public readonly float $ratio,
        public readonly float $required,
        public readonly bool $passed,
        public readonly bool $exempt,
        public readonly bool $meetsAaa,
    ) {
    }

    /** @return array<string, string|float|bool> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'foreground' => $this->foreground,
            'background' => $this->background,
            'kind' => $this->kind,
            'ratio' => round($this->ratio, 2),
            'required' => $this->required,
            'passed' => $this->passed,
            'exempt' => $this->exempt,
            'meets_aaa' => $this->meetsAaa,
        ];
    }
}
