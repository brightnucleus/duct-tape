<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape;

use RuntimeException;

require __DIR__ . '/../src/Environment.php';
require __DIR__ . '/../src/Checkout.php';
require __DIR__ . '/../src/Inventory.php';
require __DIR__ . '/../src/GitHub.php';
require __DIR__ . '/../src/Composer.php';
require __DIR__ . '/../src/Verify.php';
require __DIR__ . '/fixtures/inventory.php';

function check(bool $ok, string $description): void
{
    if (!$ok) {
        throw new RuntimeException($description);
    }
    echo "ok - $description\n";
}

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

function rejectedInputs(string $work, array $env): void
{
    $root = "$work/generator";
    runComposer($root, ['update'], $env);
    $script = ['run-script', 'post-create-project-cmd'];
    $readme = file_get_contents("$root/README.md");
    foreach ([
        ['php', '8.0', 'Choose a PHP version'],
        ['php', '8.x', 'Choose a PHP version'],
        ['php', '99.0', 'Choose a PHP version'],
        ['PackagePC', 'Bad-Name', 'PascalCase'],
        ['package', '../outside', 'lowercase'],
        ['package', 'demo.json', 'is invalid'],
        ['package', 'config', 'cannot require itself'],
        ['email', 'invalid', 'valid email'],
        ['date', '2026-02-29', 'valid date'],
    ] as [$key, $value, $reason]) {
        configure($root, [$key => $value] + ['php' => '8.1']);
        composer($root, $env, $script, $reason);
        check(!file_exists("$root/src") && file_get_contents("$root/README.md") === $readme,
            "Reject $key = $value before replacing files");
    }

    configure($root, ['php' => '8.1']);
    file_put_contents("$root/.git", "gitdir: $work/.git\n");
    composer($root, $env, $script, 'fresh target');
    check(file_get_contents("$root/.git") === "gitdir: $work/.git\n", 'Preserve an existing worktree pointer');
    unlink("$root/.git");

    file_put_contents("$root/_templates/broken.template", '{{unknown}}');
    composer($root, $env, $script, 'unknown');
    unlink("$root/_templates/broken.template");
    symlink($work, "$root/src");
    composer($root, $env, $script, 'Cannot generate src/Package.php');
    unlink("$root/src");
    link("$root/README.md", "$work/linked-readme");
    composer($root, $env, $script, 'Cannot generate README.md');
    check(!file_exists("$work/Package.php") && file_get_contents("$root/README.md") === $readme
        && file_get_contents("$work/linked-readme") === $readme
        && readJson("$root/composer.json")['name'] === 'brightnucleus/boilerplate',
        'Reject unknown placeholders and linked output paths before writing');
}

/** Feed W1 the generated project as a single GitHub fixture without publishing it. */
function checkInventory(string $target, array $catalog): void
{
    $repo = repository(1, 'example-library', readJson("$target/composer.json"));
    $entries = &$repo['defaultBranchRef']['target']['tree']['entries'];
    foreach (['phpunit.xml.dist', 'phpcs.xml.dist'] as $name) {
        $entries[] = ['name' => $name, 'oid' => $name, 'type' => 'blob', 'size' => filesize("$target/$name")];
    }
    $entries[] = ['name' => 'tests', 'type' => 'tree', 'oid' => 'suite', 'size' => 0];
    $tests = array_map(fn($path) => ['type' => 'blob', 'path' => basename($path)], glob("$target/tests/*.php"));
    $file = dirname($target) . '/repositories.json';
    $log = refresh($file, fixture([
        'graphql' => pages([$repo]),
        'repos/brightnucleus/example-library/git/trees/suite?recursive=1' => ['truncated' => false, 'tree' => $tests],
    ]));
    $generated = readJson($file);
    $row = $generated['example-library'];
    check($log === ['Added example-library'] && $row['package'] === 'brightnucleus/example-library'
        && $row['require']['php'] === '>=8.1' && $row['testFiles'] === 1 && isset($row['scripts']['test'])
        && $row['configs'] === ['phpcs.xml.dist' => 'present', 'phpunit.xml.dist' => 'present']
        && isset(consumers($generated + $catalog, 'config')['runtime']['example-library']),
        'W1 discovers the library, test command, configurations and config dependency in a simulated refresh');
}

