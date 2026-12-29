<?php

declare(strict_types=1);

namespace App\DataTable\Type;

use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SlowExportWithoutTotalDataTableType extends AbstractDataTableType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('keyset', true);
    }

    public function getParent(): string
    {
        return SlowExportDataTableType::class;
    }
}
