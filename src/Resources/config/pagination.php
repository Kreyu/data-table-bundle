<?php

declare(strict_types=1);

use Kreyu\Bundle\DataTableBundle\Pagination\PaginationFactory;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationUrlGenerator;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\Request\UrlQueryParametersResolverInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $configurator) {
    $services = $configurator->services();

    $services
        ->set('kreyu_data_table.pagination.factory', PaginationFactory::class)
        ->alias(PaginationFactoryInterface::class, 'kreyu_data_table.pagination.factory')
    ;

    $services
        ->set('kreyu_data_table.pagination.uri_signer', UriSigner::class)
        ->args([
            '%kernel.secret%.kreyu_data_table.pagination',
            PaginationUrlGenerator::SIGNATURE_HASH_PARAMETER,
            PaginationUrlGenerator::SIGNATURE_EXPIRATION_PARAMETER,
        ])
    ;

    $services
        ->set('kreyu_data_table.pagination.url_generator', PaginationUrlGenerator::class)
        ->args([
            service('request_stack'),
            service(UrlGeneratorInterface::class),
            service('kreyu_data_table.pagination.uri_signer'),
            service(UrlQueryParametersResolverInterface::class),
        ])
        ->alias(PaginationUrlGeneratorInterface::class, 'kreyu_data_table.pagination.url_generator')
    ;
};
