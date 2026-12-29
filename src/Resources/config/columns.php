<?php

declare(strict_types=1);

use Kreyu\Bundle\DataTableBundle\Column\ColumnFactory;
use Kreyu\Bundle\DataTableBundle\Column\ColumnFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnRegistry;
use Kreyu\Bundle\DataTableBundle\Column\ColumnRegistryInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnSortUrlGenerator;
use Kreyu\Bundle\DataTableBundle\Column\ColumnSortUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\Column\DateFormatter;
use Kreyu\Bundle\DataTableBundle\Column\DateFormatterInterface;
use Kreyu\Bundle\DataTableBundle\Column\Type\ActionsColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\BooleanColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\CheckboxColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\CollectionColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\ColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\DateColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\DatePeriodColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\DateTimeColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\EnumColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\HtmlColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\IconColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\LinkColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\MoneyColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\ResolvedColumnTypeFactory;
use Kreyu\Bundle\DataTableBundle\Column\Type\ResolvedColumnTypeFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Column\Type\TemplateColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\Request\UrlQueryParametersResolverInterface;
use Kreyu\Bundle\DataTableBundle\Twig\ColumnTemplateResolverInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

use function Symfony\Component\DependencyInjection\Loader\Configurator\abstract_arg;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $configurator) {
    $services = $configurator->services();

    $services
        ->set('kreyu_data_table.column.resolved_type_factory', ResolvedColumnTypeFactory::class)
        ->alias(ResolvedColumnTypeFactoryInterface::class, 'kreyu_data_table.column.resolved_type_factory')
    ;

    $services
        ->set('kreyu_data_table.column.registry', ColumnRegistry::class)
        ->args([
            abstract_arg('Column types, provided by RegisterTypesPass'),
            abstract_arg('Column type extensions, provided by RegisterTypesPass'),
            service('kreyu_data_table.column.resolved_type_factory'),
        ])
        ->alias(ColumnRegistryInterface::class, 'kreyu_data_table.column.registry')
    ;

    $services
        ->set('kreyu_data_table.column.factory', ColumnFactory::class)
        ->args([service('kreyu_data_table.column.registry')])
        ->alias(ColumnFactoryInterface::class, 'kreyu_data_table.column.factory')
    ;

    $services
        ->set('kreyu_data_table.column.type.column', ColumnType::class)
        ->args([
            service('translator')->nullOnInvalid(),
            service(ColumnTemplateResolverInterface::class),
        ])
        ->tag('kreyu_data_table.column.type')
    ;

    $services
        ->set('kreyu_data_table.column.type.actions', ActionsColumnType::class)
        ->tag('kreyu_data_table.column.type')
    ;

    $services
        ->set('kreyu_data_table.column.type.checkbox', CheckboxColumnType::class)
        ->tag('kreyu_data_table.column.type')
    ;

    $services
        ->set('kreyu_data_table.column.type.boolean', BooleanColumnType::class)
        ->tag('kreyu_data_table.column.type')
    ;

    $services
        ->set('kreyu_data_table.column.type.collection', CollectionColumnType::class)
        ->args([service('translator')->nullOnInvalid()])
        ->tag('kreyu_data_table.column.type')
    ;

    $services
        ->set('kreyu_data_table.column.type.link', LinkColumnType::class)
        ->args([service(UrlGeneratorInterface::class)->nullOnInvalid()])
        ->tag('kreyu_data_table.column.type')
    ;

    $services
        ->set('kreyu_data_table.column.type.number', NumberColumnType::class)
        ->tag('kreyu_data_table.column.type')
    ;

    $services
        ->set('kreyu_data_table.column.type.money', MoneyColumnType::class)
        ->tag('kreyu_data_table.column.type')
    ;

    $services
        ->set('kreyu_data_table.column.type.template', TemplateColumnType::class)
        ->tag('kreyu_data_table.column.type')
    ;

    $services
        ->set('kreyu_data_table.column.type.html', HtmlColumnType::class)
        ->tag('kreyu_data_table.column.type')
    ;

    $services
        ->set('kreyu_data_table.column.date_formatter', DateFormatter::class)
        ->alias(DateFormatterInterface::class, 'kreyu_data_table.column.date_formatter')
    ;

    $dateColumnTypeArguments = [
        '$twig' => service('twig')->nullOnInvalid(),
        '$dateFormatter' => service(DateFormatterInterface::class),
        '$defaultFormat' => abstract_arg('Default date format, provided by KreyuDataTableExtension'),
    ];

    $services
        ->set('kreyu_data_table.column.type.date_time', DateTimeColumnType::class)
        ->args($dateColumnTypeArguments)
        ->tag('kreyu_data_table.column.type')
    ;

    $services
        ->set('kreyu_data_table.column.type.date', DateColumnType::class)
        ->args($dateColumnTypeArguments)
        ->tag('kreyu_data_table.column.type')
    ;

    $services
        ->set('kreyu_data_table.column.type.date_period', DatePeriodColumnType::class)
        ->args($dateColumnTypeArguments)
        ->tag('kreyu_data_table.column.type')
    ;

    $services
        ->set('kreyu_data_table.column.type.text', TextColumnType::class)
        ->tag('kreyu_data_table.column.type')
    ;

    $services
        ->set('kreyu_data_table.column.type.icon', IconColumnType::class)
        ->tag('kreyu_data_table.column.type')
    ;

    $services
        ->set('kreyu_data_table.column.column_sort_url_generator', ColumnSortUrlGenerator::class)
        ->args([
            service('request_stack'),
            service(UrlGeneratorInterface::class),
            service(UrlQueryParametersResolverInterface::class),
        ])
        ->alias(ColumnSortUrlGeneratorInterface::class, 'kreyu_data_table.column.column_sort_url_generator')
    ;

    $services
        ->set('kreyu_data_table.column.type.enum', EnumColumnType::class)
        ->args([service('translator')->nullOnInvalid()])
        ->tag('kreyu_data_table.column.type')
    ;
};
