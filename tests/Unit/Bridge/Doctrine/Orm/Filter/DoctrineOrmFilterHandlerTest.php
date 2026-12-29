<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Filter;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\DBAL\Types\Types;
use Doctrine\Deprecations\PHPUnit\VerifyDeprecations;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\Parameter;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\SchemaTool;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Event\DoctrineOrmFilterEvent;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Event\DoctrineOrmFilterEvents;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Event\PreApplyExpressionEvent;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Event\PreSetParametersEvent;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\DoctrineOrmFilterHandler;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ExpressionFactory\ExpressionFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ParameterFactory\ParameterFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\DateFilterType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\DateRangeFilterType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\DoctrineOrmFilterType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\EntityFilterType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmProxyQuery;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmProxyQueryInterface;
use Kreyu\Bundle\DataTableBundle\Exception\UnexpectedTypeException;
use Kreyu\Bundle\DataTableBundle\Filter\FilterConfigInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\FilterFactory;
use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterRegistry;
use Kreyu\Bundle\DataTableBundle\Filter\Operator;
use Kreyu\Bundle\DataTableBundle\Filter\Type\FilterType;
use Kreyu\Bundle\DataTableBundle\Filter\Type\ResolvedFilterTypeFactory;
use Kreyu\Bundle\DataTableBundle\Test\TypeRegistryArguments;
use Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\Entity\Author;
use Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\Entity\Book;
use Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\Entity\Category;
use Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\Entity\Product;
use Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\Query\NotSupportedProxyQuery;
use Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\TestEntityManagerFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Uid\Ulid;

class DoctrineOrmFilterHandlerTest extends TestCase
{
    use VerifyDeprecations;

    private const LEGACY_PROXY_DEPRECATION = 'https://github.com/doctrine/orm/pull/12005';

    private Stub&FilterInterface $filter;
    private Stub&DoctrineOrmProxyQueryInterface $query;
    private Stub&FilterData $data;

    protected function setUp(): void
    {
        $this->filter = $this->createFilterStub($this->createStub(EventDispatcherInterface::class));
        $this->query = $this->createStub(DoctrineOrmProxyQueryInterface::class);
        $this->data = $this->createFilterDataStub();
    }

    public function testItThrowsExceptionWithNotSupportedProxyQueryClass(): void
    {
        $query = new NotSupportedProxyQuery();

        $this->expectExceptionObject(new UnexpectedTypeException($query, DoctrineOrmProxyQueryInterface::class));

        $this->createHandler()->handle($query, $this->data, $this->filter);
    }

    public function testItAppliesExpression(): void
    {
        ($queryBuilder = $this->createQueryBuilderMock())
            ->expects($this->once())
            ->method('andWhere')
            ->willReturnCallback(function (mixed $expression) use (&$queryBuilder) {
                $this->assertEquals('expression', $expression);

                return $queryBuilder;
            })
        ;

        $this->query->method('getQueryBuilder')->willReturn($queryBuilder);

        $this->createHandler(expression: 'expression')->handle($this->query, $this->data, $this->filter);
    }

    public function testItSetsParameterWithoutTypeSpecified(): void
    {
        ($queryBuilder = $this->createQueryBuilderMock())
            ->expects($this->once())
            ->method('setParameter')
            ->willReturnCallback(function ($name, $value, $type) use (&$queryBuilder) {
                $this->assertEquals('foo', $name);
                $this->assertEquals('bar', $value);
                $this->assertNull($type);

                return $queryBuilder;
            })
        ;

        $this->query->method('getQueryBuilder')->willReturn($queryBuilder);

        $this->createHandler(parameters: [new Parameter('foo', 'bar')])->handle(
            $this->query,
            $this->data,
            $this->filter,
        );
    }

    public function testItSetsParameterWithTypeSpecified(): void
    {
        ($queryBuilder = $this->createQueryBuilderMock())
            ->expects($this->once())
            ->method('setParameter')
            ->willReturnCallback(function ($name, $value, $type) use (&$queryBuilder) {
                $this->assertEquals('foo', $name);
                $this->assertEquals('bar', $value);
                $this->assertEquals('date_immutable', $type);

                return $queryBuilder;
            })
        ;

        $this->query->method('getQueryBuilder')->willReturn($queryBuilder);

        $this->createHandler(parameters: [new Parameter('foo', 'bar', 'date_immutable')])->handle(
            $this->query,
            $this->data,
            $this->filter,
        );
    }

