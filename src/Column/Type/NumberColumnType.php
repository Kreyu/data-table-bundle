<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Column\Type;

use Kreyu\Bundle\DataTableBundle\Column\ColumnInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/column/number
 */
final class NumberColumnType extends AbstractColumnType
{
    public function buildValueView(ColumnValueView $view, ColumnInterface $column, array $options): void
    {
        $hasFormatter = is_callable($options['formatter']);
        $isNumeric = is_numeric($view->value);

        $view->vars = array_merge($view->vars, [
            'use_intl_formatter' => $options['use_intl_formatter'],
            'intl_formatter_options' => $options['intl_formatter_options'],
            'formatted' => !$isNumeric && ($hasFormatter || is_string($view->value)),
        ]);
    }

    public function buildExportValueView(ColumnValueView $view, ColumnInterface $column, array $options): void
    {
        /** @var mixed $value */
        $value = $view->vars['value'] ?? null;
        $isNumericString = is_string($value) && is_numeric($value);

        if (!$isNumericString) {
            return;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);
        $number = $integer === false ? (float) $value : $integer;

        $view->value = $number;
        $view->vars['value'] = $number;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('template', '@KreyuDataTable/column/number.html.twig');

        $resolver
            ->define('use_intl_formatter')
            ->default(true)
            ->allowedTypes('bool')
        ;

        $configureIntlFormatterOptions = static function (OptionsResolver $resolver): void {
            $resolver
                ->setDefaults([
                    'attrs' => [],
                    'style' => 'decimal',
                ])
                ->setAllowedTypes('attrs', 'array')
                ->setAllowedTypes('style', 'string')
            ;
        };

        $supportsNestedOptions = method_exists($resolver, 'setOptions');

        if ($supportsNestedOptions) {
            $resolver->setOptions('intl_formatter_options', $configureIntlFormatterOptions);

            return;
        }

        $resolver->setDefault('intl_formatter_options', $configureIntlFormatterOptions);
    }
}
