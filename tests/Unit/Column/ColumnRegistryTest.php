<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Column;

use Kreyu\Bundle\DataTableBundle\Column\ColumnRegistry;
use Kreyu\Bundle\DataTableBundle\Column\Type\AbstractColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\ColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\ResolvedColumnTypeFactory;
use Kreyu\Bundle\DataTableBundle\Exception\InvalidArgumentException;
use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Kreyu\Bundle\DataTableBundle\Exception\UnexpectedTypeException;
use Kreyu\Bundle\DataTableBundle\Test\TypeRegistryArguments;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Column\Extension\SimpleColumnTypeBarExtension;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Column\Extension\SimpleColumnTypeFooExtension;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Column\Type\ColumnTypeWithSameParentType;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Column\Type\RecursiveColumnTypeBar;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Column\Type\RecursiveColumnTypeBaz;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Column\Type\RecursiveColumnTypeFoo;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Column\Type\SimpleColumnType;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Column\Type\SimpleSubColumnType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;

class ColumnRegistryTest extends TestCase
{
    public function testGetType()
    {
        $resolvedType = $this->createRegistry()->getType(SimpleColumnType::class);

        $this->assertInstanceOf(SimpleColumnType::class, $resolvedType->getInnerType());
    }

    public function testGetTypeWithNonExistentType()
    {
        $this->expectException(InvalidArgumentException::class);

        $this->createRegistry()->getType(NumberColumnType::class);
    }

    public function testGetTypeWithTypeExtensions()
    {
        $typeExtensions = [
            new SimpleColumnTypeFooExtension(),
            new SimpleColumnTypeBarExtension(),
        ];

        $resolvedType = $this->createRegistry(typeExtensions: $typeExtensions)->getType(SimpleColumnType::class);

        $this->assertSame($typeExtensions, $resolvedType->getTypeExtensions());
    }

    public function testGetTypeWithParent()
    {
        $resolvedType = $this->createRegistry()->getType(SimpleSubColumnType::class);

        $parentType = $resolvedType->getParent();

        $this->assertInstanceOf(SimpleSubColumnType::class, $resolvedType->getInnerType());
        $this->assertNotNull($parentType);
        $this->assertInstanceOf(SimpleColumnType::class, $parentType->getInnerType());
    }

    public function testGetTypeWithParentTypeExtensions()
    {
        $typeExtensions = [
            new SimpleColumnTypeFooExtension(),
            new SimpleColumnTypeBarExtension(),
        ];

        $resolvedType = $this->createRegistry(typeExtensions: $typeExtensions)->getType(SimpleSubColumnType::class);

        $parentType = $resolvedType->getParent();

        $this->assertEmpty($resolvedType->getTypeExtensions());
        $this->assertNotNull($parentType);
        $this->assertSame($typeExtensions, $parentType->getTypeExtensions());
    }

    public function testTypeCannotHaveItselfAsParent()
    {
        $this->expectExceptionObject(new LogicException(
            'Circular reference detected for column type "Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Column\Type\ColumnTypeWithSameParentType" (Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Column\Type\ColumnTypeWithSameParentType > Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Column\Type\ColumnTypeWithSameParentType).',
        ));

        $registry = $this->createRegistry(types: [new ColumnTypeWithSameParentType()]);
        $registry->getType(ColumnTypeWithSameParentType::class);
    }

    public function testRecursiveTypeReferences()
    {
        $this->expectExceptionObject(new LogicException(
            'Circular reference detected for column type "Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Column\Type\RecursiveColumnTypeFoo" (Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Column\Type\RecursiveColumnTypeFoo > Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Column\Type\RecursiveColumnTypeBar > Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Column\Type\RecursiveColumnTypeBaz > Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Column\Type\RecursiveColumnTypeFoo).',
        ));

        $registry = $this->createRegistry(types: [
            new RecursiveColumnTypeFoo(),
            new RecursiveColumnTypeBar(),
            new RecursiveColumnTypeBaz(),
        ]);

        $registry->getType(RecursiveColumnTypeFoo::class);
    }