    public function testItDispatchesEvents(): void
    {
        $eventDispatcher = $this->createMock(EventDispatcherInterface::class);
        $eventDispatcher->method('hasListeners')->willReturn(true);

        $this->filter = $this->createFilterStub($eventDispatcher);

        $eventDispatcher
            ->expects($matcher = $this->exactly(2))
            ->method('dispatch')
            ->willReturnCallback(function (DoctrineOrmFilterEvent $event, string $eventName) use ($matcher) {
                $this->assertInstanceOf(
                    match ($matcher->numberOfInvocations()) {
                        1 => PreSetParametersEvent::class,
                        2 => PreApplyExpressionEvent::class,
                        default => $this->fail('Unexpected dispatch.'),
                    },
                    $event,
                );

                $this->assertEquals(
                    match ($matcher->numberOfInvocations()) {
                        1 => DoctrineOrmFilterEvents::PRE_SET_PARAMETERS,
                        2 => DoctrineOrmFilterEvents::PRE_APPLY_EXPRESSION,
                        default => $this->fail('Unexpected dispatch.'),
                    },
                    $eventName,
                );

                $this->assertEquals($this->query, $event->getQuery());
                $this->assertEquals($this->data, $event->getData());
                $this->assertEquals($this->filter, $event->getFilter());

                return $event;
            })
        ;

        $this->createHandler()->handle($this->query, $this->data, $this->filter);
    }

    public function testDateFiltersBindDatesWithoutTime(): void
    {
        $filterFactory = $this->createFilterFactory();

        $queryBuilder = TestEntityManagerFactory::create()
            ->createQueryBuilder()
            ->from(Product::class, 'product')
        ;

        $query = new DoctrineOrmProxyQuery($queryBuilder);

        $filterFactory
            ->createNamed('releasedOn', DateFilterType::class)
            ->handle($query, new FilterData(new \DateTimeImmutable('2025-03-05'), Operator::Equals))
        ;

        $filterFactory
            ->createNamed('createdOn', DateRangeFilterType::class)
            ->handle($query, new FilterData([
                'from' => new \DateTime('2025-03-01'),
                'to' => new \DateTime('2025-03-05'),
            ]))
        ;

        $this->assertSame(Types::DATE_IMMUTABLE, $queryBuilder->getParameter('releasedOn_0')?->getType());
        $this->assertSame(Types::DATE_IMMUTABLE, $queryBuilder->getParameter('createdOn_1_from')?->getType());
        $this->assertFalse($queryBuilder->getParameter('createdOn_1_to')?->typeWasSpecified());
    }

    public function testEntityFiltersMatchUlidAndIntegerIdentifiers(): void
    {
        $entityManager = TestEntityManagerFactory::create();

        $this->expectNoDeprecationWithIdentifier(self::LEGACY_PROXY_DEPRECATION);

        (new SchemaTool($entityManager))->createSchema([
            $entityManager->getClassMetadata(Author::class),
            $entityManager->getClassMetadata(Book::class),
            $entityManager->getClassMetadata(Category::class),
            $entityManager->getClassMetadata(Product::class),
        ]);

        $tolkien = new Author(new Ulid());
        $herbert = new Author(new Ulid());
        $stationery = new Category(1, 'Stationery');
        $games = new Category(2, 'Games');

        $entities = [
            $tolkien,
            $herbert,
            $stationery,
            $games,
            new Book(1, 'The Hobbit', $tolkien),
            new Book(2, 'Dune', $herbert),
            new Product(1, 'Notebook', $stationery),
            new Product(2, 'Chess', $games),
        ];

        foreach ($entities as $entity) {
            $entityManager->persist($entity);
        }

        $entityManager->flush();

        $filterBooks = fn (FilterData $data): QueryBuilder => $this->filterBy(
            $entityManager,
            Book::class,
            'author',
            $data,
        );
        $filterProducts = fn (FilterData $data): QueryBuilder => $this->filterBy(
            $entityManager,
            Product::class,
            'category',
            $data,
        );

        $booksByAuthor = $filterBooks(new FilterData($tolkien, Operator::Equals));
        $booksByAuthors = $filterBooks(new FilterData(new ArrayCollection([$herbert]), Operator::In));
        $productsByCategory = $filterProducts(new FilterData($stationery, Operator::Equals));
        $productsByCategories = $filterProducts(new FilterData(new ArrayCollection([$games]), Operator::In));

        $this->assertSame(['The Hobbit'], $booksByAuthor->getQuery()->getSingleColumnResult());
        $this->assertSame(['Dune'], $booksByAuthors->getQuery()->getSingleColumnResult());
        $this->assertSame(['Notebook'], $productsByCategory->getQuery()->getSingleColumnResult());
        $this->assertSame(['Chess'], $productsByCategories->getQuery()->getSingleColumnResult());

        $authorsParameter = $booksByAuthors->getParameters()->first();
        $categoriesParameter = $productsByCategories->getParameters()->first();

        $this->assertInstanceOf(Parameter::class, $authorsParameter);
        $this->assertInstanceOf(Parameter::class, $categoriesParameter);
        $this->assertSame([$herbert->getId()->toBinary()], $authorsParameter->getValue());
        $this->assertFalse($categoriesParameter->typeWasSpecified());

        $entityManager->clear();

        $tolkienReference = $entityManager->getReference(Author::class, $tolkien->getId());
        $booksByAuthorReferences = $filterBooks(new FilterData(new ArrayCollection([$tolkienReference]), Operator::In));

        $this->assertSame(['The Hobbit'], $booksByAuthorReferences->getQuery()->getSingleColumnResult());
    }

