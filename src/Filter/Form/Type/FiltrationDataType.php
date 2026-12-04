<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Filter\Form\Type;

use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\FiltrationData;
use Kreyu\Bundle\DataTableBundle\Filter\Type\SearchFilterTypeInterface;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

class FiltrationDataType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /**
         * @var DataTableInterface $dataTable
         */
        $dataTable = $options['data_table'];

        foreach ($dataTable->getFilters() as $filter) {
            $builder->add(
                $filter->getFormName(),
                FilterDataType::class,
                $filter->getFormOptions()
                + [
                    'getter' => static fn (FiltrationData $filtrationData) => $filtrationData->getFilterData($filter),
                    'setter' => static fn (
                        FiltrationData $filtrationData,
                        FilterData $filterData,
                    ) => $filtrationData->setFilterData($filter, $filterData),
                ],
            );
        }
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        /**
         * @var DataTableInterface $dataTable
         */
        $dataTable = $options['data_table'];

        /** @var string $id */
        $id = $view->vars['id'];

        $this->applyFormAttributeRecursively($view, $id);
        $this->setAttribute($view, 'id', $id);

        $searchFields = [];

        foreach ($dataTable->getFilters() as $filter) {
            $formName = $filter->getFormName();
            $filterFormView = $view->children[$formName] ?? null;

            if ($filterFormView === null) {
                continue;
            }

            $filterInnerType = $filter->getConfig()->getType()->getInnerType();

            if ($filterInnerType instanceof SearchFilterTypeInterface) {
                $searchFields[$formName] = $filterFormView;

                unset($view[$formName]);
            }
        }

        $view->vars['search_fields'] = $searchFields;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'method' => 'GET',
                'data_class' => FiltrationData::class,
                'csrf_protection' => false,
            ])
            ->setRequired('data_table')
            ->setAllowedTypes('data_table', DataTableInterface::class)
        ;
    }

    private function applyFormAttributeRecursively(FormView $view, string $id): void
    {
        $this->setAttribute($view, 'form', $id);

        foreach ($view->children as $child) {
            $this->applyFormAttributeRecursively($child, $id);
        }
    }

    private function setAttribute(FormView $view, string $name, string $value): void
    {
        /** @var array<string, mixed> $attributes */
        $attributes = $view->vars['attr'];
        $attributes[$name] = $value;

        $view->vars['attr'] = $attributes;
    }
}
