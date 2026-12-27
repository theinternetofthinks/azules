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

<div class="revi-widget-{$hashId|escape:'htmlall':'UTF-8'}"
     data-revi-widget-lazy=""
     data-lang="{$lang|escape:'htmlall':'UTF-8'}"
     data-country="{$iso_country|escape:'htmlall':'UTF-8'}"
     {if isset($reviWidgetType) && $reviWidgetType ne ''}data-revi-type-hint="{$reviWidgetType|escape:'htmlall':'UTF-8'}"{/if}
     {if isset($reviReserveHeight) && $reviReserveHeight ne ''}data-revi-reserve-height="{$reviReserveHeight|escape:'htmlall':'UTF-8'}"{/if}
     {if isset($reviReserveStyle) && $reviReserveStyle ne ''}style="min-height:{$reviReserveStyle|escape:'htmlall':'UTF-8'}"{/if}
     {if isset($reviWidgetType) && $reviWidgetType eq 'popup' && isset($review_link) && $review_link ne ''}data-review-link="{$review_link|escape:'htmlall':'UTF-8'}"{/if}>
</div>
