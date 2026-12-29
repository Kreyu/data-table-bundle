<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Request;

use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

abstract class AbstractUrlGenerator
{
    protected readonly UrlQueryParametersResolverInterface $urlQueryParametersResolver;

    public function __construct(
        protected readonly RequestStack $requestStack,
        protected readonly UrlGeneratorInterface $urlGenerator,
        ?UrlQueryParametersResolverInterface $urlQueryParametersResolver = null,
    ) {
        $this->urlQueryParametersResolver = $urlQueryParametersResolver ?? new UrlQueryParametersResolver(
            $requestStack,
        );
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
     * @invariant Query parameters stay apart from route parameters, or "?id=5" would change the path.
     *            The router takes them in "_query" since Symfony 7.4 and reads "_fragment" as the part after "#".
     *
     * @param array<array-key, mixed>           $queryParameters
     * @param UrlGeneratorInterface::ABSOLUTE_* $referenceType
     */
    protected function generateUrl(
        array $queryParameters,
        int $referenceType = UrlGeneratorInterface::ABSOLUTE_PATH,
    ): string {
        $route = $this->getCurrentRoute();
        $routeParameters = $this->getCurrentRouteParameters();
        $isQueryParameterSupported = Kernel::VERSION_ID >= 70_400;

        unset($queryParameters['_fragment']);

        // @mago-expect analysis:redundant-condition
        if ($isQueryParameterSupported) {
            $parameters = [...$routeParameters, '_query' => $queryParameters];

            return $this->urlGenerator->generate($route, $parameters, $referenceType);
        }

        $url = $this->urlGenerator->generate($route, [...$routeParameters, '_fragment' => ''], $referenceType);
        $queryString = http_build_query($queryParameters, arg_separator: '&', encoding_type: \PHP_QUERY_RFC3986);

        return $queryString === '' ? $url : $url.'?'.$queryString;
    }

    protected function getCurrentRoute(): string
    {
        $route = $this->getCurrentRequest()->attributes->getString('_route');

        if ($route === '') {
            throw new LogicException('Unable to generate URL, the current request has no "_route" attribute.');
        }

        return $route;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getCurrentRouteParameters(): array
    {
        /** @var array<string, mixed> */
        return $this->getCurrentRequest()->attributes->get('_route_params', []);
    }

    protected function getCurrentRequest(): Request
    {
        $request = $this->requestStack->getCurrentRequest();

        if ($request === null) {
            throw new LogicException('Unable to retrieve current request.');
        }

        return $request;
    }
}
