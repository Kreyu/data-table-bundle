<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query;

use Doctrine\ORM\Query;
use Doctrine\ORM\Tools\Pagination\CursorPage;
use Doctrine\ORM\Tools\Pagination\CursorPaginator;
use Doctrine\ORM\Tools\Pagination\OffsetPaginator;
use Doctrine\ORM\Tools\Pagination\Page;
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

        $firstWindow = new Window($firstResult, $batchSize);
        $firstBatch = $paginator->paginate($query, $firstWindow);
        $totalItemCount = $firstBatch->getTotalCount();

        $fetchFirstBatch = $this->createFirstBatchFetcher(
            $firstBatch,
            static fn (): WindowPage => $paginator->paginate($query, $firstWindow),
        );

        $fetchNextBatch = static function (WindowPage $batch) use ($paginator, $query, $totalItemCount): WindowPage {
            $nextWindow = $batch->getNextWindow();
            $items = $paginator->paginate($query, $nextWindow)->getItems();

            return new WindowPage($items, $totalItemCount, $nextWindow);
        };

        return $this->createBatchedResultSet(
            fn (): \Generator => $this->getBatches($fetchFirstBatch, $fetchNextBatch),
            $totalItemCount,
        );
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
        $fetchFirstBatch = $this->createFirstBatchFetcher(
            $firstBatch,
            static fn (): CursorPage => $paginator->paginate($query),
        );

        return $this->createBatchedResultSet(fn (): \Generator => $this->getBatches(
            $fetchFirstBatch,
            static fn (CursorPage $batch): CursorPage => $paginator->paginate($query, $batch->getNextCursor()),
        ));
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
     * @param \Closure(): \Generator<int, array<int, mixed>> $createBatches
     */
    private function createBatchedResultSet(\Closure $createBatches, ?int $totalItemCount = null): ResultSet
    {
        $items = new RewindableGeneratorIterator(fn (): \Generator => $this->getBatchedItems($createBatches()));

        /** @var \Iterator<int, array<int, mixed>> $batches */
        $batches = new RewindableGeneratorIterator($createBatches);

        return new ResultSet($items, $totalItemCount, $totalItemCount, batches: $batches);
    }

    /**
     * @template TPage of Page<mixed>
     *
     * @param TPage            $firstBatch
     * @param \Closure(): TPage $refetchFirstBatch
     *
     * @return \Closure(): TPage
     */
    private function createFirstBatchFetcher(Page $firstBatch, \Closure $refetchFirstBatch): \Closure
    {
        $prefetchedBatch = $firstBatch;

        /** @return TPage */
        return static function () use (&$prefetchedBatch, $refetchFirstBatch) {
            /** @var TPage $batch */
            $batch = $prefetchedBatch ?? $refetchFirstBatch();
            $prefetchedBatch = null;

            return $batch;
        };
    }

    /**
     * @template TPage of Page<mixed>
     *
     * @param \Closure(): TPage      $fetchFirstBatch
     * @param \Closure(TPage): TPage $fetchNextBatch
     *
     * @return \Generator<int, array<int, mixed>>
     */
    private function getBatches(\Closure $fetchFirstBatch, \Closure $fetchNextBatch): \Generator
    {
        $batch = $fetchFirstBatch();
        $position = 0;

        while (true) {
            $items = [];

            /** @var mixed $item */
            foreach ($batch as $item) {
                $items[$position++] = $item;
            }

            yield $items;

            $hasNextPage = $batch->hasNextPage();

            if (!$hasNextPage) {
                return;
            }

            $batch = $fetchNextBatch($batch);
        }
    }

    /**
     * @param \Generator<int, array<int, mixed>> $batches
     */
    private function getBatchedItems(\Generator $batches): \Generator
    {
        foreach ($batches as $items) {
            yield from $items;
        }
    }
}
