<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action\Type;

use Kreyu\Bundle\DataTableBundle\Action\ActionView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Kreyu\Bundle\DataTableBundle\Util\RouteOptionsTrait;

trait ResolvesActionUrlTrait
{
    use ResolvesRowActionClosuresTrait;
    use RouteOptionsTrait;

    /**
     * @param array<array-key, mixed> $options
     */
    private function resolveActionUrl(ActionView $view, array $options, string $urlOptionName): ?string
    {
        $this->ensureSingleUrlOption($options, $urlOptionName);

        $options = $this->resolveRowActionClosures($options, [$urlOptionName, 'route'], $view);

        /** @var string|null $route */
        $route = $options['route'];

        if ($route === null) {
            /** @var string|null */
            return $options[$urlOptionName];
        }

        /** @var array<array-key, mixed>|true|\Closure $routeParameters */
        $routeParameters = $options['route_params'];

        return $this->generateRouteUrl($route, $this->resolveRouteParameters($routeParameters, $view));
    }

    /**
     * @param array<array-key, mixed>|true|\Closure $routeParameters
     *
     * @return array<string, mixed>
     */
    private function resolveRouteParameters(array|bool|\Closure $routeParameters, ActionView $view): array
    {
        if (is_array($routeParameters)) {
            return $this->resolveRouteParameterArray($routeParameters, $view);
        }

        if ($routeParameters instanceof \Closure && $view->parent instanceof ColumnValueView) {
            /** @var array<string, mixed> */
            return $this->callRowActionClosure($routeParameters, $view->parent);
        }

        /** @var array<string, mixed> $tableStateParameters */
        $tableStateParameters = $view->getDataTable()->vars['url_query_parameters'] ?? [];

        if ($routeParameters === true) {
            return $tableStateParameters;
        }

        /** @var array<string, mixed> */
        return $routeParameters($tableStateParameters);
    }

    /**
     * @param array<array-key, mixed> $routeParameters
     *
     * @return array<string, mixed>
     *
     * @throws LogicException when an entry without a key is used outside of a row action
     */
    private function resolveRouteParameterArray(array $routeParameters, ActionView $view): array
    {
        /** @var string $actionName */
        $actionName = $view->vars['name'];

        if ($view->parent instanceof ColumnValueView) {
            $optionOwner = sprintf('"%s" action', $actionName);

            return $this->readRowRouteParameters($routeParameters, $view->parent->getRowData(), $optionOwner);
        }

        /** @var array<int, string> $rowProperties */
        $rowProperties = self::getRowProperties($routeParameters);

        if ($rowProperties !== []) {
            throw new LogicException(sprintf(
                'Option "route_params" of the "%s" action reads "%s" from the row, but only row actions have one. Use a string key with a static value, or a closure that gets the query parameters of the table.',
                $actionName,
                implode('", "', $rowProperties),
            ));
        }

        /** @var array<string, mixed> */
        return $routeParameters;
    }
}
