<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query;
use Doctrine\ORM\Query\AST\IdentificationVariableDeclaration;
use Doctrine\ORM\Query\AST\OrderByItem;
use Doctrine\ORM\Query\AST\PathExpression;
use Doctrine\ORM\Query\AST\SelectExpression;
use Doctrine\ORM\Query\AST\SelectStatement;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\CursorPage;
use Doctrine\ORM\Tools\Pagination\CursorPaginator;
use Doctrine\ORM\Tools\Pagination\Exception\InvalidCursor;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Paginator\PaginatorFactory;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Paginator\PaginatorFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Exception\InvalidArgumentException;
use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Query\ResultSetInterface;
use Kreyu\Bundle\DataTableBundle\Query\SelectionScopeProviderInterface;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;
use Symfony\Component\Uid\Ulid;
use Symfony\Component\Uid\UuidV6;
use Symfony\Component\Uid\UuidV7;

/**
 * @template TData = mixed
 *
 * @implements DoctrineOrmProxyQueryInterface<TData>
 *
 * @mixin QueryBuilder
 *
 * @see https://data-table-bundle.swroblewski.pl/docs/features/data-sources
 */
class DoctrineOrmProxyQuery implements DoctrineOrmProxyQueryInterface, SelectionScopeProviderInterface
{
    private const KEYSET_IDENTIFIER_TYPES = [Types::INTEGER, Types::SMALLINT, Types::BIGINT, 'ulid'];
    private const KEYSET_IDENTIFIER_CLASSES = [UuidV7::class, UuidV6::class, Ulid::class];

    private int $uniqueParameterId = 0;
    private int $batchSize = 5000;
    private int $page = 1;
    private ?string $cursor = null;

    /**
     * @var bool|list<string>
     */
    private bool|array $keyset = false;

    private bool $withoutCount = false;
    private PaginatorFactoryInterface $paginatorFactory;
    private AliasResolverInterface $aliasResolver;
    private DoctrineOrmResultSetFactoryInterface $resultSetFactory;

    /**
     * @param array<string, mixed>              $hints
     * @param string|AbstractQuery::HYDRATE_* $hydrationMode
     */
    public function __construct(
        private QueryBuilder $queryBuilder,
        private array $hints = [],
        private string|int $hydrationMode = AbstractQuery::HYDRATE_OBJECT,
    ) {}

    public function __call(string $name, array $args): mixed
    {
        return [$this->queryBuilder, $name](...$args);
    }

    public function __clone(): void
    {
        $this->queryBuilder = clone $this->queryBuilder;
    }

    public function sort(SortingData $sortingData): void
    {
        $this->queryBuilder->resetDQLPart('orderBy');

        foreach ($sortingData->getColumns() as $sortCriterion) {
            $direction = $sortCriterion->getDirection();

            if ($direction === null) {
                continue;
            }

            $queryPath = strtr((string) $sortCriterion->getPropertyPath(), ['?' => '']);

            $this->queryBuilder->addOrderBy(
                $this->getAliasResolver()->resolve($queryPath, $this->queryBuilder),
                $direction,
            );
        }
    }

    public function paginate(PaginationData $paginationData): void
    {
        $this->queryBuilder
            ->setFirstResult($paginationData->getOffset())
            ->setMaxResults($paginationData->getPerPage())
        ;

        $this->page = $paginationData->getPage();
        $this->cursor = $paginationData->getCursor();
        $this->keyset = $paginationData->getKeyset();
        $this->withoutCount = $paginationData->isWithoutCount();
    }

    public function getResult(): ResultSetInterface
    {
        if ($this->keyset === false) {
            $queryBuilder = $this->createStableQueryBuilder();

            $query = $queryBuilder->getQuery();
            $query->setHydrationMode($this->hydrationMode);

            $paginator = $this->getPaginatorFactory()->create($queryBuilder, $query, $this->hints);

            return $this->getResultSetFactory()->create($paginator, $query, $this->batchSize);
        }

        return $this->getKeysetResult();
    }

