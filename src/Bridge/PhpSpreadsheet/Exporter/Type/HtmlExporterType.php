<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\PhpSpreadsheet\Exporter\Type;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Html;
use PhpOffice\PhpSpreadsheet\Writer\IWriter;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/exporter/php-spreadsheet/html
 */
final class HtmlExporterType extends AbstractPhpSpreadsheetExporterType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'sheet_index' => 0,
                'images_root' => '',
                'embed_images' => false,
                'use_inline_css' => false,
                'generate_sheet_navigation_block' => true,
                'edit_html_callback' => null,
                'decimal_separator' => null,
                'thousands_separator' => null,
            ])
            ->setAllowedTypes('sheet_index', ['null', 'int'])
            ->setAllowedTypes('images_root', 'string')
            ->setAllowedTypes('embed_images', 'bool')
            ->setAllowedTypes('use_inline_css', 'bool')
            ->setAllowedTypes('generate_sheet_navigation_block', 'bool')
            ->setAllowedTypes('edit_html_callback', ['null', 'callable'])
            ->setAllowedTypes('decimal_separator', ['null', 'string'])
            ->setAllowedTypes('thousands_separator', ['null', 'string'])
        ;
    }

    protected function getWriter(Spreadsheet $spreadsheet, array $options): IWriter
    {
        $writer = new Html($spreadsheet);

        $this->configureHtmlWriter($writer, $options);

        return $writer;
    }
}
