<?php

declare(strict_types=1);

namespace App\DataTable\Column;

use Kreyu\Bundle\DataTableBundle\Column\Type\AbstractColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CodeColumnType extends AbstractColumnType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'property_path' => 'code',
            'value_attr' => ['class' => 'demo-nowrap'],
        ]);
    }

    public function getParent(): string
    {
        return TextColumnType::class;
    }
}
