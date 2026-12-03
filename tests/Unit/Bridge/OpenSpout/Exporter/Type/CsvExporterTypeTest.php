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

    public function testEveryFormulaPrefixGetsQuotePrefixButNumbersStayRaw(): void
    {
        $contents = $this->exportValues([
            '+1+1',
            '-1+1',
            '@SUM(A1)',
            "\t=1+1",
            "\r=1+1",
            '-12.50',
        ], preCalculateFormulas: false);

        $this->assertStringContainsString("'+1+1", $contents);
        $this->assertStringContainsString("'-1+1", $contents);
        $this->assertStringContainsString("'@SUM(A1)", $contents);
        $this->assertStringContainsString("'\t=1+1", $contents);
        $this->assertStringContainsString("'\r=1+1", $contents);
        $this->assertStringContainsString('-12.50', $contents);
        $this->assertStringNotContainsString("'-12.50", $contents);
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
        return $this->exportValues(['=1+1'], $preCalculateFormulas);
    }

    /**
     * @param list<string> $values
     */
    private function exportValues(array $values, bool $preCalculateFormulas): string
    {
        $exporter = $this->createExporter(['pre_calculate_formulas' => $preCalculateFormulas]);
        $view = $this->createDataTableView(['Value'], array_map(static fn (string $value) => [$value], $values));

        $file = $exporter->export($view);

        return (string) file_get_contents($file->getPathname());
    }
}
