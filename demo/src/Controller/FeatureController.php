<?php

declare(strict_types=1);

namespace App\Controller;

use App\DataTable\Feature;
use App\DataTable\Theme;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Kreyu\Bundle\DataTableBundle\DataTableTurboResponseTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\EnumRequirement;

#[Route(
    '/theme/{theme}/{feature}',
    name: 'feature',
    requirements: ['theme' => new EnumRequirement(Theme::class), 'feature' => new EnumRequirement(Feature::class)],
    defaults: ['feature' => Feature::ColumnTypes->value],
)]
class FeatureController extends AbstractController
{
    use DataTableFactoryAwareTrait;
    use DataTableTurboResponseTrait;

    public function __invoke(Request $request, Theme $theme, Feature $feature): Response
    {
        $dataTable = $this->createDataTable($feature->getDataTableType(), options: [
            'theme' => $theme,
            'feature' => $feature,
        ]);
        $dataTable->handleRequest($request);

        if ($dataTable->isExporting()) {
            return $this->file($dataTable->export())->deleteFileAfterSend();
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
}
