<?php

declare(strict_types=1);

namespace App\DataTable\Type;

use App\DataTable\Feature;
use App\DataTable\Theme;
use App\Repository\ProductRepository;
use Doctrine\ORM\QueryBuilder;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductDataTableType extends AbstractDataTableType
{
    public function __construct(
        private readonly ProductRepository $productRepository,
    ) {}

    public function createDefaultQuery(array $options): QueryBuilder
    {
        return $this->productRepository->createWithCategoryQueryBuilder();
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->define('theme')
            ->required()
            ->allowedTypes(Theme::class)
        ;

        $resolver
            ->define('feature')
            ->required()
            ->allowedTypes(Feature::class)
        ;

        $resolver->setDefaults([
            'themes' => static fn (Options $options): array => $options['theme']->getDataTableThemes(),
            'form_themes' => static fn (Options $options): array => $options['theme']->getFormThemes(),
            'per_page' => 10,
            'per_page_choices' => [10, 25, 50],
        ]);
    }
}
