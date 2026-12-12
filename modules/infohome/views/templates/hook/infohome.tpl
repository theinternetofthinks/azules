{if $infohome_h1 || $infohome_h2}
<section class="infohome">
  {if $infohome_h1}<h1 class="infohome__title">{$infohome_h1|escape:'html':'UTF-8'}</h1>{/if}
  {if $infohome_h2}<h2 class="infohome__subtitle">{$infohome_h2|escape:'html':'UTF-8'}</h2>{/if}
</section>
{/if}
