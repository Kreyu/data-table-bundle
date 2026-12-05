<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Twig;

use Twig\Environment;
use Twig\Error\Error as TwigError;
use Twig\Error\RuntimeError;
use Twig\Template;

final class TemplateExtendsChain
{
    /**
     * Returns the template's name, then the names of the templates it extends, nearest first.
     *
     * @param array<string, mixed> $context
     *
     * @return list<string>
     *
     * @throws TwigError if a template in the chain fails to load
     */
    public function get(Environment $environment, string $templateName, array $context = []): array
    {
        $extendsChain = [];
        $template = $environment->load($templateName)->unwrap($environment);

        while ($template !== false) {
            $chainTemplateName = $template->getTemplateName();
            $isCircularChain = in_array($chainTemplateName, $extendsChain, strict: true);

            if ($isCircularChain) {
                break;
            }

            $extendsChain[] = $chainTemplateName;
            $template = $this->findParentTemplate($template, $context);
        }

        return $extendsChain;
    }

    /**
     * @param array<string, mixed> $context
     */
    private function findParentTemplate(Template $template, array $context): Template|false
    {
        try {
            return $template->getParent($context);
        } catch (RuntimeError) {
            return false;
        }
    }
}
