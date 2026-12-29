<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Personalization\Form\Type;

use Kreyu\Bundle\DataTableBundle\Personalization\PersonalizationColumnData;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PersonalizationColumnDataType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', HiddenType::class)
            ->add('priority', HiddenType::class)
            ->add('visible', HiddenType::class)
        ;

        $builder->get('name')->addModelTransformer(new CallbackTransformer(
            static fn (?string $name): ?string => $name,
            static fn (?string $name): string => $name ?? '',
        ));

        $builder->get('priority')->addModelTransformer(new CallbackTransformer(
            static fn (?int $priority): ?int => $priority,
            $this->parsePriority(...),
        ));

        $builder->get('visible')->addModelTransformer(new CallbackTransformer(
            static fn (?bool $visible): int => (int) $visible,
            static fn (?string $visible): bool => (bool) $visible,
        ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PersonalizationColumnData::class,
            'empty_data' => static fn () => new PersonalizationColumnData(''),
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'kreyu_data_table_personalization_column_data';
    }

    private function parsePriority(mixed $priority): int
    {
        $integerPriority = filter_var($priority, \FILTER_VALIDATE_INT, \FILTER_NULL_ON_FAILURE);

        if ($integerPriority === null) {
            throw new TransformationFailedException('The column priority must be an integer.');
        }

        return $integerPriority;
    }
}
