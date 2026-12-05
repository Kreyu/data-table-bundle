<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Maker;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\FieldMapping;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\BooleanFilterType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\DateFilterType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\DateTimeFilterType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\NumericFilterType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\StringFilterType;
use Kreyu\Bundle\DataTableBundle\Column\Type\BooleanColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\DateColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\DateTimeColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\EnumColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\NumberColumnType;
use Kreyu\Bundle\DataTableBundle\Column\Type\TextColumnType;
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Kreyu\Bundle\DataTableBundle\Exception\RuntimeException;
use Kreyu\Bundle\DataTableBundle\Pagination\PaginationData;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Bundle\MakerBundle\ConsoleStyle;
use Symfony\Bundle\MakerBundle\DependencyBuilder;
use Symfony\Bundle\MakerBundle\Doctrine\DoctrineHelper;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;
use Symfony\Bundle\MakerBundle\Generator;
use Symfony\Bundle\MakerBundle\InputConfiguration;
use Symfony\Bundle\MakerBundle\Maker\AbstractMaker;
use Symfony\Bundle\MakerBundle\Str;
use Symfony\Bundle\MakerBundle\Util\ClassNameDetails;
use Symfony\Bundle\MakerBundle\Util\UseStatementGenerator;
use Symfony\Bundle\MakerBundle\Validator;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\PropertyInfo\Extractor\ReflectionExtractor;
use Symfony\Component\PropertyInfo\PropertyAccessExtractorInterface;

final class MakeDataTable extends AbstractMaker
{
    private const COLUMN_TYPES = [
        Types::STRING => TextColumnType::class,
        Types::ASCII_STRING => TextColumnType::class,
        Types::TEXT => TextColumnType::class,
        Types::GUID => TextColumnType::class,
        Types::INTEGER => NumberColumnType::class,
        Types::SMALLINT => NumberColumnType::class,
        Types::BIGINT => NumberColumnType::class,
        Types::FLOAT => NumberColumnType::class,
        Types::DECIMAL => NumberColumnType::class,
        Types::BOOLEAN => BooleanColumnType::class,
        'date' => DateColumnType::class,
        Types::DATE_IMMUTABLE => DateColumnType::class,
        'datetime' => DateTimeColumnType::class,
        Types::DATETIME_IMMUTABLE => DateTimeColumnType::class,
        'datetimetz' => DateTimeColumnType::class,
        Types::DATETIMETZ_IMMUTABLE => DateTimeColumnType::class,
    ];

    private const FILTER_TYPES = [
        Types::STRING => StringFilterType::class,
        Types::ASCII_STRING => StringFilterType::class,
        Types::TEXT => StringFilterType::class,
        Types::GUID => StringFilterType::class,
        Types::INTEGER => NumericFilterType::class,
        Types::SMALLINT => NumericFilterType::class,
        Types::BIGINT => NumericFilterType::class,
        Types::FLOAT => NumericFilterType::class,
        Types::DECIMAL => NumericFilterType::class,
        Types::BOOLEAN => BooleanFilterType::class,
        'date' => DateFilterType::class,
        Types::DATE_IMMUTABLE => DateFilterType::class,
        'datetime' => DateTimeFilterType::class,
        Types::DATETIME_IMMUTABLE => DateTimeFilterType::class,
        'datetimetz' => DateTimeFilterType::class,
        Types::DATETIMETZ_IMMUTABLE => DateTimeFilterType::class,
    ];

    private const DOCUMENTATION_URL = 'https://data-table-bundle.swroblewski.pl/docs/usage';

    public function __construct(
        private readonly DoctrineHelper $doctrineHelper,
        private readonly PropertyAccessExtractorInterface $propertyAccessExtractor = new ReflectionExtractor(),
    ) {}

    public static function getCommandName(): string
    {
        return 'make:data-table';
    }

    public static function getCommandDescription(): string
    {
        return 'Creates a new data table class';
    }

