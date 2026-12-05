<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Types;

use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;

use function Mago\confirm;

final class UntypedDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        confirm($builder, type: 'Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface<mixed>');
        confirm($builder->getQuery(), type: 'Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface<mixed>|null');
    }
}
