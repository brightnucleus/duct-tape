<?php declare(strict_types=1);

// Run through verify in the service-locator consumer.
use BrightNucleus\Config\ConfigFactory;
use BrightNucleus\Injector\Injector;
use BrightNucleus\ServiceLocator\AbstractServiceProvider;
use BrightNucleus\ServiceLocator\Container;
use Composer\InstalledVersions;
use Interop\Container\ContainerInterface;
use Psr\Container\ContainerInterface as PsrContainer;

require 'vendor/autoload.php';

interface ReportStore
{
}

final class MemoryStore implements ReportStore
{
}

final class Report
{
    public static int $created = 0;
    public ReportStore $store;

    public function __construct(ReportStore $store)
    {
        ++self::$created;
        $this->store = $store;
    }
}

final class ReportProvider extends AbstractServiceProvider
{
    public function getName()
    {
        return 'reports';
    }

    public function getServices()
    {
        return ['report' => Report::class, 'broken' => 'UndefinedReportClass'];
    }
}

function verifyReport(ContainerInterface $container, Injector $injector): void
{
    if (!$container->has('report') || Report::$created !== 0) {
        throw new RuntimeException('Expected registration without construction.');
    }
    $report = $container->get('report');
    if (!$report instanceof Report || !$report->store instanceof MemoryStore
        || $injector->make(ReportStore::class) !== $report->store
        || $container->get('report') !== $report || Report::$created !== 1) {
        throw new RuntimeException('Expected a single report with the configured shared store.');
    }

    foreach (['missing' => 'unknown Service', 'broken' => 'Could not inject dependencies'] as $id => $reason) {
        try {
            $container->get($id);
        } catch (RuntimeException $error) {
            if (strpos($error->getMessage(), $reason) === false || strpos($error->getMessage(), $id) === false) {
                throw $error;
            }
            continue;
        }
        throw new RuntimeException("Expected a lookup failure for $id.");
    }
}

$injector = new Injector(ConfigFactory::create([]));
$container = new Container();
$config = ConfigFactory::create([
    'InjectorMappings' => ['sharedAliases' => [ReportStore::class => MemoryStore::class]],
]);
(new ReportProvider($config, $container, $injector))->registerServiceProvider();
verifyReport($container, $injector);

$interop = 'container-interop/container-interop';
$implementsPsr = $container instanceof PsrContainer;
if (version_compare(InstalledVersions::getVersion($interop), '1.2', '>=') !== $implementsPsr) {
    throw new RuntimeException('Unexpected PSR-11 interface for this Container Interop version.');
}
printf(
    "Constructed and reused a service. Pimple %s, Container Interop %s, psr/container %s, PSR-11 interface %s.\n",
    InstalledVersions::getPrettyVersion('pimple/pimple'),
    InstalledVersions::getPrettyVersion($interop),
    InstalledVersions::isInstalled('psr/container') ? InstalledVersions::getPrettyVersion('psr/container') : 'absent',
    $implementsPsr ? 'yes' : 'no'
);
