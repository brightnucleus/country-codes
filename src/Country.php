<?php
/**
 * Offline country code and English name lookups.
 *
 * @package   BrightNucleus\CountryCodes
 * @author    Alain Schlesser <alain.schlesser@gmail.com>
 * @license   MIT
 * @link      http://www.brightnucleus.com/
 * @copyright 2016 Alain Schlesser, Bright Nucleus
 */

namespace BrightNucleus\CountryCodes;

use BrightNucleus\Config\Config;
use BrightNucleus\Config\ConfigInterface;
use BrightNucleus\CountryCodes\Exception\CountryDataUnavailable;
use BrightNucleus\CountryCodes\Exception\InvalidCountryCode;
use BrightNucleus\CountryCodes\Exception\InvalidCountryName;

/**
 * Class Country.
 *
 * @since   0.1.0
 *
 * @package BrightNucleus\CountryCodes
 * @author  Alain Schlesser <alain.schlesser@gmail.com>
 */
class Country
{

    const DB_FILENAME = 'iso3166';
    const DB_FOLDER   = 'data';

    /** @deprecated The former download endpoint is offline. The package now includes its data. */
    const DB_URL      = 'https://dev.maxmind.com/csv-files/codes/iso3166.csv';

    /**
     * The configuration data that is queried.
     *
     * @var ConfigInterface|null
     *
     * @since 0.1.0
     */
    protected static $data;

    /**
     * Get the location of the database file.
     *
     * @since 0.1.0
     *
     * @param bool $array   Optional. Whether to return the location as an array. Defaults to false.
     * @return string|array Either a string, containing the absolute path to the file, or an array with the location
     *                      split up into two keys named 'folder' and 'filename'
     */
    public static function getLocation($array = false)
    {
        $folder   = dirname( __DIR__ ) . '/' . self::DB_FOLDER;
        $filepath = $folder . '/' . self::DB_FILENAME;
        if (! $array) {
            return $filepath;
        }

        return [
            'folder' => $folder,
            'file'   => self::DB_FILENAME,
        ];
    }

    /**
     * Get the English name for an ISO 3166 or legacy code.
     *
     * @since 0.1.0
     *
     * @template T
     * @param mixed $code ISO 3166 or legacy code. Must be a non-empty string.
     * @param T $fallback Returned unchanged if the code is unknown.
     * @return string|T English name of the country or the fallback.
     * @throws InvalidCountryCode If the provided country code is not valid.
     * @throws CountryDataUnavailable If the installed map is missing or broken.
     */
    public static function getNameFromCode($code, $fallback = 'United States')
    {
        if (! is_string($code) || empty($code)) {
            throw InvalidCountryCode::fromCode($code);
        }

        $codes = self::initData()->getAll()['codes'];
        return isset($codes[$code]) ? (string) $codes[$code] : $fallback;
    }

    /**
     * Get a code from an English name or a legacy alias.
     *
     * @since 0.1.0
     *
     * @template T
     * @param mixed $name English name. Must be a non-empty string.
     * @param T $fallback Returned unchanged if the name is unknown.
     * @return string|T ISO 3166 code, legacy code or the fallback.
     * @throws InvalidCountryName If the provided country name is not valid.
     * @throws CountryDataUnavailable If the installed map is missing or broken.
     */
    public static function getCodeFromName($name, $fallback = 'US')
    {
        if (! is_string($name) || empty($name)) {
            throw InvalidCountryName::fromName($name);
        }

        // A country name is a literal key, even when it contains Config path delimiters.
        return self::initData()->getAll()['countries'][$name] ?? $fallback;
    }

    /**
     * Initialize and return the configuration data.
     *
     * @since 0.1.0
     * @return ConfigInterface
     * @throws CountryDataUnavailable
     */
    protected static function initData()
    {
        if (! self::$data) {
            $file = self::getLocation() . '.php';
            if (!is_file($file) || !is_readable($file)) {
                throw new CountryDataUnavailable("Cannot read the country data at $file.");
            }

            try {
                $map = require $file;
            } catch (\Throwable $error) {
                throw new CountryDataUnavailable("Invalid country data at $file.", 0, $error);
            }
            if (
                !is_array($map['codes'] ?? null) || count($map['codes']) !== 254
                || !is_array($map['countries'] ?? null) || count($map['countries']) !== 303
            ) {
                throw new CountryDataUnavailable("Invalid country data at $file.");
            }
            foreach ($map['codes'] as $code => $name) {
                if (!is_string($name) || $name === '' || ($map['countries'][$name] ?? null) !== $code) {
                    throw new CountryDataUnavailable("Inconsistent country data at $file.");
                }
            }
            foreach ($map['countries'] as $name => $code) {
                if (!is_string($name) || $name === '' || !is_string($code) || !isset($map['codes'][$code])) {
                    throw new CountryDataUnavailable("Invalid country name mapping at $file.");
                }
            }
            self::$data = new Config($map);
        }

        return self::$data;
    }
}
