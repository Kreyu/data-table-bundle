<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/twig
 */
enum ActionContext: string
{
    case Global = 'global';
    case Batch = 'batch';
    case Row = 'row';
}
