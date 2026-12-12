<section class="wpbp-home clearfix" data-wpbp-slider>
  <div class="wpbp-head">
    <h2 class="h2 products-section-title text-uppercase">{$wpbp_title}</h2>
    <div class="wpbp-nav">
      <button type="button" class="wpbp-prev" aria-label="{l s='Anterior' d='Modules.Wpblogposts.Shop'}">&#8249;</button>
      <button type="button" class="wpbp-next" aria-label="{l s='Siguiente' d='Modules.Wpblogposts.Shop'}">&#8250;</button>
    </div>
  </div>

  <div class="wpbp-track">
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
            <h3 class="wpbp-card__title">{$post.title}</h3>
            {if $post.excerpt}<p class="wpbp-card__excerpt">{$post.excerpt}</p>{/if}
            <span class="wpbp-card__more">{l s='Leer más' d='Modules.Wpblogposts.Shop'} &rarr;</span>
          </div>
        </a>
      </article>
    {/foreach}
  </div>

  <div class="wpbp-all">
    <a class="btn btn-secondary" href="{$wpbp_blog_url}">{l s='Ver todos los artículos' d='Modules.Wpblogposts.Shop'}</a>
  </div>
</section>
