<?php

declare(strict_types=1);

use Kreyu\Bundle\DataTableBundle\Action\ActionFactory;
use Kreyu\Bundle\DataTableBundle\Action\ActionFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Action\ActionRegistry;
use Kreyu\Bundle\DataTableBundle\Action\ActionRegistryInterface;
use Kreyu\Bundle\DataTableBundle\Action\BatchSelectionUrlGenerator;
use Kreyu\Bundle\DataTableBundle\Action\BatchSelectionUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\Action\Type\ActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\ButtonActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\DropdownActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown\LinkDropdownItemActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\FormActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\LinkActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\ModalActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\ResolvedActionTypeFactory;
use Kreyu\Bundle\DataTableBundle\Action\Type\ResolvedActionTypeFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Action\Type\RowDetailsActionType;
use Kreyu\Bundle\DataTableBundle\Request\UrlQueryParametersResolverInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

use function Symfony\Component\DependencyInjection\Loader\Configurator\abstract_arg;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $configurator) {
    $services = $configurator->services();

    $services
        ->set('kreyu_data_table.action.resolved_type_factory', ResolvedActionTypeFactory::class)
        ->alias(ResolvedActionTypeFactoryInterface::class, 'kreyu_data_table.action.resolved_type_factory')
    ;

    $services
        ->set('kreyu_data_table.action.registry', ActionRegistry::class)
        ->args([
            abstract_arg('Action types, provided by RegisterTypesPass'),
            abstract_arg('Action type extensions, provided by RegisterTypesPass'),
            service('kreyu_data_table.action.resolved_type_factory'),
        ])
        ->alias(ActionRegistryInterface::class, 'kreyu_data_table.action.registry')
    ;

    $services
        ->set('kreyu_data_table.action.factory', ActionFactory::class)
        ->args([service('kreyu_data_table.action.registry')])
        ->alias(ActionFactoryInterface::class, 'kreyu_data_table.action.factory')
    ;

    $services
        ->set('kreyu_data_table.action.batch_selection_url_generator', BatchSelectionUrlGenerator::class)
        ->args([
            service('request_stack'),
            service(UrlGeneratorInterface::class),
            service('security.token_storage')->nullOnInvalid(),
            service(UrlQueryParametersResolverInterface::class),
        ])
        ->alias(
            BatchSelectionUrlGeneratorInterface::class,
            'kreyu_data_table.action.batch_selection_url_generator',
        )
    ;

    $services
        ->set('kreyu_data_table.action.type.action', ActionType::class)
        ->tag('kreyu_data_table.action.type')
    ;

    $services
        ->set('kreyu_data_table.action.type.link', LinkActionType::class)
        ->tag('kreyu_data_table.action.type')
        ->args([service(UrlGeneratorInterface::class)->nullOnInvalid()])
    ;

    $services
        ->set('kreyu_data_table.action.type.button', ButtonActionType::class)
        ->tag('kreyu_data_table.action.type')
    ;

    $services
        ->set('kreyu_data_table.action.type.form', FormActionType::class)
        ->tag('kreyu_data_table.action.type')
        ->args([
            service('security.csrf.token_manager')->nullOnInvalid(),
            service(UrlGeneratorInterface::class)->nullOnInvalid(),
        ])
    ;

    $services
        ->set('kreyu_data_table.action.type.modal', ModalActionType::class)
        ->tag('kreyu_data_table.action.type')
        ->args([service(UrlGeneratorInterface::class)])
    ;

    $services
        ->set('kreyu_data_table.action.type.dropdown', DropdownActionType::class)
        ->tag('kreyu_data_table.action.type')
    ;

    $services
        ->set('kreyu_data_table.action.type.link_dropdown_item', LinkDropdownItemActionType::class)
        ->tag('kreyu_data_table.action.type')
    ;

    $services
        ->set('kreyu_data_table.action.type.row_details', RowDetailsActionType::class)
        ->tag('kreyu_data_table.action.type')
    ;
};
