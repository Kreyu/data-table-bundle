<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type;

use Kreyu\Bundle\DataTableBundle\Filter\Operator;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/filter/doctrine-orm/numeric
 */
final class NumericFilterType extends AbstractDoctrineOrmFilterType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'form_type' => NumberType::class,
            'supported_operators' => [
                Operator::Equals,
                Operator::NotEquals,
                Operator::GreaterThan,
                Operator::GreaterThanEquals,
                Operator::LessThan,
                Operator::LessThanEquals,
            ],
        ]);
    }
}
