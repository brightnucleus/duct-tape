<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape;

use RuntimeException;
use Throwable;

/** Include closed arrivals and reopened reports. Ignore historical closures outside the review. */
function upstreamItems(string $name, array $known, string $cutoff, callable $api): array
{
    $base = "repos/brightnucleus/$name";
    $counts = ['issues' => 0, 'openIssues' => 0, 'pulls' => 0, 'openPulls' => 0, 'merged' => 0];
    $items = $seen = [];
    foreach (githubList("$base/issues?state=all", $api) as $item) {
        $pull = isset($item['pull_request']);
        $kind = $pull ? 'pull' : 'issues';
        if (!isset($item['number'], $item['html_url'], $item['created_at'], $item['updated_at'], $item['comments'])
            || !in_array($item['state'] ?? null, ['open', 'closed'], true)
            || $item['html_url'] !== "https://github.com/brightnucleus/$name/$kind/{$item['number']}") {
            throw new RuntimeException("Incomplete or unexpected item for $name.");
        }
        $url = $item['html_url'];
        if (isset($seen[$url])) {
            throw new RuntimeException("Repeated $url during pagination. Retry this repository.");
        }
        $seen[$url] = true;
        $state = isset($item['pull_request']['merged_at']) ? 'merged' : $item['state'];
        $counts[$pull ? 'pulls' : 'issues']++;
        if ($state === 'open') {
            $counts[$pull ? 'openPulls' : 'openIssues']++;
        } elseif ($state === 'merged') {
            $counts['merged']++;
        }
        if ($state !== 'open' && $item['created_at'] < $cutoff && !isset($known[$url])) {
            continue;
        }
        $current = ['state' => $state, 'updatedAt' => $item['updated_at'], 'comments' => $item['comments']];
        if ($pull) {
            $pr = $api("$base/pulls/{$item['number']}");
            if (($pr['html_url'] ?? null) !== $url || ($pr['updated_at'] ?? null) !== $item['updated_at']
                || !isset($pr['head']['sha'], $pr['base']['sha'], $pr['review_comments'])) {
                throw new RuntimeException("Incomplete or changed PR at $url. Retry this repository.");
            }
            $current += ['patch' => $pr['head']['sha'], 'base' => $pr['base']['sha'],
                'reviewComments' => $pr['review_comments']];
        }
        $items[$url] = $current;
    }
    if ($missing = array_diff_key($known, $items)) {
        throw new RuntimeException('Check access or transfers for ' . implode(', ', array_keys($missing)));
    }
    ksort($items, SORT_NATURAL);
    return [$counts, $items];
}

/** Never replace the reviewed evidence with fresh metadata. */
function triage(array $ledger, array $catalog, array $selection, ?callable $api): array
{
    $report = ['auditedAt' => $ledger['auditedAt'], 'live' => $api !== null, 'original' => [], 'later' => [],
        'counts' => [], 'errors' => []];
    $known = [];
    foreach (['original', 'later'] as $group) {
        foreach ($ledger[$group] as $entry) {
            $url = $entry['url'];
            if (!preg_match('~^https://github\.com/brightnucleus/([\w.-]+)/(issues|pull)/[1-9]\d*$~D', $url, $parts)
                || $parts[1] === 'duct-tape' || !isset($ledger['reviewedHeads'][$parts[1]])
                || ($parts[2] === 'pull') !== isset($entry['patch']) || isset($known[$parts[1]][$url])) {
                throw new RuntimeException("Unexpected or duplicate triage entry $url.");
            }
            $name = $parts[1];
            $known[$name][$url] = true;
            if (!$selection || isset($selection[$name])) {
                $report[$group][] = ['owner' => $name, 'reviewedHead' => $ledger['reviewedHeads'][$name]] + $entry;
            }
        }
    }
    if (!$api) {
        return $report;
    }

    $repos = discover($catalog, $api);
    unset($repos['duct-tape']);
    foreach (array_diff_key($selection ?: $known, $repos) as $name => $_) {
        $report['errors'][$name] = 'Repository missing or renamed. Reconcile its identity against the catalog.';
    }
    $observed = [];
    foreach ($repos as $name => $repo) {
        if ($selection && !isset($selection[$name])) {
            continue;
        }
        try {
            [$report['counts'][$name], $items] = upstreamItems($name, $known[$name] ?? [], $ledger['auditedAt'], $api);
            foreach ($items as $url => $current) {
                $observed[$url] = ['head' => $repo['defaultBranchRef']['target']['oid'] ?? null] + $current;
                if (!isset($known[$name][$url])) {
                    $report['later'][] = ['owner' => $name, 'url' => $url, 'outcome' => 'unreviewed',
                        'next' => 'Read the report, discussion and any patch. Reproduce and locate the owning work item.'];
                }
            }
        } catch (Throwable $error) {
            $report['errors'][$name] = $error->getMessage();
        }
    }
    foreach (['original', 'later'] as $group) {
        foreach ($report[$group] as $index => $entry) {
            $current = $observed[$entry['url']] ?? null;
            $review = ['head' => $entry['reviewedHead'] ?? null, 'state' => $entry['state'] ?? 'open'] + $entry;
            $changed = $current === null ? ['unavailable'] : [];
            foreach ($current ?? [] as $field => $value) {
                if (($review[$field] ?? null) !== $value) {
                    $changed[] = $field;
                }
            }
            $report[$group][$index] += ['current' => $current, 'changed' => $changed];
        }
    }
    return $report;
}
