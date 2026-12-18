<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape;

use RuntimeException;

const BENCHMARK_ROUNDS = 10;
const BENCHMARK_BATCHES = [
    'config-access' => 10000, 'config-merge' => 20000,
    'injector-cold' => 4000, 'injector-warm' => 4000, 'shortcode' => 1000,
];

function benchmarkDependencies(string $directory): array
{
    $result = [];
    foreach (lockedPackages($directory) as $name => $package) {
        $result[$name] = ['version' => $package['version'], 'commit' => packageReference($package)];
    }
    ksort($result);
    return $result;
}

function checkBenchmarkLocks(array $base, array $candidate, ?array $local): void
{
    if ($local) {
        $name = $local['package'];
        if (!isset($base[$name]) || ($candidate[$name]['commit'] ?? null) !== $local['head']) {
            throw new RuntimeException("Unexpected local revision for $name.");
        }
        unset($base[$name], $candidate[$name]);
    }
    if ($base !== $candidate) {
        throw new RuntimeException('Dependencies outside the selected package changed. Cannot compare.');
    }
}

function benchmarkMedian(array $values): float
{
    sort($values, SORT_NUMERIC);
    $half = intdiv(count($values), 2);
    return count($values) % 2 ? $values[$half] : ($values[$half - 1] + $values[$half]) / 2;
}

function benchmarkStats(array $rows, int $iterations): array
{
    $times = array_map(fn($row) => $row['elapsed_ns'] / $iterations, $rows);
    $median = benchmarkMedian($times);
    $queries = array_column($rows, 'queries');
    return [
        'median_ns_per_op' => $median,
        'mad_ns_per_op' => benchmarkMedian(array_map(fn($time) => abs($time - $median), $times)),
        'max_peak_bytes' => max(array_column($rows, 'peak_bytes')),
        'queries_per_batch' => $queries[0] === null ? null : [min($queries), max($queries)],
    ];
}

/** One worker per batch so neither the class loader nor peak memory crosses samples. */
function benchmarkWorker(string $case, string $directory, string $source, int $warmups, int $iterations): array
{
    $file = tempnam(sys_get_temp_dir(), 'dt-sample-');
    if (!$file) {
        throw new RuntimeException('Cannot create a benchmark sample.');
    }
    try {
        $env = ['XDEBUG_MODE' => 'off', 'BN_FIRST' => 'render', 'BN_MODE' => basename($directory)] + getenv();
        [$exit, $log] = runTool([
            PHP_BINARY, '-d', 'opcache.enable_cli=0', '-d', 'opcache.jit=off', '-d', 'pcov.enabled=0',
            __DIR__ . '/worker.php', $case, $directory, $source, (string) $warmups, (string) $iterations, $file,
        ], $case === 'shortcode' ? '/suite' : $directory, $env, true);
        if ($exit || !is_file($file) || !filesize($file)) {
            throw new RuntimeException("$case failed in $directory (exit $exit).\n$log");
        }
        return readJson($file);
    } finally {
        unlink($file);
    }
}

function benchmarkCase(string $case, array $directories, ?array $local, array &$report): array
{
    $package = $case === 'shortcode' ? 'view' : explode('-', $case)[0];
    $iterations = BENCHMARK_BATCHES[$case];
    $warmups = intdiv($iterations, 10);
    $result = ['iterations' => $iterations, 'warmups' => $warmups, 'package' => "brightnucleus/$package"];
    $samples = [];
    // Round zero proves both copies can perform the operation before comparing them.
    for ($round = 0; $round <= BENCHMARK_ROUNDS; ++$round) {
        $order = $round && $round % 2 === 0 ? array_reverse($directories) : $directories;
        foreach ($order as $side => $directory) {
            $source = $side === 'candidate' && $local ? $local['path'] : "$directory/vendor/brightnucleus/$package";
            $data = benchmarkWorker($case, $directory, $source, $round ? $warmups : 2, $round ? $iterations : 0);
            $report['environment'] ??= $data['environment'];
            if ($report['environment'] !== $data['environment']) {
                throw new RuntimeException("The runtime changed during $case.");
            }
            if ($round === 0) {
                $result[$side] = ['loaded' => $data['loaded'], 'class_sha256' => $data['class_sha256'],
                    'deprecations' => $data['deprecations']];
                continue;
            }
            if ($data['loaded'] !== $result[$side]['loaded'] || $data['class_sha256'] !== $result[$side]['class_sha256']
                || $data['sample']['elapsed_ns'] <= 0) {
                throw new RuntimeException("Invalid sample for $case ($side).");
            }
            $row = ['round' => $round, 'side' => $side] + $data['sample'];
            $result['samples'][] = $row;
            $samples[$side][] = $row;
        }
    }
    foreach ($samples as $side => $rows) {
        $result[$side] += benchmarkStats($rows, $iterations);
    }
    $result['change_percent'] = 100 * ($result['candidate']['median_ns_per_op'] / $result['base']['median_ns_per_op'] - 1);
    return $result;
}

