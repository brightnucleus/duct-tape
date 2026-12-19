<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape;

use RuntimeException;

require __DIR__ . '/../src/GitHub.php';
require __DIR__ . '/../src/Inventory.php';
require __DIR__ . '/../src/Triage.php';
require __DIR__ . '/../src/ReleasePlan.php';

function check(bool $passed, string $message): void
{
    if (!$passed) {
        throw new RuntimeException($message);
    }
    echo "ok - $message\n";
}

function rejects(callable $run, string $reason): void
{
    try {
        $run();
    } catch (RuntimeException $error) {
        check(str_contains($error->getMessage(), $reason), $reason);
        return;
    }
    throw new RuntimeException("Expected $reason.");
}

function responses(array $data): callable
{
    return static function (string $path, bool $paginate = false) use ($data): array {
        if ($paginate !== ($path === 'graphql' || str_contains($path, 'per_page=100'))) {
            throw new RuntimeException("Wrong pagination mode for $path.");
        }
        return $data[$path] ?? throw new RuntimeException("Unavailable endpoint $path.");
    };
}

function organization(array $repos): array
{
    return [['data' => ['organization' => ['repositories' => [
        'nodes' => array_values($repos), 'totalCount' => count($repos), 'pageInfo' => ['hasNextPage' => false],
    ]]]]];
}

function repository(string $name, int $id, string $head, array $tags = []): array
{
    $nodes = [];
    foreach ($tags as $tag => $sha) {
        $nodes[] = ['name' => $tag, 'target' => ['oid' => $sha]];
    }
    return [
        'name' => $name, 'databaseId' => $id, 'visibility' => 'PUBLIC', 'isEmpty' => false, 'isArchived' => false,
        'defaultBranchRef' => ['name' => 'master', 'target' => [
            'oid' => $head, 'tree' => ['entries' => [['name' => 'composer.json', 'oid' => 'blob']]],
        ]],
        'manifest' => ['oid' => 'blob', 'isTruncated' => false, 'text' => json_encode(['name' => "brightnucleus/$name"])],
        'refs' => ['nodes' => $nodes, 'totalCount' => count($nodes)],
    ];
}

$fixture = readJson(__DIR__ . '/fixtures/maintenance.json');
$ledger = readJson(__DIR__ . '/../catalog/triage.json');
$catalog = readJson(__DIR__ . '/../catalog/repositories.json');
$offline = triage($ledger, $catalog, [], null);
$original = $offline['original'];
check(count($original) === 44 && count(array_column($original, 'patch')) === 8
    && count(array_unique(array_column($original, 'owner'))) === 14, 'Original 36 issues and 8 PRs across 14 packages');
foreach ($original as $row) {
    if (empty($row['evidence']) || empty($row['outcome']) || empty($row['next']) || !is_int($row['work'])) {
        throw new RuntimeException("Incomplete review for {$row['url']}.");
    }
}
$duplicate = $ledger;
$duplicate['later'][] = $ledger['original'][0];
rejects(fn() => triage($duplicate, $catalog, [], null), 'duplicate triage entry');

// Replaying these captures must still work when a maintainer updates the live review.
$shortcodes = ['shortcodes' => ['id' => 1]];
$ledger = ['auditedAt' => '2026-12-18T10:15:13Z', 'reviewedHeads' => ['shortcodes' => $fixture['head']],
    'original' => [], 'later' => []];
foreach ($fixture['shortcodes'] as $item) {
    if ($item['state'] === 'open') {
        $entry = ['url' => $item['html_url'], 'updatedAt' => $item['updated_at'], 'comments' => $item['comments']];
        if (isset($item['pull_request'])) {
            $entry += ['patch' => $fixture['pull']['head']['sha'], 'base' => $fixture['pull']['base']['sha'], 'reviewComments' => 0];
        }
        $ledger['original'][] = $entry;
    }
}
$list = 'repos/brightnucleus/shortcodes/issues?state=all&per_page=100';
$pull = 'repos/brightnucleus/shortcodes/pulls/29';
$data = [
    'graphql' => organization([repository('shortcodes', 1, $fixture['head'])]),
    $list => array_chunk($fixture['shortcodes'], 2), $pull => $fixture['pull'],
];
$survey = fn($data) => triage($ledger, $shortcodes, $shortcodes, responses($data));
$first = $survey($data);
check(!$first['errors'] && count($first['original']) === 3 && !$first['later']
    && !array_filter(array_column($first['original'], 'changed')), 'Match paginated items to their reviewed discussion and patch');
