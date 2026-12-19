# Change Log
All notable changes to this project will be documented in this file.
This project adheres to [Semantic Versioning](http://semver.org/).

## Unreleased
### Changed
- The proposed 0.4.0 requires PHP 8.0+ and replaces the Composer 1 plugin and its download hooks with an offline library. The plugin class is removed. See the [migration steps](README.md#upgrading-from-03x) before updating.
- Use CLDR 49 for the 249 ISO codes. All 254 historical names remain valid inputs. The 49 changed outputs use CLDR names. A1, A2, AP, EU and O1 retain their legacy labels. Include both [data notices](README.md#license) with the map.

### Fixed
- Read names containing Config delimiters literally. Preserve unknown-country fallbacks and invalid-argument exceptions.
- Report missing or broken package data separately with `CountryDataUnavailable`.

## [0.3.2] - 2021-06-04
### Fixed
- Fix the URL to the CSV file. Props [@Arjunmrt31](https://github.com/Arjunmrt31)

## [0.3.1] - 2018-02-02
### Changed
- Use HTTPS URL instead of HTTP. Props [@thedotedge](https://github.com/thedotedge)

## [0.3.0] - 2017-12-22
### Added
- Throws an exception when an invalid country code or country name is provided.

### Changed
- Use `dirname()` to get rid of `realpath()`.
- Update Composer dependencies.

## [0.2.1] - 2016-08-01
### Changed
- Changed version of `brightnucleus/config` to use.
- Use `ConfigFactory` instead of instantiating a `Config` object directly.

## [0.2.0] - 2016-08-01
### Added
- Added the path to the data to the Composer output.
- Added `LICENSE` file.

### Changed
- Changed license from GPL-v2.0+ to MIT.

## [0.1.3] - 2016-04-05
### Changed
- Update Composer dependencies.

## [0.1.2] - 2016-03-08
### Fixed
- Fix PHP tag generation.

## [0.1.1] - 2016-03-08
### Fixed
- Add slashes where necessary to avoid broken strings due to unescaped quotes in country names.

## [0.1.0] - 2016-03-04
### Added
- Initial release to GitHub.

[0.3.2]: https://github.com/brightnucleus/country-codes/compare/v0.3.1...v0.3.2
[0.3.1]: https://github.com/brightnucleus/country-codes/compare/v0.3.0...v0.3.1
[0.3.0]: https://github.com/brightnucleus/country-codes/compare/v0.2.1...v0.3.0
[0.2.1]: https://github.com/brightnucleus/country-codes/compare/v0.2.0...v0.2.1
[0.2.0]: https://github.com/brightnucleus/country-codes/compare/v0.1.3...v0.2.0
[0.1.3]: https://github.com/brightnucleus/country-codes/compare/v0.1.2...v0.1.3
[0.1.2]: https://github.com/brightnucleus/country-codes/compare/v0.1.1...v0.1.2
[0.1.1]: https://github.com/brightnucleus/country-codes/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/brightnucleus/country-codes/compare/v0.0.0...v0.1.0
