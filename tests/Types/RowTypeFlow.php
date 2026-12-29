<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Types;

use Doctrine\ORM\QueryBuilder;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmProxyQuery;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmProxyQueryInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\DataTable;
use Kreyu\Bundle\DataTableBundle\DataTableBuilder;
use Kreyu\Bundle\DataTableBundle\DataTableConfigBuilder;
use Kreyu\Bundle\DataTableBundle\DataTableConfigInterface;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryInterface;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Query\ArrayProxyQuery;
use Kreyu\Bundle\DataTableBundle\Query\CallbackProxyQuery;
use Kreyu\Bundle\DataTableBundle\Query\ListQuery;
use Kreyu\Bundle\DataTableBundle\Query\ResultSet;
use Kreyu\Bundle\DataTableBundle\Query\ResultSetInterface;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User;
use Kreyu\Bundle\DataTableBundle\Type\DataTableType;
use Kreyu\Bundle\DataTableBundle\Type\ResolvedDataTableTypeInterface;
use Kreyu\Bundle\DataTableBundle\ValueRowView;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

use function Mago\confirm;

final class RowTypeFlow
{
    public function __construct(
        private readonly DataTableFactoryInterface $factory,
    ) {}

    public function confirmFactoryResults(): void
    {
        confirm(
            $this->factory->create(UserDataTableType::class),
            type: 'Kreyu\Bundle\DataTableBundle\DataTableInterface<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
        );
        confirm(
            $this->factory->createNamed('users', UserDataTableType::class),
            type: 'Kreyu\Bundle\DataTableBundle\DataTableInterface<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
        );
        confirm(
            $this->factory->createBuilder(UserDataTableType::class),
            type: 'Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
        );
        confirm(
            $this->factory->createNamedBuilder('users', UserDataTableType::class),
            type: 'Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
        );
        confirm(
            $this->factory->create(DataTableType::class),
            type: 'Kreyu\Bundle\DataTableBundle\DataTableInterface<mixed>',
        );
        confirm(
            $this->factory->create(UntypedDataTableType::class),
            type: 'Kreyu\Bundle\DataTableBundle\DataTableInterface<mixed>',
        );
    }

    public function confirmRows(): void
    {
        $dataTable = $this->factory->create(UserDataTableType::class);

        foreach ($dataTable->getItems() as $user) {
            confirm($user, type: 'Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User');
        }

        foreach ($dataTable->createView()->valueRows as $valueRow) {
            confirm($valueRow->data, type: 'Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User|null');
            confirm(
                $valueRow->origin,
                type: 'Kreyu\Bundle\DataTableBundle\ValueRowView<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>|null',
            );
            confirm(
                $valueRow['name'],
                type: 'Kreyu\Bundle\DataTableBundle\Column\ColumnValueView<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
            );

            foreach ($valueRow as $columnValue) {
                confirm(
                    $columnValue->getRowData(),
                    type: 'Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User|null',
                );
                confirm(
                    $columnValue->getDataTable(),
                    type: 'Kreyu\Bundle\DataTableBundle\DataTableView<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
                );
            }
        }

        foreach ($dataTable->createExportView()->valueRows as $valueRow) {
            confirm($valueRow->data, type: 'Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User|null');
        }

        $resultSet = $dataTable->getQuery()->getResult();

        foreach ($resultSet as $user) {
            confirm($user, type: 'Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User');
        }

        foreach ($resultSet->getBatches() as $batch) {
            foreach ($batch as $user) {
                confirm($user, type: 'Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User');
            }
        }

        $query = $dataTable->getQuery();

        if ($query instanceof DoctrineOrmProxyQueryInterface) {
            confirm(
                $query,
                type: 'Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmProxyQueryInterface<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
            );
        }

        confirm(
            new ArrayProxyQuery([new User()]),
            type: 'Kreyu\Bundle\DataTableBundle\Query\ArrayProxyQuery<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
        );
        confirm(
            ResultSet::fromArray([new User()]),
            type: 'Kreyu\Bundle\DataTableBundle\Query\ResultSet<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
        );
        confirm(
            new CallbackProxyQuery($this->findPage(...)),
            type: 'Kreyu\Bundle\DataTableBundle\Query\CallbackProxyQuery<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
        );
    }

    /**
     * @return ResultSetInterface<User>
     */
    public function findPage(ListQuery $query): ResultSetInterface
    {
        return ResultSet::fromArray([new User()], $query->getLimit());
    }

    /**
     * @param DataTableView<User> $view
     */
    public function confirmConcreteClasses(
        ResolvedDataTableTypeInterface $type,
        DataTableConfigInterface $config,
        EventDispatcherInterface $dispatcher,
        QueryBuilder $queryBuilder,
        DataTableView $view,
    ): void {
        $query = new ArrayProxyQuery([new User()]);

        confirm(
            new DataTable($query, $config),
            type: 'Kreyu\Bundle\DataTableBundle\DataTable<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
        );
        confirm(
            new DataTableBuilder('users', $type, $query),
            type: 'Kreyu\Bundle\DataTableBundle\DataTableBuilder<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
        );
        confirm(
            new DataTableConfigBuilder('users', $type, $dispatcher),
            type: 'Kreyu\Bundle\DataTableBundle\DataTableConfigBuilder<mixed>',
        );
        confirm(
            new ResultSet(new \ArrayIterator([new User()])),
            type: 'Kreyu\Bundle\DataTableBundle\Query\ResultSet<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
        );
        confirm(
            new DoctrineOrmProxyQuery($queryBuilder),
            type: 'Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmProxyQuery<mixed>',
        );

        $valueRow = new ValueRowView($view, 0, new User());

        confirm(
            $valueRow,
            type: 'Kreyu\Bundle\DataTableBundle\ValueRowView<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
        );
        confirm(
            new ColumnValueView($valueRow),
            type: 'Kreyu\Bundle\DataTableBundle\Column\ColumnValueView<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
        );
    }
}
