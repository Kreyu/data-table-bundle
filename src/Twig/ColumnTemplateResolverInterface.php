<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Twig;

use Kreyu\Bundle\DataTableBundle\Column\ColumnHeaderView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Twig\Environment;
use Twig\Error\LoaderError;

interface ColumnTemplateResolverInterface
{
    /**
     * @throws \LogicException
     * @throws LoaderError if no candidate template exists
     */
    public function resolve(Environment $environment, ColumnHeaderView|ColumnValueView $view): string;

    /**
     * @param list<string> $themes
     *
     * @return list<string>
     *
     * @throws \LogicException
     */
    public function getTemplatePaths(Environment $environment, array $themes): array;
}
