<?php

declare(strict_types=1);

namespace App\DataTable\Type;

use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Event\DataTableEvents;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Contracts\Translation\TranslatorInterface;

class SlowExportDataTableType extends AbstractDataTableType
{
    private const int ROW_DELAY_MICROSECONDS = 80_000;

    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {}

    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder->addEventListener(DataTableEvents::EXPORT_PROGRESS, static function (): void {
            usleep(self::ROW_DELAY_MICROSECONDS);
        });
    }

    public function buildView(DataTableView $view, DataTableInterface $dataTable, array $options): void
    {
        $view->vars['export_form']->vars['attr'] = [
            'data-controller' => 'export-progress',
            'data-action' => 'export-progress#start',
            'data-export-progress-failed-message-value' => $this->translator->trans('export.failed'),
        ];
    }

    public function getParent(): string
    {
        return ExportingDataTableType::class;
    }
}
