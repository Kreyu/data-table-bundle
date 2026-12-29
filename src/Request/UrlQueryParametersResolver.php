<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Request;

use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationUrlGenerator;
use Symfony\Component\HttpFoundation\RequestStack;

final class UrlQueryParametersResolver implements UrlQueryParametersResolverInterface
{
    public function __construct(
        private readonly RequestStack $requestStack,
    ) {}

    public function resolve(DataTableView $dataTableView, array $except = []): array
    {
        $queryParameters = $this->requestStack->getCurrentRequest()?->query->all() ?? [];

        unset(
            $queryParameters[PaginationUrlGenerator::SIGNATURE_HASH_PARAMETER],
            $queryParameters[PaginationUrlGenerator::SIGNATURE_EXPIRATION_PARAMETER],
        );

        /** @var string|null $cursorParameterName */
        $cursorParameterName = $dataTableView->vars['cursor_parameter_name'] ?? null;

        if ($cursorParameterName !== null) {
            unset($queryParameters[$cursorParameterName]);
        }

        /** @var string|null $selectAllParameterName */
        $selectAllParameterName = $dataTableView->vars['select_all_parameter_name'] ?? null;

        if ($selectAllParameterName !== null) {
            unset($queryParameters[$selectAllParameterName]);
        }

        /** @var array<array-key, mixed> $urlQueryParameters */
        $urlQueryParameters = $dataTableView->vars['url_query_parameters'] ?? [];

        $parameters = array_replace_recursive($queryParameters, $urlQueryParameters);

        return array_diff_key($parameters, array_flip($except));
    }
}
