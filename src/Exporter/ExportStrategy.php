<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Exporter;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/exporting
 */
enum ExportStrategy: string
{
    case IncludeCurrentPage = 'include-current-page';
    case IncludeAll = 'include-all';

    /**
     * @deprecated since 0.14.0, use {@see ExportStrategy::IncludeCurrentPage} instead
     */
    case INCLUDE_CURRENT_PAGE = 'deprecated-include-current-page';

    /**
     * @deprecated since 0.14.0, use {@see ExportStrategy::IncludeAll} instead
     */
    case INCLUDE_ALL = 'deprecated-include-all';

    private const DEPRECATED_VALUE_PREFIX = 'deprecated-';

    public function getLabel(): string
    {
        return match ($this->getNonDeprecatedCase()) {
            self::IncludeCurrentPage => 'Include current page',
            self::IncludeAll => 'Include all',
        };
    }

    /**
     * @return self::IncludeCurrentPage|self::IncludeAll
     */
    public function getNonDeprecatedCase(): self
    {
        return match ($this->value) {
            self::IncludeCurrentPage->value,
            self::DEPRECATED_VALUE_PREFIX.self::IncludeCurrentPage->value,
                => self::IncludeCurrentPage,
            self::IncludeAll->value, self::DEPRECATED_VALUE_PREFIX.self::IncludeAll->value => self::IncludeAll,
        };
    }
}
