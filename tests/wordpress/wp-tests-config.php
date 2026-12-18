<?php declare(strict_types=1);

// The test container shares only its disposable MySQL container's loopback.
define('DB_NAME', 'wordpress');
define('DB_USER', 'wordpress');
define('DB_PASSWORD', 'wordpress');
define('DB_HOST', '127.0.0.1');
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', '');
define('WP_TESTS_DOMAIN', 'example.test');
define('WP_TESTS_EMAIL', 'admin@example.test');
define('WP_TESTS_TITLE', 'Duct Tape');
define('WP_PHP_BINARY', PHP_BINARY);
define('WP_DEBUG', true);
define('WP_HTTP_BLOCK_EXTERNAL', true);
define('ABSPATH', '/suite/core/vendor/johnpbloch/wordpress-core/');
define('WP_PLUGIN_DIR', '/suite/plugins');
$table_prefix = 'bn_' . getenv('BN_MODE') . '_' . getenv('BN_FIRST') . '_';
