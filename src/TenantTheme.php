<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem;

/**
 * A tenant's visual identity: a validated tenant id plus colour, font-family and radius overrides on top
 * of a base ThemeSet. The tenant only ever contributes its own differences, and they are only ever
 * rendered under [data-gt-tenant="<id>"], so one tenant cannot affect another or the base system.
 */
final class TenantTheme
{
    public const ID_PATTERN = '/\A[a-z0-9](?:[a-z0-9-]{0,30}[a-z0-9])?\z/D';

    private function __construct(
        public readonly string $id,
        public readonly ThemeSet $base,
        public readonly ThemeSet $themes,
    ) {
    }

    /**
     * @param array<string, string> $shared overrides for both modes
     * @param array<string, string> $light overrides for the light mode only
     * @param array<string, string> $dark overrides for the dark mode only
     * @param bool $requireAccessible refuse the tenant if either mode fails the contrast audit
     */
    public static function create(
        string $id,
        ?ThemeSet $base = null,
        array $shared = [],
        array $light = [],
        array $dark = [],
        bool $requireAccessible = true,
    ): self {
        if (preg_match(self::ID_PATTERN, $id) !== 1) {
            throw new InvalidTokenException('A tenant id must be 1-32 characters of a-z, 0-9 and inner hyphens.');
        }
        $base ??= ThemeSet::defaults();
        $themes = $base->extend($shared, $light, $dark, ExtensionScope::Tenant);
        if ($requireAccessible) {
            foreach ([Mode::Light, Mode::Dark] as $mode) {
                $report = AccessibilityAudit::run($themes->theme($mode));
                if (!$report->passes()) {
                    throw new InvalidTokenException(
                        'The tenant theme fails the ' . $mode->value . ' contrast audit: '
                        . implode(', ', array_map(static fn (ContrastCheck $check): string => $check->id, $report->failures())),
                    );
                }
            }
        }

        return new self($id, $base, $themes);
    }

    /** @return array<string, string> only the tokens this tenant changes for the mode, in registry order */
    public function differences(Mode $mode): array
    {
        $base = $this->base->theme($mode)->values();
        $diff = [];
        foreach ($this->themes->theme($mode)->values() as $name => $value) {
            if ($base[$name] !== $value) {
                $diff[$name] = $value;
            }
        }

        return $diff;
    }
}
