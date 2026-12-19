<?php declare(strict_types=1);

// Compare the packaged Country Codes map and injected maps across Config versions.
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

if (Country::getNameFromCode('FR', null) !== 'France'
    || Country::getNameFromCode('VI', null) !== 'U.S. Virgin Islands'
    || Country::getCodeFromName('Virgin Islands, U.S.', null) !== 'VI'
    || Country::getCodeFromName("Cote d'Ivoire", null) !== 'CI'
    || Country::getCodeFromName('Asia/Pacific Region', null) !== 'AP'
    || Country::getCodeFromName('Unknown', '??') !== '??') {
    throw new RuntimeException('Unexpected result from the bundled map.');
}

// Compare the installed library with the complete v0.3.2 input, when provided locally.
if (isset($argv[1])) {
    $path = realpath($argv[1]);
    $csv = $path && is_file($path) ? file_get_contents($path) : false;
    if ($csv === false || hash('sha256', $csv) !== '4f5e9f969a67fd7a259f4d0247714af8e5a8a36da50d1e9e05544a3ebf285af0') {
        throw new RuntimeException('Expected the complete v0.3.2 release-day CSV.');
    }
    $unchanged = $changed = $extra = 0;
    foreach (explode("\n", rtrim($csv, "\n")) as $row) {
        [$code, $name] = str_getcsv($row, ',', '"', '');
        $current = Country::getNameFromCode($code, null);
        if ($current === null || Country::getCodeFromName($name, null) !== $code
            || Country::getCodeFromName($current, null) !== $code) {
            throw new RuntimeException("Lost name or code for $code.");
        }
        if (in_array($code, ['A1', 'A2', 'AP', 'EU', 'O1'], true)) {
            if ($current !== $name) {
                throw new RuntimeException("Legacy-only label changed for $code.");
            }
            ++$extra;
        } elseif ($current === $name) {
            ++$unchanged;
        } else {
            printf("%s  %s -> %s\n", $code, $name, $current);
            ++$changed;
        }
    }
    if ([$unchanged, $changed, $extra] !== [200, 49, 5]) {
        throw new RuntimeException('Review the country list changes before updating the comparison.');
    }
    echo "All 254 legacy names accepted. 200 unchanged, 49 renamed, 5 legacy-only codes retained.\n";
}

$codes = ['FR' => 'France', 'VI' => 'Virgin Islands, U.S.', 'CI' => "Côte d'Ivoire", 'AP' => 'Asia/Pacific Region'];
$data = ['codes' => $codes, 'countries' => array_flip($codes)];
foreach ([ConfigFactory::createFromArray($data), new Config($data, null, null, '/')] as $config) {
    CountryFixture::load($config);
    foreach ($codes as $code => $name) {
        if (Country::getNameFromCode($code, null) !== $name || Country::getCodeFromName($name, null) !== $code) {
            throw new RuntimeException("Literal lookup failed for $code.");
        }
    }
    if (Country::getCodeFromName('Unknown', '??') !== '??') {
        throw new RuntimeException('Unexpected country fallback.');
    }
}
echo "Bundled map, fallback and literal country names with both delimiters passed.\n";
