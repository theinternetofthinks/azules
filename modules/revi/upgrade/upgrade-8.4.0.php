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
 * Upgrade to 8.4.0: widget «Fotos de clientes» (#6730).
 *
 * Registra el hook manual `reviWidgetPhotos` en todas las tiendas, como una instalacion
 * limpia, para que el fragmento {hook h='reviWidgetPhotos'} funcione sin reinstalar (tambien
 * en las tiendas con cuenta Revi propia, que no estan en REVI_SELECTED_MULTISTORES). La
 * posicion automatica (displayContentWrapperBottom) no se registra aqui: se activa al elegir
 * paginas en los ajustes, porque mostrar el widget es decision del comercio. Sin cambios de
 * esquema; REVI_PHOTOS_WIDGET_PAGES ausente equivale a ninguna pagina.
 *
 * @param Revi $object
 * @return bool
 */
function upgrade_module_8_4_0($object)
{
    if (!class_exists('ReviUpgradeGuard') && defined('_PS_MODULE_DIR_')) {
        include_once _PS_MODULE_DIR_ . 'revi/classes/ReviUpgradeGuard.php';
    }

    return ReviUpgradeGuard::run('8.4.0', function () use ($object) {
        if (!Validate::isLoadedObject($object)) {
            return true;
        }

        $shopIds = (class_exists('Shop') && method_exists('Shop', 'getCompleteListOfShopsID'))
            ? array_map('intval', (array) Shop::getCompleteListOfShopsID())
            : array();

        // registerHook es idempotente; sin lista de tiendas se registra en el contexto actual.
        if (empty($shopIds)) {
            return (bool) $object->registerHook('reviWidgetPhotos');
        }

        return (bool) $object->registerHook('reviWidgetPhotos', $shopIds);
    });
}
