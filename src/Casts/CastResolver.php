<?php

declare(strict_types=1);

namespace LaravelUtils\StaticDataObject\Casts;

use BackedEnum;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use LaravelUtils\StaticDataObject\Exceptions\InvalidCastException;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionProperty;

final class CastResolver
{
    /**
     * Build the cast rule of one public property, or null when the property keeps
     * the raw JSON value.
     *
     * @param  array<string, mixed>  $casts
     */
    public static function resolve(ReflectionProperty $property, array $casts): ?CastRule
    {
        $declared = $property->getType();
        $nullable = ! $declared instanceof ReflectionNamedType || $declared->allowsNull();

        if (array_key_exists($property->getName(), $casts)) {
            return self::fromDeclaration($casts[$property->getName()], $property->getName(), $nullable);
        }

        if (! $declared instanceof ReflectionNamedType) {
            return null;
        }

        return self::fromType($declared->getName(), $nullable);
    }

    private static function fromDeclaration(mixed $cast, string $field, bool $nullable): CastRule
    {
        if (! is_string($cast)) {
            throw new InvalidCastException(sprintf(
                'The cast declared for field [%s] must be a string.',
                $field,
            ));
        }

        $type = CastType::fromAlias($cast);

        if ($type !== null) {
            return new CastRule($type, self::classFor($type), $nullable);
        }

        if (enum_exists($cast)) {
            if (! is_a($cast, BackedEnum::class, true)) {
                throw new InvalidCastException(sprintf(
                    'The cast [%s] declared for field [%s] must be a backed enum.',
                    $cast,
                    $field,
                ));
            }

            return new CastRule(CastType::Enum, $cast, $nullable);
        }

        if (self::isDateClass($cast)) {
            return new CastRule(CastType::Date, $cast, $nullable);
        }

        throw new InvalidCastException(sprintf(
            'The cast [%s] declared for field [%s] is not supported.',
            $cast,
            $field,
        ));
    }

    private static function fromType(string $name, bool $nullable): ?CastRule
    {
        $type = CastType::fromAlias($name);

        if ($type !== null) {
            return new CastRule($type, self::classFor($type), $nullable);
        }

        if (self::isDateClass($name)) {
            return new CastRule(CastType::Date, $name, $nullable);
        }

        if (is_a($name, BackedEnum::class, true)) {
            return new CastRule(CastType::Enum, $name, $nullable);
        }

        return null;
    }

    private static function classFor(CastType $type): ?string
    {
        return $type === CastType::Date ? CarbonImmutable::class : null;
    }

    private static function isDateClass(string $class): bool
    {
        return is_a($class, DateTimeInterface::class, true)
            && (new ReflectionClass($class))->isInstantiable();
    }
}
