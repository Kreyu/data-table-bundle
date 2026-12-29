<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Kreyu\Bundle\DataTableBundle\Action\BatchSelectionUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmProxyQuery;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Query\DoctrineOrmProxyQueryFactory;
use Kreyu\Bundle\DataTableBundle\Column\ColumnSortUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\DataTableInterface;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Event\DataTableBatchEvent;
use Kreyu\Bundle\DataTableBundle\Event\DataTableEvents;
use Kreyu\Bundle\DataTableBundle\Exporter\ExporterFactory;
use Kreyu\Bundle\DataTableBundle\Exporter\ExporterRegistry;
use Kreyu\Bundle\DataTableBundle\Exporter\ExportFile;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\CallbackExporterType;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\ExporterType;
use Kreyu\Bundle\DataTableBundle\Exporter\Type\ResolvedExporterTypeFactory;
use Kreyu\Bundle\DataTableBundle\Filter\FilterClearUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationUrlGeneratorInterface;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationView;
use Kreyu\Bundle\DataTableBundle\Request\UrlQueryParametersResolver;
use Kreyu\Bundle\DataTableBundle\Test\DataTableIntegrationTestCase;
use Kreyu\Bundle\DataTableBundle\Test\TypeRegistryArguments;
use Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\Entity\Article;
use Kreyu\Bundle\DataTableBundle\Tests\Unit\Bridge\Doctrine\Orm\Fixtures\TestEntityManagerFactory;
use Kreyu\Bundle\DataTableBundle\Twig\ColumnTemplateResolver;
use Kreyu\Bundle\DataTableBundle\Twig\DataTableExtension;
use Kreyu\Bundle\DataTableBundle\Twig\DataTableRenderer;
use Kreyu\Bundle\DataTableBundle\Twig\TemplateExtendsChain;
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

    public function testListenerClearingAfterEachExportBatchKeepsOneBatchManaged(): void
    {
        $exportedIds = [];
        $batchIds = [];
        $maxManagedCount = 0;

        $exporterFactory = new ExporterFactory(new ExporterRegistry(
            types: TypeRegistryArguments::createTypes([new ExporterType(), new CallbackExporterType()]),
            typeExtensions: [],
            resolvedTypeFactory: new ResolvedExporterTypeFactory(),
        ));

        $queryBuilder = $this->entityManager
            ->createQueryBuilder()
            ->select('article')
            ->from(Article::class, 'article')
        ;

        $builder = $this->dataTableFactory
            ->createNamedBuilder('articles', DataTableType::class, $queryBuilder, [
                'keyset' => ['createdAt', 'id'],
                'exporting_enabled' => true,
                'exporter_factory' => $exporterFactory,
            ])
            ->addColumn('id', options: ['export' => true])
            ->addExporter('callback', CallbackExporterType::class, [
                'callback' => function (DataTableView $view) use (&$exportedIds, &$maxManagedCount): ExportFile {
                    foreach ($view->valueRows as $valueRow) {
                        $exportedIds[] = $valueRow->data instanceof Article ? $valueRow->data->getId() : null;
                        $maxManagedCount = max($maxManagedCount, $this->entityManager->getUnitOfWork()->size());
                    }

                    return new ExportFile(__FILE__);
                },
            ])
        ;

        $firstBatchArticle = null;
        $isFirstBatchArticleAliveAfterSecondBatch = null;

        $builder->addEventListener(DataTableEvents::POST_BATCH, function (DataTableBatchEvent $event) use (
            &$batchIds,
            &$firstBatchArticle,
            &$isFirstBatchArticleAliveAfterSecondBatch,
        ): void {
            $ids = [];

            /** @var mixed $article */
            foreach ($event->getItems() as $article) {
                $ids[] = $article instanceof Article ? $article->getId() : null;
                $firstBatchArticle ??= $article instanceof Article ? \WeakReference::create($article) : null;
            }

            $batchIds[] = $ids;

            $this->entityManager->clear();

            if (\count($batchIds) === 2) {
                gc_collect_cycles();
                $isFirstBatchArticleAliveAfterSecondBatch = $firstBatchArticle?->get() !== null;
            }
        });

        $dataTable = $builder->getDataTable();

        $query = $dataTable->getQuery();
        $this->assertInstanceOf(DoctrineOrmProxyQuery::class, $query);
        $query->setBatchSize(20);

        $dataTable->export();

        $this->assertSame(range(1, end: 60), $exportedIds);
        $this->assertSame([range(1, end: 20), range(21, end: 40), range(41, end: 60)], $batchIds);
        // 20 rows of the batch + the look-ahead row Doctrine's CursorPaginator hydrates to detect the next page.
        $this->assertLessThanOrEqual(21, $maxManagedCount);
        $this->assertFalse($isFirstBatchArticleAliveAfterSecondBatch);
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
            'themes' => ['@KreyuDataTable/theme/base.html.twig'],
        ]);
    }

    private function createRenderer(): DataTableRenderer
    {
        return new DataTableRenderer(
            $this->createStub(ColumnSortUrlGeneratorInterface::class),
            $this->createStub(FilterClearUrlGeneratorInterface::class),
            $this->createStub(PaginationUrlGeneratorInterface::class),
            new ColumnTemplateResolver(new TemplateExtendsChain()),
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
            new ColumnTemplateResolver(new TemplateExtendsChain()),
            $this->createStub(BatchSelectionUrlGeneratorInterface::class),
        ));

        return $environment;
    }
}
