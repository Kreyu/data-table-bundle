<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Persistence;

use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Cache\InvalidArgumentException;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/persistence
 */
class CachePersistenceAdapter implements PersistenceAdapterInterface
{
    public const TAG_PREFIX = 'kreyu_data_table_persistence_';

    /**
     * @invariant Raise it when a saved class changes: users then start with the defaults instead of an error.
     */
    private const DATA_VERSION = 'v1';

    public function __construct(
        private CacheInterface $cache,
        private string $prefix,
    ) {}

    public static function getTagName(PersistenceSubjectInterface $subject): string
    {
        $identifier = $subject->getDataTablePersistenceIdentifier();
        $reservedCharacters = str_split(ItemInterface::RESERVED_CHARACTERS);
        $encodedCharacters = array_map(rawurlencode(...), $reservedCharacters);

        return self::TAG_PREFIX.str_replace($reservedCharacters, $encodedCharacters, $identifier);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function write(DataTableInterface $dataTable, PersistenceSubjectInterface $subject, mixed $data): void
    {
        $cacheKey = $this->getCacheKey($dataTable, $subject);
        $cache = $this->cache;

        if ($cache instanceof CacheItemPoolInterface) {
            $item = $cache->getItem($cacheKey);
            $item->set($data);

            $this->tagItem($item, $subject);
            $cache->save($item);

            return;
        }

        $cache->get(
            $cacheKey,
            function (ItemInterface $item) use ($subject, $data): mixed {
                $this->tagItem($item, $subject);

                return $data;
            },
            \INF,
        );
    }

    /**
     * @throws InvalidArgumentException
     */
    public function read(
        DataTableInterface $dataTable,
        PersistenceSubjectInterface $subject,
        mixed $default = null,
    ): mixed {
        $cacheKey = $this->getCacheKey($dataTable, $subject);

        return $this->cache->get(
            $cacheKey,
            static function (ItemInterface $item, bool &$save) use ($default): mixed {
                $save = false;

                return $default;
            },
            0,
        );
    }

    private function getCacheKey(DataTableInterface $dataTable, PersistenceSubjectInterface $subject): string
    {
        return urlencode(implode('_', array_filter([
            $dataTable->getName(),
            $this->prefix,
            self::DATA_VERSION,
            $subject->getDataTablePersistenceIdentifier(),
        ])));
    }

    private function tagItem(CacheItemInterface $item, PersistenceSubjectInterface $subject): void
    {
        if ($item instanceof ItemInterface && $this->cache instanceof TagAwareCacheInterface) {
            $item->tag(self::getTagName($subject));
        }
    }
}
