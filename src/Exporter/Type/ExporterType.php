<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Exporter\Type;

use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Exporter\ExporterBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Exporter\ExporterInterface;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportFile;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/exporter/exporter
 */
final class ExporterType implements ExporterTypeInterface
{
    public function export(
        DataTableView $view,
        ExporterInterface $exporter,
        string $filename,
        array $options = [],
    ): ?ExportFile {
        return null;
    }

    public function buildExporter(ExporterBuilderInterface $builder, array $options): void {}

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'use_headers' => true,
            'label' => null,
            'tempnam_dir' => sys_get_temp_dir(),
            'tempnam_prefix' => 'exporter_',
            'pre_calculate_formulas' => false,
        ]);

        $resolver
            ->setAllowedTypes('use_headers', 'bool')
            ->setAllowedTypes('label', ['null', 'string'])
            ->setAllowedTypes('tempnam_dir', 'string')
            ->setAllowedTypes('tempnam_prefix', 'string')
            ->setAllowedTypes('pre_calculate_formulas', 'bool')
        ;
    }

    public function getName(): string
    {
        return 'exporter';
    }

    public function getParent(): ?string
    {
        return null;
    }
}
