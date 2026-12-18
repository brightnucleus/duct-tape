<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape;

use RuntimeException;

require __DIR__ . '/../src/GitHub.php';
require __DIR__ . '/../src/Inventory.php';

function check(bool $ok, string $description): void
{
    if (!$ok) {
        throw new RuntimeException($description);
    }
    echo "ok - $description\n";
}

function fails(callable $run, string $reason): void
{
    try {
        $run();
    } catch (RuntimeException $error) {
        check(str_contains($error->getMessage(), $reason), $reason);
        return;
    }
    throw new RuntimeException("Expected failure for $reason.");
}

function repository(int $id, string $name, ?array $manifest = null): array
{
    return [
        'name' => $name, 'databaseId' => $id, 'visibility' => 'PUBLIC',
        'isArchived' => false, 'isEmpty' => false,
        'defaultBranchRef' => [
            'name' => 'main',
            'target' => [
                'oid' => 'head',
                'tree' => ['entries' => $manifest ? [
                    ['name' => 'composer.json', 'oid' => 'blob', 'type' => 'blob', 'size' => strlen(json_encode($manifest))],
                ] : []],
            ],
        ],
        'manifest' => $manifest ? ['text' => json_encode($manifest), 'oid' => 'blob', 'isTruncated' => false] : null,
        'refs' => ['nodes' => [], 'totalCount' => 0],
    ];
}

/** Simulate one repository per page, including a partial final read. */
function pages(array $repos): array
{
    $pages = [];
    foreach ($repos as $i => $repo) {
        $pages[] = ['data' => ['organization' => ['repositories' => [
            'nodes' => [$repo], 'totalCount' => count($repos),
            'pageInfo' => ['hasNextPage' => $i + 1 < count($repos)],
        ]]]];
    }
    return $pages;
}

function fixture(array $responses): callable
{
    return static function (string $path, bool $paginate = false) use ($responses): array {
        if ($paginate !== ($path === 'graphql' || str_contains($path, 'per_page=100'))) {
            throw new RuntimeException("Wrong pagination mode for $path.");
        }
        return $responses[$path] ?? throw new RuntimeException("Unavailable endpoint $path.");
    };
}

$library = repository(11, 'library', [
    'name' => 'brightnucleus/different-name',
    'require' => ['brightnucleus/b' => '^1'],
    'require-dev' => ['phpunit/phpunit' => '^10'],
    'scripts' => ['test' => 'vendor/bin/phpunit', 'test-coverage' => 'echo "No tests yet."', 'other' => 'echo ignored'],
]);
$library['defaultBranchRef']['name'] = 'master';
$library['defaultBranchRef']['target']['tree']['entries'][] = ['name' => 'phpunit.xml.dist', 'type' => 'blob', 'oid' => 'config', 'size' => 0];
$library['defaultBranchRef']['target']['tree']['entries'][] = ['name' => 'tests', 'type' => 'tree', 'oid' => 'suite', 'size' => 0];
$library['defaultBranchRef']['target']['tree']['entries'][] = ['name' => '.github', 'type' => 'tree', 'oid' => 'github', 'size' => 0];
$library['refs'] = ['totalCount' => 3, 'nodes' => [
    ['name' => 'v1.9.0', 'target' => ['oid' => 'older']],
    ['name' => 'v1.10.0', 'target' => ['oid' => 'tag', 'target' => ['oid' => 'stable']]],
    ['name' => 'v2.0.0-beta', 'target' => ['oid' => 'head']],
]];
$archive = repository(12, 'docs');
$archive['isArchived'] = true;
$consumer = repository(13, 'b', ['name' => 'brightnucleus/b', 'require' => ['brightnucleus/different-name' => '^1']]);
$responses = [
    'graphql' => pages([$library, $archive, $consumer]),
    'repos/brightnucleus/library/compare/stable...head?per_page=1' => ['status' => 'ahead', 'ahead_by' => 2],
    'repos/brightnucleus/library/git/trees/suite?recursive=1' => [
        'truncated' => false,
        'tree' => [['type' => 'blob', 'path' => 'Unit/ExampleTest.php'], ['type' => 'blob', 'path' => 'bootstrap.php']],
    ],
    'repos/brightnucleus/library/actions/workflows?per_page=100' => [
        ['total_count' => 2, 'workflows' => [['path' => 'dynamic/bot', 'state' => 'active']]],
        ['total_count' => 2, 'workflows' => [['path' => '.github/workflows/test.yml', 'state' => 'disabled_inactivity']]],
    ],
];

