<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action\Type;

use Kreyu\Bundle\DataTableBundle\Action\ActionBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Action\ActionContext;
use Kreyu\Bundle\DataTableBundle\Action\ActionInterface;
use Kreyu\Bundle\DataTableBundle\Action\ActionView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\Label\LabelContext;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/action/action
 */
final class ActionType implements ActionTypeInterface
{
    use ResolvesRowActionClosuresTrait;

    private const CLOSURE_OPTIONS = [
        'label',
        'translation_domain',
        'translation_parameters',
        'block_prefix',
        'attr',
        'icon',
        'icon_attr',
        'icon_only',
        'confirmation',
        'variant',
        'disabled',
        'disabled_reason',
    ];

    public function buildAction(ActionBuilderInterface $builder, array $options = []): void {}

    public function buildView(ActionView $view, ActionInterface $action, array $options): void
    {
        $options = $this->resolveRowActionClosures($options, ['visible'], $view);
        $context = $action->getConfig()->getContext();

        $view->vars = array_replace($view->vars, [
            'data_table' => $view->getDataTable(),
            'name' => $action->getName(),
            'block_prefixes' => $action->getConfig()->getType()->getBlockPrefixHierarchy(),
            'context' => $context,
            'batch' => $context === ActionContext::Batch,
            'visible' => $options['visible'],
        ]);

        if ($options['visible'] !== false) {
            $this->buildVisibleView($view, $action, $options);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'label' => null,
                'translation_domain' => null,
                'translation_parameters' => [],
                'block_prefix' => null,
                'attr' => [],
                'icon' => null,
                'icon_attr' => [],
                'icon_only' => false,
                'confirmation' => null,
                'visible' => true,
                'variant' => null,
                'disabled' => false,
                'disabled_reason' => null,
            ])
            ->setAllowedTypes('label', ['null', 'bool', 'string', \Closure::class, TranslatableInterface::class])
            ->setAllowedTypes('translation_domain', ['null', 'bool', 'string', \Closure::class])
            ->setAllowedValues('translation_domain', static fn (mixed $value): bool => $value !== true)
            ->setAllowedTypes('translation_parameters', ['array', \Closure::class])
            ->setAllowedTypes('block_prefix', ['null', 'string', \Closure::class])
            ->setAllowedTypes('attr', ['array', \Closure::class])
            ->setAllowedTypes('icon', ['null', 'string', \Closure::class])
            ->setAllowedTypes('icon_attr', ['array', \Closure::class])
            ->setAllowedTypes('icon_only', ['bool', \Closure::class])
            ->setAllowedTypes('confirmation', ['null', 'bool', 'array', \Closure::class])
            ->setAllowedTypes('visible', ['bool', \Closure::class])
            ->setAllowedTypes('variant', ['null', 'string', \Closure::class])
            ->setAllowedTypes('disabled', ['bool', \Closure::class])
            ->setAllowedTypes('disabled_reason', ['null', 'string', TranslatableInterface::class, \Closure::class])
        ;
    }

    public function getBlockPrefix(): string
    {
        return 'action';
    }

    public function getParent(): ?string
    {
        return null;
    }

    private function getIdentifier(ActionView $view, ActionInterface $action): string
    {
        /** @var string $dataTableName */
        $dataTableName = $view->getDataTable()->vars['name'];

        $identifierParts = [
            $dataTableName,
            $action->getConfig()->getContext()->value.'-action',
        ];

        /** @var string|null $dropdownName */
        $dropdownName = $view->vars['dropdown_name'] ?? null;

        if ($dropdownName !== null) {
            $identifierParts[] = $dropdownName;
        }

        $identifierParts[] = $action->getName();

        if ($view->parent instanceof ColumnValueView) {
            $identifierParts[] = $view->parent->parent->index;
        }

        return implode('--', $identifierParts);
    }

    /**
     * @param array<array-key, mixed> $options
     */
    private function buildVisibleView(ActionView $view, ActionInterface $action, array $options): void
    {
        $options = $this->resolveRowActionClosures($options, self::CLOSURE_OPTIONS, $view);
        $identifier = $this->getIdentifier($view, $action);

        /** @var bool|array<string, mixed> $confirmation */
        $confirmation = $options['confirmation'] ?? $view->vars['batch'];

        if ($confirmation !== false) {
            $confirmation = $this->resolveConfirmationOption($confirmation);
            $confirmation['identifier'] = $identifier;
        }

        /** @var string|null $blockPrefix */
        $blockPrefix = $options['block_prefix'];

        /** @var list<string> $blockPrefixes */
        $blockPrefixes = $view->vars['block_prefixes'];

        if ($blockPrefix !== null) {
            array_unshift($blockPrefixes, $blockPrefix);
        }

        $labelStrategy = $action->getDataTable()->getConfig()->getLabelStrategy();
        $hasIcon = $options['icon'] !== null && $options['icon'] !== '';

        $view->vars = array_replace($view->vars, [
            'identifier' => $identifier,
            'block_prefixes' => $blockPrefixes,
            'label' => $options['label'] ?? $labelStrategy->getLabel($action->getName(), LabelContext::Action),
            'translation_domain' => $options['translation_domain'] ?? $view->getDataTable()->vars['translation_domain'],
            'translation_parameters' => $options['translation_parameters'],
            'attr' => $options['attr'],
            'icon' => $options['icon'],
            'icon_attr' => $options['icon_attr'],
            'icon_only' => $options['icon_only'] === true && $hasIcon,
            'confirmation' => $confirmation,
            'variant' => $options['variant'],
            'disabled' => $options['disabled'],
            'disabled_reason' => $options['disabled_reason'],
        ]);
    }

    /**
     * @param bool|array<string, mixed> $confirmation
     *
     * @return array<array-key, mixed>
     */
    private function resolveConfirmationOption(bool|array $confirmation): array
    {
        $confirmation = is_array($confirmation) ? $confirmation : [];

        $optionsResolver = (new OptionsResolver())
            ->setDefaults([
                'translation_domain' => 'KreyuDataTable',
                'label_title' => 'Action confirmation',
                'label_description' => 'Are you sure you want to execute this action?',
                'label_confirm' => 'Confirm',
                'label_cancel' => 'Cancel',
                'type' => 'danger',
            ])
            ->setAllowedTypes('translation_domain', ['null', 'string'])
            ->setAllowedTypes('label_title', ['null', 'string', TranslatableInterface::class])
            ->setAllowedTypes('label_description', ['null', 'string', TranslatableInterface::class])
            ->setAllowedTypes('label_confirm', ['null', 'string', TranslatableInterface::class])
            ->setAllowedTypes('label_cancel', ['null', 'string', TranslatableInterface::class])
            ->setAllowedTypes('type', ['null', 'string'])
            ->setAllowedValues('type', [null, 'danger', 'warning', 'info'])
        ;

        return $optionsResolver->resolve($confirmation);
    }
}
