# Examples

This guide shows how to use the Static Data Object package: data files, configuration, casts, primary keys, errors, caching, and more than one data set. See the [README](../README.md) for the short version.

## Data files and configuration

Each data class points to one JSON file through `$dataFile`. The path is relative to the configured data directory.

The package reads the directory from `config('static-data-object.path')`. The default is `base_path('static-data')`. Set the `STATIC_DATA_OBJECT_PATH` environment variable, or publish the config file and edit `path`:

```bash
php artisan vendor:publish --tag=static-data-object-config
```

```php
// config/static-data-object.php

return [
    'path' => env('STATIC_DATA_OBJECT_PATH', base_path('static-data')),
];
```

A relative path resolves against `base_path()`. An absolute path is used as it is.

The file must contain a JSON list of objects:

```text
static-data/
└── geo/
    └── countries.json
```

```json
[
  { "id": "it", "name": "Italy", "population": 58989000, "isMember": true },
  { "id": "fr", "name": "France", "population": 68170000, "isMember": true },
  { "id": "ch", "name": "Switzerland", "population": 8960000, "isMember": false }
]
```

Each entry must contain the primary key field. The default field name is `id`. Its value must be a string or an integer. The file can be empty (`[]`); then `all()` returns an empty list and `get()` returns `null`.

## Basic usage

```php
use LaravelUtils\StaticDataObject\StaticDataObject;

final class Country extends StaticDataObject
{
    protected static string $dataFile = 'geo/countries.json';

    public string $id;

    public string $name;

    public int $population;

    public bool $isMember;
}
```

Read one entry with `get()`:

```php
$italy = Country::get('it');

$italy->name;       // "Italy"
$italy->population; // 58989000 (int)

Country::get('de'); // null
```

Read all entries with `all()`:

```php
foreach (Country::all() as $country) {
    echo $country->name;
}
```

`all()` returns a list in file order. Each call returns the same objects from the cache.

Extra fields in the JSON file that are not public properties on the class are ignored.

## Casting

The declared type of each public property is the cast rule. The package converts the JSON value to that type when it loads the file.

| Property type | Result |
| :--- | :--- |
| `bool` | `true`, `false`, `0`, `1`, `"0"` or `"1"` |
| `int` | a JSON integer |
| `float` | a JSON number, integer or float |
| `string` | a JSON string |
| `Carbon\CarbonImmutable`, `Carbon\Carbon`, `DateTimeImmutable`, `DateTime` | a date object, built with the declared class |
| a backed enum class | the matching enum case |
| any other type, or no declared type | the raw JSON value |

A cast is strict on JSON types. A JSON string such as `"42"` is not accepted for an `int` property. A JSON float such as `1.5` is not accepted for an `int` property. An `int` number is accepted for a `float` property and becomes a float.

A `null` value is accepted only when the property allows `null` (for example `?string`). For any other property, a `null` value causes an invalid cast error.

The primary key field is not cast. It keeps the raw JSON value.

### Dates

Use a date class as the property type:

```php
use Carbon\CarbonImmutable;

final class Country extends StaticDataObject
{
    protected static string $dataFile = 'geo/countries.json';

    public string $id;

    public string $name;

    public ?CarbonImmutable $joinedAt;
}
```

```json
[
  { "id": "it", "name": "Italy", "joinedAt": "1957-03-25" }
]
```

`joinedAt` is a `CarbonImmutable` instance. A date-only string gives midnight. `null` is allowed because the type is nullable. `Carbon\Carbon`, `DateTimeImmutable`, and `DateTime` work the same way and create an object of the declared class.

### Enums

Use a backed enum class as the property type:

```php
enum CountryRegion: string
{
    case Europe = 'EU';
    case Asia = 'AS';
    case Americas = 'AM';
}

final class Country extends StaticDataObject
{
    protected static string $dataFile = 'geo/countries.json';

    public string $id;

    public string $name;

    public CountryRegion $region;
}
```

```json
[
  { "id": "it", "name": "Italy", "region": "EU" }
]
```

`region` is `CountryRegion::Europe`. A value that does not match any case causes an invalid cast error. The enum must be backed. A non-backed enum is not supported.

### The `$casts` list

Add a `$casts` list to a data class when the property type is not enough, for example on a `mixed` property or when you want to change the cast for an untyped field:

```php
final class Country extends StaticDataObject
{
    protected static string $dataFile = 'geo/countries.json';

    protected static array $casts = [
        'active' => 'boolean',
        'region' => CountryRegion::class,
        'joinedAt' => 'date',
    ];

    public string $id;

    public string $name;

    public mixed $active;

    public mixed $region;

    public mixed $joinedAt;
}
```

