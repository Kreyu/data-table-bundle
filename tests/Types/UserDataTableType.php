<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Types;

use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Event\DataTableBatchEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTableEvents;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;

use function Mago\confirm;

/**
 * @extends AbstractDataTableType<User>
 */
final class UserDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        confirm(
            $builder,
            type: 'Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
        );
        confirm(
            $builder->getQuery(),
            type: 'Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>|null',
        );
        confirm(
            $builder->getDataTable()->getQuery(),
            type: 'Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
        );

        $builder->addEventListener(
            DataTableEvents::POST_BATCH,
            /**
             * @param DataTableBatchEvent<User> $event
             */
            static function (DataTableBatchEvent $event): void {
                foreach ($event->getItems() as $user) {
                    confirm($user, type: 'Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User');
                }
            },
        );
    }

    public function buildView(DataTableView $view, DataTableInterface $dataTable, array $options): void
    {
        confirm(
            $view,
            type: 'Kreyu\Bundle\DataTableBundle\DataTableView<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
        );
        confirm(
            $dataTable,
            type: 'Kreyu\Bundle\DataTableBundle\DataTableInterface<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
        );
    }

    public function buildExportView(DataTableView $view, DataTableInterface $dataTable, array $options): void
    {
        confirm(
            $view,
            type: 'Kreyu\Bundle\DataTableBundle\DataTableView<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
        );
    }
}
