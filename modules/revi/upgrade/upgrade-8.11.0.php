<?php
/**
 * 2007-2026 Revi.io
 *
 * @license Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Upgrade to 8.11.0: supresion de clientes desde el modulo oficial de RGPD (psgdpr).
 *
 * Registra en todas las tiendas activas registerGDPRConsent, actionDeleteGDPRCustomer,
 * actionExportGDPRData y actionObjectCustomerDeleteBefore, como una instalacion limpia.
 * PrestaShop crea el hook si psgdpr aun no esta instalado. Sin cambios de esquema ni de
 * configuracion; Configurar repite el registro si este paso falla.
 *
 * @param Revi $module
 * @return bool
 */
function upgrade_module_8_11_0($module)
{
    require_once dirname(__DIR__) . '/classes/ReviUpgradeGuard.php';

    return ReviUpgradeGuard::run('8.11.0', function () use ($module) {
        if (!Validate::isLoadedObject($module)) {
            return true;
        }

        require_once dirname(__DIR__) . '/models/reviCategoryPathsModel.php';
        require_once dirname(__DIR__) . '/models/reviGdprModel.php';

        return ReviCategoryPathsModel::registerHooks($module, ReviGdprModel::hooks());
    });
}
