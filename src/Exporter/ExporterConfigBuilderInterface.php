<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Exporter;

use Kreyu\Bundle\DataTableBundle\Exporter\Type\ResolvedExporterTypeInterface;

interface ExporterConfigBuilderInterface extends ExporterConfigInterface
{
    public function setType(ResolvedExporterTypeInterface $type): static;

    public function setAttribute(string $name, mixed $value): static;

    public function setAttributes(array $attributes): static;

    public function getExporterConfig(): ExporterConfigInterface;
}
