<script setup>
    import FilterTypeOptions from "../options/filter.md";
    import DoctrineOrmFilterTypeOptions from "../options/doctrine-orm.md";
</script>

# Doctrine ORM EntityFilterType

The Doctrine ORM [`EntityFilterType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Bridge/Doctrine/Orm/Filter/Type/EntityFilterType.php) represents a filter that operates on an entity values.

## Options

### `choice_label`

- **type**: `null`, `string` or `callable`
- **default**: `null`, which uses the form's `choice_label`

This is the property that should be used for displaying the entities as text in the active filter HTML element.
Set it only if the chip should show another text than the form:

```php
use App\Entity\Category;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\EntityFilterType;
// ...

$builder->addFilter('category', EntityFilterType::class, [
    'form_options' => [
        'class' => Category::class,
        'choice_label' => 'fullPath', // label in the form, and in the chip by default
    ],
    'choice_label' => 'displayName', // label in the chip
]);
```

If several entities are selected, the chip joins their labels: `Laptops, Phones`.

The chip can't use the form's `choice_label` if it's a callback that requires the choice key or value too.
Without a usable label, the entity is cast to a string, so it must have a `__toString()` method.

Pass a callback for more control. It gets the selected entity:

```php
use App\Entity\Category;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\EntityFilterType;
// ...

$builder->addFilter('category', EntityFilterType::class, [
    'form_options' => [
        'class' => Category::class,
        'choice_label' => 'displayName',
    ],
    'choice_label' => function (Category $category): string {
        return $category->getDisplayName();
    },
]);
```

::: tip This option works like a `choice_label` option in `ChoiceType` form option. 
When passing a string, the `choice_label` option is a property path. So you can use anything supported by the [PropertyAccess component](https://symfony.com/doc/current/components/property_access.html).

For example, if the translations property is actually an associative array of objects, each with a name property, then you could do this:

```php
use App\Entity\Category;
use Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\Type\EntityFilterType;
// ...

$builder->addFilter('category', EntityFilterType::class, [
    'form_options' => [
        'class' => Category::class,
        'choice_label' => 'displayName',
    ],
    'choice_label' => 'translations[en].name',
]);
```
:::

## Inherited options

With `form_type` left as `EntityType` and a `class` form option, `choice_value` defaults to the entity's identifier field, e.g. `id`.
This lets the form select an entity restored from [persistence](../../../../docs/features/filtering.md#saving-applied-filters), which Doctrine doesn't manage.
Entities with a composite identifier get no default.

<FilterTypeOptions :defaults="{
    formType: 'Symfony\\Bridge\\Doctrine\\Form\\Type\\EntityType',
    formOptions: `['choice_value' => entity identifier field, e.g. 'id']`,
    supportedOperators: '[Operator::Equals, Operator::NotEquals, Operator::In, Operator::NotIn]',
    activeFilterFormatter: 'new EntityActiveFilterFormatter()'
}" />

<DoctrineOrmFilterTypeOptions/>