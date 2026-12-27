<section class="revi__sectionCard">
    <div class="revi__sectionHeader">
        <div>
            <h3>{l s='Dónde se ven las reseñas' mod='revi'}</h3>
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

    <div class="revi__displayBlocks">
        <section class="revi__displayBlock">
            <div class="revi__displayBlockHeader">
                <h4>{l s='Ficha de producto' mod='revi'}</h4>
            </div>

            <div class="revi__innerCardGrid">
                <article class="revi__innerCard">
                    <h4 class="revi__innerCardTitle">{l s='Reseñas' mod='revi'}</h4>

                    <div class="revi__field">
                        <span class="revi__fieldLegend">{l s='¿Mostrar el bloque de reseñas en la ficha?' mod='revi'}</span>
                        <div class="revi__choiceGroup revi__choiceGroup--compact">
                            <label class="revi__choiceOption revi__choiceOption--compact">
                                <input type="radio" name="REVI_DISPLAY_WIDGET_PRODUCT" value="1" {if $REVI_DISPLAY_WIDGET_PRODUCT == 1}checked{/if}>
                                <span>{l s='Sí' mod='revi'}</span>
                            </label>
                            <label class="revi__choiceOption revi__choiceOption--compact">
                                <input type="radio" name="REVI_DISPLAY_WIDGET_PRODUCT" value="0" {if $REVI_DISPLAY_WIDGET_PRODUCT == 0}checked{/if}>
                                <span>{l s='No' mod='revi'}</span>
                            </label>
                        </div>
                        <span class="revi__inlineRecommendation">{l s='Con «No» no se inserta nada en la ficha: no queda ningún hueco ni título vacío.' mod='revi'}</span>
                        {if isset($REVI_DISPLAY_WIDGET_PRODUCT_PANEL_OFF) && $REVI_DISPLAY_WIDGET_PRODUCT_PANEL_OFF}
                            <span class="revi__inlineRecommendation">{l s='Este bloque también está desactivado desde tu panel de Revi, así que no se muestra aunque aquí elijas «Sí».' mod='revi'}</span>
                        {/if}
                    </div>

                    <div class="revi__field">
                        <label for="REVI_PRODUCT_WIDGET_LOCATION">{l s='Posición del bloque' mod='revi'}</label>
                        <select class="form-control" id="REVI_PRODUCT_WIDGET_LOCATION" name="REVI_PRODUCT_WIDGET_LOCATION">
                            <option value="extra_content" {if $REVI_PRODUCT_WIDGET_LOCATION == 'extra_content'}selected{/if}>
                                {l s='Como pestaña en la ficha' mod='revi'}
                            </option>
                            <option value="footer_product" {if $REVI_PRODUCT_WIDGET_LOCATION == 'footer_product'}selected{/if}>
                                {l s='Debajo del producto' mod='revi'}
                            </option>
                        </select>
                        <span class="revi__inlineRecommendation">{l s='Recomendado: pestaña. Si tu tema no la muestra bien, prueba la otra opción.' mod='revi'}</span>
                    </div>

                    <div class="revi__field">
                        <span class="revi__fieldLegend">{l s='¿Mostrar el bloque en productos sin reseñas?' mod='revi'}</span>
                        <div class="revi__choiceGroup revi__choiceGroup--compact">
                            <label class="revi__choiceOption revi__choiceOption--compact">
                                <input type="radio" name="REVI_DISPLAY_WIDGET_WITHOUT_REVIEWS" value="1" {if $REVI_DISPLAY_WIDGET_WITHOUT_REVIEWS == 1}checked{/if}>
                                <span>{l s='Sí' mod='revi'}</span>
                            </label>
                            <label class="revi__choiceOption revi__choiceOption--compact">
                                <input type="radio" name="REVI_DISPLAY_WIDGET_WITHOUT_REVIEWS" value="0" {if $REVI_DISPLAY_WIDGET_WITHOUT_REVIEWS == 0}checked{/if}>
                                <span>{l s='No' mod='revi'}</span>
                            </label>
                        </div>
                        <span class="revi__inlineRecommendation">{l s='Recomendado: sí, para invitar a dejar la primera opinión.' mod='revi'}</span>
                    </div>
                </article>

                <article class="revi__innerCard">
                    <h4 class="revi__innerCardTitle">
                        {l s='Preguntas' mod='revi'}
                        <span class="revi__planBadge">{l s='Premium' mod='revi'}</span>
                    </h4>

                    <div class="revi__field">
                        <label>{l s='Bloque de preguntas y respuestas' mod='revi'}</label>
                        <p class="revi__inlineHelp">{l s='Aparece dentro de la ficha, junto a las reseñas.' mod='revi'}</p>
                        <div class="revi__choiceGroup revi__choiceGroup--compact">
                            <label class="revi__choiceOption revi__choiceOption--compact">
                                <input type="radio" name="REVI_DISPLAY_WIDGET_QUESTIONS_BIG" value="1" {if $REVI_DISPLAY_WIDGET_QUESTIONS_BIG == 1}checked{/if} {if !$canUseAdvancedFeatures}disabled="disabled"{/if}>
                                    <span>{l s='Sí' mod='revi'}</span>
                            </label>
                            <label class="revi__choiceOption revi__choiceOption--compact">
                                <input type="radio" name="REVI_DISPLAY_WIDGET_QUESTIONS_BIG" value="0" {if $REVI_DISPLAY_WIDGET_QUESTIONS_BIG == 0}checked{/if} {if !$canUseAdvancedFeatures}disabled="disabled"{/if}>
                                <span>{l s='No' mod='revi'}</span>
                            </label>
                        </div>
                    </div>

                    <div class="revi__field">
                        <label>{l s='Acceso rápido a preguntas' mod='revi'}</label>
                        <p class="revi__inlineHelp">{l s='Enlace compacto junto a las estrellas del producto.' mod='revi'}</p>
                        <div class="revi__choiceGroup revi__choiceGroup--compact">
                            <label class="revi__choiceOption revi__choiceOption--compact">
                                <input type="radio" name="REVI_DISPLAY_WIDGET_QUESTIONS_SMALL" value="1" {if $REVI_DISPLAY_WIDGET_QUESTIONS_SMALL == 1}checked{/if} {if !$canUseAdvancedFeatures}disabled="disabled"{/if}>
                                <span>{l s='Sí' mod='revi'}</span>
                            </label>
                            <label class="revi__choiceOption revi__choiceOption--compact">
                                <input type="radio" name="REVI_DISPLAY_WIDGET_QUESTIONS_SMALL" value="0" {if $REVI_DISPLAY_WIDGET_QUESTIONS_SMALL == 0}checked{/if} {if !$canUseAdvancedFeatures}disabled="disabled"{/if}>
                                <span>{l s='No' mod='revi'}</span>
                            </label>
                        </div>
                    </div>

                    {if !$canUseAdvancedFeatures}
                        <span class="revi__inlineRecommendation">{l s='Disponible con plan Premium.' mod='revi'}</span>
                    {/if}
                </article>
            </div>
        </section>

        <section class="revi__displayBlock">
            <div class="revi__displayBlockHeader">
                <h4>{l s='Listados (categorías, búsqueda, carruseles)' mod='revi'}</h4>
            </div>

            <div class="revi__innerCardGrid">
                <article class="revi__innerCard">
                    <h4 class="revi__innerCardTitle">{l s='Estrellas' mod='revi'}</h4>

                    <div class="revi__field">
                        <label for="REVI_PRODUCT_LIST_STARS_STYLE">{l s='Estilo de estrellas' mod='revi'}</label>
                        <select class="form-control" id="REVI_PRODUCT_LIST_STARS_STYLE" name="REVI_PRODUCT_LIST_STARS_STYLE">
                            <option value="yellow" {if $REVI_PRODUCT_LIST_STARS_STYLE == 'yellow'}selected{/if}>{l s='Amarillo clásico' mod='revi'}</option>
                            <option value="charcoal" {if $REVI_PRODUCT_LIST_STARS_STYLE == 'charcoal'}selected{/if}>{l s='Gris oscuro' mod='revi'}</option>
                            <option value="square" {if $REVI_PRODUCT_LIST_STARS_STYLE == 'square'}selected{/if}>{l s='Recuadro negro con estrella blanca' mod='revi'}</option>
                        </select>
                    </div>

                    <div class="revi__field">
                        <label for="REVI_DISPLAY_PRODUCT_LIST_ALIGN">{l s='Alineación' mod='revi'}</label>
                        <select class="form-control" id="REVI_DISPLAY_PRODUCT_LIST_ALIGN" name="REVI_DISPLAY_PRODUCT_LIST_ALIGN">
                            <option value="center" {if $REVI_DISPLAY_PRODUCT_LIST_ALIGN == 'center'}selected{/if}>{l s='Centrada' mod='revi'}</option>
                            <option value="left" {if $REVI_DISPLAY_PRODUCT_LIST_ALIGN == 'left'}selected{/if}>{l s='A la izquierda' mod='revi'}</option>
                        </select>
                    </div>

                    <div class="revi__field">
                        <label>{l s='Mostrar número de opiniones' mod='revi'}</label>
                        <div class="revi__choiceGroup revi__choiceGroup--compact">
                            <label class="revi__choiceOption revi__choiceOption--compact">
                                <input type="radio" name="REVI_DISPLAY_PRODUCT_LIST_TEXT" value="1" {if $REVI_DISPLAY_PRODUCT_LIST_TEXT == 1}checked{/if}>
                                <span>{l s='Sí' mod='revi'}</span>
                            </label>
                            <label class="revi__choiceOption revi__choiceOption--compact">
                                <input type="radio" name="REVI_DISPLAY_PRODUCT_LIST_TEXT" value="0" {if $REVI_DISPLAY_PRODUCT_LIST_TEXT == 0}checked{/if}>
                                <span>{l s='No' mod='revi'}</span>
                            </label>
                        </div>
                    </div>

                    <div class="revi__field">
                        <span class="revi__fieldLegend" id="revi-listing-rating-preview-title">{l s='Vista previa' mod='revi'}</span>
                        <div class="revi__listingRatingPreview" role="group" aria-labelledby="revi-listing-rating-preview-title">
                            <div class="revi-listing-rating revi-listing-rating--{$REVI_PRODUCT_LIST_STARS_STYLE|escape:'htmlall':'UTF-8'}{if $REVI_DISPLAY_PRODUCT_LIST_ALIGN == 'left'} revi-listing-rating--left{/if}" data-revi-listing-rating-preview>
                                {capture assign=reviPreviewRatingLabel}{l s='Rating' mod='revi'}{/capture}
                                <span class="revi-listing-rating__stars" role="img" aria-label="{$reviPreviewRatingLabel|escape:'htmlall':'UTF-8'}: 4.5 / 5" style="--revi-listing-rating-value: 4.5;">
                                    {include file=$reviListingRatingGlyphTemplate reviListingRatingDrawSquares=true}
                                </span>
                                <span class="revi-listing-rating__count"{if !$REVI_DISPLAY_PRODUCT_LIST_TEXT} hidden{/if}>(24)</span>
                            </div>
                        </div>
                    </div>
                </article>

                <article class="revi__innerCard">
                    <h4 class="revi__innerCardTitle">{l s='Productos sin reseñas' mod='revi'}</h4>

                    <div class="revi__field">
                        <span class="revi__fieldLegend">{l s='¿Qué mostrar cuando no hay opiniones?' mod='revi'}</span>
                        <div class="revi__choiceGroup revi__choiceGroup--compactChoices">
                            <label class="revi__choiceOption revi__choiceOption--compactChoice">
                                <input type="radio" name="REVI_PRODUCT_LIST_NO_REVIEWS_MODE" value="hidden" {if $REVI_PRODUCT_LIST_NO_REVIEWS_MODE == 'hidden'}checked{/if}>
                                <span>{l s='Nada' mod='revi'}</span>
                            </label>
                            <label class="revi__choiceOption revi__choiceOption--compactChoice">
                                <input type="radio" name="REVI_PRODUCT_LIST_NO_REVIEWS_MODE" value="stars" {if $REVI_PRODUCT_LIST_NO_REVIEWS_MODE == 'stars'}checked{/if}>
                                <span>{l s='Estrellas vacías' mod='revi'}</span>
                            </label>
                            <label class="revi__choiceOption revi__choiceOption--compactChoice">
                                <input type="radio" name="REVI_PRODUCT_LIST_NO_REVIEWS_MODE" value="space" {if $REVI_PRODUCT_LIST_NO_REVIEWS_MODE == 'space'}checked{/if}>
                                <span>{l s='Espacio reservado' mod='revi'}</span>
                            </label>
                        </div>
                    </div>
                </article>
            </div>
        </section>

        <section class="revi__displayBlock">
            <div class="revi__displayBlockHeader">
                <h4>{l s='Fotos de clientes' mod='revi'}</h4>
            </div>

            <div class="revi__innerCardGrid">
                <article class="revi__innerCard">
                    <h4 class="revi__innerCardTitle">
                        {l s='Franja de fotos' mod='revi'}
                        <span class="revi__planBadge">{l s='Premium' mod='revi'}</span>
                    </h4>

                    <div class="revi__field">
                        <p class="revi__inlineHelp">{l s='Las fotos que tus clientes adjuntan a sus opiniones, en una franja. Al pulsar una foto se abre en grande con su opinión.' mod='revi'}</p>
                        <span class="revi__fieldLegend">{l s='¿En qué páginas mostrarla?' mod='revi'}</span>
                        <input type="hidden" name="REVI_PHOTOS_WIDGET_PAGES_PRESENT" value="1">
                        <div class="revi__choiceGroup revi__choiceGroup--compactChoices">
                            <label class="revi__choiceOption revi__choiceOption--compactChoice">
                                <input type="checkbox" name="REVI_PHOTOS_WIDGET_PAGES[]" value="home" {if in_array('home', $REVI_PHOTOS_WIDGET_PAGES)}checked{/if} {if !$canUsePhotosWidget}disabled="disabled"{/if}>
                                <span>{l s='Inicio' mod='revi'}</span>
                            </label>
                            <label class="revi__choiceOption revi__choiceOption--compactChoice">
                                <input type="checkbox" name="REVI_PHOTOS_WIDGET_PAGES[]" value="category" {if in_array('category', $REVI_PHOTOS_WIDGET_PAGES)}checked{/if} {if !$canUsePhotosWidget}disabled="disabled"{/if}>
                                <span>{l s='Categorías' mod='revi'}</span>
                            </label>
                            <label class="revi__choiceOption revi__choiceOption--compactChoice">
                                <input type="checkbox" name="REVI_PHOTOS_WIDGET_PAGES[]" value="product" {if in_array('product', $REVI_PHOTOS_WIDGET_PAGES)}checked{/if} {if !$canUsePhotosWidget}disabled="disabled"{/if}>
                                <span>{l s='Fichas de producto' mod='revi'}</span>
                            </label>
                            <label class="revi__choiceOption revi__choiceOption--compactChoice">
                                <input type="checkbox" name="REVI_PHOTOS_WIDGET_PAGES[]" value="cms" {if in_array('cms', $REVI_PHOTOS_WIDGET_PAGES)}checked{/if} {if !$canUsePhotosWidget}disabled="disabled"{/if}>
                                <span>{l s='Páginas CMS' mod='revi'}</span>
                            </label>
                        </div>
                        <span class="revi__inlineRecommendation">{l s='Se muestra al final del contenido, con las fotos de toda la tienda. Para colocarla en otro sitio de tu tema, pega este código en su plantilla:' mod='revi'}</span>
                        <div class="revi__codeBlock">
                            <code>{literal}{hook h='reviWidgetPhotos'}{/literal}</code>
                        </div>
                        {if !$canUsePhotosWidget}
                            <span class="revi__inlineRecommendation">{l s='Disponible con plan Premium.' mod='revi'}</span>
                        {elseif !$REVI_PHOTOS_WIDGET_CONFIGURED}
                            <span class="revi__inlineRecommendation">{l s='Tu cuenta de Revi aún no tiene este widget: aparecerá cuando lo tengas y se sincronice la configuración.' mod='revi'}</span>
                        {elseif $REVI_PHOTOS_WIDGET_PANEL_OFF}
                            <span class="revi__inlineRecommendation">{l s='Este widget está desactivado desde tu panel de Revi, así que no se muestra aunque elijas páginas aquí.' mod='revi'}</span>
                        {/if}
                    </div>
                </article>
            </div>
        </section>

        <section class="revi__displayBlock">
            <div class="revi__displayBlockHeader">
                <h4>{l s='Sello Revi' mod='revi'}</h4>
            </div>

            <div class="revi__innerCardGrid">
                <article class="revi__innerCard">
                    <div class="revi__field">
                        <p class="revi__inlineHelp">{l s='Muestra tu número de opiniones y tu nota media en Revi, con enlace a tu ficha.' mod='revi'}</p>
                        <input type="hidden" name="REVI_SEAL_FOOTER_PRESENT" value="1">
                        <div class="revi__choiceGroup revi__choiceGroup--compactChoices">
                            <label class="revi__choiceOption revi__choiceOption--compactChoice">
                                <input type="checkbox" name="REVI_SEAL_FOOTER" value="1" {if $REVI_SEAL_FOOTER}checked{/if}>
                                <span>{l s='Mostrar el Sello Revi en el pie de página' mod='revi'}</span>
                            </label>
                        </div>
                        <span class="revi__inlineRecommendation">{l s='Si tu tienda usa caché de página, vacíala después de activarlo. No lo actives si ya lo has colocado a mano en el pie, o se verá dos veces.' mod='revi'}</span>
                        <span class="revi__inlineRecommendation">{l s='Para colocarlo en otro sitio de tu tema, pega este código en su plantilla:' mod='revi'}</span>
                        <div class="revi__codeBlock">
                            <code>{literal}{hook h='reviWidgetSeal'}{/literal}</code>
                        </div>
                        <span class="revi__inlineRecommendation">{l s='El diseño, el idioma y el fondo claro u oscuro del sello se eligen en tu panel de Revi.' mod='revi'}</span>
                        {if !$REVI_SEAL_WIDGET_CONFIGURED}
                            <span class="revi__inlineRecommendation">{l s='Tu cuenta aún no tiene el Sello Revi: aparecerá cuando lo tengas y se sincronice la configuración.' mod='revi'}</span>
                        {elseif $REVI_SEAL_WIDGET_PANEL_OFF}
                            <span class="revi__inlineRecommendation">{l s='El Sello Revi está desactivado desde tu panel de Revi, así que no se muestra aunque lo actives aquí.' mod='revi'}</span>
                        {/if}
                    </div>
                </article>
            </div>
        </section>
    </div>
</section>
