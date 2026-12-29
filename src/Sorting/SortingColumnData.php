<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Sorting;

use JetBrains\PhpStorm\ExpectedValues;
use Kreyu\Bundle\DataTableBundle\Exception\InvalidArgumentException;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\PropertyAccess\PropertyPath;
use Symfony\Component\PropertyAccess\PropertyPathInterface;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/sorting
 */
class SortingColumnData
{
    private ?\SortDirection $direction;

    private ?PropertyPathInterface $propertyPath;

    /**
     * @param 'asc'|'desc'|'none'|'ASC'|'DESC'|'NONE'|\SortDirection|\BackedEnum|null $direction
     */
    public function __construct(
        private readonly string $name,
        #[ExpectedValues([
            'asc',
            'desc',
            'none',
            'ASC',
            'DESC',
            'NONE',
            \SortDirection::Ascending,
            \SortDirection::Descending,
            null,
        ])]
        mixed $direction = 'asc',
        string|PropertyPathInterface|null $propertyPath = null,
    ) {
        $this->setDirection($direction);
        $this->setPropertyPath($propertyPath);
    }

    /**
     * @invariant Custom persistence adapters can still hold data saved by v0.33.0, with the direction as a string.
     *
     * @param array<string, mixed> $data
     */
    public function __unserialize(array $data): void
    {
        $privatePrefix = sprintf("\0%s\0", self::class);

        /** @var string $name */
        $name = $data[$privatePrefix.'name'];

        /** @var PropertyPathInterface|null $propertyPath */
        $propertyPath = $data[$privatePrefix.'propertyPath'];

        $this->name = $name;
        $this->direction = self::resolveDirection($data[$privatePrefix.'direction']);
        $this->propertyPath = $propertyPath;
    }

    /**
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        ($resolver = new OptionsResolver())
            ->setRequired('name')
            ->setDefault('direction', 'asc')
            ->setDefault('property_path', null)
            ->setAllowedTypes('name', 'string')
            ->setAllowedTypes('property_path', ['null', 'string'])
            ->setNormalizer('direction', static function (Options $options, mixed $value): ?\SortDirection {
                try {
                    return self::resolveDirection($value);
                } catch (InvalidArgumentException $exception) {
                    throw new InvalidOptionsException($exception->getMessage(), previous: $exception);
                }
            })
        ;

        /** @var array{name: string, direction: \SortDirection|null, property_path: string|null} $resolvedData */
        $resolvedData = $resolver->resolve($data);

        return new self($resolvedData['name'], $resolvedData['direction'], $resolvedData['property_path']);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDirection(): ?\SortDirection
    {
        return $this->direction;
    }

    /**
     * @return 'asc'|'desc'|'none'
     */
    #[ExpectedValues(['asc', 'desc', 'none'])]
    public function getDirectionValue(): string
    {
        return match ($this->direction) {
            \SortDirection::Ascending => 'asc',
            \SortDirection::Descending => 'desc',
            null => 'none',
        };
    }

    /**
     * @param 'asc'|'desc'|'none'|'ASC'|'DESC'|'NONE'|\SortDirection|\BackedEnum|null $direction
     */
    public function setDirection(
        #[ExpectedValues([
            'asc',
            'desc',
            'none',
            'ASC',
            'DESC',
            'NONE',
            \SortDirection::Ascending,
            \SortDirection::Descending,
            null,
        ])]
        mixed $direction,
    ): void {
        $this->direction = self::resolveDirection($direction);
    }

    public function getPropertyPath(): PropertyPathInterface
    {
        if (null === $this->propertyPath) {
            $this->propertyPath = new PropertyPath($this->name);
        }

        return $this->propertyPath;
    }

    public function setPropertyPath(string|PropertyPathInterface|null $propertyPath): void
    {
        if (is_string($propertyPath)) {
            $propertyPath = new PropertyPath($propertyPath);
        }

        $this->propertyPath = $propertyPath;
    }

    private static function resolveDirection(mixed $direction): ?\SortDirection
    {
        if ($direction === null || $direction instanceof \SortDirection) {
            return $direction;
        }

        if ($direction instanceof \BackedEnum) {
            $direction = $direction->value;
        }

        $lowercaseDirection = is_string($direction) ? strtolower($direction) : null;

        return match ($lowercaseDirection) {
            'asc' => \SortDirection::Ascending,
            'desc' => \SortDirection::Descending,
            'none' => null,
            default => throw new InvalidArgumentException(sprintf(
                'Invalid sort direction "%s".',
                is_string($direction) ? $direction : get_debug_type($direction),
            )),
        };
    }
}
