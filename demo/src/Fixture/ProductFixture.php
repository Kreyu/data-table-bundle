<?php

declare(strict_types=1);

namespace App\Fixture;

use App\Entity\Category;
use App\Entity\Product;
use App\Enum\ProductStatus;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Recreates the schema and loads the same products on every run.
 */
class ProductFixture
{
    private const int SEED = 42;

    private const int LONG_VALUE_EVERY = 6;

    private const string FIRST_DAY = '2025-01-06';

    private const int DAYS_SPAN = 690;

    /**
     * Category name => [code prefix, product count, product names, variants].
     */
    private const array CATALOG = [
        'Fasteners' => [
            'FST',
            12,
            ['Hex bolt', 'Wood screw', 'Wall anchor', 'Threaded rod', 'Lock nut', 'Flat washer'],
            ['M6 × 40 mm', 'M8 × 60 mm', 'M10 × 80 mm', 'M12 × 100 mm'],
        ],
        'Power tools' => [
            'PWR',
            10,
            ['Cordless drill driver', 'Angle grinder', 'Circular saw', 'Impact wrench', 'Jigsaw', 'Rotary hammer'],
            ['18 V', '12 V', '1,200 W', '850 W'],
        ],
        'Hand tools' => [
            'HND',
            9,
            ['Combination spanner set', 'Claw hammer', 'Screwdriver set', 'Spirit level', 'Utility knife', 'Hacksaw'],
            ['8 pieces', '600 mm', '450 g', 'compact'],
        ],
        'Electrical' => [
            'ELC',
            8,
            ['Extension cable', 'Circuit breaker', 'Cable ties', 'Junction box', 'Wall socket', 'Cable reel'],
            ['10 m', '16 A', 'IP65', '3 outlets'],
        ],
        'Plumbing' => [
            'PLB',
            7,
            ['Ball valve', 'Compression fitting', 'PTFE tape', 'Flexible hose', 'Pipe clamp', 'Siphon'],
            ['1/2"', '3/4"', '22 mm', '15 mm'],
        ],
        'Safety equipment' => [
            'SAF',
            6,
            ['Safety goggles', 'Work gloves', 'Ear defenders', 'Hard hat', 'Respirator mask FFP3', 'Hi-vis vest'],
            ['size M', 'size L', 'size XL', 'one size'],
        ],
        'Adhesives & sealants' => [
            'ADH',
            5,
            [
                'Silicone sealant',
                'Construction adhesive',
                'Epoxy putty',
                'Wood glue',
                'Thread locker',
                'Expanding foam',
            ],
            ['310 ml', '50 g', '750 ml', 'transparent'],
        ],
        'Lighting' => [
            'LGT',
            3,
            ['LED floodlight', 'Work lamp', 'Headlamp', 'LED tube', 'Motion sensor light', 'Festoon string'],
            ['20 W', '50 W', '4000 K', 'rechargeable'],
        ],
    ];

    private const string LONG_NAME_SUFFIX = ', professional edition with carrying case, two spare parts and an extended five-year warranty';

    private const string LONG_DESCRIPTION =
        'Built for continuous use on construction sites and in workshops: '
            .'the housing resists dust, moisture and temperatures from -20 °C to 50 °C. '
            .'Ships with a mounting kit, a printed installation guide and a QR code that links to the maintenance schedule. '
            .'Replaces the previous revision, which had a shorter warranty and a weaker housing.';

    private const array TAGS = ['bestseller', 'eco', 'outdoor', 'professional', 'bulk', 'new', 'clearance', 'fragile'];

