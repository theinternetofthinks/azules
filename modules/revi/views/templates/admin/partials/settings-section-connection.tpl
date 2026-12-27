<section class="revi__sectionCard">
    <div class="revi__sectionHeader">
        <div>
            <h3>{l s='Conecta tu cuenta de Revi' mod='revi'}</h3>
            {if $multishopActive}
                {if $reviAccountMode == 'own'}
                    <span class="revi__scopeBadge revi__scopeBadge--shop">
                        <i class="material-icons" aria-hidden="true">store</i>
                        {l s='Cuenta propia · solo' mod='revi'} {$multishopContextLabel|escape:'html':'UTF-8'}
                    </span>
                {else}
                    <span class="revi__scopeBadge revi__scopeBadge--account">
                        <i class="material-icons" aria-hidden="true">public</i>
                        {l s='Cuenta · aplica a todas las tiendas' mod='revi'}
                    </span>
                {/if}
            {/if}
        </div>
        <span class="revi__statusBadge {$connectionStatus.class|escape:'html':'UTF-8'}">
            {$connectionStatus.label|escape:'html':'UTF-8'}
        </span>
    </div>

    <input type="hidden" name="REVI_FORM_ACCOUNT_SHOP" value="{$reviFormAccountShop|intval}" />
    <div class="revi__fieldGrid">
        {if $reviAccountModeAvailable}
            <div class="revi__field revi__accountMode" data-revi-account-mode data-revi-account-mode-current="{$reviAccountMode|escape:'html':'UTF-8'}">
                <span class="revi__accountModeLegend">{l s='Cuenta de Revi para esta tienda' mod='revi'}</span>
                <label class="revi__accountModeOption">
                    <input type="radio" name="REVI_ACCOUNT_MODE" value="shared" {if $reviAccountMode != 'own'}checked="checked"{/if} />
                    <span>
                        <strong>{l s='Cuenta compartida de la instalación' mod='revi'}</strong>
                        <small>{l s='Esta tienda usa la misma API key que el resto de tiendas.' mod='revi'}</small>
                    </span>
                </label>
                <label class="revi__accountModeOption">
                    <input type="radio" name="REVI_ACCOUNT_MODE" value="own" {if $reviAccountMode == 'own'}checked="checked"{/if} />
                    <span>
                        <strong>{l s='Cuenta propia para esta tienda' mod='revi'}</strong>
                        <small>{l s='Esta tienda usa una API key configurada por separado. Comprueba que corresponda a la cuenta de Revi deseada; sus datos locales se gestionan por tienda.' mod='revi'}</small>
                    </span>
                </label>
                <p class="revi__inlineHelp" data-revi-account-mode-warning hidden>
                    {l s='Al guardar, los productos y pedidos de esta tienda se volverán a sincronizar con la cuenta elegida.' mod='revi'}
                </p>
            </div>
        {/if}
        <div class="revi__field">
            <label for="revi-api-key">{l s='API key' mod='revi'}</label>
            <p class="revi__inlineHelp">
                {l s='En Revi, abre Conexiones, elige esta tienda y copia su API key.' mod='revi'}
            </p>
            <div class="revi__passwordField">
                <input id="revi-api-key" type="password" class="form-control" size="30" name="REVI_API_KEY"
                    value="{$REVI_API_KEY|escape:'htmlall':'UTF-8'}" placeholder="{l s='Pega aquí tu API key' mod='revi'}"
                    autocomplete="off" />
                <button type="button" class="revi__passwordToggle"
                        data-revi-password-toggle="revi-api-key"
                        aria-label="{l s='Mostrar u ocultar API key' mod='revi'}">
                    <i class="material-icons" aria-hidden="true">visibility</i>
                </button>
            </div>

            <div class="revi__fieldActions">
                <button type="submit" value="1" name="submitConfigForm" class="btn btn-primary revi__inlineSubmit">
                    <i class="material-icons md48">done</i>
                    {if $reviSetupMode == 'connect_only'}
                        {l s='Guardar y conectar' mod='revi'}
                    {else}
                        {l s='Guardar' mod='revi'}
                    {/if}
                </button>
                {if $reviSetupMode != 'connect_only' && $REVI_API_KEY}
                    <button type="button" class="revi__linkDanger" data-revi-delete-toggle
                            aria-expanded="false" aria-controls="revi-api-key-delete-confirm">
                        {l s='Eliminar API key' mod='revi'}
                    </button>
                {/if}
            </div>

            {if $reviSetupMode != 'connect_only' && $REVI_API_KEY}
                <div id="revi-api-key-delete-confirm" class="revi__dangerConfirm" data-revi-delete-confirm hidden>
                    <p class="revi__dangerConfirmText">
                        {if $reviAccountMode == 'own'}
                            {l s='Al eliminar la clave, esta tienda quedará sin conexión con Revi. El resto de tiendas no se ve afectado.' mod='revi'}
                        {else}
                            {l s='Al eliminar la clave el módulo volverá al estado inicial sin conexión.' mod='revi'}
                        {/if}
                    </p>
                    <div class="revi__dangerConfirmActions">
                        <button type="submit" value="1" name="submitClearApiKey" class="btn btn-secondary revi__dangerConfirmSubmit">
                            {l s='Sí, eliminar' mod='revi'}
                        </button>
                        <button type="button" class="btn btn-primary revi__dangerConfirmCancel" data-revi-delete-cancel>
                            {l s='Cancelar' mod='revi'}
                        </button>
                    </div>
                </div>
            {/if}
        </div>
    </div>

    <section class="revi__demoCard{if $reviDemoMode} is-active{/if}" aria-labelledby="revi-demo-title" data-revi-demo-card>
        <h4 id="revi-demo-title" class="revi__demoTitle">{l s='Modo datos de demo' mod='revi'}</h4>
        {if $reviDemoMode && $reviDemoSource == 'server'}
            <p>
                <strong>{l s='Web de pruebas detectada' mod='revi'}</strong>
                {if $reviDemoProductionHost != ''}
                    · {l s='tu tienda real es' mod='revi'} <code>{$reviDemoProductionHost|escape:'htmlall':'UTF-8'}</code>
                {/if}
            </p>
            <p>{l s='Revi identifica otra tienda como tienda real para esta clave de conexión, por lo que esta instalación ha pasado al modo de datos de demostración. Los widgets muestran opiniones de ejemplo y este módulo omite la sincronización de pedidos y productos. Si esta es una tienda de pruebas, no es necesario hacer nada.' mod='revi'}</p>
            {if $reviDemoClaim}
                <div class="revi__undoClaim" data-revi-undo-claim>
                    <p>
                        <strong>{l s='Otra web ha pasado a ser tu tienda real' mod='revi'}</strong>
                        · <code>{$reviDemoClaim.new_host|escape:'htmlall':'UTF-8'}</code>
                    </p>
                    <p>{l s='Alguien confirmó "Esta es mi tienda real" desde otra instalación. Revi selecciona ahora esa instalación como tienda real. Si no fuiste tú o fue un error, puedes deshacer el cambio para restablecer esta instalación como tienda real y después comprobar su estado de sincronización. La otra instalación detectará el modo de demostración en una consulta posterior a Revi.' mod='revi'}</p>
                    <p>{l s='Puedes deshacerlo hasta el' mod='revi'} <strong>{$reviDemoClaim.undo_until_label|escape:'htmlall':'UTF-8'}</strong>.</p>
                    <button type="submit" value="1" name="submitUndoProductionClaim" class="revi__demoAction revi__undoClaimSubmit"
                            onclick="return window.confirm(this.getAttribute('data-confirm'));"
                            data-confirm="{l s='¿Deshacer el cambio y restablecer esta instalación como tienda real en Revi? Comprueba la sincronización después de confirmar. La otra instalación detectará el modo de demostración en una consulta posterior a Revi.' mod='revi' js=1}">
                        {l s='Deshacer el cambio' mod='revi'}
                    </button>
                </div>
            {/if}
            <p>{l s='Si es la misma tienda, usa en Revi la conexión que conserva tu historial. Si es una tienda nueva, abre el asistente de cambio de tienda.' mod='revi'}</p>
            {if !$reviDemoProductionMigrationRequired}
                <details class="revi__claimProduction" data-revi-claim-production>
                    <summary>
                        {l s='Esta es mi tienda real' mod='revi'}
                    </summary>
                    <div class="revi__claimProductionBody">
                        <p><strong>{l s='Qué pasa si confirmas' mod='revi'}</strong></p>
                        <ul>
                            <li>{l s='Tras confirmar, Revi selecciona esta instalación como tienda real. La sincronización de pedidos y productos podrá reanudarse en una ejecución programada o manual si están activadas la conexión y la sincronización. Las invitaciones a opinar siguen sujetas a los estados y plazos configurados.' mod='revi'}</li>
                            <li>{l s='La instalación anterior detectará el modo de demostración en una consulta posterior a Revi. Desde esa instalación, este cambio se puede deshacer durante los 7 días siguientes a la confirmación.' mod='revi'}</li>
                            <li>{l s='Si están activados los avisos de cambio de tienda real, Revi puede avisar por correo al titular de la cuenta.' mod='revi'}</li>
                        </ul>
                        <label class="revi__claimProductionConfirm">
                            <input type="checkbox" name="revi_claim_confirm" value="1">
                            {l s='Confirmo que esta web es mi tienda real' mod='revi'} (<code>{$reviShopDomain|escape:'htmlall':'UTF-8'}</code>)
                        </label>
                        <button type="submit" value="1" name="submitClaimProduction" class="revi__demoAction revi__claimProductionSubmit">
                            {l s='Confirmar como tienda real' mod='revi'}
                        </button>
                    </div>
                </details>
            {/if}
        {elseif $reviDemoMode}
            <p>
                <strong>{l s='Activo' mod='revi'}</strong>
                {if $reviDemoSource == 'account'}
                    · {l s='tus widgets con opiniones de ejemplo' mod='revi'}
                {else}
                    · {l s='widgets de la cuenta de demostración de Revi' mod='revi'}
                {/if}
                ({l s='Número de widgets' mod='revi'}: {$reviDemoWidgetsCount|intval}{if $reviDemoDaysActive > 0}; {l s='Duración del modo de demostración en días' mod='revi'}: {$reviDemoDaysActive|intval}{/if}).
            </p>
            <p>{l s='Mientras el modo de datos de demostración está activo, este módulo omite la sincronización de pedidos y productos. Aun así, puede consultar la configuración de Revi. Al desactivarlo, la sincronización normal podrá reanudarse en una ejecución programada o manual si la conexión con Revi está activa.' mod='revi'}</p>
            {if $reviDemoDaysActive >= 30}
                <p class="revi__demoWarning">{l s='Lleva más de 30 días activo: si esta web ya es la definitiva, desactívalo ahora.' mod='revi'}</p>
            {/if}
            <button type="submit" value="1" name="submitDemoModeOff" class="revi__demoAction">
                {l s='Desactivar modo datos de demo' mod='revi'}
            </button>
        {else}
            <p>{l s='Solo para tiendas de pruebas o staging. Los widgets muestran opiniones ficticias de ejemplo, no opiniones de tus clientes ni de personas reales, con la etiqueta "Datos de demostración". Este módulo omite la sincronización de pedidos y productos mientras el modo de datos de demostración está activo. Funciona con o sin una clave de conexión con Revi.' mod='revi'}</p>
            <p id="revi-demo-warning" class="revi__demoWarning">{l s='No actives este modo en tu tienda real: mostrar opiniones de ejemplo a los clientes como si fueran reales puede constituir una práctica comercial desleal. Si tu tienda de pruebas es pública, una contraseña restringe el acceso; una directiva noindex solo pide a los buscadores que no la indexen.' mod='revi'}</p>
            <button type="submit" value="1" name="submitDemoModeOn" class="revi__demoAction" aria-describedby="revi-demo-warning"
                    onclick="return window.confirm(this.getAttribute('data-confirm'));"
                    data-confirm="{l s='¿Activar el modo datos de demo en esta tienda? Solo para webs de pruebas: los widgets mostrarán opiniones de ejemplo y no se sincronizará nada.' mod='revi'}">
                {l s='Activar modo datos de demo' mod='revi'}
            </button>
        {/if}
    </section>
</section>
