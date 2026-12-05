<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Pagination;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/pagination
 */
final class PaginationContext
{
    public function __construct(
        public readonly int $currentPageNumber,
        public readonly int $currentPageItemCount,
        public readonly ?int $totalItemCount,
        public readonly ?int $itemNumberPerPage,
        public readonly int $visiblePagesRange,
        public readonly ?string $nextPageCursor = null,
        public readonly ?string $previousPageCursor = null,
        public readonly ?bool $hasNextPage = null,
    ) {}
}
