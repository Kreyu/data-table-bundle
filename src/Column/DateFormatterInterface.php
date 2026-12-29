<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Column;

/**
 * Turns the dates of date columns into text, in the table and in exports.
 *
 * @see https://data-table-bundle.swroblewski.pl/docs/components/columns
 */
interface DateFormatterInterface
{
    /**
     * @param \DateTimeInterface $date   date in the timezone of the column
     * @param string             $format "format" option of the column, or the configured default
     */
    public function format(\DateTimeInterface $date, string $format, ColumnInterface $column): string;
}
