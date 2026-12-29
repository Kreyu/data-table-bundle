<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Column\Type;

use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/column/date-time
 */
final class DateTimeColumnType extends AbstractDateTimeColumnType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);

        $resolver->setDefault('template', '@KreyuDataTable/column/date_time.html.twig');

        $resolver->setDefault('format', $this->defaultFormat ?? 'd.m.Y H:i:s');
    }
}
