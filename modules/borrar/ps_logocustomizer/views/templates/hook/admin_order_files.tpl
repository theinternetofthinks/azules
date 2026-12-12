<div class="card">
  <h3 class="card-header">
    {l s='Archivos de Logo Customizer' mod='ps_logocustomizer'}
  </h3>
  <div class="card-body">
    <table class="table">
      <thead>
        <tr>
          <th>{l s='Producto' mod='ps_logocustomizer'}</th>
          <th>{l s='Tipo' mod='ps_logocustomizer'}</th>
          <th>{l s='Archivo' mod='ps_logocustomizer'}</th>
          <th>{l s='Fecha' mod='ps_logocustomizer'}</th>
        </tr>
      </thead>
      <tbody>
        {foreach from=$logocustomizer_uploads item=upload}
          <tr>
            <td>#{$upload.id_product}</td>
            <td>{$upload.customization_type}</td>
            <td>
              <a href="{$logocustomizer_download_base}{$upload.file_path}" target="_blank">
                {$upload.original_name}
              </a>
            </td>
            <td>{$upload.date_add}</td>
          </tr>
        {/foreach}
      </tbody>
    </table>
  </div>
</div>
