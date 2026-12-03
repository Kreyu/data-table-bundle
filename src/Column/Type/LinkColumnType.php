<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Column\Type;

use Kreyu\Bundle\DataTableBundle\Column\ColumnInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Represents a column with value displayed as a link.
 *
 * When using Turbo v8+, by default, the link will be prefetched on hover.
 *
 * @see https://data-table-bundle.swroblewski.pl/reference/types/column/link
 * @see https://turbo.hotwired.dev/handbook/drive#prefetching-links-on-hover
 */
final class LinkColumnType extends AbstractColumnType
{
    public function buildValueView(ColumnValueView $view, ColumnInterface $column, array $options): void
    {
        /** @var string|callable $href */
        $href = $options['href'];

        if (is_callable($href)) {
            /** @var string $href */
            $href = $href($view->vars['data'], $view->getRowData(), $column);
        }

        /** @var string|callable|null $target */
        $target = $options['target'];

        if (is_callable($target)) {
            /** @var string|null $target */
            $target = $target($view->vars['data'], $view->getRowData(), $column);
        }

        $view->vars = array_replace($view->vars, [
            'href' => $href,
            'target' => $target,
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('template', '@KreyuDataTable/column/link.html.twig');

        $resolver
            ->define('href')
            ->default('#')
            ->allowedTypes('string', 'callable')
            ->info('Defines the URL to link to.')
        ;

        $resolver
            ->define('target')
            ->default(null)
            ->allowedTypes('null', 'string', 'callable')
            ->info('Sets the value that will be used as a "target" HTML attribute.')
        ;
    }
}
