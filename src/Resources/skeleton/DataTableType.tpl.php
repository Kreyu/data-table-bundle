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
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
<?php foreach ($columns as $name => $type) { ?>
            ->addColumn('<?php echo $name; ?>', <?php echo $type; ?>::class, ['sort' => true])
<?php } ?>
<?php foreach ($filters as $name => $type) { ?>
            ->addFilter('<?php echo $name; ?>', <?php echo $type; ?>::class)
<?php } ?>
        ;
    }
}
