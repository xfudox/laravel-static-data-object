<?php

declare(strict_types=1);

namespace LaravelUtils\StaticDataObject\Casts;

use BackedEnum;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Exception;
use LaravelUtils\StaticDataObject\Exceptions\InvalidCastException;
use ValueError;

final class ValueCaster
{
    public static function cast(
        mixed $value,
        CastRule $rule,
        string $field,
        int $index,
        string $path,
    ): mixed {
        if ($value === null) {
            if ($rule->nullable) {
                return null;
            }

            throw self::invalid($value, $rule, $field, $index, $path);
        }

        return match ($rule->type) {
            CastType::Boolean => self::toBoolean($value, $rule, $field, $index, $path),
            CastType::Integer => is_int($value)
                ? $value
                : throw self::invalid($value, $rule, $field, $index, $path),
            CastType::Float => is_int($value) || is_float($value)
                ? (float) $value
                : throw self::invalid($value, $rule, $field, $index, $path),
            CastType::String => is_string($value)
                ? $value
                : throw self::invalid($value, $rule, $field, $index, $path),
            CastType::Date => self::toDate($value, $rule, $field, $index, $path),
            CastType::Enum => self::toEnum($value, $rule, $field, $index, $path),
        };
    }

    private static function toBoolean(mixed $value, CastRule $rule, string $field, int $index, string $path): bool
    {
        return match (true) {
            $value === true, $value === 1, $value === '1' => true,
            $value === false, $value === 0, $value === '0' => false,
            default => throw self::invalid($value, $rule, $field, $index, $path),
        };
    }

    private static function toDate(
        mixed $value,
        CastRule $rule,
        string $field,
        int $index,
        string $path,
    ): DateTimeInterface {
        if (! is_string($value)) {
            throw self::invalid($value, $rule, $field, $index, $path);
        }

        /** @var class-string<DateTimeInterface> $class */
        $class = $rule->class ?? CarbonImmutable::class;

        try {
            return new $class($value);
        } catch (Exception $exception) {
            throw self::invalid(
                $value,
                $rule,
                $field,
                $index,
                $path,
                $exception->getMessage(),
                $exception,
            );
        }
    }

    private static function toEnum(mixed $value, CastRule $rule, string $field, int $index, string $path): BackedEnum
    {
        /** @var class-string<BackedEnum>|null $class */
        $class = $rule->class;

        if ($class === null || (! is_int($value) && ! is_string($value))) {
            throw self::invalid($value, $rule, $field, $index, $path);
        }

        try {
            return $class::from($value);
        } catch (ValueError) {
            throw self::invalid($value, $rule, $field, $index, $path);
        }
    }

    private static function invalid(
        mixed $value,
        CastRule $rule,
        string $field,
        int $index,
        string $path,
        ?string $reason = null,
        ?Exception $previous = null,
    ): InvalidCastException {
        return new InvalidCastException(sprintf(
            'The value of type [%s] for field [%s] in entry %d of [%s] cannot be cast to [%s].%s',
            get_debug_type($value),
            $field,
            $index,
            $path,
            $rule->target(),
            $reason === null ? '' : ' '.$reason,
        ), 0, $previous);
    }
}
