<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Product;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<Product>
 */
class ProductStockType extends AbstractType
{
    private const int MINIMUM_STOCK = 0;

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('stock', IntegerType::class, [
            'empty_data' => (string) self::MINIMUM_STOCK,
            'attr' => ['min' => self::MINIMUM_STOCK],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('data_class', Product::class);
    }
}
