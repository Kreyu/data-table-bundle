<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\OpenSpout\Exporter\Type;

use OpenSpout\Writer\CSV;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/exporter/open-spout/csv
 */
final class CsvExporterType extends AbstractOpenSpoutExporterType
{
    private const TEXT_PREFIX = "'";
    private const FORMULA_PREFIXES = ['=', '+', '-', '@', "\t", "\r"];

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'field_delimiter' => ',',
                'field_enclosure' => '"',
                'should_add_bom' => true,
                'flush_threshold' => 500,
            ])
            ->setAllowedTypes('field_delimiter', 'string')
            ->setAllowedTypes('field_enclosure', 'string')
            ->setAllowedTypes('should_add_bom', 'bool')
            ->setAllowedTypes('flush_threshold', 'int')
        ;
    }

    protected function getWriterClass(): string
    {
        return CSV\Writer::class;
    }

    protected function getWriterOptions(array $options): CSV\Options
    {
        /** @var non-empty-string $fieldDelimiter */
        $fieldDelimiter = $options['field_delimiter'];

        /** @var non-empty-string $fieldEnclosure */
        $fieldEnclosure = $options['field_enclosure'];

        /** @var bool $shouldAddBom */
        $shouldAddBom = $options['should_add_bom'];

        /** @var positive-int $flushThreshold */
        $flushThreshold = $options['flush_threshold'];

        // @mago-expect analysis:invalid-property-write(4)
        if ($this->isOpenSpout4()) {
            $writerOptions = new CSV\Options();
            $writerOptions->FIELD_DELIMITER = $fieldDelimiter;
            $writerOptions->FIELD_ENCLOSURE = $fieldEnclosure;
            $writerOptions->SHOULD_ADD_BOM = $shouldAddBom;
            $writerOptions->FLUSH_THRESHOLD = $flushThreshold;

            return $writerOptions;
        }

        return new CSV\Options(
            FIELD_DELIMITER: $fieldDelimiter,
            FIELD_ENCLOSURE: $fieldEnclosure,
            SHOULD_ADD_BOM: $shouldAddBom,
            FLUSH_THRESHOLD: $flushThreshold,
        );
    }

    protected function getExtension(): string
    {
        return 'csv';
    }

    protected function escapeFormulaText(string $value): string
    {
        return self::TEXT_PREFIX.$value;
    }

    protected function getFormulaPrefixes(): array
    {
        return self::FORMULA_PREFIXES;
    }
}