check($first['counts']['shortcodes'] === ['issues' => 2, 'openIssues' => 2, 'pulls' => 2, 'openPulls' => 1, 'merged' => 1],
    'Count historical merges without adding them to the open audit');
$data[$list][0][1]['comments']++;
$data[$pull]['head']['sha'] = 'another-patch';
$data[$list][1][1]['state'] = 'closed';
$data[$list][][] = ['number' => 30, 'html_url' => 'https://github.com/brightnucleus/shortcodes/issues/30',
    'created_at' => '2026-12-19T00:00:00Z'] + $data[$list][1][1];
$again = $survey($data);
$changes = array_column($again['original'], 'changed', 'url');
check($changes[$fixture['pull']['html_url']] === ['patch'] && in_array(['comments'], $changes, true)
    && in_array(['state'], $changes, true), 'Flag changed patches, replies and closures independently');
check(count($again['later']) === 1 && $again['later'][0]['current']['state'] === 'closed'
    && $survey($data) === $again, 'Retain even closed arrivals separately and never duplicate them on retry');
unset($data[$list][1]);
check(isset($survey($data)['errors']['shortcodes']), 'A missing original is an incomplete read, not a closure');

$ranges = $fixture['ranges'];
$selection = $repos = $proposals = $answers = $index = [];
foreach ($ranges as $name => $range) {
    $package = "brightnucleus/$name";
    $id = count($selection) + 1;
    $selection[$name] = compact('id', 'package');
    $repos[$name] = repository($name, $id, $range['head'], [$range['tag'] => $range['base']]);
    $proposals[$name] = ['version' => $name === 'dependencies' ? '0.4.0' : '0.5.1', 'remaining' => ['Verify consumer']] + $range;
    $index[$package] = [$range['tag'] => $range['published']];
    $path = "repos/brightnucleus/$name";
    $compare = "$path/compare/{$range['base']}...{$range['head']}";
    $answers["$compare?per_page=1"] = ['status' => 'ahead', 'ahead_by' => 1];
    $answers["$compare?per_page=100"] = [$answers["$compare?per_page=1"] + [
        'commits' => [['sha' => $range['head'], 'commit' => ['message' => $range['subject']]]],
        'files' => array_map(fn($file) => ['filename' => $file], $range['files']),
    ]];
    $answers["$path/pulls?state=open&per_page=100"] = [[]];
    $answers["$path/commits/{$range['head']}/pulls?per_page=100"] = [[]];
}
$plan = fn($repos, $proposals, $index) => releasePlan($proposals, $selection, $selection,
    responses(['graphql' => organization($repos)] + $answers), fn($package) => $index[$package]);
$result = $plan($repos, $proposals, $index);
check(!$result['errors'] && $result['order'] === ['dependencies', 'injector']
    && array_column($result['packages'], 'status') === ['blocked', 'blocked'], 'Two independent proposals with remaining checks');
foreach ($result['packages'] as $name => $report) {
    check($report['changes']['direct'] === [$report['head'] => $ranges[$name]['subject']]
        && $report['packagistReference'] === $report['base'], "$name has one direct commit above its published tag");
}
$ready = $proposals;
$ready['injector']['remaining'] = [];
$report = $plan($repos, $ready, $index)['packages']['injector'];
check($report['status'] === 'blocked' && $report['phpConstraint'] === null
    && $report['nextReleasePhp'] === ['minimum' => '8.0', 'action' => 'declare'],
    'An empty checklist cannot clear an undeclared PHP minimum');
foreach (['>=5.4' => 'raise', '^8.1' => 'review', '>=8.0' => 'keep', '>=8.1' => 'keep'] as $constraint => $action) {
    $live = $repos;
    $live['injector']['manifest']['text'] = json_encode(['name' => 'brightnucleus/injector', 'require' => ['php' => $constraint]]);
    $report = $plan($live, $ready, $index)['packages']['injector'];
    check($report['phpConstraint'] === $constraint && $report['nextReleasePhp']['action'] === $action
        && $report['status'] === ($action === 'keep' ? 'proposed' : 'blocked'),
        "Check the live PHP requirement $constraint before proposing a release");
}
$drift = $repos;
$drift['dependencies']['defaultBranchRef']['target']['oid'] = $ranges['dependencies']['base'];
$changed = $plan($drift, $proposals, $index);
check(array_keys($changed['errors']) === ['dependencies'] && $changed['packages']['dependencies']['status'] === 'stale'
    && $changed['packages']['injector'] === $result['packages']['injector'], 'Head movement invalidates just the affected proposal');
