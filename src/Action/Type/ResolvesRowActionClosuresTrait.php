<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action\Type;

use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;

trait ResolvesRowActionClosuresTrait
{
    /**
     * @param array<array-key, mixed> $options
     * @param list<string>            $optionNames
     *
     * @return array<array-key, mixed>
     */
    private function resolveRowActionClosures(
        array $options,
        array $optionNames,
        ColumnValueView $columnValueView,
    ): array {
        /** @var array<array-key, mixed> $urlQueryParameters */
        $urlQueryParameters = $columnValueView->getDataTable()->vars['url_query_parameters'] ?? [];

        foreach ($optionNames as $optionName) {
            /** @var mixed $closure */
            $closure = $options[$optionName];

            if (!$closure instanceof \Closure) {
                continue;
            }

            $requiredParameterCount = (new \ReflectionFunction($closure))->getNumberOfRequiredParameters();
            $acceptsUrlQueryParameters = $requiredParameterCount >= 2;

            if (!$acceptsUrlQueryParameters) {
                $options[$optionName] = $closure($columnValueView->value);

                continue;
            }

            $options[$optionName] = $closure($columnValueView->value, $urlQueryParameters);
        }

        return $options;
    }
}
