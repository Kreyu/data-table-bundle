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

                $export['formatter'] ??=
                    $options['formatter']
                    ?? fn (mixed $value): string => $this->formatExportValue(
                        $value,
                        $options,
                    );

                return $export;
            },
        );
    }

    protected function formatExportValue(mixed $value, Options $options): string
    {
        if (!$value instanceof \DateTimeInterface) {
            return '';
        }

        return $this->formatDate($value, $options);
    }

    protected function formatDate(\DateTimeInterface $date, Options $options): string
    {
        /** @var bool|string|\DateTimeZone|null $timezone */
        $timezone = $options['timezone'];

        if ($timezone === null) {
            $timezone = $this->getDefaultTimezone();
        }

        if (is_string($timezone)) {
            $timezone = new \DateTimeZone($timezone);
        }

        $dateTime = \DateTime::createFromInterface($date);

        if ($timezone instanceof \DateTimeZone) {
            $dateTime->setTimezone($timezone);
        }

        /** @var string $format */
        $format = $options['format'];

        return $dateTime->format($format);
    }

    private function getDefaultTimezone(): \DateTimeZone
    {
        $coreExtension = $this->twig?->getExtension(CoreExtension::class);

        return $coreExtension?->getTimezone() ?? new \DateTimeZone(date_default_timezone_get());
    }
}
