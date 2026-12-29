<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Column\Type;

use Kreyu\Bundle\DataTableBundle\Column\ColumnBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\Exception\UnexpectedTypeException;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/column/collection
 */
final class CollectionColumnType extends AbstractColumnType
{
    use ResolvesExportOptionsTrait;

    public function __construct(
        private ?TranslatorInterface $translator = null,
    ) {}

    public function buildColumn(ColumnBuilderInterface $builder, array $options): void
    {
        $builder->setAttribute('prototype_factory', $builder->getColumnFactory());
        $builder->setAttribute('prototypes', new \ArrayObject());
    }

    public function buildValueView(ColumnValueView $view, ColumnInterface $column, array $options): void
    {
        $view->vars = array_replace($view->vars, [
            'separator' => $options['separator'],
            'separator_html' => $options['separator_html'],
            'separator_translatable' => $options['separator'] instanceof TranslatableInterface,
            'children' => $this->createChildrenColumnValueViews($view, $column, $options, export: false),
        ]);
    }

    public function buildExportValueView(ColumnValueView $view, ColumnInterface $column, array $options): void
    {
        $exportOptions = $this->resolveExportOptions($options);

        /** @var string|TranslatableInterface $separator */
        $separator = $exportOptions['separator'] ?? '';

        /** @var list<scalar|\Stringable|null> $childrenValues */
        $childrenValues = array_map(
            static fn (ColumnValueView $childView): mixed => $childView->vars['value'],
            $this->createChildrenColumnValueViews($view, $column, $exportOptions, export: true),
        );

        $value = implode($this->translateSeparator($separator), $childrenValues);

        $view->value = $value;
        $view->vars['value'] = $value;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('template', '@KreyuDataTable/column/collection.html.twig');

        /* @see https://data-table-bundle.swroblewski.pl/reference/types/column/collection#entry-type */
        $resolver
            ->define('entry_type')
            ->default(TextColumnType::class)
            ->info('Column type to render for each item in the collection.')
            ->allowedTypes('string')
        ;

        /* @see https://data-table-bundle.swroblewski.pl/reference/types/column/collection#entry-options */
        $resolver
            ->define('entry_options')
            ->default([])
            ->info('Options to pass to the column type for each item in the collection.')
            ->allowedTypes('array')
        ;

        /* @see https://data-table-bundle.swroblewski.pl/reference/types/column/collection#separator */
        $resolver
            ->define('separator')
            ->default(', ')
            ->info('Separator to render between each item in the collection.')
            ->allowedTypes('null', 'string', TranslatableInterface::class)
        ;

        /* @see https://data-table-bundle.swroblewski.pl/reference/types/column/collection#separator-html */
        $resolver
            ->define('separator_html')
            ->default(false)
            ->info('Determines whether the separator should be rendered as HTML instead of text.')
            ->allowedTypes('bool')
        ;
    }

    private function translateSeparator(string|TranslatableInterface $separator): string
    {
        if (is_string($separator)) {
            return $separator;
        }

        $translator = $this->translator;

        if ($translator === null) {
            return $separator instanceof \Stringable ? (string) $separator : '';
        }

        return $separator->trans($translator);
    }

    /**
     * @param array<array-key, mixed> $options
     *
     * @return list<ColumnValueView>
     */
    private function createChildrenColumnValueViews(
        ColumnValueView $view,
        ColumnInterface $column,
        array $options,
        bool $export,
    ): array {
        /** @var \ArrayObject<string, ColumnInterface> $prototypes */
        $prototypes = $column->getConfig()->getAttribute('prototypes');

        /** @var iterable<array-key, mixed> $collection */
        $collection = $view->vars['value'] ?? [];

        $children = [];

        /** @var mixed $data */
        foreach ($collection as $index => $data) {
            if (!is_int($index)) {
                throw new UnexpectedTypeException($index, 'int');
            }

            $valueRowView = clone $view->parent;
            $valueRowView->origin = $view->parent;
            $valueRowView->index = $index;
            $valueRowView->data = $data;

            $prototypeKey = ($export ? 'export-' : 'page-').$index;
            $prototypes[$prototypeKey] ??= $this->createPrototype($column, $options, $index, $export);

            $prototype = $prototypes[$prototypeKey];
            $prototype->setDataTable($column->getDataTable());

            $children[] = $export
                ? $prototype->createExportValueView($valueRowView)
                : $prototype->createValueView($valueRowView);
        }

        return $children;
    }

    /**
     * @param array<array-key, mixed> $options
     */
    private function createPrototype(
        ColumnInterface $column,
        array $options,
        int $index,
        bool $export,
    ): ColumnInterface {
        /** @var ColumnFactoryInterface $prototypeFactory */
        $prototypeFactory = $column->getConfig()->getAttribute('prototype_factory');

        /** @var class-string<ColumnTypeInterface> $entryType */
        $entryType = $options['entry_type'];

        /** @var array<string, mixed> $entryOptions */
        $entryOptions = $options['entry_options'];

        $hasEntryPropertyPath = ($entryOptions['property_path'] ?? false) !== false;

        if (!$hasEntryPropertyPath) {
            $entryOptions += ['getter' => static fn (mixed $value): mixed => $value];
        }

        if ($export) {
            $entryOptions['export'] ??= true;
        }

        return $prototypeFactory->createNamed((string) $index, $entryType, $entryOptions);
    }
}