    /**
     * @invariant Dates count by day, or a condition such as "publishedAt <= now" would end the selection on each reload.
     */
    public function getSelectionScope(): string
    {
        $queryBuilder = clone $this->queryBuilder;
        $queryBuilder->resetDQLParts(['select', 'orderBy']);

        $query = $queryBuilder->getQuery();
        $parameterValues = [];

        foreach ($queryBuilder->getParameters() as $parameter) {
            /** @var mixed $value */
            $value = $parameter->getValue();

            $parameterValues[$parameter->getName()] = $value instanceof \DateTimeInterface
                ? $value->format('Y-m-d')
                : $query->processParameterValue($value);
        }

        return serialize([
            $queryBuilder->getDQL(),
            $parameterValues,
            $queryBuilder->getEntityManager()->getFilters()->getHash(),
        ]);
    }

    public function getQueryBuilder(): QueryBuilder
    {
        return $this->queryBuilder;
    }

    public function getUniqueParameterId(): int
    {
        return $this->uniqueParameterId++;
    }

    public function getHints(): array
    {
        return $this->hints;
    }

    public function setHint(string $name, mixed $value): void
    {
        $this->hints[$name] = $value;
    }

    /**
     * @return string|AbstractQuery::HYDRATE_*
     */
    public function getHydrationMode(): int|string
    {
        return $this->hydrationMode;
    }

    /**
     * @param string|AbstractQuery::HYDRATE_* $hydrationMode
     */
    public function setHydrationMode(int|string $hydrationMode): void
    {
        $this->hydrationMode = $hydrationMode;
    }

    public function getBatchSize(): int
    {
        return $this->batchSize;
    }

    public function setBatchSize(int $batchSize): void
    {
        if ($batchSize <= 0) {
            throw new InvalidArgumentException('The batch size must be positive.');
        }

        $this->batchSize = $batchSize;
    }

    public function getPaginatorFactory(): PaginatorFactoryInterface
    {
        return $this->paginatorFactory ??= new PaginatorFactory();
    }

    public function setPaginatorFactory(PaginatorFactoryInterface $paginatorFactory): void
    {
        $this->paginatorFactory = $paginatorFactory;
    }

    public function getAliasResolver(): AliasResolverInterface
    {
        return $this->aliasResolver ??= new AliasResolver();
    }

    public function setAliasResolver(AliasResolverInterface $aliasResolver): void
    {
        $this->aliasResolver = $aliasResolver;
    }

    public function getResultSetFactory(): DoctrineOrmResultSetFactoryInterface
    {
        return $this->resultSetFactory ??= new DoctrineOrmResultSetFactory();
    }

    public function setResultSetFactory(DoctrineOrmResultSetFactoryInterface $resultSetFactory): void
    {
        $this->resultSetFactory = $resultSetFactory;
    }

    private function getKeysetResult(): ResultSetInterface
    {
        $queryBuilder = $this->createKeysetQueryBuilder();

        $query = $queryBuilder->getQuery();
        $query->setHydrationMode($this->hydrationMode);

        $isKeysetEligible = $this->isKeysetEligible($query);

        if (!$isKeysetEligible) {
            return $this->getOffsetResult($queryBuilder, $query);
        }

        $perPage = $query->getMaxResults();

        if ($perPage === null) {
            $paginator = $this->getPaginatorFactory()->createCursorPaginator(
                $queryBuilder,
                $query,
                $this->batchSize,
                $this->hints,
            );

            return $this->getResultSetFactory()->createFromCursorBatches(
                $paginator,
                $query,
                $paginator->paginate($query),
            );
        }

        $isJumpPage = $this->cursor === null && $this->page !== 1;

        if ($isJumpPage) {
            return $this->getOffsetResult($queryBuilder, $query);
        }

        $paginator = $this->getPaginatorFactory()->createCursorPaginator($queryBuilder, $query, $perPage, $this->hints);
        $page = $this->paginateFromCursor($paginator, $query);

        if ($page === null) {
            return $this->getOffsetResult($queryBuilder, $query);
        }

        return $this->getResultSetFactory()->createFromCursorPage($page, !$this->withoutCount);
    }