$directory = sys_get_temp_dir() . '/duct-tape-' . bin2hex(random_bytes(6));
mkdir($directory);
$file = "$directory/repositories.json";
try {
    $log = refresh($file, fixture($responses));
    $before = file_get_contents($file);
    $catalog = readJson($file);
    check($log === ['Added b', 'Added docs', 'Added library'], 'All pages are included in stable name order');
    check($catalog['docs']['archived'] && !isset($catalog['docs']['package']), 'Archive without a manifest stays visible');
    check($catalog['b']['tag'] === null && $catalog['b']['ahead'] === null, 'Untagged projects have no release distance');
    $row = $catalog['library'];
    check($row['tag'] === 'v1.10.0' && $row['ahead'] === 2, 'Stable versions sort numerically and annotated tags resolve to commits');
    check($row['branch'] === 'master' && $catalog['b']['branch'] === 'main', 'Default branches come from GitHub');
    check($row['testFiles'] === 1 && $row['configs']['phpunit.xml.dist'] === 'empty', 'Test files and empty configs are distinct');
    check(array_keys($row['scripts']) === ['test', 'test-coverage'] && !isset($row['require']['php']), 'Only test scripts are recorded and missing PHP stays unknown');
    check($row['workflows'] === ['test.yml' => 'disabled_inactivity'], 'Workflow pagination preserves disabled states');

    $empty = repository(14, 'empty');
    $empty['isEmpty'] = true;
    $empty['defaultBranchRef'] = null;
    $emptyFacts = repositoryFacts($empty, fixture([]));
    check($emptyFacts['branch'] === null && $emptyFacts['head'] === null, 'Empty repositories do not invent a default branch');

    $tagged = $library;
    $tagged['refs']['totalCount'] = 101;
    $tagPages = [
        'repos/brightnucleus/library/tags?per_page=100' => [
            array_map(fn($n) => ['name' => "v1.0.$n", 'commit' => ['sha' => 'head']], range(0, 99)),
            [['name' => 'v2.0.0', 'commit' => ['sha' => 'side']]],
        ],
        'repos/brightnucleus/library/compare/side...head?per_page=1' => ['status' => 'diverged', 'ahead_by' => 3],
    ];
    check(releaseDistance($tagged, 'head', fixture($tagPages)) === ['v1.0.99', 0], 'Paginate tags and skip a newer release on a divergent branch');
    array_pop($tagPages['repos/brightnucleus/library/tags?per_page=100']);
    fails(fn() => releaseDistance($tagged, 'head', fixture($tagPages)), 'Incomplete tag list');

    $policy = readJson(__DIR__ . '/../catalog/support.json');
    $snapshot = readJson(__DIR__ . '/../catalog/repositories.json');
    check(array_keys($snapshot) === array_keys($policy['repositories']), 'Support entries match the catalog in repository order');
    $policy['repositories']['library'] = ['role' => 'library', 'support' => 'maintained'];
    $unknown = supportFor('library', $row, $policy);
    check($unknown['php']['minimum'] === 'review individually' && !isset($unknown['proposedTargets']['wordpress']), 'Unknown minimums need review without assuming WordPress');
    $row['require']['php'] = '>=8.0';
    $policy['repositories']['library']['wordpress'] = true;
    $declared = supportFor('library', $row, $policy);
    check($declared['php'] === ['minimum' => 'keep declared minimum', 'testThrough' => '8.6']
        && isset($declared['proposedTargets']['wordpress']), 'Keep declared minimums and separate PHP policy from WordPress proposals');
    $policy['repositories']['library']['support'] = 'legacy';
    check(!isset(supportFor('library', $row, $policy)['php']), 'Legacy packages do not inherit maintained targets');
    check(supportFor('renamed', $row, $policy)['support'] === 'undecided', 'New names require a support decision');

    $catalog['dev'] = ['package' => 'brightnucleus/dev', 'require-dev' => ['brightnucleus/different-name' => '*']];
    $catalog['leaf'] = ['package' => 'brightnucleus/leaf', 'require' => ['brightnucleus/b' => '*']];
    $paths = consumers($catalog, 'library');
    check($paths['runtime'] === ['b' => '^1'] && $paths['development'] === ['dev' => '*'], 'Resolve Composer names and separate dev edges');
    check($paths['transitive'] === ['leaf' => ['library', 'b', 'leaf']], 'Runtime cycles terminate without including the starting package');
    fails(fn() => packageIndex($catalog + ['other' => $row]), 'Duplicate package');

    $responses['graphql'] = pages([$archive, $consumer, $library]);
    check(refresh($file, fixture($responses)) === [] && file_get_contents($file) === $before, 'Reordered pages produce identical bytes');
    $partial = $responses;
    array_pop($partial['graphql']);
    fails(fn() => refresh($file, fixture($partial)), 'Missing page');
    $partial = $responses;
    array_pop($partial['repos/brightnucleus/library/actions/workflows?per_page=100']);
    fails(fn() => refresh($file, fixture($partial)), 'Incomplete workflow list');
    $partial = $responses;
    $partial['repos/brightnucleus/library/git/trees/suite?recursive=1']['truncated'] = true;
    fails(fn() => refresh($file, fixture($partial)), 'Incomplete test tree');
    $partial['graphql'] = pages([$archive, $consumer, array_replace($library, ['defaultBranchRef' => null])]);
    fails(fn() => refresh($file, fixture($partial)), 'Cannot inspect the default branch');
    $invalid = $library;
    unset($invalid['defaultBranchRef']['target']['tree']['entries'][0]['oid']);
    $partial['graphql'] = pages([$archive, $consumer, $invalid]);
    fails(fn() => refresh($file, fixture($partial)), 'Incomplete root tree');
    $partial['graphql'] = pages([$archive, $consumer, array_replace($library, ['visibility' => 'PRIVATE'])]);
    fails(fn() => refresh($file, fixture($partial)), 'non-public repository');
    $partial['graphql'] = pages([$archive, $consumer, array_replace($library, ['name' => 'renamed']), repository(14, 'library')]);
    fails(fn() => refresh($file, fixture($partial)), 'name library was reused');
    $missing = ['graphql' => pages([$consumer, $archive])];
    fails(fn() => refresh($file, fixture($missing)), 'missing or inaccessible');
    $missing['repositories/11'] = ['full_name' => 'other/library'];
    fails(fn() => refresh($file, fixture($missing)), 'other/library');
    $library['manifest']['oid'] = 'changed';
    $responses['graphql'] = pages([$archive, $consumer, $library]);
    fails(fn() => refresh($file, fixture($responses)), 'changed composer.json');
    check(file_get_contents($file) === $before, 'A partial refresh never replaces the snapshot');

    $consumer['isArchived'] = true;
    $archive['name'] = 'documentation';
    $library['manifest']['oid'] = 'blob';
    $responses['graphql'] = pages([$library, $archive, $consumer]);
    $log = refresh($file, fixture($responses));
    check(in_array('Archived b', $log) && str_contains(implode(' ', $log), 'Renamed docs to documentation'), 'Report archives and renames by stable ID');
} finally {
    if (is_file($file)) {
        unlink($file);
    }
    rmdir($directory);
}
