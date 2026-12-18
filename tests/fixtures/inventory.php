<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape;

use RuntimeException;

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
