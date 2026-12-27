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
 * Upgrade to 8.6.0: widget «Sello Revi» (tipo `seal`, punto 87).
 *
 * Registra el hook manual `reviWidgetSeal` en todas las tiendas, como una instalacion limpia,
 * para que el fragmento {hook h='reviWidgetSeal'} funcione sin reinstalar (tambien en las
 * tiendas con cuenta Revi propia). La posicion del pie (displayFooterBefore, o displayFooter en
 * PS 1.6) no se registra aqui: se activa al marcar la casilla en los ajustes, porque publicar el
 * sello es decision del comercio. Sin cambios de esquema; REVI_SEAL_FOOTER ausente equivale a
 * apagada.
 *
 * @param Revi $object
 * @return bool
 */
function upgrade_module_8_6_0($object)
{
    if (!class_exists('ReviUpgradeGuard') && defined('_PS_MODULE_DIR_')) {
        include_once _PS_MODULE_DIR_ . 'revi/classes/ReviUpgradeGuard.php';
    }

    return ReviUpgradeGuard::run('8.6.0', function () use ($object) {
        if (!Validate::isLoadedObject($object)) {
            return true;
        }

        $shopIds = (class_exists('Shop') && method_exists('Shop', 'getCompleteListOfShopsID'))
            ? array_map('intval', (array) Shop::getCompleteListOfShopsID())
            : array();

        // registerHook es idempotente; sin lista de tiendas se registra en el contexto actual.
        if (empty($shopIds)) {
            return (bool) $object->registerHook('reviWidgetSeal');
        }

        return (bool) $object->registerHook('reviWidgetSeal', $shopIds);
    });
}
