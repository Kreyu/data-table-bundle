<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle;

use Kreyu\Bundle\DataTableBundle\Exception\InvalidArgumentException;
use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Kreyu\Bundle\DataTableBundle\Exception\UnexpectedTypeException;
use Psr\Container\ContainerInterface;

/**
 * @template TResolvedType of object
 *
 * @internal
 */
trait TypeRegistryTrait
{
    private readonly ContainerInterface $types;

    /**
     * @var array<string, iterable<object>>
     */
    private readonly array $typeExtensions;

    /**
     * @var array<string, TResolvedType>
     */
    private array $resolvedTypes = [];

    /**
     * @var array<string, true>
     */
    private array $checkedTypes = [];

    public function hasType(string $name): bool
    {
        return $this->types->has($name);
    }

    /**
     * @template TType of object
     * @template TTypeExtension of object
     *
     * @param class-string<TType> $typeClass
     * @param class-string<TTypeExtension> $typeExtensionClass
     * @param \Closure(TType, list<TTypeExtension>): TResolvedType $createResolvedType
     *
     * @return TResolvedType
     */
    private function getResolvedType(
        string $name,
        string $typeLabel,
        string $typeClass,
        string $typeExtensionClass,
        \Closure $createResolvedType,
    ): object {
        $typeResolved = array_key_exists($name, $this->resolvedTypes);

        if ($typeResolved) {
            return $this->resolvedTypes[$name];
        }

        $typeExists = $this->types->has($name);

        if (!$typeExists) {
            throw new InvalidArgumentException(sprintf('The %s "%s" does not exist.', $typeLabel, $name));
        }

        $typeBeingResolved = array_key_exists($name, $this->checkedTypes);

        if ($typeBeingResolved) {
            $chain = implode(' > ', [...array_keys($this->checkedTypes), $name]);

            throw new LogicException(sprintf(
                'Circular reference detected for %s "%s" (%s).',
                $typeLabel,
                $name,
                $chain,
            ));
        }

        $this->checkedTypes[$name] = true;

        try {
            $type = self::requireInstanceOf($this->types->get($name), $typeClass);
            $typeExtensions = $this->getTypeExtensions($name, $typeExtensionClass);

            return $this->resolvedTypes[$name] = $createResolvedType($type, $typeExtensions);
        } finally {
            unset($this->checkedTypes[$name]);
        }
    }

    /**
     * @template TTypeExtension of object
     *
     * @param class-string<TTypeExtension> $typeExtensionClass
     *
     * @return list<TTypeExtension>
     */
    private function getTypeExtensions(string $name, string $typeExtensionClass): array
    {
        $typeExtensions = [];

        foreach ($this->typeExtensions[$name] ?? [] as $typeExtension) {
            $typeExtensions[] = self::requireInstanceOf($typeExtension, $typeExtensionClass);
        }

        return $typeExtensions;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private static function requireInstanceOf(mixed $value, string $class): object
    {
        if (!$value instanceof $class) {
            throw new UnexpectedTypeException($value, $class);
        }

        return $value;
    }
}
