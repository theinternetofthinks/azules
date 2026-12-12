<div class="panel">
  <h3>{l s='Configuración de Personalización con logotipo'}</h3>
  <form method="post" action="">
    <div class="form-group">
      <label>{l s='Categorías donde mostrar el módulo'}</label>
      <select name="PS_LOGOCUSTOMIZER_CATEGORIES[]" multiple size="10" class="form-control">
        {foreach from=$categories item=cat}
          <option value="{$cat.id_category}" {if in_array($cat.id_category, $configured)}selected="selected"{/if}>{$cat.name}</option>
        {/foreach}
      </select>
      <p class="help-block">{l s='El módulo solo se mostrará en productos que pertenezcan a alguna de estas categorías.'}</p>
    </div>

    <hr>

    <div class="form-group">
      <label>{l s='IDs de producto servicio para cada técnica'}</label>
      <p class="help-block">{l s='Introduce el ID del producto servicio que se añadirá al carrito cuando se seleccione la técnica.'}</p>

      <div>
        <label>Pantalla para serigrafía (screen_setup)</label>
        <input type="text" name="PS_LOGOCUSTOMIZER_SERVICE_screen_setup" value="{$services.screen_setup|default:0}" class="form-control">
      </div>

      <div>
        <label>Picaje para bordados (embroidery_digitizing)</label>
        <input type="text" name="PS_LOGOCUSTOMIZER_SERVICE_embroidery_digitizing" value="{$services.embroidery_digitizing|default:0}" class="form-control">
      </div>

      <div>
        <label>Vinilo personalizado (custom_vinyl)</label>
        <input type="text" name="PS_LOGOCUSTOMIZER_SERVICE_custom_vinyl" value="{$services.custom_vinyl|default:0}" class="form-control">
      </div>

      <div>
        <label>Bordado de prenda de pecho (chest_embroidery)</label>
        <input type="text" name="PS_LOGOCUSTOMIZER_SERVICE_chest_embroidery" value="{$services.chest_embroidery|default:0}" class="form-control">
      </div>

      <div>
        <label>Serigrafía logotipo (logo_screenprint)</label>
        <input type="text" name="PS_LOGOCUSTOMIZER_SERVICE_logo_screenprint" value="{$services.logo_screenprint|default:0}" class="form-control">
      </div>
    </div>

    <button type="submit" name="submitPsLogoCustomizer" class="btn btn-primary">{l s='Guardar'}</button>
  </form>
</div>