Cast names:

| Cast name | Result |
| :--- | :--- |
| `boolean`, `bool` | a `bool` |
| `integer`, `int` | an `int` |
| `float`, `double` | a `float` |
| `string` | a `string` |
| `date`, `datetime`, `immutable_date`, `immutable_datetime` | a `CarbonImmutable` date object |
| the class name of a backed enum | the matching enum case |
| the class name of a date class | a date object of that class |

A `$casts` entry replaces the declared type for that field. The primary key field is never cast.

A cast declaration that is not a string, an enum that is not backed, or an unsupported cast name causes an invalid cast error when the data loads.

## Custom primary key

The primary key defaults to `id`. Set `$primaryKey` to use another field:

```php
final class Country extends StaticDataObject
{
    protected static string $dataFile = 'geo/countries.json';

    protected static string $primaryKey = 'code';

    public string $code;

    public string $name;
}
```

```json
[
  { "code": "IT", "name": "Italy" },
  { "code": "FR", "name": "France" }
]
```

```php
Country::get('IT'); // Country object for Italy
Country::get('IT')->name; // "Italy"
```

`get()` matches the key as a string. An integer key such as `1` matches `get('1')`.

## Error handling

All package exceptions extend `LaravelUtils\StaticDataObject\Exceptions\StaticDataObjectException`, which extends `RuntimeException`. Catch that class to handle every package error, or catch one specific exception.

Errors occur on the first load, which happens on the first call to `get()` or `all()`.

| Exception | Cause | Example message |
| :--- | :--- | :--- |
| `DataFileNotFoundException` | The data file does not exist. | `Static data file not found at [/app/static-data/geo/countries.json].` |
| `InvalidDataFileException` | The file is not readable. | `Static data file [/app/static-data/geo/countries.json] is not readable.` |
| `InvalidDataFileException` | The file is not valid JSON. | `Static data file [/app/static-data/geo/countries.json] contains invalid JSON: Syntax error` |
| `InvalidDataFileException` | The JSON root is not a list. | `Static data file [/app/static-data/geo/countries.json] must contain a JSON list of objects.` |
| `InvalidDataFileException` | An entry is not a JSON object. | `Entry 1 in [/app/static-data/geo/countries.json] must be an object.` |
| `InvalidDataFileException` | An entry has no primary key field. | `Entry 0 in [/app/static-data/geo/countries.json] is missing the primary key field [id].` |
| `InvalidDataFileException` | A primary key is not a string or an integer. | `The primary key [id] of entry 0 in [/app/static-data/geo/countries.json] must be a string or an integer.` |
| `DuplicatePrimaryKeyException` | Two entries have the same primary key. | `Duplicate primary key [it] in [/app/static-data/geo/countries.json].` |
| `InvalidCastException` | A value cannot be cast to the property type or the declared cast. | `The value of type [string] for field [population] in entry 0 of [/app/static-data/geo/countries.json] cannot be cast to [integer].` |

Entry numbers start at `0` and follow the file order. When loading fails, the class cache stays empty, so the next call tries the load again.

Example:

```php
use LaravelUtils\StaticDataObject\Exceptions\InvalidCastException;

try {
    $countries = Country::all();
} catch (InvalidCastException $exception) {
    report($exception);
}
```

## Caching

The package reads a data file once for each class in the current PHP process. The first call to `get()` or `all()` loads the whole file, creates one object per entry, and keeps the result in a static cache on the class.

After that, `get()` and `all()` return cached objects. They do not read the file again. Changes to the JSON file are not visible until the process starts again.

On a normal web server, this means a new request in a new PHP process loads the new data. On long-running processes, such as Laravel Octane or queue workers, restart the workers after you change a data file.

Each data class has its own cache. The cache is private and has no public reset method.

## Multiple data sets

Use one data class and one JSON file for each data set. A data set can have its own `$dataFile` path and its own `$primaryKey`:

```php
final class Country extends StaticDataObject
{
    protected static string $dataFile = 'geo/countries.json';

    public string $id;

    public string $name;
}

final class City extends StaticDataObject
{
    protected static string $dataFile = 'geo/cities.json';

    protected static string $primaryKey = 'code';

    public string $code;

    public string $name;

    public string $countryId;
}
```

Files can share a directory, as `geo/countries.json` and `geo/cities.json` do here, or use different relative paths. Each class loads, caches, and validates its own file separately. An error in one file does not affect the other classes.

Values that are common across data sets, such as a region enum, can be shared classes in your app. Casts are defined per data class.
