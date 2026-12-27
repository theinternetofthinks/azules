<?php

/**
 * 2007-2024 PrestaShop
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * http://opensource.org/licenses/afl-3.0.php
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to license@prestashop.com so we can send you a copy immediately.
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade PrestaShop to newer
 * versions in the future. If you wish to customize PrestaShop for your
 * needs please refer to http://www.prestashop.com for more information.
 *
 *  @author    Revi.io <hola@revi.io>
 *  @copyright 2007-2024 Revi.io
 *  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *  International Registered Trademark & Property of PrestaShop SA
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 6.6.0 anadio la columna `status` a `revi_orders`.
 *
 * Originalmente esto se resolvia con un DROP de la tabla, pero `revi_orders` es el ledger de
 * pedidos ya enviados: al vaciarlo, `getPendingOrders()` (365 dias) vuelve a considerar pendiente
 * todo el historico y la tienda reenvia miles de pedidos. El propio 6.6.0 ya trajo la migracion
 * correcta y no destructiva (`addStatusColumnIfNotExists()`), que aplica `checkAndCreateReviTables()`.
 *
 * @param Revi $object
 * @return bool
 */
function upgrade_module_6_6_0($object)
{
    if (!class_exists('ReviUpgradeGuard') && defined('_PS_MODULE_DIR_')) {
        include_once _PS_MODULE_DIR_ . 'revi/classes/ReviUpgradeGuard.php';
    }

    return ReviUpgradeGuard::run('6.6.0', function () {
        require_once dirname(__FILE__) . '/../models/reviDatabaseModel.php';

        $database = new ReviDatabaseModel();

        return $database->checkAndCreateReviTables();
    });
}
