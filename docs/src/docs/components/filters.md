# Filters

[[toc]]

## Adding filters

To add a filter, use the data table builder's `addFilter()` method:

```php
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\NumericFilterType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\StringFilterType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\DateTimeFilterType;

class UserDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addFilter('id', NumericFilterType::class)
            ->addFilter('name', StringFilterType::class)
            ->addFilter('createdAt', DateTimeFilterType::class)
        ;
    }
}
```

This method accepts _three_ arguments:

- filter name;
- filter type — with a fully qualified class name;
- filter options — defined by the filter type, used to configure the filter;

For reference, see [available filter types](../../reference/types/filter.md).

### Case-insensitive filters for Postgres or MySQL with a case sensitive collation

If your database does `LIKE` comparisons in a case-sensitive manner (aka `A` is not the same as `a`), but you want
a filter to be case-insensitive, use the `lower` (or `upper`) option of Doctrine ORM filter types.
It wraps both sides of the comparison in `LOWER()` (or `UPPER()`). For optimal performance, it is recommended to
create an additional index in the database on the column with the `lower` function.

```php
     $builder
        ->addFilter('name', StringFilterType::class, [
            'lower' => true,
        ])
    ;
```

## Creating filter types

This bundle comes with plenty of the [built-in filter types](../../reference/types/filter.md). 
However, those may not cover complex cases. Luckily, creating custom filter types are easy.

Filter types are classes that implement [`FilterTypeInterface`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Filter/Type/FilterTypeInterface.php). However, it's better to extend from the [`AbstractFilterType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Filter/Type/AbstractFilterType.php):

```php
use Kreyu\Bundle\DataTableBundle\Filter\Type\AbstractFilterType;

class PhoneNumberFilterType extends AbstractFilterType
{
}
```

<div class="tip custom-block" style="padding-top: 8px;">

Recommended namespace for the filter type classes is `App\DataTable\Filter\Type\`.

</div>

### Filter type inheritance

If you take a look at the [`AbstractFilterType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Filter/Type/AbstractFilterType.php), you'll see that `getParent()` method returns fully-qualified name of the `FilterType` type class.
This is the type that defines all the required options, such as `label`, `form_type`, `form_options`, etc.

::: danger This is not recommended: do _not_ use PHP inheritance!
```php
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\StringFilterType;

class PhoneNumberFilterType extends StringFilterType
{
}
```
:::

::: tip This is recommended: provide parent using the `getParent()` method
```php
use Kreyu\Bundle\DataTableBundle\Filter\Type\AbstractFilterType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\StringFilterType;

class PhoneNumberFilterType extends AbstractFilterType
{
    public function getParent(): ?string
    {
        return StringFilterType::class;
    }
}
```
:::