    private function getOffsetResult(QueryBuilder $queryBuilder, Query $query): ResultSetInterface
    {
        $paginator = $this->getPaginatorFactory()->create($queryBuilder, $query, $this->hints);

        return $this->getResultSetFactory()->create($paginator, $query, $this->batchSize, !$this->withoutCount);
    }

    /**
     * Orders the rows by the root identifier last, so a row can't move between two pages or batches.
     */
    private function createStableQueryBuilder(): QueryBuilder
    {
        $rootAliases = $this->queryBuilder->getRootAliases();
        $rootEntities = $this->queryBuilder->getRootEntities();

        if (\count($rootAliases) !== 1) {
            return $this->queryBuilder;
        }

        $rootAlias = $rootAliases[0];
        $metadata = $this->queryBuilder->getEntityManager()->getClassMetadata($rootEntities[0]);
        $identifierFieldNames = $metadata->getIdentifierFieldNames();

        if (\count($identifierFieldNames) !== 1) {
            return $this->queryBuilder;
        }

        $query = $this->queryBuilder->getQuery();
        $returnsRootRows = $this->returnsRootRows($query);

        if (!$returnsRootRows) {
            return $this->queryBuilder;
        }

        $orderedFieldNames = $this->getOrderedFieldNames($query, $rootAlias);
        $isTotalOrder = $this->isTotalOrder($metadata, $orderedFieldNames);

        if ($isTotalOrder) {
            return $this->queryBuilder;
        }

        $queryBuilder = clone $this->queryBuilder;
        $queryBuilder->addOrderBy($rootAlias.'.'.$identifierFieldNames[0], $this->getLastSortDirection($query));

        return $queryBuilder;
    }

    /**
     * @invariant The identifier follows the last direction, or the database can't read both from one index.
     */
    private function getLastSortDirection(Query $query): \SortDirection
    {
        $ast = $query->getAST();
        $orderByItems = $ast instanceof SelectStatement ? $ast->orderByClause->orderByItems ?? [] : [];
        $lastOrderByItem = end($orderByItems);
        $isDescending = $lastOrderByItem instanceof OrderByItem && $lastOrderByItem->isDesc();

        return $isDescending ? \SortDirection::Descending : \SortDirection::Ascending;
    }

    /**
     * @invariant GROUP BY, DISTINCT and aggregates reject an ORDER BY on a column they don't return.
     */
    private function returnsRootRows(Query $query): bool
    {
        $ast = $query->getAST();

        if (!$ast instanceof SelectStatement) {
            return false;
        }

        if ($ast->selectClause->isDistinct || $ast->groupByClause !== null) {
            return false;
        }

        /** @var list<SelectExpression> $selectExpressions */
        $selectExpressions = $ast->selectClause->selectExpressions;

        foreach ($selectExpressions as $selectExpression) {
            $isEntity = \is_string($selectExpression->expression);
            $isField = $selectExpression->expression instanceof PathExpression;

            if ($isEntity || $isField) {
                return true;
            }
        }

        return false;
    }

    private function createKeysetQueryBuilder(): QueryBuilder
    {
        $queryBuilder = clone $this->queryBuilder;

        $rootAlias = current($queryBuilder->getRootAliases());
        $rootEntity = current($queryBuilder->getRootEntities());

        if ($rootAlias === false) {
            throw new LogicException('Keyset pagination requires a root entity in the query.');
        }

        if ($rootEntity === false) {
            throw new LogicException('Keyset pagination requires a root entity in the query.');
        }

        $metadata = $queryBuilder->getEntityManager()->getClassMetadata($rootEntity);
        $orderedFieldNames = $this->getOrderedFieldNames($queryBuilder->getQuery(), $rootAlias);
        $keysetColumns = $this->getKeysetColumns($metadata);
        $isTotalOrder = $this->isTotalOrder($metadata, $orderedFieldNames);

        if ($isTotalOrder) {
            return $queryBuilder;
        }

        foreach ($keysetColumns as $column) {
            $isOrdered = \in_array($column, $orderedFieldNames, strict: true);

            if ($isOrdered) {
                continue;
            }

            $queryBuilder->addOrderBy($rootAlias.'.'.$column, \SortDirection::Ascending);
            $orderedFieldNames[] = $column;
        }

        $isKeysetTotalOrder = $this->isTotalOrder($metadata, $orderedFieldNames);

        if ($isKeysetTotalOrder) {
            return $queryBuilder;
        }

        $identifierFieldName = $this->getIdentifierFieldName($metadata);

        $queryBuilder->addOrderBy($rootAlias.'.'.$identifierFieldName, \SortDirection::Ascending);

        return $queryBuilder;
    }

