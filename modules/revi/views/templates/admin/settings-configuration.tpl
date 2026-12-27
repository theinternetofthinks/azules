<form method="post" id="revi-settings-form" class="defaultForm form-horizontal revi__settingsForm">
    {if $reviSetupMode == 'connect_only'}
        <div class="revi__toolbar revi__toolbar--connect">
            <button type="submit" value="1" id="module_form_submit_btn" name="submitConfigForm" class="btn btn-primary revi__toolbarSubmit">
                <i class="material-icons md48">done</i>
                {l s='Guardar y conectar' mod='revi'}
            </button>
        </div>
    {else}
        <div class="revi__tabNav" role="tablist" aria-label="{l s='Secciones' mod='revi'}">
            <button type="button" class="revi__tabTrigger is-active" data-tab-target="account" role="tab" id="revi-tab-account" aria-controls="revi-panel-account" aria-selected="true">
                <span>{l s='Cuenta' mod='revi'}</span>
            </button>
            <button type="button" class="revi__tabTrigger" data-tab-target="invitations" role="tab" id="revi-tab-invitations" aria-controls="revi-panel-invitations" aria-selected="false">
                <span>{l s='Invitaciones' mod='revi'}</span>
            </button>
            <button type="button" class="revi__tabTrigger" data-tab-target="reviews" role="tab" id="revi-tab-reviews" aria-controls="revi-panel-reviews" aria-selected="false">
                <span>{l s='Reseñas' mod='revi'}</span>
            </button>
            <button type="button" class="revi__tabTrigger" data-tab-target="seo" role="tab" id="revi-tab-seo" aria-controls="revi-panel-seo" aria-selected="false">
                <span>{l s='SEO y LLM' mod='revi'}</span>
            </button>
            <button type="button" class="revi__tabTrigger" data-tab-target="sync" role="tab" id="revi-tab-sync" aria-controls="revi-panel-sync" aria-selected="false">
                <span>{l s='Sincronización' mod='revi'}</span>
            </button>
        </div>
    {/if}

    <div class="revi__tabPanels">
        {if $reviSetupMode == 'connect_only'}
            <div class="revi__tabPanel is-active" data-tab-panel="connection" id="revi-panel-connection" role="tabpanel" aria-labelledby="revi-tab-connection">
                {include file="{$_PS_MODULE_DIR_}revi/views/templates/admin/partials/settings-section-connection.tpl"}
            </div>
        {else}
            <div class="revi__tabPanel is-active" data-tab-panel="account" id="revi-panel-account" role="tabpanel" aria-labelledby="revi-tab-account">
                {include file="{$_PS_MODULE_DIR_}revi/views/templates/admin/partials/settings-section-connection.tpl"}
            </div>

            <div class="revi__tabPanel" data-tab-panel="invitations" id="revi-panel-invitations" role="tabpanel" aria-labelledby="revi-tab-invitations">
                {include file="{$_PS_MODULE_DIR_}revi/views/templates/admin/partials/settings-section-activation.tpl"}
            </div>

            <div class="revi__tabPanel revi__tabPanel--stacked" data-tab-panel="reviews" id="revi-panel-reviews" role="tabpanel" aria-labelledby="revi-tab-reviews">
                {include file="{$_PS_MODULE_DIR_}revi/views/templates/admin/partials/settings-section-display.tpl"}
                {include file="{$_PS_MODULE_DIR_}revi/views/templates/admin/partials/settings-section-hooks.tpl"}
            </div>

            <div class="revi__tabPanel" data-tab-panel="seo" id="revi-panel-seo" role="tabpanel" aria-labelledby="revi-tab-seo">
                {include file="{$_PS_MODULE_DIR_}revi/views/templates/admin/partials/settings-section-seo.tpl"}
            </div>

            <div class="revi__tabPanel" data-tab-panel="sync" id="revi-panel-sync" role="tabpanel" aria-labelledby="revi-tab-sync">
                {include file="{$_PS_MODULE_DIR_}revi/views/templates/admin/partials/settings-section-sync.tpl"}
            </div>
        {/if}
    </div>

    {if $reviSetupMode != 'connect_only'}
        <div class="revi__formFooter">
            <div class="revi__formFooterCopy">
                <strong>{l s='Restablecer configuración recomendada' mod='revi'}</strong>
                <span>{l s='Devuelve todos los ajustes (invitaciones, visibilidad, SEO) a los valores que recomendamos para la mayoría de tiendas. No afecta a tu API key ni a las reseñas ya recibidas.' mod='revi'}</span>
            </div>
            <button type="submit" value="1" name="submitRecommendedConfig" class="btn btn-secondary revi__buttonGhost revi__formFooterBtn">
                {l s='Restablecer recomendados' mod='revi'}
            </button>
        </div>
    {/if}

    <div class="revi__saveDock" data-revi-save-dock hidden>
        <div class="revi__saveDockCopy">
            <strong>{l s='Tienes cambios sin guardar' mod='revi'}</strong>
            <span>{l s='Guarda para aplicarlos o descártalos para volver al último estado guardado.' mod='revi'}</span>
        </div>
        <div class="revi__saveDockActions">
            <button type="button" class="btn btn-secondary revi__buttonGhost revi__saveDockDiscard" data-revi-discard-changes>
                {l s='Descartar cambios' mod='revi'}
            </button>
            <button type="submit" value="1" name="submitConfigForm" class="btn btn-primary revi__saveDockSubmit">
                <i class="material-icons md48">done</i>
                {if $reviSetupMode == 'connect_only'}
                    {l s='Guardar y conectar' mod='revi'}
                {else}
                    {l s='Guardar cambios' mod='revi'}
                {/if}
            </button>
        </div>
    </div>
</form>
