<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type;

use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Event\DoctrineOrmFilterEvents;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Event\PreSetParametersEvent;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\EventListener\TransformDateRangeFilterData;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Formatter\DateRangeActiveFilterFormatter;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\FormTimezones;
use Kreyu\Bundle\DataTableBundle\Filter\FilterBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Filter\Form\Type\DateRangeType;
use Kreyu\Bundle\DataTableBundle\Filter\Operator;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/filter/doctrine-orm/date-range
 */
final class DateRangeFilterType extends AbstractDoctrineOrmFilterType
{
    public function buildFilter(FilterBuilderInterface $builder, array $options): void
    {
        $builder
            ->setOperatorSelectable(false)
            ->setDefaultOperator(Operator::Between)
        ;

        $builder
            ->addEventSubscriber(new TransformDateRangeFilterData())
            ->addEventListener(DoctrineOrmFilterEvents::PRE_SET_PARAMETERS, $this->bindRangeStartAsDate(...))
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'form_type' => DateRangeType::class,
                'active_filter_formatter' => new DateRangeActiveFilterFormatter(),
            ])
        ;
    }

    private function bindRangeStartAsDate(PreSetParametersEvent $event): void
    {
        $hasTimezones = FormTimezones::fromFilter($event->getFilter()) !== null;

        if ($hasTimezones) {
            return;
        }

        $parameters = $event->getParameters();

        $isStartOnly = $event->getData()->getOperator() === Operator::GreaterThanEquals;

        foreach ($parameters as $key => $parameter) {
            $isRangeStart = $isStartOnly || $key === 'from';

            if ($isRangeStart) {
                $parameters[$key] = DateFilterType::bindAsDate($parameter);
            }
        }

        $event->setParameters($parameters);
    }
}
