<?php declare(strict_types=1);

// Run through verify in the shortcodes consumer. No WordPress bootstrap.
use BrightNucleus\Config\Config;
use BrightNucleus\Dependency\DependencyManager;
use BrightNucleus\Shortcode\Shortcode;
use BrightNucleus\Shortcode\ShortcodeAttsParser;

require 'vendor/autoload.php';

function wp_script_is($handle, $status)
{
    return $status === 'enqueued' && in_array($handle, $GLOBALS['enqueued'], true);
}

function wp_enqueue_script($handle)
{
    $GLOBALS['enqueued'][] = $handle;
}

class ExampleShortcode extends Shortcode
{
    public function enqueue(): void
    {
        $this->enqueue_dependencies($this->get_dependency_handles(), []);
    }
}

$enqueued = [];
$manager = new DependencyManager(new Config(['scripts' => [['handle' => 'demo']]]));
$config = new Config(['dependencies' => ['demo']]);
$shortcode = new ExampleShortcode('test', $config, new ShortcodeAttsParser($config), $manager);
$shortcode->enqueue();
$shortcode->enqueue();
if ($enqueued !== ['demo']) {
    throw new RuntimeException('Expected exactly one enqueue of the demo script.');
}
echo "Two requests enqueued one script with stub WordPress functions.\n";
