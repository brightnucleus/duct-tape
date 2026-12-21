<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape;

use RuntimeException;

/** Run the trusted generator's real hooks. Keep plugins off throughout. */
function composer(string $cwd, array $env, array $arguments, ?string $failure = null): string
{
    $command = ['composer', '--no-plugins', '--no-interaction', '--no-ansi', ...$arguments];
    [$status, $output] = runTool($command, $cwd, $env, true);
    // Composer wraps diagnostics at the terminal width.
    $diagnostic = preg_replace('~\s+~', ' ', $output);
    if ($failure === null ? $status !== 0 : ($status === 0 || !str_contains($diagnostic, $failure))) {
        throw new RuntimeException("Unexpected Composer result in $cwd (exit $status).\n$output");
    }
    return $output;
}

function createProject(string $work, array $env, string $name, ?string $failure = null): string
{
    $repository = [
        'type' => 'path', 'url' => "$work/generator",
        'options' => ['symlink' => false, 'versions' => ['brightnucleus/boilerplate' => 'dev-master']],
    ];
    return composer($work, $env, [
        'create-project', '--prefer-dist', '--no-progress', '--repository=' . json_encode($repository, JSON_THROW_ON_ERROR),
        'brightnucleus/boilerplate', $name, 'dev-master',
    ], $failure);
}

/** Change only the defaults in a disposable copy using the generator's custom config option. */
function configure(string $directory, array $defaults): void
{
    $manifest = readJson("$directory/composer.json");
    $manifest['extra']['brightnucleus-boilerplate']['config-file'] = '_config/fixture.php';
    file_put_contents("$directory/composer.json", json_encode($manifest, JSON_THROW_ON_ERROR));
    $config = <<<'PHP'
<?php
$config = require __DIR__ . '/defaults.php';
foreach (%s as $key => $value) {
    $config['BrightNucleus']['Boilerplate']['Placeholders'][$key]['default'] = $value;
}
return $config;
PHP;
    file_put_contents("$directory/_config/fixture.php", sprintf($config, var_export($defaults, true)));
}

/** Stage only rendered templates in the disposable project's own index. */
function writeExamplePatch(array $source, array $example, string $target, string $patch): void
{
    $files = git($source['path'], ['ls-files', '-z', '--', '_templates/'], 'Cannot list templates.');
    $paths = [];
    foreach (explode("\0", rtrim($files, "\0")) as $template) {
        $path = preg_replace('/\.template$/D', '', substr($template, strlen('_templates/')));
        $file = "$target/$path";
        if ($path === '.github/workflows/refresh-example.yml' || !is_file($file) || realpath($file) !== $file) {
            throw new RuntimeException("Unexpected template output at $path.");
        }
        $paths[] = $path;
    }
    if (array_diff(['composer.json', '.github/workflows/testing.yml', '.github/workflows/code-quality.yml'], $paths)) {
        throw new RuntimeException('Missing required example templates.');
    }
    git($target, ['--literal-pathspecs', 'add', '--', ...$paths], 'Cannot stage generated files.');
    git($target, ['fetch', '--no-tags', '--depth=1', $example['path'], $example['head']], 'Cannot read example commit.');
    $result = dirname($target) . '/changes.patch';
    $args = ['diff', '--cached', '--binary', '--no-renames', "--output=$result", 'FETCH_HEAD'];
    git($target, $args, 'Cannot compare the generated example.');
    $output = fopen($patch, 'x');
    if (!$output || stream_copy_to_stream(fopen($result, 'rb'), $output) !== filesize($result)) {
        throw new RuntimeException("Cannot save $patch.");
    }
    fclose($output);
    echo filesize($patch) ? "Generated changes in $patch\n" : "Example Library is up to date.\n";
}
