<script setup>
    import FilterTypeOptions from "../options/filter.md";
    import DoctrineOrmFilterTypeOptions from "../options/doctrine-orm.md";
</script>

# Doctrine ORM BooleanFilterType

The Doctrine ORM [`BooleanFilterType`](https://github.com/Kreyu/data-table-bundle/blob/main/src/Bridge/Doctrine/Orm/Filter/Type/BooleanFilterType.php) represents a filter that operates on a boolean values.

## Options

This filter type has no additional options.

## Inherited options

The `form_options` defaults apply only while `form_type` stays `ChoiceType`. Keys you pass win.

<FilterTypeOptions :defaults="{
    formType: 'Symfony\\Component\\Form\\Extension\\Core\\Type\\ChoiceType',
    formOptions: `['choices' => ['Yes' => true, 'No' => false], 'choice_translation_domain' => 'KreyuDataTable']`,
    supportedOperators: '[Operator::Equals, Operator::NotEquals]',
    activeFilterFormatter: 'a closure that shows the translated Yes or No'
}" />

<DoctrineOrmFilterTypeOptions/>
