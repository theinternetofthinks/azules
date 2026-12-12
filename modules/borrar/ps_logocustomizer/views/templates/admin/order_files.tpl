<div class="panel">
  <h3>{l s='Archivos de personalización' mod='ps_logocustomizer'}</h3>
  <table class="table">
    <thead>
      <tr>
        <th>{l s='Técnica' mod='ps_logocustomizer'}</th>
        <th>{l s='Producto' mod='ps_logocustomizer'}</th>
        <th>{l s='Archivo' mod='ps_logocustomizer'}</th>
        <th>{l s='Fecha' mod='ps_logocustomizer'}</th>
        <th>{l s='Descargar' mod='ps_logocustomizer'}</th>
      </tr>
    </thead>
    <tbody>
      {foreach from=$ps_logocustomizer_files item=file}
        <tr>
          <td>{$file.tech_key|escape:'html':'UTF-8'}</td>
          <td>{$file.id_product}</td>
          <td>{$file.filename|escape:'html':'UTF-8'}</td>
          <td>{$file.date_add}</td>
          <td>
            <a class="btn btn-default" href="{$file.download_url|escape:'html':'UTF-8'}" target="_blank">
              {l s='Descargar' mod='ps_logocustomizer'}
            </a>
          </td>
        </tr>
      {/foreach}
    </tbody>
  </table>
</div>
