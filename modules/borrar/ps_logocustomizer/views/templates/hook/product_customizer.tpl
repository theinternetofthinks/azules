{* Bloque para Creative Elements: se renderiza en displayProductAdditionalInfo *}
<div id="ps-logocustomizer-block" class="ps-logocustomizer-block">
  <h4>{l s='Personaliza tu pedido con tu logotipo' mod='ps_logocustomizer'}</h4>

  <p>{l s='Elige una opción de personalización y sube tu archivo.' mod='ps_logocustomizer'}</p>

  <div class="ps-logocustomizer-options">
    {foreach from=$logocustomizer_options key=option_key item=option_label}
      <label class="ps-logocustomizer-option">
        <input type="radio"
               name="ps_logocustomizer_type"
               value="{$option_key}"
               required>
        <span>{$option_label}</span>
      </label>
    {/foreach}
  </div>

  <div class="ps-logocustomizer-upload">
    <label for="ps_logocustomizer_file">
      {l s='Seleccionar archivo' mod='ps_logocustomizer'}
    </label>
    <input type="file"
           name="ps_logocustomizer_file"
           id="ps_logocustomizer_file"
           accept=".jpg,.jpeg,.png,.pdf"
           required>
    <small>{l s='Formatos permitidos: JPG, PNG, PDF.' mod='ps_logocustomizer'}</small>
  </div>
</div>
