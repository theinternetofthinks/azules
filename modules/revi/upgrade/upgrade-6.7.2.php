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

function reviRegisterHookIfNeeded($module, $hookName)
{
    if ($module->isRegisteredInHook($hookName)) {
        return true;
    }

    return $module->registerHook($hookName);
}

function reviEnsureConfigurationDefault($key, $value)
{
    $currentValue = Configuration::get($key);

    if ($currentValue !== false && $currentValue !== null && $currentValue !== '') {
        return true;
    }

    return Configuration::updateValue($key, $value);
}

function upgrade_module_6_7_2($object)
{
    if (!class_exists('ReviUpgradeGuard') && defined('_PS_MODULE_DIR_')) {
        include_once _PS_MODULE_DIR_ . 'revi/classes/ReviUpgradeGuard.php';
    }

    return ReviUpgradeGuard::run('6.7.2', function () use ($object) {
        $currentLocation = Configuration::get('REVI_PRODUCT_WIDGET_LOCATION');

        if ($currentLocation !== 'extra_content' && $currentLocation !== 'footer_product') {
            $currentLocation = 'extra_content';

            if ($object->isRegisteredInHook('displayFooterProduct') && !$object->isRegisteredInHook('displayProductExtraContent')) {
                $currentLocation = 'footer_product';
            }
        }

        $success = Configuration::updateValue('REVI_PRODUCT_WIDGET_LOCATION', $currentLocation);
        $success = reviEnsureConfigurationDefault('REVI_PRODUCT_METADATA', 0) && $success;
        $success = reviEnsureConfigurationDefault('REVI_ORGANIZATION_METADATA', 1) && $success;
        $success = reviRegisterHookIfNeeded($object, 'displayHeader') && $success;
        // Keep product widget hooks as an explicit merchant choice. The location
        // preference is migrated above, but visual hooks are no longer auto-registered.

        return $success;
    });
}
