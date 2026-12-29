<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Column\Type;

use Kreyu\Bundle\DataTableBundle\Column\ColumnInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\Util\CallbackUtil;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/column/money
 */
final class MoneyColumnType extends AbstractColumnType
{
    use ResolvesExportOptionsTrait;

    public function buildValueView(ColumnValueView $view, ColumnInterface $column, array $options): void
    {
        /** @var string|callable $currency */
        $currency = $options['currency'];

        if (CallbackUtil::isCallback($currency)) {
            /** @var string $currency */
            $currency = $currency($view->getRowData());
        }

        /** @var int|null $divisor */
        $divisor = $options['divisor'];

        $view->vars = array_merge($view->vars, [
            'value' => $this->divideValue($view->vars['value'], $divisor),
            'currency' => $currency,
            'divisor' => $divisor,
        ]);
    }

    public function buildExportValueView(ColumnValueView $view, ColumnInterface $column, array $options): void
    {
        /** @var int|null $divisor */
        $divisor = $this->resolveExportOptions($options)['divisor'];

        /** @var mixed $value */
        $value = $this->divideValue($view->value, $divisor);

        $view->value = $value;
        $view->vars['value'] = $value;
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

    private function divideValue(mixed $value, ?int $divisor): mixed
    {
        if ($divisor === null) {
            return $value;
        }

        if (!is_numeric($value)) {
            return $value;
        }

        return $value / $divisor;
    }
}
