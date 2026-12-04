<?php

declare(strict_types=1);

namespace App\DataTable\Filter;

use App\Enum\ProductStatus;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\StringFilterType;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\Operator;
use Kreyu\Bundle\DataTableBundle\Filter\Type\AbstractFilterType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Product status picked from a select of the enum's cases, matched exactly.
 */
class ProductStatusFilterType extends AbstractFilterType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'form_type' => EnumType::class,
            'form_options' => [
                'class' => ProductStatus::class,
                'placeholder' => 'product.filter.any_status',
                'required' => false,
            ],
            'default_operator' => Operator::Equals,
            'supported_operators' => [Operator::Equals],
            'active_filter_formatter' => static fn (FilterData $data): string => self::formatStatus($data->getValue()),
        ]);
    }

    public function getParent(): string
    {
        return StringFilterType::class;
    }

    private static function formatStatus(mixed $status): string
    {
        return $status instanceof ProductStatus ? $status->name : '';
    }
}
