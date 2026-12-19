<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape;

use RuntimeException;

function readJson(string $path): array
{
    return json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
}

/** Only simple lower bounds can be compared without interpreting Composer ranges. */
function nextReleasePhp(?string $constraint, string $floor): array
{
    if ($constraint === null) {
        return ['minimum' => $floor, 'action' => 'declare'];
    }
    if (!preg_match('/^>=\s*(\d+\.\d+(?:\.\d+)?)$/D', trim($constraint), $match)) {
        return ['minimum' => null, 'action' => 'review', 'floor' => $floor];
    }
    if (version_compare($match[1], $floor, '<')) {
        return ['minimum' => $floor, 'action' => 'raise'];
    }
    return ['minimum' => $match[1], 'action' => 'keep'];
}

function supportFor(string $name, array $facts, array $policy): array
{
    $choice = $policy['repositories'][$name] ?? ['role' => 'unclassified', 'support' => 'undecided'];
    if ($facts['archived']) {
        $choice['support'] = 'archived';
    } elseif (isset($facts['package'], $facts['tag'])) {
        $choice['nextReleasePhp'] = nextReleasePhp($facts['require']['php'] ?? null, $policy['nextReleasePhpFloor']);
    }
    if ($choice['support'] === 'maintained' && isset($facts['package'])) {
        $php = $policy['maintained']['php'];
        $choice['php'] = [
            'minimum' => isset($facts['require']['php']) ? $php['whenDeclared'] : $php['whenMissing'],
            'testThrough' => $php['testThrough'],
        ];
        $choice['proposedTargets'] = $policy['maintained']['proposedTargets'];
        if (empty($choice['wordpress'])) {
            unset($choice['proposedTargets']['wordpress']);
        }
    }
    return $choice;
}

function packageIndex(array $catalog): array
{
    $index = [];
    foreach ($catalog as $repo => $facts) {
        if (isset($facts['package'])) {
            $name = $facts['package'];
            if (isset($index[$name])) {
                throw new RuntimeException("Duplicate package $name in {$index[$name]} and $repo.");
            }
            $index[$name] = $repo;
        }
    }
    return $index;
}

/** One shortest runtime path per consumer. Development requirements are local to the root. */
function consumers(array $catalog, string $repo): array
{
    $index = packageIndex($catalog);
    $reverse = [];
    foreach ($catalog as $consumer => $facts) {
        foreach (['require', 'require-dev'] as $scope) {
            foreach ($facts[$scope] ?? [] as $package => $constraint) {
                if (isset($index[$package])) {
                    $reverse[$scope][$index[$package]][$consumer] = $constraint;
                }
            }
        }
    }

    $paths = [$repo => [$repo]];
    $queue = [$repo];
    for ($i = 0; $i < count($queue); $i++) {
        $current = $queue[$i];
        foreach ($reverse['require'][$current] ?? [] as $next => $constraint) {
            if (!isset($paths[$next])) {
                $paths[$next] = [...$paths[$current], $next];
                $queue[] = $next;
            }
        }
    }
    unset($paths[$repo]);
    return [
        'runtime' => $reverse['require'][$repo] ?? [],
        'development' => $reverse['require-dev'][$repo] ?? [],
        'transitive' => array_filter($paths, fn($path) => count($path) > 2),
    ];
}

function changes(array $previous, array $current): array
{
    $oldNames = array_flip(array_map(fn($row) => $row['id'], $previous));
    $messages = [];
    foreach ($current as $name => $facts) {
        $old = $oldNames[$facts['id']] ?? null;
        if ($old === null) {
            $messages[] = "Added $name";
            continue;
        }
        if ($old !== $name) {
            $messages[] = "Renamed $old to $name. Check the support entry.";
        }
        if ($previous[$old]['archived'] !== $facts['archived']) {
            $messages[] = ($facts['archived'] ? 'Archived ' : 'Unarchived ') . $name;
        } elseif ($previous[$old] !== $facts) {
            $messages[] = "Updated $name";
        }
    }
    return $messages;
}

function refresh(string $file, callable $api): array
{
    $previous = is_file($file) ? readJson($file) : [];
    $current = [];
    foreach (discover($previous, $api) as $name => $repo) {
        try {
            $current[$name] = repositoryFacts($repo, $api);
        } catch (\Throwable $error) {
            throw new RuntimeException("$name — " . $error->getMessage(), 0, $error);
        }
    }
    packageIndex($current);
    $messages = changes($previous, $current);
    if ($messages === []) {
        return [];
    }

    // Only replace the last complete snapshot after every read and validation succeeds.
    $json = json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
    $temp = tempnam(dirname($file), 'inventory-');
    try {
        if (file_put_contents($temp, $json) !== strlen($json) || !rename($temp, $file)) {
            throw new RuntimeException("Could not save $file.");
        }
    } finally {
        if (is_file($temp)) {
            unlink($temp);
        }
    }
    return $messages;
}
