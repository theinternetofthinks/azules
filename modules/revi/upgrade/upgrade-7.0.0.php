<?php
/**
 * 2007-2024 PrestaShop
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 *
 *  @author    Revi.io <hola@revi.io>
 *  @copyright 2007-2024 Revi.io
 *  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Upgrade to 7.0.0
 *
 * This release centralizes hook management in a registry (ReviHookRegistry),
 * adds a theme-compatibility probe, introduces a dedicated entry in the
 * PrestaShop admin sidebar and refactors the whole configuration UI.
 *
 * Safe to re-run: both steps are idempotent.
 *
 * @param Revi $object
 * @return bool
 */
function upgrade_module_7_0_0($object)
{
    if (!class_exists('ReviUpgradeGuard') && defined('_PS_MODULE_DIR_')) {
        include_once _PS_MODULE_DIR_ . 'revi/classes/ReviUpgradeGuard.php';
    }

    return ReviUpgradeGuard::run('7.0.0', function () use ($object) {
        $success = true;

        // 1) Create the dedicated admin menu entry (hijo de IMPROVE) if missing.
        if (method_exists($object, 'installAdminTab')) {
            $success = $object->installAdminTab() && $success;
        }

        // 2) Make sure every REQUIRED hook is registered — the registry defines which.
        //    Optional/manual/opt-in hooks remain untouched so merchant choices are respected.
        if (method_exists($object, 'getHookRegistry')) {
            include_once _PS_MODULE_DIR_ . 'revi/classes/Hook/ReviHookDefinition.php';
            include_once _PS_MODULE_DIR_ . 'revi/classes/Hook/ReviHookRegistry.php';
            include_once _PS_MODULE_DIR_ . 'revi/classes/Hook/ReviHookInstaller.php';

            $registry = $object->getHookRegistry();
            $installer = new ReviHookInstaller($object, $registry);

            foreach ($registry->required() as $def) {
                if (!$object->isRegisteredInHook($def->id)) {
                    $success = $installer->toggle($def->id, true) && $success;
                }
            }
        }

        return $success;
    });
}
