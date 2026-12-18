<?php declare(strict_types=1);

// check.php supplies the package's PHP target independently of the tools' PHP.
return [
    'parameters' => [
        'level' => 5,
        'phpVersion' => (int) getenv('BN_PHP_VERSION_ID'),
        'scanFiles' => getenv('BN_PROFILE') === 'BrightNucleusWordPress'
            ? [__DIR__ . '/wordpress/vendor/php-stubs/wordpress-stubs/wordpress-stubs.php']
            : [],
    ],
];
