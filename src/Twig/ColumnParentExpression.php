<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Twig;

use Twig\Compiler;
use Twig\Node\Expression\AbstractExpression;

final class ColumnParentExpression extends AbstractExpression
{
    public function __construct(string $template, string $caller, int $lineno)
    {
        parent::__construct([], ['template' => $template, 'caller' => $caller], $lineno);
    }

    public function compile(Compiler $compiler): void
    {
        $compiler
            ->raw('$this->env->getExtension(')
            ->repr(DataTableExtension::class)
            ->raw(')->resolveColumnParent($this->env, $context, ')
            ->repr($this->getAttribute('template'))
            ->raw(', ')
            ->repr($this->getAttribute('caller'))
            ->raw(')')
        ;
    }
}