`StringFilterType` is `final`, like most built-in filter types, so the PHP inheritance example above fails with a fatal error.
In your own types, PHP inheritance may cause unexpected behavior with [filter type extensions](#filter-type-extensions).

### Form type and options

To define form type and its options for the filter, use `form_type` and `form_options` options:

```php
use Kreyu\Bundle\DataTableBundle\Filter\Type\AbstractFilterType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ColorFilterType extends AbstractFilterType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'form_type' => ChoiceType::class,
            'form_options' => [
                'choices' => [
                    // label => filter value
                    'Red' => '#F44336',
                    'Green' => '#4CAF50',
                    'Blue' => '#2196F3',
                ],
            ],
        ]);
    }
}
```

### Creating filter handler

Filter type classes is used to define the filter, not the actual logic executed when the filter is used.
This logic should be delegated to a filter handler instead. Filter handlers are classes that implement [`FilterHandlerInterface`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Filter/FilterHandlerInterface.php):

```php
use Kreyu\Bundle\DataTableBundle\Filter\FilterHandlerInterface;
use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;

class CustomFilterHandler implements FilterHandlerInterface
{
    public function handle(ProxyQueryInterface $query, FilterData $data, FilterInterface $filter): void
    {
        // ...
    }
}
```
<div class="tip custom-block" style="padding-top: 8px;">

For example, take a look at the [`DoctrineOrmFilterHandler`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Bridge/Doctrine/Orm/Filter/DoctrineOrmFilterHandler.php),
which is used by all Doctrine ORM integration filter types.

</div>

The filter handler can be applied to a custom filter type by using the filter builder's `setHandler()` method:

```php
use Kreyu\Bundle\DataTableBundle\Filter\Type\AbstractFilterType;
use Kreyu\Bundle\DataTableBundle\Filter\FilterBuilderInterface;

class CustomFilterType extends AbstractFilterType
{
    public function buildFilter(FilterBuilderInterface $builder, array $options): void
    {
        $builder->setHandler(new CustomFilterHandler());
    }
}
```

If separate class seems like an overkill, you can implement the handler interface on the type class instead:

```php
use Kreyu\Bundle\DataTableBundle\Filter\Type\AbstractFilterType;
use Kreyu\Bundle\DataTableBundle\Filter\FilterBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterHandlerInterface;
use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;

class CustomFilterType extends AbstractFilterType implements FilterHandlerInterface
{
    public function buildFilter(FilterBuilderInterface $builder, array $options): void
    {
        $builder->setHandler($this);
    }
    
    public function handle(ProxyQueryInterface $query, FilterData $data, FilterInterface $filter): void
    {
        // ...
    }
}
```

## Filter type extensions

Filter type extensions allows modifying configuration of the existing filter types, even the built-in ones.
Let's assume we want to [change the default operator](#changing-default-operator) of [`StringFilterType`](../../reference/types/filter/doctrine-orm/string.md)
to `Operator::Equals`, so it is not necessary to pass `default_operator` option for each filter using this type.

Filter type extensions are classes that implement [`FilterTypeExtensionInterface`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Filter/Extension/FilterTypeExtensionInterface.php).
However, it's better to extend [`AbstractFilterTypeExtension`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Filter/Extension/AbstractFilterTypeExtension.php):

```php
use Kreyu\Bundle\DataTableBundle\Filter\Extension\AbstractFilterTypeExtension;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\StringFilterType;
use Kreyu\Bundle\DataTableBundle\Filter\Operator;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DefaultOperatorStringFilterTypeExtension extends AbstractFilterTypeExtension
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('default_operator', Operator::Equals);
    }
    
    public static function getExtendedTypes(): iterable
    {
        return [StringFilterType::class];
    }
}
```

If your extension aims to cover every filter type in the system, return the base [`FilterType`](../../reference/types/filter/filter.md) from `getExtendedTypes()`.

## Formatting active filter value

When the filter is active, its value is rendered to the user as a "pill", which removes the filter upon clicking it.
The "pill" shows the value the way the form does:

| Form type                                                      | Shown value                         |
|----------------------------------------------------------------|-------------------------------------|
| `ChoiceType`, `EnumType`, `EntityType` and types based on them | Label of each selected choice       |
| `CheckboxType`                                                 | "Yes"                               |
| `DateType`, `DateTimeType`, `TimeType`, `DateRangeType`        | Formatted date or time              |
| Any other                                                      | The value, which must be stringable |

If you want to show something else, use the `active_filter_formatter` option.
For example, to show a price range instead of the number the user typed:

```php
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\NumericFilterType;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\Operator;

class ProductDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addFilter('price', NumericFilterType::class, [
                'default_operator' => Operator::LessThanEquals,
                'active_filter_formatter' => fn (FilterData $data) => 'up to €'.$data->getValue(),
            ])
        ;
    }
}
```

::: tip Filtering by an entity?
[`EntityFilterType`](../../reference/types/filter/doctrine-orm/entity.md) shows the form's `choice_label`, or the filter's own [`choice_label`](../../reference/types/filter/doctrine-orm/entity.md#choice-label) option.
:::

::: tip Filtering with a checkbox?
An unticked checkbox isn't an active filter, so its handler doesn't run. To filter by both states, use a `ChoiceType` with a "Yes" and a "No" choice.
:::

## Changing default operator

Let's assume, that the application contains a `Book` entity with ISBN:

```php
readonly class Book
{
    public function __construct(
        public string $isbn,
    ) {}
}
```

If we use a [StringFilterType](../../reference/types/filter/doctrine-orm/string.md) on the `isbn` column, the filter will perform partial matching (`LIKE %value%`),
because the filter type has `default_operator` option set to `Operator::Contains`. 
In this case, we want to perform exact matching, therefore, we have to change this option value to `Operator::Equals`:

```php
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\StringFilterType;
use Kreyu\Bundle\DataTableBundle\Filter\Operator;

class BookDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addFilter('isbn', StringFilterType::class, [
                'default_operator' => Operator::Equals,
            ])
        ;
    }
}
```

<div class="tip custom-block" style="padding-top: 8px;">

Each filter supports different set of operators.

</div>

<div class="tip custom-block" style="padding-top: 8px;">
 
To change default operator filter type without having to explicitly provide the `default_operator`, 
consider creating a [filter type extension](#filter-type-extensions).

</div>

## Displaying operator selector

The operator can be selected by the user, when operator selector is visible.
By default, the operator selector is **not** visible. To show it, set the `operator_selectable` option:

```php
use Kreyu\Bundle\DataTableBundle\DataTableBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\StringFilterType;
use Kreyu\Bundle\DataTableBundle\Filter\Operator;

class BookDataTableType extends AbstractDataTableType
{
    public function buildDataTable(DataTableBuilderInterface $builder, array $options): void
    {
        $builder
            ->addFilter('isbn', StringFilterType::class, [
                'operator_selectable' => true,
            ])
        ;
    }
}
```

## How operators compare

Doctrine ORM filters turn the operator into a DQL expression, so the database's rules apply:

| Case | Result |
|------|--------|
| "Equals" with several values | rows that match any of them (`IN`) |
| "Not equals" with several values | rows that match none of them (`NOT IN`) |
| "Not equals", "Not in" or "Not contains" on a `NULL` column | the row is left out |

::: tip Including rows without a value
In SQL, a comparison with `NULL` is never true, so "not equals Red" doesn't return products without a color.
To return them too, add the condition in a [`PRE_APPLY_EXPRESSION`](../integrations/doctrine-orm/events.md#preapplyexpressionevent) listener:

```php
use Doctrine\ORM\Query\Expr;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Event\DoctrineOrmFilterEvents;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Event\PreApplyExpressionEvent;
use Kreyu\Bundle\DataTableBundle\Filter\Operator;

$builder
    ->getFilter('color')
    ->addEventListener(
        DoctrineOrmFilterEvents::PRE_APPLY_EXPRESSION,
        function (PreApplyExpressionEvent $event): void {
            if ($event->getData()->getOperator() !== Operator::NotEquals) {
                return;
            }

            $event->setExpression(
                (new Expr())->orX($event->getExpression(), 'product.color IS NULL'),
            );
        },
    )
;
```
:::

## Operator form type and options

You can customize form type and options of the operator form field, using `operator_form_type` and `operator_form_options`:

```php
use Kreyu\Bundle\DataTableBundle\Filter\Type\AbstractFilterType;
use Kreyu\Bundle\DataTableBundle\Filter\Form\Type\OperatorType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductFilterType extends AbstractFilterType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            // Note: this is default operator type
            'operator_form_type' => OperatorType::class,
            'operator_form_options' => [
                'required' => true,
            ],
        ]);
    }
}
```
