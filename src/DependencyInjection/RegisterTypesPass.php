<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\DependencyInjection;

use Kreyu\Bundle\DataTableBundle\Util\TypeExtensionUtil;
use Symfony\Component\DependencyInjection\Argument\IteratorArgument;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\PriorityTaggedServiceTrait;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Symfony\Component\DependencyInjection\Reference;

final class RegisterTypesPass implements CompilerPassInterface
{
    use PriorityTaggedServiceTrait;

    private const REGISTRY_TAGS = [
        'kreyu_data_table.registry' => ['kreyu_data_table.type', 'kreyu_data_table.type_extension'],
        'kreyu_data_table.column.registry' => [
            'kreyu_data_table.column.type',
            'kreyu_data_table.column.type_extension',
        ],
        'kreyu_data_table.filter.registry' => [
            'kreyu_data_table.filter.type',
            'kreyu_data_table.filter.type_extension',
        ],
        'kreyu_data_table.action.registry' => [
            'kreyu_data_table.action.type',
            'kreyu_data_table.action.type_extension',
        ],
        'kreyu_data_table.exporter.registry' => [
            'kreyu_data_table.exporter.type',
            'kreyu_data_table.exporter.type_extension',
        ],
    ];

    public function process(ContainerBuilder $container): void
    {
        foreach (self::REGISTRY_TAGS as $registryId => [$typeTag, $typeExtensionTag]) {
            $registryDefined = $container->hasDefinition($registryId);

            if (!$registryDefined) {
                continue;
            }

            $registry = $container->getDefinition($registryId);
            $registry->replaceArgument(0, $this->createTypeLocator($container, $typeTag));
            $registry->replaceArgument(1, $this->createTypeExtensionGroups($container, $typeExtensionTag));
        }
    }

    private function createTypeLocator(ContainerBuilder $container, string $tag): Reference
    {
        $types = [];

        foreach (array_keys($container->findTaggedServiceIds($tag, true)) as $serviceId) {
            $types[$this->getServiceClass($container, $serviceId, $tag)] = new Reference($serviceId);
        }

        return ServiceLocatorTagPass::register($container, $types);
    }

    /**
     * @return array<string, IteratorArgument>
     */
    private function createTypeExtensionGroups(ContainerBuilder $container, string $tag): array
    {
        $references = $this->findAndSortTaggedServices($tag, $container);
        $typeExtensionClasses = [];

        foreach ($references as $reference) {
            $serviceId = (string) $reference;
            $typeExtensionClass = $this->getServiceClass($container, $serviceId, $tag);
            $container->getReflectionClass($typeExtensionClass);
            $typeExtensionClasses[$serviceId] = $typeExtensionClass;
        }

        $groups = TypeExtensionUtil::groupByExtendedType(
            $references,
            static fn (Reference $reference): string => $typeExtensionClasses[(string) $reference],
        );

        return array_map(static fn (array $group): IteratorArgument => new IteratorArgument($group), $groups);
    }

    private function getServiceClass(ContainerBuilder $container, string $serviceId, string $tag): string
    {
        $definitionClass = $this->findDefinitionClass($container, $container->getDefinition($serviceId));

        if ($definitionClass === null) {
            throw new InvalidArgumentException(sprintf(
                'The service "%s" is tagged "%s" but has no class. Set its class so the data table registry can find it.',
                $serviceId,
                $tag,
            ));
        }

        return (string) $container->getParameterBag()->resolveValue($definitionClass);
    }

    private function findDefinitionClass(ContainerBuilder $container, Definition $definition): ?string
    {
        $class = $definition->getClass();

        if ($class !== null) {
            return $class;
        }

        if (!$definition instanceof ChildDefinition) {
            return null;
        }

        $parentDefinition = $container->findDefinition($definition->getParent());

        return $this->findDefinitionClass($container, $parentDefinition);
    }
}
