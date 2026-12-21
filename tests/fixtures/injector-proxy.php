<?php declare(strict_types=1);

// Run in Injector or a consumer to exercise the proxy generator selected by Composer.
use BrightNucleus\Config\ConfigFactory;
use BrightNucleus\Injector\Injector;
use ProxyManager\Proxy\LazyLoadingInterface;

require 'vendor/autoload.php';

interface ValueSource
{
    public function read(mixed $value): mixed;
}

final class ValueReader
{
    public function __construct(public ValueSource $source)
    {
    }
}

$calls = [];
$factory = static function ($alias, $interface) use (&$calls): ValueSource {
    $calls[] = [$alias, $interface];
    return new class implements ValueSource {
        public function read(mixed $value): mixed
        {
            return $value;
        }
    };
};
$injector = new Injector(ConfigFactory::create([
    'argumentProviders' => [
        'source' => [
            'interface' => ValueSource::class,
            'mappings' => [ValueReader::class => $factory],
        ],
    ],
]));

$source = $injector->make(ValueReader::class)->source;
if (!$source instanceof LazyLoadingInterface || $source->isProxyInitialized() || $calls) {
    throw new RuntimeException('Expected an uninitialized proxy after construction.');
}
foreach ([0, null, ['value']] as $value) {
    if ($source->read($value) !== $value) {
        throw new RuntimeException('Proxy changed the supplied value.');
    }
}
if (!$source->isProxyInitialized() || $calls !== [[ValueReader::class, ValueSource::class]]) {
    throw new RuntimeException('Expected one factory call for the mapped reader and interface.');
}
echo "Lazy proxy preserved mixed values and initialized once.\n";
