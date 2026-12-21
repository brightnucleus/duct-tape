<?php declare(strict_types=1);

// Run in a consumer with both Namespace Backtracer and Static Facade installed.
namespace Application\Tracing;

use BrightNucleus\NamespaceBacktracer\NamespaceBacktracerClass;
use BrightNucleus\StaticFacade\StaticFacade;

require 'vendor/autoload.php';

final class Probe extends NamespaceBacktracerClass
{
    protected function getIgnoredInterfaces(): array
    {
        return [NamespaceBacktracerClass::class, StaticFacade::class];
    }

    public function inspect(): array
    {
        return [$this->getCaller(), $this->getCallingNamespace()];
    }
}

final class Trace extends StaticFacade
{
    protected static function getFacadeInstance(): Probe
    {
        return new Probe();
    }
}

namespace Application\Reports;

use Application\Tracing\Trace;

function reportCallback(): \Closure
{
    return static fn(): array => Trace::inspect();
}

if (Trace::inspect() !== ['', '(global)']) {
    throw new \RuntimeException('Expected an empty trace after skipping the probe and facade.');
}

$callback = reportCallback();
[$caller, $namespace] = $callback();
if ($caller !== (new \ReflectionFunction($callback))->getName() || $namespace !== __NAMESPACE__) {
    throw new \RuntimeException("Expected the report closure in " . __NAMESPACE__ . ", got $caller in $namespace.");
}
echo "Skipped the facade and resolved the report closure in $namespace.\n";
