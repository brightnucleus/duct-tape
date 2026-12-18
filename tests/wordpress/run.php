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
    $published = '/suite/plugins/published';
    $locked = installPublished($published, [], $env);
    reportInstall($published, $locked, []);
    $content = '/suite/plugins/content';
    reportInstall($content, installPublished($content, [], $env), []);
    if (getenv('BN_COLLECTION')) {
        $collection = projectSource('/workspace', 'collection', $catalog);
        echo "Experimental collection {$collection['head']}", $collection['dirty'] ? ' + working changes' : '', "\n";
    }
    if (!getenv('BN_LOCAL')) {
        return ['published'];
    }

    [$name, $version] = array_pad(explode('=', getenv('BN_LOCAL'), 2), 2, null);
    $source = projectSource('/workspace', $name, $catalog);
    $locals = [$source['package'] => $source + ['version' => $version]];
    $local = '/suite/plugins/local';
    mkdir($local);
    copy("$published/composer.json", "$local/composer.json");
    copy("$published/plugin.php", "$local/plugin.php");
    symlink("$published/views", "$local/views");
    $updated = installLocal($local, $published, $locked, $locals, [], $env);
    reportInstall($local, $updated, $locals);
    reportDependencyChanges($locked, $updated, $locals);
    return ['published', 'local'];
}

/** Each order needs a new process. PHP cannot unload the first plugin's classes. */
function testOrder(string $mode, string $first): bool
{
    $report = "/suite/$mode-$first.xml";
    $env = ['BN_MODE' => $mode, 'BN_FIRST' => $first] + getenv();
    echo "Running $mode, $first first\n";
    [$exit, $output] = runTool([
        PHP_BINARY, 'vendor/bin/phpunit', '--no-configuration', '--no-coverage', '--do-not-cache-result',
        '--bootstrap', __DIR__ . '/bootstrap.php', '--fail-on-risky', '--fail-on-incomplete', '--fail-on-skipped',
        '--log-junit', $report, __DIR__ . '/ConsumerTest.php',
    ], '/suite', $env, true);
    echo "$output\n";
    $xml = is_file($report) ? simplexml_load_file($report, options: LIBXML_NONET) : false;
    // PHPUnit includes captured diagnostics as system-out even on a passing case.
    $tests = $xml === false ? [] : $xml->xpath('//testcase');
    if ($exit !== 0 || count($tests) !== 1 || (string) $tests[0]['name'] !== 'testWordPressConsumer'
        || (int) $tests[0]['assertions'] < 1 || $xml->xpath('//failure|//error|//skipped')) {
        fwrite(STDERR, "Failed $mode, $first first (exit $exit). Expected one passing consumer test.\n");
        return false;
    }
    return true;
}

try {
    $ok = true;
    foreach (preparePlugins(composerEnvironment('/suite')) as $mode) {
        foreach (['render', 'content'] as $first) {
            $ok = testOrder($mode, $first) && $ok;
        }
    }
    exit($ok ? 0 : 1);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
