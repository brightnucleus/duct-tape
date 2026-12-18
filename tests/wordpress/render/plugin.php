<?php declare(strict_types=1);
/**
 * Plugin Name: Duct Tape shortcode fixture
 */

use BrightNucleus\Config\ConfigFactory;
use BrightNucleus\Dependency\DependencyManager;
use BrightNucleus\Shortcode\ShortcodeManager;
use BrightNucleus\View\Location\FilesystemLocation;
use BrightNucleus\View\ViewBuilder;

require __DIR__ . '/vendor/autoload.php';

// Resolve the shared config classes while this plugin is loading.
$config = ConfigFactory::createFromArray([
    'scripts' => [[
        'handle' => 'bn-greeting',
        'src' => '/bn-greeting.js',
        'localize' => [
            'name' => 'bnGreeting',
            'data' => static fn(array $context) => ['tone' => $context['tone']],
        ],
    ]],
    'shortcodes' => [
        'bn_greeting' => [
            'view' => 'greeting',
            'dependencies' => ['bn-greeting'],
            'atts' => [
                'tone' => [
                    'default' => 'calm',
                    'validate' => static fn(string $value) => $value === 'bright' ? $value : 'calm',
                ],
            ],
        ],
    ],
]);

add_action('init', static function () use ($config): void {
    $assets = new DependencyManager($config, false);
    $assets->register();
    $views = (new ViewBuilder())->addLocation(new FilesystemLocation(__DIR__ . '/views'));
    (new ShortcodeManager($config->getSubConfig('shortcodes'), $assets, $views))->register();
});