    public function configureCommand(Command $command, InputConfiguration $inputConfig): void
    {
        $helpPath = __DIR__.'/../Resources/help/MakeDataTable.txt';
        $help = file_get_contents($helpPath);

        if ($help === false) {
            throw new RuntimeException(sprintf('Unable to read the help file "%s".', $helpPath));
        }

        $command
            ->addArgument(
                'data-table-class',
                InputArgument::OPTIONAL,
                sprintf(
                    'Choose a name for your data table class (e.g. <fg=yellow>%sDataTableType</>)',
                    Str::asClassName(Str::getRandomTerm()),
                ),
            )
            ->addArgument(
                'entity-class',
                InputArgument::OPTIONAL,
                'The name of the entity to generate columns and filters from (empty for none)',
            )
            ->setHelp($help)
        ;

        $inputConfig->setArgumentAsNonInteractive('entity-class');
    }

    public function interact(InputInterface $input, ConsoleStyle $io, Command $command): void
    {
        if ($input->getArgument('entity-class') !== null) {
            return;
        }

        $entities = $this->doctrineHelper->getEntitiesForAutocomplete();

        $question = new Question($command->getDefinition()->getArgument('entity-class')->getDescription());
        $question->setValidator(static fn (?string $answer): ?string => Validator::existsOrNull($answer, $entities));
        $question->setAutocompleterValues($entities);
        $question->setMaxAttempts(3);

        $input->setArgument('entity-class', $io->askQuestion($question));
    }

    public function generate(InputInterface $input, ConsoleStyle $io, Generator $generator): void
    {
        /** @var string $dataTableClass */
        $dataTableClass = $input->getArgument('data-table-class');

        /** @var string|null $entityClass */
        $entityClass = $input->getArgument('entity-class');

        $dataTableClassNameDetails = $generator->createClassNameDetails(
            $dataTableClass,
            'DataTable\\Type\\',
            'DataTableType',
        );

        $columnTypes = [];
        $filterTypes = [];
        $skippedFields = [];
        $metadata = null;
        $entityClassNames = [];
        $entityShortName = null;

        if ($entityClass !== null) {
            $entityClassNameDetails = $generator->createClassNameDetails(
                Validator::entityExists($entityClass, $this->doctrineHelper->getEntitiesForAutocomplete()),
                'Entity\\',
            );

            $entityClassNames[] = $entityClassNameDetails->getFullName();
            $entityShortName = $entityClassNameDetails->getShortName();
            $metadata = $this->getEntityMetadata($entityClassNameDetails->getFullName());

            foreach ($metadata->fieldMappings as $field => $mapping) {
                $columnType = self::findColumnType($mapping);
                $isReadable = $this->propertyAccessExtractor->isReadable($metadata->getName(), $field) === true;

                if ($columnType === null || !$isReadable) {
                    $skippedFields[] = $field;

                    continue;
                }

                $columnTypes[$field] = $columnType;

                $filterType = self::findFilterType($mapping);

                if ($filterType !== null) {
                    $filterTypes[$field] = $filterType;
                }
            }

            $skippedFields = [...$skippedFields, ...array_keys($metadata->associationMappings)];
        }

        $useStatements = new UseStatementGenerator(array_values(array_unique([
            AbstractDataTableType::class,
            DataTableBuilderInterface::class,
            PaginationData::class,
            ...$entityClassNames,
            ...array_values($columnTypes),
            ...array_values($filterTypes),
        ])));

        $generator->generateClass(
            $dataTableClassNameDetails->getFullName(),
            __DIR__.'/../Resources/skeleton/DataTableType.tpl.php',
            [
                'use_statements' => $useStatements,
                'entity' => $entityShortName,
                'columns' => array_map(Str::getShortClassName(...), $columnTypes),
                'filters' => array_map(Str::getShortClassName(...), $filterTypes),
            ],
        );

        $generator->writeChanges();

        $this->writeSuccessMessage($io);
        $this->writeNextSteps($io, $dataTableClassNameDetails, $metadata, $skippedFields);
    }

