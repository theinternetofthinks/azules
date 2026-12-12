{* modules/infostore/views/templates/hook/infostore.tpl *}
<div class="infostore-banner">
  {if $infostore_text}<p>{$infostore_text}</p>{/if}
  <div class="wrapprer-info-store">
    <ul>
      {if $infostore_phone}
        <li><img src="{$infostore_img_dir}icon-tel.svg" alt=""><a href="tel:{$infostore_phone_href}">{$infostore_phone}</a></li>
      {/if}
      {if $infostore_schedule}
        <li><img src="{$infostore_img_dir}icon-time.svg" alt="">{$infostore_schedule}</li>
      {/if}
      {if $infostore_email}
        <li><img src="{$infostore_img_dir}icon-mail.svg" alt=""><a href="mailto:{$infostore_email}">{$infostore_email}</a></li>
      {/if}
    </ul>
    {if $infostore_whatsapp_url}
      <a class="ws" href="{$infostore_whatsapp_url}" target="_blank" rel="noopener" aria-label="WhatsApp"><img class="ws" src="{$infostore_img_dir}icon-whatsapp.svg" alt=""></a>
    {/if}
  </div>
</div>

<style>

.wrapprer-info-store {
  display: flex;
  justify-content: space-evenly;
  padding: 0;
  font-size: 12px;
  text-transform: none;
  padding: 0;
}
.wrapprer-info-store ul img {
    filter: brightness(0) invert(1);
    max-width: 16px;
    margin: 0 4px;
}
img.ws {
    max-width: 22px;
    margin-top: -3px;
}
.wrapprer-info-store a {
  color:#fff!important;
  text-decoration: none;
  display: none;
}
.wrapprer-info-store a.ws {
  display: inline;
}
.wrapprer-info-store ul {
  display: flex;
  gap: 8px;
  margin-bottom: 0;
}
@media (max-width: 991px) { 
    .infostore-banner p {
    display: none;
  }
}
@media (min-width: 991px) { 
  img.ws {
    max-width: 26px;
    margin-top: -19px;
  }
  a.ws {
    position: absolute;
    right: 20px;
  }
  .wrapprer-info-store a {
    display: inline-block;
  }
  .wrapprer-info-store ul {
    flex-direction: row;
  }
}
</style>