<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action\Type;

use Kreyu\Bundle\DataTableBundle\Action\ActionView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

trait ResolvesActionUrlTrait
{
    use ResolvesRowActionClosuresTrait;

    private ?UrlGeneratorInterface $urlGenerator = null;

    private function defineRouteOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->define('route')
            ->default(null)
            ->allowedTypes('null', 'string', \Closure::class)
        ;

        $resolver
            ->define('route_params')
            ->default([])
            ->allowedTypes('array', 'bool', \Closure::class)
            ->allowedValues(static fn (mixed $routeParameters): bool => $routeParameters !== false)
            ->info('Route parameters, a closure that returns them, or true to pass the state of the table.')
        ;
    }

    /**
     * @param array<array-key, mixed> $options
     */
    private function resolveActionUrl(ActionView $view, array $options, string $urlOptionName): ?string
    {
        $hasUrl = $options[$urlOptionName] !== null;
        $hasRoute = $options['route'] !== null;

        if ($hasUrl && $hasRoute) {
            throw new LogicException(sprintf(
                'Options "%s" and "route" cannot be used together.',
                $urlOptionName,
            ));
        }

        $options = $this->resolveRowActionClosures($options, [$urlOptionName, 'route'], $view);

        /** @var string|null $route */
        $route = $options['route'];

        if ($route === null) {
            /** @var string|null */
            return $options[$urlOptionName];
        }

        if ($this->urlGenerator === null) {
            throw new LogicException(
                'Option "route" requires a URL generator. Pass a "Symfony\Component\Routing\Generator\UrlGeneratorInterface" to the action type.',
            );
        }

        /** @var array<string, mixed>|true|\Closure $routeParameters */
        $routeParameters = $options['route_params'];

        return $this->urlGenerator->generate($route, $this->resolveRouteParameters($routeParameters, $view));
    }

    /**
     * @param array<string, mixed>|true|\Closure $routeParameters
     *
     * @return array<string, mixed>
     */
    private function resolveRouteParameters(array|bool|\Closure $routeParameters, ActionView $view): array
    {
        if (is_array($routeParameters)) {
            return $routeParameters;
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
}
