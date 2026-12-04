<?php

declare(strict_types=1);

namespace App\DataTable\Column;

use Kreyu\Bundle\DataTableBundle\Column\Type\AbstractColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\MoneyColumnType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Product price, stored in euro cents.
 */
class PriceColumnType extends AbstractColumnType
{
    private const string CURRENCY = 'EUR';

    private const int CENTS_PER_EURO = 100;

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'property_path' => 'priceCents',
            'currency' => self::CURRENCY,
            'divisor' => self::CENTS_PER_EURO,
        ]);
    }

    public function getParent(): string
    {
        return MoneyColumnType::class;
    }
}
