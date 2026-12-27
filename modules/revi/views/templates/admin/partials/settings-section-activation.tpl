<section class="revi__sectionCard">
    <div class="revi__sectionHeader">
        <div>
            <h3>{l s='Cuándo pedir la reseña' mod='revi'}</h3>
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

    {if $centralInvitationControl}
        <div class="alert alert-info">
            {l s='Las invitaciones ya se gestionan de forma centralizada en Revi. Cambia allí el efecto de cada estado; esta configuración local queda en solo lectura para evitar divergencias.' mod='revi'}
            <a href="{$REVI_INVITATION_SETTINGS_URL|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer">
                {l s='Ver estados en Revi' mod='revi'}
            </a>
        </div>
    {else}
        {if $migratingInvitationControl}
            <div class="alert alert-info">
                {l s='Estamos trasladando la configuración de invitaciones a Revi. Hasta que termine el cambio, estos estados siguen gestionándose aquí.' mod='revi'}
                <a href="{$REVI_INVITATION_SETTINGS_URL|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer">
                    {l s='Ver estados en Revi' mod='revi'}
                </a>
            </div>
        {/if}
        <input type="hidden" name="status_valid_present" value="1" />
        <input type="hidden" name="status_cancelled_present" value="1" />
    {/if}
    {if $showMultistoreSelector}
        <input type="hidden" name="REVI_SELECTED_MULTISTORES_PRESENT" value="1" />
    {/if}

    <div class="revi__fieldGrid {if $showMultistoreSelector}revi__fieldGrid--twoCols{/if}">
        {if !$centralInvitationControl}
        {include
            file="{$_PS_MODULE_DIR_}revi/views/templates/admin/partials/field-tag-picker.tpl"
            label={l s='Estados de pedido para solicitar invitaciones' mod='revi'}
            help={l s='Selecciona los estados de pedido que se usarán al solicitar invitaciones de reseña.' mod='revi'}
            field_name='status_valid[]'
            field_id='revi-status-valid'
            options=$orderStatusValid
            value_key='id_order_state'
            name_key='name'
            add_label={l s='Añadir estado…' mod='revi'}
            empty_label={l s='No quedan estados por añadir.' mod='revi'}
        }

        {include
            file="{$_PS_MODULE_DIR_}revi/views/templates/admin/partials/field-tag-picker.tpl"
            label={l s='Estados de pedido tratados localmente como cancelados' mod='revi'}
            help={l s='Cancelados, reembolsados o pedidos con error de pago.' mod='revi'}
            field_name='status_cancelled[]'
            field_id='revi-status-cancelled'
            options=$orderStatusCancelled
            value_key='id_order_state'
            name_key='name'
            add_label={l s='Añadir estado…' mod='revi'}
            empty_label={l s='No quedan estados por añadir.' mod='revi'}
        }
        {/if}

        {if $showMultistoreSelector}
            {include
                file="{$_PS_MODULE_DIR_}revi/views/templates/admin/partials/field-tag-picker.tpl"
                label={l s='Tiendas que usan esta cuenta de Revi' mod='revi'}
                help={l s='Selecciona las tiendas que deben sincronizar con esta cuenta.' mod='revi'}
                field_name='REVI_SELECTED_MULTISTORES[]'
                field_id='revi-multistores'
                options=$multistores
                value_key='id_shop'
                name_key='name'
                add_label={l s='Añadir tienda…' mod='revi'}
                empty_label={l s='No quedan tiendas por añadir.' mod='revi'}
            }
        {/if}
    </div>
</section>

{if $reviWhatsAppAvailable}
<section class="revi__sectionCard">
    <div class="revi__sectionHeader">
        <div>
            <h3>{l s='Invitaciones por WhatsApp' mod='revi'}</h3>
            <p>{l s='Añade al pago una casilla opcional y sin marcar para que el comprador acepte recibir por WhatsApp la invitación a opinar. El teléfono del pedido solo se envía a Revi si la marca.' mod='revi'}</p>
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

    <input type="hidden" name="REVI_WHATSAPP_PRESENT" value="1" />
    <div class="revi__fieldGrid revi__fieldGrid--twoCols">
        <div class="revi__field">
            <div class="revi__choiceGroup revi__choiceGroup--compact">
                <label class="revi__choiceOption revi__choiceOption--compact">
                    <input type="radio" name="REVI_WHATSAPP_INVITATIONS" value="1" {if $REVI_WHATSAPP_INVITATIONS == 1}checked{/if}>
                    <span>{l s='Activadas' mod='revi'}</span>
                </label>
                <label class="revi__choiceOption revi__choiceOption--compact">
                    <input type="radio" name="REVI_WHATSAPP_INVITATIONS" value="0" {if $REVI_WHATSAPP_INVITATIONS != 1}checked{/if}>
                    <span>{l s='Desactivadas' mod='revi'}</span>
                </label>
            </div>
            <span class="revi__inlineRecommendation">{l s='Canal en preparación: actívalo solo cuando Revi te lo indique.' mod='revi'}</span>
        </div>

        <div class="revi__field">
            <label for="revi-whatsapp-privacy-url">{l s='URL de la información de privacidad' mod='revi'}</label>
            <input id="revi-whatsapp-privacy-url" type="url" class="form-control" name="REVI_WHATSAPP_PRIVACY_URL"
                value="{$REVI_WHATSAPP_PRIVACY_URL|escape:'htmlall':'UTF-8'}" placeholder="https://" maxlength="512" />
            <p class="revi__inlineHelp">{l s='Si la dejas vacía, se usa la página de privacidad de la tienda. Sin enlace de privacidad, la casilla no se muestra.' mod='revi'}</p>
            {if $reviWhatsAppPrivacyUrlInUse}
                <p class="revi__inlineHelp">
                    {l s='Enlace en uso:' mod='revi'}
                    <a href="{$reviWhatsAppPrivacyUrlInUse|escape:'htmlall':'UTF-8'}" target="_blank" rel="noopener noreferrer">{$reviWhatsAppPrivacyUrlInUse|escape:'htmlall':'UTF-8'}</a>
                </p>
            {else}
                <div class="alert alert-warning">
                    {l s='No encontramos la página de privacidad de la tienda: indica su URL o la casilla no se mostrará.' mod='revi'}
                </div>
            {/if}
        </div>
    </div>
</section>
{/if}
