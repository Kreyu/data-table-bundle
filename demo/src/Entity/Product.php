<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\ProductStatus;
use App\Repository\ProductRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
class Product
{
    private const string AVAILABILITY_STEP = 'P1D';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * @param list<string> $tags
     */
    public function __construct(
        #[ORM\Column(length: 255)]
        private string $name,
        #[ORM\Column(length: 20, unique: true)]
        private string $code,
        #[ORM\Column(type: Types::TEXT)]
        private string $description,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private Category $category,
        #[ORM\Column(enumType: ProductStatus::class)]
        private ProductStatus $status,
        #[ORM\Column]
        private int $priceCents,
        #[ORM\Column]
        private int $stock,
        #[ORM\Column]
        private float $weight,
        #[ORM\Column]
        private bool $active,
        #[ORM\Column]
        private bool $featured,
        #[ORM\Column(length: 255)]
        private string $website,
        #[ORM\Column(type: Types::TEXT)]
        private string $notes,
        #[ORM\Column(type: Types::JSON)]
        private array $tags,
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        private \DateTimeImmutable $createdOn,
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $updatedAt,
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        private \DateTimeImmutable $availableFrom,
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        private \DateTimeImmutable $availableUntil,
    ) {}

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getCategory(): Category
    {
        return $this->category;
    }

    public function getStatus(): ProductStatus
    {
        return $this->status;
    }

    public function getPriceCents(): int
    {
        return $this->priceCents;
    }

    public function getStock(): int
    {
        return $this->stock;
    }

    public function setStock(int $stock): void
    {
        $this->stock = $stock;
    }

    public function getWeight(): float
    {
        return $this->weight;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function isFeatured(): bool
    {
        return $this->featured;
    }

    public function getWebsite(): string
    {
        return $this->website;
    }

    public function getNotes(): string
    {
        return $this->notes;
    }

    /**
     * @return list<string>
     */
    public function getTags(): array
    {
        return $this->tags;
    }

    public function getCreatedOn(): \DateTimeImmutable
    {
        return $this->createdOn;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getAvailability(): \DatePeriod
    {
        return new \DatePeriod(
            $this->availableFrom,
            new \DateInterval(self::AVAILABILITY_STEP),
            $this->availableUntil,
        );
    }

    public function archive(\DateTimeImmutable $archivedAt): void
    {
        $this->status = ProductStatus::Archived;
        $this->active = false;
        $this->updatedAt = $archivedAt;
    }
}
