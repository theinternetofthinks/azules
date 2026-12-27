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
 * Upgrade to 7.3.1
 *
 * Limpieza de configuracion (PS-ARQ-012): `REVI_SYNC_RATE_LIMIT_AT` se escribia en
 * cada arranque de sincronizacion manual pero nunca se leia (la logica usa
 * `REVI_SYNC_RUN_STARTED_AT`). Se elimina la clave huerfana de la BD.
 *
 * Sin cambios de esquema.
 *
 * @param Revi $object
 * @return bool
 */
function upgrade_module_7_3_1($object)
{
    if (!class_exists('ReviUpgradeGuard') && defined('_PS_MODULE_DIR_')) {
        include_once _PS_MODULE_DIR_ . 'revi/classes/ReviUpgradeGuard.php';
    }

    return ReviUpgradeGuard::run('7.3.1', function () {
        Configuration::deleteByName('REVI_SYNC_RATE_LIMIT_AT');

        return true;
    });
}
