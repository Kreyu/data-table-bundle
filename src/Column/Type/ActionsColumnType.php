<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Column\Type;

use Kreyu\Bundle\DataTableBundle\Action\ActionBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Action\ActionContext;
use Kreyu\Bundle\DataTableBundle\Action\ActionInterface;
use Kreyu\Bundle\DataTableBundle\Action\Type\ActionTypeInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnHeaderView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * Added automatically once a row action exists.
 * Call {@see DataTableBuilderInterface::addRowAction()} instead of adding it yourself.
 *
 * @see https://data-table-bundle.swroblewski.pl/reference/types/column/actions
 */
final class ActionsColumnType extends AbstractColumnType
{
    public function buildColumn(ColumnBuilderInterface $builder, array $options): void
    {
        $builder->setAttribute('action_prototypes', new \ArrayObject());
    }

    public function buildValueView(ColumnValueView $view, ColumnInterface $column, array $options): void
    {
        /** @var array<string, array<array-key, mixed>|ActionBuilderInterface|ActionInterface> $actionDefinitions */
        $actionDefinitions = $options['actions'];

        $actions = [];

        foreach ($actionDefinitions as $name => $actionDefinition) {
            $action = $this->resolveAction($name, $actionDefinition, $view, $column);

            if ($action === null) {
                continue;
            }

            $action->setDataTable($column->getDataTable());

            $actions[$name] = $action->createView($view);
        }

        $view->vars['actions'] = $actions;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('template', '@KreyuDataTable/column/actions.html.twig');

        $resolver
            ->define('actions')
            ->default([])
            ->allowedTypes('array[]', ActionBuilderInterface::class.'[]', ActionInterface::class.'[]')
            ->info('An array of actions to render in the column.')
            ->normalize(
                /**
                 * @param array<array-key, array<array-key, mixed>|ActionBuilderInterface|ActionInterface> $value
                 *
                 * @return array<array-key, array<array-key, mixed>|ActionBuilderInterface|ActionInterface>
                 */
                static function (Options $options, array $value): array {
                    ($resolver = new OptionsResolver())
                        ->setRequired([
                            'type',
                        ])
                        ->setDefaults([
                            'type_options' => [],
                            'visible' => true,
                        ])
                        ->setAllowedTypes('type', ['string'])
                        ->setAllowedTypes('type_options', ['array'])
                        ->setAllowedTypes('visible', ['bool', 'callable'])
                        ->setInfo('type', 'Fully-qualified class name of the action type.')
                        ->setInfo('type_options', 'Options passed to the action type.')
                        ->setInfo('visible', 'Whether the action is visible.')
                    ;

                    foreach ($value as $name => $action) {
                        if (!is_array($action)) {
                            continue;
                        }

                        $value[$name] = $resolver->resolve($action);
                    }

                    return $value;
                },
            )
        ;

        $resolver->setDefaults([
            'label' => new TranslatableMessage('Actions', domain: 'KreyuDataTable'),
            'export' => false,
            'property_path' => false,
        ]);
    }

    /**
     * @param array<array-key, mixed>|ActionBuilderInterface|ActionInterface $action
     */
    private function resolveAction(
        string $name,
        array|ActionBuilderInterface|ActionInterface $action,
        ColumnHeaderView|ColumnValueView $view,
        ColumnInterface $column,
    ): ?ActionInterface {
        if ($action instanceof ActionInterface) {
            return $action;
        }

        if ($action instanceof ActionBuilderInterface) {
            return $action->getAction();
        }

        /** @var bool|callable(mixed): bool $visible */
        $visible = $action['visible'];

        if ($view instanceof ColumnValueView && is_callable($visible)) {
            $visible = $visible($view->value);
        }

        if (!$visible) {
            return null;
        }

        /** @var \ArrayObject<string, ActionInterface> $prototypes */
        $prototypes = $column->getConfig()->getAttribute('action_prototypes');

        return $prototypes[$name] ??= $this->createAction($name, $action, $column);
    }

    /**
     * @param array<array-key, mixed> $action
     */
    private function createAction(string $name, array $action, ColumnInterface $column): ActionInterface
    {
        /** @var class-string<ActionTypeInterface> $type */
        $type = $action['type'];

        /** @var array<array-key, mixed> $typeOptions */
        $typeOptions = $action['type_options'];

        $actionFactory = $column->getDataTable()->getConfig()->getActionFactory();

        return $actionFactory
            ->createNamedBuilder($name, $type, $typeOptions)
            ->setContext(ActionContext::Row)
            ->getAction()
        ;
    }
}
