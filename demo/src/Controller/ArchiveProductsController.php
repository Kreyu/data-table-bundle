<?php

declare(strict_types=1);

namespace App\Controller;

use App\Controller\DTO\ArchivePayload;
use App\DataTable\Feature;
use App\DataTable\Theme;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Kreyu\Bundle\DataTableBundle\Request\DataTableUrlGeneratorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\EnumRequirement;

#[Route(
    '/theme/{theme}/{feature}/products/archive',
    name: 'products_archive',
    requirements: ['theme' => new EnumRequirement(Theme::class), 'feature' => new EnumRequirement(Feature::class)],
    methods: [Request::METHOD_POST],
)]
class ArchiveProductsController extends AbstractController
{
    use DataTableFactoryAwareTrait;

    private const string TOKEN_ID = 'archive-products';

    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly DataTableUrlGeneratorInterface $dataTableUrlGenerator,
    ) {}

    public function __invoke(
        Request $request,
        Theme $theme,
        Feature $feature,
        #[MapRequestPayload] ArchivePayload $payload,
    ): Response {
        $isTokenValid = $this->isCsrfTokenValid(self::TOKEN_ID, $payload->token);

        if (!$isTokenValid) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $archivedAt = new \DateTimeImmutable();

        foreach ($this->productRepository->findByIds($payload->id) as $product) {
            $product->archive($archivedAt);
        }

        $this->entityManager->flush();

        $dataTable = $this->createDataTable($feature->getDataTableType(), options: [
            'theme' => $theme,
            'feature' => $feature,
        ]);
        $dataTable->handleRequest($request);

        $dataTableUrl = $this->dataTableUrlGenerator->generate($dataTable, 'feature', [
            'theme' => $theme->value,
            'feature' => $feature->value,
        ]);

        return $this->redirect($dataTableUrl, Response::HTTP_SEE_OTHER);
    }
}
