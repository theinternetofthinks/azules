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
 * Support #8023: huella de lo enviado en revi_orders (sent_signature,
 * sent_state). Idempotente; el cron y el sync la crean igualmente si falta.
 * No se rellena para los pedidos ya enviados: sin huella, el primer toque de
 * date_upd reenvia el pedido una vez (criterio anterior) y deja su huella.
 */
function upgrade_module_8_3_9($object)
{
    if (!class_exists('ReviUpgradeGuard') && defined('_PS_MODULE_DIR_')) {
        include_once _PS_MODULE_DIR_ . 'revi/classes/ReviUpgradeGuard.php';
    }

    return ReviUpgradeGuard::run('8.3.9', function () {
        if (!class_exists('reviDatabaseModel') && defined('_PS_MODULE_DIR_')) {
            include_once _PS_MODULE_DIR_ . 'revi/models/reviDatabaseModel.php';
        }

        $databaseModel = new reviDatabaseModel();
        return $databaseModel->checkAndCreateReviTables();
    });
}
