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

    protected function getIgnoredFunctions(): array
    {
        // Both facade versions use this callback for five or more arguments.
        return array_merge(parent::getIgnoredFunctions(), ['call_user_func_array']);
    }

    public function inspect(int ...$values): array
    {
        return [$this->getCaller(), $this->getCallingNamespace(), $values];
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
    return static fn(...$values): array => Trace::inspect(...$values);
}

if (Trace::inspect() !== ['', '(global)', []]) {
    throw new \RuntimeException('Expected an empty trace after skipping the probe and facade.');
}

$callback = reportCallback();
$name = (new \ReflectionFunction($callback))->getName();
foreach ([[], [1, 2, 3, 4], [1, 2, 3, 4, '5']] as $arguments) {
    [$caller, $namespace, $values] = $callback(...$arguments);
    if ($caller !== $name || $namespace !== __NAMESPACE__) {
        throw new \RuntimeException("Expected the report closure in " . __NAMESPACE__ . ", got $caller in $namespace.");
    }
    if ($values !== array_map('intval', $arguments)) {
        throw new \RuntimeException('Expected the probe to receive all values as integers.');
    }
}
echo "Resolved the report closure in $namespace with zero, four and five arguments.\n";
