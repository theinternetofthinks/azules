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
 * Upgrade to 7.4.0 (ticket Support #8023)
 *
 * Esquema: columnas de diagnostico de fallos permanentes en revi_orders
 * (`fail_count`, `last_error`, `last_fail_at`) para la cuarentena de pedidos
 * que la API rechaza de forma determinista (status -2).
 *
 * Configuracion nueva del presupuesto de sincronizacion (solo se siembra si no
 * existe, para respetar ajustes de soporte):
 * - REVI_SYNC_REQUEST_BUDGET: peticiones max. por run (150 = margen del 25%
 *   sobre el limite global de 200/min del gateway).
 * - REVI_SYNC_MIN_REMAINING: umbral de X-RateLimit-Remaining por debajo del
 *   cual el run se aplaza antes de provocar un 429.
 * - REVI_ORDER_MAX_ATTEMPTS: rechazos permanentes tolerados por pedido antes
 *   de cuarentenarlo.
 *
 * @param Revi $object
 * @return bool
 */
function upgrade_module_7_4_0($object)
{
    if (!class_exists('ReviUpgradeGuard') && defined('_PS_MODULE_DIR_')) {
        include_once _PS_MODULE_DIR_ . 'revi/classes/ReviUpgradeGuard.php';
    }

    return ReviUpgradeGuard::run('7.4.0', function () use ($object) {
        if (!class_exists('reviDatabaseModel') && defined('_PS_MODULE_DIR_')) {
            include_once _PS_MODULE_DIR_ . 'revi/models/reviDatabaseModel.php';
        }

        $databaseModel = new reviDatabaseModel();
        if (!$databaseModel->checkAndCreateReviTables()) {
            return false;
        }

        $defaults = array(
            'REVI_SYNC_REQUEST_BUDGET' => 150,
            'REVI_SYNC_MIN_REMAINING' => 20,
            'REVI_ORDER_MAX_ATTEMPTS' => 3,
        );

        foreach ($defaults as $key => $value) {
            $current = Configuration::get($key);
            if ($current === false || $current === '' || $current === null) {
                Configuration::updateValue($key, (int) $value);
            }
        }

        return true;
    });
}