function checkLibrary(string $work, array $env, array $catalog): void
{
    $author = ['name' => 'Ada "Ace" & Co', 'email' => 'ada@example.org', 'homepage' => 'https://example.org/'];
    $description = 'A "small" library for A & B.';
    configure("$work/generator", [
        'Package' => 'Example Library', 'package' => 'example-library', 'description' => $description,
        'author' => $author['name'], 'email' => $author['email'], 'url' => $author['homepage'],
        'year' => '2025-2026', 'date' => '2026-12-18', 'php' => '8.1',
    ]);
    $name = 'example.template';
    $target = "$work/$name";
    $output = createProject($work, $env, $name);
    $manifest = readJson("$target/composer.json");
    $lock = lockedPackages($target);
    $package = $manifest['name'];
    check($package === 'brightnucleus/example-library' && $manifest['require']['php'] === '>=8.1'
        && $manifest['authors'] === [$author] && $manifest['description'] === $description
        && $manifest['license'] === 'MIT' && str_contains(file_get_contents("$target/LICENSE"), '2025-2026 Ada "Ace" & Co')
        && str_contains(file_get_contents("$target/README.md"), $description)
        && str_contains(file_get_contents("$target/CHANGELOG.md"), '2026-12-18'),
        'Preserve author, license, description, date and minimum override');
    $files = explode("\n", git($target, ['ls-files', '--others', '--exclude-standard'], 'Cannot list generated files.'));
    check(!array_diff(['.gitignore', 'composer.json', 'phpunit.xml.dist', 'phpcs.xml.dist', 'tests/PackageTest.php',
        'src/Package.php', 'config/defaults.php'], $files), 'Include the project files in the new Git repository');
    foreach ($files as $path) {
        if (str_contains(file_get_contents("$target/$path"), '{{') || str_ends_with($path, '.template')) {
            throw new RuntimeException("Unresolved template in $path.");
        }
    }
    check(is_file("$target/.gitignore") && is_dir("$target/.git") && !file_exists("$target/_templates")
        && !file_exists("$target/_config") && !file_exists("$target/_scripts") && !isset($lock['mustache/mustache'])
        && !file_exists("$target/vendor/mustache/mustache"), 'Clean up only generator files and dependencies');
    composer($target, $env, ['validate', '--strict']);
    verifyClasses($target, ['BrightNucleus\ExampleLibrary\Package' => $package], [$package => "$target/src"], $env);
    check(str_contains($output, 'OK (2 tests, 2 assertions)') && str_contains($output, 'No syntax error found'),
        'Run lint and two PHPUnit tests on creation with PHPUnit ' . $lock['phpunit/phpunit']['version']);
    checkInventory($target, $catalog);

    $head = file_get_contents("$target/.git/HEAD");
    file_put_contents("$target/README.md", 'local edit');
    createProject($work, $env, $name, 'is not empty');
    check(file_get_contents("$target/README.md") === 'local edit' && file_get_contents("$target/.git/HEAD") === $head,
        'Refuse to regenerate over an edited project');
    rename("$target/tests/PackageTest.php", "$target/tests/Disabled.php");
    composer($target, $env, ['test'], 'No tests executed');
    rename("$target/tests/Disabled.php", "$target/tests/PackageTest.php");
    file_put_contents("$target/src/BadStyle.php", "<?php class BadStyle {}\n");
    $output = composer($target, $env, ['check'], 'BadStyle.php');
    check(str_contains($output, 'ERROR'), 'Fail on an empty test suite and a style violation');
}

if ($argc !== 1 && ($argc !== 3 || $argv[1] !== '--root')) {
    throw new RuntimeException('Usage: php tests/boilerplate.php [--root DIR]');
}
$catalog = readJson(__DIR__ . '/../catalog/repositories.json');
$source = projectSource(workspaceRoot($argv[2] ?? dirname(__DIR__, 2)), 'boilerplate', $catalog);
echo "Testing {$source['package']} {$source['head']}", $source['dirty'] ? ' + working changes' : '', "\n";
$work = sys_get_temp_dir() . '/duct-tape-' . bin2hex(random_bytes(8));
if (!mkdir($work, 0700)) {
    throw new RuntimeException("Cannot create $work.");
}
try {
    copyConsumer($source['path'], ["$work/generator"], true);
    $env = composerEnvironment($work);
    echo "Enabling project scripts only in disposable copies\n";
    git($work, ['init', '-q'], 'Cannot prepare enclosing repository.');
    $config = file_get_contents("$work/.git/config");
    file_put_contents("$work/.git/sentinel", 'preserve');
    composer("$work/generator", $env, ['validate', '--strict']);
    if (PHP_VERSION_ID >= 80300) {
        $output = createProject($work, $env, 'defaults');
        check(readJson("$work/defaults/composer.json")['require']['php'] === '>=8.3'
            && str_contains($output, 'OK (2 tests, 2 assertions)'), 'Default to PHP 8.3 and run the generated tests');
    } else {
        createProject($work, $env, 'defaults', 'Choose a PHP version');
        check(!file_exists("$work/defaults/src"), 'Require an explicit compatible override below PHP 8.3');
    }
    checkLibrary($work, $env, $catalog);
    rejectedInputs($work, $env);
    check(file_get_contents("$work/.git/config") === $config && file_get_contents("$work/.git/sentinel") === 'preserve',
        'Preserve enclosing Git metadata');
} finally {
    removeVerificationRoot($work);
}
