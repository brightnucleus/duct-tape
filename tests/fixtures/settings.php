<?php declare(strict_types=1);

// Run through verify in Settings, outside WordPress's gettext fallback.
use BrightNucleus\Config\Config;
use BrightNucleus\Exception\InvalidArgumentException;
use BrightNucleus\Settings\Settings;

require 'vendor/autoload.php';

function get_bloginfo($show)
{
    return $show === 'version' ? '6.0' : '';
}

function add_menu_page($page_title, $menu_title, $capability, $menu_slug, $callback = '', $icon_url = '', $position = null)
{
    if ($menu_slug !== 'bn-greetings' || !is_callable($callback)) {
        throw new LogicException('Expected the Greetings page callback.');
    }
    throw new RuntimeException('Registration rejected.');
}

$config = new Config(require 'examples/settings.php');
$settings = new Settings(config: $config, dependency_manager: null);
try {
    $settings->add_pages();
    throw new RuntimeException('Expected Invoker to report the rejected page.');
} catch (InvalidArgumentException $exception) {
    if (!str_contains($exception->getMessage(), 'add_menu_page')
        || !str_contains($exception->getMessage(), 'Registration rejected.')) {
        throw $exception;
    }
}

echo "Settings preserved the menu registration error.\n";
