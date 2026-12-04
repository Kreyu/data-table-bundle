<?php

declare(strict_types=1);

namespace App\Controller;

use App\DataTable\Theme;
use App\DataTable\Type\ProductDataTableType;
use App\DataTable\Type\ProductsByCategoryDataTableType;
use App\DataTable\Type\RecentProductsDataTableType;
use App\Repository\ProductRepository;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Kreyu\Bundle\DataTableBundle\DataTableTurboResponseTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\EnumRequirement;

#[Route('/theme/{theme}', name: 'theme', requirements: ['theme' => new EnumRequirement(Theme::class)])]
class ThemeController extends AbstractController
{
    use DataTableFactoryAwareTrait;
    use DataTableTurboResponseTrait;

    public function __construct(
        private readonly ProductRepository $productRepository,
    ) {}

    public function __invoke(Request $request, Theme $theme): Response
    {
        $products = $this->createNamedDataTable(
            ProductDataTableType::NAME,
            ProductDataTableType::class,
            $this->productRepository->createWithCategoryQueryBuilder(),
            ['themes' => $theme->getDataTableThemes(), 'form_themes' => $theme->getFormThemes(), 'theme' => $theme],
        );
        $products->handleRequest($request);

        if ($products->isExporting()) {
            return $this->file($products->export())->deleteFileAfterSend();
        }

        if ($products->isRequestFromTurboFrame()) {
            return $this->createDataTableTurboResponse($products);
        }

        $productsByCategory = $this->createNamedDataTable(
            ProductsByCategoryDataTableType::NAME,
            ProductsByCategoryDataTableType::class,
            $this->productRepository->createWithCategoryQueryBuilder(),
            ['themes' => $theme->getDataTableThemes(), 'form_themes' => $theme->getFormThemes()],
        );
        $productsByCategory->handleRequest($request);

        if ($productsByCategory->isRequestFromTurboFrame()) {
            return $this->createDataTableTurboResponse($productsByCategory);
        }

        $recentProducts = $this->createNamedDataTable(
            RecentProductsDataTableType::NAME,
            RecentProductsDataTableType::class,
            $this->productRepository->createWithCategoryQueryBuilder(),
            ['themes' => $theme->getDataTableThemes(), 'form_themes' => $theme->getFormThemes()],
        );
        $recentProducts->handleRequest($request);

        if ($recentProducts->isRequestFromTurboFrame()) {
            return $this->createDataTableTurboResponse($recentProducts);
        }

        return $this->render('theme.html.twig', [
            'theme' => $theme,
            'themes' => Theme::cases(),
            'products' => $products->createView(),
            'productsByCategory' => $productsByCategory->createView(),
            'recentProducts' => $recentProducts->createView(),
        ]);
    }
}
