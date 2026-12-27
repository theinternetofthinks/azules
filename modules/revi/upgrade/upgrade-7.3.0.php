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
 * Upgrade to 7.3.0
 *
 * Control del bloque de resenas de la ficha de producto (Support #7997):
 * - `REVI_DISPLAY_WIDGET_PRODUCT`: interruptor local nuevo. Se inicializa a 1 para que
 *   las instalaciones existentes no cambien de comportamiento al actualizar.
 * - `REVI_WIDGET_ENABLED_{tipo}`: espejo del interruptor del panel de Revi, que llega en el
 *   campo aditivo `enabled` de `connectedPlatformSettings`. Aqui no se inventa ningun valor:
 *   la ausencia de clave ya se interpreta como "habilitado", y el primer sync escribira el
 *   estado real.
 *
 * Sin cambios de esquema.
 *
 * @param Revi $object
 * @return bool
 */
function upgrade_module_7_3_0($object)
{
    if (!class_exists('ReviUpgradeGuard') && defined('_PS_MODULE_DIR_')) {
        include_once _PS_MODULE_DIR_ . 'revi/classes/ReviUpgradeGuard.php';
    }

    return ReviUpgradeGuard::run('7.3.0', function () {
        if (!class_exists('ReviGeneralModel') && defined('_PS_MODULE_DIR_')) {
            include_once _PS_MODULE_DIR_ . 'revi/models/reviGeneralModel.php';
        }

        // Solo se inicializa si no existe: nunca pisar una eleccion previa del merchant.
        $current = Configuration::get('REVI_DISPLAY_WIDGET_PRODUCT');
        if ($current !== false && $current !== null && $current !== '') {
            return true;
        }

        if (class_exists('ReviGeneralModel')) {
            return (bool) ReviGeneralModel::setConfig('REVI_DISPLAY_WIDGET_PRODUCT', 1);
        }

        return (bool) Configuration::updateValue('REVI_DISPLAY_WIDGET_PRODUCT', 1);
    });
}
