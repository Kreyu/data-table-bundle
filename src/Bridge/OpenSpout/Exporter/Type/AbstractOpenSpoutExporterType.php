<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\OpenSpout\Exporter\Type;

use Kreyu\Bundle\DataTableBundle\Column\ColumnHeaderView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Exception\UnexpectedTypeException;
use Kreyu\Bundle\DataTableBundle\Exporter\ExporterInterface;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportFile;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\AbstractExporterType;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\JoinsArrayValuesTrait;
use Kreyu\Bundle\DataTableBundle\HeaderRowView;
use Kreyu\Bundle\DataTableBundle\ValueRowView;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Common\Exception\IOException;
use OpenSpout\Writer\Exception\WriterNotOpenedException;
use OpenSpout\Writer\WriterInterface;
use Symfony\Component\Filesystem\Filesystem;

abstract class AbstractOpenSpoutExporterType extends AbstractExporterType
{
    use JoinsArrayValuesTrait;

    private const FORMULA_PREFIX = '=';

    /**
     * @param array<string, mixed> $options
     *
     * @throws IOException
     * @throws WriterNotOpenedException
     */
    public function export(
        DataTableView $view,
        ExporterInterface $exporter,
        string $filename,
        array $options = [],
    ): ExportFile {
        $path = $this->getTempnam($options);

        try {
            $this->writeFile($view, $path, $options);
        } catch (\Throwable $exception) {
            (new Filesystem())->remove($path);

            throw $exception;
        }

        return new ExportFile($path, sprintf('%s.%s', $filename, $this->getExtension()));
    }

    public function getParent(): ?string
    {
        return OpenSpoutExporterType::class;
    }

    protected function getWriter(array $options): WriterInterface
    {
        $writerClass = $this->getWriterClass();

        return new $writerClass($this->getWriterOptions($options));
    }

    abstract protected function getExtension(): string;

    /**
     * @return class-string<WriterInterface>
     */
    abstract protected function getWriterClass(): string;

    abstract protected function getWriterOptions(array $options): mixed;

    /**
     * @param array<string, mixed> $options
     *
     * @throws IOException
     * @throws WriterNotOpenedException
     */
    private function writeFile(DataTableView $view, string $path, array $options): void
    {
        $writer = $this->getWriter($options);
        $writer->openToFile($path);

        try {
            $this->writeRows($writer, $view, $options);
        } finally {
            $writer->close();
        }
    }

    /**
     * @param array<string, mixed> $options
     *
     * @throws IOException
     * @throws WriterNotOpenedException
     */
    private function writeRows(WriterInterface $writer, DataTableView $view, array $options): void
    {
        /** @var bool $useHeaders */
        $useHeaders = $options['use_headers'];
        $headerRow = $useHeaders ? $view->headerRow : null;

        if ($headerRow !== null) {
            $writer->addRow($this->createRow(
                $this->getHeaderRowCells($headerRow, $options),
                $this->getStyle($headerRow, 'header_row_style', $options),
            ));
        }

        foreach ($view->valueRows as $valueRow) {
            $writer->addRow($this->createRow(
                $this->getValueRowCells($valueRow, $options),
                $this->getStyle($valueRow, 'value_row_style', $options),
            ));
        }
    }

    /**
     * @param array<Cell> $cells
     */
    private function createRow(array $cells, ?Style $rowStyle): Row
    {
        $cellList = array_values($cells);

        if ($this->isOpenSpout4()) {
            // @mago-expect analysis:invalid-argument,possibly-null-argument
            return new Row($cellList, $rowStyle);
        }

        if ($rowStyle === null) {
            return new Row($cellList);
        }

        return new Row(array_map(
            static fn (Cell $cell): Cell => $cell->style === null ? $cell->withStyle($rowStyle) : $cell,
            $cellList,
        ));
    }

    /**
     * @return array<Cell>
     */
    private function getHeaderRowCells(HeaderRowView $view, array $options): array
    {
        return array_map(
            fn (ColumnHeaderView $columnHeaderView) => $this->getHeaderCell($columnHeaderView, $options),
            $view->children,
        );
    }

    protected function getHeaderCell(ColumnHeaderView $view, array $options): Cell
    {
        return $this->createCell(
            $view->vars['label'],
            $this->getStyle($view, 'header_cell_style', $options),
            $options,
        );
    }

    /**
     * @return array<Cell>
     */
    protected function getValueRowCells(ValueRowView $view, array $options): array
    {
        return array_map(
            fn (ColumnValueView $columnValueView) => $this->getValueCell($columnValueView, $options),
            $view->children,
        );
    }

    protected function getValueCell(ColumnValueView $view, array $options): Cell
    {
        return $this->createCell(
            $view->vars['value'],
            $this->getStyle($view, 'value_cell_style', $options),
            $options,
        );
    }

    protected function getStyle(mixed $view, string $optionName, array $options): ?Style
    {
        /** @var Style|(callable(mixed, array<array-key, mixed>): (Style|null))|null $style */
        $style = $options[$optionName] ?? null;

        if (is_callable($style)) {
            return $style($view, $options);
        }

        return $style;
    }

    /**
     * @internal
     */
    protected function isOpenSpout4(): bool
    {
        return method_exists(Row::class, 'setStyle');
    }

    /**
     * @internal
     *
     * @return non-empty-string
     */
    protected function getTempFolder(array $options): string
    {
        /** @var non-empty-string $directory */
        $directory = $options['tempnam_dir'];
        $isUsable = stream_is_local($directory) && is_dir($directory) && is_writable($directory);

        if ($isUsable) {
            return $directory;
        }

        return sys_get_temp_dir();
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

    private function createCell(mixed $value, ?Style $style, array $options): Cell
    {
        $cellValue = $this->getCellValue($value);
        /** @var bool $writeFormulas */
        $writeFormulas = $options['pre_calculate_formulas'] ?? false;

        if ($writeFormulas) {
            return Cell::fromValue($cellValue, $style);
        }

        $isString = is_string($cellValue);

        if (!$isString) {
            return Cell::fromValue($cellValue, $style);
        }

        $isFormulaText = $this->isFormulaText($cellValue);

        if ($isFormulaText) {
            return new StringCell($this->escapeFormulaText($cellValue), $style);
        }

        return Cell::fromValue($cellValue, $style);
    }

    private function isFormulaText(string $value): bool
    {
        $isNumeric = is_numeric($value);

        if ($isNumeric) {
            return false;
        }

        foreach ($this->getFormulaPrefixes() as $prefix) {
            $startsWithPrefix = str_starts_with($value, $prefix);

            if ($startsWithPrefix) {
                return true;
            }
        }

        return false;
    }

    private function getCellValue(mixed $value): bool|\DateInterval|\DateTimeInterface|float|int|string|null
    {
        if ($value instanceof \Stringable) {
            return (string) $value;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value;
        }

        if ($value instanceof \DateInterval) {
            return $value;
        }

        if ($value === null) {
            return null;
        }

        $isArray = is_array($value);

        if ($isArray) {
            return $this->joinArrayValues($value);
        }

        $isScalar = is_scalar($value);

        if ($isScalar) {
            return $value;
        }

        throw new UnexpectedTypeException(
            $value,
            'scalar, array, \Stringable, \DateTimeInterface, \DateInterval or null',
        );
    }
}
