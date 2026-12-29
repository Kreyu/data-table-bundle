<?php

declare(strict_types=1);

use Kreyu\Bundle\DataTableBundle\Action\BatchSelectionUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\Request\UrlQueryParametersResolverInterface;
use Kreyu\Bundle\DataTableBundle\Twig\ColumnTemplateResolver;
use Kreyu\Bundle\DataTableBundle\Twig\ColumnTemplateResolverInterface;
use Kreyu\Bundle\DataTableBundle\Twig\DataTableExtension;
use Kreyu\Bundle\DataTableBundle\Twig\DataTableRenderer;
use Kreyu\Bundle\DataTableBundle\Twig\DataTableRendererInterface;
use Kreyu\Bundle\DataTableBundle\Twig\TemplateExtendsChain;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $configurator) {
    $services = $configurator->services();

    $services
        ->set('kreyu_data_table.twig.template_extends_chain', TemplateExtendsChain::class)
    ;

    $services
        ->set('kreyu_data_table.twig.column_template_resolver', ColumnTemplateResolver::class)
        ->args([
            service('kreyu_data_table.twig.template_extends_chain'),
            param('kreyu_data_table.template_directory'),
        ])
        ->tag('kernel.reset', ['method' => 'reset'])
        ->alias(ColumnTemplateResolverInterface::class, 'kreyu_data_table.twig.column_template_resolver')
    ;

    $services
        ->set('kreyu_data_table.twig.renderer', DataTableRenderer::class)
        ->args([
            service('kreyu_data_table.column.column_sort_url_generator'),
            service('kreyu_data_table.filter.filter_clear_url_generator'),
            service('kreyu_data_table.pagination.url_generator'),
            service(ColumnTemplateResolverInterface::class),
        ])
        ->tag('kernel.reset', ['method' => 'reset'])
        ->alias(DataTableRendererInterface::class, 'kreyu_data_table.twig.renderer')
    ;

    $services
        ->set('kreyu_data_table.twig.data_table_extension', DataTableExtension::class)
        ->tag('twig.extension')
        ->args([
            service(DataTableRendererInterface::class),
            service(UrlQueryParametersResolverInterface::class),
            service(ColumnTemplateResolverInterface::class),
            service(BatchSelectionUrlGeneratorInterface::class),
        ])
    ;
};
