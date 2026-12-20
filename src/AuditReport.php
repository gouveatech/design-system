<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem;

final class AuditReport
{
    public const SCOPE_NOTICE = 'These checks cover token-level colour contrast only. Passing them does not make an interface accessible: '
        . 'keyboard operation, semantics, names, focus order, target size, motion, zoom and content still need their own review.';

    /** @param list<ContrastCheck> $checks */
    public function __construct(
        public readonly Mode $mode,
        public readonly array $checks,
    ) {
    }

    /** Exempt checks (disabled controls) are reported but never fail the audit. */
    public function passes(): bool
    {
        return $this->failures() === [];
    }

    /** @return list<ContrastCheck> */
    public function failures(): array
    {
        return array_values(array_filter($this->checks, static fn (ContrastCheck $c): bool => !$c->passed && !$c->exempt));
    }

    /** @return array{mode: string, passes: bool, notice: string, checks: list<array<string, string|float|bool>>} */
    public function toArray(): array
    {
        return [
            'mode' => $this->mode->value,
            'passes' => $this->passes(),
            'notice' => self::SCOPE_NOTICE,
            'checks' => array_map(static fn (ContrastCheck $c): array => $c->toArray(), $this->checks),
        ];
    }
}