function benchmarkReport(array $report): string
{
    $env = $report['environment'];
    $wp = isset($env['wordpress']) ? ", WordPress {$env['wordpress']}, MySQL {$env['mysql']}" : '';
    $setup = $report['setup_seconds'];
    $download = $setup['install_including_downloads'];
    $formatQueries = static fn($stats) => $stats['queries_per_batch'] === null
        ? '—' : implode('–', array_unique($stats['queries_per_batch']));
    $lines = [
        '# Duct Tape benchmarks', '',
        "PHP {$env['php']}$wp. CLI OPcache, JIT and coverage disabled.",
        "{$report['rounds']} alternating pairs per workload. Positive change means slower. Results are informational.",
        sprintf('Setup took %.2f s for installation including downloads and %.2f s for local preparation.',
            $download, array_sum($setup) - $download),
        '', '    ' . $report['command'], '',
        '| Workload | Warmups | Operations | Base ns/op ± MAD | Candidate ns/op ± MAD | Change | Peak KiB (base / candidate) | Queries per batch (base / candidate) |',
        '| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: |',
    ];
    $notes = [];
    foreach ($report['cases'] as $name => $result) {
        $base = $result['base'];
        $candidate = $result['candidate'];
        $lines[] = sprintf('| %s | %d | %d | %.1f ± %.1f | %.1f ± %.1f | %+.2f%% | %.1f / %.1f | %s / %s |',
            $name, $result['warmups'], $result['iterations'], $base['median_ns_per_op'], $base['mad_ns_per_op'],
            $candidate['median_ns_per_op'], $candidate['mad_ns_per_op'], $result['change_percent'],
            $base['max_peak_bytes'] / 1024, $candidate['max_peak_bytes'] / 1024,
            $formatQueries($base), $formatQueries($candidate));
        $package = $result['package'];
        $from = $report['dependencies']['base'][$package];
        $to = $report['dependencies']['candidate'][$package];
        $notes[$package] = "- $package {$from['version']} ({$from['commit']}) → {$to['version']} ({$to['commit']})";
        if ($base['deprecations'] || $candidate['deprecations']) {
            $notes[$package] .= sprintf(' · %d / %d deprecations', count($base['deprecations']), count($candidate['deprecations']));
        }
    }
    $lines[] = '';
    $lines[] = $report['source'];
    $lines[] = '';
    $lines = [...$lines, ...array_values($notes), '', 'MAD is the median absolute deviation. Peak memory includes the bootstrapped runtime.',
        'See results.json for individual samples, loaded files, dependencies and setup times.'];
    return implode("\n", $lines) . "\n";
}

function compareBenchmarks(string $output, array $directories, ?array $local, array $metadata): void
{
    $dependencies = array_map(fn($dir) => benchmarkDependencies($dir), $directories);
    checkBenchmarkLocks($dependencies['base'], $dependencies['candidate'], $local);
    $source = 'Same locked release in fresh processes.';
    if ($local) {
        $source = 'Local checkout ' . $local['head'] . ($local['dirty'] ? ' with working changes' : '');
        $source .= $local['version'] ? " (simulated {$local['version']})." : '.';
    }
    $report = $metadata + ['started_utc' => gmdate('c'), 'rounds' => BENCHMARK_ROUNDS, 'source' => $source,
        'local' => $local, 'dependencies' => $dependencies, 'workloads_sha256' => hash_file('sha256', __DIR__ . '/workloads.php')];
    $cases = $metadata['wordpress'] ? ['shortcode'] : match ($local['package'] ?? null) {
        null => ['config-access', 'config-merge', 'injector-cold', 'injector-warm'],
        'brightnucleus/config' => ['config-access', 'config-merge'],
        'brightnucleus/injector' => ['injector-cold', 'injector-warm'],
        default => throw new RuntimeException('No workloads for the requested package.'),
    };
    foreach ($cases as $case) {
        echo "Checking and measuring $case\n";
        $report['cases'][$case] = benchmarkCase($case, $directories, $local, $report);
    }

    $summary = benchmarkReport($report);
    $json = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
    if ((!$metadata['wordpress'] && !mkdir($output, 0700, true))
        || file_put_contents("$output/results.json", $json) !== strlen($json)
        || file_put_contents("$output/summary.md", $summary) !== strlen($summary)) {
        throw new RuntimeException("Cannot save the benchmark results in $output.");
    }
    echo $summary;
}
