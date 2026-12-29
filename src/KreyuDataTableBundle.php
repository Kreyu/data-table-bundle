<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle;

use Kreyu\Bundle\DataTableBundle\DependencyInjection\DefaultConfigurationPass;
use Kreyu\Bundle\DataTableBundle\DependencyInjection\RegisterTypesPass;
use Kreyu\Bundle\DataTableBundle\DependencyInjection\RemoveDebugServicesPass;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class KreyuDataTableBundle extends Bundle
{
    public function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new DefaultConfigurationPass());
        $container->addCompilerPass(new RemoveDebugServicesPass());
        $container->addCompilerPass(new RegisterTypesPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 0);
    }
}
