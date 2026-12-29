<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Util;

use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\PropertyAccess\Exception\ExceptionInterface as PropertyAccessExceptionInterface;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * @internal
 */
trait RouteOptionsTrait
{
    private ?UrlGeneratorInterface $urlGenerator = null;
    private ?PropertyAccessorInterface $propertyAccessor = null;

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
            ->allowedValues(static function (mixed $routeParameters): bool {
                if (!is_array($routeParameters)) {
                    return $routeParameters !== false;
                }

                $rowProperties = self::getRowProperties($routeParameters);

                return $rowProperties === array_filter($rowProperties, is_string(...));
            })
            ->info(
                'Route parameters, a closure that returns them, or true to pass the state of the table. Entries without a key are names of row properties',
            )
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
     * @param array<array-key, mixed> $routeParameters
     *
     * @return array<int, mixed> entries without a key, which name properties of the row
     */
    private static function getRowProperties(array $routeParameters): array
    {
        return array_filter($routeParameters, is_int(...), ARRAY_FILTER_USE_KEY);
    }

    /**
     * @param array<array-key, mixed> $routeParameters
     * @param string                  $optionOwner     owner of the option in error messages, e.g. "edit" action
     *
     * @return array<string, mixed>
     *
     * @throws LogicException when a property of the row can't be read
     */
    private function readRowRouteParameters(array $routeParameters, mixed $rowData, string $optionOwner): array
    {
        $resolvedParameters = [];

        /** @var mixed $value */
        foreach ($routeParameters as $name => $value) {
            if (is_string($name)) {
                $resolvedParameters[$name] = $value;

                continue;
            }

            /** @var string $value */
            $resolvedParameters[$value] = $this->readRowProperty($rowData, $value, $optionOwner);
        }

        return $resolvedParameters;
    }

    private function readRowProperty(mixed $rowData, string $propertyName, string $optionOwner): mixed
    {
        $this->propertyAccessor ??= PropertyAccess::createPropertyAccessorBuilder()
            ->enableExceptionOnInvalidIndex()
            ->getPropertyAccessor()
        ;

        $row = is_object($rowData) || is_array($rowData) ? $rowData : [];
        $propertyPath = is_object($row) ? $propertyName : "[{$propertyName}]";

        try {
            return $this->propertyAccessor->getValue($row, $propertyPath);
        } catch (PropertyAccessExceptionInterface $exception) {
            throw new LogicException(
                sprintf(
                    'Option "route_params" of the %s can\'t read "%s" from the row. Name a readable property, or use a closure. %s',
                    $optionOwner,
                    $propertyName,
                    $exception->getMessage(),
                ),
                previous: $exception,
            );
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
