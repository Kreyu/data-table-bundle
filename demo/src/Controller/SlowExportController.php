<?php

declare(strict_types=1);

namespace App\Controller;

use App\Controller\DTO\ExportProgress;
use App\DataTable\Feature;
use App\DataTable\Theme;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryInterface;
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\DataTableTurboResponseTrait;
use Kreyu\Bundle\DataTableBundle\Event\DataTableEvents;
use Kreyu\Bundle\DataTableBundle\Event\DataTableExportProgressEvent;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\Requirement\EnumRequirement;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @invariant Outranks the "feature" route, which matches these URLs too.
 */
#[Route(
    '/theme/{theme}/{feature}',
    name: 'slow_export',
    requirements: [
        'theme' => new EnumRequirement(Theme::class),
        'feature' => new EnumRequirement([Feature::SlowExport, Feature::SlowExportWithoutTotal]),
    ],
    priority: 1,
)]
class SlowExportController extends AbstractController
{
    use DataTableTurboResponseTrait;

    public function __construct(
        private readonly DataTableFactoryInterface $dataTableFactory,
        private readonly TranslatorInterface $translator,
        private readonly UriSigner $uriSigner,
    ) {}

    public function __invoke(Request $request, Theme $theme, Feature $feature): Response
    {
        $builder = $this->dataTableFactory->createBuilder($feature->getDataTableType(), options: [
            'theme' => $theme,
            'feature' => $feature,
        ]);
        $builder->addEventListener(DataTableEvents::EXPORT_PROGRESS, $this->sendRowProgress(...));

        $dataTable = $builder->getDataTable();
        $dataTable->handleRequest($request);

        if ($dataTable->isExporting()) {
            return new StreamedResponse(fn () => $this->export($dataTable), headers: [
                'Content-Type' => 'application/x-ndjson',
                'X-Accel-Buffering' => 'no',
            ]);
        }

        if ($dataTable->isRequestFromTurboFrame()) {
            return $this->createDataTableTurboResponse($dataTable);
        }

        return $this->render('feature.html.twig', [
            'theme' => $theme,
            'themes' => Theme::cases(),
            'feature' => $feature,
            'features' => Feature::cases(),
            'dataTable' => $dataTable->createView(),
        ]);
    }

    private function export(DataTableInterface $dataTable): void
    {
        $file = $dataTable->export();
        $downloadUrl = $this->generateUrl(
            'download_export',
            ['file' => $file->getBasename(), 'name' => $file->getFilename()],
            UrlGeneratorInterface::ABSOLUTE_URL,
        );

        $this->send(new ExportProgress(
            label: $this->translator->trans('export.finished'),
            downloadUrl: $this->uriSigner->sign($downloadUrl, new \DateInterval('PT30M')),
        ));
    }

    private function sendRowProgress(DataTableExportProgressEvent $event): void
    {
        $exported = $event->getExportedItemCount();
        $total = $event->getTotalItemCount();
        $translationKey = $total === null ? 'export.progress_without_total' : 'export.progress';

        $this->send(new ExportProgress(
            label: $this->translator->trans($translationKey, ['%count%' => $exported, '%total%' => $total]),
            exported: $exported,
            total: $total,
        ));
    }

    private function send(ExportProgress $progress): void
    {
        echo json_encode($progress, \JSON_THROW_ON_ERROR)."\n";

        flush();
    }
}
