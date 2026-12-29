<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Query;

use Kreyu\Bundle\DataTableBundle\Exception\LogicException;

/**
 * @template TData = mixed
 *
 * @implements ResultSetInterface<TData>
 */
class ResultSet implements ResultSetInterface
{
    /**
     * @param \Iterator<mixed, TData>                       $iterator
     * @param \Iterator<mixed, iterable<mixed, TData>>|null $batches
     */
    public function __construct(
        protected readonly \Iterator $iterator,
        protected ?int $currentPageItemCount = null,
        protected ?int $totalItemCount = null,
        protected ?string $nextCursor = null,
        protected ?string $previousCursor = null,
        protected ?bool $hasNextPage = null,
        protected readonly ?\Iterator $batches = null,
    ) {}

    /**
     * @template TRow
     *
     * @param array<TRow> $rows           rows of the current page
     * @param int|null    $totalItemCount number of rows on all pages, the number of given rows by default
     *
     * @return self<TRow>
     */
    public static function fromArray(array $rows, ?int $totalItemCount = null): self
    {
        return new self(new \ArrayIterator($rows), count($rows), $totalItemCount);
    }

    public function getIterator(): \Traversable
    {
        return $this->iterator;
    }

    public function getBatches(): iterable
    {
        return $this->batches ?? [$this->iterator];
    }

    public function getCurrentPageItemCount(): ?int
    {
        return $this->currentPageItemCount;
    }

    public function getTotalItemCount(): ?int
    {
        return $this->totalItemCount ??= $this->currentPageItemCount;
    }

    public function getNextCursor(): ?string
    {
        return $this->nextCursor;
    }

    public function getPreviousCursor(): ?string
    {
        return $this->previousCursor;
    }

    public function hasNextPage(): ?bool
    {
        return $this->hasNextPage;
    }

    public function count(): int
    {
        $itemCount = $this->getCurrentPageItemCount() ?? $this->getTotalItemCount();

        if ($itemCount === null) {
            throw new LogicException(
                'Unable to count the result set without a current page item count or a total item count.',
            );
        }

        return $itemCount;
    }
}