    public function testEqualsWithSeveralValuesMatchesAnyOfThem(): void
    {
        $entityManager = TestEntityManagerFactory::create();

        (new SchemaTool($entityManager))->createSchema([
            $entityManager->getClassMetadata(Category::class),
            $entityManager->getClassMetadata(Product::class),
        ]);

        $stationery = new Category(1, 'Stationery');
        $games = new Category(2, 'Games');
        $books = new Category(3, 'Books');

        $entities = [
            $stationery,
            $games,
            $books,
            new Product(1, 'Notebook', $stationery),
            new Product(2, 'Chess', $games),
            new Product(3, 'Dune', $books),
        ];

        foreach ($entities as $entity) {
            $entityManager->persist($entity);
        }

        $entityManager->flush();

        $categories = new ArrayCollection([$stationery, $games]);

        $matchingProducts = $this->filterBy(
            $entityManager,
            Product::class,
            'category',
            new FilterData($categories, Operator::Equals),
        );
        $otherProducts = $this->filterBy(
            $entityManager,
            Product::class,
            'category',
            new FilterData($categories, Operator::NotEquals),
        );

        $this->assertEqualsCanonicalizing(
            ['Notebook', 'Chess'],
            $matchingProducts->getQuery()->getSingleColumnResult(),
        );
        $this->assertSame(['Dune'], $otherProducts->getQuery()->getSingleColumnResult());
    }

    /**
     * @param class-string $entityClass
     */
    private function filterBy(
        EntityManagerInterface $entityManager,
        string $entityClass,
        string $relation,
        FilterData $data,
    ): QueryBuilder {
        $queryBuilder = $entityManager
            ->createQueryBuilder()
            ->select('entity.name')
            ->from($entityClass, 'entity')
        ;

        $this
            ->createFilterFactory()
            ->createNamed($relation, EntityFilterType::class)
            ->handle(new DoctrineOrmProxyQuery($queryBuilder), $data)
        ;

        return $queryBuilder;
    }

    private function createFilterFactory(): FilterFactory
    {
        $registry = new FilterRegistry(
            types: TypeRegistryArguments::createTypes([
                new FilterType(),
                new DoctrineOrmFilterType(),
                new DateFilterType(),
                new DateRangeFilterType(),
                new EntityFilterType(),
            ]),
            typeExtensions: [],
            resolvedTypeFactory: new ResolvedFilterTypeFactory(),
        );

        return new FilterFactory($registry);
    }

    private function createHandler(mixed $expression = null, array $parameters = []): DoctrineOrmFilterHandler
    {
        $expressionFactory = $this->createStub(ExpressionFactoryInterface::class);
        $expressionFactory->method('create')->willReturn($expression);

        $parameterFactory = $this->createStub(ParameterFactoryInterface::class);
        $parameterFactory->method('create')->willReturn($parameters);

        return new DoctrineOrmFilterHandler($expressionFactory, $parameterFactory);
    }

    private function createFilterStub(EventDispatcherInterface $eventDispatcher): Stub&FilterInterface
    {
        $filterConfig = $this->createStub(FilterConfigInterface::class);
        $filterConfig->method('getSupportedOperators')->willReturn([Operator::Equals]);
        $filterConfig->method('getEventDispatcher')->willReturn($eventDispatcher);

        $filter = $this->createStub(FilterInterface::class);
        $filter->method('getConfig')->willReturn($filterConfig);

        return $filter;
    }

    private function createFilterDataStub(): Stub&FilterData
    {
        $filterData = $this->createStub(FilterData::class);
        $filterData->method('getOperator')->willReturn(Operator::Equals);

        return $filterData;
    }

    private function createQueryBuilderMock(): MockObject&QueryBuilder
    {
        return $this->createMock(QueryBuilder::class);
    }
}
