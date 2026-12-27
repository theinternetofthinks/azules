<?php
/**
 * Upgrade 1.1.0: registra los hooks nuevos (login y registro) en instalaciones existentes.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_1_0($module)
{
    return $module->registerAzulesHooks();
}
