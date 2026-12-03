<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Exporter;

use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Exporter\ExporterBuilder;
use Kreyu\Bundle\DataTableBundle\Exporter\ExporterFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportFile;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\AbstractExporterType;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\CallbackExporterType;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\ExporterType;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\ResolvedExporterType;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\ResolvedExporterTypeInterface;
use Kreyu\Bundle\DataTableBundle\Tests\ReflectionTrait;
use PHPUnit\Framework\TestCase;

class ExporterBuilderTest extends TestCase
{
    use ReflectionTrait;

    public function testGetExporter(): void
    {
        $builder = $this->createBuilder();

        $action = $builder->getExporter();
        $config = $builder->getExporterConfig();

        $this->assertEquals($config, $action->getConfig());
        $this->assertTrue($this->getPrivatePropertyValue($config, 'locked'));
    }

    public function testExportUsesParentTypeWhenTypeHasNoExport(): void
    {
        $parentFile = new ExportFile(__FILE__, 'products.csv');

        $rootType = new ResolvedExporterType(new ExporterType());
        $parentType = new ResolvedExporterType(new CallbackExporterType(), parent: $rootType);
        $childType = new ResolvedExporterType(new class extends AbstractExporterType {}, parent: $parentType);

        $builder = $childType->createBuilder($this->createStub(ExporterFactoryInterface::class), 'products', [
            'callback' => static fn (): ExportFile => $parentFile,
        ]);

        $exportFile = $builder->getExporter()->export(new DataTableView(), 'products');

        $this->assertSame($parentFile, $exportFile);
    }

    private function createBuilder(): ExporterBuilder
    {
        return new ExporterBuilder(
            name: 'foo',
            type: $this->createStub(ResolvedExporterTypeInterface::class),
        );
    }
}
