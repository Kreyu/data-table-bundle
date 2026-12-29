<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Column\Type;

use Kreyu\Bundle\DataTableBundle\Column\ColumnInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\Column\DateFormatter;
use Kreyu\Bundle\DataTableBundle\Column\DateFormatterInterface;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Twig\Environment;
use Twig\Extension\CoreExtension;

abstract class AbstractDateTimeColumnType extends AbstractColumnType
{
    public function __construct(
        private ?Environment $twig = null,
        private DateFormatterInterface $dateFormatter = new DateFormatter(),
        protected readonly ?string $defaultFormat = null,
    ) {}

    public function buildValueView(ColumnValueView $view, ColumnInterface $column, array $options): void
    {
        $hasFormatter = is_callable($options['formatter']);
        $isDateObject = $view->value instanceof \DateTimeInterface || $view->value instanceof \DatePeriod;
        $isFormatted = $hasFormatter && !$isDateObject;

        $view->vars = array_replace($view->vars, [
            'format' => $options['format'],
            'timezone' => $options['timezone'],
            'formatted' => $isFormatted,
            'formatted_date' => $isFormatted ? null : $this->formatValue($view->value, $options, $column),
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->define('format')
            ->allowedTypes('string')
            ->info('A date time string format, supported by the PHP date() function.')
        ;

        $resolver
            ->define('timezone')
            ->default(null)
            ->allowedTypes('null', 'bool', 'string', \DateTimeZone::class)
            ->allowedValues(ColumnType::isNotTrue(...))
            ->info('Target timezone - null to use the default, false to leave unchanged.')
        ;

        $resolver->addNormalizer(
            'export',
            /**
             * @param bool|array<array-key, mixed> $export
             *
             * @return false|array<array-key, mixed>
             */
            function (Options $options, bool|array $export): false|array {
                if ($export === false) {
                    return false;
                }

                if ($export === true) {
                    $export = [];
                }

                $formatOptions = $export + $this->getExportFormatOptions($options);

                $export['formatter'] ??=
                    $options['formatter']
                    ?? fn (mixed $value, mixed $row, ColumnInterface $column): string => $this->formatExportValue(
                        $value,
                        $formatOptions,
                        $column,
                    );

                return $export;
            },
        );
    }

    /**
     * @return array<array-key, mixed>
     */
    protected function getExportFormatOptions(Options $options): array
    {
        return [
            'format' => $options['format'],
            'timezone' => $options['timezone'],
        ];
    }

    /**
     * Returns null when the value isn't a date.
     *
     * @param array<array-key, mixed> $formatOptions
     */
    protected function formatValue(mixed $value, array $formatOptions, ColumnInterface $column): ?string
    {
        $date = $this->convertToDate($value);

        return $date === null ? null : $this->formatDate($date, $formatOptions, $column);
    }

    /**
     * @param array<array-key, mixed> $formatOptions
     */
    protected function formatDate(\DateTimeInterface $date, array $formatOptions, ColumnInterface $column): string
    {
        /** @var string $format */
        $format = $formatOptions['format'];

        /** @var \DateTimeZone|string|false|null $timezone */
        $timezone = $formatOptions['timezone'];

        $localDate = $this->getTwigCoreExtension()->convertDate($date, $timezone);

        return $this->dateFormatter->format($localDate, $format, $column);
    }

    /**
     * @param array<array-key, mixed> $formatOptions
     */
    private function formatExportValue(mixed $value, array $formatOptions, ColumnInterface $column): string
    {
        $isEmptyText = is_scalar($value) && !$value;

        if ($isEmptyText) {
            return (string) $value;
        }

        return $this->formatValue($value, $formatOptions, $column) ?? '';
    }

    private function convertToDate(mixed $value): ?\DateTimeInterface
    {
        if ($value instanceof \DateTimeInterface) {
            return $value;
        }

        $isText = is_scalar($value) || $value instanceof \Stringable;

        if (!$isText || !$value) {
            return null;
        }

        try {
            return $this->getTwigCoreExtension()->convertDate((string) $value, timezone: false);
        } catch (\Exception) {
            return null;
        }
    }

    private function getTwigCoreExtension(): CoreExtension
    {
        return $this->twig?->getExtension(CoreExtension::class) ?? new CoreExtension();
    }
}
