<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Query;

use Kreyu\Bundle\DataTableBundle\Exception\UnexpectedTypeException;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/data-sources
 */
final class CallbackProxyQueryFactory implements ProxyQueryFactoryInterface
{
    public function create(mixed $data): ProxyQueryInterface
    {
        if (!$data instanceof \Closure) {
            throw new UnexpectedTypeException($data, \Closure::class);
        }

        /** @var \Closure(ListQuery): ResultSetInterface $data */
        return new CallbackProxyQuery($data);
    }

    public function supports(mixed $data): bool
    {
        return $data instanceof \Closure;
    }
}
