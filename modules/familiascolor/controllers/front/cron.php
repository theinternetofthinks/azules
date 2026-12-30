<?php
/**
 * Tarea programada: vuelve a clasificar todo el catálogo tras una importación.
 */
class FamiliasColorCronModuleFrontController extends ModuleFrontController
{
    public $ajax = true;

    /** Que funcione también con la tienda en mantenimiento */
    protected function displayMaintenancePage()
    {
    }

    public function initContent()
    {
        header('Content-Type: text/plain; charset=utf-8');
        header('X-Robots-Tag: noindex');

        $token = (string) Configuration::get(FamiliasColor::CFG_TOKEN);
        if ($token === '' || !hash_equals($token, (string) Tools::getValue('token'))) {
            http_response_code(403);
            exit('Token incorrecto');
        }
        if (!Configuration::get(FamiliasColor::CFG_ACTIVO)) {
            exit('Todavía no se ha aplicado desde el back-office: no se hace nada.');
        }

        try {
            $r = $this->module->sincronizar();
            exit(sprintf('OK: %d productos, %d asignaciones nuevas, %d retiradas', $r['productos'], $r['anadidas'], $r['quitadas']));
        } catch (\Throwable $e) {
            PrestaShopLogger::addLog('[familiascolor] ' . $e->getMessage(), 3);
            http_response_code(500);
            exit('Error. Mira el registro de PrestaShop.');
        }
    }
}
