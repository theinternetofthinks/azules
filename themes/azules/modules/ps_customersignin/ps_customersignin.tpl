{**
 * Copyright since 2007 PrestaShop SA and Contributors
 * PrestaShop is an International Registered Trademark & Property of PrestaShop SA
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License 3.0 (AFL-3.0)
 * that is bundled with this package in the file LICENSE.md.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/AFL-3.0
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to license@prestashop.com so we can send you a copy immediately.
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade PrestaShop to newer
 * versions in the future. If you wish to customize PrestaShop for your
 * needs please refer to https://devdocs.prestashop.com/ for more information.
 *
 * @author    PrestaShop SA and Contributors <contact@prestashop.com>
 * @copyright Since 2007 PrestaShop SA and Contributors
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 *}
<div id="_desktop_user_info">
  <div class="user-info">
    {if $logged}
    <div class="login desktop">
      <i class="material-icons user logged">&#xE7FF;</i>
      <div class="wrapper-user-info logged">
        <a
          class="logout"
          href="{$urls.actions.logout}"
          rel="nofollow"
        >
          <i class="material-icons">&#xE7FF;</i>
          {l s='Sign out' d='Shop.Theme.Actions'}
        </a>
        <a
          class="account"
          href="{$urls.pages.my_account}"
          title="{l s='View my customer account' d='Shop.Theme.Customeraccount'}"
          rel="nofollow"
        >
          <i class="material-icons hidden-md-up logged">&#xE7FF;</i>
          <span>{$customerName}</span>
        </a>
      </div>
    </div>
    <div class="login mobile">
      <a  class="account"
          href="{$urls.pages.my_account}"
          title="{l s='View my customer account' d='Shop.Theme.Customeraccount'}"
          rel="nofollow"
        ><i class="material-icons user logged">&#xE7FF;</i></a>
      
      </div>
    </div>
    {else}
      <a
        href="{$urls.pages.authentication}?back={$urls.current_url|urlencode}"
        title="{l s='Log in to your customer account' d='Shop.Theme.Customeraccount'}"
        rel="nofollow"
      >
        <i class="material-icons user not-logged">&#xE7FF;</i>
        <span class="hidden-sm-down">{l s='Sign in' d='Shop.Theme.Actions'}</span>
      </a>
    {/if}
  </div>
</div>
<style>

.login.desktop {
    display: none;
}
.login.mobile {
    display: block;
}
 @media (min-width: 991px) {
  .user-info {
      padding: 0 10px;
      margin-left: -32px;
  }
 .login.desktop {
      display: block;
      margin: 0 20px;
  }
  .login.mobile {
      display: none;
  }
 }
i.user{
    cursor: pointer;

}  
i.user:focus + .wrapper-user-info,
i.user:hover + .wrapper-user-info{
  display: flex;
  flex-direction: column-reverse;
  gap: 8px;
}
#_desktop_user_info {
  height: 30px;
}
#_desktop_user_info:hover .wrapper-user-info{
  display: flex;
  flex-direction: column-reverse;
}
.wrapper-user-info {
background: #fff;
    position: absolute;
    display: none;
    font-size: 12px;
    border-radius: 4px;
    padding: 8px;
    translate: -40%;
    top: 30px;
    text-align: center;
  }
  @media (max-width: 991px) {
    .wrapper-user-info {
      translate: -50%;
    }
    .wrapper-user-info .account {
      text-overflow: ellipsis;
      display: block;
      width: 80%;
      white-space: nowrap;
      overflow: hidden;
      margin-left: 0;
      max-width: 120px;
    }
  }
  .wrapper-user-info i {
    display: none!important;
  }
   .wrapper-user-info  a {
    text-align: center;
    text-decoration: none;
    white-space: nowrap;
    display: inline-block;
    margin: 0;
    padding: 0;
   }
  .wrapper-user-info .user-info span {
    white-space: nowrap;
    display: block!important;
    max-width: 100px;
    text-overflow: ellipsis;
    overflow: hidden;
  }
</style>