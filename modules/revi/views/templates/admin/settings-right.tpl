<div class="revi__sidebarStack">
    {if $reviSetupMode == 'connect_only' || $showActivationChecklist}
        <section class="revi__statusPanel">
            <div class="revi__statusPanel-header">
                <div>
                    {if $reviSetupMode == 'connect_only'}
                        <h3>{l s='Qué necesitas para empezar' mod='revi'}</h3>
                    {else}
                        <h3>{l s='Tareas pendientes' mod='revi'}</h3>
                    {/if}
                </div>
            </div>

            <ul class="revi__checklist">
                {foreach from=$activationChecklist item=checkItem}
                    <li class="revi__checklistItem {if $checkItem.completed}is-complete{else}is-pending{/if}">
                        <span class="revi__checklistIcon">{if $checkItem.completed}&#10003;{else}!{/if}</span>
                        <div>
                            <strong>{$checkItem.label|escape:'html':'UTF-8'}</strong>
                            <p>{$checkItem.description|escape:'html':'UTF-8'}</p>
                        </div>
                    </li>
                {/foreach}
            </ul>
        </section>
    {/if}

    {if $reviSetupMode == 'connect_only'}
        <section class="revi__statusPanel">
            <div class="revi__statusPanel-header revi__statusPanel-header--stacked">
                <div>
                    <h3>{l s='¿Aún no tienes cuenta?' mod='revi'}</h3>
                </div>
            </div>
            <p class="revi__inlineHelp">
                {l s='Crea tu cuenta en Revi y vuelve aquí con la API key.' mod='revi'}
            </p>
            <div class="revi__sidebarActions revi__sidebarActions--compact">
                <a href="{$REVI_URL|escape:'htmlall':'UTF-8'}" target="_blank" rel="noopener noreferrer" class="btn btn-primary">
                    {l s='Crear cuenta' mod='revi'}
                </a>
                <a href="{$REVI_SUPPORT_URL|escape:'htmlall':'UTF-8'}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary revi__buttonGhost">
                    {l s='Ayuda' mod='revi'}
                </a>
            </div>
        </section>
    {else}
        <section class="revi__statusPanel">
            <div class="revi__subscriptionBadge-container">
                <label>{l s='Tu plan' mod='revi'}</label>
                <span class="badge badge-{strtolower($subscriptionName)|escape:'htmlall':'UTF-8'}">
                    {strtoupper($subscriptionName)|escape:'htmlall':'UTF-8'}
                </span>
            </div>
        </section>
    {/if}
</div>
