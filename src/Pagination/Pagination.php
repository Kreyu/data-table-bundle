<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Pagination;

class Pagination implements PaginationInterface
{
    public const SIDE_PAGE_LIMIT = 3;

    /**
     * @throws CurrentPageOutOfRangeException
     */
    public function __construct(
        private readonly int $currentPageNumber,
        private readonly int $currentPageItemCount,
        private readonly ?int $totalItemCount,
        private readonly ?int $itemNumberPerPage = null,
        private readonly int $visiblePagesRange = self::SIDE_PAGE_LIMIT,
        private readonly ?string $nextPageCursor = null,
        private readonly ?string $previousPageCursor = null,
        private readonly ?bool $hasNextPage = null,
    ) {
        $pageCount = $this->getPageCount();
        $hasItems = $totalItemCount !== null && $totalItemCount > 0;

        if (!$hasItems) {
            return;
        }

        $isCurrentPageNumberOutOfRange = $this->isCurrentPageNumberOutOfRange($pageCount ?? 0);

        if ($isCurrentPageNumberOutOfRange) {
            throw new CurrentPageOutOfRangeException();
        }
    }

    public function getCurrentPageNumber(): int
    {
        return $this->currentPageNumber;
    }

    public function getCurrentPageItemCount(): int
    {
        return $this->currentPageItemCount;
    }

    public function getTotalItemCount(): ?int
    {
        return $this->totalItemCount;
    }

    public function getItemNumberPerPage(): ?int
    {
        return $this->itemNumberPerPage;
    }

    public function getPageCount(): ?int
    {
        if ($this->totalItemCount === null) {
            return null;
        }

        $itemNumberPerPage = $this->itemNumberPerPage ?? 0;

        if ($itemNumberPerPage < 1) {
            return 1;
        }

        return (int) ceil($this->totalItemCount / $itemNumberPerPage);
    }

    public function getNextPageCursor(): ?string
    {
        return $this->nextPageCursor;
    }

    public function getPreviousPageCursor(): ?string
    {
        return $this->previousPageCursor;
    }

    public function hasPreviousPage(): bool
    {
        return $this->currentPageNumber > 1;
    }

    public function hasNextPage(): bool
    {
        if ($this->hasNextPage !== null) {
            return $this->hasNextPage;
        }

        return $this->currentPageNumber < ($this->getPageCount() ?? 0);
    }

    public function getFirstVisiblePageNumber(): int
    {
        $pageCount = $this->getPageCount();

        if ($pageCount === null) {
            return $this->currentPageNumber;
        }

        $leftSideAddition = max($this->visiblePagesRange - ($pageCount - $this->getCurrentPageNumber()), 0);

        return max($this->getCurrentPageNumber() - $this->visiblePagesRange - $leftSideAddition, 1);
    }

    public function getLastVisiblePageNumber(): int
    {
        $pageCount = $this->getPageCount();

        if ($pageCount === null) {
            return $this->currentPageNumber;
        }

        return min($this->getFirstVisiblePageNumber() + ($this->visiblePagesRange * 2), $pageCount);
    }

    public function getCurrentPageFirstItemIndex(): int
    {
        $itemNumberPerPage = $this->itemNumberPerPage ?? 0;

        return ($itemNumberPerPage * ($this->currentPageNumber - 1)) + 1;
    }

    public function getCurrentPageLastItemIndex(): int
    {
        return $this->getCurrentPageFirstItemIndex() + $this->getCurrentPageItemCount() - 1;
    }

    private function isCurrentPageNumberOutOfRange(int $pageCount): bool
    {
        return $this->currentPageNumber < 1 || $this->currentPageNumber > $pageCount;
    }
}
