<?php declare(strict_types=1);

// Run through verify in shortcodes. The manager constructs both the parser and the handler.
use BrightNucleus\Config\Config;
use BrightNucleus\Contract\Registerable;
use BrightNucleus\Exception\InvalidArgumentException;
use BrightNucleus\Shortcode\Exception\FailedToInstantiateObject;
use BrightNucleus\Shortcode\Shortcode;
use BrightNucleus\Shortcode\ShortcodeManager;

require 'vendor/autoload.php';

function get_stylesheet_directory()
{
    return '/theme';
}

function trailingslashit($path)
{
    return rtrim($path, '/') . '/';
}

function get_page_template()
{
    return '/theme/page.php';
}

function add_shortcode($tag, $callback)
{
    $GLOBALS['shortcodes'][$tag] = $callback;
}

function add_action($hook, $callback)
{
    $GLOBALS['actions'][$hook] = $callback;
}

$shortcodes = $actions = [];
$manager = new ShortcodeManager(new Config([
    'demo' => ['is_needed' => static fn(array $context) => $context['page_template'] === 'page.php'],
    'hidden' => ['is_needed' => false],
]));
if (!$manager instanceof Registerable) {
    throw new RuntimeException('The shortcode manager must implement Registerable.');
}
$manager->register();
if (array_keys($shortcodes) !== ['demo'] || !is_callable($shortcodes['demo'])
    || !$shortcodes['demo'][0] instanceof Shortcode || $shortcodes['demo'][1] !== 'render'
    || ($actions['register_shortcode_ui'] ?? null) !== [$manager, 'register_shortcode_ui']) {
    throw new RuntimeException('Expected only the requested shortcode and the UI callback.');
}

try {
    (new ShortcodeManager(new Config(['invalid' => ['custom_class' => 'MissingShortcode']])))->register();
    throw new RuntimeException('A missing shortcode class must fail registration.');
} catch (FailedToInstantiateObject $exception) {
    if (!$exception->getPrevious() instanceof InvalidArgumentException) {
        throw new RuntimeException('Expected the Invoker exception as the cause of the registration failure.');
    }
}

echo "Shortcode construction, registration and exception chaining passed.\n";
