<?php
/**
 * 2007-2026 Revi.io
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 *
 *  @author    Revi.io <hola@revi.io>
 *  @copyright 2007-2026 Revi.io
 *  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

if (!class_exists('ReviWhatsAppConsent') && defined('_PS_MODULE_DIR_')) {
    include_once _PS_MODULE_DIR_ . 'revi/classes/ReviWhatsAppConsent.php';
}

/**
 * Guarda la marca de la casilla de WhatsApp del checkout (8.12.0) para el carrito del propio
 * comprador. Solo acepta POST con el token ligado a su carrito (id_cart + secure_key) y solo
 * mientras el carrito no tiene pedido y el ajuste esta activo en su tienda.
 */
class ReviWhatsappconsentModuleFrontController extends ModuleFrontController
{
    /** PS 1.6.0 redirige a http un controlador sin $ssl y el POST se perderia. */
    public $ssl = true;

    public function postProcess()
    {
        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : '';
        if ($method !== 'POST') {
            $this->respond(405, array('ok' => false, 'error' => 'method_not_allowed'));
        }

        $cart = $this->context->cart;
        if (!Validate::isLoadedObject($cart) || trim((string) $cart->secure_key) === '' || (int) $cart->id_customer <= 0
            || $cart->orderExists()
        ) {
            $this->respond(409, array('ok' => false, 'error' => 'cart_unavailable'));
        }

        $expected = ReviWhatsAppConsent::cartToken((int) $cart->id, (string) $cart->secure_key);
        if (!ReviWhatsAppConsent::tokensMatch($expected, (string) Tools::getValue('token', ''))) {
            $this->respond(403, array('ok' => false, 'error' => 'invalid_token'));
        }

        $idShop = (int) $this->context->shop->id;
        $granted = (string) Tools::getValue('granted', '') === '1';
        // Retirar la marca siempre se acepta; marcarla, solo con el ajuste activo.
        if ($granted && !ReviWhatsAppConsent::isEnabled($idShop)) {
            $this->respond(409, array('ok' => false, 'error' => 'disabled'));
        }

        $consent = array();
        if ($granted) {
            $shownHash = Tools::getValue('text_sha256', '');
            $consent = ReviWhatsAppConsent::buildFromShownText($idShop, (int) $this->context->language->id, (string) $this->context->language->iso_code, $shownHash);
            if ($consent === null) {
                $this->respond(409, array('ok' => false, 'error' => 'consent_text_mismatch'));
            }
        }

        $saved = ReviWhatsAppConsent::saveCartChoice((int) $cart->id, $idShop, $consent, $granted, (int) $cart->id_customer);
        $this->respond($saved ? 200 : 500, array('ok' => (bool) $saved, 'granted' => $granted && $saved));
    }

    /**
     * @param int $status
     * @param array $body
     */
    private function respond($status, array $body)
    {
        if (function_exists('http_response_code')) {
            http_response_code((int) $status);
        } else {
            header('HTTP/1.1 ' . (int) $status);
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($body);
        exit;
    }
}
