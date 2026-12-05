<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action\Type;

use Kreyu\Bundle\DataTableBundle\Action\ActionView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\Exception\LogicException;

trait ResolvesRowActionClosuresTrait
{
    /**
     * @param array<array-key, mixed> $options
     * @param list<string>            $optionNames
     *
     * @return array<array-key, mixed>
     *
     * @throws LogicException when an option holds a closure and the action isn't a row action
     */
    private function resolveRowActionClosures(array $options, array $optionNames, ActionView $view): array
    {
        $columnValueView = $view->parent;

        foreach ($optionNames as $optionName) {
            /** @var mixed $closure */
            $closure = $options[$optionName];

            if (!$closure instanceof \Closure) {
                continue;
            }

            if (!$columnValueView instanceof ColumnValueView) {
                throw new LogicException(sprintf(
                    'Closure used for option "%s", but it\'s only available for row actions.',
                    $optionName,
                ));
            }

            $options[$optionName] = $this->callRowActionClosure($closure, $columnValueView);
        }

        return $options;
    }

    private function callRowActionClosure(\Closure $closure, ColumnValueView $columnValueView): mixed
    {
        $requiredParameterCount = (new \ReflectionFunction($closure))->getNumberOfRequiredParameters();
        $acceptsUrlQueryParameters = $requiredParameterCount >= 2;

        if (!$acceptsUrlQueryParameters) {
            return $closure($columnValueView->value);
        }

        /** @var array<array-key, mixed> $urlQueryParameters */
        $urlQueryParameters = $columnValueView->getDataTable()->vars['url_query_parameters'] ?? [];

        return $closure($columnValueView->value, $urlQueryParameters);
    }
}
