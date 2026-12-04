<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Product;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestHeader;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

/**
 * Row details of the products table, loaded into the details row's Turbo frame on its first open.
 */
#[Route('/products/{id}/preview', name: 'product_preview', requirements: ['id' => Requirement::DIGITS])]
class ProductPreviewController extends AbstractController
{
    public function __invoke(Product $product, #[MapRequestHeader('Turbo-Frame')] string $turboFrame): Response
    {
        return $this->render('product/preview.html.twig', [
            'product' => $product,
            'turboFrame' => $turboFrame,
        ]);
    }
}
