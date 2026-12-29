<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action;

use Kreyu\Bundle\DataTableBundle\DataTableView;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/components/actions
 */
interface BatchSelectionUrlGeneratorInterface
{
    /**
     * Returns the URL that loads every matching row, or null when "Select all" can't be offered.
     */
    public function generate(DataTableView $dataTableView): ?string;

    /**
     * Returns the key the browser stores the selection under. It differs per user, page and data table.
     */
    public function generateKey(DataTableView $dataTableView): string;
}
