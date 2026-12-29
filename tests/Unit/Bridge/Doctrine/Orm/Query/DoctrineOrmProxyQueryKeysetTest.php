<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Query;

use Doctrine\DBAL\Logging\Middleware;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmProxyQuery;
use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Query\ResultSetInterface;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingColumnData;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;
use Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\Entity\Article;
use Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\Entity\Car;
use Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\Entity\Document;
use Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\TestEntityManagerFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\ErrorHandler\BufferingLogger;

class DoctrineOrmProxyQueryKeysetTest extends TestCase
{
    private const CREATED_AT_KEYSET = ['createdAt', 'id'];

    private BufferingLogger $logger;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->logger = new BufferingLogger();
        $this->entityManager = TestEntityManagerFactory::create([new Middleware($this->logger)]);

        (new SchemaTool($this->entityManager))->createSchema([
            $this->entityManager->getClassMetadata(Article::class),
        ]);

        // In "createdAt, id" order: 2, 3, 5, 4, 7, 1, 6.
        // In "publishedAt, createdAt, id" order (nulls first): 3, 1, 6, 4, 7, 2, 5.
        $this->persistArticle(1, createdAtDay: 3);
        $this->persistArticle(2, createdAtDay: 1, publishedAtDay: 5);
        $this->persistArticle(3, createdAtDay: 1);
        $this->persistArticle(4, createdAtDay: 2, publishedAtDay: 4);
        $this->persistArticle(5, createdAtDay: 1, publishedAtDay: 6);
        $this->persistArticle(6, createdAtDay: 3);
        $this->persistArticle(7, createdAtDay: 2, publishedAtDay: 4);

