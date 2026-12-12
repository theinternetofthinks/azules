<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 1.0.2: registra el hook que carga la hoja de estilos en la home.
 */
function upgrade_module_1_0_2($module)
{
    return $module->registerHook('actionFrontControllerSetMedia');
}
