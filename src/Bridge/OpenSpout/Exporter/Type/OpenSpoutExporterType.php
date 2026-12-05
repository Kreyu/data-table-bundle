<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\OpenSpout\Exporter\Type;

use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\AbstractExporterType;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\WriterInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/exporting
 */
final class OpenSpoutExporterType extends AbstractExporterType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        if (!interface_exists(WriterInterface::class)) {
            throw new LogicException(
                'This exporter requires OpenSpout, which is not installed. Run "composer require openspout/openspout".',
            );
        }

        $resolver
            ->setDefaults([
                'header_row_style' => null,
                'header_cell_style' => null,
                'value_row_style' => null,
                'value_cell_style' => null,
            ])
            ->setAllowedTypes('header_row_style', ['null', 'callable', Style::class])
            ->setAllowedTypes('header_cell_style', ['null', 'callable', Style::class])
            ->setAllowedTypes('value_row_style', ['null', 'callable', Style::class])
            ->setAllowedTypes('value_cell_style', ['null', 'callable', Style::class])
        ;
    }
}
