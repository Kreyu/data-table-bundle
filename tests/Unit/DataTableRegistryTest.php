<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit;

use Kreyu\Bundle\DataTableBundle\DataTableRegistry;
use Kreyu\Bundle\DataTableBundle\Exception\InvalidArgumentException;
use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Kreyu\Bundle\DataTableBundle\Exception\UnexpectedTypeException;
use Kreyu\Bundle\DataTableBundle\Test\TypeRegistryArguments;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\DataTable\Extension\SimpleDataTableTypeBarExtension;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\DataTable\Extension\SimpleDataTableTypeBazExtension;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\DataTable\Query\BarProxyQueryFactory;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\DataTable\Query\FooProxyQueryFactory;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\DataTable\Type\ConfigurableDataTableType;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\DataTable\Type\DataTableTypeWithSameParentType;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\DataTable\Type\RecursiveDataTableTypeBar;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\DataTable\Type\RecursiveDataTableTypeBaz;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\DataTable\Type\RecursiveDataTableTypeFoo;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\DataTable\Type\SimpleDataTableType;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\DataTable\Type\SimpleSubDataTableType;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Kreyu\Bundle\DataTableBundle\Type\DataTableType;
use Kreyu\Bundle\DataTableBundle\Type\ResolvedDataTableTypeFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;

class DataTableRegistryTest extends TestCase
{
    public function testGetType()
    {
        $resolvedType = $this->createRegistry()->getType(SimpleDataTableType::class);

        $this->assertInstanceOf(SimpleDataTableType::class, $resolvedType->getInnerType());
    }

    public function testGetTypeWithNonExistentType()
    {
        $this->expectException(InvalidArgumentException::class);

        $this->createRegistry()->getType(ConfigurableDataTableType::class);
    }

    public function testGetTypeWithTypeExtensions()
    {
        $typeExtensions = [
            new SimpleDataTableTypeBarExtension(),
            new SimpleDataTableTypeBazExtension(),
        ];

        $resolvedType = $this->createRegistry(typeExtensions: $typeExtensions)->getType(SimpleDataTableType::class);

        $this->assertSame($typeExtensions, $resolvedType->getTypeExtensions());
    }

    public function testGetTypeWithParent()
    {
        $resolvedType = $this->createRegistry()->getType(SimpleSubDataTableType::class);

        $parentType = $resolvedType->getParent();

        $this->assertInstanceOf(SimpleSubDataTableType::class, $resolvedType->getInnerType());
        $this->assertNotNull($parentType);
        $this->assertInstanceOf(SimpleDataTableType::class, $parentType->getInnerType());
    }

    public function testGetTypeWithParentTypeExtensions()
    {
        $typeExtensions = [
            new SimpleDataTableTypeBarExtension(),
            new SimpleDataTableTypeBazExtension(),
        ];

        $resolvedType = $this->createRegistry(typeExtensions: $typeExtensions)->getType(SimpleSubDataTableType::class);

        $parentType = $resolvedType->getParent();

        $this->assertEmpty($resolvedType->getTypeExtensions());
        $this->assertNotNull($parentType);
        $this->assertSame($typeExtensions, $parentType->getTypeExtensions());
    }

    public function testTypeCannotHaveItselfAsParent()
    {
        $this->expectExceptionObject(new LogicException(
            'Circular reference detected for data table type "Kreyu\Bundle\DataTableBundle\Tests\Fixtures\DataTable\Type\DataTableTypeWithSameParentType" (Kreyu\Bundle\DataTableBundle\Tests\Fixtures\DataTable\Type\DataTableTypeWithSameParentType > Kreyu\Bundle\DataTableBundle\Tests\Fixtures\DataTable\Type\DataTableTypeWithSameParentType).',
        ));

        $registry = $this->createRegistry(types: [new DataTableTypeWithSameParentType()]);
        $registry->getType(DataTableTypeWithSameParentType::class);
    }

    public function testRecursiveTypeReferences()
    {
        $this->expectExceptionObject(new LogicException(
            'Circular reference detected for data table type "Kreyu\Bundle\DataTableBundle\Tests\Fixtures\DataTable\Type\RecursiveDataTableTypeFoo" (Kreyu\Bundle\DataTableBundle\Tests\Fixtures\DataTable\Type\RecursiveDataTableTypeFoo > Kreyu\Bundle\DataTableBundle\Tests\Fixtures\DataTable\Type\RecursiveDataTableTypeBar > Kreyu\Bundle\DataTableBundle\Tests\Fixtures\DataTable\Type\RecursiveDataTableTypeBaz > Kreyu\Bundle\DataTableBundle\Tests\Fixtures\DataTable\Type\RecursiveDataTableTypeFoo).',
        ));

        $registry = $this->createRegistry(types: [
            new RecursiveDataTableTypeFoo(),
            new RecursiveDataTableTypeBar(),
            new RecursiveDataTableTypeBaz(),
        ]);

        $registry->getType(RecursiveDataTableTypeFoo::class);
    }

