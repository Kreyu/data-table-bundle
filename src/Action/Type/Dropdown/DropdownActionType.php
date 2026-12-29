<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action\Type\Dropdown;

use Kreyu\Bundle\DataTableBundle\Action\ActionBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Action\ActionInterface;
use Kreyu\Bundle\DataTableBundle\Action\ActionView;
use Kreyu\Bundle\DataTableBundle\Action\Type\AbstractActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\ResolvesRowActionClosuresTrait;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\Exception\UnexpectedTypeException;
use Kreyu\Bundle\DataTableBundle\Util\CallbackUtil;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/action/dropdown
 */
final class DropdownActionType extends AbstractActionType
{
    use ResolvesRowActionClosuresTrait;

    public function buildView(ActionView $view, ActionInterface $action, array $options): void
    {
        $itemActions = [];

        /** @var iterable<object> $itemActionBuilders */
        $itemActionBuilders = $this->resolveItemActionBuilders($options['actions'], $view);

        foreach ($itemActionBuilders as $itemActionBuilder) {
            if (!$itemActionBuilder instanceof ActionBuilderInterface) {
                throw new UnexpectedTypeException($itemActionBuilder, ActionBuilderInterface::class);
            }

            $itemActionBuilder->setContext($action->getConfig()->getContext());

            $itemAction = $itemActionBuilder->getAction();
            $itemAction->setDataTable($action->getDataTable());

            $itemActions[] = $this->createItemView($itemAction, $view, $action->getName());
        }

        $view->vars = array_replace($view->vars, [
            'actions' => $itemActions,
            'with_caret' => $options['with_caret'],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefault('confirmation', false)
            ->setAllowedValues('confirmation', false)
            ->setInfo(
                'confirmation',
                'Dropdown actions only open their menu, set "confirmation" on the items in "actions" instead',
            )
        ;

        $resolver
            ->define('actions')
            ->allowedTypes(ActionBuilderInterface::class.'[]', 'callable')
            ->required()
            ->info('The actions to display in the dropdown, or a callable that returns them.')
        ;

        $resolver
            ->define('with_caret')
            ->default(true)
            ->allowedTypes('bool')
            ->info('Whether to display a caret next to the dropdown label.')
        ;
    }

    /**
     * @return iterable<mixed>
     */
    private function resolveItemActionBuilders(mixed $actions, ActionView $view): iterable
    {
        if (CallbackUtil::isCallback($actions)) {
            /** @var bool $isDropdownVisible */
            $isDropdownVisible = $view->vars['visible'];

            if (!$isDropdownVisible) {
                return [];
            }

            /** @var mixed $actions */
            $actions = $view->parent instanceof ColumnValueView
                ? $this->callRowActionClosure($actions(...), $view->parent)
                : $actions();
        }

        if (!is_iterable($actions)) {
            throw new UnexpectedTypeException($actions, 'iterable');
        }

        return $actions;
    }

    private function createItemView(
        ActionInterface $itemAction,
        ActionView $dropdownView,
        string $dropdownName,
    ): ActionView {
        $itemConfig = $itemAction->getConfig();
        $itemType = $itemConfig->getType();

        $itemView = $itemType->createView($itemAction, $dropdownView->parent);
        $itemView->vars['dropdown_name'] = $dropdownName;

        $itemType->buildView($itemView, $itemAction, $itemConfig->getOptions());

        return $itemView;
    }
}
