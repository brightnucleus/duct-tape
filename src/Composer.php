<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape;

use RuntimeException;

const COMPOSER = ['composer', '--no-plugins', '--no-scripts', '--no-interaction', '--no-ansi'];

function composerEnvironment(string $work): array
{
    $env = getenv();
    // Discard overrides such as COMPOSER, COMPOSER_NO_DEV and COMPOSER_IGNORE_PLATFORM_REQS.
    foreach (array_keys($env) as $key) {
        if (str_starts_with($key, 'COMPOSER') && !in_array($key, ['COMPOSER_CACHE_DIR', 'COMPOSER_DISABLE_NETWORK'], true)) {
            unset($env[$key]);
        }
    }
    $env['COMPOSER_HOME'] = "$work/home";
    $env['COMPOSER_VENDOR_DIR'] = 'vendor';
    $env['COMPOSER_BIN_DIR'] = 'vendor/bin';
    [$code, $version] = runTool([...COMPOSER, '--version'], $work, $env);
    if ($code || !preg_match('/Composer version (\S+)/i', $version, $match) || version_compare($match[1], '2.9.0', '<')) {
        throw new RuntimeException('Install Composer 2.9 or later for advisory blocking during resolution.');
    }
    echo 'PHP ', PHP_VERSION, ", Composer {$match[1]} (plugins and scripts disabled)\n";
    return $env;
}

function runComposer(string $directory, array $arguments, array $env, array $constraints = []): void
{
    $temporary = array_map(fn($constraint) => "--with=$constraint", $constraints);
    $command = [...COMPOSER, ...$arguments, ...$temporary, '--prefer-dist', '--no-progress'];
    [$code, $output] = runTool($command, $directory, $env, true);
    if ($code !== 0) {
        throw new RuntimeException(basename($directory) . " Composer {$arguments[0]} failed (exit $code).\n$output");
    }
}

/** Index both dependency sections, since test tools must also stay isolated. */
function lockedPackages(string $directory): array
{
    $file = "$directory/composer.lock";
    if (!is_file($file)) {
        throw new RuntimeException('Composer did not produce a lockfile. Cannot verify the installed packages.');
    }
    $lock = readJson($file);
    return array_column(array_merge($lock['packages'], $lock['packages-dev'] ?? []), null, 'name');
}

function installPublished(string $directory, array $constraints, array $env): array
{
    $manifest = readJson("$directory/composer.json");
    foreach ($manifest['repositories'] ?? [] as $repository) {
        if (($repository['type'] ?? null) === 'path') {
            throw new RuntimeException('The consumer already declares a path repository. A published control needs published dependencies.');
        }
    }
    if (is_file("$directory/composer.lock")) {
        foreach (lockedPackages($directory) as $package) {
            if (($package['dist']['type'] ?? null) === 'path') {
                throw new RuntimeException('The tracked lock contains a path repository. Use --fresh to test published dependencies.');
            }
        }
        echo "Published install from tracked lock\n";
        runComposer($directory, ['install'], $env);
    } else {
        echo 'Published fresh solve', $constraints ? ' with ' . implode(', ', $constraints) : '', "\n";
        runComposer($directory, ['update'], $env, $constraints);
    }
    return lockedPackages($directory);
}

/** A branch name alone cannot establish equivalence to a published release. */
function localRepository(array $source, array $published): array
{
    $package = $source['package'];
    $options = ['symlink' => true];
    $version = $source['version'];
    $label = 'Composer-inferred version';
    if ($version !== null) {
        $label = "simulated $version";
    } elseif (!$source['dirty'] && ($published['source']['reference'] ?? null) === $source['head']) {
        $tags = git($source['path'], ['tag', '--points-at', 'HEAD'], "Cannot read tags for $package.");
        $release = ltrim($published['version'], 'v');
        if (preg_match('/^\d+\.\d+\.\d+$/D', $release) && array_intersect([$release, "v$release"], explode("\n", $tags))) {
            $version = $published['version'];
            $label = "verified tag $version";
        }
    }
    if ($version !== null) {
        $options['versions'] = [$package => $version];
    }
    echo "$package $label at {$source['head']}", $source['dirty'] ? ' + working changes' : '', "\n";
    return ['type' => 'path', 'url' => $source['path'], 'options' => $options];
}

