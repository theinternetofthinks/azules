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
 * Añade el outbox durable del estado fuente. Es aditivo e idempotente; no
 * vacía el ledger histórico ni altera las decisiones 0/1/2 existentes.
 */
function upgrade_module_7_5_0($object)
{
    if (!class_exists('ReviUpgradeGuard') && defined('_PS_MODULE_DIR_')) {
        include_once _PS_MODULE_DIR_ . 'revi/classes/ReviUpgradeGuard.php';
    }

    return ReviUpgradeGuard::run('7.5.0', function () {
        if (!class_exists('reviDatabaseModel') && defined('_PS_MODULE_DIR_')) {
            include_once _PS_MODULE_DIR_ . 'revi/models/reviDatabaseModel.php';
        }

        $databaseModel = new reviDatabaseModel();
        return $databaseModel->checkAndCreateReviTables();
    });
}
