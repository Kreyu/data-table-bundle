<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Action;

use Kreyu\Bundle\DataTableBundle\Action\ActionRegistry;
use Kreyu\Bundle\DataTableBundle\Action\Type\AbstractActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\ActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\LinkActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\ResolvedActionTypeFactory;
use Kreyu\Bundle\DataTableBundle\Exception\InvalidArgumentException;
use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Kreyu\Bundle\DataTableBundle\Exception\UnexpectedTypeException;
use Kreyu\Bundle\DataTableBundle\Test\TypeRegistryArguments;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Action\Extension\SimpleActionTypeBarExtension;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Action\Extension\SimpleActionTypeFooExtension;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Action\Type\ActionTypeWithSameParentType;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Action\Type\RecursiveActionTypeBar;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Action\Type\RecursiveActionTypeBaz;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Action\Type\RecursiveActionTypeFoo;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Action\Type\SimpleActionType;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Action\Type\SimpleSubActionType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;

class ActionRegistryTest extends TestCase
{
    public function testGetType()
    {
        $resolvedType = $this->createRegistry()->getType(SimpleActionType::class);

        $this->assertInstanceOf(SimpleActionType::class, $resolvedType->getInnerType());
    }

    public function testGetTypeWithNonExistentType()
    {
        $this->expectException(InvalidArgumentException::class);

        $this->createRegistry()->getType(LinkActionType::class);
    }

    public function testGetTypeWithTypeExtensions()
    {
        $typeExtensions = [
            new SimpleActionTypeFooExtension(),
            new SimpleActionTypeBarExtension(),
        ];

        $resolvedType = $this->createRegistry(typeExtensions: $typeExtensions)->getType(SimpleActionType::class);

        $this->assertSame($typeExtensions, $resolvedType->getTypeExtensions());
    }

    public function testGetTypeWithParent()
    {
        $resolvedType = $this->createRegistry()->getType(SimpleSubActionType::class);

        $parentType = $resolvedType->getParent();

        $this->assertInstanceOf(SimpleSubActionType::class, $resolvedType->getInnerType());
        $this->assertNotNull($parentType);
        $this->assertInstanceOf(SimpleActionType::class, $parentType->getInnerType());
    }

    public function testGetTypeWithParentTypeExtensions()
    {
        $typeExtensions = [
            new SimpleActionTypeFooExtension(),
            new SimpleActionTypeBarExtension(),
        ];

        $resolvedType = $this->createRegistry(typeExtensions: $typeExtensions)->getType(SimpleSubActionType::class);

        $parentType = $resolvedType->getParent();

        $this->assertEmpty($resolvedType->getTypeExtensions());
        $this->assertNotNull($parentType);
        $this->assertSame($typeExtensions, $parentType->getTypeExtensions());
    }

    public function testTypeCannotHaveItselfAsParent()
    {
        $this->expectExceptionObject(new LogicException(
            'Circular reference detected for action type "Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Action\Type\ActionTypeWithSameParentType" (Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Action\Type\ActionTypeWithSameParentType > Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Action\Type\ActionTypeWithSameParentType).',
        ));

        $registry = $this->createRegistry(types: [new ActionTypeWithSameParentType()]);
        $registry->getType(ActionTypeWithSameParentType::class);
    }

    public function testRecursiveTypeReferences()
    {
        $this->expectExceptionObject(new LogicException(
            'Circular reference detected for action type "Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Action\Type\RecursiveActionTypeFoo" (Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Action\Type\RecursiveActionTypeFoo > Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Action\Type\RecursiveActionTypeBar > Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Action\Type\RecursiveActionTypeBaz > Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Action\Type\RecursiveActionTypeFoo).',
        ));

        $registry = $this->createRegistry(types: [
            new RecursiveActionTypeFoo(),
            new RecursiveActionTypeBar(),
            new RecursiveActionTypeBaz(),
        ]);

        $registry->getType(RecursiveActionTypeFoo::class);
    }

    public function testHasType()
    {
        $this->assertTrue($this->createRegistry()->hasType(SimpleActionType::class));
    }

    public function testHasTypeWithNonExistentType()
    {
        $this->assertFalse($this->createRegistry()->hasType(LinkActionType::class));
    }

    public function testGetTypeWithInvalidType()
    {
        $this->expectException(UnexpectedTypeException::class);

        $registry = new ActionRegistry(
            types: new ServiceLocator([SimpleActionType::class => static fn (): object => new \stdClass()]),
            typeExtensions: [],
            resolvedTypeFactory: new ResolvedActionTypeFactory(),
        );

        $registry->getType(SimpleActionType::class);
    }

    public function testGetTypeWithInvalidTypeExtension()
    {
        $this->expectException(UnexpectedTypeException::class);

        $registry = new ActionRegistry(
            types: TypeRegistryArguments::createTypes([new ActionType(), new SimpleActionType()]),
            typeExtensions: [SimpleActionType::class => [new \stdClass()]],
            resolvedTypeFactory: new ResolvedActionTypeFactory(),
        );

        $registry->getType(SimpleActionType::class);
    }

    public function testTypeIsNotCreatedUntilRequested()
    {
        $createdTypes = new \ArrayObject();

        $registry = new ActionRegistry(
            types: new ServiceLocator([
                ActionType::class => fn (): object => $this->recordCreatedType($createdTypes, new ActionType()),
                SimpleActionType::class => fn (): object => $this->recordCreatedType(
                    $createdTypes,
                    new SimpleActionType(),
                ),
                SimpleSubActionType::class => fn (): object => $this->recordCreatedType(
                    $createdTypes,
                    new SimpleSubActionType(),
                ),
            ]),
            typeExtensions: [],
            resolvedTypeFactory: new ResolvedActionTypeFactory(),
        );

        $this->assertTrue($registry->hasType(SimpleSubActionType::class));
        $this->assertSame([], $createdTypes->getArrayCopy());

        $registry->getType(SimpleActionType::class);

        $this->assertSame([SimpleActionType::class, ActionType::class], $createdTypes->getArrayCopy());
    }

    public function testDecoratedTypeKeepsItsTypeExtensions()
    {
        $typeExtensions = [
            new SimpleActionTypeFooExtension(),
            new SimpleActionTypeBarExtension(),
        ];

        $decoratingType = new class extends AbstractActionType {};

        $registry = new ActionRegistry(
            types: new ServiceLocator([
                ActionType::class => static fn (): object => new ActionType(),
                SimpleActionType::class => static fn (): object => $decoratingType,
            ]),
            typeExtensions: TypeRegistryArguments::createTypeExtensions($typeExtensions),
            resolvedTypeFactory: new ResolvedActionTypeFactory(),
        );

        $resolvedType = $registry->getType(SimpleActionType::class);

        $this->assertSame($decoratingType, $resolvedType->getInnerType());
        $this->assertSame($typeExtensions, $resolvedType->getTypeExtensions());
    }

    /**
     * @param list<object> $types
     * @param list<object> $typeExtensions
     */
    private function createRegistry(array $types = [], array $typeExtensions = []): ActionRegistry
    {
        $defaultTypes = [
            new ActionType(),
            new SimpleActionType(),
            new SimpleSubActionType(),
        ];

        return new ActionRegistry(
            types: TypeRegistryArguments::createTypes($types === [] ? $defaultTypes : $types),
            typeExtensions: TypeRegistryArguments::createTypeExtensions($typeExtensions),
            resolvedTypeFactory: new ResolvedActionTypeFactory(),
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
