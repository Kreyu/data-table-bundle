<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmProxyQueryFactory;
use Kreyu\Bundle\DataTableBundle\Column\ColumnSortUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterClearUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationView;
use Kreyu\Bundle\DataTableBundle\Request\UrlQueryParametersResolver;
use Kreyu\Bundle\DataTableBundle\Test\DataTableIntegrationTestCase;
use Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\Entity\Article;
use Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\TestEntityManagerFactory;
use Kreyu\Bundle\DataTableBundle\Twig\ColumnTemplateResolver;
use Kreyu\Bundle\DataTableBundle\Twig\DataTableExtension;
use Kreyu\Bundle\DataTableBundle\Twig\DataTableRenderer;
use Kreyu\Bundle\DataTableBundle\Type\DataTableType;
use Symfony\Bridge\Twig\Extension\FormExtension;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\Extra\Intl\IntlExtension;
use Twig\Loader\FilesystemLoader;

class DataTableKeysetWithoutCountTest extends DataTableIntegrationTestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->entityManager = TestEntityManagerFactory::create();

        (new SchemaTool($this->entityManager))->createSchema([
            $this->entityManager->getClassMetadata(Article::class),
        ]);

        for ($id = 1; $id <= 60; ++$id) {
            $this->entityManager->persist(new Article($id, new \DateTimeImmutable('2026-01-01 +'.$id.' minutes')));
        }

        $this->entityManager->flush();
        $this->entityManager->clear();
    }

    public function testNextPageWithoutCountRendersSecondPage(): void
    {
        $firstPagination = $this->createDataTable()->createView()->pagination;
        $this->assertInstanceOf(PaginationView::class, $firstPagination);

        /** @var mixed $nextPageCursor */
        $nextPageCursor = $firstPagination->vars['next_page_cursor'];
        $this->assertIsString($nextPageCursor);

        $paginationData = new PaginationData(page: 2);
        $paginationData->setCursor($nextPageCursor);

        $dataTable = $this->createDataTable();
        $dataTable->paginate($paginationData);

        $view = $dataTable->createView();
        $pagination = $view->pagination;
        $this->assertInstanceOf(PaginationView::class, $pagination);

        $articleIds = [];

        foreach ($view->valueRows as $valueRow) {
            $articleIds[] = $valueRow->data instanceof Article ? $valueRow->data->getId() : null;
        }

        $this->assertSame(range(26, end: 50), $articleIds);
        $this->assertNull($pagination->vars['total_item_count']);
        $this->assertStringContainsString('Showing 26 - 50', $this->createRenderer()->renderPagination(
            $this->createEnvironment(),
            $view,
        ));
    }

    protected function getProxyQueryFactories(): array
    {
        return [
            new DoctrineOrmProxyQueryFactory(),
        ];
    }

    private function createDataTable(): DataTableInterface
    {
        $queryBuilder = $this->entityManager
            ->createQueryBuilder()
            ->select('article')
            ->from(Article::class, 'article')
        ;

        return $this->dataTableFactory->createNamed('articles', DataTableType::class, $queryBuilder, [
            'keyset' => ['createdAt', 'id'],
            'keyset_without_count' => true,
            'themes' => ['@KreyuDataTable/themes/base.html.twig'],
        ]);
    }

    private function createRenderer(): DataTableRenderer
    {
        return new DataTableRenderer(
            $this->createStub(ColumnSortUrlGeneratorInterface::class),
            $this->createStub(FilterClearUrlGeneratorInterface::class),
            $this->createStub(PaginationUrlGeneratorInterface::class),
            new ColumnTemplateResolver([]),
        );
    }

    private function createEnvironment(): Environment
    {
        $loader = new FilesystemLoader();
        $loader->addPath(\dirname(__DIR__, levels: 5).'/src/Resources/views', 'KreyuDataTable');

        $environment = new Environment($loader);
        $environment->addExtension(new TranslationExtension());
        $environment->addExtension(new FormExtension());
        $environment->addExtension(new IntlExtension());
        $environment->addExtension(new DataTableExtension(
            $this->createRenderer(),
            new UrlQueryParametersResolver(new RequestStack()),
        ));

        return $environment;
    }
}
