{extends file='page.tpl'}

{block name='page_header_container'}{/block}

{block name='page_content'}
  {if $wpbp_post}
  <div class="wpbp-layout{if $wpbp_related} wpbp-layout--sidebar{/if}">
    <article class="wpbp-article">
      <header class="wpbp-article__header">
        {if $wpbp_post.categories}
          <p class="wpbp-article__cats">{$wpbp_post.categories_text}</p>
        {/if}
        <h1 class="wpbp-article__title">{$wpbp_post.title}</h1>
        {if $wpbp_post.date_formatted}
          <p class="wpbp-article__meta"><time datetime="{$wpbp_post.date}">{$wpbp_post.date_formatted}</time></p>
        {/if}
      </header>

      {if $wpbp_post.image_full}
        <figure class="wpbp-article__cover">
          <img src="{$wpbp_post.image_full}" alt="{$wpbp_post.image_alt}">
        </figure>
      {/if}

      <div class="wpbp-content">
        {$wpbp_post.content nofilter}
      </div>

      <footer class="wpbp-article__footer">
        <a class="btn btn-secondary" href="{$wpbp_blog_url}">&larr; {l s='Volver al blog' d='Modules.Wpblogposts.Shop'}</a>
      </footer>
    </article>

    {if $wpbp_related}
      <aside class="wpbp-related" aria-labelledby="wpbp-related-title">
        <h2 id="wpbp-related-title" class="wpbp-related__title">{l s='Artículos relacionados' d='Modules.Wpblogposts.Shop'}</h2>
        <ul class="wpbp-related__list">
          {foreach from=$wpbp_related item=rel}
            <li class="wpbp-related__item">
              <a class="wpbp-related__link" href="{$rel.url}">
                <span class="wpbp-related__img">
                  {if $rel.image}<img src="{$rel.image}" alt="{$rel.image_alt}" loading="lazy">{/if}
                </span>
                <span class="wpbp-related__body">
                  <span class="wpbp-related__name">{$rel.title}</span>
                  {if $rel.date_formatted}<time datetime="{$rel.date}">{$rel.date_formatted}</time>{/if}
                </span>
              </a>
            </li>
          {/foreach}
        </ul>
        <a class="wpbp-related__all" href="{$wpbp_blog_url}">{l s='Ver todos los artículos' d='Modules.Wpblogposts.Shop'} &rarr;</a>
      </aside>
    {/if}
  </div>
  {else}
    <div class="wpbp-notfound">
      <h1>{l s='Artículo no encontrado' d='Modules.Wpblogposts.Shop'}</h1>
      <p>{l s='El artículo que buscas no existe o ya no está disponible.' d='Modules.Wpblogposts.Shop'}</p>
      <a class="btn btn-primary" href="{$wpbp_blog_url}">{l s='Ir al blog' d='Modules.Wpblogposts.Shop'}</a>
    </div>
  {/if}
{/block}
