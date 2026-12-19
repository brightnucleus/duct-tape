<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape;

use RuntimeException;
use Throwable;

/** Use full version records. Composer's p2 endpoint can omit inherited source fields. */
function packagist(string $package): ?array
{
    $url = 'https://packagist.org/packages/' . str_replace('%2F', '/', rawurlencode($package)) . '.json';
    $context = stream_context_create(['http' => ['timeout' => 20, 'ignore_errors' => true, 'follow_location' => false]]);
    $body = @file_get_contents($url, false, $context);
    $headers = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : ($http_response_header ?? []);
    $status = explode(' ', $headers[0] ?? '')[1] ?? '';
    if ($status === '404' && (json_decode((string) $body, true)['message'] ?? '') === 'Package not found') {
        return null;
    }
    if ($body === false || $status !== '200') {
        throw new RuntimeException("Cannot read $url. Check PHP HTTPS access and retry.");
    }
    $data = json_decode($body, true, flags: JSON_THROW_ON_ERROR)['package'] ?? [];
    if (($data['name'] ?? null) !== $package || !is_array($data['versions'] ?? null)) {
        throw new RuntimeException("Unexpected Packagist response for $package.");
    }
    $versions = [];
    foreach ($data['versions'] as $name => $record) {
        if (preg_match('/^v?\d+\.\d+\.\d+$/D', $name)) {
            $versions[$name] = $record['source']['reference'] ?? throw new RuntimeException("Missing source for $name.");
        }
    }
    return $versions;
}

/** A tag with or without v occupies the same Composer version. */
function versionRefs(array $versions): array
{
    $refs = [];
    foreach ($versions as $tag => $sha) {
        $version = ltrim($tag, 'v');
        if (isset($refs[$version]) && $refs[$version] !== $sha) {
            throw new RuntimeException("Conflicting source references for $version.");
        }
        $refs[$version] = $sha;
    }
    return $refs;
}

/** Survey actual commits in the range, including changes outside any milestone. */
function releaseChanges(string $name, string $branch, ?string $base, string $head, ?int $ahead, callable $api): array
{
    $repo = "repos/brightnucleus/$name";
    $open = $merged = $direct = $files = [];
    foreach (githubList("$repo/pulls?state=open", $api) as $pr) {
        if (!isset($pr['html_url'], $pr['head']['sha'], $pr['base']['ref'])) {
            throw new RuntimeException('Incomplete open PR list.');
        }
        $open[] = ['url' => $pr['html_url'], 'head' => $pr['head']['sha'], 'base' => $pr['base']['ref']];
    }
    if ($ahead) {
        $pages = $api("$repo/compare/$base...$head?per_page=100", true);
        $commits = [];
        foreach ($pages as $page) {
            if (($page['status'] ?? '') !== 'ahead' || ($page['ahead_by'] ?? null) !== $ahead
                || !is_array($page['commits'] ?? null)) {
                throw new RuntimeException('Incomplete release comparison.');
            }
            foreach ($page['commits'] as $commit) {
                if (!isset($commit['sha'], $commit['commit']['message'])) {
                    throw new RuntimeException('Incomplete commit in release comparison.');
                }
                $commits[$commit['sha']] = explode("\n", $commit['commit']['message'])[0];
            }
        }
        if (count($commits) !== $ahead || !isset($commits[$head]) || !isset($pages[0]['files'])
            || count($pages[0]['files']) >= 300) {
            throw new RuntimeException('Incomplete release range. Inspect the exact Git diff before proposing a version.');
        }
        $files = array_column($pages[0]['files'], 'filename');
        if (count($files) !== count($pages[0]['files'])) {
            throw new RuntimeException('Incomplete file list in release comparison.');
        }
        foreach ($commits as $sha => $subject) {
            $included = false;
            foreach (githubList("$repo/commits/$sha/pulls", $api) as $pr) {
                if (!isset($pr['html_url'], $pr['base']['ref']) || !array_key_exists('merged_at', $pr)
                    || ($pr['merged_at'] && !isset($pr['merge_commit_sha']))) {
                    throw new RuntimeException("Incomplete PR association for $sha.");
                }
                if ($pr['merged_at'] && $pr['base']['ref'] === $branch && isset($commits[$pr['merge_commit_sha']])) {
                    $merged[$pr['html_url']][$sha] = $subject;
                    $included = true;
                }
            }
            if (!$included) {
                $direct[$sha] = $subject;
            }
        }
    }
    return compact('merged', 'direct', 'open', 'files');
}

