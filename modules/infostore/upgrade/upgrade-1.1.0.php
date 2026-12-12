<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 1.0.0 -> 1.1.0: el texto pasa a ser configurable.
 * Carga los valores que antes estaban fijos en la plantilla.
 */
function upgrade_module_1_1_0($module)
{
    return $module->installDefaults();
}
