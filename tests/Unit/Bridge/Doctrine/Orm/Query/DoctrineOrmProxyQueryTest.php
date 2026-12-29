<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Query;

use Doctrine\Deprecations\PHPUnit\VerifyDeprecations;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\Query;
use Doctrine\ORM\Query\Expr\OrderBy;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\OffsetPaginator;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Paginator\PaginatorFactory;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Paginator\PaginatorFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\AliasResolver;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\AliasResolverInterface;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmProxyQuery;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmResultSetFactory;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmResultSetFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Exception\InvalidArgumentException;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingColumnData;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;
use Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\Entity\Product;
use Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\TestEntityManagerFactory;
use PHPUnit\Framework\TestCase;

class DoctrineOrmProxyQueryTest extends TestCase
{
    use VerifyDeprecations;

    private const STRING_SORT_DIRECTION_DEPRECATION = 'https://github.com/doctrine/orm/issues/11313';

    public function testMagicCallMethod()
    {
        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects($this->once())->method('getDQL');

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder);
        $proxyQuery->getDQL();
    }

    public function testCloning()
    {
        $queryBuilder = $this->createStub(QueryBuilder::class);

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder);

        $this->assertNotSame($proxyQuery->getQuery(), (clone $proxyQuery)->getQueryBuilder());
    }

    public function testSort()
    {
        $queryBuilder = TestEntityManagerFactory::create()
            ->createQueryBuilder()
            ->from(Product::class, 'product')
            ->leftJoin('product.category', 'category')
            ->orderBy('product.id', \SortDirection::Ascending)
        ;

        $this->expectNoDeprecationWithIdentifier(self::STRING_SORT_DIRECTION_DEPRECATION);

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder);
        $proxyQuery->sort(new SortingData([
            new SortingColumnData('product.name', 'ASC'),
            new SortingColumnData('category?.name', 'DESC'),
        ]));

        /** @var list<OrderBy> $orderBy */
        $orderBy = $queryBuilder->getDQLPart('orderBy');

        $this->assertCount(2, $orderBy);
        $this->assertEquals(['product.name ASC'], $orderBy[0]->getParts());
        $this->assertEquals(['category.name DESC'], $orderBy[1]->getParts());
    }

    public function testPaginate()
    {
        $queryBuilder = TestEntityManagerFactory::create()
            ->createQueryBuilder()
            ->from(Product::class, 'product')
        ;

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder);
        $proxyQuery->paginate(new PaginationData(1, 25));

        $this->assertSame(0, $queryBuilder->getFirstResult());
        $this->assertSame(25, $queryBuilder->getMaxResults());
    }

    public function testPagesOrderEqualRowsByTheIdentifier()
    {
        $queryBuilder = TestEntityManagerFactory::create()
            ->createQueryBuilder()
            ->select('product')
            ->from(Product::class, 'product')
        ;

        $paginatedQueryBuilder = null;

        $paginatorFactory = $this->createStub(PaginatorFactoryInterface::class);
        $paginatorFactory
            ->method('create')
            ->willReturnCallback(function (QueryBuilder $queryBuilder) use (&$paginatedQueryBuilder): OffsetPaginator {
                $paginatedQueryBuilder = $queryBuilder;

                return $this->createStub(OffsetPaginator::class);
            })
        ;

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder);
        $proxyQuery->setPaginatorFactory($paginatorFactory);
        $proxyQuery->setResultSetFactory($this->createStub(DoctrineOrmResultSetFactoryInterface::class));
        $proxyQuery->sort(new SortingData([new SortingColumnData('product.name', 'DESC')]));
        $proxyQuery->paginate(new PaginationData(2, 25));
        $proxyQuery->getResult();

        $this->assertInstanceOf(QueryBuilder::class, $paginatedQueryBuilder);
        $this->assertStringEndsWith('ORDER BY product.name DESC, product.id DESC', $paginatedQueryBuilder->getDQL());
        $this->assertStringEndsWith('ORDER BY product.name DESC', $queryBuilder->getDQL());
    }

    public function testGetResult()
    {
        $query = $this->createStub(Query::class);

        $queryBuilder = $this->createStub(QueryBuilder::class);
        $queryBuilder->method('getQuery')->willReturn($query);

        $paginator = $this->createStub(OffsetPaginator::class);

        $paginationFactory = $this->createMock(PaginatorFactoryInterface::class);
        $paginationFactory
            ->expects($this->once())
            ->method('create')
            ->with($queryBuilder, $query, ['foo' => 'bar'])
            ->willReturn($paginator)
        ;

        $resultSetFactory = $this->createMock(DoctrineOrmResultSetFactoryInterface::class);
        $resultSetFactory
            ->expects($this->once())
            ->method('create')
            ->with($paginator, $query, 5000)
        ;

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder, ['foo' => 'bar']);
        $proxyQuery->setResultSetFactory($resultSetFactory);
        $proxyQuery->setPaginatorFactory($paginationFactory);
        $proxyQuery->getResult();
    }

    public function testGetQueryBuilder()
    {
        $queryBuilder = $this->createStub(QueryBuilder::class);

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder);

        $this->assertSame($queryBuilder, $proxyQuery->getQueryBuilder());
    }

    public function testGetUniqueParameterId()
    {
        $queryBuilder = $this->createStub(QueryBuilder::class);

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder);

        $this->assertSame(0, $proxyQuery->getUniqueParameterId());
        $this->assertSame(1, $proxyQuery->getUniqueParameterId());
        $this->assertSame(2, $proxyQuery->getUniqueParameterId());
    }

    public function testGetHints()
    {
        $queryBuilder = $this->createStub(QueryBuilder::class);

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder, ['foo' => 'bar']);

        $this->assertEquals(['foo' => 'bar'], $proxyQuery->getHints());
    }

    public function testSetHint()
    {
        $queryBuilder = $this->createStub(QueryBuilder::class);

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder);
        $proxyQuery->setHint('foo', 'bar');

        $this->assertEquals(['foo' => 'bar'], $proxyQuery->getHints());
    }

    public function testGetDefaultHydrationMode()
    {
        $query = $this->createMock(Query::class);
        $query->expects($this->once())->method('setHydrationMode')->with(AbstractQuery::HYDRATE_OBJECT);

        $queryBuilder = $this->createStub(QueryBuilder::class);
        $queryBuilder->method('getQuery')->willReturn($query);

        $paginatorFactory = $this->createStub(PaginatorFactoryInterface::class);
        $paginatorFactory->method('create')->willReturn($this->createStub(OffsetPaginator::class));

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder);
        $proxyQuery->setPaginatorFactory($paginatorFactory);

        $this->assertEquals(AbstractQuery::HYDRATE_OBJECT, $proxyQuery->getHydrationMode());

        $proxyQuery->getResult();
    }

    public function testSetHydrationMode()
    {
        $query = $this->createMock(Query::class);
        $query->expects($this->once())->method('setHydrationMode')->with(AbstractQuery::HYDRATE_ARRAY);

        $queryBuilder = $this->createStub(QueryBuilder::class);
        $queryBuilder->method('getQuery')->willReturn($query);

        $paginatorFactory = $this->createStub(PaginatorFactoryInterface::class);
        $paginatorFactory->method('create')->willReturn($this->createStub(OffsetPaginator::class));

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder);
        $proxyQuery->setPaginatorFactory($paginatorFactory);
        $proxyQuery->setHydrationMode(AbstractQuery::HYDRATE_ARRAY);

        $this->assertEquals(AbstractQuery::HYDRATE_ARRAY, $proxyQuery->getHydrationMode());

        $proxyQuery->getResult();
    }

    public function testGetDefaultBatchSize()
    {
        $queryBuilder = $this->createStub(QueryBuilder::class);

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder);

        $this->assertSame(5000, $proxyQuery->getBatchSize());
    }

    public function testSetBatchSizeZero()
    {
        $queryBuilder = $this->createStub(QueryBuilder::class);

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder);

        $this->expectExceptionObject(new InvalidArgumentException('The batch size must be positive.'));

        $proxyQuery->setBatchSize(0);
    }

    public function testSetBatchSizeNegative()
    {
        $queryBuilder = $this->createStub(QueryBuilder::class);

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder);

        $this->expectExceptionObject(new InvalidArgumentException('The batch size must be positive.'));

        $proxyQuery->setBatchSize(-1);
    }

    public function testSetBatchSize()
    {
        $queryBuilder = $this->createStub(QueryBuilder::class);

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder);
        $proxyQuery->setBatchSize(25);

        $this->assertSame(25, $proxyQuery->getBatchSize());
    }

    public function testGetDefaultPaginatorFactory()
    {
        $queryBuilder = $this->createStub(QueryBuilder::class);

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder);

        $this->assertInstanceOf(PaginatorFactory::class, $proxyQuery->getPaginatorFactory());
    }

    public function testSetPaginatorFactory()
    {
        $queryBuilder = $this->createStub(QueryBuilder::class);
        $aliasResolver = $this->createStub(PaginatorFactoryInterface::class);

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder);
        $proxyQuery->setPaginatorFactory($aliasResolver);

        $this->assertEquals($aliasResolver, $proxyQuery->getPaginatorFactory());
    }

    public function testGetDefaultAliasResolver()
    {
        $queryBuilder = $this->createStub(QueryBuilder::class);

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder);

        $this->assertInstanceOf(AliasResolver::class, $proxyQuery->getAliasResolver());
    }

    public function testSetAliasResolver()
    {
        $queryBuilder = $this->createStub(QueryBuilder::class);
        $aliasResolver = $this->createStub(AliasResolverInterface::class);

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder);
        $proxyQuery->setAliasResolver($aliasResolver);

        $this->assertEquals($aliasResolver, $proxyQuery->getAliasResolver());
    }

    public function testGetDefaultResultSetFactory()
    {
        $queryBuilder = $this->createStub(QueryBuilder::class);

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder);

        $this->assertInstanceOf(DoctrineOrmResultSetFactory::class, $proxyQuery->getResultSetFactory());
    }

    public function testSetResultSetFactory()
    {
        $queryBuilder = $this->createStub(QueryBuilder::class);
        $resultSetFactory = $this->createStub(DoctrineOrmResultSetFactoryInterface::class);

        $proxyQuery = new DoctrineOrmProxyQuery($queryBuilder);
        $proxyQuery->setResultSetFactory($resultSetFactory);

        $this->assertEquals($resultSetFactory, $proxyQuery->getResultSetFactory());
    }
}
