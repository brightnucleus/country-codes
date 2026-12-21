<?php

declare(strict_types=1);

namespace BrightNucleus\CountryCodes\Tests;

use BrightNucleus\Config\Config;
use BrightNucleus\CountryCodes\Country;
use BrightNucleus\CountryCodes\Exception\CountryCodesException;
use BrightNucleus\CountryCodes\Exception\InvalidCountryCode;
use BrightNucleus\CountryCodes\Exception\InvalidCountryName;
use PHPUnit\Framework\TestCase;

final class CountryTest extends TestCase
{
    public function testPublishedExamplesAndFallbacks(): void
    {
        self::assertSame('United States', Country::getNameFromCode('US'));
        self::assertSame('US', Country::getCodeFromName('United States'));
        self::assertSame('United States', Country::getNameFromCode('ZZ'));
        self::assertSame('US', Country::getCodeFromName('Unknown'));
        self::assertNull(Country::getNameFromCode('fr', null));
        self::assertFalse(Country::getCodeFromName('france', false));
        self::assertSame('??', Country::getCodeFromName(' France ', '??'));
    }

    public function testDatabaseLocationAndRoundTrips(): void
    {
        $folder = dirname(__DIR__) . '/data';
        self::assertSame(['folder' => $folder, 'file' => 'iso3166'], Country::getLocation(true));
        self::assertSame($folder . '/iso3166', Country::getLocation());
        $map = require Country::getLocation() . '.php';

        self::assertCount(254, $map['codes']);
        self::assertCount(303, $map['countries']);
        foreach ($map['codes'] as $code => $name) {
            self::assertMatchesRegularExpression('/^(?:[A-Z]{2}|A[12]|O1)$/D', $code);
            self::assertNotSame('', $name);
            self::assertSame($name, Country::getNameFromCode($code, null));
            self::assertSame($code, Country::getCodeFromName($name, null));
        }
        foreach ($map['countries'] as $name => $code) {
            self::assertArrayHasKey($code, $map['codes']);
            self::assertSame($code, Country::getCodeFromName($name, null));
        }
    }

    public function testBundledMapMatchesReviewedNamesAndCodes(): void
    {
        // Round trips alone miss a legacy alias reassigned to another valid code.
        $map = require Country::getLocation() . '.php';
        ksort($map['codes'], SORT_STRING);
        ksort($map['countries'], SORT_STRING);
        self::assertSame(
            'a6366528edc75bf9d0fd9f29fa84a4131deb068127168f8df8194ad25fbea975',
            hash('sha256', json_encode([$map['codes'], $map['countries']], JSON_THROW_ON_ERROR)),
            'Compare all CLDR outputs and v0.3.2 inputs before accepting a new snapshot.'
        );
    }

    public function testCldrOutputsAcceptLegacyNamesAndKeepExtraCodes(): void
    {
        self::assertSame('U.S. Virgin Islands', Country::getNameFromCode('VI'));
        self::assertSame('VI', Country::getCodeFromName('U.S. Virgin Islands'));
        self::assertSame('VI', Country::getCodeFromName('Virgin Islands, U.S.'));
        self::assertSame('Côte d’Ivoire', Country::getNameFromCode('CI'));
        self::assertSame('CI', Country::getCodeFromName('Côte d’Ivoire'));
        self::assertSame('CI', Country::getCodeFromName("Cote d'Ivoire"));
        self::assertSame('Türkiye', Country::getNameFromCode('TR'));
        self::assertSame('TR', Country::getCodeFromName('Turkey'));
        self::assertSame('BL', Country::getCodeFromName('Saint Barthelemey'));
        foreach (['A1', 'A2', 'AP', 'EU', 'O1'] as $code) {
            $name = Country::getNameFromCode($code, null);
            self::assertNotNull($name);
            self::assertSame($code, Country::getCodeFromName($name, null));
        }
    }

    public function testInjectedMapUsesLiteralKeysWithConfigDefaultDelimiters(): void
    {
        $fixture = new class extends Country {
            public static function load(?Config $config): void
            {
                self::$data = $config;
            }
        };
        $codes = ['VI' => 'Virgin Islands, U.S.', 'CI' => "Cote d'Ivoire", 'AP' => 'Asia/Pacific Region'];
        $fixture::load(new Config(['codes' => $codes, 'countries' => array_flip($codes)]));
        try {
            foreach ($codes as $code => $name) {
                self::assertSame($code, Country::getCodeFromName($name, null));
                self::assertSame($name, Country::getNameFromCode($code, null));
            }
        } finally {
            $fixture::load(null);
        }
    }

    /** @dataProvider invalidInputs */
    public function testInvalidInputsStillThrowEvenWithAFallback($input): void
    {
        try {
            Country::getNameFromCode($input, 'fallback');
            self::fail('An invalid code must throw.');
        } catch (InvalidCountryCode $error) {
            self::assertInstanceOf(CountryCodesException::class, $error);
            self::assertStringContainsString('Invalid country code of type ' . gettype($input), $error->getMessage());
        }

        try {
            Country::getCodeFromName($input, '??');
            self::fail('An invalid name must throw.');
        } catch (InvalidCountryName $error) {
            self::assertInstanceOf(CountryCodesException::class, $error);
            self::assertStringContainsString('Invalid country name of type ' . gettype($input), $error->getMessage());
        }
    }

    public static function invalidInputs(): array
    {
        return [[null], [''], ['0'], [false], [true], [0], [1.5], [[]], [new \stdClass()]];
    }
}
