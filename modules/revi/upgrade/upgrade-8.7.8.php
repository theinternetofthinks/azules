<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

/** Register the variant hooks on existing stores as soon as the module is upgraded. */
function upgrade_module_8_7_8($module)
{
    require_once dirname(__DIR__) . '/classes/ReviUpgradeGuard.php';

    return ReviUpgradeGuard::run('8.7.8', function () use ($module) {
        if (!Validate::isLoadedObject($module)) {
            return true;
        }

        require_once dirname(__DIR__) . '/models/reviCategoryPathsModel.php';
        require_once dirname(__DIR__) . '/models/reviCatalogVariantsModel.php';

        return ReviCategoryPathsModel::registerHooks($module, ReviCatalogVariantsModel::hooks());
    });
}
