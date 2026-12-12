{* PrestaShop 9 filtra el HTML de la pestaña Módulos (quita inputs, estilos y scripts).
   Por eso aquí solo va la configuración como texto: views/js/admin-videos.js la lee
   y construye el panel completo. *}
<div class="cpg-admin-config">CPG_CONFIG::{$cpg_config_json nofilter}::CPG_END</div>
<p class="cpg-admin-loading">Cargando el panel de vídeos… Si este mensaje no desaparece, borra la caché (Parámetros avanzados → Rendimiento) y recarga la página.</p>
