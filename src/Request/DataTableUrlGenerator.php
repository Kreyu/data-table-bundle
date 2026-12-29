<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Request;

use Kreyu\Bundle\DataTableBundle\DataTableFactoryInterface;
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\Exception\InvalidArgumentException;
use Kreyu\Bundle\DataTableBundle\Filter\FiltrationData;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationInterface;
use Kreyu\Bundle\DataTableBundle\Type\DataTableTypeInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class DataTableUrlGenerator extends AbstractUrlGenerator implements DataTableUrlGeneratorInterface
{
    use ResolvesTableStateTrait;

    public function __construct(
        RequestStack $requestStack,
        UrlGeneratorInterface $urlGenerator,
        private readonly DataTableFactoryInterface $dataTableFactory,
    ) {
        parent::__construct($requestStack, $urlGenerator);
    }

    public function generate(
        DataTableInterface|string $dataTable,
        ?string $route = null,
        array $parameters = [],
        int $referenceType = UrlGeneratorInterface::ABSOLUTE_PATH,
    ): string {
        $stateParameters = $dataTable instanceof DataTableInterface
            ? $this->getDataTableState($dataTable)
            : $this->getRequestState($dataTable);

        return $this->generateStateUrl($stateParameters, $route, $parameters, $referenceType);
    }

    public function generateFiltered(
        DataTableInterface|string $dataTable,
        array $filters,
        ?string $route = null,
        array $parameters = [],
        int $referenceType = UrlGeneratorInterface::ABSOLUTE_PATH,
    ): string {
        $filteredDataTable = $dataTable instanceof DataTableInterface
            ? clone $dataTable
            : $this->dataTableFactory->create($dataTable, []);

        $this->ensureFiltersExist($filteredDataTable, $filters);

        $filteredDataTable->setFiltrationData(FiltrationData::fromArray($filters));

        $stateParameters = $this->getFilteredState($filteredDataTable);

        return $this->generateStateUrl($stateParameters, $route, $parameters, $referenceType);
    }

    /**
     * @param array<array-key, mixed>           $stateParameters
     * @param array<string, mixed>              $parameters
     * @param UrlGeneratorInterface::ABSOLUTE_* $referenceType
     */
    private function generateStateUrl(
        array $stateParameters,
        ?string $route,
        array $parameters,
        int $referenceType,
    ): string {
        if ($route === null) {
            $route = $this->getCurrentRoute();
            $parameters = array_replace($this->getCurrentRouteParameters(), $parameters);
        }

        return $this->urlGenerator->generate($route, array_replace($stateParameters, $parameters), $referenceType);
    }

    /**
     * @param array<array-key, mixed> $filters
     *
     * @throws InvalidArgumentException when the data table has no filter of the given name
     */
    private function ensureFiltersExist(DataTableInterface $dataTable, array $filters): void
    {
        $definedFilters = $dataTable->getFilters();
        $unknownFilters = array_diff_key($filters, $definedFilters);

        if ($unknownFilters === []) {
            return;
        }

        throw new InvalidArgumentException(sprintf(
            'The data table "%s" has no filter "%s". Defined filters: "%s".',
            $dataTable->getName(),
            implode('", "', array_keys($unknownFilters)),
            implode('", "', array_keys($definedFilters)),
        ));
    }

    /**
     * @invariant A request without filter parameters loads the saved filters, so one of them is sent as cleared.
     *
     * @return array<string, mixed>
     */
    private function getFilteredState(DataTableInterface $dataTable): array
    {
        $config = $dataTable->getConfig();
        $filtrationFormView = $this->createFiltrationFormView($dataTable);
        $filtrationParameters = $this->getFiltrationQueryParameters($dataTable, $filtrationFormView);

        $this->ensureFiltersSent($dataTable, $filtrationParameters);

        $firstFilter = array_values($dataTable->getFilters())[0] ?? null;
        $isSavedFiltrationLoaded = $filtrationParameters === [] && $config->isFiltrationPersistenceEnabled();

        if ($firstFilter !== null && $isSavedFiltrationLoaded) {
            $filtrationParameters = [$firstFilter->getFormName() => ['value' => '']];
        }

        $parameters = [$config->getFiltrationParameterName() => $filtrationParameters];

        if ($config->isPaginationEnabled()) {
            $parameters[$config->getPageParameterName()] = PaginationInterface::DEFAULT_PAGE;
        }

        return $parameters;
    }

    /**
     * @param array<string, mixed> $filtrationParameters
     *
     * @throws InvalidArgumentException when the form of a filter doesn't offer the given value or operator
     */
    private function ensureFiltersSent(DataTableInterface $dataTable, array $filtrationParameters): void
    {
        foreach ($dataTable->getFilters() as $filter) {
            $filterData = $dataTable->getFiltrationData()?->getFilterData($filter);

            if ($filterData === null || !$filterData->hasValue()) {
                continue;
            }

            $isValueSent = array_key_exists($filter->getFormName(), $filtrationParameters);

            if (!$isValueSent) {
                throw new InvalidArgumentException(sprintf(
                    'The form of the filter "%s" of the data table "%s" doesn\'t offer the given value of type "%s". Pass a value the form offers.',
                    $filter->getName(),
                    $dataTable->getName(),
                    get_debug_type($filterData->getValue()),
                ));
            }

            $config = $filter->getConfig();
            $operator = $filterData->getOperator();
            $selectableOperators = $config->isOperatorSelectable() ? $config->getSupportedOperators() : [];
            $offeredOperators = [null, $config->getDefaultOperator(), ...$selectableOperators];
            $isOperatorOffered = in_array($operator, $offeredOperators, strict: true);

            if (!$isOperatorOffered) {
                throw new InvalidArgumentException(sprintf(
                    'The form of the filter "%s" of the data table "%s" doesn\'t offer the operator "%s". Set the filter\'s "operator_selectable" option to true, and list the operator in "supported_operators".',
                    $filter->getName(),
                    $dataTable->getName(),
                    $operator?->value,
                ));
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function getDataTableState(DataTableInterface $dataTable): array
    {
        $dataTable->initialize();

        $isFiltrationEnabled = $dataTable->getConfig()->isFiltrationEnabled();
        $filtrationFormView = $isFiltrationEnabled ? $this->createFiltrationFormView($dataTable) : null;

        return $this->getTableStateParameters($dataTable, $filtrationFormView, $dataTable->getPaginationData());
    }

    /**
     * @invariant Fields without a value are removed first, because a view of an entity field loads all its choices.
     */
    private function createFiltrationFormView(DataTableInterface $dataTable): FormView
    {
        $filtrationData = $dataTable->getFiltrationData();
        $form = $dataTable->createFiltrationFormBuilder()->getForm();

        foreach ($dataTable->getFilters() as $filter) {
            $hasValue = $filtrationData?->getFilterData($filter)?->hasValue() === true;

            if (!$hasValue) {
                $form->remove($filter->getFormName());
            }
        }

        return $form->setData($filtrationData)->createView();
    }

    /**
     * @param class-string<DataTableTypeInterface> $type
     *
     * @return array<array-key, mixed>
     */
    private function getRequestState(string $type): array
    {
        $builder = $this->dataTableFactory->createBuilder($type);

        $stateParameterNames = [
            $builder->getFiltrationParameterName(),
            $builder->getPageParameterName(),
            $builder->getPerPageParameterName(),
            $builder->getSortParameterName(),
            $builder->getColumnVisibilityGroupParameterName(),
        ];

        return array_intersect_key($this->getCurrentRequest()->query->all(), array_flip($stateParameterNames));
    }
}
