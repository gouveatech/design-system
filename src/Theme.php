<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem;

/**
 * An immutable, fully populated set of token values for one mode. Every extension returns a new Theme;
 * nothing is shared or mutated, so one theme (or tenant) can never leak into another.
 */
final class Theme
{
    private const MAX_REFERENCE_DEPTH = 8;

    /** @param array<string, string> $values canonical value per token, in registry order */
    private function __construct(
        public readonly Mode $mode,
        private readonly array $values,
    ) {
    }

    public static function defaults(Mode $mode): self
    {
        $values = [];
        foreach (TokenRegistry::all() as $name => $definition) {
            $values[$name] = $definition->defaultFor($mode);
        }

        return new self($mode, $values);
    }

    /**
     * @param array<string, string> $overrides token name => value (literal or var(--gt-token) reference)
     */
    public function with(array $overrides, ExtensionScope $scope): self
    {
        $values = $this->values;
        foreach ($overrides as $name => $value) {
            $name = (string) $name;
            TokenValidator::assertName($name);
            if (!TokenRegistry::has($name)) {
                throw new InvalidTokenException('Unknown design token.');
            }
            $definition = TokenRegistry::get($name);
            if (!$scope->allows($definition)) {
                throw new InvalidTokenException('This token cannot be overridden in the ' . $scope->value . ' scope.');
            }
            $values[$name] = $this->canonicalOverride($definition, $value);
        }
        $theme = new self($this->mode, $values);
        foreach (array_keys($overrides) as $name) {
            $theme->resolve((string) $name);
        }

        return $theme;
    }

    /** @return array<string, string> */
    public function values(): array
    {
        return $this->values;
    }

    /** The stored value: a literal, or a var(--gt-token) reference. */
    public function value(string $name): string
    {
        return $this->values[$name] ?? throw new InvalidTokenException('Unknown design token.');
    }

    /** The literal value after following references. */
    public function resolve(string $name): string
    {
        $value = $this->value($name);
        for ($depth = 0; TokenValidator::isReference($value); ++$depth) {
            if ($depth >= self::MAX_REFERENCE_DEPTH) {
                throw new InvalidTokenException('Token references are cyclic or too deep.');
            }
            $value = $this->value(TokenValidator::referencedName($value));
        }

        return $value;
    }

    public function color(string $name): Color
    {
        if (TokenRegistry::get($name)->type !== TokenType::Color) {
            throw new InvalidTokenException('The token is not a colour.');
        }

        return Color::fromHex($this->resolve($name));
    }

    private function canonicalOverride(TokenDefinition $definition, mixed $value): string
    {
        if (!is_string($value)) {
            throw new InvalidTokenException('A token value must be a string.');
        }
        if (!TokenValidator::isReference($value)) {
            return TokenValidator::canonical($definition->type, $value);
        }
        $target = TokenValidator::referencedName($value);
        if ($target === $definition->name || !TokenRegistry::has($target)
            || TokenRegistry::get($target)->type !== $definition->type
        ) {
            throw new InvalidTokenException('A token reference must name a different token of the same type.');
        }

        return $value;
    }
}
