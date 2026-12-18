<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape;

use RuntimeException;

/** Use gh's own authentication. No package checkout, hooks or vendor tree required. */
function github(string $endpoint, bool $paginate = false): array
{
    $command = ['gh', 'api', $endpoint];
    if ($endpoint === 'graphql') {
        $command[] = '-f';
        $command[] = 'query=' . file_get_contents(__DIR__ . '/repositories.graphql');
    }
    if ($paginate) {
        array_push($command, '--paginate', '--slurp');
    }

    $process = proc_open($command, [1 => ['pipe', 'w']], $pipes);
    if (!$process) {
        throw new RuntimeException('Cannot start the GitHub CLI.');
    }
    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    if (proc_close($process) !== 0) {
        throw new RuntimeException("GitHub read failed for $endpoint. Check gh auth status and repository access.");
    }

    return json_decode($output, true, flags: JSON_THROW_ON_ERROR);
}

/** REST list endpoints return one array per page with gh --paginate --slurp. */
function githubList(string $endpoint, callable $api): array
{
    $pages = $api($endpoint . (str_contains($endpoint, '?') ? '&' : '?') . 'per_page=100', true);
    if (!$pages) {
        throw new RuntimeException("No pages received for $endpoint.");
    }
    foreach ($pages as $page) {
        if (!is_array($page) || array_values($page) !== $page) {
            throw new RuntimeException("Incomplete list for $endpoint.");
        }
    }
    return array_merge(...$pages);
}

/** Match by immutable repository ID so a rename cannot masquerade as a deletion. */
function discover(array $previous, callable $api): array
{
    $repos = [];
    $byId = [];
    $count = null;
    $hasNextPage = true;
    foreach ($api('graphql', true) as $page) {
        $batch = $page['data']['organization']['repositories'] ?? null;
        if (!$hasNextPage || !empty($page['errors']) || !is_int($batch['totalCount'] ?? null)
            || !is_bool($batch['pageInfo']['hasNextPage'] ?? null)
            || !is_array($batch['nodes'] ?? null)) {
            throw new RuntimeException('Incomplete organization response.');
        }
        $hasNextPage = $batch['pageInfo']['hasNextPage'];
        $count ??= $batch['totalCount'];
        if ($count !== $batch['totalCount']) {
            throw new RuntimeException('Repository count changed during discovery. Refresh again.');
        }
        foreach ($batch['nodes'] as $repo) {
            if (($repo['visibility'] ?? null) !== 'PUBLIC') {
                throw new RuntimeException('An inaccessible or non-public repository needs review before updating the public catalog.');
            }
            if (empty($repo['name']) || !is_int($repo['databaseId'] ?? null)
                || !is_bool($repo['isEmpty'] ?? null) || !is_bool($repo['isArchived'] ?? null)) {
                throw new RuntimeException('Incomplete repository metadata.');
            }
            $name = $repo['name'];
            $id = $repo['databaseId'];
            if (isset($repos[$name]) || isset($byId[$id])) {
                throw new RuntimeException("Ambiguous repository identity for $name.");
            }
            $repos[$name] = $repo;
            $byId[$id] = $name;
        }
    }
    if ($hasNextPage || count($repos) !== $count) {
        throw new RuntimeException('Missing page of organization repositories.');
    }

    foreach ($previous as $name => $record) {
        $id = $record['id'];
        if (!isset($byId[$id])) {
            try {
                $location = $api("repositories/$id")['full_name'] ?? throw new RuntimeException('No repository location.');
            } catch (RuntimeException $error) {
                throw new RuntimeException("$name is missing or inaccessible. Check access before removing it.", 0, $error);
            }
            throw new RuntimeException("$name is now at $location. Review the transfer or missing listing.");
        }
        if (isset($repos[$name]) && $repos[$name]['databaseId'] !== $id) {
            throw new RuntimeException("Repository name $name was reused. Review the support policy first.");
        }
    }

    ksort($repos);
    return $repos;
}

function stableTags(array $repo, callable $api): array
{
    $base = 'repos/brightnucleus/' . $repo['name'];
    $refs = $repo['refs'];
    $tags = [];
    foreach ($refs['nodes'] as $ref) {
        if (!isset($ref['name'], $ref['target']['oid'])) {
            throw new RuntimeException('Incomplete tag reference.');
        }
        $tags[$ref['name']] = $ref['target']['target']['oid'] ?? $ref['target']['oid'];
    }
    if (count($tags) < $refs['totalCount']) {
        $tags = [];
        foreach ($api("$base/tags?per_page=100", true) as $page) {
            foreach ($page as $tag) {
                if (!isset($tag['name'], $tag['commit']['sha'])) {
                    throw new RuntimeException('Incomplete tag reference.');
                }
                $tags[$tag['name']] = $tag['commit']['sha'];
            }
        }
    }
    if (count($tags) !== $refs['totalCount']) {
        throw new RuntimeException("Incomplete tag list for {$repo['name']}.");
    }

    $tags = array_filter($tags, fn($tag) => preg_match('/^v?\d+\.\d+\.\d+$/D', $tag), ARRAY_FILTER_USE_KEY);
    uksort($tags, fn($a, $b) => version_compare(ltrim($b, 'v'), ltrim($a, 'v')) ?: strcmp($a, $b));
    return $tags;
}

