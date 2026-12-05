<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown;

use Kreyu\Bundle\DataTableBundle\Action\Type\AbstractActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\LinkActionType;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/action/link-dropdown-item
 */
final class LinkDropdownItemActionType extends AbstractActionType
{
    public function getParent(): ?string
    {
        return LinkActionType::class;
    }
}
