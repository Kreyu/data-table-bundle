<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action\Type;

use Kreyu\Bundle\DataTableBundle\Action\ActionInterface;
use Kreyu\Bundle\DataTableBundle\Action\ActionView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/action/row-details
 * @see https://data-table-bundle.swroblewski.pl/docs/features/row-details
 */
final class RowDetailsActionType extends AbstractActionType
{
    private const STIMULUS_CONTROLLER = 'kreyu--data-table-bundle--row-details';

    public function buildView(ActionView $view, ActionInterface $action, array $options): void
    {
        /** @var array<string, mixed> $attr */
        $attr = $view->vars['attr'];

        /** @var string $identifier */
        $identifier = $view->vars['identifier'];

        $view->vars = array_replace($view->vars, [
            'tag' => 'button',
            'href' => null,
            'target' => null,
            'attr' => array_replace(['data-testid' => 'kreyu-'.$identifier], $attr, [
                'type' => 'button',
                'aria-expanded' => 'false',
                'aria-controls' => $this->getRowDetailsId($view, $action),
                'data-controller' => self::STIMULUS_CONTROLLER,
                'data-action' => self::STIMULUS_CONTROLLER.'#toggle',
            ]),
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefault('label', new TranslatableMessage('Details', domain: 'KreyuDataTable'))
            ->setDefault('confirmation', false)
            ->setAllowedValues('confirmation', false)
            ->setInfo(
                'confirmation',
                'Row details actions only open and close the details row, remove the option',
            )
        ;
    }

    public function getParent(): string
    {
        return ButtonActionType::class;
    }

    private function getRowDetailsId(ActionView $view, ActionInterface $action): string
    {
        $columnValueView = $view->parent;

        /** @var array{id: string}|null $rowDetails */
        $rowDetails = $columnValueView instanceof ColumnValueView
            ? $columnValueView->parent->vars['row_details'] ?? null
            : null;

        if ($rowDetails === null) {
            throw new LogicException(sprintf(
                'The "%s" action works only as a row action of a data table with the "row_details" option.',
                $action->getName(),
            ));
        }

        return $rowDetails['id'];
    }
}
