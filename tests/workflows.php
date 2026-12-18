<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape;

use RuntimeException;

require __DIR__ . '/../src/Environment.php';
require __DIR__ . '/../src/Checkout.php';
require __DIR__ . '/../src/Verify.php';

/** Exercise the shared action offline, with a different process for each case. */
function exercise(string $work, array $command, array $env, string $expected, bool $success = false): void
{
    [$status, $output] = runTool($command, $work, $env + [
        'PATH' => getenv('PATH'), 'RUNNER_TEMP' => $work, 'BN_MODE' => 'current',
        'BN_PHP' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
        'BN_EXTENSIONS' => 'dom, mbstring, simplexml, tokenizer, xml, xmlwriter',
        'BN_TEST_TOOLS' => 'phpunit/phpunit:^9.6', 'COMPOSER_DISABLE_NETWORK' => '1',
    ], true);
    if (($status === 0) !== $success || !str_contains($output, $expected)) {
        throw new RuntimeException("Expected $expected. Got exit $status.\n$output");
    }
    echo 'ok - ', $success ? 'accept' : 'reject', " - $expected\n";
}

if ($argc !== 1 && ($argc !== 3 || $argv[1] !== '--root')) {
    throw new RuntimeException('Usage: php tests/workflows.php [--root DIR]');
}
$shared = workspaceRoot($argv[2] ?? dirname(__DIR__, 2)) . '/.github';
verifyOrigin($shared, '.github');
$install = ['bash', "$shared/ci/install.sh"];
$test = [PHP_BINARY, "$shared/ci/phpunit.php"];
$work = sys_get_temp_dir() . '/duct-tape-' . bin2hex(random_bytes(8));
if (!mkdir($work, 0700)) {
    throw new RuntimeException("Cannot create $work.");
}

try {
    exercise($work, $install, [], 'Missing or empty composer.json');
    file_put_contents("$work/composer.json", '{}');
    exercise($work, $install, ['BN_PHP' => '8.99'], 'Unexpected PHP version');
    exercise($work, $install, ['BN_EXTENSIONS' => 'missing_fixture'], 'Missing PHP extension missing_fixture');
    exercise($work, $install, ['BN_TEST_TOOLS' => '--ignore-platform-reqs'], 'Expected a package:constraint');

    exercise($work, $test, [], 'Missing phpunit.xml or phpunit.xml.dist');
    file_put_contents("$work/phpunit.xml.dist", " \n");
    exercise($work, $test, [], 'Empty PHPUnit configuration');
    file_put_contents("$work/phpunit.xml", '<phpunit/>');
    exercise($work, $test, [], 'Both PHPUnit configurations exist');
    exercise($work, $test, ['BN_CONFIG' => 'phpunit.xml.dist'], 'Empty PHPUnit configuration');
    exercise($work, $test, ['BN_CONFIG' => 'phpunit.xml'], 'Missing vendor/bin/phpunit');

    // A fake runner can exit successfully without running any tests, just like
    // a bootstrap that exits early. A stale report must never satisfy the check.
    mkdir("$work/vendor/bin", 0700, true);
    file_put_contents("$work/vendor/bin/phpunit", <<<'PHP'
<?php
$report = array_search('--log-junit', $argv, true);
$clover = array_search('--coverage-clover', $argv, true);
if (!$report || (bool) $clover === in_array('--no-coverage', $argv, true)) {
    exit(4);
}
$case = getenv('CASE');
if ($case === 'missing') {
    exit(0);
}
$children = match ($case) {
    'empty' => '',
    'skipped' => '<testcase><skipped/></testcase>',
    'failure' => '<testcase><failure/></testcase>',
    default => '<testcase/>',
};
file_put_contents($argv[$report + 1], "<testsuites><testsuite>$children</testsuite></testsuites>");
if ($clover && $case !== 'no-driver') {
    file_put_contents($argv[$clover + 1], '<coverage><project><metrics statements="0"/></project></coverage>');
}
exit($case === 'nonzero' ? 3 : 0);
PHP);
    exercise($work, $test, ['BN_CONFIG' => 'phpunit.xml'], '0 skipped, 0 failed', true);
    unlink("$work/phpunit.xml.dist");
    exercise($work, $test, [], "Configuration $work/phpunit.xml", true);
    rename("$work/phpunit.xml", "$work/phpunit.xml.dist");
    exercise($work, $test, [], "Configuration $work/phpunit.xml.dist", true);

    file_put_contents("$work/junit.xml", '<testsuites><testsuite><testcase/></testsuite></testsuites>');
    exercise($work, $test, ['CASE' => 'missing'], 'Missing or invalid PHPUnit report');
    exercise($work, $test, ['CASE' => 'empty'], '0 tests, 0 skipped, 0 failed');
    exercise($work, $test, ['CASE' => 'skipped'], '1 skipped');
    exercise($work, $test, ['CASE' => 'failure'], '1 failed');
    exercise($work, $test, ['CASE' => 'nonzero'], 'PHPUnit exit 3');
    exercise($work, $test, ['BN_MIN_TESTS' => '0'], 'must be a positive integer');
    exercise($work, $test, ['BN_MIN_TESTS' => '2'], 'minimum 2');
    exercise($work, $test, ['BN_MODE' => 'coverage', 'CASE' => 'no-driver'], 'Missing or invalid PHPUnit report');
    exercise($work, $test, ['BN_MODE' => 'coverage'], 'Clover contains no executable statements');
} finally {
    removeVerificationRoot($work);
}
