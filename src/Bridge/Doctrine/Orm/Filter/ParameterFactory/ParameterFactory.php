<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ParameterFactory;

use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Types\Type;
use Doctrine\ORM\Proxy\DefaultProxyClassNameResolver;
use Doctrine\ORM\Query\Parameter;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ExpressionFactory\LikePattern;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmProxyQueryInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;
use Kreyu\Bundle\DataTableBundle\Filter\Operator;

class ParameterFactory implements ParameterFactoryInterface
{
    private const INVALID_PARAMETER_NAME_CHARACTERS = '/\W/';

    public function create(DoctrineOrmProxyQueryInterface $query, FilterData $data, FilterInterface $filter): array
    {
        $parameters = [];

        $filterName = preg_replace(
            pattern: self::INVALID_PARAMETER_NAME_CHARACTERS,
            replacement: '_',
            subject: $filter->getName(),
        );
        $startsWithDigit = ctype_digit($filterName[0] ?? '');
        $namePrefix = $startsWithDigit ? 'filter_' : '';
        $name = $namePrefix.$filterName.'_'.$query->getUniqueParameterId();

        /** @var mixed $value */
        $value = $data->getValue();
        $operator = $data->getOperator() ?? $filter->getConfig()->getDefaultOperator();

        if ($operator === Operator::Between) {
            /** @var mixed $from */
            $from = $value['from'] ?? null;

            /** @var mixed $to */
            $to = $value['to'] ?? null;

            if ($from !== null) {
                $parameters['from'] = new Parameter($name.'_from', $from);
            }

            if ($to !== null) {
                $parameters['to'] = new Parameter($name.'_to', $to);
            }

            return $parameters;
        }

        $parameters[] = $this->createParameter($query, $name, match ($operator) {
            Operator::Contains, Operator::NotContains => '%'.$this->escapeLikeValue($value).'%',
            Operator::StartsWith => $this->escapeLikeValue($value).'%',
            Operator::EndsWith => '%'.$this->escapeLikeValue($value),
            default => $value,
        });

        return $parameters;
    }

    private function createParameter(DoctrineOrmProxyQueryInterface $query, string $name, mixed $value): Parameter
    {
        $isList = $value instanceof Collection || is_array($value);

        $entities = match (true) {
            $value instanceof Collection => $value->toArray(),
            is_array($value) => $value,
            default => [$value],
        };

        $entityClass = $this->getSharedClass($query, $entities);

        if ($entityClass === null) {
            return new Parameter($name, $value);
        }

        $identifierTypeName = $this->getIdentifierTypeName($query, $entityClass);

        if ($identifierTypeName === null) {
            return new Parameter($name, $value);
        }

        $entityManager = $query->getQueryBuilder()->getEntityManager();
        $unitOfWork = $entityManager->getUnitOfWork();

        /** @var list<object> $entityList */
        $entityList = array_values($entities);

        if (!$isList) {
            return new Parameter($name, $unitOfWork->getSingleIdentifierValue($entityList[0]), $identifierTypeName);
        }

        $connection = $entityManager->getConnection();

        $databaseValues = array_map(
            static fn (object $entity): mixed => $connection->convertToDatabaseValue(
                $unitOfWork->getSingleIdentifierValue($entity),
                $identifierTypeName,
            ),
            $entityList,
        );

        $isBinary = $this->isBinaryType($query, $identifierTypeName);

        if (!$isBinary) {
            return new Parameter($name, $databaseValues);
        }

        return new Parameter($name, $databaseValues, ArrayParameterType::BINARY);
    }

    /**
     * @param array<array-key, mixed> $values
     *
     * @return class-string|null
     */
    private function getSharedClass(DoctrineOrmProxyQueryInterface $query, array $values): ?string
    {
        $objects = array_filter($values, is_object(...));
        $hasOnlyObjects = count($objects) === count($values);

        if (!$hasOnlyObjects) {
            return null;
        }

        $classNames = array_values(array_unique(array_map(
            fn (object $object): string => $this->getEntityClass($query, $object),
            $objects,
        )));
        $hasOneClass = count($classNames) === 1;

        if (!$hasOneClass) {
            return null;
        }

        return $classNames[0];
    }

    /**
     * @return class-string the root entity of the object's inheritance hierarchy, or the object's own class
     */
    private function getEntityClass(DoctrineOrmProxyQueryInterface $query, object $object): string
    {
        $entityManager = $query->getQueryBuilder()->getEntityManager();
        $hasNativeLazyObjects = $entityManager->getConfiguration()->isNativeLazyObjectsEnabled();
        $class = $hasNativeLazyObjects ? $object::class : DefaultProxyClassNameResolver::getClass($object);
        $isTransient = $entityManager->getMetadataFactory()->isTransient($class);

        if ($isTransient) {
            return $class;
        }

        return $entityManager->getClassMetadata($class)->rootEntityName;
    }

    private function isBinaryType(DoctrineOrmProxyQueryInterface $query, string $typeName): bool
    {
        $bindingType = $this->getType($query, $typeName)->getBindingType();

        return $bindingType === ParameterType::BINARY;
    }

    private function getType(DoctrineOrmProxyQueryInterface $query, string $typeName): Type
    {
        $configuration = $query->getQueryBuilder()->getEntityManager()->getConnection()->getConfiguration();
        $hasTypeProvider = method_exists($configuration, 'getTypeProvider');

        if ($hasTypeProvider) {
            return $configuration->getTypeProvider()->get($typeName);
        }

        // @mago-expect analysis:deprecated-method
        return Type::getType($typeName);
    }

    /**
     * @param class-string $class
     */
    private function getIdentifierTypeName(DoctrineOrmProxyQueryInterface $query, string $class): ?string
    {
        $entityManager = $query->getQueryBuilder()->getEntityManager();
        $isTransient = $entityManager->getMetadataFactory()->isTransient($class);

        if ($isTransient) {
            return null;
        }

        $metadata = $entityManager->getClassMetadata($class);
        $identifierFieldNames = $metadata->getIdentifierFieldNames();

        if (count($identifierFieldNames) !== 1) {
            return null;
        }

        return $metadata->getTypeOfField($identifierFieldNames[0]);
    }

    private function escapeLikeValue(mixed $value): string
    {
        return LikePattern::escape((string) $value);
    }
}
