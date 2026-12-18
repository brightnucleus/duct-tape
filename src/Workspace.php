<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape;

use RuntimeException;

function selectRepositories(array $catalog, array $sets, array $names, bool $dependencies, bool $includeConsumers): array
{
    $index = packageIndex($catalog);
    $selected = [];
    foreach ($names as $input) {
        $members = str_starts_with($input, '@')
            ? ($sets[substr($input, 1)] ?? throw new RuntimeException("Unknown set $input. Check catalog/sets.json."))
            : [$input];
        foreach ($members as $member) {
            $name = $index[$member] ?? $member;
            if (!isset($catalog[$name])) {
                throw new RuntimeException("Unknown repository or Composer package $member. Run bin/duct-tape inventory.");
            }
            if ($name === 'duct-tape') {
                throw new RuntimeException('Manage the Duct Tape checkout separately.');
            }
            $selected[$name] = true;
        }
    }

    // Expand each direction from the original selection, not from the other direction's results.
    $roots = array_keys($selected);
    if ($dependencies) {
        $queue = $roots;
        for ($i = 0; $i < count($queue); $i++) {
            foreach ($catalog[$queue[$i]]['require'] ?? [] as $package => $constraint) {
                $name = $index[$package] ?? null;
                if ($name !== null && !isset($selected[$name])) {
                    $selected[$name] = true;
                    $queue[] = $name;
                }
            }
        }
    }
    if ($includeConsumers) {
        foreach ($roots as $root) {
            $paths = consumers($catalog, $root);
            foreach (array_keys($paths['runtime'] + $paths['transitive']) as $name) {
                $selected[$name] = true;
            }
        }
    }
    return array_intersect_key($catalog, $selected);
}

function workspace(string $command, array $arguments, array $catalog, array $sets, array $policy): int
{
    $names = [];
    $flags = [];
    $root = dirname(__DIR__, 2);
    while ($arguments) {
        $arg = array_shift($arguments);
        if ($command !== 'doctor' && ($arg === '--root' || str_starts_with($arg, '--root='))) {
            $root = $arg === '--root' ? array_shift($arguments) : substr($arg, 7);
            if ($root === null || $root === '' || str_starts_with($root, '-')) {
                throw new RuntimeException('Supply a workspace directory after --root.');
            }
        } elseif (in_array($arg, ['--dependencies', '--consumers'], true)
            || ($command === 'sync' && $arg === '--dry-run')
            || ($command === 'doctor' && $arg === '--github')) {
            $flags[$arg] = true;
        } elseif (str_starts_with($arg, '-')) {
            throw new RuntimeException("Unknown option $arg for $command. Run bin/duct-tape --help.");
        } else {
            $names[] = $arg;
        }
    }
    if (!$names && ($command === 'sync' || isset($flags['--dependencies']) || isset($flags['--consumers']))) {
        throw new RuntimeException('Select a repository, Composer package or named set such as @pilot.');
    }
    if (!$names && $command === 'status') {
        $names = array_diff(array_keys($catalog), ['duct-tape']);
    }
    $selection = selectRepositories($catalog, $sets, $names, isset($flags['--dependencies']), isset($flags['--consumers']));
    if ($command === 'doctor') {
        return doctor($selection, $policy, isset($flags['--github']));
    }

    gitVersion();
    $mode = isset($flags['--dry-run']) ? 'preview' : $command;
    $root = workspaceRoot($root);
    echo "Workspace $root ($mode)\n";
    $exitCode = 0;
    foreach ($selection as $name => $facts) {
        try {
            $result = checkout($root, $name, $facts, $mode);
            echo "$name  $result\n";
        } catch (CheckoutSkipped $skip) {
            echo "$name  skipped — ", $skip->getMessage(), "\n";
            if ($command === 'sync') {
                $exitCode = 1;
            }
        } catch (RuntimeException $error) {
            fwrite(STDERR, "$name  error — " . $error->getMessage() . "\n");
            $exitCode = 1;
        }
    }
    return $exitCode;
}
