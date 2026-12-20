<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem;

/** One entry of the token contract: name, grammar, layer and the canonical default value(s). */
final class TokenDefinition
{
    public function __construct(
        public readonly string $name,
        public readonly TokenType $type,
        public readonly TokenLayer $layer,
        public readonly string $group,
        public readonly string $light,
        public readonly ?string $dark = null,
    ) {
    }

    /** A themed token has a distinct dark default; every other token is mode-independent. */
    public function isThemed(): bool
    {
        return $this->dark !== null;
    }

    public function defaultFor(Mode $mode): string
    {
        return $mode === Mode::Dark && $this->dark !== null ? $this->dark : $this->light;
    }
}
