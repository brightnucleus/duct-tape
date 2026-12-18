<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape;

use RuntimeException;

require __DIR__ . '/../src/Environment.php';
require __DIR__ . '/../src/Checkout.php';
require __DIR__ . '/../src/Inventory.php';
require __DIR__ . '/../src/Composer.php';
require __DIR__ . '/../src/Verify.php';

function check(bool $passed, string $message): void
{
    if (!$passed) {
        throw new RuntimeException($message);
    }
    echo "ok - $message\n";
}

function invoke(array $arguments, int $expected = 0): string
{
    [$code, $output] = runTool([PHP_BINARY, __DIR__ . '/../bin/duct-tape', ...$arguments], includeErrors: true);
    if ($code !== $expected) {
        throw new RuntimeException(implode(' ', $arguments) . " exited $code instead of $expected\n$output");
    }
    return $output;
}

function compare(string $root, array $arguments, int $expected = 0): string
{
    $output = invoke(['verify', '--root', $root, ...$arguments], $expected);
    if (glob("$root/runs/duct-tape-*")) {
        throw new RuntimeException('An install survived verification.');
    }
    return $output;
}

function checkoutState(string $directory): array
{
    $files = ['composer.json', 'composer.lock', 'vendor/sentinel'];
    return [
        git($directory, ['status', '--porcelain', '--untracked-files=all'], 'Cannot read status.'),
        git($directory, ['diff', 'HEAD', '--binary'], 'Cannot compare the checkout.'),
        is_dir("$directory/vendor") ? scandir("$directory/vendor") : [],
        array_map(fn($file) => is_file("$directory/$file") ? hash_file('sha256', "$directory/$file") : null, $files),
    ];
}

function fixtureCommit(string $directory): string
{
    git($directory, ['add', '.'], 'Cannot stage fixture.');
    git($directory, ['-c', 'user.name=Fixture', '-c', 'user.email=fixture@example.test', 'commit', '-qm', 'Fixture'], 'Cannot commit fixture.');
    return git($directory, ['rev-parse', 'HEAD'], 'Cannot get fixture revision.');
}

