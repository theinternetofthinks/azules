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

<div class="revi-sync-page" lang="{$reviSyncLocale|escape:'html':'UTF-8'}" dir="{$reviSyncDirection|escape:'html':'UTF-8'}">
<div class="revi-sync-logo-wrapper">
	<img src="{$module_dir|escape:'htmlall':'UTF-8'}logo.png" alt="Revi" class="revi-sync-logo" />
</div>
<h2 class="revi-sync-title">{l s='Sincronización manual de datos con Revi' mod='revi'}</h2>
<div id="sync-controls" class="revi-sync-container">
	{foreach from=$reviSyncTranslations key=translationKey item=translationText}
		<span hidden aria-hidden="true" data-revi-sync-message="{$translationKey|escape:'html':'UTF-8'}">{$translationText|escape:'html':'UTF-8'}</span>
	{/foreach}
	<div id="pending-info" class="revi-sync-pending-boxes">
		<div class="revi-sync-pending-box">
			<div class="revi-sync-pending-label">
				<span class="revi-sync-icon" aria-hidden="true">📦</span>
				{l s='Pedidos pendientes' mod='revi'}
			</div>
			<div id="pending-orders" class="revi-sync-pending-num">-</div>
		</div>
		<div class="revi-sync-pending-box">
			<div class="revi-sync-pending-label">
				<span class="revi-sync-icon" aria-hidden="true">🛒</span>
				{l s='Productos pendientes' mod='revi'}
			</div>
			<div id="pending-products" class="revi-sync-pending-num">-</div>
		</div>
	</div>
	<button id="sync-toggle" class="revi-sync-btn revi-sync-btn-revi">&#9654;&#65039; {l s='Iniciar sincronización' mod='revi'}</button>
	<div class="revi-sync-progress-wrapper">
		<span id="sync-progress-icon" class="revi-sync-progress-icon" style="display:none;">
			<span class="revi-sync-spin">
					<svg width="32" height="32" viewBox="0 0 32 32" class="revi-sync-svg-loading" aria-hidden="true" focusable="false">
					<circle cx="16" cy="16" r="12" stroke="#EE748F" stroke-width="4" fill="none" opacity="0.2" />
					<path d="M28 16a12 12 0 1 1-12-12" stroke="#EE748F" stroke-width="4" fill="none" stroke-linecap="round" />
				</svg>
			</span>
		</span>
		<label id="sync-progress-label-text" style="margin-left:8px;">{l s='Progreso:' mod='revi'}</label>
		<progress id="sync-progress" value="0" max="100" class="revi-sync-progress" aria-labelledby="sync-progress-label-text"></progress>
		<span id="sync-progress-label">0%</span>
	</div>
	<label>{l s='Log de sincronización:' mod='revi'}</label>
	<textarea id="sync-log" rows="12" class="revi-sync-log"></textarea>
</div>

<link rel="stylesheet" href="{$module_dir|escape:'htmlall':'UTF-8'}views/css/sync.css">
<script>
window.reviSyncConfig = {$reviSyncConfigJson nofilter};
</script>
<script src="{$module_dir|escape:'htmlall':'UTF-8'}views/js/sync.js?v={$reviSyncAssetVersion|escape:'url':'UTF-8'}"></script>
</div>
