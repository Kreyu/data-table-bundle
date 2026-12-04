<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Request;

use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

abstract class AbstractUrlGenerator
{
    private readonly UrlQueryParametersResolverInterface $urlQueryParametersResolver;

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly UrlGeneratorInterface $urlGenerator,
        ?UrlQueryParametersResolverInterface $urlQueryParametersResolver = null,
    ) {
        $this->urlQueryParametersResolver = $urlQueryParametersResolver ?? new UrlQueryParametersResolver(
            $requestStack,
        );
    }

    /**
     * @return array<array-key, mixed>
     */
    protected function getUrlParameters(DataTableView $dataTableView): array
    {
        /** @var array<string, mixed> $routeParameters */
        $routeParameters = $this->getCurrentRequest()->attributes->get('_route_params', []);

        return [...$routeParameters, ...$this->urlQueryParametersResolver->resolve($dataTableView)];
    }

    /**
     * @return array<string, int>
     */
    protected function getFirstPageParameters(DataTableView $dataTableView): array
    {
        /** @var bool $isPaginationEnabled */
        $isPaginationEnabled = $dataTableView->vars['pagination_enabled'] ?? false;

        if (!$isPaginationEnabled) {
            return [];
        }

        /** @var string $pageParameterName */
        $pageParameterName = $dataTableView->vars['page_parameter_name'];

        return [$pageParameterName => 1];
    }

    /**
     * @param array<array-key, mixed>          $parameters
     * @param UrlGeneratorInterface::ABSOLUTE_* $referenceType
     */
    protected function generateUrl(
        array $parameters,
        int $referenceType = UrlGeneratorInterface::ABSOLUTE_PATH,
    ): string {
        $route = $this->getCurrentRequest()->attributes->getString('_route');

        if ($route === '') {
            throw new LogicException('Unable to generate URL, the current request has no "_route" attribute.');
        }

        return $this->urlGenerator->generate($route, $parameters, $referenceType);
    }

    private function getCurrentRequest(): Request
    {
        $request = $this->requestStack->getCurrentRequest();

        if ($request === null) {
            throw new LogicException('Unable to retrieve current request.');
        }

        return $request;
    }
}
