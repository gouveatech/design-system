<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem;

/** A light and a dark Theme that always travel together. Immutable. */
final class ThemeSet
{
    private function __construct(
        public readonly Theme $light,
        public readonly Theme $dark,
    ) {
    }

    public static function defaults(): self
    {
        return new self(Theme::defaults(Mode::Light), Theme::defaults(Mode::Dark));
    }

    public function theme(Mode $mode): Theme
    {
        return $mode === Mode::Dark ? $this->dark : $this->light;
    }

    /**
     * @param array<string, string> $shared applied to both modes; the only place a mode-independent token may appear
     * @param array<string, string> $light themed tokens for the light mode only
     * @param array<string, string> $dark themed tokens for the dark mode only
     */
    public function extend(array $shared = [], array $light = [], array $dark = [], ExtensionScope $scope = ExtensionScope::Application): self
    {
        foreach ([$light, $dark] as $modeOnly) {
            foreach (array_keys($modeOnly) as $name) {
                $name = (string) $name;
                if (!TokenRegistry::has($name) || !TokenRegistry::get($name)->isThemed()) {
                    throw new InvalidTokenException('Only themed tokens may be overridden for a single mode.');
                }
            }
        }

        return new self(
            $this->light->with($shared, $scope)->with($light, $scope),
            $this->dark->with($shared, $scope)->with($dark, $scope),
        );
    }
}
