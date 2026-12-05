<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action\Type;

use Kreyu\Bundle\DataTableBundle\Action\ActionInterface;
use Kreyu\Bundle\DataTableBundle\Action\ActionView;
use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/action/modal
 */
final class ModalActionType extends AbstractActionType
{
    use ResolvesActionUrlTrait;

    private const SIZES = [null, 'sm', 'lg', 'xl', 'full'];

    public function __construct(UrlGeneratorInterface $urlGenerator)
    {
        $this->urlGenerator = $urlGenerator;
    }

    public function buildView(ActionView $view, ActionInterface $action, array $options): void
    {
        if ($options['href'] === null && $options['route'] === null) {
            throw new LogicException('No "route" or "href" provided.');
        }

        $view->vars = array_replace($view->vars, [
            'href' => $this->resolveActionUrl($view, $options, 'href'),
            'size' => $options['size'],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $this->defineRouteOptions($resolver);

        $resolver
            ->define('href')
            ->default(null)
            ->allowedTypes('null', 'string', \Closure::class)
        ;

        $resolver
            ->define('size')
            ->default(null)
            ->allowedValues(...self::SIZES)
        ;
    }
}
