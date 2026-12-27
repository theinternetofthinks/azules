<section class="revi__sectionCard">
    <div class="revi__sectionHeader">
        <div>
            <h3>{l s='Estado y sincronización' mod='revi'}</h3>
            {if $multishopActive}
                <span class="revi__scopeBadge revi__scopeBadge--mixed">
                    <i class="material-icons" aria-hidden="true">sync</i>
                    {if $reviAccountMode == 'own'}
                        {l s='Cuenta propia · solo' mod='revi'} {$multishopContextLabel|escape:'html':'UTF-8'}
                    {else}
                        {l s='Cuenta global · histórico por tienda' mod='revi'}
                    {/if}
                </span>
            {/if}
        </div>
    </div>

    {assign var='syncToneClass' value=$syncHealthStatus.tone|default:'pending'}

    <div class="revi__syncStatus revi__syncStatus--{$syncToneClass|escape:'html':'UTF-8'}">
        <div class="revi__syncStatusMain">
            <span class="revi__syncStatusDot" aria-hidden="true"></span>
            <div class="revi__syncStatusCopy">
                <p class="revi__syncStatusLabel">{$syncHealthStatus.label|escape:'html':'UTF-8'}</p>
                {if !empty($syncHealthStatus.description)}
                    <p class="revi__syncStatusDetail">{$syncHealthStatus.description|escape:'html':'UTF-8'}</p>
                {/if}
                {if !empty($syncHealthStatus.meta)}
                    <p class="revi__syncStatusMeta">{$syncHealthStatus.meta|escape:'html':'UTF-8'}</p>
                {/if}
            </div>
        </div>
        <dl class="revi__syncStatusStats">
            <div>
                <dt>{l s='Pedidos pendientes' mod='revi'}</dt>
                <dd>{$numOrdersLeft|intval}</dd>
            </div>
            <div>
                <dt>{l s='Productos pendientes' mod='revi'}</dt>
                <dd>{$numProductsLeft|intval}</dd>
            </div>
            {foreach from=$syncChannelStatuses item=syncChannel}
                <div>
                    <dt>{$syncChannel.title|escape:'html':'UTF-8'}</dt>
                    <dd class="revi__syncStatusStatValue revi__syncStatusStatValue--{$syncChannel.tone|escape:'html':'UTF-8'}">
                        {$syncChannel.label|escape:'html':'UTF-8'}
                    </dd>
                    {if !empty($syncChannel.show_hint) && !empty($syncChannel.meta)}
                        <p class="revi__syncStatusStatHint revi__syncStatusStatHint--{$syncChannel.tone|escape:'html':'UTF-8'}">
                            {$syncChannel.meta|escape:'html':'UTF-8'}
                        </p>
                    {/if}
                </div>
            {/foreach}
        </dl>
    </div>

    <div class="revi__syncActions">
        <article class="revi__syncActionCard">
            <h4 class="revi__syncActionTitle">{l s='Sincronización manual' mod='revi'}</h4>
            <p class="revi__inlineHelp">
                {l s='Úsala justo después de conectar o de cambiar estados.' mod='revi'}
            </p>
            <a target="_blank" rel="noopener noreferrer" href="{$domain|escape:'htmlall':'UTF-8'}index.php?fc=module&amp;module=revi&amp;controller=sync&amp;token={$REVI_CRON_TOKEN|escape:'url':'UTF-8'}&amp;revi_cb={$syncCacheBuster|escape:'url':'UTF-8'}"
                class="btn btn-secondary revi__fullButton">
                {l s='Lanzar ahora' mod='revi'}
            </a>
        </article>

        <article class="revi__syncActionCard">
            <h4 class="revi__syncActionTitle">{l s='Sincronización automática recomendada' mod='revi'}</h4>
            <p class="revi__inlineHelp revi__inlineHelp--important">{l s='Muy recomendado: copia este comando y prográmalo cada hora para que Revi se mantenga al día sin depender de sincronizaciones manuales.' mod='revi'}</p>
            <div class="revi__codeBlock">
                <div class="revi__codeBlockHeader">
                    <span class="revi__codeBlockLabel">{l s='Comando' mod='revi'}</span>
                    <button id="orders-btn" type="button" class="revi__codeBlockCopy"
                        onclick="copyToClipboard('cron-url', 'orders-btn')"
                        title="{l s='Copiar' mod='revi'}">
                        <i class="material-icons md48" aria-hidden="true">content_copy</i>
                    </button>
                </div>
                <code><span id="cron-url">curl -s -L "{$domain|escape:'htmlall':'UTF-8'}index.php?fc=module&amp;module=revi&amp;controller=cron&amp;token={$REVI_CRON_TOKEN|escape:'url':'UTF-8'}" &gt; /dev/null 2&gt;&amp;1 &amp;</span></code>
            </div>
            <p id="orders-btn-status" class="revi__copyStatus" role="status"></p>
            <div class="revi__cronTokenRotate">
                <input type="hidden" name="REVI_CRON_TOKEN_FINGERPRINT" value="{$reviCronTokenFingerprint|escape:'html':'UTF-8'}">
                <p class="revi__inlineHelp">{l s='¿Se ha compartido o expuesto esta URL? Genera un token nuevo para invalidarla.' mod='revi'}</p>
                <button type="button" class="revi__linkDanger" data-revi-modal-open="revi-cron-token-modal"
                        aria-haspopup="dialog" aria-controls="revi-cron-token-modal">
                    {l s='Regenerar token' mod='revi'}
                </button>
            </div>
        </article>
    </div>

    <div class="revi__field">
        <label for="REVI_SYNC_PRODUCT_DESCRIPTION">{l s='Descripción del producto a enviar' mod='revi'}</label>
        <p class="revi__inlineHelp">{l s='Qué contenido del catálogo se envía a Revi al sincronizar.' mod='revi'}</p>
        <select class="form-control" id="REVI_SYNC_PRODUCT_DESCRIPTION" name="REVI_SYNC_PRODUCT_DESCRIPTION">
            <option value="0" {if $REVI_SYNC_PRODUCT_DESCRIPTION == 0}selected{/if}>{l s='No enviar descripción' mod='revi'}</option>
            <option value="1" {if $REVI_SYNC_PRODUCT_DESCRIPTION == 1}selected{/if}>{l s='Descripción corta' mod='revi'}</option>
            <option value="2" {if $REVI_SYNC_PRODUCT_DESCRIPTION == 2}selected{/if}>{l s='Descripción larga' mod='revi'}</option>
            <option value="3" {if $REVI_SYNC_PRODUCT_DESCRIPTION == 3}selected{/if}>{l s='Ambas' mod='revi'}</option>
        </select>
    </div>

    {if !$multishopIsAllScope}
        <div class="revi__field">
            <input type="hidden" name="REVI_SYNC_SETTINGS_SHOP" value="{$reviSyncSettingsShop|intval}">
            <label for="REVI_SYNC_MAX_SECONDS">{$reviSyncMaxSecondsLabel}</label>
            <input type="number" class="form-control" id="REVI_SYNC_MAX_SECONDS" name="REVI_SYNC_MAX_SECONDS"
                   value="{$reviSyncMaxSeconds|intval}" min="0" max="99999" step="1">
        </div>
    {/if}

    <div id="revi-cron-token-modal" class="revi__modal" data-revi-modal hidden>
        <div class="revi__modalBackdrop" data-revi-modal-close></div>
        <div class="revi__modalDialog" role="dialog" aria-modal="true"
             aria-labelledby="revi-cron-token-modal-title" aria-describedby="revi-cron-token-modal-text">
            <h4 id="revi-cron-token-modal-title" class="revi__modalTitle">{l s='¿Regenerar el token del cron?' mod='revi'}</h4>
            <p id="revi-cron-token-modal-text" class="revi__modalText">
                {l s='La URL actual del cron dejará de funcionar y tendrás que actualizar la tarea programada con la nueva.' mod='revi'}
            </p>
            {if $multishopActive && $reviAccountMode == 'own'}
                <p class="revi__modalText">{l s='Solo afecta a esta tienda: el resto de tiendas conserva su token.' mod='revi'}</p>
            {/if}
            <p class="revi__modalText revi__modalText--warning" data-revi-modal-dirty hidden>
                {l s='Tienes cambios sin guardar en otras secciones: se descartarán. Guárdalos antes si quieres conservarlos.' mod='revi'}
            </p>
            <div class="revi__modalActions">
                <button type="button" class="btn btn-primary revi__dangerConfirmCancel" data-revi-modal-close>
                    {l s='Cancelar' mod='revi'}
                </button>
                <button type="submit" form="revi-settings-form" name="submitRegenerateCronToken" value="1"
                        class="btn btn-secondary revi__dangerConfirmSubmit">
                    {l s='Sí, regenerar' mod='revi'}
                </button>
            </div>
        </div>
    </div>
</section>
