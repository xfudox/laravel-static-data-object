# Changelog

All notable changes to this project are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
This project follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-30

### Added

- `StaticDataObject` base class with `get()` and `all()`, custom data file path, and custom primary key.
- Value casting from declared property types and the `$casts` list, including date classes and backed enums.
- Package exceptions for missing files, invalid files, duplicate keys, and invalid casts.
- Per-class static cache and validation on the first load.
- Config file `static-data-object.php` with `STATIC_DATA_OBJECT_PATH` support and a publish tag.
- README, complete examples, and `docs/EXAMPLES.md`.

[1.0.0]: https://github.com/xfudox/laravel-static-data-object/releases/tag/1.0.0
