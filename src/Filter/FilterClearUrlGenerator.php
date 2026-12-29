<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Filter;

use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Request\AbstractUrlGenerator;

class FilterClearUrlGenerator extends AbstractUrlGenerator implements FilterClearUrlGeneratorInterface
{
    public function generate(DataTableView $dataTableView, FilterView ...$filterViews): string
    {
        $queryParameters = $this->urlQueryParametersResolver->resolve($dataTableView);

        foreach ($filterViews as $filterView) {
            $queryParameters = array_replace_recursive(
                $queryParameters,
                $this->getFilterClearQueryParameters($filterView),
            );
        }

        $queryParameters = array_replace($queryParameters, $this->getFirstPageParameters($dataTableView));

        return $this->generateUrl($queryParameters);
    }

    /**
     * @return array<string, array<string, array<string, mixed>>>
     */
    private function getFilterClearQueryParameters(FilterView $filterView): array
    {
        $parameters = ['value' => ''];

        /** @var bool $operatorSelectable */
        $operatorSelectable = $filterView->vars['operator_selectable'];

        if ($operatorSelectable) {
            $parameters['operator'] = null;
        }

        /** @var string $filtrationParameterName */
        $filtrationParameterName = $filterView->parent->vars['filtration_parameter_name'];

        /** @var string $formName */
        $formName = $filterView->vars['form_name'];

        return [
            $filtrationParameterName => [
                $formName => $parameters,
            ],
        ];
    }
}
