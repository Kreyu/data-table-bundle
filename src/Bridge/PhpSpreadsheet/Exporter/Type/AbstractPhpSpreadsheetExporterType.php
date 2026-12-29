<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\PhpSpreadsheet\Exporter\Type;

use Kreyu\Bundle\DataTableBundle\Column\ColumnHeaderView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Exporter\ExporterInterface;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportFile;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\AbstractExporterType;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\JoinsArrayValuesTrait;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Exception;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Shared\StringHelper;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Html;
use PhpOffice\PhpSpreadsheet\Writer\IWriter;
use PhpOffice\PhpSpreadsheet\Writer\Pdf;
use Symfony\Component\Filesystem\Filesystem;

abstract class AbstractPhpSpreadsheetExporterType extends AbstractExporterType
{
    use JoinsArrayValuesTrait;

    private const DATE_INTERVAL_FORMAT = '%rP%yY%mM%dDT%hH%iM%sS';
    private const FORMULA_PREFIX = '=';
    private const PDF_EXTENSION = 'pdf';

    abstract protected function getWriter(Spreadsheet $spreadsheet, array $options): IWriter;

    /**
     * @param array<string, mixed> $options
     *
     * @throws Exception
     */
    public function export(
        DataTableView $view,
        ExporterInterface $exporter,
        string $filename,
        array $options = [],
    ): ExportFile {
        /** @var bool $preCalculateFormulas */
        $preCalculateFormulas = $options['pre_calculate_formulas'];

        $spreadsheet = $this->createSpreadsheet($view, $options);

        $writer = $this->getWriter($spreadsheet, $options);
        $writer->setPreCalculateFormulas($preCalculateFormulas);

        $tempnam = $this->getTempnam($options);

        try {
            $this->save($writer, $tempnam, $options);
        } catch (\Throwable $exception) {
            (new Filesystem())->remove($tempnam);

            throw $exception;
        }

        $extension = $this->getExtension($writer);

        return new ExportFile($tempnam, "{$filename}.{$extension}");
    }

    /**
     * @throws Exception
     */
    protected function createSpreadsheet(DataTableView $view, array $options = []): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();

        $worksheet = $spreadsheet->getActiveSheet();

        /** @var bool $useHeaders */
        $useHeaders = $options['use_headers'];
        $headerRow = $useHeaders ? $view->headerRow : null;

        /** @var bool $writeFormulas */
        $writeFormulas = $options['pre_calculate_formulas'] ?? false;

        if ($headerRow !== null) {
            $this->appendRow(
                $worksheet,
                array_map(static fn (ColumnHeaderView $view) => $view->vars['label'], $headerRow->children),
                $writeFormulas,
            );
        }

        foreach ($view->valueRows as $valueRow) {
            $this->appendRow(
                $worksheet,
                array_map(static fn (ColumnValueView $view) => $view->vars['value'], $valueRow->children),
                $writeFormulas,
            );
        }

        return $spreadsheet;
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @throws Exception
     */
    protected function appendRow(Worksheet $worksheet, array $data, bool $writeFormulas = false): void
    {
        $row = $this->getNextRow($worksheet);

        $index = 0;

        /** @var mixed $value */
        foreach ($data as $value) {
            $coordinate = [++$index, $row];
            /** @var mixed $cellValue */
            $cellValue = $this->getCellValue($value);
            $isFormulaText = $this->isFormulaText($cellValue);

            if (!$writeFormulas && $isFormulaText) {
                $worksheet->setCellValueExplicit(
                    $coordinate,
                    $this->escapeFormulaText((string) $cellValue),
                    DataType::TYPE_STRING,
                );

                continue;
            }

            $worksheet->setCellValue($coordinate, $cellValue);
        }
    }

    /**
     * @internal
     */
    protected function escapeFormulaText(string $value): string
    {
        return $value;
    }

    /**
     * @internal
     *
     * @return list<string>
     */
    protected function getFormulaPrefixes(): array
    {
        return [self::FORMULA_PREFIX];
    }

    /**
     * @internal
     */
    protected function configureHtmlWriter(Html $writer, array $options): void
    {
        /** @var string $imagesRoot */
        $imagesRoot = $options['images_root'];

        /** @var bool $embedImages */
        $embedImages = $options['embed_images'];

        /** @var bool $useInlineCss */
        $useInlineCss = $options['use_inline_css'];

        /** @var bool $generateSheetNavigationBlock */
        $generateSheetNavigationBlock = $options['generate_sheet_navigation_block'];

        /** @var int|null $sheetIndex */
        $sheetIndex = $options['sheet_index'];

        /** @var callable|null $editHtmlCallback */
        $editHtmlCallback = $options['edit_html_callback'];

        $writer
            ->setImagesRoot($imagesRoot)
            ->setEmbedImages($embedImages)
            ->setUseInlineCss($useInlineCss)
            ->setGenerateSheetNavigationBlock($generateSheetNavigationBlock)
        ;

        $writer->setEditHtmlCallback($editHtmlCallback);

        if ($sheetIndex === null) {
            $writer->writeAllSheets();

            return;
        }

        $writer->setSheetIndex($sheetIndex);
    }

    public function getParent(): ?string
    {
        return PhpSpreadsheetExporterType::class;
    }

    /**
     * @param array<string, mixed> $options
     *
     * @throws Exception
     */
    private function save(IWriter $writer, string $path, array $options): void
    {
        /** @var string|null $decimalSeparator */
        $decimalSeparator = $options['decimal_separator'] ?? null;

        /** @var string|null $thousandsSeparator */
        $thousandsSeparator = $options['thousands_separator'] ?? null;

        $previousDecimalSeparator = StringHelper::getDecimalSeparator();
        $previousThousandsSeparator = StringHelper::getThousandsSeparator();

        StringHelper::setDecimalSeparator($decimalSeparator ?? $previousDecimalSeparator);
        StringHelper::setThousandsSeparator($thousandsSeparator ?? $previousThousandsSeparator);

        try {
            $writer->save($path);
        } finally {
            StringHelper::setDecimalSeparator($previousDecimalSeparator);
            StringHelper::setThousandsSeparator($previousThousandsSeparator);
        }
    }

    private function getExtension(IWriter $writer): string
    {
        if ($writer instanceof Pdf) {
            return self::PDF_EXTENSION;
        }

        return mb_strtolower((new \ReflectionClass($writer))->getShortName());
    }

    private function getNextRow(Worksheet $worksheet): int
    {
        $row = $worksheet->getHighestRow();
        $isRowWritten = $worksheet->cellExists([1, $row]);

        if ($isRowWritten) {
            return $row + 1;
        }

        return $row;
    }

    private function isFormulaText(mixed $value): bool
    {
        if ($value instanceof RichText) {
            return false;
        }

        $isText = is_string($value) || $value instanceof \Stringable;

        if (!$isText) {
            return false;
        }

        $text = (string) $value;
        $isNumeric = is_numeric($text);

        if ($isNumeric) {
            return false;
        }

        foreach ($this->getFormulaPrefixes() as $prefix) {
            $startsWithPrefix = str_starts_with($text, $prefix);

            if ($startsWithPrefix) {
                return true;
            }
        }

        return false;
    }

    private function getCellValue(mixed $value): mixed
    {
        if ($value instanceof \DateInterval) {
            return $value->format(self::DATE_INTERVAL_FORMAT);
        }

        $isArray = is_array($value);

        if ($isArray) {
            return $this->joinArrayValues($value);
        }

        return $value;
    }
}
