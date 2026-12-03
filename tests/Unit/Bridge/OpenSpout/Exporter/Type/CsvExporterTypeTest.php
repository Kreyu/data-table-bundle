<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\OpenSpout\Exporter\Type;

use Kreyu\Bundle\DataTableBundle\Bridge\OpenSpout\Exporter\Type\CsvExporterType;
use Kreyu\Bundle\DataTableBundle\Bridge\OpenSpout\Exporter\Type\OpenSpoutExporterType;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\ExporterType;
use Kreyu\Bundle\DataTableBundle\Test\Exporter\ExporterTypeTestCase;

class CsvExporterTypeTest extends ExporterTypeTestCase
{
    public function testFormulaTextGetsQuotePrefix(): void
    {
        $contents = $this->exportFormula(preCalculateFormulas: false);

        $this->assertStringContainsString("'=1+1", $contents);
    }

    public function testFormulaStaysRawWhenPreCalculatingFormulas(): void
    {
        $contents = $this->exportFormula(preCalculateFormulas: true);

        $this->assertStringContainsString('=1+1', $contents);
        $this->assertStringNotContainsString("'=1+1", $contents);
    }

    protected function getTestedType(): string
    {
        return CsvExporterType::class;
    }

    protected function getTypes(): array
    {
        return [new ExporterType(), new OpenSpoutExporterType(), new CsvExporterType()];
    }

    private function exportFormula(bool $preCalculateFormulas): string
    {
        $exporter = $this->createExporter(['pre_calculate_formulas' => $preCalculateFormulas]);
        $view = $this->createDataTableView(['Formula'], [['=1+1']]);

        $file = $exporter->export($view);

        return (string) file_get_contents($file->getPathname());
    }
}
