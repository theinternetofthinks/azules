<?php
/**
 * Familias de color
 * Agrupa los cientos de colores de proveedor ("312 Negro", "BK (black)", "Negro B2010"...)
 * en familias (Negro, Azul marino, Verde...) guardadas como una característica de producto,
 * para usarla como filtro en Búsqueda por facetas.
 *
 * Nunca modifica atributos, combinaciones, stock ni otras características:
 * solo escribe en la característica que crea el propio módulo.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/ClasificadorColor.php';

class FamiliasColor extends Module
{
    const CFG_CARACTERISTICA = 'FAMCOLOR_ID_FEATURE';
    const CFG_VALORES = 'FAMCOLOR_VALORES';       // {"negro": id_feature_value, ...}
    const CFG_GRUPOS = 'FAMCOLOR_GRUPOS';         // [id_attribute_group, ...]
    const CFG_ORIGENES = 'FAMCOLOR_ORIGENES';     // [id_feature, ...]
    const CFG_ACTIVO = 'FAMCOLOR_ACTIVO';         // 1 tras aplicar por primera vez
    const CFG_ULTIMA = 'FAMCOLOR_ULTIMA';
    const CFG_TOKEN = 'FAMCOLOR_TOKEN';
    const NOMBRE_CARACTERISTICA = 'Colores';

    /** Productos tocados en esta petición, se sincronizan una sola vez al final */
    private static $pendientes = [];
    private static $cierreRegistrado = false;

    public function __construct()
    {
        $this->name = 'familiascolor';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Marcos Sánchez';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = 'Familias de color';
        $this->description = 'Agrupa los colores de los proveedores en familias para filtrar el catálogo.';
        $this->confirmUninstall = 'Se borrará la característica "Colores" y tus correcciones. Exporta antes el CSV si quieres conservarlas. ¿Continuar?';
    }

    /* ---------------------------------------------------------------- */
    /* Instalación                                                       */
    /* ---------------------------------------------------------------- */

    public function install()
    {
        if (!parent::install()
            || !$this->registerHook('actionProductSave')
            || !$this->registerHook('actionObjectCombinationAddAfter')
            || !$this->registerHook('actionObjectCombinationDeleteAfter')
        ) {
            return false;
        }

        $ok = Db::getInstance()->execute(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'familiascolor_manual` (
                `clave` CHAR(32) NOT NULL,
                `nombre` VARCHAR(255) NOT NULL,
                `familias` VARCHAR(255) NOT NULL DEFAULT \'\',
                PRIMARY KEY (`clave`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4'
        );

        Configuration::updateValue(self::CFG_ACTIVO, 0);
        Configuration::updateValue(self::CFG_TOKEN, Tools::passwdGen(32));
        $this->guardarLista(self::CFG_GRUPOS, $this->detectarGrupos());
        $this->guardarLista(self::CFG_ORIGENES, $this->detectarCaracteristicas());

        return $ok && $this->asegurarCaracteristica();
    }

    public function uninstall()
    {
        $feature = new Feature((int) Configuration::get(self::CFG_CARACTERISTICA));
        if (Validate::isLoadedObject($feature)) {
            $feature->delete(); // borra también sus valores y su relación con los productos
        }
        Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'familiascolor_manual`');
        foreach ([self::CFG_CARACTERISTICA, self::CFG_VALORES, self::CFG_GRUPOS, self::CFG_ORIGENES,
            self::CFG_ACTIVO, self::CFG_ULTIMA, self::CFG_TOKEN] as $clave) {
            Configuration::deleteByName($clave);
        }

        return parent::uninstall();
    }

    /** Grupos de atributos cuyo nombre empieza por "Color" */
    private function detectarGrupos()
    {
        return array_column(Db::getInstance()->executeS(
            'SELECT DISTINCT id_attribute_group AS id FROM `' . _DB_PREFIX_ . 'attribute_group_lang`
             WHERE name LIKE \'color%\' OR public_name LIKE \'color%\''
        ) ?: [], 'id');
    }

    /** Características ya existentes llamadas "Color": sirven para productos sin atributo de color */
    private function detectarCaracteristicas()
    {
        return array_column(Db::getInstance()->executeS(
            'SELECT DISTINCT id_feature AS id FROM `' . _DB_PREFIX_ . 'feature_lang`
             WHERE name = \'color\' AND id_feature <> ' . (int) Configuration::get(self::CFG_CARACTERISTICA)
        ) ?: [], 'id');
    }

    /**
     * Crea la característica y sus valores si faltan (o si alguien los ha borrado).
     */
    private function asegurarCaracteristica()
    {
        $idFeature = (int) Configuration::get(self::CFG_CARACTERISTICA);
        $feature = new Feature($idFeature);

        if (!Validate::isLoadedObject($feature)) {
            $feature = new Feature();
            $feature->name = $this->enTodosLosIdiomas(self::NOMBRE_CARACTERISTICA);
            if (!$feature->add()) {
                return false;
            }
            $idFeature = (int) $feature->id;
            Configuration::updateValue(self::CFG_CARACTERISTICA, $idFeature);
            Configuration::updateValue(self::CFG_VALORES, '{}');
        }

        $valores = $this->leerLista(self::CFG_VALORES);
        $existentes = array_flip(array_column(Db::getInstance()->executeS(
            'SELECT id_feature_value AS id FROM `' . _DB_PREFIX_ . 'feature_value` WHERE id_feature = ' . $idFeature
        ) ?: [], 'id'));

        foreach (ClasificadorColor::FAMILIAS as $slug => $nombre) {
            if (isset($valores[$slug], $existentes[$valores[$slug]])) {
                continue;
            }
            $valor = new FeatureValue();
            $valor->id_feature = $idFeature;
            $valor->custom = 0;
            $valor->value = $this->enTodosLosIdiomas($nombre);
            if (!$valor->add()) {
                return false;
            }
            $valores[$slug] = (int) $valor->id;
        }

        return Configuration::updateValue(self::CFG_VALORES, json_encode($valores));
    }

    private function enTodosLosIdiomas($texto)
    {
        return array_fill_keys(Language::getIDs(false), $texto);
    }

    private function leerLista($clave)
    {
        return json_decode((string) Configuration::get($clave), true) ?: [];
    }

    private function guardarLista($clave, array $ids)
    {
        Configuration::updateValue($clave, json_encode(array_values(array_filter(array_map('intval', $ids)))));
    }

    /* ---------------------------------------------------------------- */
    /* Clasificación                                                     */
    /* ---------------------------------------------------------------- */

    private static function clave($nombre)
    {
        return md5(ClasificadorColor::normalizar($nombre));
    }

    /** @return array clave => ['negro', 'gris'] (vacío = "no clasificar" decidido a mano) */
    private function correcciones()
    {
        $lista = [];
        foreach (Db::getInstance()->executeS(
            'SELECT clave, familias FROM `' . _DB_PREFIX_ . 'familiascolor_manual`', true, false
        ) ?: [] as $fila) {
            $lista[$fila['clave']] = $fila['familias'] === '' ? [] : explode(',', $fila['familias']);
        }

        return $lista;
    }

    /**
     * Pares producto-color de los atributos y características elegidos.
     *
     * @return array[] ['id_product' => int, 'nombre' => string]
     */
    private function productosYColores(?array $idsProducto = null)
    {
        $grupos = $this->leerLista(self::CFG_GRUPOS);
        $origenes = $this->leerLista(self::CFG_ORIGENES);
        $idioma = (int) Configuration::get('PS_LANG_DEFAULT');
        $filtro = $idsProducto === null ? '' : ' AND %s.id_product IN (' . implode(',', array_map('intval', $idsProducto)) . ')';
        $filas = [];

        if ($grupos) {
            $filas = Db::getInstance()->executeS(
                'SELECT DISTINCT pa.id_product, al.name AS nombre
                 FROM `' . _DB_PREFIX_ . 'attribute` a
                 INNER JOIN `' . _DB_PREFIX_ . 'attribute_lang` al ON al.id_attribute = a.id_attribute AND al.id_lang = ' . $idioma . '
                 INNER JOIN `' . _DB_PREFIX_ . 'product_attribute_combination` pac ON pac.id_attribute = a.id_attribute
                 INNER JOIN `' . _DB_PREFIX_ . 'product_attribute` pa ON pa.id_product_attribute = pac.id_product_attribute
                 WHERE a.id_attribute_group IN (' . implode(',', array_map('intval', $grupos)) . ')' . sprintf($filtro, 'pa'),
                true, false
            ) ?: [];
        }

        if ($origenes) {
            $filas = array_merge($filas, Db::getInstance()->executeS(
                'SELECT DISTINCT fp.id_product, fvl.value AS nombre
                 FROM `' . _DB_PREFIX_ . 'feature_product` fp
                 INNER JOIN `' . _DB_PREFIX_ . 'feature_value_lang` fvl ON fvl.id_feature_value = fp.id_feature_value AND fvl.id_lang = ' . $idioma . '
                 WHERE fp.id_feature IN (' . implode(',', array_map('intval', $origenes)) . ')
                 AND fp.id_feature <> ' . (int) Configuration::get(self::CFG_CARACTERISTICA) . sprintf($filtro, 'fp'),
                true, false
            ) ?: []);
        }

        return $filas;
    }

    /**
     * Tabla para la pantalla y el CSV: un registro por nombre de color en uso.
     */
    public function tablaColores()
    {
        $correcciones = $this->correcciones();
        $tabla = [];

        foreach ($this->productosYColores() as $fila) {
            $clave = self::clave($fila['nombre']);
            if (!isset($tabla[$clave])) {
                $auto = ClasificadorColor::clasificar($fila['nombre']);
                $manual = isset($correcciones[$clave]);
                $familias = $manual ? $correcciones[$clave] : $auto['familias'];
                $tabla[$clave] = [
                    'clave' => $clave,
                    'nombre' => $fila['nombre'],
                    'familias' => $familias,
                    'auto' => $auto['familias'],
                    'estado' => $manual ? 'manual' : (!$familias ? 'sin' : ($auto['dudoso'] ? 'dudoso' : 'ok')),
                    'ids' => [],
                ];
            }
            $tabla[$clave]['ids'][(int) $fila['id_product']] = true;
        }

        foreach ($tabla as &$color) {
            $color['productos'] = count($color['ids']);
            unset($color['ids']);
        }
        unset($color);
        usort($tabla, function ($a, $b) {
            return $b['productos'] - $a['productos'] ?: strnatcasecmp($a['nombre'], $b['nombre']);
        });

        return $tabla;
    }

    /**
     * Deja la característica "Colores" igual que lo que dicen los colores de cada producto.
     * Solo escribe las diferencias, así que repetirlo no cuesta nada.
     *
     * @param int[]|null $idsProducto null = todo el catálogo
     *
     * @return array{anadidas:int, quitadas:int, productos:int}
     */
    public function sincronizar(?array $idsProducto = null)
    {
        if ($idsProducto === []) {
            return ['anadidas' => 0, 'quitadas' => 0, 'productos' => 0];
        }
        if (!$this->asegurarCaracteristica()) {
            throw new PrestaShopException('No se ha podido crear la característica de colores.');
        }

        $db = Db::getInstance();
        $idFeature = (int) Configuration::get(self::CFG_CARACTERISTICA);
        $valores = $this->leerLista(self::CFG_VALORES);
        $correcciones = $this->correcciones();
        $cache = [];
        $quiero = [];

        foreach ($this->productosYColores($idsProducto) as $fila) {
            $nombre = $fila['nombre'];
            if (!isset($cache[$nombre])) {
                $clave = self::clave($nombre);
                $cache[$nombre] = isset($correcciones[$clave]) ? $correcciones[$clave] : ClasificadorColor::clasificar($nombre)['familias'];
            }
            foreach ($cache[$nombre] as $slug) {
                if (isset($valores[$slug])) {
                    $quiero[(int) $fila['id_product'] . '-' . (int) $valores[$slug]] = true;
                }
            }
        }

        $tengo = [];
        foreach ($db->executeS(
            'SELECT id_product, id_feature_value FROM `' . _DB_PREFIX_ . 'feature_product` WHERE id_feature = ' . $idFeature
            . ($idsProducto === null ? '' : ' AND id_product IN (' . implode(',', array_map('intval', $idsProducto)) . ')'),
            true, false
        ) ?: [] as $fila) {
            $tengo[(int) $fila['id_product'] . '-' . (int) $fila['id_feature_value']] = true;
        }

        $anadir = array_keys(array_diff_key($quiero, $tengo));
        $quitar = array_keys(array_diff_key($tengo, $quiero));

        if ($anadir || $quitar) {
            $db->execute('START TRANSACTION');
            try {
                foreach (array_chunk($quitar, 500) as $lote) {
                    $pares = array_map(function ($par) {
                        return '(' . str_replace('-', ',', $par) . ')';
                    }, $lote);
                    $this->ejecutar('DELETE FROM `' . _DB_PREFIX_ . 'feature_product`
                        WHERE id_feature = ' . $idFeature . ' AND (id_product, id_feature_value) IN (' . implode(',', $pares) . ')');
                }
                foreach (array_chunk($anadir, 500) as $lote) {
                    $pares = array_map(function ($par) use ($idFeature) {
                        return '(' . $idFeature . ',' . str_replace('-', ',', $par) . ')';
                    }, $lote);
                    $this->ejecutar('INSERT IGNORE INTO `' . _DB_PREFIX_ . 'feature_product`
                        (id_feature, id_product, id_feature_value) VALUES ' . implode(',', $pares));
                }
                $db->execute('COMMIT');
            } catch (\Throwable $e) {
                $db->execute('ROLLBACK');
                throw $e;
            }
            $this->vaciarCacheFacetas();
        }

        if ($idsProducto === null) {
            Configuration::updateValue(self::CFG_ULTIMA, date('Y-m-d H:i:s'));
        }

        return [
            'anadidas' => count($anadir),
            'quitadas' => count($quitar),
            'productos' => count(array_unique(array_map('intval', array_keys($quiero)))),
        ];
    }

    private function ejecutar($sql)
    {
        if (!Db::getInstance()->execute($sql)) {
            throw new PrestaShopDatabaseException(Db::getInstance()->getMsgError());
        }
    }

    private function vaciarCacheFacetas()
    {
        $facetas = Module::getInstanceByName('ps_facetedsearch');
        if ($facetas && method_exists($facetas, 'invalidateLayeredFilterBlockCache')) {
            $facetas->invalidateLayeredFilterBlockCache();
        }
    }

    /* ---------------------------------------------------------------- */
    /* Actualización automática al guardar productos                     */
    /* ---------------------------------------------------------------- */

    public function hookActionProductSave($params)
    {
        $this->apuntar(isset($params['id_product']) ? $params['id_product'] : 0);
    }

    public function hookActionObjectCombinationAddAfter($params)
    {
        $this->apuntar(isset($params['object']->id_product) ? $params['object']->id_product : 0);
    }

    public function hookActionObjectCombinationDeleteAfter($params)
    {
        $this->hookActionObjectCombinationAddAfter($params);
    }

    /**
     * Se hace al terminar la petición porque los colores se asignan
     * después de crear la combinación.
     */
    private function apuntar($idProducto)
    {
        if (!(int) $idProducto || !Configuration::get(self::CFG_ACTIVO)) {
            return;
        }
        self::$pendientes[(int) $idProducto] = (int) $idProducto;

        if (!self::$cierreRegistrado) {
            self::$cierreRegistrado = true;
            register_shutdown_function(function () {
                try {
                    foreach (array_chunk(self::$pendientes, 500) as $ids) {
                        $this->sincronizar($ids);
                    }
                } catch (\Throwable $e) {
                    // Guardar un producto no debe fallar nunca por este módulo
                    PrestaShopLogger::addLog('[familiascolor] ' . $e->getMessage(), 2, null, 'Module', (int) $this->id);
                }
            });
        }
    }

    /* ---------------------------------------------------------------- */
    /* Pantalla de configuración                                         */
    /* ---------------------------------------------------------------- */

    public function getContent()
    {
        $aviso = '';

        try {
            if (Tools::isSubmit('famcolorExportar')) {
                $this->exportarCsv();
            } elseif (Tools::isSubmit('famcolorGuardar') || Tools::isSubmit('famcolorAplicar')) {
                $cambios = json_decode((string) Tools::getValue('famcolor_cambios'), true);
                $n = $this->guardarCorrecciones(is_array($cambios) ? $cambios : []);
                if ($n) {
                    $aviso .= $this->displayConfirmation($n === 1 ? '1 corrección guardada.' : $n . ' correcciones guardadas.');
                }
                if (Tools::isSubmit('famcolorAplicar')) {
                    $r = $this->sincronizar();
                    Configuration::updateValue(self::CFG_ACTIVO, 1);
                    $aviso .= $this->displayConfirmation(sprintf(
                        'Familias aplicadas a %d productos (%d asignaciones nuevas, %d retiradas).',
                        $r['productos'], $r['anadidas'], $r['quitadas']
                    ));
                } elseif (!$n) {
                    $aviso .= $this->displayWarning('No había cambios que guardar.');
                }
            } elseif (Tools::isSubmit('famcolorOrigenes')) {
                $this->guardarLista(self::CFG_GRUPOS, (array) Tools::getValue('famcolor_grupos', []));
                $this->guardarLista(self::CFG_ORIGENES, (array) Tools::getValue('famcolor_caracteristicas', []));
                $aviso .= $this->displayConfirmation('Orígenes guardados. Pulsa «Guardar y aplicar» para actualizar los productos.');
            } elseif (Tools::isSubmit('famcolorImportar')) {
                $aviso .= $this->importarCsv();
            }
        } catch (\Throwable $e) {
            $aviso .= $this->displayError('No se ha podido completar: ' . Tools::htmlentitiesUTF8($e->getMessage()));
        }

        $idioma = (int) $this->context->language->id;
        $idFeature = (int) Configuration::get(self::CFG_CARACTERISTICA);
        $colores = $this->tablaColores();
        $resumen = array_count_values(array_column($colores, 'estado'));

        $this->context->smarty->assign([
            'famcolor_url' => $this->urlConfiguracion(),
            'famcolor_activo' => (bool) Configuration::get(self::CFG_ACTIVO),
            'famcolor_ultima' => Configuration::get(self::CFG_ULTIMA),
            'famcolor_total' => count($colores),
            'famcolor_resumen' => $resumen + ['ok' => 0, 'dudoso' => 0, 'sin' => 0, 'manual' => 0],
            // Los nombres vienen de la base de datos: se escapan para ir dentro de <script>
            'famcolor_json' => json_encode(
                ['colores' => $colores, 'familias' => ClasificadorColor::FAMILIAS],
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
            ),
            'famcolor_conteo' => $this->productosPorFamilia($idFeature),
            'famcolor_grupos' => Db::getInstance()->executeS(
                'SELECT id_attribute_group AS id, name FROM `' . _DB_PREFIX_ . 'attribute_group_lang` WHERE id_lang = ' . $idioma . ' ORDER BY name'
            ) ?: [],
            'famcolor_grupos_sel' => $this->leerLista(self::CFG_GRUPOS),
            'famcolor_caracteristicas' => Db::getInstance()->executeS(
                'SELECT id_feature AS id, name FROM `' . _DB_PREFIX_ . 'feature_lang` WHERE id_lang = ' . $idioma . ' AND id_feature <> ' . $idFeature . ' ORDER BY name'
            ) ?: [],
            'famcolor_caracteristicas_sel' => $this->leerLista(self::CFG_ORIGENES),
            'famcolor_cron' => $this->context->link->getModuleLink($this->name, 'cron', ['token' => Configuration::get(self::CFG_TOKEN)]),
            'famcolor_js' => $this->_path . 'views/js/admin.js?v=' . $this->version,
            'famcolor_css' => $this->_path . 'views/css/admin.css?v=' . $this->version,
        ]);

        return $aviso . $this->display(__FILE__, 'views/templates/admin/configurar.tpl');
    }

    private function urlConfiguracion()
    {
        return $this->context->link->getAdminLink('AdminModules', true, [], ['configure' => $this->name]);
    }

    private function productosPorFamilia($idFeature)
    {
        return Db::getInstance()->executeS(
            'SELECT fvl.value AS nombre, COUNT(DISTINCT fp.id_product) AS productos
             FROM `' . _DB_PREFIX_ . 'feature_value` fv
             INNER JOIN `' . _DB_PREFIX_ . 'feature_value_lang` fvl ON fvl.id_feature_value = fv.id_feature_value AND fvl.id_lang = ' . (int) $this->context->language->id . '
             INNER JOIN `' . _DB_PREFIX_ . 'feature_product` fp ON fp.id_feature_value = fv.id_feature_value
             WHERE fv.id_feature = ' . (int) $idFeature . '
             GROUP BY fv.id_feature_value, fvl.value ORDER BY productos DESC', true, false
        ) ?: [];
    }

    /**
     * @param array $cambios [['nombre' => 'Convoy', 'familias' => ['gris']], ...]
     */
    private function guardarCorrecciones(array $cambios)
    {
        $guardadas = 0;
        foreach ($cambios as $cambio) {
            if (!isset($cambio['nombre'], $cambio['familias']) || !is_array($cambio['familias']) || trim($cambio['nombre']) === '') {
                continue;
            }
            $familias = array_values(array_intersect(array_keys(ClasificadorColor::FAMILIAS), $cambio['familias']));
            $clave = self::clave($cambio['nombre']);

            if ($familias === ClasificadorColor::clasificar($cambio['nombre'])['familias'] && empty($cambio['confirmado'])) {
                // Igual que la automática: no hace falta guardar una excepción
                $sql = 'DELETE FROM `' . _DB_PREFIX_ . 'familiascolor_manual` WHERE clave = \'' . pSQL($clave) . '\'';
            } else {
                $sql = 'REPLACE INTO `' . _DB_PREFIX_ . 'familiascolor_manual` (clave, nombre, familias) VALUES (
                    \'' . pSQL($clave) . '\', \'' . pSQL(Tools::substr($cambio['nombre'], 0, 255)) . '\', \'' . pSQL(implode(',', $familias)) . '\')';
            }
            $this->ejecutar($sql);
            ++$guardadas;
        }

        return $guardadas;
    }

    /* ---------------------------------------------------------------- */
    /* CSV: para revisar en Excel o llevar las correcciones a otra tienda */
    /* ---------------------------------------------------------------- */

    private function exportarCsv()
    {
        $estados = ['ok' => '', 'dudoso' => 'revisar', 'sin' => 'sin familia', 'manual' => 'manual'];

        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="colores-y-familias.csv"');
        $f = fopen('php://output', 'w');
        fwrite($f, "\xEF\xBB\xBF");
        fputcsv($f, ['Color', 'Productos', 'Familias', 'Estado'], ';', '"', '');
        foreach ($this->tablaColores() as $c) {
            $nombres = array_map(function ($slug) {
                return ClasificadorColor::FAMILIAS[$slug];
            }, $c['familias']);
            fputcsv($f, [$c['nombre'], $c['productos'], implode(', ', $nombres), $estados[$c['estado']]], ';', '"', '');
        }
        fclose($f);
        exit;
    }

    private function importarCsv()
    {
        if (empty($_FILES['famcolor_csv']['tmp_name']) || !is_uploaded_file($_FILES['famcolor_csv']['tmp_name'])) {
            return $this->displayError('Elige un archivo CSV.');
        }

        $texto = Tools::file_get_contents($_FILES['famcolor_csv']['tmp_name']);
        if (!mb_check_encoding($texto, 'UTF-8')) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'Windows-1252'); // CSV guardado desde Excel
        }
        $texto = preg_replace('/^\xEF\xBB\xBF/', '', $texto);
        $f = fopen('php://temp', 'r+');
        fwrite($f, $texto);
        rewind($f);

        $porNombre = [];
        foreach (ClasificadorColor::FAMILIAS as $slug => $nombre) {
            $porNombre[ClasificadorColor::normalizar($nombre)] = $slug;
        }

        $cabecera = fgetcsv($f, 0, ';', '"', '');
        if (!$cabecera || ClasificadorColor::normalizar($cabecera[0]) !== 'color' || count($cabecera) < 3) {
            return $this->displayError('El archivo no tiene el formato esperado. Exporta primero el CSV y edita ese mismo archivo (separado por punto y coma).');
        }

        $cambios = [];
        $desconocidas = [];
        while (($fila = fgetcsv($f, 0, ';', '"', '')) !== false) {
            if (count($fila) < 3 || trim($fila[0]) === '') {
                continue;
            }
            $familias = [];
            $error = false;
            foreach (array_filter(array_map('trim', explode(',', $fila[2]))) as $nombre) {
                $n = ClasificadorColor::normalizar($nombre);
                if (isset($porNombre[$n])) {
                    $familias[] = $porNombre[$n];
                } else {
                    $desconocidas[$nombre] = true;
                    $error = true;
                }
            }
            // Una fila con una familia mal escrita se salta entera: no se pierde lo que ya había
            if (!$error) {
                $cambios[] = [
                    'nombre' => $fila[0],
                    'familias' => $familias,
                    'confirmado' => isset($fila[3]) && ClasificadorColor::normalizar($fila[3]) === 'manual',
                ];
            }
        }

        $this->guardarCorrecciones($cambios);
        $html = $this->displayConfirmation(count($cambios) . ' colores leídos del CSV. Pulsa «Guardar y aplicar» para actualizar los productos.');
        if ($desconocidas) {
            $html .= $this->displayWarning('Se han saltado las filas con estas familias, que no existen: ' . Tools::htmlentitiesUTF8(implode(', ', array_keys($desconocidas))));
        }

        return $html;
    }
}
