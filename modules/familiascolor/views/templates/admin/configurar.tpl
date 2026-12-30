<link rel="stylesheet" href="{$famcolor_css|escape:'html':'UTF-8'}">

<div class="panel" id="famcolor">
  <div class="panel-heading"><i class="icon-tint"></i> Colores y familias</div>

  {if !$famcolor_activo}
    <div class="alert alert-info">
      Todavía no se ha tocado ningún producto. Revisa la tabla y pulsa <strong>Guardar y aplicar</strong>.
    </div>
  {else}
    <p class="help-block">Última aplicación completa: {$famcolor_ultima|escape:'html':'UTF-8'}. Los productos que guardes a partir de ahora se actualizan solos.</p>
  {/if}

  <div class="famcolor-barra">
    <div class="btn-group" role="group" aria-label="Mostrar">
      <button type="button" class="btn btn-default" data-estado="sin">Sin familia ({$famcolor_resumen.sin|intval})</button>
      <button type="button" class="btn btn-default" data-estado="dudoso">Por confirmar ({$famcolor_resumen.dudoso|intval})</button>
      <button type="button" class="btn btn-default" data-estado="manual">Corregidos ({$famcolor_resumen.manual|intval})</button>
      <button type="button" class="btn btn-default" data-estado="">Todos ({$famcolor_total|intval})</button>
    </div>
    <input type="search" class="form-control" id="famcolor-buscar" placeholder="Buscar un color" aria-label="Buscar un color">
  </div>

  <table class="table">
    <thead><tr><th>Color</th><th class="text-right">Productos</th><th>Familias</th><th></th></tr></thead>
    <tbody id="famcolor-filas"></tbody>
  </table>
  <p id="famcolor-vacio" class="help-block" hidden>No hay colores que mostrar aquí.</p>
  <button type="button" class="btn btn-default" id="famcolor-mas" hidden>Mostrar más</button>

  <form method="post" action="{$famcolor_url|escape:'html':'UTF-8'}" id="famcolor-form">
    <input type="hidden" name="famcolor_cambios" value="[]">
    <div class="panel-footer">
      <button type="submit" name="famcolorAplicar" value="1" class="btn btn-primary pull-right"><i class="icon-check"></i> Guardar y aplicar</button>
      <button type="submit" name="famcolorGuardar" value="1" class="btn btn-default pull-right famcolor-guardar">Solo guardar</button>
      <span id="famcolor-pendientes" class="help-block" aria-live="polite"></span>
    </div>
  </form>
</div>

{if $famcolor_conteo}
<div class="panel">
  <div class="panel-heading"><i class="icon-bar-chart"></i> Productos por familia</div>
  <p>{foreach $famcolor_conteo as $f}<span class="famcolor-conteo"><strong>{$f.nombre|escape:'html':'UTF-8'}</strong> {$f.productos|intval}</span>{/foreach}</p>
</div>
{/if}

<div class="panel">
  <div class="panel-heading"><i class="icon-file-text"></i> CSV</div>
  <p>Sirve para revisar los colores en Excel o para llevar tus correcciones de una tienda a otra.</p>
  <form method="post" action="{$famcolor_url|escape:'html':'UTF-8'}" enctype="multipart/form-data" class="famcolor-csv">
    <button type="submit" name="famcolorExportar" value="1" class="btn btn-default"><i class="icon-download"></i> Exportar</button>
    <input type="file" name="famcolor_csv" accept=".csv,text/csv" aria-label="Archivo CSV">
    <button type="submit" name="famcolorImportar" value="1" class="btn btn-default"><i class="icon-upload"></i> Importar</button>
  </form>
</div>

<div class="panel">
  <div class="panel-heading"><i class="icon-cogs"></i> De dónde se leen los colores</div>
  <form method="post" action="{$famcolor_url|escape:'html':'UTF-8'}">
    <div class="row">
      <div class="col-lg-6">
        <h4>Grupos de atributos</h4>
        <div class="famcolor-lista">
        {foreach $famcolor_grupos as $g}
          <label><input type="checkbox" name="famcolor_grupos[]" value="{$g.id|intval}"{if in_array($g.id, $famcolor_grupos_sel)} checked{/if}> {$g.name|escape:'html':'UTF-8'}</label>
        {/foreach}
        </div>
      </div>
      <div class="col-lg-6">
        <h4>Características</h4>
        <div class="famcolor-lista">
        {foreach $famcolor_caracteristicas as $g}
          <label><input type="checkbox" name="famcolor_caracteristicas[]" value="{$g.id|intval}"{if in_array($g.id, $famcolor_caracteristicas_sel)} checked{/if}> {$g.name|escape:'html':'UTF-8'}</label>
        {/foreach}
        </div>
      </div>
    </div>
    <div class="panel-footer">
      <button type="submit" name="famcolorOrigenes" value="1" class="btn btn-default pull-right">Guardar orígenes</button>
    </div>
  </form>
</div>

<div class="panel">
  <div class="panel-heading"><i class="icon-time"></i> Tarea programada</div>
  <p>Llama a esta dirección después de cada importación por SQL o programa externo, o una vez al día desde Plesk:</p>
  <input type="text" class="form-control" readonly value="{$famcolor_cron|escape:'html':'UTF-8'}" onclick="this.select()" aria-label="Dirección de la tarea programada">
</div>

<script>window.famcolorDatos = {$famcolor_json nofilter};</script>
<script src="{$famcolor_js|escape:'html':'UTF-8'}"></script>
