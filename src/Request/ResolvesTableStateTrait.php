<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Request;

use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Util\FormUtil;
use Symfony\Component\Form\FormView;

/**
 * @internal
 */
trait ResolvesTableStateTrait
{
    /**
     * @return array<string, mixed> query parameters of the filters, page, items per page, sorting and column group
     */
    private function getTableStateParameters(
        DataTableInterface $dataTable,
        ?FormView $filtrationFormView,
        ?PaginationData $paginationData,
    ): array {
        $config = $dataTable->getConfig();
        $parameters = [];

        $filtrationParameters = $filtrationFormView === null
            ? []
            : $this->getFiltrationQueryParameters($dataTable, $filtrationFormView);

        if ($filtrationParameters !== []) {
            $parameters[$config->getFiltrationParameterName()] = $filtrationParameters;
        }

        if ($paginationData !== null) {
            $parameters[$config->getPageParameterName()] = $paginationData->getPage();
            $parameters[$config->getPerPageParameterName()] = $paginationData->getPerPage();
        }

        $sortingParameters = $this->getSortingQueryParameters($dataTable);

        if ($sortingParameters !== []) {
            $parameters[$config->getSortParameterName()] = $sortingParameters;
        }

        $columnVisibilityGroup = $dataTable->getColumnVisibilityGroup();

        if ($columnVisibilityGroup !== null) {
            $parameters[$config->getColumnVisibilityGroupParameterName()] = $columnVisibilityGroup;
        }

        return $parameters;
    }

    /**
     * @return array<string, array{value: mixed, operator?: string|null}>
     */
    private function getFiltrationQueryParameters(DataTableInterface $dataTable, FormView $filtrationFormView): array
    {
        /** @var array<string, FormView> $searchFields */
        $searchFields = $filtrationFormView->vars['search_fields'];

        /** @var array<string, FormView> $headerFields */
        $headerFields = $filtrationFormView->vars['header_fields'] ?? [];

        $parameters = [];

        foreach ($dataTable->getFilters() as $filter) {
            $formName = $filter->getFormName();
            $panelFormView = $filtrationFormView[$formName] ?? null;
            $searchFormView = $searchFields[$formName] ?? null;
            $headerFormView = $headerFields[$formName] ?? null;
            $filterFormView = $panelFormView ?? $searchFormView ?? $headerFormView;
            $filterParameter = $this->getFilterQueryParameter($dataTable, $filter, $filterFormView);

            if ($filterParameter === null) {
                continue;
            }

            $parameters[$formName] = $filterParameter;
        }

        return $parameters === [] ? $this->getClearedDefaultFilterParameter($dataTable) : $parameters;
    }

    /**
     * @invariant A request without filter parameters turns the default filters on, so one of them is sent as cleared.
     *
     * @return array<string, array{value: string}>
     */
    private function getClearedDefaultFilterParameter(DataTableInterface $dataTable): array
    {
        $defaultFiltrationData = $dataTable->getConfig()->getDefaultFiltrationData();

        foreach ($dataTable->getFilters() as $filter) {
            $hasDefaultValue = $defaultFiltrationData?->getFilterData($filter)?->hasValue() === true;

            if ($hasDefaultValue) {
                return [$filter->getFormName() => ['value' => '']];
            }
        }

        return [];
    }

    /**
     * @return array{value: mixed, operator?: string|null}|null
     */
    private function getFilterQueryParameter(
        DataTableInterface $dataTable,
        FilterInterface $filter,
        ?FormView $filterFormView,
    ): ?array {
        $valueFormView = $filterFormView['value'] ?? null;

        if ($valueFormView === null) {
            return null;
        }

        /** @var mixed $value */
        $value = FormUtil::getFormViewValueRecursive($valueFormView);
        $isEmptyValue = in_array($value, [null, '', []], strict: true);
        $filterData = $dataTable->getFiltrationData()?->getFilterData($filter);

        if ($isEmptyValue) {
            $isUncheckedCheckbox = $filterData?->getValue() === false;

            return $isUncheckedCheckbox ? ['value' => ''] : null;
        }

        $filterParameter = ['value' => $value];
        $isOperatorSelectable = $filter->getConfig()->isOperatorSelectable();

        if ($isOperatorSelectable) {
            $filterParameter['operator'] = $filterData?->getOperator()?->value;
        }

        return $filterParameter;
    }

    /**
     * @return array<string, string>
     */
    private function getSortingQueryParameters(DataTableInterface $dataTable): array
    {
        $isSortingEnabled = $dataTable->getConfig()->isSortingEnabled();

        if (!$isSortingEnabled) {
            return [];
        }

        $sortingData = $dataTable->getSortingData();

        if ($sortingData === null) {
            return [];
        }

        $parameters = [];

        foreach ($sortingData->getColumns() as $sortingColumnData) {
            $parameters[$sortingColumnData->getName()] = $sortingColumnData->getDirectionValue();
        }

        return $parameters;
    }
}
