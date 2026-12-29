<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action;

use Kreyu\Bundle\DataTableBundle\Column\ColumnHeaderView;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Request\AbstractUrlGenerator;
use Kreyu\Bundle\DataTableBundle\Request\UrlQueryParametersResolverInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class BatchSelectionUrlGenerator extends AbstractUrlGenerator implements BatchSelectionUrlGeneratorInterface
{
    public function __construct(
        RequestStack $requestStack,
        UrlGeneratorInterface $urlGenerator,
        private readonly ?TokenStorageInterface $tokenStorage = null,
        ?UrlQueryParametersResolverInterface $urlQueryParametersResolver = null,
    ) {
        parent::__construct($requestStack, $urlGenerator, $urlQueryParametersResolver);
    }

    public function generate(DataTableView $dataTableView): ?string
    {
        $isSelectAllEnabled = $dataTableView->vars['batch_select_all_enabled'] === true;

        if (!$isSelectAllEnabled) {
            return null;
        }

        $isGetPage = $this->requestStack->getCurrentRequest()?->isMethod(Request::METHOD_GET) === true;

        if (!$isGetPage) {
            return null;
        }

        $hasMorePages = $this->hasMorePages($dataTableView);

        if (!$hasMorePages) {
            return null;
        }

        /** @var string $selectAllParameterName */
        $selectAllParameterName = $dataTableView->vars['select_all_parameter_name'];

        $queryParameters = $this->urlQueryParametersResolver->resolve($dataTableView);
        $queryParameters[$selectAllParameterName] = 1;

        return $this->generateUrl($queryParameters);
    }

    public function generateKey(DataTableView $dataTableView): string
    {
        $request = $this->requestStack->getCurrentRequest();

        return hash('sha256', serialize([
            $this->tokenStorage?->getToken()?->getUserIdentifier(),
            $request?->getBaseUrl(),
            $request?->getPathInfo(),
            $dataTableView->vars['data_table_type'],
            $dataTableView->vars['name'],
            $this->getIdentifierNames($dataTableView),
            $dataTableView->vars['batch_selection_scope'],
        ]));
    }

    private function hasMorePages(DataTableView $dataTableView): bool
    {
        $pagination = $dataTableView->pagination;

        if ($pagination === null) {
            return false;
        }

        return $pagination->vars['has_previous_page'] === true || $pagination->vars['has_next_page'] === true;
    }

    /**
     * @return array<string, mixed> column name → the "identifier_name" option of its checkbox column type
     */
    private function getIdentifierNames(DataTableView $dataTableView): array
    {
        $columnHeaderViews = $dataTableView->headerRow->children ?? [];

        return array_filter(
            array_map(
                static fn (ColumnHeaderView $columnHeaderView): mixed => (
                    $columnHeaderView->vars['identifier_name'] ?? null
                ),
                $columnHeaderViews,
            ),
            static fn (mixed $identifierName): bool => $identifierName !== null,
        );
    }
}
