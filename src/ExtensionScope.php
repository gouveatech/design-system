<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem;

/**
 * Who is extending the system. An application owns its whole build and may restyle any token. A tenant is
 * an untrusted-by-default customer identity and may only restyle colour roles, font families and radii:
 * never layout, stacking order, focus-ring geometry or the raw primitive palette.
 */
enum ExtensionScope: string
{
    case Application = 'application';
    case Tenant = 'tenant';

    public function allows(TokenDefinition $definition): bool
    {
        if ($this === self::Application) {
            return true;
        }
        if ($definition->layer !== TokenLayer::Semantic) {
            return false;
        }

        return in_array($definition->group, ['color', 'font-family', 'radius'], true);
    }
}
