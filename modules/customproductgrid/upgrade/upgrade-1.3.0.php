<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 1.3.0: soporte de vídeos en el grid (tabla, carpeta /img/cpg_videos, panel en la ficha de producto).
 */
function upgrade_module_1_3_0($module)
{
    return $module->installVideos();
}
