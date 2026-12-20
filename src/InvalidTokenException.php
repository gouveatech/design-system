<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem;

use InvalidArgumentException;

/** Thrown when a token name, token value, colour or theme input violates its contract. */
final class InvalidTokenException extends InvalidArgumentException
{
}
