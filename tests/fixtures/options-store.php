<?php declare(strict_types=1);

// Run through verify in Admin Page's dependency graph, without booting WordPress.
use BrightNucleus\Config\Config;
use BrightNucleus\Exception\ExceptionInterface;
use BrightNucleus\Keys\Key;
use BrightNucleus\OptionsStore\ConfigurableOptionsStore;
use BrightNucleus\OptionsStore\Option\IntegerOption;
use BrightNucleus\OptionsStore\Option\StringOption;
use BrightNucleus\OptionsStore\OptionRepository;
use BrightNucleus\OptionsStore\OptionRepository\IdentityMap;
use BrightNucleus\OptionsStore\OptionRepository\WordPressOptionRepository;
use BrightNucleus\Validation\Exception\ValidationException;
use BrightNucleus\Values\Exception\FailedToValidate;
use Composer\InstalledVersions;

require 'vendor/autoload.php';

function get_option(string $key, $fallback = false)
{
    return $GLOBALS['stored'][$key] ?? $fallback;
}

function update_option(string $key, $value): bool
{
    $GLOBALS['stored'][$key] = $value;
    return true;
}

function openStore(): ConfigurableOptionsStore
{
    IdentityMap::getInstance()->purge();
    return new ConfigurableOptionsStore(new Config([
        WordPressOptionRepository::class => [
            OptionRepository::PREFIX => 'demo_',
            new StringOption('label', 'default'),
            new IntegerOption('count', 1),
        ],
    ]));
}

// Written by Keys v0.1.2. A legacy record can also occur inside a larger object graph.
$key = unserialize('C:22:"BrightNucleus\Keys\Key":12:{s:5:"label";}');
if (!$key instanceof Key || (string) $key !== 'label' || json_encode($key) !== '"label"') {
    throw new RuntimeException('Could not restore the original identifier.');
}
$store = openStore();
$store->set((string) $key, '<b>A</b> & B');
$store->set('count', 42);
if (!$store->persist() || get_option('demo_label') !== 'A & B' || get_option('demo_count') !== '42') {
    throw new RuntimeException('The persisted representation changed.');
}

$store = openStore();
if ($store->label() !== 'A &amp; B') {
    throw new RuntimeException('Expected HTML escaping on output.');
}
try {
    $count = $store->get('count')->getValue();
} catch (FailedToValidate $error) {
    if (InstalledVersions::getVersion('brightnucleus/options-store') !== '0.1.12.0'
        || !$error instanceof ValidationException || !$error instanceof ExceptionInterface) {
        throw $error;
    }
    echo "Reproduced Options Store v0.1.12 rejecting its own stored integer.\n";
    return;
}
if ($count !== 42 || get_option('demo_count') !== '42') {
    throw new RuntimeException('Expected integer 42 in memory and string "42" in storage.');
}
echo "Restored the original key, escaped the label and reloaded the integer without rewriting it.\n";
