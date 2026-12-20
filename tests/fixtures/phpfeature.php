<?php declare(strict_types=1);

// Characterize the published PHP 5.2 family without activating the Composer 1 plugin.
// The final checks deliberately reproduce known defects in the historical implementation.
$root = $argv[1] ?? throw new InvalidArgumentException('Pass the export directory from docs/php-52.md.');
require "$root/config-52/src/BrightNucleus_ConfigInterface.php";
require "$root/config-52/src/BrightNucleus_Config.php";
require "$root/php-releases/src/PHPReleases.php";
require "$root/phpfeature/src/FeatureInterface.php";
require "$root/phpfeature/src/PHPFeature_SemanticVersion.php";
require "$root/phpfeature/src/PHPFeature.php";

function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

// Small, version-ordered selection from the PHP.net release feeds.
$dates = [
    '5.4.2' => '2012-05-03',
    '5.4.3' => '2012-05-08',
    '5.6.40' => '2019-01-10',
    '7.0.0' => '2015-12-03',
    '7.4.33' => '2022-11-03',
    '8.0.0' => '2020-11-26',
];
$config = new BrightNucleus_Config($dates + ['missing/date' => null]);
check($config->hasKey('missing/date') && $config->getKey('missing/date') === null, 'Lost a present null.');
check($config->getKey('5.4.3') === $dates['5.4.3'], 'Dotted keys must stay literal.');
$releases = new PHPReleases(new BrightNucleus_Config($dates));
check($releases->getAll() === $dates, 'Changed release order.');
check($releases->getReleaseDate('7.0.0')->format('Y-m-d') === '2015-12-03', 'Changed date.');
check(!$releases->exists('6.0.0') && $releases->getReleaseDate('6.0.0') === false, 'Unexpected PHP 6.');

final class FeatureProbe extends PHPFeature
{
    public function __construct(PHPReleases $releases, string $version, array $rules)
    {
        parent::__construct($version, new BrightNucleus_Config($rules));
        $this->releases = $releases;
    }
}

$rules = [
    'patch' => '>5.4.2',
    'stable' => '>=5.4.3',
    'skip-six' => '>5.6.40',
    'eight' => '>7.4.33',
    'conflict' => ['>=5.4.3', '<5.4.3'],
    'exclude' => '!=5.4.2',
];
$before = new FeatureProbe($releases, '5.4.2', $rules);
$after = new FeatureProbe($releases, '5.4.3', $rules);
check(!$before->isSupported('patch') && $after->isSupported('patch'), 'Strict boundary changed.');
check((string) $before->getMinimumRequired('patch') === '5.4.3', 'Unexpected patch minimum.');
check((string) $before->getMinimumRequired('skip-six') === '7.0.0', 'Unexpected successor to 5.6.40.');
check((string) $before->getMinimumRequired('eight') === '8.0.0', 'Unexpected successor to 7.4.33.');
$rc = new FeatureProbe($releases, '5.4.3-RC1', $rules);
check(!$rc->isSupported('stable'), 'A prerelease passed the stable threshold.');
try {
    new PHPFeature('5.4.3RC1');
    throw new LogicException('Recheck native PHP prerelease parsing.');
} catch (RuntimeException $error) {
    check(str_contains($error->getMessage(), 'Failed to validate version'), 'Unexpected prerelease error.');
}
echo "Literal keys, release dates, strict bounds and prerelease checks passed.\n";

foreach (['conflict', ['patch', 'unknown']] as $request) {
    check(!$after->isSupported($request), 'Unexpected support.');
    check((string) $after->getMinimumRequired($request) === '5.4.3', 'Recheck the old minimum discrepancy.');
}
try {
    $after->getMinimumRequired('exclude');
    throw new LogicException('Recheck exclusion handling.');
} catch (RuntimeException $error) {
    check($error->getMessage() === 'NotEqual operator is not implemented.', 'Unexpected exclusion error.');
}
echo "Reproduced misleading minima for conflicting and unknown features, and the exclusion error.\n";
