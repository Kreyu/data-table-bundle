<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle;

use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;

/**
 * @template TData = mixed
 *
 * @implements \ArrayAccess<string, ColumnValueView<TData>>
 * @implements \IteratorAggregate<string, ColumnValueView<TData>>
 */
class ValueRowView implements \ArrayAccess, \IteratorAggregate, \Countable
{
    public array $vars = [
        'attr' => [],
        'row_type' => 'value',
    ];

    /**
     * @var array<string, ColumnValueView<TData>>
     */
    public array $children = [];

    /**
     * @var ValueRowView<TData>|null
     */
    public ?ValueRowView $origin = null;

    /**
     * @param DataTableView<TData> $parent
     * @param TData|null           $data
     */
    public function __construct(
        public DataTableView $parent,
        public int $index,
        public $data,
    ) {}

    /**
     * @return \ArrayIterator<string, ColumnValueView<TData>>
     */
    public function getIterator(): \Traversable
    {
        return new \ArrayIterator($this->children);
    }

    public function offsetExists(mixed $offset): bool
    {
        return array_key_exists($offset, $this->children);
    }

    /**
     * @return ColumnValueView<TData>
     */
    public function offsetGet(mixed $offset): ColumnValueView
    {
        return $this->children[$offset];
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new \BadMethodCallException('Not supported.');
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->children[$offset]);
    }

    public function count(): int
    {
        return count($this->children);
    }
}
