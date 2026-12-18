<?php declare(strict_types=1);

namespace BrightNucleus\DuctTape\Benchmarks;

use BrightNucleus\Config\ConfigFactory;
use BrightNucleus\Injector\CachingReflector;
use BrightNucleus\Injector\Injector;
use Closure;
use RuntimeException;

interface Logger {}
final class RequestLog implements Logger {}
final class Handler
{
    public function __construct(public Logger $log) {}
}
final class Controller
{
    public function __construct(public Handler $handler, public Logger $log) {}
}

function workload(string $name): Closure
{
    if ($name === 'shortcode') {
        if (!shortcode_exists('bn_greeting') || !wp_script_is('bn-greeting', 'registered')
            || wp_script_is('bn-greeting', 'enqueued')) {
            throw new RuntimeException('Expected the T3 shortcode and a deferred script.');
        }
        return static function (): void {
            $html = do_shortcode('[bn_greeting tone="bright"]Hello & welcome[/bn_greeting]');
            if ($html !== '<p class="bright">Hello &amp; welcome</p>') {
                throw new RuntimeException("Unexpected shortcode output: $html");
            }
        };
    }

    if ($name === 'injector-cold' || $name === 'injector-warm') {
        $config = ConfigFactory::createFromArray(['sharedAliases' => [Logger::class => RequestLog::class]]);
        $reflector = $name === 'injector-warm' ? new CachingReflector() : null;
        return static function () use ($config, $reflector): void {
            // New injector and object graph every time. Only the warm reflector survives.
            $injector = new Injector($config, $reflector ?? new CachingReflector());
            $controller = $injector->make(Controller::class);
            if (!$controller instanceof Controller || !$controller->log instanceof RequestLog
                || $controller->handler->log !== $controller->log) {
                throw new RuntimeException('Expected one shared request log in the controller and handler.');
            }
        };
    }

    $base = __DIR__ . '/fixtures/base.php';
    $override = __DIR__ . '/fixtures/override.php';
    foreach ([$base, $override] as $file) {
        if (!is_file($file) || !is_readable($file)) {
            throw new RuntimeException("Missing config fixture $file");
        }
    }
    if ($name === 'config-access') {
        $config = ConfigFactory::createFromFile($base);
        return static function () use ($config): void {
            if ($config->getKey('site.header.link.text') !== 'Home'
                || $config->getKey('site', 'footer', 'link', 'url') !== '/contact'
                || $config->hasKey('site.header.link.title')) {
                throw new RuntimeException('Unexpected nested config lookup.');
            }
        };
    }
    if ($name === 'config-merge') {
        $expected = ['site' => [
            'header' => ['link' => ['text' => 'Start', 'url' => '/', 'title' => 'Welcome']],
            'footer' => ['link' => ['text' => 'Contact', 'url' => '/contact']],
        ]];
        return static function () use ($base, $override, $expected): void {
            if (ConfigFactory::mergeFromFiles($base, $override)->getAll() !== $expected) {
                throw new RuntimeException('Unexpected merged config.');
            }
        };
    }
    throw new RuntimeException("Unknown workload $name");
}
