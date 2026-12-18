<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

function verificationOptions(array $arguments, array $catalog): array
{
    $root = dirname(__DIR__, 2);
    $consumer = null;
    $fresh = false;
    $locals = $constraints = $classes = $command = [];
    while ($arguments) {
        $argument = array_shift($arguments);
        if ($argument === '--') {
            if (!$arguments) {
                throw new RuntimeException('Supply a test command after --.');
            }
            $command = $arguments;
            break;
        }
        if ($argument === '--fresh') {
            $fresh = true;
        } elseif (!str_starts_with($argument, '-') && $consumer === null) {
            $consumer = $argument;
        } elseif (preg_match('/^--(root|local|with|class)(?:=(.*))?$/D', $argument, $match)) {
            $value = $match[2] ?? array_shift($arguments);
            if ($value === null || $value === '' || str_starts_with($value, '-')) {
                throw new RuntimeException("Supply a value for --{$match[1]}.");
            }
            if ($match[1] === 'root') {
                $root = $value;
            } elseif ($match[1] === 'class') {
                [$name, $class] = array_pad(explode('=', $value, 2), 2, null);
                $repo = packageIndex($catalog)[$name] ?? $name;
                if (!$class || !isset($catalog[$repo]['package'])) {
                    throw new RuntimeException('Use --class repository=FullyQualifiedClass.');
                }
                $classes[$class] = $catalog[$repo]['package'];
            } elseif ($match[1] === 'local') {
                [$name, $version] = array_pad(explode('=', $value, 2), 2, null);
                if ($version !== null && !preg_match('/^v?\d+\.\d+\.\d+(?:-[a-z0-9.-]+)?$/iD', $version)) {
                    throw new RuntimeException('Supply a single simulated version, for example --local config=0.5.2.');
                }
                $locals[] = [$name, $version];
            } else {
                if (!preg_match('~^[a-z0-9_.-]+/[a-z0-9_.-]+:.+$~iD', $value)) {
                    throw new RuntimeException('Use --with vendor/package:constraint.');
                }
                $constraints[] = $value;
            }
        } else {
            throw new RuntimeException("Unexpected argument $argument. Put the test command after --.");
        }
    }
    if ($consumer === null) {
        throw new RuntimeException('Specify a consumer, for example bin/duct-tape verify view.');
    }
    if ($constraints && !$fresh) {
        throw new RuntimeException('Temporary --with constraints require --fresh.');
    }
    return [workspaceRoot($root), $consumer, $locals, $fresh, $constraints, $classes, $command];
}

/** Verification accepts local changes and topic branches. */
function projectSource(string $root, string $input, array $catalog): array
{
    $name = packageIndex($catalog)[$input] ?? $input;
    if (!isset($catalog[$name]['package']) || !preg_match('/^[a-z0-9_.-]+$/iD', $name)) {
        throw new RuntimeException("Unknown Composer project $input. Check bin/duct-tape inventory.");
    }
    $path = "$root/$name";
    if (!is_dir($path) || is_link($path)) {
        throw new RuntimeException("Missing independent checkout at $path. Use bin/duct-tape sync $name or check --root.");
    }
    verifyOrigin($path, $name);
    $package = $catalog[$name]['package'];
    $file = "$path/composer.json";
    if (!is_file($file) || is_link($file) || (readJson($file)['name'] ?? null) !== $package) {
        throw new RuntimeException("Expected $package in $file. Check the checkout and catalog.");
    }
    $head = git($path, ['rev-parse', '--verify', 'HEAD'], "Cannot read the revision of $name.");
    $dirty = git($path, ['status', '--porcelain', '--untracked-files=normal', '--ignore-submodules=none'],
        "Cannot read changes in $name.") !== '';
    return compact('package', 'path', 'head', 'dirty');
}

