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
 * Confirma de forma idempotente el esquema/capabilities de la generación 8.
 * No modifica la configuración legacy de estados ni cambia la autoridad local.
 */
function upgrade_module_8_0_0($object)
{
    if (!class_exists('ReviUpgradeGuard') && defined('_PS_MODULE_DIR_')) {
        include_once _PS_MODULE_DIR_ . 'revi/classes/ReviUpgradeGuard.php';
    }

    return ReviUpgradeGuard::run('8.0.0', function () {
        if (!class_exists('reviDatabaseModel') && defined('_PS_MODULE_DIR_')) {
            include_once _PS_MODULE_DIR_ . 'revi/models/reviDatabaseModel.php';
        }

        $databaseModel = new reviDatabaseModel();
        return $databaseModel->checkAndCreateReviTables();
    });
}
