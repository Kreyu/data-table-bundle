<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle;

use Kreyu\Bundle\DataTableBundle\Exception\UnexpectedTypeException;
use Kreyu\Bundle\DataTableBundle\Extension\DataTableTypeExtensionInterface;
use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Type\DataTableTypeInterface;
use Kreyu\Bundle\DataTableBundle\Type\ResolvedDataTableTypeFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Type\ResolvedDataTableTypeInterface;
use Psr\Container\ContainerInterface;

class DataTableRegistry implements DataTableRegistryInterface
{
    /**
     * @use TypeRegistryTrait<ResolvedDataTableTypeInterface>
     */
    use TypeRegistryTrait;

    /**
     * @var array<ProxyQueryFactoryInterface>
     */
    private array $proxyQueryFactories;

    /**
     * @param array<string, iterable<object>> $typeExtensions
     * @param iterable<object>                $proxyQueryFactories
     */
    public function __construct(
        ContainerInterface $types,
        array $typeExtensions,
        iterable $proxyQueryFactories,
        private readonly ResolvedDataTableTypeFactoryInterface $resolvedTypeFactory,
    ) {
        $this->types = $types;
        $this->typeExtensions = $typeExtensions;
        $this->setProxyQueryFactories($proxyQueryFactories);
    }

    public function getType(string $name): ResolvedDataTableTypeInterface
    {
        return $this->getResolvedType(
            $name,
            'data table type',
            DataTableTypeInterface::class,
            DataTableTypeExtensionInterface::class,
            $this->createResolvedType(...),
        );
    }

    public function getProxyQueryFactories(): array
    {
        return $this->proxyQueryFactories;
    }

    /**
     * @param list<DataTableTypeExtensionInterface> $typeExtensions
     */
    private function createResolvedType(
        DataTableTypeInterface $type,
        array $typeExtensions,
    ): ResolvedDataTableTypeInterface {
        $parentType = $type->getParent();

        return $this->resolvedTypeFactory->createResolvedType(
            type: $type,
            typeExtensions: $typeExtensions,
            parent: $parentType ? $this->getType($parentType) : null,
        );
    }

    /**
     * @param iterable<object> $proxyQueryFactories
     */
    private function setProxyQueryFactories(iterable $proxyQueryFactories): void
    {
        $this->proxyQueryFactories = [];

        foreach ($proxyQueryFactories as $proxyQueryFactory) {
            if (!$proxyQueryFactory instanceof ProxyQueryFactoryInterface) {
                throw new UnexpectedTypeException($proxyQueryFactory, ProxyQueryFactoryInterface::class);
            }

            $this->proxyQueryFactories[] = $proxyQueryFactory;
        }
    }
}
