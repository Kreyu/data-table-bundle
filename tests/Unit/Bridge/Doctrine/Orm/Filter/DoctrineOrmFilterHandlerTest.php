<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Filter;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Query\Parameter;
use Doctrine\ORM\QueryBuilder;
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
use Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\Entity\Product;
use Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\Query\NotSupportedProxyQuery;
use Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\TestEntityManagerFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class DoctrineOrmFilterHandlerTest extends TestCase
{
    private MockObject&FilterInterface $filter;
    private MockObject&DoctrineOrmProxyQueryInterface $query;
    private MockObject&FilterData $data;
    private MockObject&EventDispatcherInterface $eventDispatcher;

    protected function setUp(): void
    {
        $filter = $this->createFilterMock();
        $filterConfig = $this->createFilterConfigMock();
        $eventDispatcher = $this->createEventDispatcherMock();

        $filter->method('getConfig')->willReturn($filterConfig);
        $filterConfig->method('getEventDispatcher')->willReturn($eventDispatcher);

        $this->filter = $filter;
        $this->eventDispatcher = $eventDispatcher;
        $this->query = $this->createDoctrineOrmProxyQueryMock();
        $this->data = $this->createFilterDataMock();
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
        $this->eventDispatcher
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
        $registry = new FilterRegistry(
            types: TypeRegistryArguments::createTypes([
                new FilterType(),
                new DoctrineOrmFilterType(),
                new DateFilterType(),
                new DateRangeFilterType(),
            ]),
            typeExtensions: [],
            resolvedTypeFactory: new ResolvedFilterTypeFactory(),
        );

        $filterFactory = new FilterFactory($registry);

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

    private function createHandler(mixed $expression = null, array $parameters = []): DoctrineOrmFilterHandler
    {
        $expressionFactory = $this->createMock(ExpressionFactoryInterface::class);
        $expressionFactory->method('create')->willReturn($expression);

        $parameterFactory = $this->createMock(ParameterFactoryInterface::class);
        $parameterFactory->method('create')->willReturn($parameters);

        return new DoctrineOrmFilterHandler($expressionFactory, $parameterFactory);
    }

    private function createFilterMock(): MockObject&FilterInterface
    {
        return $this->createMock(FilterInterface::class);
    }

    private function createFilterConfigMock(): FilterConfigInterface&MockObject
    {
        $filterConfig = $this->createMock(FilterConfigInterface::class);
        $filterConfig->method('getSupportedOperators')->willReturn([Operator::Equals]);

        return $filterConfig;
    }

    private function createFilterDataMock(): FilterData&MockObject
    {
        $filterData = $this->createMock(FilterData::class);
        $filterData->method('getOperator')->willReturn(Operator::Equals);

        return $filterData;
    }

    private function createDoctrineOrmProxyQueryMock(): MockObject&DoctrineOrmProxyQueryInterface
    {
        return $this->createMock(DoctrineOrmProxyQueryInterface::class);
    }

    private function createQueryBuilderMock(): MockObject&QueryBuilder
    {
        return $this->createMock(QueryBuilder::class);
    }

    private function createEventDispatcherMock(): MockObject&EventDispatcherInterface
    {
        $eventDispatcher = $this->createMock(EventDispatcherInterface::class);
        $eventDispatcher->method('hasListeners')->willReturn(true);

        return $eventDispatcher;
    }
}
