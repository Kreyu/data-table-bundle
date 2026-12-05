<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Query;

/**
 * @template TData = mixed
 *
 * @extends \IteratorAggregate<mixed, TData>
 *
 * @see https://data-table-bundle.swroblewski.pl/docs/features/data-sources
 */
interface ResultSetInterface extends \IteratorAggregate, \Countable
{
    public function getCurrentPageItemCount(): ?int;

    public function getTotalItemCount(): ?int;

    public function getNextCursor(): ?string;

    public function getPreviousCursor(): ?string;

    public function hasNextPage(): ?bool;

    /**
     * @return \Traversable<mixed, TData>
     */
    public function getIterator(): \Traversable;

    /**
     * @return iterable<iterable<mixed, TData>>
     */
    public function getBatches(): iterable;
}
