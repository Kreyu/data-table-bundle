<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Filter;

use Kreyu\Bundle\DataTableBundle\Exception\InvalidArgumentException;
use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Kreyu\Bundle\DataTableBundle\Exception\UnexpectedTypeException;
use Kreyu\Bundle\DataTableBundle\Filter\FilterRegistry;
use Kreyu\Bundle\DataTableBundle\Filter\Type\AbstractFilterType;
use Kreyu\Bundle\DataTableBundle\Filter\Type\CallbackFilterType;
use Kreyu\Bundle\DataTableBundle\Filter\Type\FilterType;
use Kreyu\Bundle\DataTableBundle\Filter\Type\ResolvedFilterTypeFactory;
use Kreyu\Bundle\DataTableBundle\Test\TypeRegistryArguments;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Filter\Extension\SimpleFilterTypeBarExtension;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Filter\Extension\SimpleFilterTypeFooExtension;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Filter\Type\FilterTypeWithSameParentType;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Filter\Type\RecursiveFilterTypeBar;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Filter\Type\RecursiveFilterTypeBaz;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Filter\Type\RecursiveFilterTypeFoo;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Filter\Type\SimpleFilterType;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Filter\Type\SimpleSubFilterType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;

class FilterRegistryTest extends TestCase
{
    public function testGetType()
    {
        $resolvedType = $this->createRegistry()->getType(SimpleFilterType::class);

        $this->assertInstanceOf(SimpleFilterType::class, $resolvedType->getInnerType());
    }

    public function testGetTypeWithNonExistentType()
    {
        $this->expectException(InvalidArgumentException::class);

        $this->createRegistry()->getType(CallbackFilterType::class);
    }

    public function testGetTypeWithTypeExtensions()
    {
        $typeExtensions = [
            new SimpleFilterTypeFooExtension(),
            new SimpleFilterTypeBarExtension(),
        ];

        $resolvedType = $this->createRegistry(typeExtensions: $typeExtensions)->getType(SimpleFilterType::class);

        $this->assertSame($typeExtensions, $resolvedType->getTypeExtensions());
    }

    public function testGetTypeWithParent()
    {
        $resolvedType = $this->createRegistry()->getType(SimpleSubFilterType::class);

        $parentType = $resolvedType->getParent();

        $this->assertInstanceOf(SimpleSubFilterType::class, $resolvedType->getInnerType());
        $this->assertNotNull($parentType);
        $this->assertInstanceOf(SimpleFilterType::class, $parentType->getInnerType());
    }

    public function testGetTypeWithParentTypeExtensions()
    {
        $typeExtensions = [
            new SimpleFilterTypeFooExtension(),
            new SimpleFilterTypeBarExtension(),
        ];

        $resolvedType = $this->createRegistry(typeExtensions: $typeExtensions)->getType(SimpleSubFilterType::class);

        $parentType = $resolvedType->getParent();

        $this->assertEmpty($resolvedType->getTypeExtensions());
        $this->assertNotNull($parentType);
        $this->assertSame($typeExtensions, $parentType->getTypeExtensions());
    }

    public function testTypeCannotHaveItselfAsParent()
    {
        $this->expectExceptionObject(new LogicException(
            'Circular reference detected for filter type "Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Filter\Type\FilterTypeWithSameParentType" (Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Filter\Type\FilterTypeWithSameParentType > Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Filter\Type\FilterTypeWithSameParentType).',
        ));

        $registry = $this->createRegistry(types: [new FilterTypeWithSameParentType()]);
        $registry->getType(FilterTypeWithSameParentType::class);
    }

    public function testRecursiveTypeReferences()
    {
        $this->expectExceptionObject(new LogicException(
            'Circular reference detected for filter type "Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Filter\Type\RecursiveFilterTypeFoo" (Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Filter\Type\RecursiveFilterTypeFoo > Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Filter\Type\RecursiveFilterTypeBar > Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Filter\Type\RecursiveFilterTypeBaz > Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Filter\Type\RecursiveFilterTypeFoo).',
        ));

        $registry = $this->createRegistry(types: [
            new RecursiveFilterTypeFoo(),
            new RecursiveFilterTypeBar(),
            new RecursiveFilterTypeBaz(),
        ]);

        $registry->getType(RecursiveFilterTypeFoo::class);
    }

