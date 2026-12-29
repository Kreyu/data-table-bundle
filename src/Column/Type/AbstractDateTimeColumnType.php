<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Column\Type;

use Kreyu\Bundle\DataTableBundle\Column\ColumnInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Twig\Environment;
use Twig\Extension\CoreExtension;

abstract class AbstractDateTimeColumnType extends AbstractColumnType
{
    public function __construct(
        private ?Environment $twig = null,
    ) {}

    public function buildValueView(ColumnValueView $view, ColumnInterface $column, array $options): void
    {
        $hasFormatter = is_callable($options['formatter']);
        $isDateObject = $view->value instanceof \DateTimeInterface || $view->value instanceof \DatePeriod;

        $view->vars = array_replace($view->vars, [
            'format' => $options['format'],
            'timezone' => $options['timezone'],
            'formatted' => $hasFormatter && !$isDateObject,
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->define('format')
            ->allowedTypes('string')
            ->info('A date time string format, supported by the PHP date() function - null to use default.')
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
                    ?? fn (mixed $value): string => $this->formatExportValue(
                        $value,
                        $formatOptions,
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
     * @param array<array-key, mixed> $formatOptions
     */
    protected function formatExportValue(mixed $value, array $formatOptions): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $this->formatDate($value, $formatOptions);
        }

        $isText = is_scalar($value) || $value instanceof \Stringable;

        if (!$isText) {
            return '';
        }

        if (!$value) {
            return (string) $value;
        }

        try {
            $date = $this->getTwigCoreExtension()->convertDate((string) $value, timezone: false);
        } catch (\Exception) {
            return '';
        }

        return $this->formatDate($date, $formatOptions);
    }

    /**
     * @param array<array-key, mixed> $formatOptions
     */
    protected function formatDate(\DateTimeInterface $date, array $formatOptions): string
    {
        /** @var string $format */
        $format = $formatOptions['format'];

        /** @var \DateTimeZone|string|false|null $timezone */
        $timezone = $formatOptions['timezone'];

        return $this->getTwigCoreExtension()->formatDate($date, $format, $timezone);
    }

    private function getTwigCoreExtension(): CoreExtension
    {
        return $this->twig?->getExtension(CoreExtension::class) ?? new CoreExtension();
    }
}