/** Copy the same working files into both roots before Composer or the test command can change them. */
function copyConsumer(string $source, array $directories, bool $fresh): void
{
    foreach ($directories as $directory) {
        if (!mkdir($directory, 0700)) {
            throw new RuntimeException("Cannot create $directory.");
        }
    }
    $files = git($source, ['ls-files', '-z', '--cached', '--others', '--exclude-standard', '--', '.', ':!vendor'],
        'Cannot list consumer files.');
    [$lockStatus] = runTool(['git', 'ls-files', '--error-unmatch', 'composer.lock'], $source);
    foreach (explode("\0", $files) as $file) {
        if ($file === '' || $file === 'auth.json' || ($file === 'composer.lock' && ($fresh || $lockStatus !== 0))) {
            continue;
        }
        $from = "$source/$file";
        if (!file_exists($from)) {
            continue; // Locally deleted file.
        }
        if (!is_file($from) || realpath($from) !== $from) {
            throw new RuntimeException("Cannot isolate a link or submodule at $file.");
        }
        foreach ($directories as $directory) {
            $to = "$directory/$file";
            if (!is_dir(dirname($to))) {
                mkdir(dirname($to), 0700, true);
            }
            if (!copy($from, $to)) {
                throw new RuntimeException("Cannot copy $file.");
            }
            chmod($to, is_executable($from) ? 0700 : 0600);
        }
    }
}

function removeVerificationRoot(string $root): void
{
    // Do not descend into Composer's symlinks to the original checkouts.
    if (is_link($root)) {
        unlink($root);
        return;
    }
    $files = new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS);
    foreach (new RecursiveIteratorIterator($files, RecursiveIteratorIterator::CHILD_FIRST) as $file) {
        $file->isDir() && !$file->isLink() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
    if (!rmdir($root)) {
        throw new RuntimeException("Could not remove temporary directory $root.");
    }
}

function verify(array $arguments, array $catalog): int
{
    [$root, $name, $requests, $fresh, $constraints, $classes, $command] = verificationOptions($arguments, $catalog);
    gitVersion();
    $consumer = projectSource($root, $name, $catalog);
    $locals = [];
    foreach ($requests as [$input, $version]) {
        $source = projectSource($root, $input, $catalog);
        $package = $source['package'];
        if ($package === $consumer['package'] || isset($locals[$package])) {
            throw new RuntimeException("Select $package only once, as either a consumer or a local dependency.");
        }
        $locals[$package] = $source + ['version' => $version];
    }

    $temp = realpath(sys_get_temp_dir());
    $work = $temp . '/duct-tape-' . bin2hex(random_bytes(8));
    if (!$temp || !mkdir($work, 0700)) {
        throw new RuntimeException('Cannot create a temporary Composer workspace.');
    }
    try {
        $directories = ['published' => "$work/published"];
        if ($locals) {
            $directories['local'] = "$work/local";
        }
        copyConsumer($consumer['path'], $directories, $fresh);
        $env = composerEnvironment($work);
        echo "Consumer {$consumer['package']} {$consumer['head']}", $consumer['dirty'] ? ' + working changes' : '',
            " from {$consumer['path']}\n";
        $published = installPublished($directories['published'], $constraints, $env);
        $paths = reportInstall($directories['published'], $published, []);
        verifyClasses($directories['published'], $classes, $paths, $env);
        if ($locals) {
            $local = installLocal($directories['local'], $directories['published'], $published, $locals, $constraints, $env);
            $paths = reportInstall($directories['local'], $local, $locals);
            verifyClasses($directories['local'], $classes, $paths, $env);
            reportDependencyChanges($published, $local, $locals);
        }

        $result = 0;
        if ($command) {
            foreach ($directories as $mode => $directory) {
                echo "Running in $mode ($directory)\n";
                [$code, $output] = runTool($command, $directory, $env, true);
                echo $output, "\n$mode exit $code\n";
                if ($code !== 0) {
                    $result = 1;
                }
            }
        }
        return $result;
    } finally {
        removeVerificationRoot($work);
    }
}
