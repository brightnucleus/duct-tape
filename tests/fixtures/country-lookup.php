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
    $territories = null;
    if (isset($argv[2])) {
        $path = realpath($argv[2]);
        $json = $path && is_file($path) ? file_get_contents($path) : false;
        if ($json === false || hash('sha256', $json) !== '1326fb3bcdf8b8cf63df73ea02ea7f8bf7a8362cbb60bd12bcdb53f3ad22bf04') {
            throw new RuntimeException('Expected the CLDR 49 English territory names.');
        }
        $territories = json_decode($json, true, 512, JSON_THROW_ON_ERROR)['main']['en']['localeDisplayNames']['territories'];
    }
    $expectedCodes = $expectedNames = [];
    $unchanged = $changed = $extra = 0;
    foreach (explode("\n", rtrim($csv, "\n")) as $row) {
        [$code, $name] = str_getcsv($row, ',', '"', '');
        $current = Country::getNameFromCode($code, null);
        if ($current === null || Country::getCodeFromName($name, null) !== $code
            || Country::getCodeFromName($current, null) !== $code) {
            throw new RuntimeException("Lost name or code for $code.");
        }
        $legacyOnly = in_array($code, ['A1', 'A2', 'AP', 'EU', 'O1'], true);
        if ($territories !== null) {
            $expected = $legacyOnly ? $name : ($territories[$code] ?? null);
            if ($current !== $expected) {
                throw new RuntimeException("Unexpected output for $code. Check the CLDR name and legacy codes.");
            }
            $expectedCodes[$code] = $expected;
            $expectedNames[$name] = $expectedNames[$expected] = $code;
        }
        if ($legacyOnly) {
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
    if ($territories !== null) {
        ksort($expectedCodes, SORT_STRING);
        ksort($expectedNames, SORT_STRING);
        $digest = hash('sha256', json_encode([$expectedCodes, $expectedNames], JSON_THROW_ON_ERROR));
        echo "All 249 ISO outputs match CLDR 49. Reviewed lookup tables SHA-256 $digest\n";
    }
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
