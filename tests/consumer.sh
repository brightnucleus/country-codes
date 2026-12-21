#!/bin/sh
# Exercise an actual Composer consumer. All changes go to a disposable mirror.
set -eu
source_dir=$(cd "$(dirname "$0")/.." && pwd)
work=$(mktemp -d)
trap 'chmod -R u+w "$work" && rm -rf "$work"' EXIT
cd "$work"
export COMPOSER_HOME="$work/home"
unset COMPOSER COMPOSER_VENDOR_DIR

php -r '
    $package = "brightnucleus/country-codes";
    echo json_encode([
        "name" => "example/country-consumer",
        "repositories" => [[
            "type" => "path", "url" => $argv[1],
            "options" => ["symlink" => false, "versions" => [$package => "0.4.0"]],
        ]],
        "require" => [$package => "^0.4"],
    ], JSON_THROW_ON_ERROR);
' "$source_dir" > composer.json

package=vendor/brightnucleus/country-codes
check_install() {
    test ! -L "$package"
    cmp "$package/data/iso3166.php" "$source_dir/data/iso3166.php"
    cmp "$package/data/LICENSE" "$source_dir/data/LICENSE"
    cmp "$package/data/LICENSE.MaxMind" "$source_dir/data/LICENSE.MaxMind"
    test ! -f "$package/src/CountryPlugin.php"
    php -d error_reporting=-1 -r '
        use BrightNucleus\CountryCodes\Country;
        require "vendor/autoload.php";
        if (Country::getLocation() !== getcwd() . "/vendor/brightnucleus/country-codes/data/iso3166"
            || Country::getCodeFromName("U.S. Virgin Islands") !== "VI"
            || Country::getCodeFromName("Virgin Islands, U.S.") !== "VI"
            || Country::getCodeFromName("Asia/Pacific Region") !== "AP"
            || Country::getNameFromCode("TR") !== "Türkiye"
            || Country::getCodeFromName("Turkey") !== "TR"
            || Country::getNameFromCode("FR") !== "France"
            || Country::getNameFromCode("ZZ", null) !== null) {
            throw new RuntimeException("Unexpected installed map or fallback.");
        }
    '
}

composer install --no-interaction --no-progress
check_install
composer update --no-interaction --no-progress
check_install
mv vendor previous
COMPOSER_DISABLE_NETWORK=1 composer install --no-interaction --no-progress
test ! -L "$package"
chmod -R a-w "$package/data"
check_install
chmod -R u+w "$package/data"

# Missing notices must stop the build before reading the snapshots.
mkdir inputs
for notice in LICENSE LICENSE.MaxMind; do
    mv "$package/data/$notice" "$work/saved-notice"
    if php "$package/tools/build.php" inputs 2>error.log; then
        echo "Unexpectedly accepted a missing $notice" >&2
        exit 1
    fi
    grep -Fq "/data/$notice." error.log
    cmp "$package/data/iso3166.php" "$source_dir/data/iso3166.php"
    mv "$work/saved-notice" "$package/data/$notice"
done

# An empty download, redirect, error page or truncated JSON must not replace good data.
for body in '' 'Redirecting to /new-location' '<html>404</html>' '{"supplemental":'; do
    printf '%s' "$body" > inputs/codeMappings.json
    if php "$package/tools/build.php" inputs 2>error.log; then
        echo "Unexpectedly accepted a broken snapshot" >&2
        exit 1
    fi
    grep -q 'codeMappings.json' error.log
    cmp "$package/data/iso3166.php" "$source_dir/data/iso3166.php"
done

check_failure() {
    php -d error_reporting=-1 -r '
        use BrightNucleus\CountryCodes\Country;
        use BrightNucleus\CountryCodes\Exception\CountryDataUnavailable;
        require "vendor/autoload.php";
        try {
            Country::getNameFromCode("FR", "fallback");
            throw new RuntimeException("A broken installation returned a fallback.");
        } catch (CountryDataUnavailable $error) {
            echo $error->getMessage(), PHP_EOL;
        }
    '
}

map="$package/data/iso3166.php"
for name in 'France' 'Turkey'; do
    php -r '
        $data = require $argv[1];
        $data["countries"][$argv[3]] = "ZZ";
        file_put_contents($argv[2], "<?php return " . var_export($data, true) . ";");
    ' "$source_dir/data/iso3166.php" "$map" "$name"
    check_failure
done
rm "$map"
check_failure
for body in '<?php return [];' '<?php return ['; do
    printf '%s' "$body" > "$map"
    check_failure
done
echo "Install, update, offline reinstall, read-only lookup and failure controls passed."
