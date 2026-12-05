<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Label;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/extensibility
 */
enum LabelContext: string
{
    case Column = 'column';
    case Filter = 'filter';
    case Action = 'action';
}
