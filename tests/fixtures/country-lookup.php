<?php declare(strict_types=1);

// Run in the country-codes lookup consumer without activating its Composer 1 plugin.
use BrightNucleus\Config\Config;
use BrightNucleus\Config\ConfigFactory;
use BrightNucleus\Config\ConfigInterface;
use BrightNucleus\CountryCodes\Country;

require 'vendor/autoload.php';

final class CountryFixture extends Country
{
    public static function load(ConfigInterface $map): void
    {
        self::$data = $map;
    }
}

$codes = ['FR' => 'France', 'VI' => 'Virgin Islands, U.S.', 'CI' => "Côte d'Ivoire"];
$data = ['codes' => $codes, 'countries' => array_flip($codes)];
CountryFixture::load(ConfigFactory::createFromArray($data));

if (Country::getNameFromCode('VI') !== $codes['VI']
    || Country::getCodeFromName($codes['FR']) !== 'FR'
    || Country::getCodeFromName($codes['CI']) !== 'CI'
    || Country::getCodeFromName('Unknown', '??') !== '??') {
    throw new RuntimeException('Unexpected country lookup or fallback.');
}

// Expose country-codes #8 separately from the opt-in literal lookup.
$default = Country::getCodeFromName($codes['VI'], '??');
if ($default !== '??' && $default !== 'VI') {
    throw new RuntimeException('Unexpected code for a country name containing periods.');
}
echo "Default lookup of {$codes['VI']} returned $default\n";

CountryFixture::load(new Config($data, null, null, '/'));
if (Country::getCodeFromName($codes['VI'], '??') !== 'VI') {
    throw new RuntimeException('A custom delimiter must preserve periods in country names.');
}
echo "Country lookups, fallback and literal periods with a custom delimiter passed.\n";
