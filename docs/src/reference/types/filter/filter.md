<script setup>
    import FilterTypeOptions from "./options/filter.md";
</script>

# FilterType

The [`FilterType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Filter/Type/FilterType.php) represents a base filter used as a parent for every other filter type in the bundle.

Use it directly if the data of the table is [a closure](../../../docs/features/data-sources.md#passing-a-closure): the closure reads the value with `ListQuery::getFilter()`. With other data, it throws a `LogicException` once the user applies it, because nothing would filter the rows.

## Options

<FilterTypeOptions />
