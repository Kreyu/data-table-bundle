<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\DependencyInjection;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class RemoveDebugServicesPass implements CompilerPassInterface
{
    private const DEBUG_SERVICE_PREFIX = 'kreyu_data_table.debug.';

    public function process(ContainerBuilder $container): void
    {
        $hasProfiler = $container->has('profiler');

        if ($hasProfiler) {
            return;
        }

        foreach (array_keys($container->getDefinitions()) as $serviceId) {
            $isDebugService = str_starts_with($serviceId, self::DEBUG_SERVICE_PREFIX);

            if ($isDebugService) {
                $container->removeDefinition($serviceId);
            }
        }
    }
}