    /**
     * @return list<string|null>
     */
    private function getOrderedFieldNames(Query $query, string $rootAlias): array
    {
        $ast = $query->getAST();

        if (!$ast instanceof SelectStatement) {
            return [];
        }

        $orderByClause = $ast->orderByClause;

        if ($orderByClause === null) {
            return [];
        }

        $fieldNames = [];

        foreach ($orderByClause->orderByItems as $orderByItem) {
            $fieldNames[] = $this->getRootFieldName($orderByItem, $rootAlias);
        }

        return $fieldNames;
    }

    private function getRootFieldName(OrderByItem $orderByItem, string $rootAlias): ?string
    {
        if (!$orderByItem->expression instanceof PathExpression) {
            return null;
        }

        if ($orderByItem->expression->identificationVariable !== $rootAlias) {
            return null;
        }

        return $orderByItem->expression->field;
    }

    /**
     * @param ClassMetadata<object> $metadata
     *
     * @return list<string>
     */
    private function getKeysetColumns(ClassMetadata $metadata): array
    {
        if ($this->keyset === true) {
            $identifierFieldName = $this->getIdentifierFieldName($metadata);
            $isSortableIdentifier = $this->isSortableIdentifier($metadata, $identifierFieldName);

            if (!$isSortableIdentifier) {
                throw new LogicException(sprintf(
                    'Keyset pagination can\'t order by identifier "%s" of "%s": its order isn\'t sortable. Type the property as UuidV7, or set "keyset" to columns that end with a unique one, e.g. ["createdAt", "id"].',
                    $identifierFieldName,
                    $metadata->getName(),
                ));
            }

            return [$identifierFieldName];
        }

        $keysetColumns = $this->keyset;

        if ($keysetColumns === false) {
            return [];
        }

        foreach ($keysetColumns as $column) {
            $isNonNullableField = $this->isNonNullableField($metadata, $column);

            if (!$isNonNullableField) {
                throw new LogicException(sprintf(
                    'Keyset pagination can\'t order by "%s" of "%s": it isn\'t a non-nullable field of that entity. Set "keyset" to its non-nullable fields that end with a unique one, e.g. ["createdAt", "id"].',
                    $column,
                    $metadata->getName(),
                ));
            }
        }

        return $keysetColumns;
    }

    /**
     * @param ClassMetadata<object> $metadata
     */
    private function getIdentifierFieldName(ClassMetadata $metadata): string
    {
        $identifierFieldNames = $metadata->getIdentifierFieldNames();
        $identifierFieldCount = \count($identifierFieldNames);

        if ($identifierFieldCount !== 1) {
            throw new LogicException(sprintf(
                'Keyset pagination can\'t order by the identifier of "%s": it\'s composite. Set "keyset" to columns that include all its fields or a unique one, e.g. ["brand", "model"].',
                $metadata->getName(),
            ));
        }

        return $identifierFieldNames[0];
    }

