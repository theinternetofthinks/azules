{*
  Hook diagnostics + full catalog — second section in the Reseñas tab.
  Consumed variables:
   - $REVI_HOOK_AGGREGATES  (good/info/warning/danger/neutral/theme/last_scan_relative)
   - $REVI_HOOK_CATALOG     (groups with rows)
   - $REVI_HOOK_AJAX_URL    (endpoint for toggle ajax)
*}
{if isset($REVI_HOOK_CATALOG) && $REVI_HOOK_CATALOG}
<section class="revi__sectionCard" data-revi-hook-panel data-ajax-url="{$REVI_HOOK_AJAX_URL|escape:'html':'UTF-8'}">
    <div class="revi__sectionHeader">
        <div>
            <h3>{l s='Hooks y compatibilidad con tu theme' mod='revi'}</h3>
            <p>{l s='Aquí ves cómo encaja Revi con tu plantilla: qué hooks están activos, cuáles puedes activar y cuáles tu theme probablemente no renderiza.' mod='revi'}</p>
        </div>
    </div>

    {if $REVI_HOOK_AGGREGATES}
        <div class="revi__hookStats" data-revi-hook-stats>
            <div class="revi__hookStat revi__hookStat--good">
                <span class="revi__hookStat-dot" aria-hidden="true"></span>
                <span class="revi__hookStat-value" data-tone="good">{$REVI_HOOK_AGGREGATES.good|intval}</span>
                <span class="revi__hookStat-label">{l s='Activos' mod='revi'}</span>
            </div>
            <div class="revi__hookStat revi__hookStat--info">
                <span class="revi__hookStat-dot" aria-hidden="true"></span>
                <span class="revi__hookStat-value" data-tone="info">{$REVI_HOOK_AGGREGATES.info|intval}</span>
                <span class="revi__hookStat-label">{l s='Enganchados' mod='revi'}</span>
            </div>
            <div class="revi__hookStat revi__hookStat--warning">
                <span class="revi__hookStat-dot" aria-hidden="true"></span>
                <span class="revi__hookStat-value" data-tone="warning">{$REVI_HOOK_AGGREGATES.warning|intval}</span>
                <span class="revi__hookStat-label">{l s='Revisar theme' mod='revi'}</span>
            </div>
            <div class="revi__hookStat revi__hookStat--danger">
                <span class="revi__hookStat-dot" aria-hidden="true"></span>
                <span class="revi__hookStat-value" data-tone="danger">{$REVI_HOOK_AGGREGATES.danger|intval}</span>
                <span class="revi__hookStat-label">{l s='Críticos' mod='revi'}</span>
            </div>
            <div class="revi__hookStat revi__hookStat--neutral">
                <span class="revi__hookStat-dot" aria-hidden="true"></span>
                <span class="revi__hookStat-value" data-tone="neutral">{$REVI_HOOK_AGGREGATES.neutral|intval}</span>
                <span class="revi__hookStat-label">{l s='Disponibles' mod='revi'}</span>
            </div>
        </div>

        {if $REVI_HOOK_AGGREGATES.danger > 0}
            <div class="revi__hookAlert revi__hookAlert--danger">
                <span>{l s='Hay hooks esenciales sin conectar. Repara antes de que afecte a pedidos o SEO.' mod='revi'}</span>
                <button type="submit" name="submitRepairHooks" value="1" class="btn btn-secondary">
                    {l s='Reconectar hooks críticos' mod='revi'}
                </button>
            </div>
        {elseif $REVI_HOOK_AGGREGATES.warning > 0}
            <div class="revi__hookAlert revi__hookAlert--warning">
                <span>{l s='Algunos hooks están enganchados pero tu theme no parece invocarlos. Revisa los grupos de abajo para ver cuáles.' mod='revi'}</span>
            </div>
        {/if}

        <div class="revi__hookScan">
            <div class="revi__hookScanCopy">
                {if $REVI_HOOK_AGGREGATES.theme}
                    <strong>{l s='Theme analizado:' mod='revi'} <span>{$REVI_HOOK_AGGREGATES.theme|escape:'html':'UTF-8'}</span></strong>
                {else}
                    <strong>{l s='Theme sin analizar' mod='revi'}</strong>
                {/if}
                <span>
                    {if $REVI_HOOK_AGGREGATES.last_scan_relative}
                        {l s='Última comprobación' mod='revi'} {$REVI_HOOK_AGGREGATES.last_scan_relative|escape:'html':'UTF-8'}
                    {else}
                        {l s='Sin datos de compatibilidad. Lanza un análisis para rellenar los estados.' mod='revi'}
                    {/if}
                </span>
            </div>
            <div class="revi__hookScanActions">
                <input type="hidden" name="deep_scan" value="0" id="revi-deep-scan-flag">
                <button type="submit" name="submitRescanTheme" value="1"
                        class="btn btn-secondary revi__buttonGhost revi__hookScanBtn"
                        onclick="document.getElementById('revi-deep-scan-flag').value='0';">
                    {l s='Análisis rápido' mod='revi'}
                </button>
                <button type="submit" name="submitRescanTheme" value="1"
                        class="btn btn-secondary revi__buttonGhost revi__hookScanBtn"
                        onclick="if(!confirm('{l s='El análisis completo recorre TODO el theme (puede tardar varios segundos en themes grandes). ¿Continuar?' mod='revi' js=1}')){ return false; } document.getElementById('revi-deep-scan-flag').value='1';">
                    {l s='Análisis completo' mod='revi'}
                </button>
            </div>
        </div>
    {/if}

    <div class="revi__hookCatalogBody" data-revi-hook-catalog>
        {foreach from=$REVI_HOOK_CATALOG key=groupId item=group}
            <details class="revi__hookGroup" data-group-id="{$groupId|escape:'html':'UTF-8'}">
                <summary class="revi__hookGroupHead">
                    <h4>{$group.title|escape:'html':'UTF-8'}
                        <span class="revi__hookGroupCount" data-registered="{$group.registered_count|intval}" data-total="{$group.total_count|intval}">{$group.registered_count|intval}/{$group.total_count|intval}</span>
                    </h4>
                    <p>{$group.description|escape:'html':'UTF-8'}</p>
                </summary>

                <ul class="revi__hookCatalogList">
                    {foreach from=$group.rows item=row}
                        <li class="revi__hookCatalogItem revi__hookItem--{$row.tone|escape:'html':'UTF-8'}"
                            data-hook-row
                            data-hook-id="{$row.id|escape:'html':'UTF-8'}">
                            <div class="revi__hookCatalogItemMain">
                                <span class="revi__hookDot" aria-hidden="true"></span>
                                <div class="revi__hookCopy">
                                    <div class="revi__hookCopyHead">
                                        <strong>{$row.title|escape:'html':'UTF-8'}</strong>
                                        <code>{$row.hook|escape:'html':'UTF-8'}</code>
                                        {if !empty($row.theme_dependent)}
                                            <span class="revi__hookThemeBadge">{l s='Theme' mod='revi'}</span>
                                        {/if}
                                    </div>
                                    {if !empty($row.description)}
                                        <p class="revi__hookDescription">{$row.description|escape:'html':'UTF-8'}</p>
                                    {/if}
                                </div>
                            </div>

                            <div class="revi__hookCatalogItemAside">
                                <span class="revi__hookStatus" data-hook-status-label>{$row.status_label|escape:'html':'UTF-8'}</span>
                                {if $row.criticality == 'required'}
                                    <span class="revi__hookLocked" title="{l s='Obligatorio' mod='revi'}">🔒</span>
                                {else}
                                    <button type="button"
                                            class="btn {if $row.registered}btn-secondary revi__buttonGhost{else}btn-secondary{/if} revi__hookToggleBtn"
                                            data-revi-hook-toggle
                                            data-hook-id="{$row.id|escape:'html':'UTF-8'}"
                                            data-hook-action="{if $row.registered}deactivate{else}activate{/if}"
                                            data-label-activate="{l s='Activar' mod='revi'}"
                                            data-label-deactivate="{l s='Desactivar' mod='revi'}">
                                        {if $row.registered}{l s='Desactivar' mod='revi'}{else}{l s='Activar' mod='revi'}{/if}
                                    </button>
                                {/if}
                            </div>

                            {if !empty($row.template_snippet)}
                                <div class="revi__hookSnippet">
                                    <label>
                                        {if $row.tone == 'warning'}
                                            {l s='Tu theme no invoca este hook. Añade el código en tu plantilla:' mod='revi'}
                                        {else}
                                            {l s='Código para tu plantilla' mod='revi'}
                                        {/if}
                                    </label>
                                    <div class="revi__hookSnippetBox">
                                        <code id="revi-snippet-{$row.id|escape:'html':'UTF-8'}">{$row.template_snippet|escape:'html':'UTF-8'}</code>
                                        <button type="button" class="revi__hookSnippetCopy"
                                                id="revi-snippet-btn-{$row.id|escape:'html':'UTF-8'}"
                                                onclick="copyToClipboard('revi-snippet-{$row.id|escape:'html':'UTF-8'}', 'revi-snippet-btn-{$row.id|escape:'html':'UTF-8'}')"
                                                title="{l s='Copiar al portapapeles' mod='revi'}">
                                            <i class="material-icons" aria-hidden="true">content_copy</i>
                                        </button>
                                    </div>
                                    <p id="revi-snippet-btn-{$row.id|escape:'html':'UTF-8'}-status" class="revi__copyStatus" role="status"></p>
                                    {if !empty($row.snippet_hint)}
                                        <p class="revi__hookSnippetHint">{$row.snippet_hint|escape:'html':'UTF-8'}</p>
                                    {/if}
                                </div>
                            {/if}
                        </li>
                    {/foreach}
                </ul>
            </details>
        {/foreach}
    </div>

    <div class="revi__hookToast" data-revi-hook-toast hidden></div>
</section>
{/if}
