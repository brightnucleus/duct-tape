<?php declare(strict_types=1);

// Run through verify in dependencies. Keep WordPress out of the PHP tests.
use BrightNucleus\Contract\Enqueueable;
use BrightNucleus\Contract\Registerable;
use BrightNucleus\Dependency\ScriptHandler;
use BrightNucleus\Exception\ExceptionInterface;
use BrightNucleus\Exception\InvalidArgumentException;

require 'vendor/autoload.php';

function wp_register_script($handle, $src, $deps = [], $ver = false, $args = [])
{
    $GLOBALS['registered'][] = [$handle, $src, $deps, $ver, $args];
}

function wp_script_is($handle, $status)
{
    return $status === 'enqueued' && in_array($handle, $GLOBALS['enqueued'], true);
}

function wp_enqueue_script($handle)
{
    $GLOBALS['enqueued'][] = $handle;
}

$registered = $enqueued = [];
$handler = new ScriptHandler();
if (!$handler instanceof Registerable || !$handler instanceof Enqueueable) {
    throw new RuntimeException('ScriptHandler must implement both asset contracts.');
}

$handler->register(['src' => '/demo.js', 'handle' => 'demo', 'ver' => '1.0', 'ignored']);
if ($registered !== [['demo', '/demo.js', [], '1.0', []]]) {
    throw new RuntimeException('Script registration lost parameter names or defaults.');
}
$handler->enqueue(['handle' => 'demo']);
$handler->enqueue(['handle' => 'demo']);
if ($enqueued !== ['demo']) {
    throw new RuntimeException('Expected exactly one enqueue.');
}

try {
    $handler->register(['demo', '/demo.js']);
    throw new RuntimeException('Numeric entries supplied required arguments.');
} catch (InvalidArgumentException $exception) {
    if (!$exception instanceof ExceptionInterface || !str_contains($exception->getMessage(), 'wp_register_script')) {
        throw new RuntimeException('Expected a Bright Nucleus exception naming the failed function.');
    }
}

echo "Script registration, duplicate enqueue and invalid arguments passed.\n";