    /**
     * Repeats every 10 products, so each page of 10 shows every status.
     */
    private const array STATUS_CYCLE = [
        ProductStatus::Active,
        ProductStatus::Draft,
        ProductStatus::Active,
        ProductStatus::Backordered,
        ProductStatus::Active,
        ProductStatus::Discontinued,
        ProductStatus::Active,
        ProductStatus::Archived,
        ProductStatus::Active,
        ProductStatus::Draft,
    ];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    /**
     * @return int number of products loaded
     */
    public function load(): int
    {
        $this->recreateSchema();

        $randomizer = new Randomizer(new Mt19937(self::SEED));
        $firstDay = new \DateTimeImmutable(self::FIRST_DAY);
        $productCount = 0;

        foreach (self::CATALOG as $categoryName => [$codePrefix, $categoryProductCount, $names, $variants]) {
            $category = new Category($categoryName);
            $this->entityManager->persist($category);

            for ($index = 1; $index <= $categoryProductCount; ++$index) {
                $status = self::STATUS_CYCLE[$productCount % count(self::STATUS_CYCLE)];
                ++$productCount;
                $isLong = ($productCount % self::LONG_VALUE_EVERY) === 0;
                $product = $this->createProduct(
                    $randomizer,
                    $firstDay,
                    $category,
                    $codePrefix,
                    $index,
                    $names,
                    $variants,
                    $status,
                    $isLong,
                );
                $this->entityManager->persist($product);
            }
        }

        $this->entityManager->flush();
        $this->entityManager->clear();

        return $productCount;
    }

    private function recreateSchema(): void
    {
        $schemaTool = new SchemaTool($this->entityManager);
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();

        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    /**
     * @param list<string> $names
     * @param list<string> $variants
     */
    private function createProduct(
        Randomizer $randomizer,
        \DateTimeImmutable $firstDay,
        Category $category,
        string $codePrefix,
        int $index,
        array $names,
        array $variants,
        ProductStatus $status,
        bool $isLong,
    ): Product {
        $combination = $index - 1;
        $baseName = $names[$combination % count($names)];
        $variant = $variants[intdiv($combination, count($names)) % count($variants)];
        $name = sprintf('%s, %s', $baseName, $variant);
        $code = sprintf('%s-%04d', $codePrefix, $index * 37);
        $createdOn = $firstDay->modify(sprintf('+%d days', $randomizer->getInt(0, self::DAYS_SPAN)));
        $updatedAt = $createdOn->modify(sprintf('+%d minutes', $randomizer->getInt(60, 60 * 24 * 120)));
        $availableFrom = $createdOn->modify('+7 days');
        $stock = $status === ProductStatus::Backordered ? 0 : $randomizer->getInt(0, 1200);

        return new Product(
            name: $isLong ? $name.self::LONG_NAME_SUFFIX : $name,
            code: $code,
            description: $isLong
                ? self::LONG_DESCRIPTION
                : sprintf('%s for everyday use. %s.', $baseName, ucfirst($variant)),
            category: $category,
            status: $status,
            priceCents: $randomizer->getInt(99, 89_999),
            stock: $stock,
            weight: round($randomizer->getInt(5, 2500) / 100, precision: 2),
            active: $status === ProductStatus::Active || $status === ProductStatus::Backordered,
            featured: $randomizer->getInt(1, 5) === 1,
            website: sprintf('https://example.com/products/%s', strtolower($code)),
            notes: $this->createNotes($stock, $isLong),
            tags: $this->pickTags($randomizer),
            createdOn: $createdOn,
            updatedAt: $updatedAt,
            availableFrom: $availableFrom,
            availableUntil: $availableFrom->modify(sprintf('+%d days', $randomizer->getInt(30, 365))),
        );
    }

    private function createNotes(int $stock, bool $isLong): string
    {
        if ($isLong) {
            return (
                '<strong>Recalled batch</strong>: <em>replace the seal before shipping</em>. '.self::LONG_DESCRIPTION
            );
        }

        if ($stock === 0) {
            return '<strong>Out of stock</strong>, reorder from the supplier.';
        }

        return '<em>No notes</em>';
    }

    /**
     * @return list<string>
     */
    private function pickTags(Randomizer $randomizer): array
    {
        $tagCount = $randomizer->getInt(1, 3);
        $tags = [];

        foreach ($randomizer->pickArrayKeys(self::TAGS, $tagCount) as $tagIndex) {
            $tags[] = self::TAGS[$tagIndex];
        }

        return $tags;
    }
}
