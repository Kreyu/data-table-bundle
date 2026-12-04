<?php

declare(strict_types=1);

namespace App\DataTable\Filter;

use App\Entity\Category;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\EntityFilterType;
use Kreyu\Bundle\DataTableBundle\Filter\Type\AbstractFilterType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Product category picked from a select, shown by name in the active filter.
 */
class CategoryFilterType extends AbstractFilterType
{
    private const string CHOICE_LABEL = 'name';

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'form_options' => [
                'class' => Category::class,
                'choice_label' => self::CHOICE_LABEL,
            ],
            'choice_label' => self::CHOICE_LABEL,
        ]);
    }

    public function getParent(): string
    {
        return EntityFilterType::class;
    }
}
