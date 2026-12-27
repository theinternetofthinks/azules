<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_8_9_2($module)
{
    require_once dirname(__DIR__) . '/classes/ReviUpgradeGuard.php';
    require_once dirname(__DIR__) . '/models/reviDatabaseModel.php';

    return ReviUpgradeGuard::run('8.9.2', function () {
        $database = new ReviDatabaseModel();
        return $database->ensureCheckoutQueueTable();
    });
}