/** Reconcile existing artifacts before considering a retry, even if HEAD has since moved. */
function releaseStatus(?array $proposal, ?string $tag, string $head, array $tags, ?array $published): string
{
    $refs = versionRefs($tags);
    $index = versionRefs($published ?? []);
    if ($proposal !== null) {
        if (!isset($proposal['tag'], $proposal['base'], $proposal['head'], $proposal['version'])
            || !is_array($proposal['remaining'] ?? null)) {
            throw new RuntimeException('Incomplete release proposal. Review its references and remaining checks.');
        }
        $version = $proposal['version'];
        $target = $proposal['head'];
        if (!preg_match('/^\d+\.\d+\.\d+$/D', $version)) {
            throw new RuntimeException('Propose a stable version such as 0.4.0.');
        }
        if (isset($refs[$version]) || isset($index[$version])) {
            if (($refs[$version] ?? null) !== $target || ($index[$version] ?? $target) !== $target) {
                return 'conflict';
            }
            return isset($index[$version]) ? 'published' : 'tagged';
        }
        if ($head !== $target || $tag !== $proposal['tag'] || ($tags[$tag] ?? null) !== $proposal['base']) {
            return 'stale';
        }
        foreach (array_keys($refs + $index) as $existing) {
            if (version_compare($version, $existing, '<=')) {
                return 'conflict';
            }
        }
    }
    if ($tag === null) {
        return $index ? 'conflict' : 'untagged';
    }
    $base = $tags[$tag];
    $reference = $index[ltrim($tag, 'v')] ?? null;
    if ($reference === null) {
        return $published === null ? 'unlisted' : 'tagged';
    }
    if ($base !== $reference) {
        return 'conflict';
    }
    if ($base === $head) {
        return 'published';
    }
    if ($proposal === null) {
        return 'needs review';
    }
    return $proposal['remaining'] ? 'blocked' : 'proposed';
}

/** Keep transitive runtime precedence even when intermediary packages are omitted. */
function releaseOrder(array $catalog, array $selection): array
{
    $after = array_fill_keys(array_keys($selection), []);
    foreach (array_keys($selection) as $name) {
        $paths = consumers($catalog, $name);
        foreach (array_intersect_key($paths['runtime'] + $paths['transitive'], $selection) as $consumer => $_) {
            $after[$consumer][] = $name;
        }
    }
    $order = [];
    while ($after) {
        $next = array_keys(array_filter($after, fn($providers) => !array_diff($providers, $order)));
        if (!$next) {
            throw new RuntimeException('Resolve the runtime dependency cycle affecting ' . implode(', ', array_keys($after)) . '.');
        }
        foreach ($next as $name) {
            $order[] = $name;
            unset($after[$name]);
        }
    }
    return $order;
}

function releasePlan(array $proposals, array $catalog, array $selection, callable $api, callable $registry): array
{
    if (!$selection) {
        throw new RuntimeException('Select one or more Composer projects.');
    }
    $phpFloor = readJson(__DIR__ . '/../catalog/support.json')['nextReleasePhpFloor'];
    $repos = discover($catalog, $api);
    $graph = [];
    foreach ($repos as $name => $repo) {
        // Rebuild consumer constraints without refreshing the tracked W1 snapshot.
        if (!$repo['isEmpty'] && !isset($repo['defaultBranchRef']['target']['tree']['entries'])) {
            throw new RuntimeException("Cannot check consumer constraints for $name.");
        }
        $entries = array_column($repo['defaultBranchRef']['target']['tree']['entries'] ?? [], null, 'name');
        $graph[$name] = composerFacts($entries['composer.json'] ?? null, $repo['manifest'] ?? null);
    }
    $order = releaseOrder($graph, $selection);
    $packages = $errors = [];
    foreach ($order as $name) {
        try {
            $repo = $repos[$name] ?? throw new RuntimeException('Check for a renamed repository in the inventory.');
            $package = $graph[$name]['package'] ?? null;
            if (!$package || $package !== ($selection[$name]['package'] ?? null) || $repo['isArchived']) {
                throw new RuntimeException('Review the package identity and archive state in the inventory.');
            }
            $branch = $repo['defaultBranchRef']['name'];
            $head = $repo['defaultBranchRef']['target']['oid'];
            $tags = stableTags($repo, $api);
            [$tag, $ahead] = releaseDistance($repo, $head, $api, $tags);
            $base = $tags[$tag] ?? null;
            $published = $registry($package);
            $proposal = $proposals[$name] ?? null;
            $status = releaseStatus($proposal, $tag, $head, $tags, $published);
            $phpConstraint = $graph[$name]['require']['php'] ?? null;
            $nextReleasePhp = $tag === null ? null : nextReleasePhp($phpConstraint, $phpFloor);
            if ($status === 'proposed' && $nextReleasePhp['action'] !== 'keep') {
                $status = 'blocked';
            }
            $changes = releaseChanges($name, $branch, $base, $head, $ahead, $api);
            $index = versionRefs($published ?? []);
            $packages[$name] = compact('status', 'package', 'branch', 'head', 'tag', 'base', 'ahead', 'proposal', 'changes') + [
                'phpConstraint' => $phpConstraint,
                'nextReleasePhp' => $nextReleasePhp,
                'packagistReference' => $index[ltrim((string) $tag, 'v')] ?? null,
                'candidateReferences' => $proposal === null ? null : [
                    'tag' => versionRefs($tags)[$proposal['version']] ?? null,
                    'packagist' => $index[$proposal['version']] ?? null,
                ],
                'consumers' => consumers($graph, $name),
            ];
            if (in_array($status, ['conflict', 'stale'], true)) {
                $errors[$name] = "Proposal or release references are $status. Reconcile this package before proceeding.";
            }
        } catch (Throwable $error) {
            $errors[$name] = $error->getMessage();
        }
    }
    return compact('order', 'packages', 'errors');
}
