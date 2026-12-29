<?php

declare(strict_types=1);

use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Paginator\PaginatorFactory;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Paginator\PaginatorFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\AliasResolver;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\AliasResolverInterface;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmProxyQueryFactory;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmResultSetFactory;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmResultSetFactoryInterface;
use Kreyu\Bundle\DataTableBundle\DataTableFactory;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryInterface;
use Kreyu\Bundle\DataTableBundle\DataTableRegistry;
use Kreyu\Bundle\DataTableBundle\DataTableRegistryInterface;
use Kreyu\Bundle\DataTableBundle\Label\LabelStrategyInterface;
use Kreyu\Bundle\DataTableBundle\Label\SentenceLabelStrategy;
use Kreyu\Bundle\DataTableBundle\Maker\MakeDataTable;
use Kreyu\Bundle\DataTableBundle\Persistence\CachePersistenceClearer;
use Kreyu\Bundle\DataTableBundle\Persistence\ChainPersistenceClearer;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceClearerInterface;
use Kreyu\Bundle\DataTableBundle\Persistence\StaticPersistenceSubjectProvider;
use Kreyu\Bundle\DataTableBundle\Persistence\TokenStoragePersistenceSubjectProvider;
use Kreyu\Bundle\DataTableBundle\Query\ArrayProxyQueryFactory;
use Kreyu\Bundle\DataTableBundle\Query\CallbackProxyQueryFactory;
use Kreyu\Bundle\DataTableBundle\Request\DataTableUrlGenerator;
use Kreyu\Bundle\DataTableBundle\Request\DataTableUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\Request\HttpFoundationRequestHandler;
use Kreyu\Bundle\DataTableBundle\Request\RequestHandlerInterface;
use Kreyu\Bundle\DataTableBundle\Request\UrlQueryParametersResolver;
use Kreyu\Bundle\DataTableBundle\Request\UrlQueryParametersResolverInterface;
use Kreyu\Bundle\DataTableBundle\Type\DataTableType;
use Kreyu\Bundle\DataTableBundle\Type\ResolvedDataTableTypeFactory;
use Kreyu\Bundle\DataTableBundle\Type\ResolvedDataTableTypeFactoryInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

use function Symfony\Component\DependencyInjection\Loader\Configurator\abstract_arg;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_iterator;

return static function (ContainerConfigurator $configurator) {
    $services = $configurator->services();

    $services
        ->set('kreyu_data_table.resolved_type_factory', ResolvedDataTableTypeFactory::class)
        ->alias(ResolvedDataTableTypeFactoryInterface::class, 'kreyu_data_table.resolved_type_factory')
    ;

    $services
        ->set('kreyu_data_table.type.data_table', DataTableType::class)
        ->arg(
            '$defaults',
            abstract_arg('Default options, provided by KreyuDataTableExtension and DefaultConfigurationPass'),
        )
        ->tag('kreyu_data_table.type')
    ;

    $services
        ->set('kreyu_data_table.registry', DataTableRegistry::class)
        ->args([
            abstract_arg('Data table types, provided by RegisterTypesPass'),
            abstract_arg('Data table type extensions, provided by RegisterTypesPass'),
            tagged_iterator('kreyu_data_table.proxy_query.factory'),
            service('kreyu_data_table.resolved_type_factory'),
        ])
        ->alias(DataTableRegistryInterface::class, 'kreyu_data_table.registry')
    ;

    $services
        ->set('kreyu_data_table.factory', DataTableFactory::class)
        ->args([
            service('kreyu_data_table.registry'),
        ])
        ->alias(DataTableFactoryInterface::class, 'kreyu_data_table.factory')
    ;

    $services
        ->set(
            'kreyu_data_table.persistence.subject_provider.token_storage',
            TokenStoragePersistenceSubjectProvider::class,
        )
        ->args([service('security.token_storage')])
    ;

    $services
        ->set('kreyu_data_table.persistence.subject_provider.static', StaticPersistenceSubjectProvider::class)
    ;

    $services
        ->set('kreyu_data_table.request_handler.http_foundation', HttpFoundationRequestHandler::class)
        ->args([service('kreyu_data_table.pagination.uri_signer')])
        ->alias(RequestHandlerInterface::class, 'kreyu_data_table.request_handler.http_foundation')
    ;

    $services
        ->set('kreyu_data_table.label_strategy.sentence', SentenceLabelStrategy::class)
        ->alias(LabelStrategyInterface::class, 'kreyu_data_table.label_strategy.sentence')
    ;

    $services
        ->set('kreyu_data_table.request.url_query_parameters_resolver', UrlQueryParametersResolver::class)
        ->args([service('request_stack')])
        ->alias(UrlQueryParametersResolverInterface::class, 'kreyu_data_table.request.url_query_parameters_resolver')
    ;

    $services
        ->set('kreyu_data_table.request.data_table_url_generator', DataTableUrlGenerator::class)
        ->args([
            service('request_stack'),
            service(UrlGeneratorInterface::class),
            service(DataTableFactoryInterface::class),
        ])
        ->alias(DataTableUrlGeneratorInterface::class, 'kreyu_data_table.request.data_table_url_generator')
    ;

    $services
        ->set('kreyu_data_table.proxy_query.factory.array', ArrayProxyQueryFactory::class)
        ->tag('kreyu_data_table.proxy_query.factory')
    ;

    $services
        ->set('kreyu_data_table.proxy_query.factory.callback', CallbackProxyQueryFactory::class)
        ->tag('kreyu_data_table.proxy_query.factory', ['priority' => -10])
    ;

    $services
        ->set('kreyu_data_table.doctrine_orm.paginator_factory', PaginatorFactory::class)
        ->alias(PaginatorFactoryInterface::class, 'kreyu_data_table.doctrine_orm.paginator_factory')
    ;

    $services
        ->set('kreyu_data_table.doctrine_orm.alias_resolver', AliasResolver::class)
        ->alias(AliasResolverInterface::class, 'kreyu_data_table.doctrine_orm.alias_resolver')
    ;

    $services
        ->set('kreyu_data_table.doctrine_orm.result_set_factory', DoctrineOrmResultSetFactory::class)
        ->alias(DoctrineOrmResultSetFactoryInterface::class, 'kreyu_data_table.doctrine_orm.result_set_factory')
    ;

    $services
        ->set('kreyu_data_table.proxy_query.factory.doctrine_orm', DoctrineOrmProxyQueryFactory::class)
        ->args([
            service(PaginatorFactoryInterface::class),
            service(AliasResolverInterface::class),
            service(DoctrineOrmResultSetFactoryInterface::class),
        ])
        ->tag('kreyu_data_table.proxy_query.factory')
    ;

    $services
        ->set('kreyu_data_table.persistence.clearer.cache', CachePersistenceClearer::class)
        ->tag('kreyu_data_table.persistence.clearer')
        ->args([service('kreyu_data_table.persistence.cache.default')])
    ;

    $services
        ->set('kreyu_data_table.persistence.clearer.chain', ChainPersistenceClearer::class)
        ->args([tagged_iterator('kreyu_data_table.persistence.clearer')])
        ->alias(PersistenceClearerInterface::class, 'kreyu_data_table.persistence.clearer.chain')
    ;

    $services
        ->set('kreyu_data_table.maker', MakeDataTable::class)
        ->args([service('maker.doctrine_helper')->ignoreOnInvalid()])
        ->tag('maker.command')
    ;
};