/** Find the highest stable version reachable from this exact default-branch commit. */
function releaseDistance(array $repo, string $head, callable $api, ?array $tags = null): array
{
    $base = 'repos/brightnucleus/' . $repo['name'];
    $tags ??= stableTags($repo, $api);
    foreach ($tags as $tag => $sha) {
        if ($sha === $head) {
            return [$tag, 0];
        }
        $comparison = $api("$base/compare/$sha...$head?per_page=1");
        if (!in_array($comparison['status'] ?? null, ['ahead', 'identical', 'behind', 'diverged'], true)
            || !is_int($comparison['ahead_by'] ?? null)) {
            throw new RuntimeException("Incomplete comparison for $tag.");
        }
        if (in_array($comparison['status'], ['ahead', 'identical'], true)) {
            return [$tag, $comparison['ahead_by']];
        }
    }
    return [null, null];
}

/** HEAD and the default branch can change between reads. Require the exact root blob. */
function composerFacts(?array $entry, ?array $blob): array
{
    if ($entry === null && $blob === null) {
        return [];
    }
    if (!isset($entry['oid'], $blob['oid'], $blob['text']) || ($blob['isTruncated'] ?? true)
        || $entry['oid'] !== $blob['oid']) {
        throw new RuntimeException('Incomplete or changed composer.json.');
    }
    $manifest = json_decode($blob['text'], true, flags: JSON_THROW_ON_ERROR);
    if (empty($manifest['name']) || !is_string($manifest['name'])) {
        throw new RuntimeException('Missing Composer package name.');
    }
    $facts = ['package' => $manifest['name'], 'type' => $manifest['type'] ?? 'library'];
    foreach (['require', 'require-dev'] as $scope) {
        if (!empty($manifest[$scope])) {
            $facts[$scope] = $manifest[$scope];
            ksort($facts[$scope]);
        }
    }
    foreach ($manifest['scripts'] ?? [] as $script => $command) {
        if (preg_match('/^test(?:$|[:-])/', $script)) {
            $facts['scripts'][$script] = $command;
        }
    }
    return $facts;
}

function repositoryFacts(array $repo, callable $api): array
{
    $name = $repo['name'];
    $base = "repos/brightnucleus/$name";
    $branch = $repo['defaultBranchRef'] ?? null;
    if (!$repo['isEmpty'] && empty($branch['name'])) {
        throw new RuntimeException("Cannot inspect the default branch of $name.");
    }
    $facts = ['id' => $repo['databaseId'], 'branch' => $branch['name'] ?? null, 'archived' => $repo['isArchived']];
    // Committing a snapshot would immediately invalidate its own revision.
    if ($name === 'duct-tape') {
        return $facts;
    }
    if ($repo['isEmpty']) {
        return $facts + ['head' => null];
    }
    $commit = $branch['target'] ?? null;
    if (!isset($commit['oid']) || !is_array($commit['tree']['entries'] ?? null)
        || !is_array($repo['refs']['nodes'] ?? null) || !is_int($repo['refs']['totalCount'] ?? null)) {
        throw new RuntimeException("Cannot inspect the default branch of $name.");
    }
    $files = [];
    foreach ($commit['tree']['entries'] as $entry) {
        if (!isset($entry['name'], $entry['oid'], $entry['size'], $entry['type'])) {
            throw new RuntimeException('Incomplete root tree.');
        }
        $files[$entry['name']] = $entry;
    }
    ksort($files);
    $facts['head'] = $commit['oid'];
    [$facts['tag'], $facts['ahead']] = releaseDistance($repo, $commit['oid'], $api);
    $facts += composerFacts($files['composer.json'] ?? null, $repo['manifest'] ?? null);

    $facts['testFiles'] = 0;
    foreach ($files as $filename => $entry) {
        if (preg_match('/^php(unit|cs)(-[\w-]+)?\.xml(\.dist)?$/D', $filename)) {
            $facts['configs'][$filename] = $entry['size'] === 0 ? 'empty' : 'present';
        }
        if (in_array($filename, ['test', 'tests'], true) && $entry['type'] === 'tree') {
            $tree = $api("$base/git/trees/{$entry['oid']}?recursive=1");
            if (($tree['truncated'] ?? true) || !is_array($tree['tree'] ?? null)) {
                throw new RuntimeException("Incomplete test tree in $name.");
            }
            foreach ($tree['tree'] as $file) {
                if (!isset($file['type'], $file['path'])) {
                    throw new RuntimeException("Incomplete test tree in $name.");
                }
                if ($file['type'] === 'blob' && str_ends_with($file['path'], 'Test.php')) {
                    $facts['testFiles']++;
                }
            }
        }
    }
    if (isset($files['.github'])) {
        $facts['workflows'] = workflowStates($base, $api);
    }
    return $facts;
}

function workflowStates(string $base, callable $api): array
{
    $pages = $api("$base/actions/workflows?per_page=100", true);
    $workflows = [];
    foreach ($pages as $page) {
        if (!isset($page['total_count']) || $page['total_count'] !== $pages[0]['total_count']
            || !is_array($page['workflows'] ?? null)) {
            throw new RuntimeException('Incomplete workflow list.');
        }
        foreach ($page['workflows'] as $workflow) {
            if (!isset($workflow['path'], $workflow['state'])) {
                throw new RuntimeException('Incomplete workflow list.');
            }
            $workflows[$workflow['path']] = $workflow['state'];
        }
    }
    if (count($workflows) !== ($pages[0]['total_count'] ?? null)) {
        throw new RuntimeException('Incomplete workflow list.');
    }

    $states = [];
    foreach ($workflows as $path => $state) {
        if (str_starts_with($path, '.github/workflows/')) {
            $states[basename($path)] = $state;
        }
    }
    ksort($states);
    return $states;
}