$partial = $repos;
$partial['injector']['refs']['totalCount']++;
$retry = $plan($partial, $proposals, $index);
check(isset($retry['errors']['injector']) && $retry['packages']['dependencies'] === $result['packages']['dependencies']
    && $plan($repos, $proposals, $index) === $result, 'An interrupted read preserves other evidence and permits repeatable recovery');

$proposal = $proposals['injector'];
$head = $proposal['head'];
$tag = $proposal['tag'];
$tags = [$tag => $proposal['base']];
$target = ['v0.5.1' => $head] + $tags;
rejects(fn() => releaseStatus([], $tag, $head, $tags, $tags), 'Incomplete release proposal');
check(releaseStatus($proposal, $tag, $head, [$tag => 'moved'], $tags) === 'stale', 'Detect a moved base tag');
check(releaseStatus($proposal, $tag, $head, $tags, [$tag => 'different']) === 'conflict', 'Reject a mismatched Packagist reference');
check(releaseStatus($proposal, 'v0.5.1', $head, $target, $tags) === 'tagged', 'Wait for indexing without retagging');
check(releaseStatus($proposal, 'v0.5.1', 'later', $target, ['0.5.1' => $head] + $tags) === 'published',
    'Recognize a completed release even after another commit and a different v prefix');
check(releaseStatus($proposal, $tag, $head, $tags, ['0.5.1' => $head]) === 'conflict',
    'A published version without a matching Git tag cannot be reused');
check(releaseStatus(null, null, $head, [], []) === 'untagged' && releaseStatus(null, $tag, $head, $tags, null) === 'unlisted',
    'Separate first releases from repositories missing on Packagist');
check(releaseStatus(null, $tag, $proposal['base'], $tags, $tags) === 'published', 'Skip an already published HEAD');
$released = $repos;
$released['injector'] = repository('injector', $selection['injector']['id'], $head, $target);
$index['brightnucleus/injector'] = $target;
$finished = $plan($released, $proposals, $index);
check(!$finished['errors'] && $finished['packages']['injector']['status'] === 'published'
    && $finished['packages']['injector']['candidateReferences'] === ['tag' => $head, 'packagist' => $head]
    && $plan($released, $proposals, $index) === $finished, 'A resumed release shows both matching references and no new action');

$graph = [
    'app' => ['package' => 'bn/app', 'require' => ['bn/middle' => '^1']],
    'middle' => ['package' => 'bn/middle', 'require' => ['bn/lib' => '^0.3']],
    'lib' => ['package' => 'bn/lib', 'require-dev' => ['bn/app' => '^1']],
];
check(releaseOrder($graph, ['app' => [], 'lib' => []]) === ['lib', 'app'], 'Order through an unselected intermediary and ignore dev edges');
$graph['lib']['require'] = ['bn/app' => '^1'];
rejects(fn() => releaseOrder($graph, $graph), 'runtime dependency cycle');

$path = 'repos/brightnucleus/testbed';
$merge = $fixture['merged']['merge_commit_sha'];
$comparison = "$path/compare/base...$merge?per_page=100";
$pages = [
    "$path/pulls?state=open&per_page=100" => [[$fixture['pull']]],
    $comparison => [
        ['status' => 'ahead', 'ahead_by' => 2, 'files' => [['filename' => 'src/Plugin.php']],
            'commits' => [['sha' => 'direct', 'commit' => ['message' => 'Outside a PR']]]],
        ['status' => 'ahead', 'ahead_by' => 2, 'commits' => [['sha' => $merge, 'commit' => ['message' => 'Merge PR 1']]]],
    ],
    "$path/commits/direct/pulls?per_page=100" => [[]],
    "$path/commits/$merge/pulls?per_page=100" => [[$fixture['merged']]],
];
$changes = releaseChanges('testbed', 'master', 'base', $merge, 2, responses($pages));
check(isset($changes['merged'][$fixture['merged']['html_url']][$merge]) && count($changes['open']) === 1
    && $changes['direct'] === ['direct' => 'Outside a PR'], 'Separate merged work, open patches and direct commits across pages');
array_pop($pages[$comparison]);
rejects(fn() => releaseChanges('testbed', 'master', 'base', $merge, 2, responses($pages)), 'Incomplete release range');
