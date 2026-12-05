<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action\Type;

use Kreyu\Bundle\DataTableBundle\Action\ActionView;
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
            ->allowedTypes('array', \Closure::class)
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

        $options = $this->resolveRowActionClosures($options, [$urlOptionName, 'route', 'route_params'], $view);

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

        /** @var array<string, mixed> $routeParameters */
        $routeParameters = $options['route_params'];

        return $this->urlGenerator->generate($route, $routeParameters);
    }
}
