<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Filter;

use Doctrine\Common\Collections\ArrayCollection;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Filter\Event\FilterEvent;
use Kreyu\Bundle\DataTableBundle\Filter\Event\FilterEvents;
use Kreyu\Bundle\DataTableBundle\Filter\Event\PostHandleEvent;
use Kreyu\Bundle\DataTableBundle\Filter\Event\PreHandleEvent;
use Kreyu\Bundle\DataTableBundle\Filter\Filter;
use Kreyu\Bundle\DataTableBundle\Filter\FilterConfigInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterView;
use Kreyu\Bundle\DataTableBundle\Filter\Operator;
use Kreyu\Bundle\DataTableBundle\Filter\Type\ResolvedFilterTypeInterface;
use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class FilterTest extends TestCase
{
    private Stub&FilterConfigInterface $filterConfig;

    public function setUp(): void
    {
        $this->filterConfig = $this->createStub(FilterConfigInterface::class);
    }

    public function testFormNameStripsDotsFromFilterName(): void
    {
        $this->filterConfig->method('getName')->willReturn('foo.bar');

        $this->assertSame('foo:bar', $this->createFilter()->getFormName());
    }

    public function testQueryPathDefaultsToFilterName()
    {
        $this->filterConfig->method('getName')->willReturn('foo');

        $this->assertSame('foo', $this->createFilter()->getQueryPath());
    }

    public function testHandleDispatchesEvents(): void
    {
        $eventDispatcher = $this->createMock(EventDispatcherInterface::class);
        $eventDispatcher->method('hasListeners')->willReturn(true);

        $this->filterConfig->method('getEventDispatcher')->willReturn($eventDispatcher);

        $filter = $this->createFilter();

        $query = $this->createStub(ProxyQueryInterface::class);
        $data = $this->createStub(FilterData::class);

        $eventDispatcher
            ->expects($matcher = $this->exactly(2))
            ->method('dispatch')
            ->willReturnCallback(function (FilterEvent $event, string $eventName) use (
                $matcher,
                $filter,
                $query,
                $data,
            ) {
                $this->assertInstanceOf(
                    match ($matcher->numberOfInvocations()) {
                        1 => PreHandleEvent::class,
                        2 => PostHandleEvent::class,
                        default => $this->fail('Unexpected event dispatch.'),
                    },
                    $event,
                );

                $this->assertEquals(
                    match ($matcher->numberOfInvocations()) {
                        1 => FilterEvents::PRE_HANDLE,
                        2 => FilterEvents::POST_HANDLE,
                        default => $this->fail('Unexpected event dispatch.'),
                    },
                    $eventName,
                );

                $this->assertEquals($query, $event->getQuery());
                $this->assertEquals($data, $event->getData());
                $this->assertEquals($filter, $event->getFilter());

                return $event;
            })
        ;

        $filter->handle($query, $data);
    }

    public function testEmptyEntitySelectionIsNotAFilterValue(): void
    {
        $data = new FilterData(new ArrayCollection(), Operator::In);

        $this->assertFalse($data->hasValue());
    }

    public function testCreateViewCallsResolvedFilterTypeMethods()
    {
        $filter = $this->createFilter();

        $data = $this->createStub(FilterData::class);
        $parent = $this->createStub(DataTableView::class);
        $view = $this->createStub(FilterView::class);
        $resolvedFilterType = $this->createMock(ResolvedFilterTypeInterface::class);

        $this->filterConfig->method('getType')->willReturn($resolvedFilterType);
        $this->filterConfig->method('getOptions')->willReturn($options = ['foo' => 'bar']);

        $resolvedFilterType
            ->expects($this->once())
            ->method('createView')
            ->willReturnCallback(function ($passedFilter, $passedData, $passedParent) use (
                $filter,
                $data,
                $parent,
                $view,
            ) {
                $this->assertEquals($filter, $passedFilter);
                $this->assertEquals($data, $passedData);
                $this->assertEquals($parent, $passedParent);

                return $view;
            })
        ;

        $resolvedFilterType
            ->expects($this->once())
            ->method('buildView')
            ->willReturnCallback(function ($passedView, $passedFilter, $passedData, $passedOptions) use (
                $view,
                $filter,
                $data,
                $options,
            ) {
                $this->assertEquals($view, $passedView);
                $this->assertEquals($filter, $passedFilter);
                $this->assertEquals($data, $passedData);
                $this->assertEquals($options, $passedOptions);
            })
        ;

        $this->assertEquals($view, $filter->createView($data, $parent));
    }

    private function createFilter(): FilterInterface
    {
        return new Filter($this->filterConfig);
    }
}
