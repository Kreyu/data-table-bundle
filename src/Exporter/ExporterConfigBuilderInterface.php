<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Exporter;

use Kreyu\Bundle\DataTableBundle\Exporter\Type\ResolvedExporterTypeInterface;

interface ExporterConfigBuilderInterface extends ExporterConfigInterface
{
    /**
     * @deprecated since kreyu/data-table-bundle 0.14, use {@see ExporterFactoryInterface::createNamedBuilder()} instead.
     */
    public function setName(string $name): static;

    public function setType(ResolvedExporterTypeInterface $type): static;

    /**
     * @param array<string, mixed> $options
     *
     * @deprecated since kreyu/data-table-bundle 0.14, use the options passed when the builder is created instead.
     */
    public function setOptions(array $options): static;

    /**
     * @deprecated since kreyu/data-table-bundle 0.14, use the options passed when the builder is created instead.
     */
    public function setOption(string $name, mixed $value): static;

    public function setAttribute(string $name, mixed $value): static;

    public function setAttributes(array $attributes): static;

    public function getExporterConfig(): ExporterConfigInterface;
}
