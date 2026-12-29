<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Column\Type;

/**
 * @internal
 */
trait ResolvesExportOptionsTrait
{
    /**
     * @param array<array-key, mixed> $options
     *
     * @return array<array-key, mixed> the column options, replaced by the ones set in the "export" option
     */
    private function resolveExportOptions(array $options): array
    {
        /** @var bool|array<array-key, mixed> $exportOptions */
        $exportOptions = $options['export'];

        if (!is_array($exportOptions)) {
            return $options;
        }

        return $exportOptions + $options;
    }
}
