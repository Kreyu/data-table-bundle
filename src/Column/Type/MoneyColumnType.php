<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Column\Type;

use Kreyu\Bundle\DataTableBundle\Column\ColumnInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Represents a column with monetary value, appropriately formatted and rendered with currency.
 *
 * @see https://data-table-bundle.swroblewski.pl/reference/types/column/money
 */
final class MoneyColumnType extends AbstractColumnType
{
    public function buildValueView(ColumnValueView $view, ColumnInterface $column, array $options): void
    {
        /** @var string|callable $currency */
        $currency = $options['currency'];

        if (is_callable($currency)) {
            /** @var string $currency */
            $currency = $currency($view->getRowData());
        }

        /** @var int|null $divisor */
        $divisor = $options['divisor'];

        if ($divisor !== null) {
            /** @var int|float|numeric-string|null $value */
            $value = $view->vars['value'];

            $view->vars['value'] = $value !== null ? $value / $divisor : null;
        }

        $view->vars = array_merge($view->vars, [
            'currency' => $currency,
            'divisor' => $divisor,
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('template', '@KreyuDataTable/column/money.html.twig');

        $resolver
            ->define('currency')
            ->required()
            ->allowedTypes('string', 'callable')
        ;

        $resolver
            ->define('divisor')
            ->default(null)
            ->allowedTypes('null', 'int')
            ->allowedValues(static fn (?int $value) => 0 !== $value)
            ->info('A divisor used to divide the value before rendering.')
        ;
    }

    public function getParent(): string
    {
        return NumberColumnType::class;
    }
}
