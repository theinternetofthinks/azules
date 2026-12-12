{**
 * AV Slider — misma estructura y clases que ps_imageslider (tema Classic),
 * para que el CSS del tema siga aplicando.
 * Puedes sobrescribirlo en: themes/TU_TEMA/modules/avslider/views/templates/hook/slider.tpl
 *}
{if $avslider.slides}
  <div id="carousel"
       class="carousel slide avslider{if !$avslider.multiple} avslider--single{/if}"
       {if $avslider.multiple}
         data-ride="carousel"
         data-interval="{$avslider.speed}"
         data-wrap="{$avslider.wrap}"
         data-pause="{$avslider.pause}"
         data-touch="true"
       {/if}>

    {if $avslider.multiple}
      <ol class="carousel-indicators">
        {foreach from=$avslider.slides item=slide name=avs}
          <li data-target="#carousel" data-slide-to="{$smarty.foreach.avs.index}"{if $smarty.foreach.avs.first} class="active"{/if}></li>
        {/foreach}
      </ol>
    {/if}

    <ul class="carousel-inner" role="listbox" aria-label="{l s='Carousel container' d='Shop.Theme.Global'}">
      {foreach from=$avslider.slides item=slide name=avs}
        <li class="carousel-item{if $smarty.foreach.avs.first} active{/if}" role="option" aria-hidden="{if $smarty.foreach.avs.first}false{else}true{/if}">
          {if $slide.url}<a href="{$slide.url}">{/if}
            <figure>
              <img src="{$slide.image_url}"
                   alt="{$slide.legend}"
                   {if $slide.width}width="{$slide.width}" height="{$slide.height}"{/if}
                   {if !$smarty.foreach.avs.first}loading="lazy"{else}fetchpriority="high"{/if}>
              {if $slide.title || $slide.description}
                <figcaption class="caption">
                  {if $slide.title}
                    <{$slide.title_tag} class="display-1 text-uppercase avslider__title">{$slide.title}</{$slide.title_tag}>
                  {/if}
                  {if $slide.description}
                    <div class="caption-description">{$slide.description nofilter}</div>
                  {/if}
                </figcaption>
              {/if}
            </figure>
          {if $slide.url}</a>{/if}
        </li>
      {/foreach}
    </ul>

    {if $avslider.multiple}
      <div class="direction" aria-label="{l s='Carousel buttons' d='Shop.Theme.Global'}">
        <a class="left carousel-control" href="#carousel" role="button" data-slide="prev" aria-label="{l s='Previous' d='Shop.Theme.Global'}">
          <span class="icon-prev hidden-xs" aria-hidden="true">
            <i class="material-icons">&#xE5CB;</i>
          </span>
        </a>
        <a class="right carousel-control" href="#carousel" role="button" data-slide="next" aria-label="{l s='Next' d='Shop.Theme.Global'}">
          <span class="icon-next" aria-hidden="true">
            <i class="material-icons">&#xE5CC;</i>
          </span>
        </a>
      </div>
    {/if}
  </div>
{/if}