    public function testHasType()
    {
        $this->assertTrue($this->createRegistry()->hasType(SimpleColumnType::class));
    }

    public function testHasTypeWithNonExistentType()
    {
        $this->assertFalse($this->createRegistry()->hasType(NumberColumnType::class));
    }

    public function testGetTypeWithInvalidType()
    {
        $this->expectException(UnexpectedTypeException::class);

        $registry = new ColumnRegistry(
            types: new ServiceLocator([SimpleColumnType::class => static fn (): object => new \stdClass()]),
            typeExtensions: [],
            resolvedTypeFactory: new ResolvedColumnTypeFactory(),
        );

        $registry->getType(SimpleColumnType::class);
    }

    public function testGetTypeWithInvalidTypeExtension()
    {
        $this->expectException(UnexpectedTypeException::class);

        $registry = new ColumnRegistry(
            types: TypeRegistryArguments::createTypes([new ColumnType(), new SimpleColumnType()]),
            typeExtensions: [SimpleColumnType::class => [new \stdClass()]],
            resolvedTypeFactory: new ResolvedColumnTypeFactory(),
        );

        $registry->getType(SimpleColumnType::class);
    }

    public function testTypeIsNotCreatedUntilRequested()
    {
        $createdTypes = new \ArrayObject();

        $registry = new ColumnRegistry(
            types: new ServiceLocator([
                ColumnType::class => fn (): object => $this->recordCreatedType($createdTypes, new ColumnType()),
                SimpleColumnType::class => fn (): object => $this->recordCreatedType(
                    $createdTypes,
                    new SimpleColumnType(),
                ),
                SimpleSubColumnType::class => fn (): object => $this->recordCreatedType(
                    $createdTypes,
                    new SimpleSubColumnType(),
                ),
            ]),
            typeExtensions: [],
            resolvedTypeFactory: new ResolvedColumnTypeFactory(),
        );

        $this->assertTrue($registry->hasType(SimpleSubColumnType::class));
        $this->assertSame([], $createdTypes->getArrayCopy());

        $registry->getType(SimpleColumnType::class);

        $this->assertSame([SimpleColumnType::class, ColumnType::class], $createdTypes->getArrayCopy());
    }

    public function testDecoratedTypeKeepsItsTypeExtensions()
    {
        $typeExtensions = [
            new SimpleColumnTypeFooExtension(),
            new SimpleColumnTypeBarExtension(),
        ];

        $decoratingType = new class extends AbstractColumnType {};

        $registry = new ColumnRegistry(
            types: new ServiceLocator([
                ColumnType::class => static fn (): object => new ColumnType(),
                SimpleColumnType::class => static fn (): object => $decoratingType,
            ]),
            typeExtensions: TypeRegistryArguments::createTypeExtensions($typeExtensions),
            resolvedTypeFactory: new ResolvedColumnTypeFactory(),
        );

        $resolvedType = $registry->getType(SimpleColumnType::class);

        $this->assertSame($decoratingType, $resolvedType->getInnerType());
        $this->assertSame($typeExtensions, $resolvedType->getTypeExtensions());
    }

    /**
     * @param list<object> $types
     * @param list<object> $typeExtensions
     */
    private function createRegistry(array $types = [], array $typeExtensions = []): ColumnRegistry
    {
        $defaultTypes = [
            new ColumnType(),
            new SimpleColumnType(),
            new SimpleSubColumnType(),
        ];

        return new ColumnRegistry(
            types: TypeRegistryArguments::createTypes($types === [] ? $defaultTypes : $types),
            typeExtensions: TypeRegistryArguments::createTypeExtensions($typeExtensions),
            resolvedTypeFactory: new ResolvedColumnTypeFactory(),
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
