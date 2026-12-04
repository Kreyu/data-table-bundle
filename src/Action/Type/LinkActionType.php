<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action\Type;

use Kreyu\Bundle\DataTableBundle\Action\ActionInterface;
use Kreyu\Bundle\DataTableBundle\Action\ActionView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class LinkActionType extends AbstractActionType
{
    use ResolvesActionUrlTrait;

    public function __construct(?UrlGeneratorInterface $urlGenerator = null)
    {
        $this->urlGenerator = $urlGenerator;
    }

    public function buildView(ActionView $view, ActionInterface $action, array $options): void
    {
        $href = $this->resolveActionUrl($view, $options, 'href');
        $columnValueView = $view->parent;

        if ($columnValueView instanceof ColumnValueView) {
            $options = $this->resolveRowActionClosures($options, ['target'], $columnValueView);
        }

        $view->vars = array_replace($view->vars, [
            'href' => $href ?? '#',
            'target' => $options['target'],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'href' => null,
                'target' => null,
            ])
            ->setAllowedTypes('href', ['null', 'string', \Closure::class])
            ->setAllowedTypes('target', ['null', 'string', \Closure::class])
        ;

        $this->defineRouteOptions($resolver);
    }
}
