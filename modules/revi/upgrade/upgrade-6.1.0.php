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
 * `revi_orders` y `revi_products` son el ledger de lo ya enviado a Revi. Vaciarlos hace que
 * `getPendingOrders()` (365 dias) vuelva a dar por pendiente todo el historico y la tienda
 * reenvie miles de pedidos. `checkAndCreateReviTables()` migra el esquema sin destruir nada.
 *
 * Nota: los DROP originales apuntaban a `revi_orders`/`revi_products` SIN `_DB_PREFIX_`, asi que
 * en la practica no acertaban a ninguna tabla salvo en instalaciones con prefijo vacio, donde si
 * borraban el ledger.
 *
 * @param Revi $object
 * @return bool
 */
function upgrade_module_6_1_0($object)
{
    if (!class_exists('ReviUpgradeGuard') && defined('_PS_MODULE_DIR_')) {
        include_once _PS_MODULE_DIR_ . 'revi/classes/ReviUpgradeGuard.php';
    }

    return ReviUpgradeGuard::run('6.1.0', function () {
        require_once dirname(__FILE__) . '/../models/reviDatabaseModel.php';

        $database = new ReviDatabaseModel();

        return $database->checkAndCreateReviTables();
    });
}
