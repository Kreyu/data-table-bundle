<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Query;

/**
 * @extends \IteratorAggregate<mixed, mixed>
 */
interface ResultSetInterface extends \IteratorAggregate, \Countable
{
    public function getCurrentPageItemCount(): ?int;

    public function getTotalItemCount(): ?int;

    public function getNextCursor(): ?string;

    public function getPreviousCursor(): ?string;

    public function hasNextPage(): ?bool;

    /**
     * @return iterable<iterable<mixed, mixed>>
     */
    public function getBatches(): iterable;
}
