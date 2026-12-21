# Bright Nucleus Country Codes Database

[![Latest Stable Version](https://poser.pugx.org/brightnucleus/country-codes/v/stable)](https://packagist.org/packages/brightnucleus/country-codes)
[![Total Downloads](https://poser.pugx.org/brightnucleus/country-codes/downloads)](https://packagist.org/packages/brightnucleus/country-codes)
[![Latest Unstable Version](https://poser.pugx.org/brightnucleus/country-codes/v/unstable)](https://packagist.org/packages/brightnucleus/country-codes)
[![License](https://poser.pugx.org/brightnucleus/country-codes/license)](https://packagist.org/packages/brightnucleus/country-codes)

Look up English country names and codes offline. The proposed **0.4.0**
library includes 249 ISO codes and five legacy codes. The last published
version, v0.3.2, is a Composer 1 plugin whose download endpoint is offline.

**Unreleased.** The library is available for testing on the development
branch. Keep the two [data notices](#license) with the bundled map.

## Basic usage

```php
use BrightNucleus\CountryCodes\Country;

Country::getNameFromCode('US');                       // United States
Country::getNameFromCode('VI');                       // U.S. Virgin Islands
Country::getCodeFromName('Virgin Islands, U.S.');     // VI
Country::getCodeFromName('U.S. Virgin Islands');      // VI
Country::getNameFromCode('ZZ', null);                 // null
```

Lookups are exact and case-sensitive. An unknown code returns
`United States` and an unknown name returns `US` unless you supply a
different fallback. Invalid arguments, including null, an empty string
and the string `"0"`, still throw `InvalidCountryCode` or
`InvalidCountryName` in the package's `Exception` namespace. A missing
or broken map raises `CountryDataUnavailable`. Reinstall the package
from a known-good lock if that happens.

## Upgrading from 0.3.x

**A1** The proposed 0.4.0 requires PHP 8.0+ and installs as a regular
Composer library. On older PHP, preserve your working installation and its
map. A fresh 0.3.x install cannot recreate the data from the old URL.
Back up any trusted `data/iso3166.php` outside `vendor` before updating.

**A2** Check stored names, comparisons and display labels before deploying.
All 254 names from the v0.3.2 release-day CSV remain valid inputs. For
the 249 ISO codes, 200 outputs stay the same and 49 now use CLDR names.
For example, both `Turkey` and `Türkiye` resolve to `TR`, which returns
`Türkiye`. The five legacy codes `A1`, `A2`, `AP`, `EU` and `O1` keep
their old labels. These codes are outside the ISO list. Store codes where
possible. Older readers may reject new names, so upgrade all readers
before persisting CLDR labels. Check any local additions separately.

**A3** Once published, change the requirement to
`brightnucleus/country-codes:^0.4`. Remove the old plugin permission
and any calls to `CountryPlugin`. There is no install or update hook.
The deprecated `Country::DB_URL` remains for compatibility and is unused.

Update Country Codes, Config and Exceptions together. A Country Codes-only
update can leave Config v0.5.1 installed, which fails to load on PHP 8.0.
On PHP 8.4+, older Config versions can trigger deprecations in strict
applications. Verify the [Config fix](https://github.com/brightnucleus/duct-tape/issues/16)
is published before upgrading on PHP 8.0.

```sh
composer update brightnucleus/country-codes brightnucleus/config brightnucleus/exceptions -W
```

**A4** Keep the package data in your deployment. `Country::getLocation()`
still returns the base path without a suffix. The PHP file returns the
`codes` and `countries` arrays. Test known and unknown lookups before
restarting workers. To roll back, translate any newly stored names to
the old labels by code, then restore the previous lock, installed package
and saved map together.

## Tests

Run `composer install` and `composer check` with PHP 8.1+ for current
published dependencies. [Testing](.github/workflows/testing.yml) runs
on PHP 8.0–8.6, with lowest dependencies on 8.0 and coverage on 8.3.
Only the current PHP 8.0 job pins Config v0.5.0 until the published
[Config fix](https://github.com/brightnucleus/duct-tape/issues/16)
passes an unrestricted install.

On PHP 8.5, run `bash tools/quality` after installation to reproduce
[Code quality](.github/workflows/code-quality.yml). The checks cover
source, tests and the offline builder. The [reviewed baseline](tools/quality-baseline.jsonl)
keeps existing findings visible and fails on new or stale entries.

Run `sh tests/consumer.sh` with Composer 2
to mirror this checkout as 0.4.0 in a disposable project. It checks a
clean install, update, offline reinstall from a populated cache, read-only
lookups and broken input. A cold Composer cache needs access to Packagist
and the dependency archives. Country lookups never need a network connection.

## Data and maintenance

The [map](data/iso3166.php) uses Unicode [CLDR JSON 49.0.0](https://github.com/unicode-org/cldr-json/tree/a4b67247b446fd51b475991017a2481911210c60),
released 22 October 2026. The importer pairs plain English territory
labels with two-letter mappings that have numeric codes below 900. This
excludes aggregates, private codes and retired mappings without a current
label. The resulting code set matched all 249 entries in Debian
`iso-codes` 4.20.1.

The [historical MaxMind CSV](https://github.com/maxmind/dev-site/blob/5dcc831d9c104701c58a33efd6c2d4661ba43bd8/static/csv-files/codes/iso3166.csv)
supplies 49 exact input aliases, including the BL typo, and the five
additional codes and labels. Keep this snapshot fixed to the v0.3.2
release date. The [full comparison](https://github.com/brightnucleus/duct-tape/issues/24)
covers all 254 codes and 303 accepted names. Only maintainers need the
raw inputs. The installed package uses the bundled map.

We maintain the offline library and review [stable CLDR releases](https://cldr.unicode.org/index/downloads)
twice a year and before every package release. Consumers get a new
snapshot only by updating the package.

To reproduce the map from the package root, keep both notices in place
and download the pinned build inputs outside the package.

```sh
inputs=$(mktemp -d)
base=https://raw.githubusercontent.com/unicode-org/cldr-json/a4b67247b446fd51b475991017a2481911210c60/cldr-json
curl -fsS "$base/cldr-core/supplemental/codeMappings.json" -o "$inputs/codeMappings.json"
curl -fsS "$base/cldr-localenames-full/main/en/territories.json" -o "$inputs/territories.json"
curl -fsS 'https://raw.githubusercontent.com/maxmind/dev-site/5dcc831d9c104701c58a33efd6c2d4661ba43bd8/static/csv-files/codes/iso3166.csv' -o "$inputs/iso3166.csv"
cp data/iso3166.php "$inputs/before.php"
php tools/build.php "$inputs"
cmp "$inputs/before.php" data/iso3166.php
```

The [offline importer](tools/build.php) checks all three input digests and
both notices before replacing the map with a same-directory rename.
For a new source revision review the license, input digests, code set,
name changes, reverse aliases and tests together. Check the [full
comparison](https://github.com/brightnucleus/duct-tape#rehearse-country-codes)
before updating the [test digest](tests/CountryTest.php) of the sorted
lookup tables. Preserve previous names where needed and document
incompatible changes in the changelog.

## License

The PHP code is available under the [MIT License](LICENSE).
The CLDR entries are derived from Unicode CLDR, copyright © 2015–2024
Unicode, Inc. Include the [Unicode License v3 notice](data/LICENSE)
with that data.

For the 54 compatibility labels, this package relies on the
[MIT declaration in MaxMind’s repository](https://github.com/maxmind/dev-site/blob/5dcc831d9c104701c58a33efd6c2d4661ba43bd8/package.json#L171).
Include the [MaxMind copyright and MIT notice](data/LICENSE.MaxMind)
when redistributing the map. The snapshot has no CSV-specific notice.
The [website terms](https://www.maxmind.com/en/terms-of-use) restrict reuse
of site content. This source choice applies only to the pinned GitHub
file. No GeoLite database is used.
