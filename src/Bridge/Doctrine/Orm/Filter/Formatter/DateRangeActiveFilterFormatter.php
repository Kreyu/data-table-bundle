<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Formatter;

use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\FormTimezones;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;
use Symfony\Component\Translation\TranslatableMessage;

class DateRangeActiveFilterFormatter
{
    /**
     * @return TranslatableMessage|string
     */
    public function __invoke(FilterData $data, ?FilterInterface $filter = null)
    {
        /** @var array{from?: ?\DateTimeInterface, to?: ?\DateTimeInterface} $value */
        $value = $data->getValue();

        $dateFrom = $value['from'] ?? null;
        $dateTo = $value['to'] ?? null;

        $dateFormatter = new DateActiveFilterFormatter();
        $skeleton = DateActiveFilterFormatter::DATE_SKELETON;
        $timezone = $filter === null ? null : FormTimezones::fromFilter($filter)?->view;

        $formattedFrom = $dateFrom === null ? null : $dateFormatter->format($dateFrom, $skeleton, $timezone);
        $formattedTo = $dateTo === null ? null : $dateFormatter->format($dateTo, $skeleton, $timezone);

        if ($formattedTo === null) {
            return new TranslatableMessage('From %date%', ['%date%' => $formattedFrom], 'KreyuDataTable');
        }

        if ($formattedFrom === null) {
            return new TranslatableMessage('Until %date%', ['%date%' => $formattedTo], 'KreyuDataTable');
        }

        if ($formattedFrom === $formattedTo) {
            return $formattedFrom;
        }

        return $formattedFrom.' - '.$formattedTo;
    }
}
