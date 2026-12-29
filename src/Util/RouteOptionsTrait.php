<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Util;

use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * @internal
 */
trait RouteOptionsTrait
{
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
     *
     * @throws LogicException when both the URL option and the route are set
     */
    private function ensureSingleUrlOption(array $options, string $urlOptionName): void
    {
        $hasUrl = $options[$urlOptionName] !== null;
        $hasRoute = $options['route'] !== null;

        if ($hasUrl && $hasRoute) {
            throw new LogicException(sprintf(
                'Options "%s" and "route" cannot be used together.',
                $urlOptionName,
            ));
        }
    }

    /**
     * @param array<string, mixed> $routeParameters
     */
    private function generateRouteUrl(string $route, array $routeParameters): string
    {
        if ($this->urlGenerator === null) {
            throw new LogicException(sprintf(
                'Option "route" requires a URL generator. Pass a "%s" to the constructor of "%s".',
                UrlGeneratorInterface::class,
                self::class,
            ));
        }

        return $this->urlGenerator->generate($route, $routeParameters);
    }
}
