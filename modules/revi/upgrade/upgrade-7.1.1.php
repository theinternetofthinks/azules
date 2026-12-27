<?php
/**
 * 2007-2026 PrestaShop
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 *
 *  @author    Revi.io <hola@revi.io>
 *  @copyright 2007-2026 Revi.io
 *  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Upgrade to 7.1.1
 *
 * Repairs two multishop upgrade edge cases:
 * - Hook rows that existed only for the default shop are copied to the selected shops.
 * - Local product rating rows are mirrored to selected shops so non-default domains do
 *   not render as empty while the first full sync catches up.
 *
 * @param Revi $object
 * @return bool
 */
function upgrade_module_7_1_1($object)
{
    if (!class_exists('ReviUpgradeGuard') && defined('_PS_MODULE_DIR_')) {
        include_once _PS_MODULE_DIR_ . 'revi/classes/ReviUpgradeGuard.php';
    }

    return ReviUpgradeGuard::run('7.1.1', function () use ($object) {
        $ok = true;

        if (!class_exists('ReviDatabaseModel') && defined('_PS_MODULE_DIR_')) {
            include_once _PS_MODULE_DIR_ . 'revi/models/reviDatabaseModel.php';
        }
        if (!class_exists('ReviHookDefinition') && defined('_PS_MODULE_DIR_')) {
            include_once _PS_MODULE_DIR_ . 'revi/classes/Hook/ReviHookDefinition.php';
        }
        if (!class_exists('ReviHookRegistry') && defined('_PS_MODULE_DIR_')) {
            include_once _PS_MODULE_DIR_ . 'revi/classes/Hook/ReviHookRegistry.php';
        }

        $shopIds = reviGetSelectedShopIds_7_1_1();

        if (class_exists('ReviDatabaseModel')) {
            $databaseModel = new ReviDatabaseModel();
            $ok = $databaseModel->checkAndCreateReviTables() && $ok;
            $ok = $databaseModel->mirrorProductRatingsToSelectedShops($shopIds) && $ok;
        }

        $ok = reviRepairHookRowsForSelectedShops_7_1_1($object, $shopIds) && $ok;

        return $ok;
    });
}

function reviGetSelectedShopIds_7_1_1()
{
    $selectedShops = json_decode(Configuration::get('REVI_SELECTED_MULTISTORES', null, 0, 0), true);
    $shopIds = reviNormalizeShopIds_7_1_1($selectedShops);
    if (!empty($shopIds)) {
        return $shopIds;
    }

    if (class_exists('Shop')) {
        $shopIds = reviNormalizeShopIds_7_1_1(Shop::getShops(true, null, true));
        if (!empty($shopIds)) {
            return $shopIds;
        }
    }

    $defaultShopId = (int) Configuration::get('PS_SHOP_DEFAULT');
    return $defaultShopId > 0 ? array($defaultShopId) : array(1);
}

function reviNormalizeShopIds_7_1_1($shops)
{
    if (!is_array($shops)) {
        return array();
    }

    $ids = array();
    foreach ($shops as $shop) {
        $idShop = is_array($shop) && isset($shop['id_shop'])
            ? (int) $shop['id_shop']
            : (int) $shop;
        if ($idShop > 0) {
            $ids[] = $idShop;
        }
    }

    return array_values(array_unique($ids));
}

function reviRepairHookRowsForSelectedShops_7_1_1($object, array $shopIds)
{
    if (empty($shopIds) || !Validate::isLoadedObject($object)) {
        return true;
    }

    $registry = class_exists('ReviHookRegistry') && method_exists($object, 'getHookRegistry')
        ? $object->getHookRegistry()
        : null;
    if (!$registry) {
        return true;
    }

    $ok = true;
    foreach ($registry->all() as $def) {
        if (!$def instanceof ReviHookDefinition) {
            continue;
        }

        if (
            !$def->installByDefault
            && !reviIsSelectedProductWidgetHook_7_1_1($def)
            && !reviHookExistsForAnySelectedShop_7_1_1($object, $def->id, $shopIds)
        ) {
            continue;
        }

        $ok = (bool) $object->registerHook($def->id, $shopIds) && $ok;
    }

    return $ok;
}

function reviHookExistsForAnySelectedShop_7_1_1($object, $hookName, array $shopIds)
{
    $sql = 'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'hook_module` hm
        INNER JOIN `' . _DB_PREFIX_ . 'hook` h ON (h.`id_hook` = hm.`id_hook`)
        WHERE hm.`id_module` = ' . (int) $object->id . '
        AND hm.`id_shop` IN (' . implode(',', array_map('intval', $shopIds)) . ')
        AND h.`name` = \'' . pSQL($hookName) . '\'';

    return (int) Db::getInstance()->getValue($sql) > 0;
}

function reviIsSelectedProductWidgetHook_7_1_1(ReviHookDefinition $def)
{
    if ($def->preferenceToggle !== 'REVI_PRODUCT_WIDGET_LOCATION') {
        return false;
    }

    $location = Configuration::get('REVI_PRODUCT_WIDGET_LOCATION');
    if (!is_scalar($location)) {
        $location = 'extra_content';
    }

    $location = trim((string) $location);
    if ($location === '' || $location === 'extra_content') {
        return $def->id === 'displayProductExtraContent';
    }

    if ($location === 'footer_product') {
        return $def->id === 'displayFooterProduct';
    }

    return false;
}
