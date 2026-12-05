<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query;

use Doctrine\ORM\QueryBuilder;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Paginator\PaginatorFactory;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Paginator\PaginatorFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Exception\UnexpectedTypeException;
use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/data-sources
 */
class DoctrineOrmProxyQueryFactory implements ProxyQueryFactoryInterface
{
    public function __construct(
        private readonly PaginatorFactoryInterface $paginatorFactory = new PaginatorFactory(),
        private readonly AliasResolverInterface $aliasResolver = new AliasResolver(),
        private readonly DoctrineOrmResultSetFactoryInterface $resultSetFactory = new DoctrineOrmResultSetFactory(),
    ) {}

    public function create(mixed $data): ProxyQueryInterface
    {
        if (!$data instanceof QueryBuilder) {
            throw new UnexpectedTypeException($data, QueryBuilder::class);
        }

        $query = new DoctrineOrmProxyQuery($data);
        $query->setPaginatorFactory($this->paginatorFactory);
        $query->setAliasResolver($this->aliasResolver);
        $query->setResultSetFactory($this->resultSetFactory);

        return $query;
    }

    public function supports(mixed $data): bool
    {
        return $data instanceof QueryBuilder;
    }
}
