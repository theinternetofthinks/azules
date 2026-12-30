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
<div class="container">

  <div class="footer-top">

    <div class="col column">
      <h2 class="caps">AZULES DE VERGARA</h2>
      <p>Especialistas en ropa de trabajo y uniformes laborales desde hace más de 100 años.</p>
      <div class="block-seo">
        <p>Sabemos que cada trabajo requiere un vestuario diferente. Por eso, encontrarás uniformes de trabajo para hostelería, sanidad, industria y construcción, además de calzado laboral, ropa de protección y equipos de protección individual (EPIs). Seleccionamos prendas que combinan funcionalidad, resistencia y comodidad, teniendo en cuenta las exigencias de cada entorno profesional.</p>
        <p>Tanto si necesitas renovar tu uniforme como si buscas ropa laboral para equipar a tu empresa, queremos ayudarte a elegir la opción más adecuada. Apostamos por ofrecer productos de calidad a precios competitivos, con atención personalizada y asesoramiento especializado. Puedes realizar tu pedido online desde cualquier punto de España o visitarnos en nuestra tienda de ropa de trabajo en Madrid.</p>
      </div>
      {block name='hook_footer_before'}
        {hook h='displayFooterBefore'}
      {/block}
    </div>
    <div class="col">
      {block name='hook_footer'}
        {hook h='displayFooter'}
      {/block}
    
    </div>
    <div class="col">
      {block name='hook_footer_after'}
        {hook h='displayFooterAfter'}
      {/block}
      
    </div>
  </div>
  <div class="footer-medium">
      <div class="col">
        <ul>
          <li>Azules de Vergara S.L. <br />CIF: B/28279842. <br /> C/ Jordán 4 | azules@azulesdevergara.com</li>
          <li>Inscrita, en el Registro Mercantil de Madrid, Tomo 2912, libro 0, folio 85, sección 8, hoja M-49971 B/28279842</li>
        </ul>
      </div>
      <div class="col" style="width: 50%;">
        <img style="opacity:0;" src="{$urls.theme_assets}img/financiacion-industria.png" class="img-industria" alt="Financiado por el Ministerio de Industria">
      </div>
      <div class="col">
          <h3 class="caps">Formas de pago</h3>
          <ul class="payment-methods">
            <li><i class="icon-paypal"></i></li>
            <li><i class="icon-visa"></i></li>
            <li><i class="icon-mastercard"></i></li>
            <li><i class="icon-transferencia"></i>Transterencia</li>
          <ul>
      </div>

  </div>
  <div class="footer-bottom">
    {block name='copyright_link'}
      <a href="https://www.prestashop-project.org/" target="_blank" rel="noopener noreferrer nofollow">
        © 2026 Azules de Vergara. Todos los derechos reservados.
      </a>
    {/block}
    <ul>
      <li><a href="{url entity='cms' id=2}">Aviso Legal</a></li>
      <li><a href="{url entity='cms' id=6}">Privacidad</a></li>
      <li><a href="{url entity='cms' id=7}" rel="nofollow" onclick="return typeof cookieGdpr === 'undefined' || (cookieGdpr.displayModalAdvanced(false), false);">Configurar cookies</a></li>
    </ul>
  </div>

</div>


<style>
    footer {
      border-top: 1px solid rgba(#6B7480, .4);
    }
    @media (min-width: 1200px) {
      footer .container {
          width: 1440px;
      }
    }
    .block_newsletter #block-newsletter-label,
    footer p {
      font-size: 14px;
      color: #7a7a7a;
    }

    .footer-top {
      display: flex;
      flex-direction: column;
    }
    @media (min-width: 768px) {
      .footer-top {
        flex-direction: row;
      }
      .footer-top .col.column{
        max-width: 40%;
      }
    }

    .footer-top h2 {
      margin-bottom: 24px;
      font-family: 'Inter', sans-serif;
      font-size: 16px;
      text-transform: uppercase;
      font-weight: 600;

    }
     .footer-top h3 {
      margin-bottom: 16px;
      font-family: 'Inter', sans-serif;
      font-size: 12px;
      text-transform: uppercase;
      font-weight: 400;

     }
      .footer-top .links h3 {
        font-size: 14px;
        font-family: 'Inter', sans-serif;

     }
    .footer-top p.h4,
    .footer-top p.h3,
    .footer-top a {
     text-decoration: none;
     color: #6B7480;
     font-size: 14px;
    }
    .footer-top p.h4,
    .footer-top p.h3 {
       color: #0B1B2B;;
    }
    .footer-bottom {
      display: flex;
      border-top: 1px solid rgba(0, 0, 0, .1);
      justify-content: space-between;
      padding: 12px 0;
    }
    .footer-bottom a {
     font-size: 14px;
     text-decoration: none;
    }
    .footer-bottom ul{
      display: flex;
      gap: 8px;
    }   
    .img-industria {
      max-width: 300px;
      width: 100%;
      height: auto;
      display: block;
      margin: auto;
    }
    .footer-medium {
      display: flex;
      font-size: 14px;
    }
    .footer-medium h3{
      font-size: 14px;
      font-family: 'Inter', sans-serif;
      font-weight: 900;
      text-transform: uppercase;
    }
    @media (max-width: 767px) {
      .footer-medium h3{
          font-size: 12px;
      }
    }
    .footer-medium .col {
      width: 100%;
     }
    .footer-medium li {
      margin-bottom: 16px;
    }

    @media (max-width: 767px) {
      .footer-medium {
        flex-direction: column;
      }
      .footer-top .col-md-6.wrapper {
        padding: 0;
      }
      .footer-top span.h3 {
        font-size: 12px;
      }
      .footer-top .wrapper,
      .footer-top .links .title {
        padding: .625rem 0;
      }
      .footer-bottom {
        flex-direction: column;
      }
    }

    .col.column {
      flex-direction: column;
    }
    input[type="email"] {
      background: #F3F6F9;
      color:#757575;
    }
    .btn {
      border-radius: 0 4px 4px 0px
    }
    .btn-primary {
      background: #0B1B2B;
      color: #FBFDFF;
      text-transform: none;
      font-size: 14px;
    }
</style>


