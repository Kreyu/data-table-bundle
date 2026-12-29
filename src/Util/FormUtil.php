<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Util;

use Symfony\Component\Form\FormView;

/**
 * @internal
 */
class FormUtil
{
    public static function getFormName(string $name): string
    {
        return str_replace(search: '.', replace: ':', subject: $name);
    }

    public static function getFormViewValueRecursive(FormView $view): mixed
    {
        $isUncheckedCheckbox = ($view->vars['checked'] ?? null) === false;

        if ($isUncheckedCheckbox) {
            return null;
        }

        $isExpandedChoice = ($view->vars['expanded'] ?? null) === true;

        if ($isExpandedChoice || $view->children === []) {
            return $view->vars['value'];
        }

        $value = [];

        foreach ($view->children as $child) {
            /** @var mixed $childValue */
            $childValue = static::getFormViewValueRecursive($child);

            $isEmptyChildValue = in_array($childValue, [null, '', []], strict: true);

            if ($isEmptyChildValue) {
                continue;
            }

            /** @var string $childName */
            $childName = $child->vars['name'];

            $value[$childName] = $childValue;
        }

        return $value;
    }
}
