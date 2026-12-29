<?php

declare(strict_types=1);

namespace App\Controller;

use App\DataTable\Feature;
use App\DataTable\Theme;
use App\Repository\ProductRepository;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Kreyu\Bundle\DataTableBundle\Request\DataTableUrlGeneratorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\EnumRequirement;

#[Route(
    '/theme/{theme}/{feature}/products/selected',
    name: 'products_selected',
    requirements: ['theme' => new EnumRequirement(Theme::class), 'feature' => new EnumRequirement(Feature::class)],
    methods: [Request::METHOD_GET, Request::METHOD_POST],
)]
class SelectedProductsController extends AbstractController
{
    use DataTableFactoryAwareTrait;

    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly DataTableUrlGeneratorInterface $dataTableUrlGenerator,
    ) {}

    public function __invoke(Request $request, Theme $theme, Feature $feature): Response
    {
        $parameters = $request->isMethod(Request::METHOD_POST) ? $request->request : $request->query;
        $receivedIds = array_map(static fn (string $id): int => (int) $id, array_values($parameters->all('id')));

        $dataTable = $this->createDataTable($feature->getDataTableType(), options: [
            'theme' => $theme,
            'feature' => $feature,
        ]);
        $dataTable->handleRequest($request);

        return $this->render('product/selected.html.twig', [
            'theme' => $theme,
            'themes' => Theme::cases(),
            'feature' => $feature,
            'features' => Feature::cases(),
            'method' => $request->getMethod(),
            'receivedIds' => $receivedIds,
            'products' => $this->productRepository->findByIds($receivedIds),
            'dataTableUrl' => $this->dataTableUrlGenerator->generate($dataTable, 'feature', [
                'theme' => $theme->value,
                'feature' => $feature->value,
            ]),
        ]);
    }
}
