<?php

declare(strict_types=1);

namespace LaravelUtils\StaticDataObject\Tests\Fixtures;

use LaravelUtils\StaticDataObject\StaticDataObject;

final class TestStaticDataObject extends StaticDataObject
{
    protected static string $dataFile = 'items.json';

    protected static string $primaryKey = 'id';

    public string $id;

    public string $code;

    public string $name;

    public static function useDataFile(string $dataFile): void
    {
        self::$dataFile = $dataFile;
    }

    public static function usePrimaryKey(string $primaryKey): void
    {
        self::$primaryKey = $primaryKey;
    }

    public static function path(): string
    {
        return self::resolvePath();
    }
}
