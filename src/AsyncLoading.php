<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/asynchronicity
 */
enum AsyncLoading: string
{
    case Lazy = 'lazy';
    case Eager = 'eager';
}
