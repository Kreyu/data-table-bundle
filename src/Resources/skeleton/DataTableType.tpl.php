<?php echo "<?php\n"; ?>

declare(strict_types=1);

namespace <?php echo $namespace; ?>;

<?php echo $use_statements; ?>

<?php if ($entity !== null) { ?>
/**
 * @extends AbstractDataTableType<<?php echo $entity; ?>>
 */
<?php } ?>
class <?php echo $class_name; ?> extends AbstractDataTableType
{
    private const DEFAULT_PER_PAGE = 25;

    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
<?php foreach ($columns as $name => $type) { ?>
            ->addColumn('<?php echo $name; ?>', <?php echo $type; ?>::class, ['sort' => true])
<?php } ?>
<?php foreach ($filters as $name => $type) { ?>
            ->addFilter('<?php echo $name; ?>', <?php echo $type; ?>::class)
<?php } ?>
            ->setDefaultPaginationData(new PaginationData(page: 1, perPage: self::DEFAULT_PER_PAGE))
        ;
    }
}
