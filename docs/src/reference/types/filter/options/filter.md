<script setup>
import { computed } from 'vue'

const props = defineProps({
    defaults: {
        type: Object,
        default: () => ({}),
    },
})

const resolvedDefaults = computed(() => ({
    label: 'null',
    formType: 'Symfony\\Component\\Form\\Extension\\Core\\Type\\TextType',
    formOptions: '[]',
    defaultOperator: 'Kreyu\\Bundle\\DataTableBundle\\Filter\\Operator::Equals',
    supportedOperators: '[]',
    activeFilterFormatter: 'null',
    ...props.defaults,
}))
</script>

### `label`

- **type**: `null`, `bool`, `string` or `Symfony\Contracts\Translation\TranslatableInterface`
- **default**: `{{ resolvedDefaults.label }}`

Sets the label that will be used when rendering the filter.

When value is `null`, the data table's label strategy builds the label from the filter name.
The default strategy uses a sentence cased filter name, for example:

| Filter name | Guessed label |
|-------------|---------------|
| name        | Name          |
| firstName   | First name    |

### `label_translation_parameters`

- **type**: `array`
- **default**: `[]`

Sets the parameters used when translating the `label` option.

### `translation_domain`

- **type**: `null`, `false` or `string`
- **default**: `null`, which uses the data table's translation domain

Sets the translation domain used when translating the filter label and the translatable filter values.  
Setting the option to `false` disables translation for the filter.

### `query_path`

- **type**: `null` or `string`
- **default**: `null` the query path is guessed from the filter name

Sets the path used in the proxy query to perform the filtering on.

### `form_type`

- **type**: `string`
- **default**: `'{{ resolvedDefaults.formType }}'`

This is the form type used to render the filter value field.

### `form_options`

- **type**: `array`
- **default**: `{{ resolvedDefaults.formOptions }}`

This is the array that's passed to the form type specified in the `form_type` option.
The bundle adds `'required' => false`, unless you set `required` yourself.

### `operator_form_type`

- **type**: `string`
- **default**: `'Kreyu\Bundle\DataTableBundle\Filter\Form\Type\OperatorType'`

This is the form type used to render the filter operator field.

### `operator_form_options`

- **type**: `array`
- **default**: `[]`

This is the array that's passed to the form type specified in the `operator_form_type` option.
The bundle adds the supported operators as `choices` and the default operator as `empty_data`, unless you set them yourself.

### `operator_selectable`

- **type**: `bool`
- **default**: `false`

Determines whether the operator can be selected by the user.

### `default_operator`

- **type**: `Kreyu\Bundle\DataTableBundle\Filter\Operator`
- **default**: `{{ resolvedDefaults.defaultOperator }}`

Determines a default operator for the filter.

### `supported_operators`

- **type**: `Kreyu\Bundle\DataTableBundle\Filter\Operator[]`
- **default**: `{{ resolvedDefaults.supportedOperators }}`

Sets the operators the user can pick when `operator_selectable` is `true`.
The default operator is always added to the list.
See [how operators treat lists and `NULL`](../../../../docs/components/filters.md#how-operators-compare).

### `active_filter_formatter`

- **type**: `null` or `callable`
- **default**: `{{ resolvedDefaults.activeFilterFormatter }}`

Formats the value shown in the active filter chip.
The callable gets `FilterData`, the filter and its options.
`null` shows the value [the way the form does](../../../../docs/components/filters.md#formatting-active-filter-value): choice labels, formatted dates, "Yes" for a ticked checkbox.
