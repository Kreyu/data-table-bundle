<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Integration;

use Kreyu\Bundle\DataTableBundle\Action\Type\ButtonActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\LinkActionType;
use Kreyu\Bundle\DataTableBundle\Action\Type\RowDetailsActionType;
use Kreyu\Bundle\DataTableBundle\Column\Type\ActionsColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\BooleanColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\CheckboxColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\CollectionColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\ColumnTypeInterface;
use Kreyu\Bundle\DataTableBundle\Column\Type\DateColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\DatePeriodColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\DateTimeColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\EnumColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\HtmlColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\IconColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\LinkColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\MoneyColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TemplateColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryInterface;
use Kreyu\Bundle\DataTableBundle\Query\ArrayProxyQuery;
use Kreyu\Bundle\DataTableBundle\Tests\Fixtures\Enum\UnitEnum;
use Kreyu\Bundle\DataTableBundle\Type\DataTableType;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Twig\Environment;

class ColumnRenderingTest extends KernelTestCase
{
    private const THEMES = ['base', 'bootstrap_5', 'tabler', 'daisyui', 'tailwind'];

    private const THEME_TEMPLATE = '@KreyuDataTable/theme/%s.html.twig';

    private const ICON_THEME = '@KreyuDataTable/theme/icons_webfont.html.twig';

    private const COLUMN_NAME = 'value';

    private const LOCALE = 'en';

    private string $previousLocale;

    protected static function getKernelClass(): string
    {
        return DataTableTestKernel::class;
    }

    protected function setUp(): void
    {
        $this->previousLocale = \Locale::getDefault();

        \Locale::setDefault(self::LOCALE);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        \Locale::setDefault($this->previousLocale);

        restore_exception_handler();
    }

    public static function tearDownAfterClass(): void
    {
        (new Filesystem())->remove(DataTableTestKernel::tempDir());
    }

    public function testTextColumnRendersItsValue(): void
    {
        $this->assertCellTextInEveryTheme('Desk lamp', $this->renderValueCells('Desk lamp', TextColumnType::class));
    }

    public function testNumberColumnRendersTheFormattedNumber(): void
    {
        $this->assertCellTextInEveryTheme('1,234.5', $this->renderValueCells(1234.5, NumberColumnType::class));
    }

    public function testMoneyColumnRendersTheAmountWithCurrency(): void
    {
        $cells = $this->renderValueCells(1234.5, MoneyColumnType::class, ['currency' => 'EUR']);

        $this->assertCellTextInEveryTheme('€1,234.50', $cells);
    }

    public function testDateColumnRendersTheFormattedDate(): void
    {
        $cells = $this->renderValueCells(new \DateTimeImmutable('2024-01-15 10:30:00'), DateColumnType::class);

        $this->assertCellTextInEveryTheme('15.01.2024', $cells);
    }

    public function testDateTimeColumnRendersTheFormattedDateTime(): void
    {
        $cells = $this->renderValueCells(new \DateTimeImmutable('2024-01-15 10:30:00'), DateTimeColumnType::class);

        $this->assertCellTextInEveryTheme('15.01.2024 10:30:00', $cells);
    }

    public function testDatePeriodColumnRendersTheStartAndEndDates(): void
    {
        $period = new \DatePeriod(
            new \DateTimeImmutable('2024-01-15'),
            new \DateInterval('P1D'),
            new \DateTimeImmutable('2024-01-20'),
        );

        $this->assertCellTextInEveryTheme(
            '15.01.2024 - 20.01.2024',
            $this->renderValueCells($period, DatePeriodColumnType::class),
        );
    }

    public function testBooleanColumnRendersTheTrueLabel(): void
    {
        $this->assertCellTextInEveryTheme('Yes', $this->renderValueCells(true, BooleanColumnType::class));
    }

    public function testEnumColumnRendersTheCaseName(): void
    {
        $this->assertCellTextInEveryTheme('Foo', $this->renderValueCells(UnitEnum::Foo, EnumColumnType::class));
    }

    public function testLinkColumnRendersALinkWithTheValue(): void
    {
        $cells = $this->renderValueCells('Desk lamp', LinkColumnType::class, ['href' => '/products/1']);

        foreach ($cells as $theme => $cell) {
            $link = self::findElement($cell, 'a');

            $this->assertNotNull($link, sprintf('Theme "%s" rendered no link.', $theme));
            $this->assertSame('/products/1', $link->getAttribute('href'), $theme);
            $this->assertSame('Desk lamp', self::readVisibleText($link), $theme);
        }
    }

