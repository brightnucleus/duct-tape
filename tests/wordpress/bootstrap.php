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

$package = explode('=', (string) getenv('BN_LOCAL'))[0];
$mode = getenv('BN_MODE');
define('BN_LOCAL_PACKAGE', $mode === 'published' ? '' : $package);
if ($package === 'settings') {
    // Neither of the other plugins may supply the optional dependency manager.
    define('BN_SETTINGS_PLUGIN', BN_LOCAL_PACKAGE ? 'local' : 'settings');
    require '/suite/plugins/' . BN_SETTINGS_PLUGIN . '/vendor/autoload.php';
} else {
    if ($package === 'config') {
        define('BN_RENDER_PLUGIN', in_array($mode, ['local', 'render_only'], true) ? 'local' : 'published');
        define('BN_CONTENT_PLUGIN', in_array($mode, ['local', 'content_only'], true) ? 'local_content' : 'content');
    } else {
        define('BN_RENDER_PLUGIN', BN_LOCAL_PACKAGE === 'custom-content' ? 'published' : $mode);
        define('BN_CONTENT_PLUGIN', BN_LOCAL_PACKAGE === 'custom-content' ? 'local' : 'content');
    }
    $plugins = [BN_RENDER_PLUGIN . '/plugin.php', BN_CONTENT_PLUGIN . '/plugin.php'];
    $GLOBALS['wp_tests_options']['active_plugins'] = getenv('BN_FIRST') === 'content' ? array_reverse($plugins) : $plugins;
}
require "$library/includes/bootstrap.php";
