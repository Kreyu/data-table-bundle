<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\PhpSpreadsheet\Exporter\Type;

use Kreyu\Bundle\DataTableBundle\Column\ColumnHeaderView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Exception\UnexpectedTypeException;
use Kreyu\Bundle\DataTableBundle\Exporter\ExporterInterface;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportFile;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\AbstractExporterType;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Exception;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\IWriter;
use PhpOffice\PhpSpreadsheet\Writer\Pdf;

abstract class AbstractPhpSpreadsheetExporterType extends AbstractExporterType
{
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

        $writer->save($tempnam = $this->getTempnam($options));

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

    protected function escapeFormulaText(string $value): string
    {
        return $value;
    }

    public function getParent(): ?string
    {
        return PhpSpreadsheetExporterType::class;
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
        $row = $worksheet->getHighestDataRow();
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

        return str_starts_with((string) $value, self::FORMULA_PREFIX);
    }

    private function getCellValue(mixed $value): mixed
    {
        $isArray = is_array($value);

        if (!$isArray) {
            return $value;
        }

        return implode(', ', array_map($this->getImplodableValue(...), $value));
    }

    private function getImplodableValue(mixed $value): \Stringable|bool|float|int|string|null
    {
        if ($value instanceof \Stringable) {
            return $value;
        }

        if ($value === null) {
            return null;
        }

        $isScalar = is_scalar($value);

        if ($isScalar) {
            return $value;
        }

        throw new UnexpectedTypeException($value, 'scalar, \Stringable or null');
    }
}
