# Static Data Object

Static data object package for Laravel.

## Installation

Install the package with Composer:

```bash
composer require laravel-utils1/static-data-object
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
