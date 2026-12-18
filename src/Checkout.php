<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape;

use RuntimeException;

class CheckoutSkipped extends RuntimeException
{
}

function git(string $directory, array $arguments, string $failure): string
{
    [$code, $output] = runTool(['git', ...$arguments], $directory);
    if ($code !== 0) {
        throw new RuntimeException($failure);
    }
    return $output;
}

/** Resolve the parent before cloning. A preview must not create even the root directory. */
function workspaceRoot(string $root): string
{
    $suffix = '';
    while (!file_exists($root)) {
        $leaf = basename($root);
        if (is_link($root) || in_array($leaf, ['', '.', '..', '.git'], true) || dirname($root) === $root) {
            throw new RuntimeException('Choose an accessible workspace directory.');
        }
        $suffix = "/$leaf$suffix";
        $root = dirname($root);
    }
    $parent = realpath($root);
    if (!$parent || !is_dir($parent)) {
        throw new RuntimeException('The workspace root must be a directory.');
    }
    return $parent . $suffix;
}

function checkCloneLocation(string $root): void
{
    while (!is_dir($root)) {
        $root = dirname($root);
    }
    [$code] = runTool(['git', 'rev-parse', '--git-dir'], $root);
    if ($code === 0) {
        throw new RuntimeException('Choose --root outside existing Git repositories.');
    }
    // Git discovery can also fail for an unsafe or damaged parent repository.
    for ($dir = $root; dirname($dir) !== $dir; $dir = dirname($dir)) {
        if (file_exists("$dir/.git") || basename($dir) === '.git') {
            throw new RuntimeException('Choose --root outside existing Git repositories.');
        }
    }
}

function verifyOrigin(string $path, string $name): void
{
    $top = git($path, ['rev-parse', '--show-toplevel'], 'Existing path is not a Git checkout.');
    if (realpath($top) !== realpath($path)) {
        throw new RuntimeException('Existing directory belongs to a parent repository. Choose another --root.');
    }
    $url = git($path, ['config', '--get-all', 'remote.origin.url'], 'Missing origin. Check git remote -v.');
    $slug = preg_quote("brightnucleus/$name", '~');
    if (!preg_match("~^(?:https://github\\.com/|git@github\\.com:|ssh://git@github\\.com/)$slug(?:\\.git)?/?$~iD", $url)) {
        throw new RuntimeException("Wrong origin. Expected github.com/brightnucleus/$name.");
    }
    // Respect user-wide transport rewrites but reject a checkout-specific redirect.
    $actual = git($path, ['remote', 'get-url', '--all', 'origin'], 'Cannot read origin.');
    $expected = git(dirname(__DIR__), ['ls-remote', '--get-url', $url], 'Cannot resolve the expected origin.');
    if ($actual !== $expected) {
        throw new RuntimeException('Origin is redirected by local Git configuration. Review url.*.insteadOf.');
    }
}

function cleanHead(string $path, string $branch): string
{
    [$code, $ref] = runTool(['git', 'symbolic-ref', '--quiet', 'HEAD'], $path);
    if ($code === 1) {
        throw new CheckoutSkipped('Detached HEAD.');
    }
    if ($code !== 0) {
        throw new RuntimeException('Cannot determine the current branch.');
    }
    if ($ref !== "refs/heads/$branch") {
        throw new CheckoutSkipped('On ' . substr($ref, 11) . ", expected $branch.");
    }
    $gitDir = git($path, ['rev-parse', '--absolute-git-dir'], 'Cannot locate the Git directory.');
    foreach (['MERGE_HEAD', 'CHERRY_PICK_HEAD', 'REVERT_HEAD', 'rebase-apply', 'rebase-merge', 'sequencer', 'BISECT_LOG', 'index.lock'] as $marker) {
        if (file_exists("$gitDir/$marker")) {
            throw new CheckoutSkipped("Git operation in progress ($marker).");
        }
    }
    $changes = git($path, ['status', '--porcelain=v1', '--untracked-files=normal', '--ignore-submodules=none'], 'Cannot read Git status.');
    if ($changes !== '') {
        throw new CheckoutSkipped('Uncommitted changes or untracked files. Check git status.');
    }
    return git($path, ['rev-parse', '--verify', 'HEAD'], 'Cannot read the current commit.');
}

