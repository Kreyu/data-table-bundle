<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action\Type;

use Kreyu\Bundle\DataTableBundle\Action\ActionInterface;
use Kreyu\Bundle\DataTableBundle\Action\ActionView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/action/link
 */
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
        $options = $this->resolveRowActionClosures($options, ['target'], $view);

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
