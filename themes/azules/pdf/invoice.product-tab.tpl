{**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 *}
<table class="product" width="100%" cellpadding="4" cellspacing="0">

  {assign var='widthColProduct' value=$layout.product.width}
  {if !$isTaxEnabled}
    {assign var='widthColProduct' value=$widthColProduct+$layout.tax_code.width}
  {/if}
  <thead>
  <tr>
    <th class="product header small" width="{$layout.reference.width}%">{l s='Reference' d='Shop.Pdf' pdf='true'}</th>
    <th class="product header small" width="{$widthColProduct}%">{l s='Product' d='Shop.Pdf' pdf='true'}</th>
    {if $isTaxEnabled}
      <th class="product header small" width="{$layout.tax_code.width}%">{l s='Tax Rate' d='Shop.Pdf' pdf='true'}</th>
    {/if}
    {if isset($layout.before_discount)}
      <th class="product header small" width="{$layout.unit_price_tax_excl.width}%">
        {l s='Base price' d='Shop.Pdf' pdf='true'}{if $isTaxEnabled}<br /> {l s='(Tax excl.)' d='Shop.Pdf' pdf='true'}{/if}
      </th>
    {/if}

    <th class="product header-right small" width="{$layout.unit_price_tax_excl.width}%">
      {l s='Unit Price' d='Shop.Pdf' pdf='true'}{if $isTaxEnabled}<br /> {l s='(Tax excl.)' d='Shop.Pdf' pdf='true'}{/if}
    </th>
    <th class="product header small" width="{$layout.quantity.width}%">{l s='Qty' d='Shop.Pdf' pdf='true'}</th>
    <th class="product header-right small" width="{$layout.total_tax_excl.width}%">
      {l s='Total' d='Shop.Pdf' pdf='true'}{if $isTaxEnabled}<br /> {l s='(Tax excl.)' d='Shop.Pdf' pdf='true'}{/if}
    </th>
  </tr>
  </thead>

  <tbody>

  {* [AV] Total de personalizaciones de toda la factura *}
  {assign var=pc_total_custo value=0}

  <!-- PRODUCTS -->
  {foreach $order_details as $order_detail}
    {cycle values=["color_line_even", "color_line_odd"] assign=bgcolor_class}

    {* [AV] Recargo de personalización por unidad, leído del texto "(+1.50 €/unid.)" *}
    {assign var=pc_surcharge value=0}
    {if isset($order_detail.customizedDatas) && $order_detail.customizedDatas}
      {foreach $order_detail.customizedDatas as $pc_addr}
        {foreach $pc_addr as $pc_custo}
          {if isset($pc_custo.datas[Product::CUSTOMIZE_TEXTFIELD])}
            {foreach $pc_custo.datas[Product::CUSTOMIZE_TEXTFIELD] as $pc_field}
              {assign var=pc_match value=$pc_field.value|regex_replace:'/^.*\+\s*([0-9]+(?:[.,][0-9]+)?)\s*(?:€|&euro;|EUR)?\s*\/\s*unid.*$/siu':'$1'}
              {if $pc_match != $pc_field.value}
                {assign var=pc_num value=$pc_match|replace:',':'.'}
                {assign var=pc_surcharge value=$pc_surcharge + $pc_num}
              {/if}
            {/foreach}
          {/if}
        {/foreach}
      {/foreach}
    {/if}
    {if $pc_surcharge > 0}
      {assign var=pc_base value=$order_detail.unit_price_tax_excl_including_ecotax - $pc_surcharge}
      {assign var=pc_total_custo value=$pc_total_custo + ($pc_surcharge * $order_detail.product_quantity)}
    {/if}
    {* [AV] fin recargo *}

    {* [AV] Personalizaciones dentro de la celda del producto (antes iban en una fila aparte) *}
    {capture name=pc_custo_html}{strip}
      {foreach $order_detail.customizedDatas as $customizationPerAddress}
        {foreach $customizationPerAddress as $customizationId => $customization}
          {if isset($customization.datas[Product::CUSTOMIZE_TEXTFIELD]) && count($customization.datas[Product::CUSTOMIZE_TEXTFIELD]) > 0}
            {foreach $customization.datas[Product::CUSTOMIZE_TEXTFIELD] as $customization_infos}
              <br /><span style="color:#555555;">{$customization_infos.name|escape:'html':'UTF-8'|string_format:{l s='%s:' d='Shop.Pdf' pdf='true'}} {if (int)$customization_infos.id_module}{$customization_infos.value nofilter}{else}{$customization_infos.value}{/if}</span>
            {/foreach}
          {/if}
          {if isset($customization.datas[Product::CUSTOMIZE_FILE]) && count($customization.datas[Product::CUSTOMIZE_FILE]) > 0}
            <br /><span style="color:#555555;">{l s='image(s):' d='Shop.Pdf' pdf='true'} {count($customization.datas[Product::CUSTOMIZE_FILE])}</span>
          {/if}
        {/foreach}
      {/foreach}
    {/strip}{/capture}

    <tr class="product {$bgcolor_class}" nobr="true">

      <td class="product center">
        {$order_detail.product_reference}
      </td>
      <td class="product left">
        {if $display_product_images}
          <table width="100%">
            <tr>
              <td width="15%">
                {if isset($order_detail.image) && $order_detail.image->id}
                  {$order_detail.image_tag}
                {/if}
              </td>
              <td width="5%">&nbsp;</td>
              <td width="80%">
                {$order_detail.product_name}{$smarty.capture.pc_custo_html nofilter}
              </td>
            </tr>
          </table>
        {else}
          {$order_detail.product_name}{$smarty.capture.pc_custo_html nofilter}
        {/if}

      </td>
      {if $isTaxEnabled}
        <td class="product center">
          {$order_detail.order_detail_tax_label}
        </td>
      {/if}

      {if isset($layout.before_discount)}
        <td class="product center">
          {if isset($order_detail.unit_price_tax_excl_before_specific_price)}
            {displayPrice currency=$order->id_currency price=$order_detail.unit_price_tax_excl_before_specific_price}
          {else}
            --
          {/if}
        </td>
      {/if}

      <td class="product right">
        {if $pc_surcharge > 0}
          {* [AV] Desglose: precio del producto + personalización = precio unitario *}
          {displayPrice currency=$order->id_currency price=$pc_base}<br />
          + {displayPrice currency=$order->id_currency price=$pc_surcharge}<br />
          <b>= {displayPrice currency=$order->id_currency price=$order_detail.unit_price_tax_excl_including_ecotax}</b>
        {else}
          {displayPrice currency=$order->id_currency price=$order_detail.unit_price_tax_excl_including_ecotax}
        {/if}
        {if $order_detail.ecotax_tax_excl > 0}
          <br>
          <small>{{displayPrice currency=$order->id_currency price=$order_detail.ecotax_tax_excl}|string_format:{l s='ecotax: %s' d='Shop.Pdf' pdf='true'}}</small>
        {/if}
      </td>
      <td class="product center">
        {$order_detail.product_quantity}
      </td>
      <td  class="product right">
        {displayPrice currency=$order->id_currency price=$order_detail.total_price_tax_excl_including_ecotax}
      </td>
    </tr>
  {/foreach}
  <!-- END PRODUCTS -->

  {* [AV] Total de personalizaciones incluidas en los precios unitarios *}
  {if $pc_total_custo > 0}
    <tr class="product">
      <td class="product right" colspan="{$layout._colCount - 1}">
        <i>Personalizaciones incluidas en los precios unitarios</i>
      </td>
      <td class="product right">
        <b>{displayPrice currency=$order->id_currency price=$pc_total_custo}</b>
      </td>
    </tr>
  {/if}

  <!-- CART RULES -->

  {assign var="shipping_discount_tax_incl" value="0"}
  {foreach from=$cart_rules item=cart_rule name="cart_rules_loop"}
    {if $smarty.foreach.cart_rules_loop.first}
      <tr class="discount">
        <th class="header" colspan="{$layout._colCount}">
          {l s='Discounts' d='Shop.Pdf' pdf='true'}
        </th>
      </tr>
    {/if}
    <tr class="discount">
      <td class="white right" colspan="{$layout._colCount - 1}">
        {$cart_rule.name}
      </td>
      <td class="right white">
        - {displayPrice currency=$order->id_currency price=$cart_rule.value_tax_excl}
      </td>
    </tr>
  {/foreach}

  </tbody>

</table>
