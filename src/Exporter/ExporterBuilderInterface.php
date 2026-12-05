<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Exporter;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/components/exporters
 */
interface ExporterBuilderInterface extends ExporterConfigBuilderInterface
{
    public function getExporter(): ExporterInterface;
}
