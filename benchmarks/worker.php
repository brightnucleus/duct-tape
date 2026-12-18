<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape\Benchmarks;

use BrightNucleus\Config\Config;
use BrightNucleus\Config\ConfigFactory;
use BrightNucleus\Injector\CachingReflector;
use BrightNucleus\Injector\Injector;
use BrightNucleus\Shortcode\ShortcodeManager;
use BrightNucleus\View\View\AbstractView;
use BrightNucleus\View\ViewBuilder;
use ReflectionClass;
use RuntimeException;

require __DIR__ . '/workloads.php';

$benchmarkStart = hrtime(true);
// WordPress initializes globals including $wp. Bootstrap it before unpacking the arguments.
if ($argv[1] === 'shortcode') {
    require '/suite/vendor/autoload.php';
    require __DIR__ . '/../tests/wordpress/bootstrap.php';
}
[, $name, $directory, $source, $warmups, $iterations, $file] = $argv;
$isWordPress = $name === 'shortcode';
if ($isWordPress) {
    $classes = [ViewBuilder::class, AbstractView::class];
} else {
    require "$directory/vendor/autoload.php";
    $classes = str_starts_with($name, 'injector-')
        ? [Injector::class, CachingReflector::class] : [ConfigFactory::class, Config::class];
}

// Check the files in the process that actually does the work, before starting its clock.
$deprecations = [];
set_error_handler(static function (int $level, string $message) use (&$deprecations): bool {
    $deprecations[$message] = true;
    return true;
}, E_DEPRECATED | E_USER_DEPRECATED);
$expected = array_fill_keys($classes, $source);
if ($isWordPress) {
    $expected[ShortcodeManager::class] = "$directory/vendor/brightnucleus/shortcodes";
} elseif (str_starts_with($name, 'injector-')) {
    $expected[ConfigFactory::class] = "$directory/vendor/brightnucleus/config";
}
$loaded = [];
$hashes = [];
foreach ($expected as $class => $root) {
    $path = (new ReflectionClass($class))->getFileName();
    if (!$path || !str_starts_with($path, "$root/")) {
        throw new RuntimeException("Expected $class from $root, loaded $path.");
    }
    $loaded[$class] = $path;
    $hashes[$class] = hash_file('sha256', $path);
}

$operation = workload($name);
$extensions = get_loaded_extensions();
$environment = [
    'php' => PHP_VERSION, 'binary_sha256' => hash_file('sha256', PHP_BINARY),
    'os' => php_uname('s') . ' ' . php_uname('r') . ' ' . php_uname('m'),
    'extensions' => array_map('phpversion', array_combine($extensions, $extensions)),
    'opcache_cli' => ini_get('opcache.enable_cli'), 'jit' => ini_get('opcache.jit'),
    'xdebug_mode' => getenv('XDEBUG_MODE'), 'pcov' => ini_get('pcov.enabled'),
];
if ($isWordPress) {
    $environment['wordpress'] = $wp_version;
    $environment['mysql'] = $wpdb->get_var('SELECT VERSION()');
}
$setupNs = hrtime(true) - $benchmarkStart;
$start = hrtime(true);
for ($i = 0; $i < $warmups; ++$i) {
    $operation();
}
$warmupNs = hrtime(true) - $start;
$queries = $isWordPress ? $wpdb->num_queries : 0;
memory_reset_peak_usage();
$start = hrtime(true);
for ($i = 0; $i < $iterations; ++$i) {
    $operation();
}
$elapsed = hrtime(true) - $start;
$peak = memory_get_peak_usage();
$queryCount = $isWordPress ? $wpdb->num_queries - $queries : null;
if ($isWordPress && (count(array_keys(wp_scripts()->queue, 'bn-greeting', true)) !== 1
    || wp_scripts()->get_data('bn-greeting', 'data') !== 'var bnGreeting = {"tone":"bright"};')) {
    throw new RuntimeException('Expected one script and the original localization after rendering.');
}
restore_error_handler();
$result = [
    'environment' => $environment, 'loaded' => $loaded, 'class_sha256' => $hashes,
    'deprecations' => array_keys($deprecations),
    'sample' => ['setup_ns' => $setupNs, 'warmup_ns' => $warmupNs, 'elapsed_ns' => $elapsed,
        'peak_bytes' => $peak, 'queries' => $queryCount],
];
file_put_contents($file, json_encode($result, JSON_THROW_ON_ERROR));
