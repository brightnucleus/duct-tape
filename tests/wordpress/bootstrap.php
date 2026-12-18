<?php declare(strict_types=1);

$library = getenv('WP_TESTS_DIR');
foreach (['functions.php', 'bootstrap.php'] as $file) {
    if (!is_file("$library/includes/$file")) {
        throw new RuntimeException("Missing WordPress test library file $library/includes/$file");
    }
}
define('WP_TESTS_CONFIG_FILE_PATH', __DIR__ . '/wp-tests-config.php');
define('WP_TESTS_PHPUNIT_POLYFILLS_PATH', '/suite/vendor/yoast/phpunit-polyfills');
require "$library/includes/functions.php";

$plugins = [getenv('BN_MODE') . '/plugin.php', 'content/plugin.php'];
$GLOBALS['wp_tests_options']['active_plugins'] = getenv('BN_FIRST') === 'content' ? array_reverse($plugins) : $plugins;
require "$library/includes/bootstrap.php";
