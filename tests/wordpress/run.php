<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape;

use Throwable;

foreach (['GitHub', 'Inventory', 'Environment', 'Checkout', 'Composer', 'Verify'] as $file) {
    require __DIR__ . "/../../src/$file.php";
}

/** Use the same tagged control and limited Composer update as bin/duct-tape verify. */
function preparePlugins(array $env): array
{
    $catalog = readJson(__DIR__ . '/../../catalog/repositories.json');
    [$name, $version] = array_pad(explode('=', (string) getenv('BN_LOCAL'), 2), 2, null);
    $plugins = $name === 'settings' ? ['settings'] : ['published', 'content'];
    foreach ($plugins as $plugin) {
        $directory = "/suite/plugins/$plugin";
        $locks[$plugin] = installPublished($directory, [], $env);
        reportInstall($directory, $locks[$plugin], []);
    }
    if (getenv('BN_COLLECTION')) {
        $collection = projectSource('/workspace', 'collection', $catalog);
        echo "Experimental collection {$collection['head']}", $collection['dirty'] ? ' + working changes' : '', "\n";
    }
    if ($name === '') {
        return ['published' => null];
    }

    $source = projectSource('/workspace', $name, $catalog);
    $source['version'] = $version;
    $locals = [$source['package'] => $source];
    $targets = match ($name) {
        'config' => ['published' => 'local', 'content' => 'local_content'],
        'custom-content' => ['content' => 'local'],
        'settings' => ['settings' => 'local'],
        default => ['published' => 'local'],
    };
    foreach ($targets as $plugin => $target) {
        $published = "/suite/plugins/$plugin";
        $locked = $locks[$plugin];
        $local = "/suite/plugins/$target";
        mkdir($local);
        copy("$published/composer.json", "$local/composer.json");
        if ($plugin !== 'settings') {
            copy("$published/plugin.php", "$local/plugin.php");
        }
        if ($plugin === 'published') {
            symlink("$published/views", "$local/views");
        }
        $updated = installLocal($local, $published, $locked, $locals, [], $env);
        reportInstall($local, $updated, $locals);
        reportDependencyChanges($locked, $updated, $locals);
    }
    // Both plugins ship Config. Check either one upgrading first as well as a coordinated update.
    if ($name === 'config') {
        return ['published' => null, 'render_only' => $source, 'content_only' => $source, 'local' => $source];
    }
    return ['published' => null, 'local' => $source];
}

/** Each load order or optional dependency set needs a fresh process. */
function testConsumer(string $mode, string $variant, string $suite): bool
{
    $report = "/suite/$mode-$variant.xml";
    $env = ['BN_MODE' => $mode, 'BN_FIRST' => $variant] + getenv();
    $invoker = explode('=', (string) getenv('BN_LOCAL'))[0] === 'invoker';
    $label = $suite === 'SettingsTest' ? $variant : "$variant first";
    echo "Running $mode, $label\n";
    [$exit, $output] = runTool([
        PHP_BINARY, ...($invoker ? ['-d', 'disable_functions=_'] : []),
        'vendor/bin/phpunit', '--no-configuration', '--no-coverage', '--do-not-cache-result',
        '--bootstrap', __DIR__ . '/bootstrap.php', '--fail-on-risky', '--fail-on-incomplete', '--fail-on-skipped',
        '--log-junit', $report, __DIR__ . "/$suite.php",
    ], '/suite', $env, true);
    echo "$output\n";
    $xml = is_file($report) ? simplexml_load_file($report, options: LIBXML_NONET) : false;
    // PHPUnit includes captured diagnostics as system-out even on a passing case.
    $tests = $xml === false ? [] : $xml->xpath('//testcase');
    if ($exit !== 0 || count($tests) !== 1 || (string) $tests[0]['name'] !== 'testWordPressConsumer'
        || (int) $tests[0]['assertions'] < 1 || $xml->xpath('//failure|//error|//skipped')) {
        fwrite(STDERR, "Failed $mode, $label (exit $exit). Expected one passing consumer test.\n");
        return false;
    }
    return true;
}

try {
    $start = hrtime(true);
    $env = composerEnvironment('/suite');
    $plugins = preparePlugins($env);
    $ok = true;
    foreach (array_keys($plugins) as $mode) {
        if (($plugins['local']['package'] ?? '') === 'brightnucleus/settings') {
            $ok = testConsumer($mode, 'with_assets', 'SettingsTest') && $ok;
            $directory = $mode === 'local' ? '/suite/plugins/local' : '/suite/plugins/settings';
            runComposer($directory, ['install', '--no-dev'], $env);
            $ok = testConsumer($mode, 'without_assets', 'SettingsTest') && $ok;
        } else {
            foreach (['render', 'content'] as $first) {
                $ok = testConsumer($mode, $first, 'ConsumerTest') && $ok;
            }
        }
    }
    if ($ok && getenv('BN_BENCHMARK')) {
        require __DIR__ . '/../../benchmarks/compare.php';
        $base = '/suite/plugins/published';
        $candidate = isset($plugins['local']) ? '/suite/plugins/local' : $base;
        compareBenchmarks('/suite/results', compact('base', 'candidate'), $plugins['local'] ?? null, [
            'wordpress' => true,
            'command' => trim(getenv('BN_COMMAND')),
            'duct_tape' => getenv('BN_COMMIT'),
            'duct_tape_dirty' => (bool) getenv('BN_DIRTY'),
            'content_dependencies' => benchmarkDependencies('/suite/plugins/content'),
            'setup_seconds' => [
                'install_including_downloads' => (int) getenv('BN_BUILD_SECONDS'),
                'database_startup' => (int) getenv('BN_DB_SECONDS'),
                'install_and_tests' => (hrtime(true) - $start) / 1e9,
            ],
        ]);
    }
    exit($ok ? 0 : 1);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
