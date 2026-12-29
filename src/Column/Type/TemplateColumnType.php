<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Column\Type;

use Kreyu\Bundle\DataTableBundle\Column\ColumnInterface;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\Util\CallbackUtil;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/column/template
 */
final class TemplateColumnType extends AbstractColumnType
{
    public function buildValueView(ColumnValueView $view, ColumnInterface $column, array $options): void
    {
        /** @var string|callable $templatePath */
        $templatePath = $options['template_path'];

        if (CallbackUtil::isCallback($templatePath)) {
            /** @var string $templatePath */
            $templatePath = $templatePath($view->data, $column);
        }

        /** @var array<array-key, mixed>|callable $templateVars */
        $templateVars = $options['template_vars'];

        if (CallbackUtil::isCallback($templateVars)) {
            /** @var array<array-key, mixed> $templateVars */
            $templateVars = $templateVars($view->data, $column);
        }

        $view->vars = array_merge($view->vars, [
            'template_path' => $templatePath,
            'template_vars' => $templateVars,
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('template', '@KreyuDataTable/column/template.html.twig');

        $resolver
            ->define('template_path')
            ->required()
            ->allowedTypes('string', 'callable')
            ->info('A path to the template that should be rendered.')
        ;

        $resolver
            ->define('template_vars')
            ->default([])
            ->allowedTypes('array', 'callable')
            ->info('An array of variables passed to the template.')
        ;
    }
}
