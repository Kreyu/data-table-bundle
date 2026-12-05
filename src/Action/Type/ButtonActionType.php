<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action\Type;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/action/button
 */
final class ButtonActionType extends AbstractActionType
{
    public function getParent(): string
    {
        return LinkActionType::class;
    }
}
