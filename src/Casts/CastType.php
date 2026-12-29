<?php

declare(strict_types=1);

namespace LaravelUtils\StaticDataObject\Casts;

enum CastType: string
{
    case Boolean = 'boolean';

    case Integer = 'integer';

    case Float = 'float';

    case String = 'string';

    case Date = 'date';

    case Enum = 'enum';

    /**
     * Resolve a cast name or a declared property type to its target type.
     */
    public static function fromAlias(string $name): ?self
    {
        return match (strtolower($name)) {
            'bool', 'boolean' => self::Boolean,
            'int', 'integer' => self::Integer,
            'float', 'double' => self::Float,
            'string' => self::String,
            'date', 'datetime', 'immutable_date', 'immutable_datetime' => self::Date,
            default => null,
        };
    }
}
