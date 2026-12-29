<?php

declare(strict_types=1);

namespace App\Controller;

use App\DataTable\Feature;
use App\DataTable\Theme;
use App\DataTable\Type\FilteringDataTableType;
use App\Entity\Product;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Kreyu\Bundle\DataTableBundle\Request\DataTableUrlGeneratorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\EnumRequirement;
use Symfony\Component\Routing\Requirement\Requirement;

#[Route(
    '/theme/{theme}/products/{id}/details',
    name: 'product_details',
    requirements: ['theme' => new EnumRequirement(Theme::class), 'id' => Requirement::DIGITS],
)]
class ProductDetailsController extends AbstractController
{
    use DataTableFactoryAwareTrait;

    public function __construct(
        private readonly DataTableUrlGeneratorInterface $dataTableUrlGenerator,
    ) {}

    public function __invoke(Theme $theme, Product $product): Response
    {
        $filteringDataTable = $this->createDataTable(FilteringDataTableType::class, options: [
            'theme' => $theme,
            'feature' => Feature::Filtering,
        ]);

        $categoryUrl = $this->dataTableUrlGenerator->generateFiltered(
            $filteringDataTable,
            ['category' => $product->getCategory()],
            'feature',
            ['theme' => $theme->value, 'feature' => Feature::Filtering->value],
        );

        return $this->render('product/details.html.twig', [
            'theme' => $theme,
            'product' => $product,
            'categoryUrl' => $categoryUrl,
        ]);
    }
}
