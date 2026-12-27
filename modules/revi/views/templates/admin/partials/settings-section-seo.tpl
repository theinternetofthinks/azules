<section class="revi__sectionCard">
    <div class="revi__sectionHeader">
        <div>
            <h3>{l s='Datos estructurados de valoraciones' mod='revi'}</h3>
            <p>{l s='Añade datos estructurados de valoraciones a las páginas compatibles cuando hay datos disponibles.' mod='revi'}</p>
            {if $multishopActive}
                <span class="revi__scopeBadge revi__scopeBadge--shop">
                    <i class="material-icons" aria-hidden="true">store</i>
                    {if $multishopIsAllScope}
                        {l s='Visualización · todas las tiendas' mod='revi'}
                    {else}
                        {l s='Visualización · solo' mod='revi'} {$multishopContextLabel|escape:'html':'UTF-8'}
                    {/if}
                </span>
            {/if}
        </div>
    </div>

    <div class="revi__innerCardGrid">
        <article class="revi__innerCard">
            <h4 class="revi__innerCardTitle">
                {l s='Datos estructurados de la tienda' mod='revi'}
                <span class="revi__planBadge">{l s='Pro' mod='revi'}</span>
            </h4>
            <p class="revi__inlineHelp">{l s='Incluye la valoración global en los datos estructurados de la tienda cuando está disponible.' mod='revi'}</p>
            <div class="revi__choiceGroup revi__choiceGroup--compact">
                <label class="revi__choiceOption revi__choiceOption--compact">
                    <input type="radio" name="REVI_ORGANIZATION_METADATA" value="1" {if $REVI_ORGANIZATION_METADATA == 1}checked{/if} {if !$canUseAdvancedFeatures}disabled="disabled"{/if}>
                    <span>{l s='Sí' mod='revi'}</span>
                </label>
                <label class="revi__choiceOption revi__choiceOption--compact">
                    <input type="radio" name="REVI_ORGANIZATION_METADATA" value="0" {if $REVI_ORGANIZATION_METADATA == 0}checked{/if} {if !$canUseAdvancedFeatures}disabled="disabled"{/if}>
                    <span>{l s='No' mod='revi'}</span>
                </label>
            </div>
            {if $canUseAdvancedFeatures}
                <span class="revi__inlineRecommendation">{l s='Recomendado: sí.' mod='revi'}</span>
            {else}
                <span class="revi__inlineRecommendation">{l s='Disponible con plan Pro.' mod='revi'}</span>
            {/if}
        </article>

        <article class="revi__innerCard">
            <h4 class="revi__innerCardTitle">
                {l s='Datos estructurados del producto' mod='revi'}
                <span class="revi__planBadge">{l s='Pro' mod='revi'}</span>
            </h4>
            <p class="revi__inlineHelp">{l s='Incluye la valoración disponible en los datos estructurados de cada página de producto compatible.' mod='revi'}</p>
            <div class="revi__choiceGroup revi__choiceGroup--compact">
                <label class="revi__choiceOption revi__choiceOption--compact">
                    <input type="radio" name="REVI_PRODUCT_METADATA" value="1" {if $REVI_PRODUCT_METADATA == 1}checked{/if} {if !$canUseAdvancedFeatures}disabled="disabled"{/if}>
                    <span>{l s='Sí' mod='revi'}</span>
                </label>
                <label class="revi__choiceOption revi__choiceOption--compact">
                    <input type="radio" name="REVI_PRODUCT_METADATA" value="0" {if $REVI_PRODUCT_METADATA == 0}checked{/if} {if !$canUseAdvancedFeatures}disabled="disabled"{/if}>
                    <span>{l s='No' mod='revi'}</span>
                </label>
            </div>
            {if $canUseAdvancedFeatures}
                <span class="revi__inlineRecommendation">{l s='Recomendado: sí.' mod='revi'}</span>
            {else}
                <span class="revi__inlineRecommendation">{l s='Disponible con plan Pro.' mod='revi'}</span>
            {/if}
        </article>
    </div>
</section>
