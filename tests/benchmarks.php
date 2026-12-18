<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape;

use RuntimeException;

foreach (['Environment', 'Checkout', 'Inventory', 'Verify'] as $file) {
    require __DIR__ . "/../src/$file.php";
}
require __DIR__ . '/../benchmarks/compare.php';

function check(bool $passed, string $message): void
{
    if (!$passed) {
        throw new RuntimeException($message);
    }
    echo "ok - $message\n";
}

function rejects(callable $run, string $expected): void
{
    try {
        $run();
    } catch (RuntimeException $error) {
        if (str_contains($error->getMessage(), $expected)) {
            echo "ok - reject $expected\n";
            return;
        }
        throw $error;
    }
    throw new RuntimeException("Expected $expected");
}

function offlineChecks(string $work): void
{
    $samples = array_map(fn($n) => ['elapsed_ns' => $n, 'peak_bytes' => $n * 10, 'queries' => 3], [60, 10, 40, 20]);
    $stats = benchmarkStats($samples, 2);
    check($stats['median_ns_per_op'] === 15.0 && $stats['mad_ns_per_op'] === 7.5, 'Median and MAD use per-operation time');
    check($stats['max_peak_bytes'] === 600 && $stats['queries_per_batch'] === [3, 3], 'Peak and query counts retain batch units');

    $base = ['selected' => ['commit' => 'a'], 'other' => ['commit' => 'b']];
    $local = ['package' => 'selected', 'head' => 'c'];
    $candidate = ['selected' => ['commit' => 'c']] + $base;
    checkBenchmarkLocks($base, $candidate, $local);
    rejects(fn() => checkBenchmarkLocks($base, $base, $local), 'Unexpected local revision');
    $candidate['other']['commit'] = 'd';
    rejects(fn() => checkBenchmarkLocks($base, $candidate, $local), 'Dependencies outside the selected package changed');

    mkdir("$work/vendor");
    file_put_contents("$work/vendor/autoload.php", '<?php namespace BrightNucleus\Config; class ConfigFactory {} class Config {}');
    rejects(fn() => benchmarkWorker('config-access', $work, "$work/other", 2, 0), 'Expected BrightNucleus\Config\ConfigFactory from');

    copy(__DIR__ . '/../benchmarks/workloads.php', "$work/workloads.php");
    [$exit, $out] = runTool([PHP_BINARY, '-r', 'require "workloads.php"; BrightNucleus\DuctTape\Benchmarks\workload("config-merge");'],
        $work, includeErrors: true);
    check($exit !== 0 && str_contains($out, 'Missing config fixture'), 'Missing merge input fails explicitly');
}

function configComparison(string $work, string $output, string $version): array
{
    [$exit, $log] = runTool([
        PHP_BINARY, __DIR__ . '/../benchmarks/run.php', '--root', $work, '--local', $version, '--output', $output,
    ], getcwd(), includeErrors: true);
    if ($exit) {
        throw new RuntimeException($log);
    }
    $report = readJson("$output/results.json");
    check(is_file("$output/summary.md") && array_keys($report['cases']) === ['config-access', 'config-merge'],
        'Both local config comparisons and the summary are present');
    $merge = $report['cases']['config-merge'];
    $order = array_column($merge['samples'], 'side');
    check(count($order) === 2 * BENCHMARK_ROUNDS && array_chunk($order, 4) ===
        array_fill(0, BENCHMARK_ROUNDS / 2, ['base', 'candidate', 'candidate', 'base']), 'Sample order alternates');
    check(str_contains(reset($merge['base']['loaded']), '/published/vendor/brightnucleus/config/')
        && str_starts_with(reset($merge['candidate']['loaded']), "$work/config/src/"), 'Each source loaded in its own process');
    return $merge;
}

function pilot(string $work, string $output): void
{
    if (file_exists($output) || is_link($output) || !mkdir($output, 0700, true)) {
        throw new RuntimeException('Supply a new pilot output directory.');
    }
    [$exit, $log] = runTool([PHP_BINARY, __DIR__ . '/../bin/duct-tape', 'sync', 'config', '--root', $work], includeErrors: true);
    check(!$exit, $log);
    git("$work/config", ['switch', '--detach', 'v0.5.1'], 'Cannot select config v0.5.1.');
    $repeat = configComparison($work, "$output/repeat", 'config');
    $file = "$work/config/src/ConfigFactory.php";
    $source = file_get_contents($file);
    $needle = "public static function mergeFromFiles(\$_)\n    {";
    check(substr_count($source, $needle) === 1, 'Found the merge function in the disposable checkout');
    file_put_contents($file, str_replace($needle, $needle . "\n        return static::createFromArray([]);", $source));
    rejects(fn() => configComparison($work, "$output/invalid", 'config=0.5.1'), 'Unexpected merged config');
    check(!file_exists("$output/invalid"), 'Incorrect output produced no report');

    // Only the disposable candidate pays for this extra work. No package is committed or tagged.
    file_put_contents($file, str_replace($needle, $needle . "\n        hash('sha256', str_repeat('x', 4096));", $source));
    $slow = configComparison($work, "$output/slow", 'config=0.5.1');
    printf("Merge change for same revision %+.2f%%, injected work %+.2f%%\n", $repeat['change_percent'], $slow['change_percent']);
    check($slow['candidate']['median_ns_per_op'] - $slow['candidate']['mad_ns_per_op']
        > $slow['base']['median_ns_per_op'] + $slow['base']['mad_ns_per_op'], 'Detect the deliberate slowdown beyond the two MADs');
}

$work = sys_get_temp_dir() . '/dt-benchmark-test-' . bin2hex(random_bytes(8));
if (!mkdir($work, 0700)) {
    throw new RuntimeException("Cannot create $work");
}
try {
    offlineChecks($work);
    if ($argc === 3 && $argv[1] === '--pilot') {
        pilot($work, $argv[2]);
    } elseif ($argc !== 1) {
        throw new RuntimeException('Usage: php tests/benchmarks.php [--pilot NEW_DIR]');
    }
} finally {
    removeVerificationRoot($work);
}
