<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Twig;

use Kreyu\Bundle\DataTableBundle\Column\ColumnHeaderView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Twig\Environment;
use Twig\Error\Error as TwigError;
use Twig\Error\LoaderError;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/theming
 */
interface ColumnTemplateResolverInterface
{
    /**
     * @throws LoaderError if no candidate template exists
     * @throws TwigError if a theme fails to load
     */
    public function resolve(Environment $environment, ColumnHeaderView|ColumnValueView $view): string;

    /**
     * @throws \InvalidArgumentException if the template is outside the column template directories
     */
    public function getColumnTemplateName(string $template): string;

    /**
     * @param list<string> $themes
     *
     * @return list<string>
     *
     * @throws \InvalidArgumentException if the template is outside the column template directories
     * @throws TwigError if a theme fails to load
     */
    public function getCandidates(Environment $environment, string $template, array $themes): array;

    /**
     * @param list<string> $themes
     *
     * @throws TwigError if a theme fails to load
     */
    public function resolveParent(Environment $environment, string $template, string $caller, array $themes): string;
}
