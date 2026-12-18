<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape;

use RuntimeException;

require __DIR__ . '/../src/Environment.php';
require __DIR__ . '/../src/Verify.php';

/** Run the real tools in a disposable package without modifying their installation. */
function quality(string $path, string $expected, bool $success = false, ?string $runner = null): void
{
    [$exit, $output] = runTool([PHP_BINARY, $runner ?? __DIR__ . '/../quality/check.php'], $path, null, true);
    if (($exit === 0) !== $success || !str_contains($output, $expected)) {
        throw new RuntimeException("Expected $expected. Got exit $exit.\n$output");
    }
    echo 'ok - ', $success ? 'accept' : 'reject', " - $expected\n";
}

$work = sys_get_temp_dir() . '/duct-tape-' . bin2hex(random_bytes(8));
if (!mkdir($work, 0700)) {
    throw new RuntimeException("Cannot create $work");
}
try {
    mkdir("$work/src");
    $manifest = '{"name":"example/fixture","require":{"php":">=8.0"}}';
    file_put_contents("$work/composer.json", $manifest);
    [$status, $output] = runTool(
        ['composer', '--no-plugins', '--no-scripts', '--no-interaction', 'dump-autoload'],
        $work, ['COMPOSER_DISABLE_NETWORK' => '1'] + getenv(), true
    );
    if ($status !== 0) {
        throw new RuntimeException($output);
    }
    $xml = "$work/phpcs.xml.dist";
    quality($work, 'Missing or empty phpcs.xml.dist');
    $library = '<ruleset name="Library"><file>src</file><rule ref="BrightNucleus"/></ruleset>';
    file_put_contents($xml, $library);
    quality($work, 'No PHP files in src');

    $path = "$work/src/Greeting.php";
    $php = file_get_contents(__DIR__ . '/fixtures/quality/Greeting.php');
    file_put_contents($path, $php);
    quality($work, 'BrightNucleus · PHP files 1', true);
    file_put_contents($path, str_replace('    return', "\treturn", $php));
    quality($work, 'Generic.WhiteSpace.DisallowTabIndent');
    $greeting = "return 'Hi ' . \$name;";
    file_put_contents($path, str_replace($greeting, 'return 42;', $php));
    quality($work, '[return.type]');
    file_put_contents($path, str_replace($greeting, 'return array_is_list([]);', $php));
    quality($work, 'PHPCompatibility.FunctionUse.NewFunctions.array_is_listFound');
    $finally = "try {\n        return \$name;\n    } finally {\n        return '';\n    }";
    file_put_contents($path, str_replace($greeting, $finally, $php));
    quality($work, 'PHPCompatibility.ControlStructures.RemovedReturnFromFinally');
    file_put_contents($path, "<?php function broken(\n");
    quality($work, 'PHP lint failed');
    unlink($path);

    $wordpress = '<ruleset name="WordPress fixture"><file>src</file><config name="minimum_wp_version" value="6.0"/>'
        . '<rule ref="BrightNucleusWordPress"/></ruleset>';
    $path = "$work/src/visitor.php";
    $wp = file_get_contents(__DIR__ . '/fixtures/quality/visitor.php');
    file_put_contents($xml, $wordpress);
    file_put_contents($path, $wp);
    quality($work, 'WordPress 6.0', true);
    file_put_contents($path, str_replace("\treturn", '    return', $wp));
    quality($work, 'Generic.WhiteSpace.DisallowSpaceIndent');
    $query = "global \$wpdb;\n\treturn \$wpdb->prepare( 'SELECT * FROM %i', \$name );";
    file_put_contents($path, str_replace("return esc_html( 'Hi ' . \$name );", $query, $wp));
    quality($work, 'WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder');
    file_put_contents($xml, str_replace('6.0', '6.2', $wordpress));
    quality($work, 'WordPress 6.2', true);
    file_put_contents($xml, str_replace('minimum_wp_version', 'minimum_supported_wp_version', $wordpress));
    quality($work, 'Set minimum_wp_version');
    file_put_contents($xml, str_replace('6.0', '8.0', $wordpress));
    quality($work, 'reviewed WordPress release');

    file_put_contents($xml, str_replace('BrightNucleus', 'PSR2', $library));
    quality($work, 'Select exactly one shared profile');
    file_put_contents($xml, $library);
    file_put_contents("$work/composer.json", '{}');
    quality($work, 'Review the package PHP minimum');
    file_put_contents("$work/composer.json", $manifest);
    mkdir("$work/incomplete");
    copy(__DIR__ . '/../quality/check.php', "$work/incomplete/check.php");
    quality($work, '/incomplete/vendor/bin/phpcs', false, "$work/incomplete/check.php");
} finally {
    removeVerificationRoot($work);
}
