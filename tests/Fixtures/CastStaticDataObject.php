<?php

declare(strict_types=1);

namespace LaravelUtils\StaticDataObject\Tests\Fixtures;

use Carbon\CarbonImmutable;
use LaravelUtils\StaticDataObject\StaticDataObject;

final class CastStaticDataObject extends StaticDataObject
{
    protected static string $dataFile = 'casts.json';

    protected static string $primaryKey = 'id';

    /**
     * @var array<string, mixed>
     */
    protected static array $casts = [];

    public string $id;

    public bool $active;

    public int $count;

    public float $rating;

    public string $code;

    public CarbonImmutable $startsAt;

    public ItemStatus $status;

    public ?int $optional;

    public mixed $untyped;

    /**
     * @var list<string>
     */
    public array $tags;

    public static function useDataFile(string $dataFile): void
    {
        self::$dataFile = $dataFile;
    }

    /**
     * @param  array<string, mixed>  $casts
     */
    public static function useCasts(array $casts): void
    {
        self::$casts = $casts;
    }

    public static function path(): string
    {
        return self::resolvePath();
    }
}
