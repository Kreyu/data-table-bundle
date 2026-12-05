<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Twig;

use Twig\Environment;
use Twig\Node\Expression\ConstantExpression;
use Twig\Node\ModuleNode;
use Twig\Node\Node;
use Twig\NodeVisitor\NodeVisitorInterface;

final class ColumnParentNodeVisitor implements NodeVisitorInterface
{
    private const BUNDLE_TEMPLATE_PREFIXES = ['@KreyuDataTable/', '@!KreyuDataTable/'];

    public function enterNode(Node $node, Environment $env): Node
    {
        return $node;
    }

    public function leaveNode(Node $node, Environment $env): Node
    {
        if (!$node instanceof ModuleNode) {
            return $node;
        }

        $hasParent = $node->hasNode('parent');

        if (!$hasParent) {
            return $node;
        }

        $parent = $node->getNode('parent');

        if (!$parent instanceof ConstantExpression) {
            return $node;
        }

        /** @var mixed $parentName */
        $parentName = $parent->getAttribute('value');

        if (!is_string($parentName)) {
            return $node;
        }

        $isColumnTemplateParent = str_starts_with($parentName, ColumnTemplateResolver::BUNDLE_COLUMN_DIRECTORY);

        if (!$isColumnTemplateParent) {
            return $node;
        }

        $templateName = $node->getSourceContext()?->getName() ?? '';

        foreach (self::BUNDLE_TEMPLATE_PREFIXES as $bundleTemplatePrefix) {
            $isBundleTemplate = str_starts_with($templateName, $bundleTemplatePrefix);

            if ($isBundleTemplate) {
                return $node;
            }
        }

        $node->setNode('parent', new ColumnParentExpression($parentName, $templateName, $parent->getTemplateLine()));

        return $node;
    }

    public function getPriority(): int
    {
        return 0;
    }
}
