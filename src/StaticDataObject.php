<?php

declare(strict_types=1);

namespace LaravelUtils\StaticDataObject;

use JsonException;
use LaravelUtils\StaticDataObject\Casts\CastResolver;
use LaravelUtils\StaticDataObject\Casts\CastRule;
use LaravelUtils\StaticDataObject\Casts\ValueCaster;
use LaravelUtils\StaticDataObject\Exceptions\DataFileNotFoundException;
use LaravelUtils\StaticDataObject\Exceptions\DuplicatePrimaryKeyException;
use LaravelUtils\StaticDataObject\Exceptions\InvalidDataFileException;
use ReflectionClass;
use ReflectionObject;
use ReflectionProperty;

abstract class StaticDataObject
{
    /**
     * Path of the data file, relative to the configured directory.
     */
    protected static string $dataFile = '';

    /**
     * Name of the field that identifies each entry.
     */
    protected static string $primaryKey = 'id';

    /**
     * Casts that override the declared property type, keyed by field name.
     *
     * @var array<string, mixed>
     */
    protected static array $casts = [];

    /**
     * Loaded instances, cached per child class.
     *
     * @var array<class-string, array{byKey: array<string, static>, all: list<static>}>
     */
    private static array $cache = [];

    /**
     * @param  array<string, mixed>  $attributes
     */
    final protected function __construct(array $attributes)
    {
        $reflection = new ReflectionObject($this);

        foreach ($attributes as $field => $value) {
            if (! $reflection->hasProperty($field)) {
                continue;
            }

            $property = $reflection->getProperty($field);

            if (! $property->isPublic()) {
                continue;
            }

            $property->setValue($this, $value);
        }
    }

    public static function get(string $id): ?static
    {
        return self::load()['byKey'][$id] ?? null;
    }

    /**
     * @return list<static>
     */
    public static function all(): array
    {
        return self::load()['all'];
    }

    protected static function resolvePath(): string
    {
        if (static::$dataFile === '') {
            throw new InvalidDataFileException(sprintf(
                'Class [%s] must define a static $dataFile value.',
                static::class,
            ));
        }

        $directory = (string) config('static-data-object.path', base_path('static-data'));

        if (! self::isAbsolutePath($directory)) {
            $directory = base_path($directory);
        }

        return rtrim($directory, '/\\').DIRECTORY_SEPARATOR.static::$dataFile;
    }

    /**
     * @return array{byKey: array<string, static>, all: list<static>}
     */
    private static function load(): array
    {
        if (isset(self::$cache[static::class])) {
            return self::$cache[static::class];
        }

        $path = static::resolvePath();
        $entries = self::decode(self::readFile($path), $path);
        $rules = self::castRules();
        $byKey = [];
        $all = [];

        foreach ($entries as $index => $entry) {
            if (! is_array($entry)) {
                throw new InvalidDataFileException(sprintf(
                    'Entry %d in [%s] must be an object.',
                    $index,
                    $path,
                ));
            }

            $keyField = static::$primaryKey;

            if (! array_key_exists($keyField, $entry)) {
                throw new InvalidDataFileException(sprintf(
                    'Entry %d in [%s] is missing the primary key field [%s].',
                    $index,
                    $path,
                    $keyField,
                ));
            }

            $key = $entry[$keyField];

            if (! is_string($key) && ! is_int($key)) {
                throw new InvalidDataFileException(sprintf(
                    'The primary key [%s] of entry %d in [%s] must be a string or an integer.',
                    $keyField,
                    $index,
                    $path,
                ));
            }

            $key = (string) $key;

            if (isset($byKey[$key])) {
                throw new DuplicatePrimaryKeyException(sprintf(
                    'Duplicate primary key [%s] in [%s].',
                    $key,
                    $path,
                ));
            }

            /** @var array<string, mixed> $entry */
            $entry = self::castEntry($entry, $rules, $index, $path);
            $object = new static($entry);
            $byKey[$key] = $object;
            $all[] = $object;
        }

        return self::$cache[static::class] = [
            'byKey' => $byKey,
            'all' => $all,
        ];
    }

    /**
     * @return array<string, CastRule>
     */
    private static function castRules(): array
    {
        $reflection = new ReflectionClass(static::class);
        $rules = [];

        foreach ($reflection->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if ($property->isStatic() || $property->getName() === static::$primaryKey) {
                continue;
            }

            $rule = CastResolver::resolve($property, static::$casts);

            if ($rule !== null) {
                $rules[$property->getName()] = $rule;
            }
        }

        return $rules;
    }

    /**
     * @param  array<string, mixed>  $entry
     * @param  array<string, CastRule>  $rules
     * @return array<string, mixed>
     */
    private static function castEntry(array $entry, array $rules, int $index, string $path): array
    {
        foreach ($rules as $field => $rule) {
            if (! array_key_exists($field, $entry)) {
                continue;
            }

            $entry[$field] = ValueCaster::cast($entry[$field], $rule, $field, $index, $path);
        }

        return $entry;
    }

    private static function readFile(string $path): string
    {
        if (! is_file($path)) {
            throw new DataFileNotFoundException(sprintf(
                'Static data file not found at [%s].',
                $path,
            ));
        }

        if (! is_readable($path)) {
            throw new InvalidDataFileException(sprintf(
                'Static data file [%s] is not readable.',
                $path,
            ));
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new InvalidDataFileException(sprintf(
                'Static data file [%s] could not be read.',
                $path,
            ));
        }

        return $contents;
    }

    /**
     * @return list<mixed>
     */
    private static function decode(string $contents, string $path): array
    {
        try {
            $data = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidDataFileException(sprintf(
                'Static data file [%s] contains invalid JSON: %s',
                $path,
                $exception->getMessage(),
            ), 0, $exception);
        }

        if (! is_array($data) || ! array_is_list($data)) {
            throw new InvalidDataFileException(sprintf(
                'Static data file [%s] must contain a JSON list of objects.',
                $path,
            ));
        }

        return $data;
    }

    private static function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/')
            || str_starts_with($path, '\\')
            || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1;
    }
}
