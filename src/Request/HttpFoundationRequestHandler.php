<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Request;

use Kreyu\Bundle\DataTableBundle\Action\ResolvesBatchSelectionTrait;
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\Exception\UnexpectedTypeException;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportData;
use Kreyu\Bundle\DataTableBundle\Filter\FiltrationData;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationInterface;
use Kreyu\Bundle\DataTableBundle\Personalization\PersonalizationData;
use Kreyu\Bundle\DataTableBundle\Sorting\SortingData;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/extensibility
 */
class HttpFoundationRequestHandler implements RequestHandlerInterface
{
    use ResolvesBatchSelectionTrait;

    private const MINIMUM_PER_PAGE = 1;

    /**
     * @invariant One below the integer limit, because queries and links add one to the page, limit and offset.
     */
    private const MAXIMUM_ROW_NUMBER = \PHP_INT_MAX - 1;

    private readonly PropertyAccessorInterface $propertyAccessor;

    public function __construct(
        private readonly ?UriSigner $uriSigner = null,
    ) {
        $this->propertyAccessor = PropertyAccess::createPropertyAccessor();
    }

    public function handle(DataTableInterface $dataTable, mixed $request = null): void
    {
        if ($request === null) {
            return;
        }

        if (!$request instanceof Request) {
            throw new UnexpectedTypeException($request, Request::class);
        }

        $this->handleRequest($dataTable, $request);
    }

    protected function handleRequest(DataTableInterface $dataTable, Request $request): void
    {
        $this->filter($dataTable, $request);
        $this->sort($dataTable, $request);
        $this->personalize($dataTable, $request);
        $this->selectColumnVisibilityGroup($dataTable, $request);
        $this->paginate($dataTable, $request);
        $this->export($dataTable, $request);
        $this->turbo($dataTable, $request);
    }

    protected function filter(DataTableInterface $dataTable, Request $request): void
    {
        if (!$dataTable->getConfig()->isFiltrationEnabled()) {
            return;
        }

        $form = $dataTable->createFiltrationFormBuilder()->getForm();
        $isSubmittedAndValid = $this->submitForm($form, $request);

        if (!$isSubmittedAndValid) {
            $dataTable->setFiltrationForm($form);

            return;
        }

        /** @var FiltrationData $filtrationData */
        $filtrationData = $form->getData();

        $dataTable->filter($filtrationData, persistence: !$this->isSelectAllRequested($dataTable, $request));
    }

    protected function sort(DataTableInterface $dataTable, Request $request): void
    {
        if (!$dataTable->getConfig()->isSortingEnabled()) {
            return;
        }

        $parameterName = $dataTable->getConfig()->getSortParameterName();
        $sortingData = $this->extractQueryParameter($request, $parameterName);

        if (!is_array($sortingData)) {
            return;
        }

        if ($sortingData === []) {
            return;
        }

        $parsedSortingData = SortingData::fromArray($sortingData);

        if ($parsedSortingData->getColumns() === []) {
            return;
        }

        $dataTable->sort($parsedSortingData, persistence: !$this->isSelectAllRequested($dataTable, $request));
    }

    protected function paginate(DataTableInterface $dataTable, Request $request): void
    {
        if (!$dataTable->getConfig()->isPaginationEnabled()) {
            return;
        }

        $isSelectAllRequested = $this->isSelectAllRequested($dataTable, $request);

        if ($isSelectAllRequested) {
            $dataTable->paginate(
                new PaginationData(PaginationInterface::DEFAULT_PAGE, $this->getBatchSelectionLimit() + 1),
                persistence: false,
            );

            return;
        }

        $pageParameterName = $dataTable->getConfig()->getPageParameterName();
        $perPageParameterName = $dataTable->getConfig()->getPerPageParameterName();

        $page = $this->extractQueryParameter($request, $pageParameterName);
        $isPerPageRequested = $this->extractQueryParameter($request, $perPageParameterName) !== null;

        if ($page === null && !$isPerPageRequested) {
            return;
        }

        $isPageNumber = is_string($page);
        $pageNumber = $isPageNumber ? (int) $page : PaginationInterface::DEFAULT_PAGE;
        $perPage = $this->getRequestedPerPage($dataTable, $request);
        $lastPageNumber = intdiv(self::MAXIMUM_ROW_NUMBER, $perPage ?? self::MINIMUM_PER_PAGE);

        $paginationData = new PaginationData(
            max(PaginationInterface::DEFAULT_PAGE, min($pageNumber, $lastPageNumber)),
            $perPage,
        );
        $paginationData->setCursor($this->getSignedCursor($dataTable, $request));

        $dataTable->paginate($paginationData);
    }

    protected function getSignedCursor(DataTableInterface $dataTable, Request $request): ?string
    {
        $isSigned = $this->uriSigner?->checkRequest($request) ?? false;

        if (!$isSigned) {
            return null;
        }

        $cursorParameterName = $dataTable->getConfig()->getCursorParameterName();
        $cursor = $this->extractQueryParameter($request, $cursorParameterName);
        $isStringCursor = is_string($cursor);

        if (!$isStringCursor) {
            return null;
        }

        return $cursor;
    }