function offlineChecks(string $root): void
{
    putenv('COMPOSER_DISABLE_NETWORK=1');
    putenv('GIT_ALLOW_PROTOCOL=file');
    putenv('GIT_CONFIG_NOSYSTEM=1');
    putenv("GIT_CONFIG_GLOBAL=$root/gitconfig");
    $config = "$root/config";
    $view = "$root/view";
    foreach (['view', 'config'] as $name) {
        mkdir("$root/$name");
        git("$root/$name", ['init', '-q', '-b', 'main'], 'Cannot init fixture.');
        git("$root/$name", ['remote', 'add', 'origin', "https://github.com/brightnucleus/$name.git"], 'Cannot add fixture origin.');
        file_put_contents("$root/$name/.gitignore", "vendor/\n");
    }
    $library = ['name' => 'brightnucleus/config', 'autoload' => ['psr-4' => ['Fixture\\' => 'src/']]];
    file_put_contents("$config/composer.json", json_encode($library));
    mkdir("$config/src");
    file_put_contents("$config/src/Value.php", "<?php namespace Fixture; class Value { const VALUE = 'published'; }");
    file_put_contents("$config/src/Noisy.php", '<?php namespace Fixture; fwrite(STDERR, "Autoload notice\n"); class Noisy {}');
    file_put_contents("$config/src/Plugin.php", "<?php throw new RuntimeException('Plugin execution was enabled.');");
    $head = fixtureCommit($config);
    git($config, ['tag', 'v0.5.1'], 'Cannot tag the fixture.');
    git($config, ['archive', '--format=zip', "--output=$root/config.zip", 'HEAD'], 'Cannot archive the fixture.');
    $archive = ['type' => 'zip', 'url' => "file://$root/config.zip", 'reference' => $head];
    $published = $library + ['source' => ['type' => 'git', 'url' => 'https://github.com/brightnucleus/config.git', 'reference' => $head],
        'dist' => $archive];
    $plugin = [
        'name' => 'fixture/plugin', 'version' => '1.0.0', 'type' => 'composer-plugin', 'dist' => $archive,
        'require' => ['composer-plugin-api' => '^2'], 'extra' => ['class' => 'Fixture\\Plugin'], 'autoload' => ['classmap' => ['src/Plugin.php']],
    ];
    $manifest = [
        'name' => 'brightnucleus/view',
        'require' => ['brightnucleus/config' => '^0.5', 'fixture/plugin' => '^1'],
        'repositories' => [
            ['type' => 'package', 'package' => [
                $published + ['version' => 'v0.5.1'], $published + ['version' => 'v0.5.2'],
                $published + ['version' => 'dev-main'], $plugin,
            ]],
            ['packagist.org' => false],
        ],
        'config' => ['allow-plugins' => ['fixture/plugin' => true]],
        'scripts' => ['post-install-cmd' => '@php -r "exit(12);"', 'post-update-cmd' => '@php -r "exit(13);"'],
    ];
    file_put_contents("$view/composer.json", json_encode($manifest));
    file_put_contents("$view/probe.php", <<<'PROBE'
<?php
require 'vendor/autoload.php';
echo 'Value ', Fixture\Value::VALUE, ' from ', (new ReflectionClass(Fixture\Value::class))->getFileName(), "\n";
PROBE);
    runComposer($view, ['update', '--no-install', '--with=brightnucleus/config:0.5.1'], composerEnvironment($root));
    fixtureCommit($view);
    foreach ([$config, $view] as $path) {
        mkdir("$path/vendor");
        file_put_contents("$path/vendor/sentinel", random_bytes(32));
    }
    putenv("COMPOSER_VENDOR_DIR=$view/vendor");
    putenv("COMPOSER=$view/composer.json");
    $original = [checkoutState($view), checkoutState($config)];
    $probe = ['--class', 'config=Fixture\\Value', '--', PHP_BINARY, 'probe.php'];
    $output = compare($root, ['view', '--local', 'brightnucleus/config', ...$probe]);
    check(str_contains($output, 'verified tag v0.5.1') && str_contains($output, "Value published from $config/src/Value.php")
        && str_contains($output, '/published/vendor/brightnucleus/config/src/Value.php'), 'Tracked lock and matching tag load the same class from independent locations');
    check(substr_count($output, 'exit 0') === 2, 'Composer scripts and an explicitly allowed plugin stayed disabled');
    $noisy = compare($root, ['view', '--class', 'config=Fixture\\Noisy']);
    check(str_contains($noisy, 'Autoload notice') && str_contains($noisy, 'Loaded Fixture\\Noisy from '),
        'Class verification preserves diagnostics separately from the reflected file path');
    $fresh = compare($root, ['view', '--fresh', ...$probe]);
    check(str_contains($fresh, 'brightnucleus/config v0.5.2') && str_contains($fresh, 'Published fresh solve'), 'Fresh resolution ignores the tracked lock in the disposable root only');
    check(str_contains(compare($root, ['view', '--local', 'exceptions'], 1), 'Missing independent checkout'), 'An absent local clone cannot fall back to a release');
    $conflict = compare($root, ['view', '--local', 'config=0.6.0'], 1);
    check(str_contains($conflict, '^0.5') && str_contains($conflict, '0.6.0') && str_contains($conflict, 'failed'), 'Pre-1.0 conflicts retain the solver evidence');
    $narrow = compare($root, ['view', '--fresh', '--with', 'brightnucleus/config:0.5.1', '--local', 'config=0.5.3'], 1);
    check(str_contains($narrow, 'local Composer update failed') && str_contains($narrow, '0.5.1'), 'Temporary constraints apply to both solves');
    check($original === [checkoutState($view), checkoutState($config)], 'Manifest, tracked lock, vendor files and Git status survive success and failure');

    file_put_contents("$config/src/Value.php", "<?php namespace Fixture; class Value { const VALUE = 'changed'; }");
    file_put_contents("$view/untracked.php", "<?php exit(7);");
    $dirty = [checkoutState($view), checkoutState($config)];
    $inferred = compare($root, ['view', '--local', 'config'], 1);
    check(str_contains($inferred, 'Composer-inferred version') && !str_contains($inferred, 'verified tag'),
        'Dirty checkouts never borrow a release version from their base commit');
    $output = compare($root, ['view', '--local=config=0.5.3', ...$probe]);
    check(str_contains($output, 'simulated 0.5.3') && str_contains($output, 'Value published from ')
        && str_contains($output, "Value changed from $config/"), 'A simulated version exposes working changes only in the local install');
    $failed = compare($root, ['view', '--local', 'config=0.5.3', '--', PHP_BINARY, 'untracked.php'], 1);
    check(substr_count($failed, 'exit 7') === 2 && $dirty === [checkoutState($view), checkoutState($config)],
        'Failed test commands preserve working files and leave no disposable roots');

    $manifest['require']['brightnucleus/config'] = 'dev-main';
    file_put_contents("$view/composer.json", json_encode($manifest));
    fixtureCommit($config);
    $branch = compare($root, ['view', '--fresh', '--local', 'config', ...$probe]);
    check(str_contains($branch, 'Composer-inferred version') && str_contains($branch, 'dev-main') && str_contains($branch, "Value changed from $config/"),
        'An untagged commit can satisfy a compatible branch requirement without a simulated release');

    $manifest['autoload']['files'] = ['shadow.php'];
    file_put_contents("$view/shadow.php", "<?php namespace Fixture; class Value {}");
    file_put_contents("$view/composer.json", json_encode($manifest));
    $shadow = compare($root, ['view', '--fresh', ...$probe], 1);
    check(str_contains($shadow, 'Expected Fixture\\Value') && str_contains($shadow, 'shadow.php')
        && !str_contains($shadow, 'Running in'), 'Class probes stop before tests if another file supplied the requested class');

    // Simulate a successful solve that installed the registry distribution instead of the selected path.
    mkdir("$view/vendor/composer");
    $wrong = $published + ['version' => 'v0.5.1', 'install-path' => '../'];
    file_put_contents("$view/vendor/composer/installed.json", json_encode(['packages' => [$wrong]]));
    try {
        reportInstall($view, ['brightnucleus/config' => $wrong], ['brightnucleus/config' => ['path' => $config]]);
        throw new RuntimeException('Accepted a fallback.');
    } catch (RuntimeException $error) {
        check(str_contains($error->getMessage(), 'Rejecting fallback'), 'Reject an unexpected registry fallback even when Composer reports success');
    }
}