    public function testCollectionColumnRendersEveryItemWithTheSeparator(): void
    {
        $this->assertCellTextInEveryTheme(
            'red, blue',
            $this->renderValueCells(['red', 'blue'], CollectionColumnType::class),
        );
    }

    public function testHtmlColumnRendersTheValueAsMarkup(): void
    {
        $cells = $this->renderValueCells('<strong>Desk</strong> lamp', HtmlColumnType::class);

        $this->assertCellTextInEveryTheme('Desk lamp', $cells);

        foreach ($cells as $theme => $cell) {
            $strong = self::findElement($cell, 'strong');

            $this->assertNotNull($strong, sprintf('Theme "%s" escaped the HTML value.', $theme));
        }
    }

    public function testIconColumnRendersTheIcon(): void
    {
        $cells = $this->renderValueCells(null, IconColumnType::class, ['icon' => 'bi bi-star']);

        foreach ($cells as $theme => $cell) {
            $icon = self::findElement($cell, 'i');

            $this->assertNotNull($icon, sprintf('Theme "%s" rendered no icon.', $theme));
            $this->assertStringContainsString('bi bi-star', $icon->getAttribute('class'), $theme);
        }
    }

    public function testCheckboxColumnRendersACheckboxWithTheRowIdentifier(): void
    {
        $cells = $this->renderValueCells(7, CheckboxColumnType::class);

        foreach ($cells as $theme => $cell) {
            $checkbox = self::findElement($cell, 'input');

            $this->assertNotNull($checkbox, sprintf('Theme "%s" rendered no checkbox.', $theme));
            $this->assertSame('checkbox', $checkbox->getAttribute('type'), $theme);
            $this->assertSame('7', $checkbox->getAttribute('value'), $theme);
        }
    }

    public function testTemplateColumnRendersTheTemplate(): void
    {
        $cells = $this->renderValueCells(null, TemplateColumnType::class, [
            'template_path' => 'column/product_name.html.twig',
            'template_vars' => ['name' => 'Desk lamp'],
        ]);

        $this->assertCellTextInEveryTheme('Desk lamp', $cells);
    }

    public function testActionsColumnRendersItsActions(): void
    {
        $cells = $this->renderValueCells(null, ActionsColumnType::class, [
            'actions' => [
                'show' => [
                    'type' => LinkActionType::class,
                    'type_options' => ['label' => 'Show', 'href' => '/products/1'],
                ],
            ],
        ]);

        foreach ($cells as $theme => $cell) {
            $link = self::findElement($cell, 'a');

            $this->assertNotNull($link, sprintf('Theme "%s" rendered no action link.', $theme));
            $this->assertSame('/products/1', $link->getAttribute('href'), $theme);
            $this->assertSame('Show', self::readVisibleText($link), $theme);
        }
    }

    public function testIconOnlyActionHidesItsLabelVisuallyAndUsesItAsTitle(): void
    {
        $hiddenLabelClasses = [
            'base' => '',
            'bootstrap_5' => 'visually-hidden start-0',
            'tabler' => 'visually-hidden start-0',
            'daisyui' => 'sr-only',
            'tailwind' => 'sr-only left-0',
        ];

        $cells = $this->renderValueCells(null, ActionsColumnType::class, [
            'actions' => [
                'show' => [
                    'type' => ButtonActionType::class,
                    'type_options' => [
                        'label' => 'Show',
                        'href' => '/products/1',
                        'icon' => 'bi bi-eye',
                        'icon_only' => true,
                    ],
                ],
            ],
        ]);

        foreach ($cells as $theme => $cell) {
            $button = self::findElement($cell, 'a');
            $this->assertNotNull($button, sprintf('Theme "%s" rendered no action button.', $theme));
            $this->assertSame('Show', $button->getAttribute('title'), $theme);

            $label = self::findElement($button, 'span');
            $this->assertNotNull($label, sprintf('Theme "%s" rendered no label span.', $theme));
            $this->assertSame('Show', self::readVisibleText($label), $theme);
            $this->assertSame($hiddenLabelClasses[$theme], $label->getAttribute('class'), $theme);
        }
    }

