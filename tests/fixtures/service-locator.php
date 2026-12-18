<?php declare(strict_types=1);

// Run through verify in the service-locator consumer.
use BrightNucleus\Config\ConfigFactory;
use BrightNucleus\Injector\Injector;
use BrightNucleus\ServiceLocator\Container;

require 'vendor/autoload.php';

$injector = new Injector(ConfigFactory::create([]));
$container = new Container();
$container->put('demo', fn() => $injector->make(stdClass::class));
$service = $container->get('demo');
if (!($service instanceof stdClass) || $container->get('demo') !== $service) {
    throw new RuntimeException('Expected the same constructed service on both lookups.');
}
echo "Constructed and reused a service.\n";
