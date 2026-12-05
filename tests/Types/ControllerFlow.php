<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Types;

use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;

use function Mago\confirm;

final class ControllerFlow
{
    use DataTableFactoryAwareTrait;

    public function confirmTraitResults(): void
    {
        confirm(
            $this->createDataTable(UserDataTableType::class),
            type: 'Kreyu\Bundle\DataTableBundle\DataTableInterface<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
        );
        confirm(
            $this->createNamedDataTable('users', UserDataTableType::class),
            type: 'Kreyu\Bundle\DataTableBundle\DataTableInterface<Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Model\User>',
        );
    }
}
