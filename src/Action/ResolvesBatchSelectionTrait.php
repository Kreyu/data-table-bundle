<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action;

use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\Query\ArrayProxyQuery;

/**
 * @internal
 */
trait ResolvesBatchSelectionTrait
{
    /**
     * @invariant PHP drops form fields above "max_input_vars", so 50 of them stay free for the action's own fields.
     */
    private function getBatchSelectionLimit(): int
    {
        $maximumFieldCount = (int) ini_get('max_input_vars');

        return max(1, $maximumFieldCount - 50);
    }

    private function isBatchSelectionRemembered(DataTableInterface $dataTable): bool
    {
        $isRememberingEnabled = $dataTable->getConfig()->getOption('batch_remember_selection') === true;
        $hasBatchActions = $dataTable->getBatchActions() !== [];

        return $isRememberingEnabled && $hasBatchActions;
    }

    private function isBatchSelectAllEnabled(DataTableInterface $dataTable): bool
    {
        $isSelectionRemembered = $this->isBatchSelectionRemembered($dataTable);

        if (!$isSelectionRemembered) {
            return false;
        }

        $query = $dataTable->getQuery();
        $holdsOnlyCurrentPage = $query instanceof ArrayProxyQuery && $query->isPrePaginated();

        return !$holdsOnlyCurrentPage;
    }
}
