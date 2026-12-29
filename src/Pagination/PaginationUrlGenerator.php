<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Pagination;

use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Request\AbstractUrlGenerator;
use Kreyu\Bundle\DataTableBundle\Request\UrlQueryParametersResolverInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class PaginationUrlGenerator extends AbstractUrlGenerator implements PaginationUrlGeneratorInterface
{
    public const CURSOR_LINK_LIFETIME = 'P1D';
    public const SIGNATURE_HASH_PARAMETER = '_kreyu_hash';
    public const SIGNATURE_EXPIRATION_PARAMETER = '_kreyu_expiration';

    public function __construct(
        RequestStack $requestStack,
        UrlGeneratorInterface $urlGenerator,
        private readonly ?UriSigner $uriSigner = null,
        ?UrlQueryParametersResolverInterface $urlQueryParametersResolver = null,
    ) {
        parent::__construct($requestStack, $urlGenerator, $urlQueryParametersResolver);
    }

    public function generate(DataTableView $dataTableView, int $page): string
    {
        $queryParameters = $this->urlQueryParametersResolver->resolve($dataTableView);

        /** @var string $pageParameterName */
        $pageParameterName = $dataTableView->vars['page_parameter_name'];

        $queryParameters[$pageParameterName] = $page;

        $uriSigner = $this->uriSigner;

        if ($uriSigner === null) {
            return $this->generateUrl($queryParameters);
        }

        $cursor = $this->getCursorForPage($dataTableView, $page);

        if ($cursor === null) {
            return $this->generateUrl($queryParameters);
        }

        /** @var string $cursorParameterName */
        $cursorParameterName = $dataTableView->vars['cursor_parameter_name'];

        $queryParameters[$cursorParameterName] = $cursor;

        $url = $this->generateUrl($queryParameters, UrlGeneratorInterface::ABSOLUTE_URL);

        return $uriSigner->sign($url, new \DateInterval(self::CURSOR_LINK_LIFETIME));
    }

    private function getCursorForPage(DataTableView $dataTableView, int $page): ?string
    {
        $pagination = $dataTableView->pagination;

        if ($pagination === null) {
            return null;
        }

        /** @var int $currentPageNumber */
        $currentPageNumber = $pagination->vars['current_page_number'];

        /** @var string|null $nextPageCursor */
        $nextPageCursor = $pagination->vars['next_page_cursor'] ?? null;

        /** @var string|null $previousPageCursor */
        $previousPageCursor = $pagination->vars['previous_page_cursor'] ?? null;

        $isNextPage = $page === ($currentPageNumber + 1);

        if ($isNextPage) {
            return $nextPageCursor;
        }

        $isPreviousPage = $page === ($currentPageNumber - 1);

        if (!$isPreviousPage) {
            return null;
        }

        $isFirstPage = $page <= PaginationInterface::DEFAULT_PAGE;

        if ($isFirstPage) {
            return null;
        }

        return $previousPageCursor;
    }
}
