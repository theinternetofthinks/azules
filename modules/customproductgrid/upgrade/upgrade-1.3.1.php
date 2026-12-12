<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 1.3.1: el panel de vídeos se carga desde un JS propio (PrestaShop 9 filtra el HTML de la pestaña Módulos).
 */
function upgrade_module_1_3_1($module)
{
    return $module->installVideos();
}
