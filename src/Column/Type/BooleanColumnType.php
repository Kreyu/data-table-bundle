<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Column\Type;

use Kreyu\Bundle\DataTableBundle\Column\ColumnInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/column/boolean
 */
final class BooleanColumnType extends AbstractColumnType
{
    public function buildValueView(ColumnValueView $view, ColumnInterface $column, array $options): void
    {
        /** @var string|TranslatableInterface|null $label */
        $label = match ($view->value) {
            null => null,
            default => $view->value ? $options['label_true'] : $options['label_false'],
        };

        $view->vars = array_replace($view->vars, [
            'label_true' => $options['label_true'],
            'label_false' => $options['label_false'],
            'translatable' => true,
            'is_instance_of_translatable' => $label instanceof TranslatableInterface,
            'translation_key' => $label,
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('template', '@KreyuDataTable/column/boolean.html.twig');

        $resolver
            ->define('label_true')
            ->default('Yes')
            ->allowedTypes('string', TranslatableInterface::class)
            ->info('Label displayed when the value is truthy.')
        ;

        $resolver
            ->define('label_false')
            ->default('No')
            ->allowedTypes('string', TranslatableInterface::class)
            ->info('Label displayed when the value is falsy.')
        ;

        $resolver->setDefault('value_translation_domain', 'KreyuDataTable');

        $resolver->addNormalizer('export', self::exportLabels(...));
    }

    /**
     * @param bool|array<array-key, mixed> $export
     *
     * @return bool|array<array-key, mixed>
     */
    private static function exportLabels(Options $options, bool|array $export): bool|array
    {
        if ($export === false) {
            return false;
        }

        $exportOptions = $export === true ? [] : $export;

        /** @var callable|null $formatter */
        $formatter = $options['formatter'];

        /** @var string|TranslatableInterface $labelTrue */
        $labelTrue = $exportOptions['label_true'] ?? $options['label_true'];

        /** @var string|TranslatableInterface $labelFalse */
        $labelFalse = $exportOptions['label_false'] ?? $options['label_false'];

        $exportOptions['formatter'] ??= static function (mixed $data, mixed ...$arguments) use (
            $formatter,
            $labelTrue,
            $labelFalse,
        ): string|TranslatableInterface|null {
            /** @var mixed $value */
            $value = $formatter === null ? $data : $formatter($data, ...$arguments);

            if ($value === null) {
                return null;
            }

            return $value ? $labelTrue : $labelFalse;
        };

        return $exportOptions;
    }
}
