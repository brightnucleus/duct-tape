<?php declare(strict_types=1);

namespace BrightNucleus\Quality;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;

/** Capture stdout for machine-readable reports. Keep tool diagnostics on stderr. */
function run(array $arguments): array
{
    $process = proc_open([PHP_BINARY, ...$arguments], [1 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) {
        throw new RuntimeException("Cannot start $arguments[0]");
    }
    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    return [proc_close($process), $output];
}

function requiredFile(string $path): void
{
    if (!is_file($path) || !is_readable($path) || !filesize($path)) {
        throw new RuntimeException("Missing or empty $path");
    }
}

/** Expand the package's explicit inputs once for all four checks. */
function sources(\SimpleXMLElement $rules): array
{
    $files = [];
    foreach ($rules->file as $file) {
        $input = trim((string) $file);
        $path = realpath($input);
        if (!$path || !str_starts_with($path, getcwd() . '/') || is_link($input)) {
            throw new RuntimeException("Expected a package source path in <file>, got '$file'");
        }
        if (is_file($path) && str_ends_with($path, '.php')) {
            $files[$path] = true;
            continue;
        }
        if (!is_dir($path)) {
            throw new RuntimeException("Expected a directory or PHP file, got '$file'");
        }
        $entries = new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS);
        $found = false;
        foreach (new RecursiveIteratorIterator($entries) as $entry) {
            if ($entry->isFile() && !$entry->isLink() && $entry->getExtension() === 'php') {
                $files[$entry->getPathname()] = true;
                $found = true;
            }
        }
        if (!$found) {
            throw new RuntimeException("No PHP files in $file");
        }
    }
    if (!$files) {
        throw new RuntimeException('List package source paths with <file> in phpcs.xml.dist');
    }
    ksort($files);
    return array_keys($files);
}

