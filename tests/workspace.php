<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape\Tests;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

function check(bool $ok, string $description): void
{
    if (!$ok) {
        throw new RuntimeException($description);
    }
    echo "ok - $description\n";
}

function command(array $args, int $expected = 0): string
{
    $process = proc_open($args, [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes, getcwd());
    $output = trim(stream_get_contents($pipes[1]));
    fclose($pipes[1]);
    $code = proc_close($process);
    if ($code !== $expected) {
        throw new RuntimeException(implode(' ', $args) . " exited $code instead of $expected\n$output");
    }
    return $output;
}

function git(string $directory, string ...$arguments): string
{
    return command(['git', '-C', $directory, ...$arguments]);
}

function cli(int $code, string ...$arguments): string
{
    return command([PHP_BINARY, '-d', 'error_reporting=-1', 'duct-tape/bin/duct-tape', ...$arguments], $code);
}

function commit(string $directory, string $message): string
{
    git($directory, 'commit', '--quiet', '--allow-empty', '-m', $message);
    return git($directory, 'rev-parse', 'HEAD');
}

/** Include the current branch, every ref, staged changes and untracked paths. */
function state(string $path): array
{
    return [
        git($path, 'status', '--porcelain', '--branch', '--untracked-files=all'),
        git($path, 'show-ref', '--head'),
        git($path, 'diff', 'HEAD', '--binary'),
    ];
}

function skipped(string $reason): void
{
    $before = state('config');
    $output = cli(1, 'sync', 'config');
    check(str_contains($output, $reason) && $before === state('config'), "Preserve checkout for $reason");
}

$source = dirname(__DIR__);
$temp = sys_get_temp_dir() . '/duct-tape workspace ' . bin2hex(random_bytes(6));
if (!mkdir($temp, 0700) || !chdir($temp)) {
    throw new RuntimeException('Cannot create a temporary workspace.');
}
try {
    // All clones, including the default sibling location, stay under the temporary root.
    foreach (['GIT_DIR', 'GIT_COMMON_DIR', 'GIT_WORK_TREE', 'GIT_INDEX_FILE', 'GIT_OBJECT_DIRECTORY',
        'GIT_ALTERNATE_OBJECT_DIRECTORIES', 'GIT_CONFIG', 'GIT_CONFIG_COUNT', 'GIT_CONFIG_PARAMETERS'] as $key) {
        putenv($key);
    }
    putenv("HOME=$temp");
    putenv("GIT_CONFIG_GLOBAL=$temp/.gitconfig");
    putenv('GIT_CONFIG_NOSYSTEM=1');
    putenv('GIT_ALLOW_PROTOCOL=file');
    putenv('GIT_TERMINAL_PROMPT=0');
    putenv('GIT_DEFAULT_REF_FORMAT=files');
    mkdir('remotes');
    mkdir('tools');
    putenv("PATH=$temp/tools:" . getenv('PATH'));
    foreach (['bin', 'src'] as $directory) {
        mkdir("duct-tape/$directory", 0700, true);
        foreach (glob("$source/$directory/*") as $file) {
            copy($file, "duct-tape/$directory/" . basename($file));
        }
    }
    // Keep the fixture graph stable as real packages change branches and dependencies.
    mkdir('duct-tape/catalog');
    $manifestFile = 'duct-tape/catalog/repositories.json';
    $branches = ['config' => 'main', 'exceptions' => 'master', 'view' => 'master', 'shortcodes' => 'master'];
    $catalog = [];
    foreach ($branches + ['testbed' => 'main', 'injector' => 'main'] as $name => $branch) {
        $catalog[$name] = ['id' => count($catalog) + 1, 'branch' => $branch, 'archived' => false, 'package' => "brightnucleus/$name"];
    }
    $catalog['config']['require']['brightnucleus/exceptions'] = '*';
    $catalog['view']['package'] = 'brightnucleus/fixture-view';
    $catalog['view']['require']['brightnucleus/config'] = '*';
    $catalog['shortcodes']['require']['brightnucleus/fixture-view'] = '*';
    $catalog['testbed']['require']['brightnucleus/shortcodes'] = '*';
    $catalog['injector']['require']['brightnucleus/config'] = '*';
    file_put_contents($manifestFile, json_encode($catalog));
    file_put_contents('duct-tape/catalog/sets.json', json_encode(['pilot' => array_keys($branches)]));
    file_put_contents('duct-tape/catalog/support.json', '{"repositories":{"view":{"checkExtensions":["gettext"]}}}');

    git('.', 'config', '--global', 'user.name', 'Fixture');
    git('.', 'config', '--global', 'user.email', 'fixture@example.test');
    git('.', 'config', '--global', "url.file://$temp/remotes/.insteadOf", 'https://github.com/brightnucleus/');
    git('.', 'init', '-q', '-b', 'main', 'duct-tape');
    foreach ($branches as $name => $branch) {
        $remote = "remotes/$name.git";
        git('.', 'init', '-q', '-b', $branch, $remote);
        file_put_contents("$remote/source", "First revision\n");
        git($remote, 'add', 'source');
        commit($remote, 'Initial');
    }
    $remote = 'remotes/config.git';
    file_put_contents('tools/composer', "#!/bin/sh\ntouch composer-called\necho 'Composer version 2.9.0'\n");
    chmod('tools/composer', 0700);

    $preview = cli(0, 'sync', 'brightnucleus/fixture-view', '--dependencies', '--dry-run', '--root', 'new directory');
    check(!file_exists('new directory') && substr_count($preview, 'would clone') === 3
        && str_contains($preview, 'config  would clone main') && str_contains($preview, 'exceptions  would clone master'),
        'Preview includes transitive dependencies without creating directories');
    $preview = cli(0, 'sync', 'view', '--consumers', '--dependencies', '--dry-run');
    check(substr_count($preview, 'would clone') === 5 && str_contains($preview, 'testbed  ')
        && !str_contains($preview, 'injector  '), 'Expand each direction from the original selection only');
    check(str_contains(cli(1, 'sync', 'config', 'missing'), 'Unknown repository') && !file_exists('config'), 'Validate all names before cloning');
    check(str_contains(cli(1, 'sync'), 'Select a repository') && str_contains(cli(1, 'sync', '@missing'), 'Unknown set'), 'No implicit sync of the entire organization');
    check(str_contains(cli(1, 'sync', 'view', '--root=duct-tape/repos'), 'outside existing Git') && !is_dir('duct-tape/repos'), 'Never clone into tracked source');

    $first = cli(0, 'sync', '@pilot', 'view');
    check(substr_count($first, 'cloned') === 4 && !is_file('duct-tape/composer-called'), 'Clone a deduplicated named set without invoking Composer');
    $before = array_map(__NAMESPACE__ . '\state', array_keys($branches));
    $second = cli(0, 'sync', '@pilot');
    check(substr_count($second, 'current') === 4 && $before === array_map(__NAMESPACE__ . '\state', array_keys($branches)),
        'A repeated sync preserves all checkout states');
    check(str_contains(cli(0, 'sync', 'view', '--root=alternate root'), 'cloned master') && is_dir('alternate root/view/.git'),
        'A custom root creates a separate checkout');
    rename('remotes', 'offline');
    check(str_contains(cli(0, 'status', 'config'), 'ahead 0, behind 0') && str_contains(cli(0, 'sync', 'config', '--dry-run'), 'would fetch')
        && $before[0] === state('config'), 'Status and preview work offline and leave all refs unchanged');
    skipped('Cannot read remote HEAD');
    rename('offline', 'remotes');

    git('config', 'remote', 'set-url', 'origin', 'https://github.com/another-owner/config.git');
    $partial = cli(1, 'sync', 'config', 'view');
    check(str_contains($partial, 'Wrong origin') && str_contains($partial, 'view  current'), 'Reject a fork and continue with the remaining repositories');
    git('config', 'remote', 'set-url', 'origin', 'https://github.com/brightnucleus/config.git');
    git('config', 'config', 'url.file:///wrong.insteadOf', 'https://github.com/brightnucleus/config.git');
    skipped('redirected');
    git('config', 'config', '--unset', 'url.file:///wrong.insteadOf');
    git('view', 'remote', 'set-url', 'origin', 'git@github.com:brightnucleus/view.git');
    check(str_contains(cli(0, 'status', 'view'), 'cached origin/master'), 'Accept an existing SSH clone for the same project');
    mkdir('duct-tape/config');
    check(str_contains(cli(1, 'sync', 'config', '--root', 'duct-tape'), 'parent repository'), 'Refuse nested non-clones');
    symlink("$temp/config", 'alternate root/config');
    check(str_contains(cli(1, 'sync', 'config', '--root', 'alternate root'), 'symlink'), 'Do not follow checkout symlinks');

    file_put_contents('config/source', "Local changes\n");
    skipped('Uncommitted changes');
    git('config', 'add', 'source');
    skipped('Uncommitted changes');
    git('config', 'restore', '--staged', '--worktree', 'source');
    git('config', 'config', 'status.showUntrackedFiles', 'no');
    file_put_contents('config/new', 'Untracked');
    skipped('untracked files');
    check(file_get_contents('config/new') === 'Untracked', 'Untracked content survives hidden status settings');
    unlink('config/new');
    git('config', 'switch', '-qc', 'feature');
    skipped('On feature');
    git('config', 'switch', '-q', '--detach');
    skipped('Detached HEAD');
    git('config', 'switch', '-q', 'main');
    file_put_contents('config/.git/MERGE_HEAD', git('config', 'rev-parse', 'HEAD') . "\n");
    skipped('Git operation in progress');
    unlink('config/.git/MERGE_HEAD');

    git($remote, 'switch', '-qc', 'new-default');
    skipped('Remote default branch differs');
    git($remote, 'switch', '-q', 'main');
    $next = commit($remote, 'Second');
    git('config', 'symbolic-ref', 'refs/remotes/origin/main', 'refs/heads/feature');
    skipped('Unsafe tracking ref');
    git('config', 'symbolic-ref', '--delete', 'refs/remotes/origin/main');
    git('config', 'update-ref', 'refs/remotes/origin/main', 'HEAD');
    file_put_contents('config/.git/refs/remotes/origin/main.lock', 'locked');
    skipped('Fetch failed');
    unlink('config/.git/refs/remotes/origin/main.lock');
    git('config', 'config', 'branch.main.merge', 'refs/heads/feature');
    git('config', 'config', 'remote.origin.fetch', '+refs/heads/*:refs/heads/*');
    check(str_contains(cli(0, 'sync', 'config'), 'fast-forwarded') && git('config', 'rev-parse', 'HEAD') === $next
        && git('config', 'rev-parse', 'feature') !== $next, 'Fast-forward only to the verified remote branch despite local upstream settings');

    file_put_contents('config/.git/info/exclude', "ignored\n", FILE_APPEND);
    file_put_contents('config/ignored', 'Keep');
    file_put_contents("$remote/ignored", 'Incoming');
    git($remote, 'add', 'ignored');
    commit($remote, 'Conflicting file');
    $local = git('config', 'rev-parse', 'HEAD');
    check(str_contains(cli(1, 'sync', 'config'), 'Fast-forward failed') && file_get_contents('config/ignored') === 'Keep'
        && git('config', 'rev-parse', 'HEAD') === $local, 'A fast-forward cannot overwrite an ignored file');
    unlink('config/ignored');
    cli(0, 'sync', 'config');
    $local = commit('config', 'Local only');
    skipped('local commit');
    commit($remote, 'Remote only');
    check(str_contains(cli(1, 'sync', 'config'), 'Diverged') && git('config', 'rev-parse', 'HEAD') === $local
        && str_contains(cli(0, 'status', 'config'), 'ahead 1, behind 1'), 'Divergence updates the cached comparison and preserves the local commit');

    $report = cli(0, 'doctor', 'view');
    check(str_contains($report, 'Composer 2.9.0') && str_contains($report, 'ext-gettext') && !str_contains($report, 'GitHub'),
        'Doctor reports selected extensions and needs no external services by default');
    file_put_contents('tools/gh', "#!/bin/sh\necho {$catalog['view']['id']}\n");
    chmod('tools/gh', 0700);
    check(str_contains(cli(0, 'doctor', 'view', '--github'), 'GitHub access verified')
        && str_contains(cli(1, 'doctor', 'config', '--github'), 'Cannot verify'), 'Optional GitHub checks compare repository identities');
    $catalog['view']['require-dev']['ext-fixture'] = '*';
    $catalog['exceptions']['require']['brightnucleus/fixture-view'] = '*';
    file_put_contents($manifestFile, json_encode($catalog));
    check(str_contains(cli(1, 'doctor', 'view'), 'Enable ext-fixture'), 'Missing required extensions have an actionable error');
    check(substr_count(cli(0, 'status', 'view', '--dependencies'), 'cached origin/') === 3, 'Dependency cycles terminate and include each repository once');
    putenv("PATH=$temp/empty");
    $missing = cli(1, 'doctor', 'config', '--github');
    check(str_contains($missing, 'Install Git 2.29') && str_contains($missing, 'Install Composer') && str_contains($missing, 'Install GitHub CLI'),
        'Report all missing tools without running installation commands');
} finally {
    chdir($source);
    $files = new RecursiveDirectoryIterator($temp, RecursiveDirectoryIterator::SKIP_DOTS);
    foreach (new RecursiveIteratorIterator($files, RecursiveIteratorIterator::CHILD_FIRST) as $file) {
        $file->isDir() && !$file->isLink() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
    rmdir($temp);
}
