<?php

declare(strict_types=1);

namespace App\DataTable\Type;

use App\DataTable\Feature;
use App\DataTable\Theme;
use App\Repository\ProductRepository;
use Doctrine\ORM\QueryBuilder;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Parent of every feature table: reads the products with their category and renders them in the page's theme.
 * Links back to the page take its "theme" and "feature" route parameters from the options.
 */
class ProductDataTableType extends AbstractDataTableType
{
    private const array PER_PAGE_CHOICES = [10, 25, 50];

    private const int DEFAULT_PER_PAGE = 10;

    public function __construct(
        private readonly ProductRepository $productRepository,
    ) {}

    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder->setDefaultPaginationData(new PaginationData(page: 1, perPage: self::DEFAULT_PER_PAGE));
    }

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
            'per_page_choices' => self::PER_PAGE_CHOICES,
        ]);
    }
}
