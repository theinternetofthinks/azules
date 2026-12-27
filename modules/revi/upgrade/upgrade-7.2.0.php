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
 * Upgrade to 7.2.0
 *
 * Contrato de sincronizacion de productos v2.1 (aditivo, module-side):
 * - Crea la cola de borrados `revi_deleted_products` (outbox del hook actionProductDelete).
 * - Registra el hook `actionProductDelete` en las tiendas seleccionadas para sync, de modo
 *   que las instalaciones ya desplegadas ganen la propagacion de borrados sin reinstalar.
 *
 * El payload v2.1 aditivo (upc/isbn/images[]/sync_contract) es solo codigo: no necesita
 * migracion de esquema. La galeria de imagenes se persiste en el receptor bajo su propio
 * flag; el modulo la envia siempre de forma tolerante.
 *
 * @param Revi $object
 * @return bool
 */
function upgrade_module_7_2_0($object)
{
    if (!class_exists('ReviUpgradeGuard') && defined('_PS_MODULE_DIR_')) {
        include_once _PS_MODULE_DIR_ . 'revi/classes/ReviUpgradeGuard.php';
    }

    return ReviUpgradeGuard::run('7.2.0', function () use ($object) {
        $ok = true;

        if (!class_exists('ReviDatabaseModel') && defined('_PS_MODULE_DIR_')) {
            include_once _PS_MODULE_DIR_ . 'revi/models/reviDatabaseModel.php';
        }

        if (class_exists('ReviDatabaseModel')) {
            $databaseModel = new ReviDatabaseModel();
            // Crea/repara todas las tablas del modulo, incluida revi_deleted_products.
            $ok = $databaseModel->checkAndCreateReviTables() && $ok;
        }

        $ok = reviRegisterProductDeleteHook_7_2_0($object) && $ok;

        return $ok;
    });
}

function reviRegisterProductDeleteHook_7_2_0($object)
{
    if (!Validate::isLoadedObject($object)) {
        return true;
    }

    $shopIds = reviGetSelectedShopIds_7_2_0();

    // registerHook es idempotente; sin tiendas concretas se registra en el contexto actual.
    if (empty($shopIds)) {
        return (bool) $object->registerHook('actionProductDelete');
    }

    return (bool) $object->registerHook('actionProductDelete', $shopIds);
}

function reviGetSelectedShopIds_7_2_0()
{
    $selectedShops = json_decode(Configuration::get('REVI_SELECTED_MULTISTORES', null, 0, 0), true);
    $shopIds = reviNormalizeShopIds_7_2_0($selectedShops);
    if (!empty($shopIds)) {
        return $shopIds;
    }

    if (class_exists('Shop')) {
        $shopIds = reviNormalizeShopIds_7_2_0(Shop::getShops(true, null, true));
        if (!empty($shopIds)) {
            return $shopIds;
        }
    }

    $defaultShopId = (int) Configuration::get('PS_SHOP_DEFAULT');
    return $defaultShopId > 0 ? array($defaultShopId) : array(1);
}

function reviNormalizeShopIds_7_2_0($shops)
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