    protected function personalize(DataTableInterface $dataTable, Request $request): void
    {
        if (!$dataTable->getConfig()->isPersonalizationEnabled()) {
            return;
        }

        $form = $dataTable->createPersonalizationFormBuilder()->getForm();
        $isSubmittedAndValid = $this->submitForm($form, $request);

        if (!$isSubmittedAndValid) {
            return;
        }

        /** @var PersonalizationData $personalizationData */
        $personalizationData = $form->getData();

        $dataTable->personalize(
            $personalizationData,
            persistence: !$this->isSelectAllRequested($dataTable, $request),
        );
    }

    protected function selectColumnVisibilityGroup(DataTableInterface $dataTable, Request $request): void
    {
        $parameterName = $dataTable->getConfig()->getColumnVisibilityGroupParameterName();
        $columnVisibilityGroup = $this->extractQueryParameter($request, $parameterName);
        $columnVisibilityGroups = $dataTable->getConfig()->getColumnVisibilityGroups();

        if (!is_string($columnVisibilityGroup)) {
            return;
        }

        if (!array_key_exists($columnVisibilityGroup, $columnVisibilityGroups)) {
            return;
        }

        $dataTable->setColumnVisibilityGroup($columnVisibilityGroup);
    }

    protected function export(DataTableInterface $dataTable, Request $request): void
    {
        if (!$dataTable->getConfig()->isExportingEnabled()) {
            return;
        }

        $form = $dataTable->createExportFormBuilder()->getForm();
        $isSubmittedAndValid = $this->submitForm($form, $request);

        if (!$isSubmittedAndValid) {
            return;
        }

        /** @var ExportData|null $exportData */
        $exportData = $form->getData();

        $dataTable->setExportData($exportData);
    }

    protected function turbo(DataTableInterface $dataTable, Request $request): void
    {
        $turboFrameId = $request->headers->get('Turbo-Frame');

        if ($turboFrameId === null) {
            return;
        }

        $dataTable->setTurboFrameId($turboFrameId);
    }

    protected function submitForm(FormInterface $form, Request $request): bool
    {
        $data = $this->getRequestParameter($request, $form->getName());
        $isDataEmpty = in_array($data, [null, [], '', '0'], strict: true);

        if ($isDataEmpty) {
            return false;
        }

        $form->submit($data);

        return $form->isValid();
    }

    /**
     * @return array<mixed>|string|null
     */
    protected function getRequestParameter(Request $request, string $name): array|string|null
    {
        $parameterBag = $request->query->has($name) ? $request->query : $request->request;
        $parameters = $parameterBag->all();

        return $this->getArrayOrStringValue($parameters[$name] ?? null);
    }

    /**
     * @return array<mixed>|string|null
     */
    protected function extractQueryParameter(Request $request, string $name): array|string|null
    {
        $parameters = $request->query->all();

        return $this->getArrayOrStringValue($this->propertyAccessor->getValue($parameters, "[{$name}]"));
    }

    private function isSelectAllRequested(DataTableInterface $dataTable, Request $request): bool
    {
        $isSelectAllEnabled = $this->isBatchSelectAllEnabled($dataTable);

        if (!$isSelectAllEnabled) {
            return false;
        }

        $selectAllParameterName = $dataTable->getConfig()->getSelectAllParameterName();

        return $this->extractQueryParameter($request, $selectAllParameterName) !== null;
    }

    private function getRequestedPerPage(DataTableInterface $dataTable, Request $request): ?int
    {
        $config = $dataTable->getConfig();
        $defaultPaginationData = $config->getDefaultPaginationData() ?? new PaginationData();
        $defaultPerPage = $defaultPaginationData->getPerPage();
        $perPage = $this->extractQueryParameter($request, $config->getPerPageParameterName());

        if ($perPage === null) {
            $dataTable->initialize();

            return ($dataTable->getPaginationData() ?? $defaultPaginationData)->getPerPage();
        }

        $requestedPerPage = is_array($perPage) ? self::MINIMUM_PER_PAGE : (int) $perPage;
        $perPageLimit = max(self::MINIMUM_PER_PAGE, min($requestedPerPage, self::MAXIMUM_ROW_NUMBER));

        /** @var mixed $perPageChoices */
        $perPageChoices = $config->getOption('per_page_choices');
        $isPerPageAllowed = $this->isPerPageAllowed($perPageLimit, $perPageChoices);

        return $isPerPageAllowed ? $perPageLimit : $defaultPerPage;
    }

    private function isPerPageAllowed(int $perPage, mixed $perPageChoices): bool
    {
        if (!is_array($perPageChoices)) {
            return true;
        }

        if ($perPageChoices === []) {
            return true;
        }

        return in_array($perPage, $perPageChoices, strict: true);
    }

    /**
     * @return array<mixed>|string|null
     */
    private function getArrayOrStringValue(mixed $value): array|string|null
    {
        $isArrayOrString = is_array($value) || is_string($value);

        return $isArrayOrString ? $value : null;
    }
}
