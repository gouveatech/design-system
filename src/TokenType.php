<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem;

/** The closed set of value grammars a token can have. There is no free-form type. */
enum TokenType: string
{
    case Color = 'color';
    case Length = 'length';
    case Number = 'number';
    case Integer = 'integer';
    case Duration = 'duration';
    case FontWeight = 'font-weight';
    case FontFamily = 'font-family';
    case Shadow = 'shadow';
}
