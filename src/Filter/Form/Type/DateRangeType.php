<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Filter\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\DataMapperInterface;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DateRangeType extends AbstractType implements DataMapperInterface
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $dateOptions = [
            'widget' => 'single_text',
            'label' => false,
            'error_bubbling' => true,
            'view_timezone' => $options['view_timezone'],
            'model_timezone' => $options['model_timezone'],
            'attr' => [
                'autocomplete' => 'off',
            ],
        ];

        $builder
            ->add('from', DateType::class, $dateOptions)
            ->add('to', DateType::class, $dateOptions)
            ->setDataMapper($this)
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->define('view_timezone')
            ->default(null)
            ->allowedTypes('null', 'string')
            ->info('Timezone of the picked days. Defaults to the PHP default timezone.')
        ;

        $resolver
            ->define('model_timezone')
            ->default(null)
            ->allowedTypes('null', 'string')
            ->info('Timezone of the filtered data. Defaults to the PHP default timezone.')
        ;
    }

    public function getBlockPrefix(): string
    {
        return 'kreyu_data_table_date_range';
    }

    public function mapDataToForms(mixed $viewData, \Traversable $forms): void
    {
        if (!is_array($viewData)) {
            return;
        }

        $forms = iterator_to_array($forms);

        $forms['from']->setData($viewData['from'] ?? null);
        $forms['to']->setData($viewData['to'] ?? null);
    }

    public function mapFormsToData(\Traversable $forms, mixed &$viewData): void
    {
        $forms = iterator_to_array($forms);

        /** @var \DateTimeInterface|null $from */
        $from = $forms['from']->getData();

        /** @var \DateTimeInterface|null $to */
        $to = $forms['to']->getData();

        $isEmpty = $from === null && $to === null;

        if ($isEmpty) {
            $viewData = '';

            return;
        }

        $viewData = [
            'from' => $from,
            'to' => $to,
        ];
    }
}
