<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Filter\Form;

use Symfony\Component\Form\ChoiceList\ChoiceListInterface;
use Symfony\Component\Form\ChoiceList\View\ChoiceGroupView;
use Symfony\Component\Form\ChoiceList\View\ChoiceView;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * @internal
 */
final class ChoiceLabelUtil
{
    /**
     * Returns the labels that the choice field shows for the given data, or null for any other field.
     * Values that aren't among the choices anymore stay as they are, except objects without a string form.
     *
     * @return list<scalar|\Stringable|TranslatableInterface>|null
     */
    public static function getLabels(FormInterface $field, FormView $fieldView, mixed $data): ?array
    {
        /** @var mixed $choiceList */
        $choiceList = $field->getConfig()->getAttribute('choice_list');

        if (!$choiceList instanceof ChoiceListInterface) {
            return null;
        }

        foreach ($field->getConfig()->getModelTransformers() as $modelTransformer) {
            /** @var mixed $data */
            $data = $modelTransformer->transform($data);
        }

        $isMultiple = $field->getConfig()->getOption('multiple') === true;
        $selectedChoices = [];

        /** @var mixed $choice */
        foreach ($isMultiple && is_iterable($data) ? $data : [$data] as $choice) {
            $selectedChoices[] = $choice;
        }

        $selectedValues = $choiceList->getValuesForChoices($selectedChoices);

        /** @var bool|string|null $translationDomain */
        $translationDomain = $fieldView->vars['choice_translation_domain'];

        /** @var iterable<ChoiceGroupView|ChoiceView> $choices */
        $choices = $fieldView->vars['choices'];

        /** @var iterable<ChoiceGroupView|ChoiceView> $preferredChoices */
        $preferredChoices = $fieldView->vars['preferred_choices'];

        $labels = self::collectLabels($choices, $translationDomain);
        $labels += self::collectLabels($preferredChoices, $translationDomain);
        $selectedLabels = array_values(array_intersect_key($labels, array_flip($selectedValues)));

        if ($selectedLabels !== []) {
            return $selectedLabels;
        }

        /** @var mixed $choice */
        foreach ($selectedChoices as $choice) {
            if (is_scalar($choice) || $choice instanceof \Stringable) {
                $selectedLabels[] = $choice;
            }
        }

        return $selectedLabels;
    }

    /**
     * @param iterable<ChoiceGroupView|ChoiceView> $choices
     *
     * @return array<array-key, string|TranslatableInterface>
     */
    private static function collectLabels(iterable $choices, bool|string|null $translationDomain): array
    {
        $labels = [];

        foreach ($choices as $choice) {
            if ($choice instanceof ChoiceGroupView) {
                $labels += self::collectLabels($choice, $translationDomain);

                continue;
            }

            $labels[$choice->value] = self::createLabel($choice, $translationDomain);
        }

        return $labels;
    }

    private static function createLabel(
        ChoiceView $choice,
        bool|string|null $translationDomain,
    ): string|TranslatableInterface {
        if ($choice->label === false) {
            return $choice->value;
        }

        if ($choice->label instanceof TranslatableInterface) {
            return $choice->label;
        }

        if ($translationDomain === false) {
            return self::trimIndentation($choice->label);
        }

        return new TranslatableMessage(
            $choice->label,
            $choice->labelTranslationParameters,
            is_string($translationDomain) ? $translationDomain : null,
        );
    }

    /**
     * @invariant Choice trees indent their labels with non-breaking spaces, which trim() would cut mid-character.
     */
    private static function trimIndentation(string $label): string
    {
        return preg_replace('/^\s+|\s+$/u', replacement: '', subject: $label) ?? $label;
    }
}