function installLocal(string $directory, string $control, array $published, array $locals, array $constraints, array $env): array
{
    $file = "$directory/composer.json";
    // Preserve JSON objects, including empty require sections, when editing only this copy.
    $manifest = json_decode(file_get_contents($file), false, flags: JSON_THROW_ON_ERROR);
    $repositories = [];
    foreach ($locals as $name => $source) {
        if (!isset($published[$name])) {
            throw new RuntimeException("$name is absent from the published dependency graph. Check the selected consumer.");
        }
        $repositories[] = localRepository($source, $published[$name]);
    }
    foreach ($manifest->repositories ?? [] as $key => $repository) {
        $repositories[] = $repository === false ? [$key => false] : $repository;
    }
    $manifest->repositories = $repositories;
    $json = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    if (!copy("$control/composer.lock", "$directory/composer.lock") || file_put_contents($file, $json) === false) {
        throw new RuntimeException('Cannot prepare the local consumer.');
    }
    echo "Local install from published lock, updating only ", implode(', ', array_keys($locals)), "\n";
    runComposer($directory, ['update', ...array_keys($locals)], $env, $constraints);
    return lockedPackages($directory);
}

function packageReference(array $package): string
{
    return $package['source']['reference'] ?? $package['dist']['reference'] ?? 'no source reference';
}

function reportInstall(string $directory, array $locked, array $locals): array
{
    $paths = [];
    $metadata = readJson("$directory/vendor/composer/installed.json");
    $installed = array_column($metadata['packages'], null, 'name');
    foreach ($locals as $name => $source) {
        if (!isset($installed[$name], $locked[$name])) {
            throw new RuntimeException("Expected local $name is missing from this install.");
        }
    }
    foreach ($locked as $name => $package) {
        $actual = $installed[$name] ?? null;
        if (!$actual || $actual['version'] !== $package['version']) {
            throw new RuntimeException("The installed version of $name differs from the lock.");
        }
        if (($package['type'] ?? '') === 'metapackage' && !isset($locals[$name])) {
            continue;
        }
        $path = isset($actual['install-path']) ? realpath("$directory/vendor/composer/" . $actual['install-path']) : false;
        $reference = packageReference($package);
        if (isset($locals[$name])) {
            $source = $locals[$name];
            if (($package['dist']['type'] ?? null) !== 'path' || ($actual['dist']['type'] ?? null) !== 'path'
                || $path !== $source['path'] || realpath($package['dist']['url']) !== $path) {
                throw new RuntimeException("Expected local $name at {$source['path']}. Rejecting fallback to another source.");
            }
            $reference = git($path, ['rev-parse', 'HEAD'], "Cannot verify the revision of $name.");
            if ($reference !== $source['head'] || (is_dir("$path/.git") && $package['dist']['reference'] !== $reference)) {
                throw new RuntimeException("The local revision of $name changed during the install.");
            }
        } elseif (!$path || !str_starts_with($path, "$directory/vendor/") || ($package['dist']['type'] ?? null) === 'path') {
            throw new RuntimeException("Unexpected install path for $name in " . basename($directory) . '.');
        }
        $paths[$name] = $path;
        if (!in_array($name, $metadata['dev-package-names'] ?? [], true)
            || isset($locals[$name]) || str_starts_with($name, 'brightnucleus/') || $name === 'phpunit/phpunit') {
            echo "  $name {$package['version']} $reference at $path\n";
        }
    }
    return $paths;
}

/** Run each probe in its own PHP process so autoloaders cannot leak between installs. */
function verifyClasses(string $directory, array $classes, array $paths, array $env): void
{
    $probe = <<<'PHP'
require 'vendor/autoload.php';
$file = (new ReflectionClass($argv[1]))->getFileName();
echo "\0", $file;
PHP;
    foreach ($classes as $class => $package) {
        if (!isset($paths[$package])) {
            throw new RuntimeException("Cannot check $class. $package is absent from the install.");
        }
        [$code, $output] = runTool([PHP_BINARY, '-r', $probe, '--', $class], $directory, $env, true);
        // Loading a class can emit deprecations. NUL separates those messages from the path.
        [$messages, $file] = array_pad(explode("\0", $output, 2), 2, '');
        if ($messages !== '') {
            fwrite(STDERR, rtrim($messages) . "\n");
        }
        $actual = !$code && $file !== '' ? realpath($file) : false;
        if (!$actual || !str_starts_with($actual, $paths[$package] . '/')) {
            throw new RuntimeException("Expected $class from {$paths[$package]}. PHP reported $file");
        }
        echo "  Loaded $class from $actual\n";
    }
}

function reportDependencyChanges(array $published, array $local, array $locals): void
{
    $identify = fn($package) => $package ? "{$package['version']} " . packageReference($package) : 'absent';
    foreach (array_diff_key($published + $local, $locals) as $name => $package) {
        $old = $identify($published[$name] ?? null);
        $new = $identify($local[$name] ?? null);
        if ($old !== $new) {
            echo "Additional dependency change for $name from $old to $new\n";
        }
    }
}
