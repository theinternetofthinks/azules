<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_8_9_0($module)
{
    require_once dirname(__DIR__) . '/classes/ReviUpgradeGuard.php';

    return ReviUpgradeGuard::run('8.9.0', function () use ($module) {
        if (!Validate::isLoadedObject($module)) {
            return true;
        }

        $shopIds = array_map('intval', (array) Shop::getCompleteListOfShopsID());
        $shops = $shopIds ? $shopIds : null;

        return $module->registerHook('reviOrderHistory', $shops)
            && $module->registerHook('displayOrderDetail', $shops);
    });
}
