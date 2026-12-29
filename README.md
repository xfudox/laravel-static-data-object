# Static Data Object

Static data object package for Laravel.

## About

This package helps you work with static data: data that is constant or changes so slowly that storing it in the database and maintaining Laravel models is too much work.

Examples of static data:

- Fixed data: real world geographical entities, such as countries and cities.
- Slowly changing data: growing lists of real world people, such as heads of state.

Keeping such data in the database adds storage costs, slower retrieval, migrations, and distribution work across environments. Keeping it in the codebase gives you versioning and distribution instead.

The package goal is to handle static data directly in the codebase, with a way to fetch and filter it that is close to Eloquent models.

## Installation

Install the package with Composer:

```bash
composer require xfudox/laravel-static-data-object
```

Laravel discovers the package service provider automatically.

## Usage

The package registers `LaravelUtils\StaticDataObject\StaticDataObjectServiceProvider` through Laravel package discovery. The provider is available after installation and needs no configuration.

### Data classes

Extend `StaticDataObject` for each data set. Set the data file and the public properties that match the JSON fields:

```php
use LaravelUtils\StaticDataObject\StaticDataObject;

final class Country extends StaticDataObject
{
    protected static string $dataFile = 'geo/countries.json';

    public string $id;

    public string $name;
}
```

Read one entry with `Country::get('it')`, or all entries with `Country::all()`.

### Complete example

Put a JSON data file in the data directory. By default, the directory is `base_path('static-data')`:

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

Define the data class that matches the JSON fields:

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

Then read the data:

```php
$italy = Country::get('it');

$italy->name; // "Italy"

Country::get('de'); // null

$countries = Country::all(); // list of Country objects, in file order
```

Change the data directory with the `STATIC_DATA_OBJECT_PATH` environment variable. You can also publish the config file and edit `path`:

```bash
php artisan vendor:publish --tag=static-data-object-config
```

For the full guide, with every cast, custom primary keys, error handling, caching, and multiple data sets, see [docs/EXAMPLES.md](docs/EXAMPLES.md).

### Casting

The declared type of each public property is the cast rule. The package converts the JSON value to that type when it loads the file:

```php
use Carbon\CarbonImmutable;

final class Country extends StaticDataObject
{
    protected static string $dataFile = 'geo/countries.json';

    public string $id;

    public string $name;

    public bool $isMember;

    public int $population;

    public ?CarbonImmutable $joinedAt;

    public CountryRegion $region;
}
```

Supported types:

| Property type | Result |
| :--- | :--- |
| `bool` | `true`, `false`, `0`, `1`, `"0"` or `"1"` |
| `int` | a JSON integer |
| `float` | a JSON number, integer or float |
| `string` | a JSON string |
| `Carbon\CarbonImmutable`, `Carbon\Carbon`, `DateTimeImmutable`, `DateTime` | a date object, built with the declared class |
| a backed enum class | the matching enum case |
| any other type, or no declared type | the raw JSON value |

A cast is strict on JSON types. A JSON string such as `"42"` is not accepted for an `int` property. A `null` gives `null` only when the property allows `null`.

Add a `$casts` list to a data class when the property type is not enough, for example on a `mixed` property:

```php
final class Country extends StaticDataObject
{
    protected static array $casts = [
        'active' => 'boolean',
        'region' => CountryRegion::class,
    ];

    public mixed $active;

    public mixed $region;
}
```

Cast names: `boolean`, `integer`, `float`, `double`, `string`, `date`, `datetime`, or the class name of a backed enum or a date class. A `date` cast gives a `CarbonImmutable`.

A value that cannot be cast stops the load with `LaravelUtils\StaticDataObject\Exceptions\InvalidCastException`. The message names the file, the entry, the field and the expected type. The primary key keeps the raw JSON value.

## Testing

Install the development dependencies and run the test suite:

```bash
composer install
composer test
```

Run the code style check and static analysis:

```bash
composer lint
composer analyse
```

## License

The MIT License (MIT). See the [LICENSE](LICENSE) file.
