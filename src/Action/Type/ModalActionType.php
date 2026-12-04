<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action\Type;

use Kreyu\Bundle\DataTableBundle\Action\ActionInterface;
use Kreyu\Bundle\DataTableBundle\Action\ActionView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class ModalActionType extends AbstractActionType
{
    use ResolvesRowActionClosuresTrait;

    private const SIZES = [null, 'sm', 'lg', 'xl', 'full'];

    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {}

    public function buildView(ActionView $view, ActionInterface $action, array $options): void
    {
        if (null === $options['href'] && null === $options['route']) {
            throw new LogicException('No "route" or "href" provided.');
        }

        $columnValueView = $view->parent;
        $closureOptionNames = ['href', 'route', 'route_params'];

        if ($columnValueView instanceof ColumnValueView) {
            $options = $this->resolveRowActionClosures($options, $closureOptionNames, $columnValueView);
        }

        foreach ($closureOptionNames as $optionName) {
            if ($options[$optionName] instanceof \Closure) {
                throw new LogicException(sprintf(
                    'Closure used for option "%s", but it\'s only available for row actions.',
                    $optionName,
                ));
            }
        }

        /** @var string|null $href */
        $href = $options['href'];

        if ($href === null) {
            /** @var string $route */
            $route = $options['route'];

            /** @var array<string, mixed> $routeParameters */
            $routeParameters = $options['route_params'];

            $href = $this->urlGenerator->generate($route, $routeParameters);
        }

        $view->vars = array_replace($view->vars, [
            'href' => $href,
            'size' => $options['size'],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->define('route')
            ->default(null)
            ->allowedTypes('null', 'string', \Closure::class)
        ;

        $resolver
            ->define('route_params')
            ->allowedTypes('array', \Closure::class)
            ->default([])
        ;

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
