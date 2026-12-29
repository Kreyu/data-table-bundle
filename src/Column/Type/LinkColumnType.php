<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Column\Type;

use Kreyu\Bundle\DataTableBundle\Column\ColumnInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\Util\CallbackUtil;
use Kreyu\Bundle\DataTableBundle\Util\RouteOptionsTrait;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Turbo 8+ prefetches the link on hover, so a link with side effects fires before the click.
 *
 * @see https://data-table-bundle.swroblewski.pl/reference/types/column/link
 * @see https://turbo.hotwired.dev/handbook/drive#prefetching-links-on-hover
 */
final class LinkColumnType extends AbstractColumnType
{
    use RouteOptionsTrait;

    private const DEFAULT_HREF = '#';

    public function __construct(?UrlGeneratorInterface $urlGenerator = null)
    {
        $this->urlGenerator = $urlGenerator;
    }

    public function buildValueView(ColumnValueView $view, ColumnInterface $column, array $options): void
    {
        $view->vars = array_replace($view->vars, [
            'href' => $this->resolveHref($view, $column, $options),
            'target' => $this->resolveOption($options['target'], $view, $column),
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('template', '@KreyuDataTable/column/link.html.twig');

        $resolver
            ->define('href')
            ->default(null)
            ->allowedTypes('null', 'string', 'callable')
            ->info('Defines the URL to link to.')
        ;

        $resolver
            ->define('target')
            ->default(null)
            ->allowedTypes('null', 'string', 'callable')
            ->info('Sets the value that will be used as a "target" HTML attribute.')
        ;

        $this->defineRouteOptions($resolver);
    }

    /**
     * @param array<array-key, mixed> $options
     */
    private function resolveHref(ColumnValueView $view, ColumnInterface $column, array $options): ?string
    {
        $this->ensureSingleUrlOption($options, 'href');

        /** @var string|null $route */
        $route = $this->resolveOption($options['route'], $view, $column);

        if ($route !== null) {
            $routeParameters = $this->resolveRouteParameters($options['route_params'], $view, $column);

            return $this->generateRouteUrl($route, $routeParameters);
        }

        /** @var string|null */
        return $this->resolveOption($options['href'] ?? self::DEFAULT_HREF, $view, $column);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveRouteParameters(
        mixed $routeParameters,
        ColumnValueView $view,
        ColumnInterface $column,
    ): array {
        if (is_array($routeParameters)) {
            $optionOwner = sprintf('"%s" column', $column->getName());

            return $this->readRowRouteParameters($routeParameters, $view->getRowData(), $optionOwner);
        }

        /** @var array<string, mixed> */
        return $routeParameters === true
            ? $view->getDataTable()->vars['url_query_parameters'] ?? []
            : $this->resolveOption($routeParameters, $view, $column);
    }

    private function resolveOption(mixed $option, ColumnValueView $view, ColumnInterface $column): mixed
    {
        if (!CallbackUtil::isCallback($option)) {
            return $option;
        }

        return $option($view->vars['data'], $view->getRowData(), $column);
    }
}