    /**
     * @param ClassMetadata<object> $metadata
     */
    private function isSortableIdentifier(ClassMetadata $metadata, string $identifierFieldName): bool
    {
        $typeName = $metadata->getTypeOfField($identifierFieldName);
        $isSortableType = \in_array($typeName, self::KEYSET_IDENTIFIER_TYPES, strict: true);

        if ($isSortableType) {
            return true;
        }

        $propertyType = $metadata->getPropertyAccessor($identifierFieldName)?->getUnderlyingReflector()->getType();

        if (!$propertyType instanceof \ReflectionNamedType) {
            return false;
        }

        $propertyClassName = $propertyType->getName();

        foreach (self::KEYSET_IDENTIFIER_CLASSES as $sortableClass) {
            $isSortableClass = is_a($propertyClassName, $sortableClass, allow_string: true);

            if ($isSortableClass) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param ClassMetadata<object> $metadata
     */
    private function isUniqueField(ClassMetadata $metadata, ?string $fieldName): bool
    {
        if ($fieldName === null) {
            return false;
        }

        $hasField = $metadata->hasField($fieldName);

        if (!$hasField) {
            return false;
        }

        return $metadata->isUniqueField($fieldName);
    }

    /**
     * @param ClassMetadata<object> $metadata
     * @param list<string|null>     $fieldNames
     */
    private function isTotalOrder(ClassMetadata $metadata, array $fieldNames): bool
    {
        $unorderedIdentifierFieldNames = array_diff($metadata->getIdentifierFieldNames(), $fieldNames);

        if ($unorderedIdentifierFieldNames === []) {
            return true;
        }

        foreach ($fieldNames as $fieldName) {
            $isUniqueField = $this->isUniqueField($metadata, $fieldName);
            $isNonNullableField = $this->isNonNullableField($metadata, $fieldName);
            $isUniqueNonNullableField = $isUniqueField && $isNonNullableField;

            if ($isUniqueNonNullableField) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param ClassMetadata<object> $metadata
     */
    private function isNonNullableField(ClassMetadata $metadata, ?string $fieldName): bool
    {
        if ($fieldName === null) {
            return false;
        }

        $hasField = $metadata->hasField($fieldName);

        if (!$hasField) {
            return false;
        }

        return !$metadata->isNullable($fieldName);
    }

    private function isKeysetEligible(Query $query): bool
    {
        if ($this->hydrationMode !== AbstractQuery::HYDRATE_OBJECT) {
            return false;
        }

        $ast = $query->getAST();

        if (!$ast instanceof SelectStatement) {
            return false;
        }

        $orderByClause = $ast->orderByClause;

        if ($orderByClause === null) {
            return false;
        }

        /** @var list<IdentificationVariableDeclaration> $declarations */
        $declarations = $ast->fromClause->identificationVariableDeclarations;
        $declarationCount = \count($declarations);

        if ($declarationCount !== 1) {
            return false;
        }

        $rangeVariableDeclaration = $declarations[0]->rangeVariableDeclaration;

        if ($rangeVariableDeclaration === null) {
            return false;
        }

        /** @var list<SelectExpression> $selectExpressions */
        $selectExpressions = $ast->selectClause->selectExpressions;

        foreach ($selectExpressions as $selectExpression) {
            $isEntitySelectExpression = $this->isEntitySelectExpression($selectExpression);

            if (!$isEntitySelectExpression) {
                return false;
            }
        }

        $rootAlias = $rangeVariableDeclaration->aliasIdentificationVariable;
        $metadata = $query->getEntityManager()->getClassMetadata($rangeVariableDeclaration->abstractSchemaName);

        foreach ($orderByClause->orderByItems as $orderByItem) {
            $isKeysetOrderByItem = $this->isKeysetOrderByItem($orderByItem, $rootAlias, $metadata);

            if (!$isKeysetOrderByItem) {
                return false;
            }
        }

        return true;
    }

    private function isEntitySelectExpression(SelectExpression $selectExpression): bool
    {
        if ($selectExpression->hiddenAliasResultVariable) {
            return true;
        }

        return \is_string($selectExpression->expression);
    }

    /**
     * @param ClassMetadata<object> $metadata
     */
    private function isKeysetOrderByItem(OrderByItem $orderByItem, string $rootAlias, ClassMetadata $metadata): bool
    {
        $fieldName = $this->getRootFieldName($orderByItem, $rootAlias);

        return $this->isNonNullableField($metadata, $fieldName);
    }

    /**
     * @param CursorPaginator<mixed> $paginator
     *
     * @return CursorPage<mixed>|null
     */
    private function paginateFromCursor(CursorPaginator $paginator, Query $query): ?CursorPage
    {
        try {
            return $paginator->paginate($query, $this->cursor);
        } catch (InvalidCursor) {
            return null;
        }
    }
}