    public function testHasType()
    {
        $this->assertTrue($this->createRegistry()->hasType(SimpleFilterType::class));
    }

    public function testHasTypeWithNonExistentType()
    {
        $this->assertFalse($this->createRegistry()->hasType(CallbackFilterType::class));
    }

    public function testGetTypeWithInvalidType()
    {
        $this->expectException(UnexpectedTypeException::class);

        $registry = new FilterRegistry(
            types: new ServiceLocator([SimpleFilterType::class => static fn (): object => new \stdClass()]),
            typeExtensions: [],
            resolvedTypeFactory: new ResolvedFilterTypeFactory(),
        );

        $registry->getType(SimpleFilterType::class);
    }

    public function testGetTypeWithInvalidTypeExtension()
    {
        $this->expectException(UnexpectedTypeException::class);

        $registry = new FilterRegistry(
            types: TypeRegistryArguments::createTypes([new FilterType(), new SimpleFilterType()]),
            typeExtensions: [SimpleFilterType::class => [new \stdClass()]],
            resolvedTypeFactory: new ResolvedFilterTypeFactory(),
        );

        $registry->getType(SimpleFilterType::class);
    }

    public function testTypeIsNotCreatedUntilRequested()
    {
        $createdTypes = new \ArrayObject();

        $registry = new FilterRegistry(
            types: new ServiceLocator([
                FilterType::class => fn (): object => $this->recordCreatedType($createdTypes, new FilterType()),
                SimpleFilterType::class => fn (): object => $this->recordCreatedType(
                    $createdTypes,
                    new SimpleFilterType(),
                ),
                SimpleSubFilterType::class => fn (): object => $this->recordCreatedType(
                    $createdTypes,
                    new SimpleSubFilterType(),
                ),
            ]),
            typeExtensions: [],
            resolvedTypeFactory: new ResolvedFilterTypeFactory(),
        );

        $this->assertTrue($registry->hasType(SimpleSubFilterType::class));
        $this->assertSame([], $createdTypes->getArrayCopy());

        $registry->getType(SimpleFilterType::class);

        $this->assertSame([SimpleFilterType::class, FilterType::class], $createdTypes->getArrayCopy());
    }

    public function testDecoratedTypeKeepsItsTypeExtensions()
    {
        $typeExtensions = [
            new SimpleFilterTypeFooExtension(),
            new SimpleFilterTypeBarExtension(),
        ];

        $decoratingType = new class extends AbstractFilterType {};

        $registry = new FilterRegistry(
            types: new ServiceLocator([
                FilterType::class => static fn (): object => new FilterType(),
                SimpleFilterType::class => static fn (): object => $decoratingType,
            ]),
            typeExtensions: TypeRegistryArguments::createTypeExtensions($typeExtensions),
            resolvedTypeFactory: new ResolvedFilterTypeFactory(),
        );

        $resolvedType = $registry->getType(SimpleFilterType::class);

        $this->assertSame($decoratingType, $resolvedType->getInnerType());
        $this->assertSame($typeExtensions, $resolvedType->getTypeExtensions());
    }

    /**
     * @param list<object> $types
     * @param list<object> $typeExtensions
     */
    private function createRegistry(array $types = [], array $typeExtensions = []): FilterRegistry
    {
        $defaultTypes = [
            new FilterType(),
            new SimpleFilterType(),
            new SimpleSubFilterType(),
        ];

        return new FilterRegistry(
            types: TypeRegistryArguments::createTypes($types === [] ? $defaultTypes : $types),
            typeExtensions: TypeRegistryArguments::createTypeExtensions($typeExtensions),
            resolvedTypeFactory: new ResolvedFilterTypeFactory(),
        );
    }

    /**
     * @param \ArrayObject<int, class-string> $createdTypes
     */
    private function recordCreatedType(\ArrayObject $createdTypes, object $type): object
    {
        $createdTypes[] = $type::class;

        return $type;
    }
}