    public function testHasType()
    {
        $this->assertTrue($this->createRegistry()->hasType(SimpleDataTableType::class));
    }

    public function testHasTypeWithNonExistentType()
    {
        $this->assertFalse($this->createRegistry()->hasType(ConfigurableDataTableType::class));
    }

    public function testGetProxyQueryFactories()
    {
        $proxyQueryFactories = [
            new FooProxyQueryFactory(),
            new BarProxyQueryFactory(),
        ];

        $registry = $this->createRegistry(proxyQueryFactories: $proxyQueryFactories);

        $this->assertSame($proxyQueryFactories, $registry->getProxyQueryFactories());
    }

    public function testGetTypeWithInvalidType()
    {
        $this->expectException(UnexpectedTypeException::class);

        $registry = new DataTableRegistry(
            types: new ServiceLocator([SimpleDataTableType::class => static fn (): object => new \stdClass()]),
            typeExtensions: [],
            proxyQueryFactories: [],
            resolvedTypeFactory: new ResolvedDataTableTypeFactory(),
        );

        $registry->getType(SimpleDataTableType::class);
    }

    public function testGetTypeWithInvalidTypeExtension()
    {
        $this->expectException(UnexpectedTypeException::class);

        $registry = new DataTableRegistry(
            types: TypeRegistryArguments::createTypes([new DataTableType(), new SimpleDataTableType()]),
            typeExtensions: [SimpleDataTableType::class => [new \stdClass()]],
            proxyQueryFactories: [],
            resolvedTypeFactory: new ResolvedDataTableTypeFactory(),
        );

        $registry->getType(SimpleDataTableType::class);
    }

    public function testTypeIsNotCreatedUntilRequested()
    {
        $createdTypes = new \ArrayObject();

        $registry = new DataTableRegistry(
            types: new ServiceLocator([
                DataTableType::class => fn (): object => $this->recordCreatedType($createdTypes, new DataTableType()),
                SimpleDataTableType::class => fn (): object => $this->recordCreatedType(
                    $createdTypes,
                    new SimpleDataTableType(),
                ),
                SimpleSubDataTableType::class => fn (): object => $this->recordCreatedType(
                    $createdTypes,
                    new SimpleSubDataTableType(),
                ),
            ]),
            typeExtensions: [],
            proxyQueryFactories: [],
            resolvedTypeFactory: new ResolvedDataTableTypeFactory(),
        );

        $this->assertTrue($registry->hasType(SimpleSubDataTableType::class));
        $this->assertSame([], $createdTypes->getArrayCopy());

        $registry->getType(SimpleDataTableType::class);

        $this->assertSame([SimpleDataTableType::class, DataTableType::class], $createdTypes->getArrayCopy());
    }

    public function testDecoratedTypeKeepsItsTypeExtensions()
    {
        $typeExtensions = [
            new SimpleDataTableTypeBarExtension(),
            new SimpleDataTableTypeBazExtension(),
        ];

        $decoratingType = new class extends AbstractDataTableType {};

        $registry = new DataTableRegistry(
            types: new ServiceLocator([
                DataTableType::class => static fn (): object => new DataTableType(),
                SimpleDataTableType::class => static fn (): object => $decoratingType,
            ]),
            typeExtensions: TypeRegistryArguments::createTypeExtensions($typeExtensions),
            proxyQueryFactories: [],
            resolvedTypeFactory: new ResolvedDataTableTypeFactory(),
        );

        $resolvedType = $registry->getType(SimpleDataTableType::class);

        $this->assertSame($decoratingType, $resolvedType->getInnerType());
        $this->assertSame($typeExtensions, $resolvedType->getTypeExtensions());
    }

    public function testCreatingRegistryWithInvalidProxyQueryFactory()
    {
        $this->expectException(UnexpectedTypeException::class);
        $this->createRegistry(proxyQueryFactories: [new \stdClass()]);
    }

    /**
     * @param list<object> $types
     * @param list<object> $typeExtensions
     * @param list<object> $proxyQueryFactories
     */
    private function createRegistry(
        array $types = [],
        array $typeExtensions = [],
        array $proxyQueryFactories = [],
    ): DataTableRegistry {
        $defaultTypes = [
            new DataTableType(),
            new SimpleDataTableType(),
            new SimpleSubDataTableType(),
        ];

        return new DataTableRegistry(
            types: TypeRegistryArguments::createTypes($types === [] ? $defaultTypes : $types),
            typeExtensions: TypeRegistryArguments::createTypeExtensions($typeExtensions),
            proxyQueryFactories: $proxyQueryFactories,
            resolvedTypeFactory: new ResolvedDataTableTypeFactory(),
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
