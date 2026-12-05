<?php

declare(strict_types=1);

namespace App\Controller;

use App\DataTable\Feature;
use App\DataTable\Theme;
use App\DataTable\Type\FormFieldsDataTableType;
use App\Entity\Product;
use App\Form\ProductStockType;
use Doctrine\ORM\EntityManagerInterface;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Kreyu\Bundle\DataTableBundle\DataTableTurboResponseTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\EnumRequirement;

/**
 * @invariant Outranks the "feature" route, which matches this URL too.
 */
#[Route(
    '/theme/{theme}/form-fields',
    name: 'form_fields',
    requirements: ['theme' => new EnumRequirement(Theme::class)],
    priority: 1,
)]
class FormFieldsController extends AbstractController
{
    use DataTableFactoryAwareTrait;
    use DataTableTurboResponseTrait;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function __invoke(Request $request, Theme $theme): Response
    {
        $feature = Feature::FormFields;

        $form = $this->createForm(CollectionType::class, options: [
            'entry_type' => ProductStockType::class,
            'allow_delete' => true,
        ]);

        $dataTable = $this->createDataTable(FormFieldsDataTableType::class, options: [
            'theme' => $theme,
            'feature' => $feature,
            'stock_form' => $form,
        ]);
        $dataTable->handleRequest($request);
        $dataTable->initialize();

        $products = [];

        /** @var Product $product */
        foreach ($dataTable->getItems() as $product) {
            $products[$product->getId()] = $product;
        }

        $form->setData($products);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();

            return $this->redirect($request->getUri(), Response::HTTP_SEE_OTHER);
        }

        if ($dataTable->isRequestFromTurboFrame()) {
            return $this->createDataTableTurboResponse($dataTable);
        }

        return $this->render('form_fields.html.twig', [
            'theme' => $theme,
            'themes' => Theme::cases(),
            'feature' => $feature,
            'features' => Feature::cases(),
            'dataTable' => $dataTable->createView(),
            'form' => $form,
        ]);
    }
}
