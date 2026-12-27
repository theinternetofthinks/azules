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
 * Upgrade to 7.0.2
 *
 * Adds shop-aware sync state for orders/products and migrates local sync tables
 * to InnoDB so batch mark operations can use transactions.
 *
 * @param Revi $object
 * @return bool
 */
function upgrade_module_7_0_2($object)
{
    if (!class_exists('ReviUpgradeGuard') && defined('_PS_MODULE_DIR_')) {
        include_once _PS_MODULE_DIR_ . 'revi/classes/ReviUpgradeGuard.php';
    }

    return ReviUpgradeGuard::run('7.0.2', function () {
        require_once dirname(__FILE__) . '/../models/reviDatabaseModel.php';

        $database = new ReviDatabaseModel();

        return $database->checkAndCreateReviTables();
    });
}
