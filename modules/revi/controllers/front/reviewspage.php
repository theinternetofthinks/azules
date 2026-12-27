<?php

/**
 * 2007-2024 PrestaShop
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * http://opensource.org/licenses/afl-3.0.php
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to license@prestashop.com so we can send you a copy immediately.
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade PrestaShop to newer
 * versions in the future. If you wish to customize PrestaShop for your
 * needs please refer to http://www.prestashop.com for more information.
 *
 *  @author    Revi.io <hola@revi.io>
 *  @copyright 2007-2024 Revi.io
 *  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *  International Registered Trademark & Property of PrestaShop SA
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class ReviReviewspageModuleFrontController extends ModuleFrontController
{
    public $reviGeneralModel;
    public $REVI_URL;

    public $lang;
    public $iso_country;

    public function initContent()
    {
        parent::initContent();

        $this->reviGeneralModel = new reviGeneralModel();
        $this->REVI_URL = $this->reviGeneralModel->REVI_URL;

        require_once dirname(__FILE__) . '/../../classes/ReviLocale.php';
        $this->lang = ReviLocale::forMarketing($this->context->language);

        $this->iso_country = $this->context->country->iso_code;
        $shopName = (string) Configuration::get('PS_SHOP_NAME');
        $isLegacyTemplate = version_compare(_PS_VERSION_, '1.7.0.0', '<');

        $widgetInfo = $this->getGeneralWidgetInfo();
        $reserveHeight = $this->getWidgetReserveHeight($widgetInfo['type']);

        // Escape the translated format before inserting the only allowed markup.
        $creditFormat = html_entity_decode(
            $this->module->l('Opiniones gestionadas con %s', 'reviewspage'),
            ENT_QUOTES,
            'UTF-8'
        );
        $reviewCredit = sprintf(
            htmlspecialchars($creditFormat, ENT_QUOTES, 'UTF-8'),
            '<span class="revi_colour">Revi</span>'
        );

        $this->context->smarty->assign([
            'lang' => $this->lang,
            'iso_country' => $this->iso_country,
            'REVI_URL' => $this->REVI_URL,
            'REVI_REVIEWSPAGE_WIDGET_TEMPLATE' => $isLegacyTemplate
                ? _PS_MODULE_DIR_ . 'revi/views/templates/hook/widget.tpl'
                : 'module:revi/views/templates/hook/widget.tpl',
            'REVI_REVIEWSPAGE_TITLE' => sprintf(
                html_entity_decode($this->module->l('Opiniones de clientes sobre %s', 'reviewspage'), ENT_QUOTES, 'UTF-8'),
                $shopName
            ),
            'REVI_REVIEWSPAGE_CREDIT_HTML' => $reviewCredit,
            'REVI_REVIEWSPAGE_LOCALE' => ReviLocale::fromLanguage($this->context->language),
            'REVI_REVIEWSPAGE_DIRECTION' => !empty($this->context->language->is_rtl) ? 'rtl' : 'ltr',
            'REVI_REVIEWSPAGE_WIDGET_HASH' => $widgetInfo['hash'],
            'reviWidgetType' => $widgetInfo['type'],
            'reviReserveHeight' => $reserveHeight,
            'reviReserveStyle' => ($reserveHeight !== '' && (string) Configuration::get('REVI_WIDGET_RESERVE_INLINE_STYLE') === '1') ? $reserveHeight : '',
        ]);

        $this->setTemplate($isLegacyTemplate
            ? 'reviewspage-legacy.tpl'
            : 'module:revi/views/templates/front/reviewspage.tpl');
    }

    private function getGeneralWidgetInfo()
    {
        $candidateKeys = array(
            'REVI_WIDGET_general' => 'general',
            'REVI_WIDGET_grid' => 'grid',
            'REVI_WIDGET_wide' => 'wide',
            'REVI_WIDGET_KEY' => 'general',
        );

        foreach ($candidateKeys as $key => $type) {
            // Sin cuentas propias se conserva la lectura historica por contexto de tienda;
            // con ellas, la cuenta de esta tienda sin herencia de la compartida.
            $hashId = ReviGeneralModel::hasOwnAccountShops()
                ? ReviGeneralModel::getConfig($key)
                : Configuration::get($key);
            if (is_scalar($hashId) && trim((string) $hashId) !== '') {
                return array(
                    'hash' => trim((string) $hashId),
                    'type' => $type,
                );
            }
        }

        return array(
            'hash' => '',
            'type' => 'general',
        );
    }

    private function normalizeWidgetReserveHeight($value)
    {
        if (!is_scalar($value)) {
            return '';
        }

        $value = strtolower(trim((string) $value));
        if ($value === '') {
            return '';
        }

        if (substr($value, -2) === 'px') {
            $value = trim(substr($value, 0, -2));
        }

        if (!preg_match('/^\d+(\.\d+)?$/', $value)) {
            return '';
        }

        $height = (float) $value;
        if ($height <= 0 || $height > 2000) {
            return '';
        }

        if (floor($height) == $height) {
            return (string) (int) $height . 'px';
        }

        return rtrim(rtrim(number_format($height, 2, '.', ''), '0'), '.') . 'px';
    }

    private function getWidgetReserveHeight($widgetTypeName)
    {
        if (!is_scalar($widgetTypeName)) {
            return '';
        }

        $widgetTypeName = strtolower(trim((string) $widgetTypeName));
        if ($widgetTypeName === 'floating' || $widgetTypeName === 'popup') {
            return '';
        }

        $widgetTypeName = preg_replace('/[^a-z0-9_]+/', '_', $widgetTypeName);
        $widgetTypeName = trim($widgetTypeName, '_');

        if ($widgetTypeName === '') {
            return '';
        }

        return $this->normalizeWidgetReserveHeight(Configuration::get('REVI_WIDGET_RESERVE_' . strtoupper($widgetTypeName)));
    }
}
