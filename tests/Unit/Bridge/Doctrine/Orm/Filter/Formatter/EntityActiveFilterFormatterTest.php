<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Filter\Formatter;

use Doctrine\Common\Collections\ArrayCollection;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Formatter\EntityActiveFilterFormatter;
use Kreyu\Bundle\DataTableBundle\Filter\FilterConfigInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;
use Kreyu\Bundle\DataTableBundle\Filter\Operator;
use PHPUnit\Framework\TestCase;

class EntityActiveFilterFormatterTest extends TestCase
{
    public function testItCastsFilterDataValueToString()
    {
        $this->assertSame('123', $this->format(123));
    }

    public function testItUsesChoiceLabelOptionAsPropertyPath()
    {
        $this->assertSame('bar', $this->format(['foo' => 'bar'], ['choice_label' => '[foo]']));
    }

    public function testItUsesChoiceLabelOptionCallable()
    {
        $this->assertSame('bar', $this->format('foo', ['choice_label' => static fn () => 'bar']));
    }

    public function testItJoinsLabelsOfMultipleSelectedEntities()
    {
        $entities = new ArrayCollection([['name' => 'Laptops'], ['name' => 'Phones']]);

        $this->assertSame('Laptops, Phones', $this->format($entities, ['choice_label' => '[name]'], Operator::In));
    }

    /**
     * @param array<string, mixed> $filterOptions
     */
    private function format(mixed $value, array $filterOptions = [], ?Operator $operator = null): mixed
    {
        $formatter = new EntityActiveFilterFormatter();
        $data = new FilterData($value, $operator);

        $filter = $this->createMock(FilterInterface::class);
        $filterConfig = $this->createMock(FilterConfigInterface::class);

        $filterConfig
            ->method('getOption')
            ->willReturnCallback(static fn (string $name) => $filterOptions[$name] ?? null)
        ;

        $filter->method('getConfig')->willReturn($filterConfig);

        return $formatter($data, $filter);
    }
}
