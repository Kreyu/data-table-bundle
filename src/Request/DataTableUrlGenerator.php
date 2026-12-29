<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Request;

use Kreyu\Bundle\DataTableBundle\DataTableFactoryInterface;
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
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

        if ($route === null) {
            $route = $this->getCurrentRoute();
            $parameters = array_replace($this->getCurrentRouteParameters(), $parameters);
        }

        return $this->urlGenerator->generate($route, array_replace($stateParameters, $parameters), $referenceType);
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
