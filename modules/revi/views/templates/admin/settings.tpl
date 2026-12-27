{*
* 2007-2024 PrestaShop
*
* NOTICE OF LICENSE
*
* This source file is subject to the Academic Free License (AFL 3.0)
* that is bundled with this package in the file LICENSE.txt.
* It is also available through the world-wide-web at this URL:
* http://opensource.org/licenses/afl-3.0.php
* If you did not receive a copy of the license and are unable to
* obtain it through the world-wide-web, please send an email
* to license@prestashop.com so we can send you a copy immediately.
*
* DISCLAIMER
*
* Do not edit or add to this file if you wish to upgrade PrestaShop to newer
* versions in the future. If you wish to customize PrestaShop for your
* needs please refer to http://www.prestashop.com for more information.
*
*  @author    Revi.io <hola@revi.io>
*  @copyright 2007-2024 Revi.io
*  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
*  International Registered Trademark & Property of PrestaShop SA
*}

<link rel="stylesheet"
    href="{$module_dir|escape:'htmlall':'UTF-8'}views/css/back.css?v={$version|escape:'htmlall':'UTF-8'}-{$revi_assets_version|escape:'htmlall':'UTF-8'}">
{if $reviSetupMode != 'connect_only'}
    <link rel="stylesheet"
        href="{$module_dir|escape:'htmlall':'UTF-8'}views/css/front.css?v={$version|escape:'htmlall':'UTF-8'}-{$revi_assets_version|escape:'htmlall':'UTF-8'}">
{/if}

