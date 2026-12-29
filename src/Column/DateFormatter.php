<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Column;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/components/columns
 */
final class DateFormatter implements DateFormatterInterface
{
    public function format(\DateTimeInterface $date, string $format, ColumnInterface $column): string
    {
        return $date->format($format);
    }
}
