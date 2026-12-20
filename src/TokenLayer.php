<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem;

/**
 * Primitive tokens name raw design values (a blue, a length). Semantic tokens name a role (an action
 * background, a page gutter) and normally reference a primitive. Components consume semantic tokens only.
 */
enum TokenLayer: string
{
    case Primitive = 'primitive';
    case Semantic = 'semantic';
}
