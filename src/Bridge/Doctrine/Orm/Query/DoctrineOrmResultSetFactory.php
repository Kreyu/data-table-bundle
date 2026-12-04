<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query;

use Doctrine\ORM\Query;
use Doctrine\ORM\Tools\Pagination\CursorPage;
use Doctrine\ORM\Tools\Pagination\CursorPaginator;
use Doctrine\ORM\Tools\Pagination\OffsetPaginator;
use Doctrine\ORM\Tools\Pagination\Window;
use Doctrine\ORM\Tools\Pagination\WindowPage;
use Kreyu\Bundle\DataTableBundle\Query\ResultSet;
use Kreyu\Bundle\DataTableBundle\Util\RewindableGeneratorIterator;

class DoctrineOrmResultSetFactory implements DoctrineOrmResultSetFactoryInterface
{
    public function create(
        OffsetPaginator $paginator,
        Query $query,
        int $batchSize = 5000,
        bool $withCount = true,
    ): ResultSet {
        $firstResult = $query->getFirstResult();
        $maxResults = $query->getMaxResults() ?? 0;

        if ($firstResult < 0) {
            throw new \InvalidArgumentException(sprintf(
                'Expected the query\'s first result to be greater than or equal to 0, got %d.',
                $firstResult,
            ));
        }

        if ($maxResults > 0) {
            return $withCount
                ? $this->createCountedWindow($paginator, $query, $firstResult, $maxResults)
                : $this->createUncountedWindow($paginator, $query, $firstResult, $maxResults);
        }

        if ($batchSize < 1) {
            throw new \InvalidArgumentException(sprintf(
                'Expected batch size to be greater than or equal to 1, got %d.',
                $batchSize,
            ));
        }

        $firstBatch = $paginator->paginate($query, new Window($firstResult, $batchSize));
        $totalItemCount = $firstBatch->getTotalCount();

        $items = new RewindableGeneratorIterator(fn () => $this->getBatchedItems($paginator, $query, $firstBatch));

        return new ResultSet($items, $totalItemCount, $totalItemCount);
    }

    public function createFromCursorPage(CursorPage $page, bool $withCount): ResultSet
    {
        $items = $page->getItems();
        $hasNextPage = $page->hasNextPage();
        $hasPreviousPage = $page->hasPreviousPage();
        $hasItems = $items !== [];

        return new ResultSet(
            new \ArrayIterator($items),
            \count($items),
            $withCount ? $page->getTotalCount() : null,
            $hasItems && $hasNextPage ? $page->getNextCursorAsString() : null,
            $hasItems && $hasPreviousPage ? $page->getPreviousCursorAsString() : null,
            $hasNextPage,
        );
    }

    public function createFromCursorBatches(CursorPaginator $paginator, Query $query, CursorPage $firstBatch): ResultSet
    {
        $items = new RewindableGeneratorIterator(
            fn () => $this->getCursorBatchedItems($paginator, $query, $firstBatch),
        );

        return new ResultSet($items);
    }

    /**
     * @param non-negative-int $firstResult
     * @param positive-int     $maxResults
     */
    private function createCountedWindow(
        OffsetPaginator $paginator,
        Query $query,
        int $firstResult,
        int $maxResults,
    ): ResultSet {
        $page = $paginator->paginate($query, new Window($firstResult, $maxResults));

        return new ResultSet(new \ArrayIterator($page->getItems()), $page->count(), $page->getTotalCount());
    }

    /**
     * @param non-negative-int $firstResult
     * @param positive-int     $maxResults
     */
    private function createUncountedWindow(
        OffsetPaginator $paginator,
        Query $query,
        int $firstResult,
        int $maxResults,
    ): ResultSet {
        $page = $paginator->paginate($query, new Window($firstResult, $maxResults + 1));
        $items = \array_slice($page->getItems(), offset: 0, length: $maxResults, preserve_keys: true);

        return new ResultSet(new \ArrayIterator($items), \count($items), hasNextPage: $page->count() > $maxResults);
    }

    /**
     * @param WindowPage<mixed> $firstBatch
     */
    private function getBatchedItems(OffsetPaginator $paginator, Query $query, WindowPage $firstBatch): \Generator
    {
        $batch = $firstBatch;

        while (true) {
            /** @var mixed $item */
            foreach ($batch as $item) {
                yield $item;
            }

            $hasNextPage = $batch->hasNextPage();

            if (!$hasNextPage) {
                return;
            }

            $batch = $paginator->paginate($query, $batch->getNextWindow());
        }
    }

    /**
     * @param CursorPage<mixed> $firstBatch
     */
    private function getCursorBatchedItems(CursorPaginator $paginator, Query $query, CursorPage $firstBatch): \Generator
    {
        $batch = $firstBatch;

        while (true) {
            /** @var mixed $item */
            foreach ($batch as $item) {
                yield $item;
            }

            $hasNextPage = $batch->hasNextPage();

            if (!$hasNextPage) {
                return;
            }

            $batch = $paginator->paginate($query, $batch->getNextCursor());
        }
    }
}
