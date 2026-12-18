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

/** Expand the package's explicit directories once for all four checks. */
function sources(\SimpleXMLElement $rules): array
{
    $files = [];
    foreach ($rules->file as $file) {
        $path = realpath(trim((string) $file));
        if (!$path || !str_starts_with($path, getcwd() . '/') || !is_dir($path)) {
            throw new RuntimeException("Expected a package source directory in <file>, got '$file'");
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
        throw new RuntimeException('List package source directories with <file> in phpcs.xml.dist');
    }
    ksort($files);
    return array_keys($files);
}

function report(string $label, array $command, array $files): bool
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
    ksort($report['files']);
    foreach ($report['files'] as $path => $file) {
        foreach ($file['messages'] as $message) {
            $rule = $message['source'] ?? $message['identifier'] ?? $label;
            printf("%s:%d [%s] %s\n", substr($path, strlen(getcwd()) + 1), $message['line'], $rule, $message['message']);
        }
    }
    foreach ($report['errors'] ?? [] as $error) {
        echo "$error\n";
    }
    echo "$label $issues findings (exit $exit)\n";
    return $exit === 0 && $issues === 0;
}

function check(): bool
{
    if (PHP_VERSION_ID < 80300) {
        throw new RuntimeException('Run the quality tools on PHP 8.3+ for multi-file lint');
    }
    foreach (['composer.json', 'vendor/autoload.php', 'phpcs.xml.dist'] as $file) {
        requiredFile($file);
    }
    $manifest = json_decode(file_get_contents('composer.json'), true, flags: JSON_THROW_ON_ERROR);
    $constraint = $manifest['require']['php'] ?? '';
    if (!preg_match('/^>=\s*(8\.([0-6]))(?:\.0)?$/D', $constraint, $matches)) {
        throw new RuntimeException("Review the package PHP minimum. Expected >=8.0 through >=8.6, got '$constraint'");
    }
    $minimum = $matches[1];
    putenv('BN_PHP_VERSION_ID=' . (80000 + 100 * (int) $matches[2]));

    $rules = simplexml_load_file('phpcs.xml.dist', options: LIBXML_NONET);
    $profiles = $rules ? $rules->xpath('rule[@ref="BrightNucleus" or @ref="BrightNucleusWordPress"]') : [];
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
    printf("%s · PHP files %d · PHP %s · target %s-8.6%s\n",
        $profile, count($files), PHP_VERSION, $minimum, $wp ? " · WordPress $wp" : '');
    [$exit, $lint] = run(['-d', 'error_reporting=-1', '-d', 'display_errors=stderr', '-l', ...$files]);
    if ($exit || substr_count($lint, 'No syntax errors detected in ') !== count($files)) {
        throw new RuntimeException("PHP lint failed\n$lint");
    }
    echo "PHP lint passed\n";
    $coding = report('PHPCS', [
        "$style/bin/phpcs", '--runtime-set', 'installed_paths', $standards,
        '--standard=phpcs.xml.dist', '-q', '--report=json',
    ], $files);
    $compatibility = report('PHPCompatibility', [
        "$vendor/bin/phpcs", '--runtime-set', 'installed_paths',
        "$vendor/phpcsstandards/phpcsutils,$vendor/phpcompatibility/php-compatibility",
        '--standard=PHPCompatibility', '--runtime-set', 'testVersion', "$minimum-8.6", '-q', '--report=json',
    ], $files);
    $analysis = report('PHPStan', [
        "$vendor/bin/phpstan", 'analyse', '--memory-limit=512M', '--no-progress', '--error-format=json',
        '--configuration=' . __DIR__ . '/phpstan.php',
    ], $files);
    return $coding && $compatibility && $analysis;
}

try {
    exit(check() ? 0 : 1);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