    public function testRowDetailsRenderAHiddenFullWidthRowToggledByTheRowAction(): void
    {
        self::bootKernel(['debug' => false]);

        $factory = self::getContainer()->get(DataTableFactoryInterface::class);
        $this->assertInstanceOf(DataTableFactoryInterface::class, $factory);

        $twig = self::getContainer()->get('twig');
        $this->assertInstanceOf(Environment::class, $twig);

        $template = $twig->createTemplate('{{ data_table(view) }}');

        foreach (self::THEMES as $theme) {
            $query = new ArrayProxyQuery([['id' => 7, 'name' => 'Desk lamp']]);
            $builder = $factory->createNamedBuilder('products', DataTableType::class, $query, [
                'themes' => [sprintf(self::THEME_TEMPLATE, $theme), self::ICON_THEME],
                'row_details' => [
                    'template_path' => 'column/product_name.html.twig',
                    'template_vars' => static fn (array $product): array => ['name' => $product['name']],
                ],
            ]);
            $builder->addColumn('name', TextColumnType::class, ['property_path' => '[name]']);
            $builder->addRowAction('details', RowDetailsActionType::class);

            $document = new \DOMDocument();
            $document->loadHTML(
                '<meta charset="UTF-8">'
                    .$template->render([
                        'view' => $builder->getDataTable()->createView(),
                    ]),
                LIBXML_NOERROR,
            );
            $xpath = new \DOMXPath($document);

            $detailsRow = $this->findByXpath($xpath, '//tbody/tr[@id="products--row-details--0"]', $theme);
            $this->assertTrue($detailsRow->hasAttribute('hidden'), $theme);
            $this->assertSame('Desk lamp', self::readVisibleText($detailsRow), $theme);

            $detailsCell = $this->findByXpath($xpath, '//tbody/tr[@id="products--row-details--0"]/td', $theme);
            $this->assertEquals(
                $xpath->evaluate('count(//thead/tr[1]/th)'),
                (int) $detailsCell->getAttribute('colspan'),
                $theme,
            );

            $toggle = $this->findByXpath($xpath, '//tbody//button[@aria-controls="products--row-details--0"]', $theme);
            $this->assertSame('false', $toggle->getAttribute('aria-expanded'), $theme);
            $this->assertSame('Details', self::readVisibleText($toggle), $theme);
        }
    }

    /**
     * @param array<string, \DOMElement> $cells
     */
    private function assertCellTextInEveryTheme(string $expectedText, array $cells): void
    {
        foreach ($cells as $theme => $cell) {
            $this->assertSame($expectedText, self::readVisibleText($cell), sprintf('Theme "%s".', $theme));
        }
    }

    /**
     * @param class-string<ColumnTypeInterface> $columnType
     * @param array<string, mixed> $options
     *
     * @return array<string, \DOMElement>
     */
    private function renderValueCells(mixed $value, string $columnType, array $options = []): array
    {
        self::bootKernel(['debug' => false]);

        $factory = self::getContainer()->get(DataTableFactoryInterface::class);
        $this->assertInstanceOf(DataTableFactoryInterface::class, $factory);

        $twig = self::getContainer()->get('twig');
        $this->assertInstanceOf(Environment::class, $twig);

        $template = $twig->createTemplate('{{ data_table(view) }}');
        $cells = [];

        foreach (self::THEMES as $theme) {
            $query = new ArrayProxyQuery([['id' => 7, self::COLUMN_NAME => $value]]);
            $builder = $factory->createNamedBuilder('products', DataTableType::class, $query, [
                'themes' => [sprintf(self::THEME_TEMPLATE, $theme), self::ICON_THEME],
            ]);
            $builder->addColumn(self::COLUMN_NAME, $columnType, $options + ['property_path' => '[value]']);

            $html = $template->render(['view' => $builder->getDataTable()->createView()]);

            $cells[$theme] = $this->findValueCell($html, $theme);
        }

        return $cells;
    }

    private function findValueCell(string $html, string $theme): \DOMElement
    {
        $document = new \DOMDocument();
        $document->loadHTML('<meta charset="UTF-8">'.$html, LIBXML_NOERROR);

        $cells = (new \DOMXPath($document))->query('//tbody/tr/td');
        $cell = $cells === false ? null : $cells->item(0);

        $this->assertInstanceOf(\DOMElement::class, $cell, sprintf('Theme "%s" rendered no value cell.', $theme));

        return $cell;
    }

    private function findByXpath(\DOMXPath $xpath, string $expression, string $theme): \DOMElement
    {
        $nodes = $xpath->query($expression);
        $element = $nodes === false ? null : $nodes->item(0);

        $this->assertInstanceOf(
            \DOMElement::class,
            $element,
            sprintf('Theme "%s" rendered no "%s".', $theme, $expression),
        );

        return $element;
    }

    private static function findElement(\DOMElement $parent, string $tagName): ?\DOMElement
    {
        return $parent->getElementsByTagName($tagName)->item(0);
    }

    private static function readVisibleText(\DOMElement $element): string
    {
        return trim((string) preg_replace('/\s+/u', replacement: ' ', subject: $element->textContent));
    }
}
