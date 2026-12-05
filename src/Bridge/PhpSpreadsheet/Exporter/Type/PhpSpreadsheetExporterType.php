<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\PhpSpreadsheet\Exporter\Type;

use Kreyu\Bundle\DataTableBundle\Exporter\Type\AbstractExporterType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/exporting
 */
final class PhpSpreadsheetExporterType extends AbstractExporterType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        if (!class_exists(Spreadsheet::class)) {
            throw new \LogicException(
                'This exporter requires PhpSpreadsheet, which is not installed. Run "composer require phpoffice/phpspreadsheet".',
            );
        }
    }
}
