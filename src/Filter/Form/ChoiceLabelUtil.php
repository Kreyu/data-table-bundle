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
     * Returns the labels that the choice field shows for the given data, or no labels for any other field.
     *
     * @return list<string|TranslatableInterface>
     */
    public static function getLabels(FormInterface $field, FormView $fieldView, mixed $data): array
    {
        /** @var mixed $choiceList */
        $choiceList = $field->getConfig()->getAttribute('choice_list');

        if (!$choiceList instanceof ChoiceListInterface) {
            return [];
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

        $labels =
            self::collectLabels($choices, $translationDomain)
            + self::collectLabels(
                $preferredChoices,
                $translationDomain,
            );

        return array_values(array_intersect_key($labels, array_flip($selectedValues)));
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

        if ($choice->label instanceof TranslatableInterface || $translationDomain === false) {
            return $choice->label;
        }

        return new TranslatableMessage(
            $choice->label,
            $choice->labelTranslationParameters,
            is_string($translationDomain) ? $translationDomain : null,
        );
    }
}
