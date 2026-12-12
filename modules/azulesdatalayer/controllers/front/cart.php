<?php
/**
 * Devuelve en JSON los productos del carrito actual en formato GA4.
 * Lo usa views/js/azulesdatalayer.js para detectar add_to_cart / remove_from_cart.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class AzulesdatalayerCartModuleFrontController extends ModuleFrontController
{
    public $ajax = true;

    public function displayAjax()
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('X-Robots-Tag: noindex, nofollow');

        try {
            $items = $this->module->getCartItems();
        } catch (\Throwable $e) {
            $items = [];
        }

        echo json_encode(['items' => $items], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