function report(string $label, array $command, array $files, array &$findings): void
{
    [$exit, $output] = run([...$command, ...$files]);
    $report = json_decode($output, true);
    $count = $label === 'PHPStan' ? 'file_errors' : 'warnings';
    if (!isset($report['totals']['errors'], $report['totals'][$count], $report['files'])) {
        throw new RuntimeException("$label produced no valid report (exit $exit)\n$output");
    }
    $totals = $report['totals'];
    $issues = $totals['errors'] + $totals[$count];
    if ($label !== 'PHPStan' && array_diff($files, array_keys($report['files']))) {
        throw new RuntimeException("$label did not check every selected file");
    }
    $before = count($findings);
    ksort($report['files']);
    foreach ($report['files'] as $path => $file) {
        // PHPStan appends the consuming class to trait paths. Preserve that
        // context in the diagnostic but read the line from the trait itself.
        $sourcePath = $label === 'PHPStan' ? explode(' (in context of class ', $path, 2)[0] : $path;
        if (!in_array($sourcePath, $files, true)) {
            throw new RuntimeException("$label reported a file outside the source selection: $path");
        }
        $relative = substr($path, strlen(getcwd()) + 1);
        $lines = $file['messages'] ? file($sourcePath, FILE_IGNORE_NEW_LINES) : [];
        foreach ($file['messages'] as $message) {
            $rule = $message['source'] ?? $message['identifier'] ?? $label;
            $line = $message['line'];
            printf("%s:%d [%s] %s\n", $relative, $line, $rule, $message['message']);
            if (!isset($lines[$line - 1])) {
                throw new RuntimeException("$label reported a finding without a source line");
            }
            // Moving an unchanged line is harmless. A different line or diagnostic needs review.
            $source = substr(hash('sha256', $lines[$line - 1]), 0, 16);
            $findings[] = json_encode([$label, $relative, $rule, $message['type'] ?? 'error', $source, $message['message']],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
    }
    foreach ($report['errors'] ?? [] as $error) {
        echo "$error\n";
    }
    echo "$label $issues findings (exit $exit)\n";
    $expected = $issues === 0 ? [0] : ($label === 'PHPStan' ? [1] : [1, 2, 3]);
    if (!in_array($exit, $expected, true) || $issues !== count($findings) - $before || !empty($report['errors'])) {
        throw new RuntimeException("$label failed or returned an incomplete report");
    }
}

function compareFindings(array $findings, bool $snapshot): bool
{
    sort($findings, SORT_STRING);
    if ($snapshot) {
        // The normal check never writes or refreshes an allowance.
        foreach ($findings as $finding) {
            echo "$finding\n";
        }
        return true;
    }
    $file = 'tools/quality-baseline.jsonl';
    if (!file_exists($file) && !is_link($file)) {
        return !$findings;
    }
    requiredFile($file);
    if (is_link($file) || !is_file($file)) {
        throw new RuntimeException("Expected a regular file at $file");
    }
    $remaining = array_count_values(file($file, FILE_IGNORE_NEW_LINES));
    $new = 0;
    foreach ($findings as $finding) {
        if (empty($remaining[$finding])) {
            echo "New finding $finding\n";
            ++$new;
        } else {
            --$remaining[$finding];
        }
    }
    $stale = array_sum($remaining);
    foreach (array_filter($remaining) as $entry => $occurrences) {
        echo "Stale finding ($occurrences) $entry\n";
    }
    printf("Baseline: %d matched, %d new, %d stale\n", count($findings) - $new, $new, $stale);
    return !$new && !$stale;
}

function check(string $mode): bool
{
    if (PHP_VERSION_ID < 80300) {
        throw new RuntimeException('Run the quality tools on PHP 8.3+ for multi-file lint');
    }
    foreach (['composer.json', 'vendor/autoload.php', 'phpcs.xml.dist'] as $file) {
        requiredFile($file);
    }
    $manifest = json_decode(file_get_contents('composer.json'), true, flags: JSON_THROW_ON_ERROR);
    $rules = simplexml_load_file('phpcs.xml.dist', options: LIBXML_NONET);
    if ($rules === false) {
        throw new RuntimeException('Invalid phpcs.xml.dist');
    }
    $targets = $rules->xpath('config[@name="analysis_php"]');
    $constraint = $manifest['require']['php'] ?? '';
    if ($targets) {
        if (count($targets) !== 1 || array_key_exists('php', $manifest['require'] ?? [])) {
            throw new RuntimeException('Use one analysis_php target only when the package has no PHP constraint');
        }
        $constraint = '>=' . $targets[0]['value'];
        echo "No declared PHP minimum. Using the package analysis target.\n";
    }
    if (!preg_match('/^>=\s*(8\.([0-6]))(?:\.0)?$/D', $constraint, $matches)) {
        throw new RuntimeException("Review the package PHP minimum. Expected >=8.0 through >=8.6, got '$constraint'");
    }
    $minimum = $matches[1];
    putenv('BN_PHP_VERSION_ID=' . (80000 + 100 * (int) $matches[2]));

    $profiles = $rules->xpath('rule[@ref="BrightNucleus" or @ref="BrightNucleusWordPress"]');
    if (count($profiles) !== 1) {
        throw new RuntimeException('Select exactly one shared profile in phpcs.xml.dist');
    }
    $profile = (string) $profiles[0]['ref'];
    putenv("BN_PROFILE=$profile");
    $vendor = __DIR__ . '/vendor';
    $style = $vendor;
    $standards = __DIR__ . '/standards';
    $wp = '';
    if ($profile === 'BrightNucleusWordPress') {
        $settings = $rules->xpath('config[@name="minimum_wp_version"]');
        $wp = (string) ($settings[0]['value'] ?? '');
        if (count($settings) !== 1 || !preg_match('/^[1-9]\d*\.\d+$/D', $wp) || version_compare($wp, '7.2', '>')) {
            throw new RuntimeException('Set minimum_wp_version to a reviewed WordPress release through 7.2');
        }
        $style = __DIR__ . '/wordpress/vendor';
        $standards .= ",$style/phpcsstandards/phpcsutils,$style/phpcsstandards/phpcsextra,$style/wp-coding-standards/wpcs";
        requiredFile("$style/php-stubs/wordpress-stubs/wordpress-stubs.php");
    }
    foreach (["$style/bin/phpcs", "$vendor/bin/phpcs", "$vendor/bin/phpstan"] as $binary) {
        requiredFile($binary);
    }

    $files = sources($rules);
    $styleArgs = ['--runtime-set', 'installed_paths', $standards, '--standard=phpcs.xml.dist'];
    if ($mode === '--fix') {
        requiredFile("$style/bin/phpcbf");
        [$exit, $output] = run(["$style/bin/phpcbf", ...$styleArgs, ...$files]);
        echo $output;
        exit($exit);
    }
    printf("%s · PHP files %d · PHP %s · target %s-8.6%s\n",
        $profile, count($files), PHP_VERSION, $minimum, $wp ? " · WordPress $wp" : '');
    [$exit, $lint] = run(['-d', 'error_reporting=-1', '-d', 'display_errors=stderr', '-l', ...$files]);
    if ($exit || substr_count($lint, 'No syntax errors detected in ') !== count($files)) {
        throw new RuntimeException("PHP lint failed\n$lint");
    }
    echo "PHP lint passed\n";
    $findings = [];
    report('PHPCS', ["$style/bin/phpcs", ...$styleArgs, '-q', '--report=json'], $files, $findings);
    report('PHPCompatibility', [
        "$vendor/bin/phpcs", '--runtime-set', 'installed_paths',
        "$vendor/phpcsstandards/phpcsutils,$vendor/phpcompatibility/php-compatibility",
        '--standard=PHPCompatibility', '--runtime-set', 'testVersion', "$minimum-8.6", '-q', '--report=json',
    ], $files, $findings);
    report('PHPStan', [
        "$vendor/bin/phpstan", 'analyse', '--memory-limit=512M', '--no-progress', '--error-format=json',
        '--configuration=' . __DIR__ . '/phpstan.php',
    ], $files, $findings);
    if ($mode === '--snapshot') {
        fwrite(STDERR, ob_get_clean());
    }
    return compareFindings($findings, $mode === '--snapshot');
}

try {
    $mode = $argv[1] ?? '';
    if ($argc > 2 || !in_array($mode, ['', '--snapshot', '--fix'], true)) {
        throw new RuntimeException('Usage: bash tools/quality [--snapshot|--fix]');
    }
    if ($mode === '--snapshot') {
        ob_start();
    }
    exit(check($mode) ? 0 : 1);
} catch (Throwable $error) {
    if (ob_get_level()) {
        fwrite(STDERR, ob_get_clean());
    }
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
