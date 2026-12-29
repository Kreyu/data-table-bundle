<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Pagination;

use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/pagination
 */
class PaginationData
{
    private ?string $cursor = null;

    /**
     * @var bool|list<string>
     */
    private bool|array $keyset = false;

    private bool $withoutCount = false;

    public function __construct(
        private int $page = PaginationInterface::DEFAULT_PAGE,
        private ?int $perPage = PaginationInterface::DEFAULT_PER_PAGE,
    ) {}

    /**
     * @param array{page?: int, per_page?: int|null} $data
     */
    public static function fromArray(array $data): self
    {
        ($resolver = new OptionsResolver())
            ->setDefault('page', PaginationInterface::DEFAULT_PAGE)
            ->setDefault('per_page', null)
            ->addNormalizer('page', static fn (Options $options, mixed $value) => $value !== null ? (int) $value : null)
            ->addNormalizer('per_page', static fn (Options $options, mixed $value) => $value !== null
                ? (int) $value
                : null)
            ->setAllowedValues('page', static fn (int $value): bool => $value > 0)
            ->setAllowedValues('per_page', static fn (?int $value): bool => $value === null || $value > 0)
        ;

        /** @var array{page: int, per_page: int|null} $resolvedData */
        $resolvedData = $resolver->resolve($data);

        return new self($resolvedData['page'], $resolvedData['per_page']);
    }

    public function getPage(): int
    {
        return $this->page;
    }

    public function setPage(int $page): void
    {
        $this->page = $page;
    }

    public function getPerPage(): ?int
    {
        return $this->perPage;
    }

    public function setPerPage(?int $perPage): void
    {
        $this->perPage = $perPage;
    }

    public function getCursor(): ?string
    {
        return $this->cursor;
    }

    public function setCursor(?string $cursor): void
    {
        $this->cursor = $cursor;
    }

    /**
     * @return bool|list<string>
     */
    public function getKeyset(): bool|array
    {
        return $this->keyset;
    }

    /**
     * @param bool|list<string> $keyset
     */
    public function setKeyset(bool|array $keyset): void
    {
        $this->keyset = $keyset;
    }

    public function isWithoutCount(): bool
    {
        return $this->withoutCount;
    }

    public function setWithoutCount(bool $withoutCount): void
    {
        $this->withoutCount = $withoutCount;
    }

    public function getOffset(): int
    {
        if ($this->perPage === null) {
            return 0;
        }

        return $this->perPage * ($this->page - 1);
    }
}
