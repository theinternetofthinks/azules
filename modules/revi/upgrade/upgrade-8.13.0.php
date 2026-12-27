<?php
/**
 * 2007-2026 Revi.io
 *
 * @license Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Upgrade to 8.13.0: schema de producto por defecto (plan de choque, punto 3, pieza 5).
 *
 * Las instalaciones nuevas encienden REVI_PRODUCT_METADATA; las existentes conservan su
 * ajuste: el upgrade no cambia lo que publica la tienda. Registra actionOutputHTMLBefore en
 * todas las tiendas y fija REVI_REPLACE_THEME_PRODUCT_SCHEMA sin alterar el HTML actual:
 * 0 donde el schema de producto ya estaba encendido (siguen igual) y 1 donde estaba apagado
 * (si el comercio lo enciende, el Product del tema se sustituye, como en una instalacion nueva).
 * Sin cambios de esquema.
 *
 * @param Revi $object
 * @return bool
 */
function upgrade_module_8_13_0($object)
{
    if (!class_exists('ReviUpgradeGuard') && defined('_PS_MODULE_DIR_')) {
        include_once _PS_MODULE_DIR_ . 'revi/classes/ReviUpgradeGuard.php';
    }

    return ReviUpgradeGuard::run('8.13.0', function () use ($object) {
        $key = 'REVI_REPLACE_THEME_PRODUCT_SCHEMA';
        $success = true;

        // Valor global y, en multitienda, el de cada tienda con su propio ajuste de producto.
        if (!Configuration::hasKey($key, null, 0, 0)) {
            $success = Configuration::updateValue($key, (int) Configuration::get('REVI_PRODUCT_METADATA', null, 0, 0) === 1 ? 0 : 1, false, 0, 0) && $success;
        }
        $shopIds = (class_exists('Shop') && method_exists('Shop', 'getCompleteListOfShopsID'))
            ? array_map('intval', (array) Shop::getCompleteListOfShopsID())
            : array();
        foreach ($shopIds as $shopId) {
            if (Configuration::hasKey('REVI_PRODUCT_METADATA', null, null, $shopId)
                && !Configuration::hasKey($key, null, null, $shopId)) {
                $value = (int) Configuration::get('REVI_PRODUCT_METADATA', null, null, $shopId) === 1 ? 0 : 1;
                $success = Configuration::updateValue($key, $value, false, null, $shopId) && $success;
            }
        }

        if (!Validate::isLoadedObject($object)) {
            return $success;
        }

        // registerHook es idempotente; sin lista de tiendas se registra en el contexto actual.
        $hooked = empty($shopIds)
            ? (bool) $object->registerHook('actionOutputHTMLBefore')
            : (bool) $object->registerHook('actionOutputHTMLBefore', $shopIds);

        return $hooked && $success;
    });
}
