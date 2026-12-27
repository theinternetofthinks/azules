{*
  Reusable tag-picker field.
  Params:
    label       (string)  Field label
    help        (string)  Help text under label (optional)
    field_name  (string)  HTML name for hidden inputs (e.g. "status_valid[]")
    field_id    (string)  Base id for a11y bindings (e.g. "revi-status-valid")
    options     (array)   Array of associative items with at least: <value_key>, <name_key>, selected
    value_key   (string)  Key inside each option for the value (default: value)
    name_key    (string)  Key inside each option for the visible name (default: name)
    add_label   (string)  Placeholder for the add input (optional)
    empty_label (string)  Message when no options available
*}
{if !isset($value_key)}{assign var='value_key' value='value'}{/if}
{if !isset($name_key)}{assign var='name_key' value='name'}{/if}
{if !isset($add_label)}{assign var='add_label' value='Buscar...'}{/if}
{if !isset($empty_label)}{assign var='empty_label' value='No hay más opciones disponibles.'}{/if}

<div class="revi__field">
    <label for="{$field_id|escape:'html':'UTF-8'}-input">{$label|escape:'html':'UTF-8'}</label>
    {if isset($help) && $help}
        <p class="revi__inlineHelp">{$help|escape:'html':'UTF-8'}</p>
    {/if}

    <div class="revi__tagPicker"
         data-revi-tag-picker
         data-field-name="{$field_name|escape:'html':'UTF-8'}"
         data-field-id="{$field_id|escape:'html':'UTF-8'}">

        <div class="revi__tagPickerChips" role="list">
            {foreach from=$options item=opt}
                {if $opt[$selected_key|default:'selected']}
                    <span class="revi__tag" role="listitem" data-tag-value="{$opt[$value_key]|escape:'html':'UTF-8'}">
                        <span class="revi__tagLabel">{$opt[$name_key]|escape:'html':'UTF-8'}</span>
                        <button type="button" class="revi__tagRemove"
                                data-tag-remove
                                aria-label="{$reviUiLabels.remove|escape:'html':'UTF-8'}: {$opt[$name_key]|escape:'html':'UTF-8'}">×</button>
                        <input type="hidden" name="{$field_name|escape:'html':'UTF-8'}" value="{$opt[$value_key]|escape:'html':'UTF-8'}">
                    </span>
                {/if}
            {/foreach}
        </div>

        <div class="revi__tagPickerInputWrap">
            <input type="text"
                   class="revi__tagPickerInput"
                   id="{$field_id|escape:'html':'UTF-8'}-input"
                   placeholder="{$add_label|escape:'html':'UTF-8'}"
                   role="combobox"
                   aria-expanded="false"
                   aria-autocomplete="list"
                   aria-controls="{$field_id|escape:'html':'UTF-8'}-list"
                   autocomplete="off">

            <ul class="revi__tagPickerDropdown"
                id="{$field_id|escape:'html':'UTF-8'}-list"
                role="listbox"
                hidden>
                {foreach from=$options item=opt}
                    <li class="revi__tagPickerOption{if $opt.selected} is-selected{/if}"
                        role="option"
                        data-option-value="{$opt[$value_key]|escape:'html':'UTF-8'}"
                        data-option-name="{$opt[$name_key]|escape:'html':'UTF-8'}"
                        aria-selected="false">
                        {$opt[$name_key]|escape:'html':'UTF-8'}
                    </li>
                {/foreach}
                <li class="revi__tagPickerEmpty" role="presentation" hidden>{$empty_label|escape:'html':'UTF-8'}</li>
            </ul>
        </div>
    </div>
</div>