/** Use only freshly cloned repositories in the test directory for the two controlled failures. */
function pilotChecks(string $root): void
{
    echo invoke(['sync', '@pilot', '--root', $root]), "\n";
    $phpunit = ['--', PHP_BINARY, 'vendor/bin/phpunit', '--no-coverage'];
    $constraint = ['--fresh', '--with', 'doctrine/collections:^2'];
    foreach (['config' => ['--fresh'], 'view' => $constraint] as $package => $options) {
        $standalone = compare($root, [$package, ...$options, ...$phpunit]);
        check(preg_match('/OK \([1-9]\d* tests?,/', $standalone) === 1, "$package passes using its own PHPUnit installation");
    }

    // The control needs matching released sources even when the default branches have moved on.
    $version = '0.5.1';
    $cases = [
        ['config', 'view', 'BrightNucleus\\Config\\ConfigFactory', 'ConfigFactory.php', 'create($_)',
            'tests/ViewBuilderTest.php', 'testCustomConfig'],
        ['view', 'shortcodes', 'BrightNucleus\\Views', 'Views.php', 'getViewBuilder()',
            'tests/Unit/ShortcodeTest.php', 'test_shortcode_instantiation'],
    ];
    foreach ($cases as [$package, $consumer, $class, $source, $method, $test, $filter]) {
        git("$root/$package", ['switch', '--quiet', '--detach', "v$version"], "Cannot check out $package v$version.");
        $args = [$consumer, ...$constraint, '--with', "brightnucleus/$package:$version",
            '--class', "$package=$class", '--local'];
        $tests = [...$phpunit, '--filter', $filter, $test];
        $clean = compare($root, [...$args, $package, ...$tests]);
        check(substr_count($clean, 'OK (1 test,') === 2 && str_contains($clean, "verified tag v$version")
            && str_contains($clean, "/published/vendor/brightnucleus/$package/src/$source")
            && str_contains($clean, "Loaded $class from $root/$package/src/$source"),
            "$consumer loads the published and matching checkout copies of $package");

        $file = "$root/$package/src/$source";
        $original = file_get_contents($file);
        $marker = "Controlled $package failure";
        $needle = "public static function $method\n    {";
        $changed = str_replace($needle, $needle . "\n        throw new \\RuntimeException('$marker');", $original, $count);
        check($count === 1, "Located $class::$method in the disposable checkout");
        file_put_contents($file, $changed);
        $before = [checkoutState("$root/$package"), checkoutState("$root/$consumer")];
        $run = compare($root, [...$args, "$package=$version", ...$tests], 1);
        [$control, $candidate] = array_pad(explode('Running in local', $run, 2), 2, '');
        check(str_contains($control, "brightnucleus/$package simulated $version")
            && str_contains($control, 'OK (1 test,') && str_contains($control, 'published exit 0')
            && str_contains($candidate, $marker) && preg_match('/local exit [1-9]/', $candidate) === 1,
            "Only the local $consumer test sees the $package change");
        check($before === [checkoutState("$root/$package"), checkoutState("$root/$consumer")],
            'The comparison preserves the dirty dependency and consumer');
        file_put_contents($file, $original);
    }
}

$root = realpath(sys_get_temp_dir()) . '/duct-tape verification ' . bin2hex(random_bytes(6));
if (!mkdir($root, 0700)) {
    throw new RuntimeException('Cannot create a test directory.');
}
try {
    mkdir("$root/runs");
    putenv("TMPDIR=$root/runs");
    if ($argc === 1) {
        putenv("COMPOSER_CACHE_DIR=$root/cache");
        offlineChecks($root);
    } elseif ($argc === 2 && $argv[1] === '--pilot') {
        if (!getenv('COMPOSER_CACHE_DIR')) {
            putenv("COMPOSER_CACHE_DIR=$root/cache");
        }
        pilotChecks($root);
    } else {
        throw new RuntimeException('Usage is php tests/verify.php [--pilot].');
    }
} finally {
    removeVerificationRoot($root);
}
