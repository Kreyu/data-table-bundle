<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Column\Type;

use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Represents a column with value displayed as a text.
 *
 * @see https://data-table-bundle.swroblewski.pl/reference/types/column/text
 */
final class TextColumnType extends AbstractColumnType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('template', '@KreyuDataTable/column/text.html.twig');
    }
}