<div class="revi__backofficePanel-container" data-revi-i18n
    data-copied="{$reviUiLabels.copied|escape:'html':'UTF-8'}"
    data-remove="{$reviUiLabels.remove|escape:'html':'UTF-8'}"
    data-activate="{$reviUiLabels.activate|escape:'html':'UTF-8'}"
    data-deactivate="{$reviUiLabels.deactivate|escape:'html':'UTF-8'}"
    data-hook-error="{$reviUiLabels.hookError|escape:'html':'UTF-8'}"
    data-copy-error="{$reviUiLabels.copyError|escape:'html':'UTF-8'}">
    <div class="revi__pageHeader">
        <div class="revi__pageHeader-brand">
            <img src="{$module_dir|escape:'htmlall':'UTF-8'}logo.png" class="revi_backofficePanel-logo" alt="Revi" />
            <div>
                {if $reviSetupMode == 'connect_only'}
                    <h1 class="revi__pageTitle">{l s='Conecta tu tienda con Revi' mod='revi'}</h1>
                    <p class="revi__pageSubtitle">
                        {l s='Pega tu API key y guarda. Cuando verifiquemos la conexión aparecerán el resto de ajustes.' mod='revi'}
                    </p>
                {else}
                    <h1 class="revi__pageTitle">{l s='Configuración de Revi' mod='revi'}</h1>
                    <p class="revi__pageSubtitle">
                        {l s='Conecta tu cuenta, decide cuándo pedir reseñas y dónde mostrarlas.' mod='revi'}
                    </p>
                {/if}
            </div>
        </div>
        {if $reviSetupMode != 'connect_only'}
            <div class="revi__pageHeader-actions">
                <a href="{$REVI_UGC_URL|escape:'htmlall':'UTF-8'}" target="_blank" rel="noopener noreferrer" class="btn btn-primary revi__headerActionBtn">
                    <i class="material-icons" aria-hidden="true">open_in_new</i>
                    <span>{l s='Ir al dashboard' mod='revi'}</span>
                </a>
                <a href="{$REVI_SUPPORT_URL|escape:'htmlall':'UTF-8'}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary revi__headerActionBtn">
                    <i class="material-icons" aria-hidden="true">help_outline</i>
                    <span>{l s='Centro de ayuda' mod='revi'}</span>
                </a>
            </div>
        {/if}
    </div>

    <div class="revi__alerts">
        {if $reviDemoMode}
            <div class="revi__demoBanner" role="status">
                {l s='Modo datos de demo activo: los widgets muestran opiniones de ejemplo y no se sincroniza nada con tu cuenta de Revi. Desactívalo antes de publicar la web definitiva.' mod='revi'}
            </div>
        {/if}
        {if $saveFormMessages}
            {foreach from=$saveFormMessages item=saveFormMessage}
                <div class="alert alert-{$saveFormMessage.label|escape:'html':'UTF-8'} revi__alert" role="alert">
                    <i class="material-icons">info</i>
                    {$saveFormMessage.message|escape:'html':'UTF-8'}
                </div>
            {/foreach}
        {/if}

        {if $moduleAlert && $moduleAlert.updateAvailable}
            <div class="alert alert-warning revi__alert revi__alert--update" role="status">
                <i class="material-icons" aria-hidden="true">system_update_alt</i>
                <div class="revi__updateBody">
                    <strong class="revi__updateTitle">{l s='Hay una versión nueva del módulo Revi' mod='revi'}</strong>
                    <p class="revi__updateVersions">
                        <span>{l s='Versión instalada:' mod='revi'} <b>v{$moduleAlert.installedVersion|escape:'html':'UTF-8'}</b></span>
                        <span>{l s='Versión disponible:' mod='revi'} <b>v{$moduleAlert.latestVersion|escape:'html':'UTF-8'}</b></span>
                    </p>
                    <p class="revi__updateLead">{l s='Cómo actualizar en dos minutos:' mod='revi'}</p>
                    <ol class="revi__updateSteps">
                        <li>{l s='Descarga el archivo ZIP con el botón de abajo. No lo descomprimas.' mod='revi'}</li>
                        {if $moduleAlert.legacyModuleManager}
                            <li>{l s='Abre Módulos y servicios en PrestaShop y pulsa «Añadir nuevo módulo».' mod='revi'}</li>
                        {else}
                            <li>{l s='Abre el Administrador de módulos de PrestaShop y pulsa «Subir un módulo».' mod='revi'}</li>
                        {/if}
                        <li>{l s='Arrastra el ZIP o selecciónalo. PrestaShop actualiza Revi y conserva tu configuración.' mod='revi'}</li>
                        <li>{l s='Vuelve a esta página: el aviso desaparece cuando la versión nueva está instalada.' mod='revi'}</li>
                    </ol>
                    <div class="revi__updateActions">
                        <a href="{$moduleAlert.downloadUrl|escape:'htmlall':'UTF-8'}" class="btn btn-primary revi__alertBtn" rel="noopener noreferrer" download>
                            <i class="material-icons" aria-hidden="true">file_download</i>
                            <span>{l s='Descargar' mod='revi'} v{$moduleAlert.latestVersion|escape:'html':'UTF-8'}</span>
                        </a>
                        {if $moduleAlert.moduleManagerUrl}
                            <a href="{$moduleAlert.moduleManagerUrl|escape:'htmlall':'UTF-8'}" class="btn btn-secondary revi__alertBtn" target="_blank" rel="noopener noreferrer">
                                <i class="material-icons" aria-hidden="true">extension</i>
                                <span>{l s='Abrir el Administrador de módulos' mod='revi'}</span>
                            </a>
                        {/if}
                    </div>
                </div>
            </div>
        {elseif $moduleAlert}
            <div class="alert alert-{$moduleAlert.label|escape:'html':'UTF-8'} revi__alert" role="alert">
                <i class="material-icons">info</i>
                {$moduleAlert.message|escape:'html':'UTF-8'}
                {if $moduleAlert.downloadUrl}
                    <a href="{$moduleAlert.downloadUrl|escape:'htmlall':'UTF-8'}" class="btn btn-secondary revi__alertBtn" target="_blank" rel="noopener noreferrer">
                        <i class="material-icons" aria-hidden="true">file_download</i>
                        <span>{l s='Descargar' mod='revi'}{if $moduleAlert.latestVersion} v{$moduleAlert.latestVersion|escape:'html':'UTF-8'}{/if}</span>
                    </a>
                {/if}
            </div>
        {/if}
    </div>

    {if $multishopActive}
        <div class="alert alert-info revi__alert revi__alert--multishop" role="status">
            <i class="material-icons" aria-hidden="true">store</i>
            <div>
                <strong>{l s='Multitienda activa · contexto actual:' mod='revi'} {$multishopContextLabel|escape:'html':'UTF-8'}</strong>
                <p class="revi__alertCopy">
                    {if $reviAccountMode == 'own'}
                        {l s='Esta tienda usa una cuenta de Revi propia: su conexión y su sincronización son independientes del resto de la instalación.' mod='revi'}
                    {elseif $reviAccountModeAvailable}
                        {l s='Los ajustes de "Cuenta" (conexión Revi) se comparten entre las tiendas de la instalación. Si esta tienda necesita otra cuenta de Revi, actívala en la pestaña Cuenta.' mod='revi'}
                    {else}
                        {l s='Los ajustes de "Cuenta" (conexión Revi) son globales para toda la instalación. Para conectar una tienda a otra cuenta de Revi, selecciónala en el selector superior.' mod='revi'}
                    {/if}
                    {if $reviOwnAccountShopNames && $reviAccountMode != 'own'}
                        {l s='Tiendas con cuenta propia:' mod='revi'} {$reviOwnAccountShopNames|escape:'html':'UTF-8'}.
                    {/if}
                    {if $multishopIsAllScope}
                        {l s='Los ajustes de Invitaciones, Reseñas y SEO se guardarán para todas las tiendas. Selecciona una tienda concreta en el selector superior si quieres personalizar alguna sección para esa tienda.' mod='revi'}
                    {else}
                        {l s='Los ajustes de Invitaciones, Reseñas y SEO se guardarán solo para la tienda seleccionada arriba.' mod='revi'}
                    {/if}
                </p>
            </div>
        </div>
    {/if}

    {if $reviSetupMode != 'connect_only' && $statusChips}
        <div class="revi__statusBanner" role="status" aria-label="{l s='Estado del módulo' mod='revi'}">
            {foreach from=$statusChips item=chip}
                <button type="button" class="revi__statusChip revi__statusChip--{$chip.tone|escape:'html':'UTF-8'}"
                        data-tab-jump="{$chip.target|escape:'html':'UTF-8'}">
                    <span class="revi__statusChipDot" aria-hidden="true"></span>
                    <span class="revi__statusChipCopy">
                        <span class="revi__statusChipLabel">{$chip.label|escape:'html':'UTF-8'}</span>
                        <span class="revi__statusChipDetail">{$chip.detail|escape:'html':'UTF-8'}</span>
                    </span>
                </button>
            {/foreach}
        </div>
    {/if}

    <div class="row revi__layout">
        <div class="col-12 {if $reviSetupMode == 'connect_only'}col-xl-7{elseif $showActivationChecklist}col-xl-8{else}col-xl-12{/if}">
            <div class="revi__backofficePanel-card revi__backofficePanel-card--main">
                <div class="revi__backofficePanel-cardBody">
                    {include file="{$_PS_MODULE_DIR_}revi/views/templates/admin/settings-configuration.tpl"}
                </div>
            </div>
        </div>

        {if $reviSetupMode == 'connect_only' || $showActivationChecklist}
            <div class="col-12 {if $reviSetupMode == 'connect_only'}col-xl-5{else}col-xl-4{/if}">
                <div class="revi__backofficePanel-card revi__backofficePanel-card--sidebar">
                    <div class="revi__backofficePanel-cardBody">
                        {include file="{$_PS_MODULE_DIR_}revi/views/templates/admin/settings-right.tpl"}
                    </div>
                </div>
            </div>
        {/if}
    </div>
</div>

<script src="{$module_dir|escape:'htmlall':'UTF-8'}views/js/revi-tabs.js?v={$version|escape:'htmlall':'UTF-8'}-{$revi_assets_version|escape:'htmlall':'UTF-8'}"></script>
<script src="{$module_dir|escape:'htmlall':'UTF-8'}views/js/revi-tag-picker.js?v={$version|escape:'htmlall':'UTF-8'}-{$revi_assets_version|escape:'htmlall':'UTF-8'}"></script>
<script src="{$module_dir|escape:'htmlall':'UTF-8'}views/js/revi-hook-ajax.js?v={$version|escape:'htmlall':'UTF-8'}-{$revi_assets_version|escape:'htmlall':'UTF-8'}"></script>
<script src="{$module_dir|escape:'htmlall':'UTF-8'}views/js/settings.js?v={$version|escape:'htmlall':'UTF-8'}-{$revi_assets_version|escape:'htmlall':'UTF-8'}"></script>
