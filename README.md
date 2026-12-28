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
