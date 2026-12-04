<?php

declare(strict_types=1);

namespace App\Controller;

use App\DataTable\Theme;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\EnumRequirement;

#[Route('/theme/{theme}/products/compare', name: 'product_compare', requirements: [
    'theme' => new EnumRequirement(Theme::class),
])]
class CompareProductsController extends AbstractController
{
    public function __construct(
        private readonly ProductRepository $productRepository,
    ) {}

    /**
     * @param list<int> $id
     */
    public function __invoke(Theme $theme, #[MapQueryParameter(filter: \FILTER_VALIDATE_INT)] array $id = []): Response
    {
        return $this->render('product/compare.html.twig', [
            'theme' => $theme,
            'products' => $this->productRepository->findByIds($id),
        ]);
    }
}
