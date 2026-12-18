<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape;

use RuntimeException;

/** Run tools without a shell or prompts. Keep Git and authentication errors private by default. */
function runTool(array $command, ?string $directory = null, ?array $env = null, bool $includeErrors = false): array
{
    if (!function_exists('proc_open')) {
        throw new RuntimeException('Enable proc_open in the PHP CLI configuration.');
    }
    $env ??= getenv();
    // In particular, a call from a Git hook must not address its parent's index.
    foreach (['GIT_DIR', 'GIT_COMMON_DIR', 'GIT_WORK_TREE', 'GIT_INDEX_FILE', 'GIT_OBJECT_DIRECTORY',
        'GIT_ALTERNATE_OBJECT_DIRECTORIES', 'GIT_NAMESPACE', 'GIT_PREFIX'] as $key) {
        unset($env[$key]);
    }
    $env['GIT_OPTIONAL_LOCKS'] = '0';
    $env['GIT_TERMINAL_PROMPT'] = '0';
    $env['GIT_NO_REPLACE_OBJECTS'] = '1';
    $pipes = [];
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => $includeErrors ? ['redirect', 1] : ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w'],
    ];
    $process = @proc_open($command, $descriptors, $pipes, $directory ?? dirname(__DIR__), $env);
    if (!$process) {
        return [127, ''];
    }
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    return [proc_close($process), rtrim($output, "\r\n")];
}

function gitVersion(): string
{
    [$code, $version] = runTool(['git', '--version']);
    if ($code || !preg_match('/git version (\d+\.\d+)/', $version, $match) || version_compare($match[1], '2.29', '<')) {
        throw new RuntimeException('Install Git 2.29 or later on PATH for safe fetch options.');
    }
    return $version;
}

/** Composer is a development check. Cloning and reporting only need Git and the PHP CLI. */
function doctor(array $selection, array $policy, bool $github): int
{
    echo 'PHP ', PHP_VERSION, ' CLI', "\n";
    $issues = [];
    try {
        echo gitVersion(), "\n";
    } catch (RuntimeException $error) {
        $issues[] = $error->getMessage();
    }
    [$code, $version] = runTool(['composer', '--no-plugins', '--no-scripts', '--no-ansi', '--no-interaction', '--version']);
    if ($code || !preg_match('/Composer version (\S+)/i', $version, $match)) {
        $issues[] = 'Install Composer on PATH and check composer --version.';
    } else {
        echo "Composer {$match[1]}\n";
    }

    $required = [];
    $checks = [];
    foreach ($selection as $name => $facts) {
        foreach (['require', 'require-dev'] as $scope) {
            foreach ($facts[$scope] ?? [] as $package => $constraint) {
                if (str_starts_with($package, 'ext-')) {
                    $required[substr($package, 4)][] = "$name $scope $constraint";
                }
            }
        }
        foreach ($policy['repositories'][$name]['checkExtensions'] ?? [] as $extension) {
            $checks[$extension][] = $name;
        }
    }
    foreach ($required + $checks as $extension => $sources) {
        $detail = "ext-$extension (" . implode(', ', $sources) . ')';
        if (extension_loaded($extension)) {
            echo "Loaded $detail\n";
        } elseif (isset($required[$extension])) {
            $issues[] = "Enable $detail in the CLI configuration shown by php --ini.";
        } else {
            echo "Review $detail. Enable it for the affected code paths. See php --ini.\n";
        }
    }

    if ($github) {
        $targets = $selection ?: ['' => []];
        foreach ($targets as $name => $facts) {
            $path = $name === '' ? 'orgs/brightnucleus' : "repos/brightnucleus/$name";
            [$code, $identity] = runTool(['gh', 'api', $path, '--jq', $name === '' ? '.login' : '.id']);
            if ($code === 127) {
                $issues[] = 'Install GitHub CLI (gh) on PATH and check gh auth status.';
                break;
            }
            if ($code || $identity !== (string) ($facts['id'] ?? 'brightnucleus')) {
                $issues[] = "Cannot verify $path. Check gh auth status, repository access and the catalog.";
            } else {
                echo "GitHub access verified for $path\n";
            }
        }
    }
    foreach ($issues as $message) {
        fwrite(STDERR, "$message\n");
    }
    return $issues ? 1 : 0;
}
