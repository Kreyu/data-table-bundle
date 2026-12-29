<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Column\Type;

use Kreyu\Bundle\DataTableBundle\Column\ColumnInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/column/date-period
 */
final class DatePeriodColumnType extends AbstractDateTimeColumnType
{
    public function buildValueView(ColumnValueView $view, ColumnInterface $column, array $options): void
    {
        parent::buildValueView($view, $column, $options);

        $period = $view->value instanceof \DatePeriod ? $view->value : null;

        $view->vars = array_replace($view->vars, [
            'separator' => $options['separator'],
            'start_date' => $period?->getStartDate(),
            'end_date' => $period === null ? null : self::resolveEndDate($period),
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);

        $resolver->setDefault('template', '@KreyuDataTable/column/date_period.html.twig');

        $resolver->setDefault('format', $this->defaultFormat ?? 'd.m.Y');

        $resolver
            ->define('separator')
            ->default(' - ')
            ->allowedTypes('null', 'string')
            ->info('A string used to visually separate start and end dates.')
        ;
    }

    protected function getExportFormatOptions(Options $options): array
    {
        return [...parent::getExportFormatOptions($options), 'separator' => $options['separator']];
    }

    protected function formatValue(mixed $value, array $formatOptions, ColumnInterface $column): ?string
    {
        if (!$value instanceof \DatePeriod) {
            return null;
        }

        /** @var string $separator */
        $separator = $formatOptions['separator'] ?? '';

        $startDate = $this->formatDate($value->getStartDate(), $formatOptions, $column);
        $endDate = $this->formatDate(self::resolveEndDate($value), $formatOptions, $column);

        return $startDate.$separator.$endDate;
    }

    private static function resolveEndDate(\DatePeriod $period): \DateTimeInterface
    {
        $endDate = $period->getEndDate();

        if ($endDate !== null) {
            return $endDate;
        }

        $lastDate = $period->getStartDate();

        foreach ($period as $date) {
            $lastDate = $date;
        }

        return $lastDate;
    }
}
