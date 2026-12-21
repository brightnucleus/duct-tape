<?php declare(strict_types=1);

// Independently compare both installed indexes with the two reviewed Apache snapshots.
use BrightNucleus\MimeTypes\MimeTypes;

require 'vendor/autoload.php';

function apacheMap(string $file, string $digest): array
{
    $path = realpath($file);
    $source = $path && is_file($path) ? file_get_contents($path) : false;
    if ($source === false || hash('sha256', $source) !== $digest) {
        throw new RuntimeException("Expected the pinned Apache input at $file.");
    }

    $types = $extensions = [];
    foreach (explode("\n", $source) as $line) {
        $fields = preg_split('/\s+/', trim(explode('#', $line, 2)[0]));
        $type = array_shift($fields);
        foreach ($fields as $extension) {
            $types[$type][] = $extension;
            $extensions[$extension][] = $type;
        }
    }
    // Only the index keys are sorted. Each result must retain its source order.
    ksort($types, SORT_STRING);
    ksort($extensions, SORT_STRING);
    return ['mime-types' => $types, 'extensions' => $extensions];
}

if ($argc !== 3) {
    throw new RuntimeException('Pass the 2017 and Apache 2.4.72 mime.types files in that order.');
}
$old = apacheMap($argv[1], 'ce95e59e1f7fed0ebda42b61de49d213f85ed31b73214cccf08b47cb98f81814');
$current = apacheMap($argv[2], 'f0aca42aa6ae1ea0c856e363d45a6abd67b3afe1bd59e64f256c5610fc84505b');
$installed = require MimeTypes::getLocation() . '.php';
if ($installed !== $current) {
    throw new RuntimeException('Bundled indexes or list order differ from Apache 2.4.72.');
}

foreach ($current as $index => $entries) {
    $added = array_diff_key($entries, $old[$index]);
    printf("%s · %d keys, %d added\n", $index, count($entries), count($added));
    foreach (array_keys($entries + $old[$index]) as $key) {
        $actual = $index === 'extensions'
            ? MimeTypes::getTypesForExtension((string) $key)
            : MimeTypes::getExtensionsForType($key);
        if ($actual !== ($entries[$key] ?? false)) {
            throw new RuntimeException("Unexpected lookup for $key.");
        }
        if (isset($old[$index][$key]) && $old[$index][$key] !== $actual) {
            $before = implode(', ', $old[$index][$key]);
            printf("%s  %s -> %s\n", $key, $before, $actual === false ? 'fallback' : implode(', ', $actual));
        }
    }
}
echo "Both installed indexes and all lookup results match the reviewed Apache map.\n";
