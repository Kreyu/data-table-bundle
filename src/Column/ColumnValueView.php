<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Column;

use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\ValueRowView;

/**
 * @template TData = mixed
 */
class ColumnValueView
{
    public array $vars = [
        'attr' => [],
    ];

    public mixed $data;
    public mixed $value;

    /**
     * @param ValueRowView<TData> $parent
     */
    public function __construct(
        public ValueRowView $parent,
    ) {}

    /**
     * @return DataTableView<TData>
     */
    public function getDataTable(): DataTableView
    {
        return $this->parent->parent;
    }

    /**
     * @return TData|null
     */
    public function getRowData()
    {
        return $this->parent->data;
    }
}
