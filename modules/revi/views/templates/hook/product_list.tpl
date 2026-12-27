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

{assign var=reviProductListAlignClass value=''}
{capture assign=reviRatingLabel}{l s='Rating' mod='revi'}{/capture}
{if $REVI_DISPLAY_PRODUCT_LIST_ALIGN == 'left'}
    {assign var=reviProductListAlignClass value=' revi-listing-rating--left'}
{/if}

{if $num_reviews > 0 || $REVI_DISPLAY_PRODUCT_LIST_EMPTY || $REVI_DISPLAY_PRODUCT_LIST_BLANK_SPACE}
    <div class="revi-listing-rating revi-listing-rating--{$REVI_PRODUCT_LIST_STARS_STYLE|escape:'htmlall':'UTF-8'}{$reviProductListAlignClass|escape:'htmlall':'UTF-8'}">
        {if $num_reviews > 0 || $REVI_DISPLAY_PRODUCT_LIST_EMPTY}
            {if $num_reviews > 0}
                {assign var=reviListingRatingValue value=$reviListingRatingFormattedValue}
                {assign var=reviListingRatingCount value=$num_reviews}
            {else}
                {assign var=reviListingRatingValue value=0}
                {assign var=reviListingRatingCount value=0}
            {/if}

            <span class="revi-listing-rating__stars" role="img" aria-label="{$reviRatingLabel|escape:'htmlall':'UTF-8'}: {$reviListingRatingValue|escape:'htmlall':'UTF-8'} / 5"
                  style="--revi-listing-rating-value: {$reviListingRatingValue|escape:'htmlall':'UTF-8'};">
                {include file=$reviListingRatingGlyphTemplate reviListingRatingDrawSquares=($REVI_PRODUCT_LIST_STARS_STYLE == 'square')}
            </span>
            {if $num_reviews > 0 && isset($reviDemoMode) && $reviDemoMode}
                <span class="revi-listing-rating__count revi-listing-rating__count--demo" title="{$reviDemoListLabel|escape:'htmlall':'UTF-8'}">({$reviDemoListLabel|escape:'htmlall':'UTF-8'})</span>
            {elseif $REVI_DISPLAY_PRODUCT_LIST_TEXT}
                <span class="revi-listing-rating__count">({$reviListingRatingCount|escape:'htmlall':'UTF-8'})</span>
            {/if}
        {/if}
    </div>
{/if}