    public function configureDependencies(DependencyBuilder $dependencies): void {}

    /**
     * @return ClassMetadata<object>
     */
    private function getEntityMetadata(string $entityClass): ClassMetadata
    {
        $metadata = $this->doctrineHelper->getMetadata($entityClass);

        if (!$metadata instanceof ClassMetadata) {
            throw new RuntimeCommandException(sprintf('Entity "%s" is not mapped by Doctrine ORM.', $entityClass));
        }

        return $metadata;
    }

    /**
     * @param ClassMetadata<object>|null $metadata
     * @param list<string>               $skippedFields
     */
    private function writeNextSteps(
        ConsoleStyle $io,
        ClassNameDetails $dataTableClassNameDetails,
        ?ClassMetadata $metadata,
        array $skippedFields,
    ): void {
        [$queryParameter, $query] = self::describeQuery($metadata);

        $templatePath = Str::asFilePath($dataTableClassNameDetails->getRelativeNameWithoutSuffix()).'/index.html.twig';

        $io->text([
            'Next: create the data table in a controller and render it.',
            '',
            sprintf('    use %s;', DataTableFactoryAwareTrait::class),
            '',
            '    use DataTableFactoryAwareTrait;',
            '',
            sprintf('    public function index(Request $request%s): Response', $queryParameter),
            '    {',
            sprintf(
                '        $dataTable = $this->createDataTable(%s::class, %s);',
                $dataTableClassNameDetails->getShortName(),
                $query,
            ),
            '        $dataTable->handleRequest($request);',
            '',
            sprintf(
                "        return \$this->render('%s', ['dataTable' => \$dataTable->createView()]);",
                $templatePath,
            ),
            '    }',
            '',
            sprintf('Then render it in <fg=yellow>%s</>: <fg=yellow>{{ data_table(dataTable) }}</>', $templatePath),
        ]);

        if ($skippedFields !== []) {
            $io->text(sprintf('Add these fields by hand: <fg=yellow>%s</>', implode(', ', $skippedFields)));
        }

        $io->text(sprintf('Find the documentation at <fg=yellow>%s</>', self::DOCUMENTATION_URL));
        $io->newLine();
    }

    /**
     * @return class-string|null
     */
    private static function findColumnType(FieldMapping $mapping): ?string
    {
        if ($mapping->enumType !== null) {
            return EnumColumnType::class;
        }

        return self::COLUMN_TYPES[$mapping->type] ?? null;
    }

    /**
     * @return class-string|null
     */
    private static function findFilterType(FieldMapping $mapping): ?string
    {
        if ($mapping->enumType !== null) {
            return null;
        }

        return self::FILTER_TYPES[$mapping->type] ?? null;
    }

    /**
     * @param ClassMetadata<object>|null $metadata
     *
     * @return array{string, string}
     */
    private static function describeQuery(?ClassMetadata $metadata): array
    {
        if ($metadata === null) {
            return ['', '$query'];
        }

        $entityShortName = Str::getShortClassName($metadata->getName());
        $alias = Str::asLowerCamelCase($entityShortName);
        $repositoryClass = $metadata->customRepositoryClassName;

        if ($repositoryClass === null) {
            return [
                sprintf(', %s $entityManager', Str::getShortClassName(EntityManagerInterface::class)),
                sprintf(
                    "\$entityManager->getRepository(%s::class)->createQueryBuilder('%s')",
                    $entityShortName,
                    $alias,
                ),
            ];
        }

        $repositoryShortName = Str::getShortClassName($repositoryClass);
        $repositoryVariable = Str::asLowerCamelCase($repositoryShortName);

        return [
            sprintf(', %s $%s', $repositoryShortName, $repositoryVariable),
            sprintf("\$%s->createQueryBuilder('%s')", $repositoryVariable, $alias),
        ];
    }
}
