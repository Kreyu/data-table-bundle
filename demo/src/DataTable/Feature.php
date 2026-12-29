<?php

declare(strict_types=1);

namespace App\DataTable;

use App\DataTable\Type\ActionsDataTableType;
use App\DataTable\Type\AsyncLoadingDataTableType;
use App\DataTable\Type\ColumnTypesDataTableType;
use App\DataTable\Type\ColumnVisibilityGroupsDataTableType;
use App\DataTable\Type\ExportingDataTableType;
use App\DataTable\Type\FilteringDataTableType;
use App\DataTable\Type\FormFieldsDataTableType;
use App\DataTable\Type\GroupingDataTableType;
use App\DataTable\Type\KeysetPaginationDataTableType;
use App\DataTable\Type\KeysetWithoutCountDataTableType;
use App\DataTable\Type\LabelsDataTableType;
use App\DataTable\Type\PaginationDataTableType;
use App\DataTable\Type\PersonalizationDataTableType;
use App\DataTable\Type\RepositoryMethodDataTableType;
use App\DataTable\Type\RowDetailsDataTableType;
use App\DataTable\Type\SlowExportDataTableType;
use App\DataTable\Type\SlowExportWithoutTotalDataTableType;
use App\DataTable\Type\SortingDataTableType;
use Kreyu\Bundle\DataTableBundle\Type\DataTableTypeInterface;
use Symfony\Component\Translation\TranslatableMessage;

enum Feature: string
{
    case ColumnTypes = 'column-types';
    case Sorting = 'sorting';
    case Filtering = 'filtering';
    case Pagination = 'pagination';
    case KeysetPagination = 'keyset-pagination';
    case KeysetWithoutCount = 'keyset-without-count';
    case Exporting = 'exporting';
    case SlowExport = 'slow-export';
    case SlowExportWithoutTotal = 'slow-export-without-total';
    case Grouping = 'grouping';
    case RowDetails = 'row-details';
    case Actions = 'actions';
    case FormFields = 'form-fields';
    case Personalization = 'personalization';
    case ColumnVisibilityGroups = 'column-visibility-groups';
    case AsyncLoading = 'async-loading';
    case RepositoryMethod = 'repository-method';
    case Labels = 'labels';

    private const string DOCUMENTATION_URL = 'https://data-table-bundle.swroblewski.pl';

    public function getTitle(): TranslatableMessage
    {
        return new TranslatableMessage($this->getTranslationPrefix().'.title');
    }

    public function getDescription(): TranslatableMessage
    {
        return new TranslatableMessage($this->getTranslationPrefix().'.description');
    }

    /**
     * @return class-string<DataTableTypeInterface>
     */
    public function getDataTableType(): string
    {
        return match ($this) {
            self::ColumnTypes => ColumnTypesDataTableType::class,
            self::Sorting => SortingDataTableType::class,
            self::Filtering => FilteringDataTableType::class,
            self::Pagination => PaginationDataTableType::class,
            self::KeysetPagination => KeysetPaginationDataTableType::class,
            self::KeysetWithoutCount => KeysetWithoutCountDataTableType::class,
            self::Exporting => ExportingDataTableType::class,
            self::SlowExport => SlowExportDataTableType::class,
            self::SlowExportWithoutTotal => SlowExportWithoutTotalDataTableType::class,
            self::Grouping => GroupingDataTableType::class,
            self::RowDetails => RowDetailsDataTableType::class,
            self::Actions => ActionsDataTableType::class,
            self::FormFields => FormFieldsDataTableType::class,
            self::Personalization => PersonalizationDataTableType::class,
            self::ColumnVisibilityGroups => ColumnVisibilityGroupsDataTableType::class,
            self::AsyncLoading => AsyncLoadingDataTableType::class,
            self::RepositoryMethod => RepositoryMethodDataTableType::class,
            self::Labels => LabelsDataTableType::class,
        };
    }

    public function getDocumentationUrl(): string
    {
        $path = match ($this) {
            self::ColumnTypes => '/reference/types/column',
            self::Sorting => '/docs/features/sorting',
            self::Filtering => '/docs/features/filtering',
            self::Pagination => '/docs/features/pagination',
            self::KeysetPagination => '/docs/features/pagination#keyset-pagination',
            self::KeysetWithoutCount => '/docs/features/pagination#skipping-the-count',
            self::Exporting => '/docs/features/exporting',
            self::SlowExport, self::SlowExportWithoutTotal => '/docs/features/exporting#showing-the-progress',
            self::Grouping => '/docs/features/grouping',
            self::RowDetails => '/docs/features/row-details',
            self::Actions => '/docs/components/actions',
            self::FormFields => '/docs/components/columns#form-fields-in-cells',
            self::Personalization => '/docs/features/personalization',
            self::ColumnVisibilityGroups => '/docs/features/column-visibility-groups',
            self::AsyncLoading => '/docs/features/asynchronicity#deferred-lazy-loading',
            self::RepositoryMethod => '/docs/features/data-sources#passing-a-closure',
            self::Labels => '/docs/features/extensibility#labels',
        };

        return self::DOCUMENTATION_URL.$path;
    }

    private function getTranslationPrefix(): string
    {
        return 'feature.'.str_replace('-', '_', $this->value);
    }
}
