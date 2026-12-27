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

{extends file='page.tpl'}

{block name='page_content'}

    <div class="revi-review-page" lang="{$REVI_REVIEWSPAGE_LOCALE|escape:'html':'UTF-8'}" dir="{$REVI_REVIEWSPAGE_DIRECTION|escape:'html':'UTF-8'}">
    <h1>{$REVI_REVIEWSPAGE_TITLE|escape:'html':'UTF-8'}</h1>

    {if isset($REVI_REVIEWSPAGE_WIDGET_HASH) && $REVI_REVIEWSPAGE_WIDGET_HASH ne ''}
        {include file=$REVI_REVIEWSPAGE_WIDGET_TEMPLATE hashId=$REVI_REVIEWSPAGE_WIDGET_HASH lang=$REVI_REVIEWSPAGE_LOCALE}
    {/if}

    <p class="revi_align_center"><small><a target="_blank" rel="noopener noreferrer"
                href="{$REVI_URL|escape:'htmlall':'UTF-8'}{$lang|escape:'htmlall':'UTF-8'}">{$REVI_REVIEWSPAGE_CREDIT_HTML nofilter}</a></small></p>

    </div>
{/block}
