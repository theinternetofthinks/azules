<?php
/**
 * 2007-2026 Revi.io
 * @license Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/** Additive category checkpoints and hooks; never queue an initial resend. */
function upgrade_module_8_5_0($object)
{
    if (!class_exists('ReviUpgradeGuard') && defined('_PS_MODULE_DIR_')) {
        include_once _PS_MODULE_DIR_ . 'revi/classes/ReviUpgradeGuard.php';
    }

    return ReviUpgradeGuard::run('8.5.0', function () use ($object) {
        if (!Validate::isLoadedObject($object)) {
            return true;
        }
        if (!class_exists('ReviCategoryPathsModel')) {
            include_once _PS_MODULE_DIR_ . 'revi/models/reviCategoryPathsModel.php';
        }
        if (!class_exists('ReviDatabaseModel')) {
            include_once _PS_MODULE_DIR_ . 'revi/models/reviDatabaseModel.php';
        }

        $database = new ReviDatabaseModel();
        // Run both idempotent steps independently; a failed hook repair must not
        // consume the schema step or queue a catalog resend.
        $columnsReady = false;
        try {
            $columnsReady = $database->ensureCategoryRevisionColumn();
        } catch (Exception $e) {
            ReviLogger::warning('Category synchronization schema upgrade incomplete');
        }
        $hooksReady = ReviCategoryPathsModel::registerHooks($object);
        return $columnsReady && $hooksReady;
    });
}
