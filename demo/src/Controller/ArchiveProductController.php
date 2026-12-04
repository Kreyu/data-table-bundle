<?php

declare(strict_types=1);

namespace App\Controller;

use App\Controller\DTO\ArchivePayload;
use App\DataTable\Feature;
use App\DataTable\Theme;
use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\EnumRequirement;
use Symfony\Component\Routing\Requirement\Requirement;

#[Route(
    '/theme/{theme}/{feature}/products/{id}/archive',
    name: 'product_archive',
    requirements: [
        'theme' => new EnumRequirement(Theme::class),
        'feature' => new EnumRequirement(Feature::class),
        'id' => Requirement::DIGITS,
    ],
    methods: [Request::METHOD_POST],
)]
class ArchiveProductController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function __invoke(
        Theme $theme,
        Feature $feature,
        Product $product,
        #[MapRequestPayload] ArchivePayload $payload,
    ): Response
    {
        $tokenId = 'archive-product-'.$product->getId();
        $isTokenValid = $this->isCsrfTokenValid($tokenId, $payload->token);

        if (!$isTokenValid) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $product->archive(new \DateTimeImmutable());
        $this->entityManager->flush();

        return $this->redirectToRoute(
            'feature',
            ['theme' => $theme->value, 'feature' => $feature->value],
            Response::HTTP_SEE_OTHER,
        );
    }
}
