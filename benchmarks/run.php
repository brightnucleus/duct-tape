<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape;

use RuntimeException;
use Throwable;

foreach (['GitHub', 'Inventory', 'Environment', 'Checkout', 'Composer', 'Verify'] as $file) {
    require __DIR__ . "/../src/$file.php";
}
require __DIR__ . '/compare.php';

function componentBenchmarks(array $arguments): void
{
    $usage = 'Usage: php benchmarks/run.php --output NEW_DIR [--root DIR] [--local config|injector[=VERSION]]';
    $options = [];
    while ($arguments) {
        $key = array_shift($arguments);
        $value = array_shift($arguments);
        if (!in_array($key, ['--output', '--root', '--local'], true) || isset($options[$key])
            || !$value || str_starts_with($value, '-')) {
            throw new RuntimeException($usage);
        }
        $options[$key] = $value;
    }
    $output = $options['--output'] ?? '';
    if (!$output || file_exists($output) || is_link($output)) {
        throw new RuntimeException("Supply a new output directory.\n$usage");
    }
    $local = null;
    if (isset($options['--local'])) {
        if (!preg_match('/^(config|injector)(?:=(v?\d+\.\d+\.\d+))?$/D', $options['--local'], $match)) {
            throw new RuntimeException($usage);
        }
        $root = workspaceRoot($options['--root'] ?? dirname(__DIR__, 2));
        $local = projectSource($root, $match[1], readJson(__DIR__ . '/../catalog/repositories.json'));
        $local['version'] = $match[2] ?? null;
    }

    $work = sys_get_temp_dir() . '/dt-benchmark-' . bin2hex(random_bytes(8));
    if (!mkdir($work, 0700)) {
        throw new RuntimeException("Cannot create $work");
    }
    try {
        $env = composerEnvironment($work);
        $base = "$work/published";
        mkdir($base);
        foreach (['composer.json', 'composer.lock'] as $file) {
            if (!copy(__DIR__ . "/$file", "$base/$file")) {
                throw new RuntimeException("Missing benchmark $file.");
            }
        }
        $start = hrtime(true);
        $locked = installPublished($base, [], $env);
        $install = (hrtime(true) - $start) / 1e9;
        $start = hrtime(true);
        reportInstall($base, $locked, []);
        $candidate = $base;
        if ($local) {
            $candidate = "$work/local";
            mkdir($candidate);
            copy("$base/composer.json", "$candidate/composer.json");
            $locals = [$local['package'] => $local];
            $env['COMPOSER_DISABLE_NETWORK'] = '1';
            $updated = installLocal($candidate, $base, $locked, $locals, [], $env);
            reportInstall($candidate, $updated, $locals);
        }
        compareBenchmarks($output, compact('base', 'candidate'), $local, [
            'wordpress' => false,
            'command' => 'php benchmarks/run.php ' . implode(' ', array_map('escapeshellarg', array_slice($_SERVER['argv'], 1))),
            'duct_tape' => git(dirname(__DIR__), ['rev-parse', 'HEAD'], 'Cannot identify Duct Tape.'),
            'duct_tape_dirty' => git(dirname(__DIR__), ['status', '--porcelain'], 'Cannot check Duct Tape.') !== '',
            'setup_seconds' => ['install_including_downloads' => $install,
                'verification_and_local_install' => (hrtime(true) - $start) / 1e9],
        ]);
    } finally {
        removeVerificationRoot($work);
    }
}

try {
    componentBenchmarks(array_slice($argv, 1));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