        $this->entityManager->flush();
        $this->entityManager->clear();
    }

    protected function tearDown(): void
    {
        $this->entityManager->getConnection()->close();
        $this->logger->cleanLogs();
    }

    public function testNextCursorFromFirstPageReturnsSecondPage(): void
    {
        $firstPage = $this->createProxyQuery()->getResult();

        $this->assertSame([2, 3], $this->getArticleIds($firstPage));
        $this->assertNotNull($firstPage->getNextCursor());

        // A row sorting before the cursor shifts every OFFSET page, but not the seek.
        $this->persistArticle(8, createdAtDay: 0);
        $this->entityManager->flush();

        $secondPage = $this->createProxyQuery(page: 2, cursor: $firstPage->getNextCursor())->getResult();

        $this->assertSame([5, 4], $this->getArticleIds($secondPage));
    }

    public function testPreviousCursorFromThirdPageReturnsSecondPageInOrder(): void
    {
        $firstPage = $this->createProxyQuery()->getResult();
        $secondPage = $this->createProxyQuery(page: 2, cursor: $firstPage->getNextCursor())->getResult();
        $thirdPage = $this->createProxyQuery(page: 3, cursor: $secondPage->getNextCursor())->getResult();

        $this->assertSame([7, 1], $this->getArticleIds($thirdPage));
        $this->assertNotNull($thirdPage->getPreviousCursor());

        $this->persistArticle(8, createdAtDay: 0);
        $this->entityManager->flush();

        $previousPage = $this->createProxyQuery(page: 2, cursor: $thirdPage->getPreviousCursor())->getResult();

        $this->assertSame([5, 4], $this->getArticleIds($previousPage));
    }

    public function testTieBreakerNeitherSkipsNorRepeatsEqualValues(): void
    {
        $articleIds = [];
        $cursor = null;

        for ($page = 1; $page <= 4; ++$page) {
            $resultSet = $this->createProxyQuery(page: $page, cursor: $cursor, keyset: ['createdAt'])->getResult();
            $articleIds = [...$articleIds, ...$this->getArticleIds($resultSet)];
            $cursor = $resultSet->getNextCursor();
        }

        $this->assertSame([2, 3, 5, 4, 7, 1, 6], $articleIds);
        $this->assertNull($cursor);
    }

    public function testKeysetOnIntegerIdentifier(): void
    {
        $firstPage = $this->createProxyQuery(keyset: true)->getResult();
        $secondPage = $this->createProxyQuery(page: 2, cursor: $firstPage->getNextCursor(), keyset: true)->getResult();

        $this->assertSame([1, 2], $this->getArticleIds($firstPage));
        $this->assertSame([3, 4], $this->getArticleIds($secondPage));
    }

    public function testKeysetOnCompositeIdentifierReturnsEveryRowOnce(): void
    {
        $this->persistCars();

        $carNames = [];
        $cursor = null;

        for ($page = 1; $page <= 3; ++$page) {
            $proxyQuery = $this->createCarProxyQuery($page, $cursor, keyset: ['name', 'year']);
            $proxyQuery->sort(new SortingData([new SortingColumnData('car.name')]));

            $resultSet = $proxyQuery->getResult();
            $cursor = $resultSet->getNextCursor();

            foreach ($resultSet->getIterator() as $car) {
                $carNames[] = $car->getName().' '.$car->getYear();
            }
        }

        $this->assertSame(['Fabia 2020', 'Fabia 2021', 'Fabia 2022', 'Octavia 2020', 'Octavia 2021'], $carNames);
        $this->assertNull($cursor);
    }

    public function testKeysetOnPartOfCompositeIdentifierThrows(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('it\'s composite');

        $this->createCarProxyQuery(page: 1, cursor: null, keyset: ['name'])->getResult();
    }

    public function testKeysetOnPlainUuidIdentifierThrows(): void
    {
        $paginationData = new PaginationData(1, 2);
        $paginationData->setKeyset(true);

        $proxyQuery = new DoctrineOrmProxyQuery(
            $this->entityManager->createQueryBuilder()->select('document')->from(Document::class, 'document'),
        );
        $proxyQuery->paginate($paginationData);

        $this->expectExceptionObject(new LogicException(sprintf(
            'Keyset pagination can\'t order by identifier "id" of "%s": its order isn\'t sortable. Type the property as UuidV7, or set "keyset" to columns that end with a unique one, e.g. ["createdAt", "id"].',
            Document::class,
        )));

        $proxyQuery->getResult();
    }

    public function testWithoutCountRunsNoCountQueryAndDetectsTheLastPage(): void
    {
        $this->logger->cleanLogs();

        $firstPage = $this->createProxyQuery(perPage: 4, withoutCount: true)->getResult();
        $lastPage = $this->createProxyQuery(
            page: 2,
            perPage: 4,
            cursor: $firstPage->getNextCursor(),
            withoutCount: true,
        )->getResult();

        $this->assertSame([2, 3, 5, 4], $this->getArticleIds($firstPage));
        $this->assertTrue($firstPage->hasNextPage());
        $this->assertSame([7, 1, 6], $this->getArticleIds($lastPage));
        $this->assertFalse($lastPage->hasNextPage());

        $executedSql = array_map(
            static fn (array $log): string => (string) ($log[2]['sql'] ?? ''),
            $this->logger->cleanLogs(),
        );

        $this->assertNotSame(
            [],
            array_filter($executedSql, static fn (string $sql): bool => str_starts_with($sql, 'SELECT')),
        );
        $this->assertSame(
            [],
            array_filter($executedSql, static fn (string $sql): bool => false !== stripos($sql, needle: 'COUNT(')),
        );
    }

    public function testSortByNullableColumnUsesOffsetPath(): void
    {
        $sortingData = new SortingData([new SortingColumnData('article.publishedAt')]);

        $firstPageQuery = $this->createProxyQuery();
        $firstPageQuery->sort($sortingData);
        $firstPage = $firstPageQuery->getResult();

        $secondPageQuery = $this->createProxyQuery(page: 2);
        $secondPageQuery->sort($sortingData);
        $secondPage = $secondPageQuery->getResult();

        $this->assertSame([3, 1], $this->getArticleIds($firstPage));
        $this->assertNull($firstPage->getNextCursor());
        $this->assertSame(7, $firstPage->getTotalItemCount());
        $this->assertSame([6, 4], $this->getArticleIds($secondPage));
    }

    public function testSortByUniqueColumnAppendsNoKeysetColumns(): void
    {
        $proxyQuery = $this->createProxyQuery();
        $proxyQuery->sort(new SortingData([new SortingColumnData('article.id', 'desc')]));

        $this->logger->cleanLogs();
        $firstPage = $proxyQuery->getResult();

        $executedSql = array_map(
            static fn (array $log): string => (string) ($log[2]['sql'] ?? ''),
            $this->logger->cleanLogs(),
        );

        $this->assertSame([7, 6], $this->getArticleIds($firstPage));
        $this->assertSame(
            'SELECT a0_.id AS id_0, a0_.createdAt AS createdAt_1, a0_.publishedAt AS publishedAt_2 FROM Article a0_ ORDER BY a0_.id DESC LIMIT 3',
            $executedSql[0],
        );
    }

    public function testExportAllReturnsEveryRowOnceInBatches(): void
    {
        $proxyQuery = $this->createProxyQuery(perPage: null);
        $proxyQuery->setBatchSize(3);

        $resultSet = $proxyQuery->getResult();

        $this->assertSame([2, 3, 5, 4, 7, 1, 6], $this->getArticleIds($resultSet));
        $this->assertNull($resultSet->getTotalItemCount());
    }

    public function testArrayHydrationUsesOffsetPath(): void
    {
        $proxyQuery = $this->createProxyQuery(keyset: true);
        $proxyQuery->setHydrationMode(AbstractQuery::HYDRATE_ARRAY);

        $resultSet = $proxyQuery->getResult();
        $articleIds = array_map(
            static fn (array $article): mixed => $article['id'],
            iterator_to_array($resultSet->getIterator(), preserve_keys: false),
        );

        $this->assertSame([1, 2], $articleIds);
        $this->assertNull($resultSet->getNextCursor());
        $this->assertSame(7, $resultSet->getTotalItemCount());
    }

    /**
     * @param bool|list<string> $keyset
     */
    private function createProxyQuery(
        int $page = 1,
        ?int $perPage = 2,
        ?string $cursor = null,
        bool|array $keyset = self::CREATED_AT_KEYSET,
        bool $withoutCount = false,
    ): DoctrineOrmProxyQuery {
        $paginationData = new PaginationData($page, $perPage);
        $paginationData->setCursor($cursor);
        $paginationData->setKeyset($keyset);
        $paginationData->setWithoutCount($withoutCount);

        $proxyQuery = new DoctrineOrmProxyQuery(
            $this->entityManager->createQueryBuilder()->select('article')->from(Article::class, 'article'),
        );

        $proxyQuery->paginate($paginationData);

        return $proxyQuery;
    }

    /**
     * @param list<string> $keyset
     */
    private function createCarProxyQuery(int $page, ?string $cursor, array $keyset): DoctrineOrmProxyQuery
    {
        $paginationData = new PaginationData($page, 2);
        $paginationData->setCursor($cursor);
        $paginationData->setKeyset($keyset);

        $proxyQuery = new DoctrineOrmProxyQuery(
            $this->entityManager->createQueryBuilder()->select('car')->from(Car::class, 'car'),
        );

        $proxyQuery->paginate($paginationData);

        return $proxyQuery;
    }

    private function persistCars(): void
    {
        (new SchemaTool($this->entityManager))->createSchema([$this->entityManager->getClassMetadata(Car::class)]);

        $this->entityManager->persist(new Car('Octavia', 2021));
        $this->entityManager->persist(new Car('Fabia', 2022));
        $this->entityManager->persist(new Car('Fabia', 2020));
        $this->entityManager->persist(new Car('Octavia', 2020));
        $this->entityManager->persist(new Car('Fabia', 2021));
        $this->entityManager->flush();
    }

    /**
     * @return list<int>
     */
    private function getArticleIds(ResultSetInterface $resultSet): array
    {
        return array_map(
            static fn (Article $article): int => $article->getId(),
            iterator_to_array($resultSet->getIterator(), preserve_keys: false),
        );
    }

    private function persistArticle(int $id, int $createdAtDay, ?int $publishedAtDay = null): void
    {
        $publishedAt = null === $publishedAtDay ? null : new \DateTimeImmutable('2026-01-01 +'.$publishedAtDay.' days');

        $this->entityManager->persist(
            new Article($id, new \DateTimeImmutable('2026-01-01 +'.$createdAtDay.' days'), $publishedAt),
        );
    }
}
