<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Query\Parameter;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Event\DoctrineOrmFilterEvents;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Event\PreSetParametersEvent;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Formatter\DateActiveFilterFormatter;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\FormTimezones;
use Kreyu\Bundle\DataTableBundle\Filter\FilterBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Filter\Operator;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/filter/doctrine-orm/date
 */
final class DateFilterType extends AbstractDoctrineOrmFilterType
{
    public function buildFilter(FilterBuilderInterface $builder, array $options): void
    {
        $builder->addEventListener(
            DoctrineOrmFilterEvents::PRE_SET_PARAMETERS,
            static function (PreSetParametersEvent $event): void {
                $timezone = FormTimezones::fromFilter($event->getFilter())?->view;

                $event->setParameters(array_map(
                    static fn (Parameter $parameter): Parameter => self::bindAsDate($parameter, $timezone),
                    $event->getParameters(),
                ));
            },
        );
    }

    public static function bindAsDate(Parameter $parameter, ?\DateTimeZone $timezone = null): Parameter
    {
        /** @var mixed $value */
        $value = $parameter->getValue();

        if (!$value instanceof \DateTimeInterface) {
            return $parameter;
        }

        $date = \DateTimeImmutable::createFromInterface($value);

        if ($timezone !== null) {
            $date = $date->setTimezone($timezone);
        }

        return new Parameter($parameter->getName(), $date, Types::DATE_IMMUTABLE);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'form_type' => DateType::class,
                'supported_operators' => [
                    Operator::Equals,
                    Operator::NotEquals,
                    Operator::GreaterThan,
                    Operator::GreaterThanEquals,
                    Operator::LessThan,
                    Operator::LessThanEquals,
                ],
                'active_filter_formatter' => new DateActiveFilterFormatter(),
            ])
            ->addNormalizer('form_options', static function (Options $options, array $value) {
                if (DateType::class !== $options['form_type']) {
                    return $value;
                }

                return $value + ['widget' => 'single_text'];
            })
        ;
    }
}