/** origin/HEAD can be stale. Require the live default branch to match the reviewed catalog. */
function remoteHead(string $directory, string $remote, string $branch): string
{
    $head = git($directory, ['ls-remote', '--symref', '--exit-code', $remote, 'HEAD'], 'Cannot read remote HEAD. Check Git access.');
    if (!preg_match('/^ref: refs\/heads\/(.+)\tHEAD\n([a-f0-9]+)\tHEAD$/D', $head, $match) || $match[1] !== $branch) {
        throw new RuntimeException("Remote default branch differs from $branch. Refresh the inventory and review it.");
    }
    return $match[2];
}

function distance(string $path, string $local, string $remote): array
{
    $counts = git($path, ['rev-list', '--left-right', '--count', "$local...$remote", '--'], 'Cannot compare commits.');
    return array_map('intval', explode("\t", $counts));
}

function checkout(string $root, string $name, array $facts, string $mode): string
{
    if (!preg_match('/^[a-z0-9_.-]+$/iD', $name) || in_array($name, ['.', '..', '.git', 'duct-tape'], true)) {
        throw new RuntimeException('Invalid checkout name.');
    }
    $branch = $facts['branch'];
    if ($facts['archived'] || !$branch) {
        throw new CheckoutSkipped($facts['archived'] ? 'Archived repository.' : 'No default branch.');
    }
    $path = "$root/$name";
    if (is_link($path)) {
        throw new RuntimeException('Refusing to follow a checkout symlink. Use --root with the real parent.');
    }
    if (!file_exists($path)) {
        if ($mode === 'status') {
            return "missing ($branch)";
        }
        checkCloneLocation($root);
        if ($mode === 'preview') {
            return "would clone $branch";
        }
        $url = "https://github.com/brightnucleus/$name.git";
        remoteHead(dirname(__DIR__), $url, $branch);
        git(dirname(__DIR__), ['clone', '--quiet', '--origin', 'origin', '--branch', $branch, '--', $url, $path],
            "Clone failed. Check access and write permissions for $root.");
        verifyOrigin($path, $name);
        return "cloned $branch " . substr(cleanHead($path, $branch), 0, 12);
    }
    if (!is_dir($path)) {
        throw new RuntimeException('Checkout path is occupied by a file. Choose another --root.');
    }

    verifyOrigin($path, $name);
    $local = cleanHead($path, $branch);
    $summary = "$branch " . substr($local, 0, 12);
    $tracking = "refs/remotes/origin/$branch";
    // Fetch follows symbolic destinations, which can point at a developer's local branch.
    [$code] = runTool(['git', 'symbolic-ref', '--quiet', $tracking], $path);
    if ($code !== 1) {
        throw new RuntimeException("Unsafe tracking ref $tracking. Check git symbolic-ref $tracking.");
    }
    if ($mode !== 'sync') {
        [$code, $cached] = runTool(['git', 'rev-parse', '--verify', '--quiet', "$tracking^{commit}"], $path);
        $state = 'no cached comparison';
        if (!$code) {
            [$ahead, $behind] = distance($path, $local, $cached);
            $state = "ahead $ahead, behind $behind (cached origin/$branch)";
        }
        $plan = $mode === 'preview' ? 'would fetch and fast-forward only if behind — ' : '';
        return "$plan$summary, $state";
    }

    $remote = remoteHead($path, 'origin', $branch);
    // Limit writes to one tracking ref, regardless of the clone's upstream or fetch refspecs.
    git($path, ['fetch', '--quiet', '--no-tags', '--no-prune', '--no-recurse-submodules', '--no-write-fetch-head',
        '--refmap=', 'origin', "refs/heads/$branch:$tracking"], 'Fetch failed. Check origin access and retry.');
    $fetched = git($path, ['rev-parse', '--verify', "$tracking^{commit}"], 'Cannot verify the fetched commit.');
    if ($remote !== $fetched) {
        throw new RuntimeException('Remote HEAD changed during fetch. Retry sync.');
    }
    [$ahead, $behind] = distance($path, $local, $remote);
    if ($ahead) {
        throw new CheckoutSkipped($behind ? "Diverged on $branch, ahead $ahead and behind $behind." : "$branch has local commits (ahead $ahead).");
    }
    if (!$behind) {
        return "current $summary";
    }

    // Recheck local work after the network round trip. Merge only the verified commit.
    if (cleanHead($path, $branch) !== $local) {
        throw new CheckoutSkipped('Local HEAD changed during fetch. Review the checkout.');
    }
    git($path, ['-c', 'submodule.recurse=false', 'merge', '--quiet', '--ff-only', '--no-autostash',
        '--no-overwrite-ignore', '--no-squash', $remote], 'Fast-forward failed. Inspect git status and local files.');
    return "fast-forwarded $summary to " . substr($remote, 0, 12);
}
