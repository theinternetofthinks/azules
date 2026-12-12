{extends file='page.tpl'}

{block name='page_title'}{$wpbp_title}{/block}

{block name='page_content'}
  {if $wpbp_posts}
    <div class="wpbp-grid">
      {foreach from=$wpbp_posts item=post}
        <article class="wpbp-card">
          <a class="wpbp-card__link" href="{$post.url}">
            <div class="wpbp-card__img">
              {if $post.image}
                <img src="{$post.image}" alt="{$post.image_alt}" loading="lazy"{if $post.image_width} width="{$post.image_width}" height="{$post.image_height}"{/if}>
              {/if}
            </div>
            <div class="wpbp-card__body">
              {if $post.date_formatted}<time datetime="{$post.date}">{$post.date_formatted}</time>{/if}
              <h2 class="wpbp-card__title">{$post.title}</h2>
              {if $post.excerpt}<p class="wpbp-card__excerpt">{$post.excerpt}</p>{/if}
              <span class="wpbp-card__more">{l s='Leer más' d='Modules.Wpblogposts.Shop'} &rarr;</span>
            </div>
          </a>
        </article>
      {/foreach}
    </div>

    {if $wpbp_total_pages > 1}
      <nav class="wpbp-pagination">
        {if $wpbp_prev_url}<a class="btn btn-secondary" href="{$wpbp_prev_url}" rel="prev">&larr; {l s='Anteriores' d='Modules.Wpblogposts.Shop'}</a>{/if}
        <span>{$wpbp_page} / {$wpbp_total_pages}</span>
        {if $wpbp_next_url}<a class="btn btn-secondary" href="{$wpbp_next_url}" rel="next">{l s='Siguientes' d='Modules.Wpblogposts.Shop'} &rarr;</a>{/if}
      </nav>
    {/if}
  {else}
    <p>{l s='Todavía no hay artículos publicados.' d='Modules.Wpblogposts.Shop'}</p>
  {/if}
{/block}
