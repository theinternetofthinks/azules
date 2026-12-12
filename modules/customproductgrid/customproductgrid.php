<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

class CustomProductGrid extends Module
{
    /** Carpeta (dentro de /img) donde se guardan los vídeos subidos */
    const VIDEO_DIR = 'cpg_videos';

    /** Controlador (oculto) del back office que recibe las subidas por AJAX */
    const ADMIN_CONTROLLER = 'AdminCustomProductGridVideos';

    public function __construct()
    {
        $this->name = 'customproductgrid';
        $this->tab = 'front_office_features';
        $this->version = '1.3.3';
        $this->author = 'ME';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = $this->l('Grid de Imágenes de Producto (Universal)');
        $this->description = $this->l('Muestra las imágenes y vídeos del producto en un grid vertical continuo y los cambia según la combinación (color) seleccionada. Compatible con Elementor y TPL.');
    }

    public function install()
    {
        // Registramos ambos ganchos para soporte híbrido (Código directo y Elementor)
        return parent::install()
            && $this->registerHook('displayCustomProductGrid')
            && $this->registerHook('displayProductLeftColumn')
            && $this->installVideos();
    }

    /**
     * Todo lo necesario para los vídeos. Se usa al instalar y al actualizar a 1.3.0.
     */
    public function installVideos()
    {
        $sql = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'cpg_video` (
            `id_cpg_video` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_product` INT UNSIGNED NOT NULL,
            `file` VARCHAR(255) NOT NULL,
            `poster` VARCHAR(255) NULL DEFAULT NULL,
            `position` INT UNSIGNED NOT NULL DEFAULT 2,
            `attributes` TEXT NULL,
            `fit` VARCHAR(10) NOT NULL DEFAULT "cover",
            `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
            `date_add` DATETIME NOT NULL,
            PRIMARY KEY (`id_cpg_video`),
            KEY `id_product` (`id_product`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;';

        if (!Db::getInstance()->execute($sql)) {
            return false;
        }

        $dir = $this->getVideoDir();
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return false;
        }
        if (!file_exists($dir . 'index.php')) {
            @copy(dirname(__FILE__) . '/index.php', $dir . 'index.php');
        }

        return $this->installAdminTab()
            && $this->registerHook('displayAdminProductsExtra')
            && $this->registerHook('actionProductDelete')
            && $this->registerHook('actionAdminControllerSetMedia');
    }

    protected function installAdminTab()
    {
        if ((int) Tab::getIdFromClassName(self::ADMIN_CONTROLLER)) {
            return true;
        }

        $tab = new Tab();
        $tab->active = 1;
        $tab->class_name = self::ADMIN_CONTROLLER;
        $tab->module = $this->name;
        $tab->id_parent = -1; // Oculto: solo se usa para las peticiones AJAX
        $tab->name = [];
        foreach (Language::getLanguages(false) as $lang) {
            $tab->name[(int) $lang['id_lang']] = 'Grid de producto - Vídeos';
        }

        return (bool) $tab->add();
    }

    public function uninstall()
    {
        $id_tab = (int) Tab::getIdFromClassName(self::ADMIN_CONTROLLER);
        if ($id_tab) {
            $tab = new Tab($id_tab);
            $tab->delete();
        }

        // La tabla y los archivos de vídeo se conservan a propósito:
        // así un "Restablecer" o una reinstalación no borra los vídeos asignados.
        return parent::uninstall();
    }

    /**
     * OPCIÓN 1: Para usar SIN Elementor (Directo en tu product.tpl)
     */
    public function hookDisplayCustomProductGrid($params)
    {
        return $this->renderProductGrid();
    }

    /**
     * OPCIÓN 2: Para usar CON Elementor (Widget de Hook)
     */
    public function hookDisplayProductLeftColumn($params)
    {
        return $this->renderProductGrid();
    }

    /**
     * Panel de vídeos en la ficha del producto del back office (pestaña "Módulos").
     */
    public function hookDisplayAdminProductsExtra($params)
    {
        $id_product = isset($params['id_product']) ? (int) $params['id_product'] : (int) Tools::getValue('id_product');

        // PrestaShop 9 filtra el HTML de esta pestaña, así que la configuración se imprime
        // como texto y views/js/admin-videos.js construye el panel a partir de ella.
        $config = [
            'id_product' => $id_product,
            'ajax_url' => $this->context->link->getAdminLink(self::ADMIN_CONTROLLER, true),
            'videos' => $id_product ? $this->getVideosForAdmin($id_product) : [],
            'groups' => $id_product ? $this->getProductAttributeGroups($id_product) : [],
            'upload_max' => ini_get('upload_max_filesize'),
            'post_max' => ini_get('post_max_size'),
            'video_path' => _PS_IMG_ . self::VIDEO_DIR . '/',
        ];

        $this->context->smarty->assign([
            'cpg_config_json' => json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES),
        ]);

        return $this->display(__FILE__, 'views/templates/admin/product-videos.tpl');
    }

    /**
     * Carga el JS y el CSS del panel de vídeos en la ficha de producto del back office.
     */
    public function hookActionAdminControllerSetMedia($params)
    {
        $controller = $this->context->controller;
        $name = isset($controller->controller_name) ? $controller->controller_name : '';
        $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';

        if ($name !== 'AdminProducts' && strpos($uri, '/sell/catalog/products') === false) {
            return;
        }

        $controller->addCSS($this->_path . 'views/css/admin-videos.css');
        $controller->addJS($this->_path . 'views/js/admin-videos.js');
    }

    /**
     * Al borrar un producto, se borran también sus vídeos.
     */
    public function hookActionProductDelete($params)
    {
        $id_product = isset($params['id_product']) ? (int) $params['id_product'] : 0;
        if (!$id_product && isset($params['product']) && is_object($params['product'])) {
            $id_product = (int) $params['product']->id;
        }
        if (!$id_product) {
            return;
        }
        foreach ($this->getVideoRows($id_product, false) as $row) {
            $this->deleteVideo((int) $row['id_cpg_video']);
        }
    }

    /**
     * Lógica centralizada del Grid de Imágenes
     */
    protected function renderProductGrid()
    {
        $id_product = (int) Tools::getValue('id_product');
        if (!$id_product) {
            return '';
        }

        $id_lang = (int) $this->context->language->id;
        $product = new Product($id_product, false, $id_lang);

        if (!Validate::isLoadedObject($product)) {
            return '';
        }

        $link_rewrite = is_array($product->link_rewrite) ? $product->link_rewrite[$id_lang] : $product->link_rewrite;
        $product_name = is_array($product->name) ? $product->name[$id_lang] : $product->name;

        // 1) Todas las imágenes del producto, en el orden (posición) del back office
        $all_images = [];
        foreach ((array) $product->getImages($id_lang) as $image) {
            $all_images[] = [
                'id' => (int) $image['id_image'],
                'url' => $this->context->link->getImageLink($link_rewrite, $image['id_image'], 'large_default'),
            ];
        }

        // 2) Combinaciones: atributos de cada una (grupo => atributo) e imágenes asociadas
        $combinations = [];
        $attribute_groups = []; // id_attribute => id_attribute_group
        foreach ((array) $product->getAttributeCombinations($id_lang) as $row) {
            $ipa = (int) $row['id_product_attribute'];
            if (!isset($combinations[$ipa])) {
                $combinations[$ipa] = ['attributes' => [], 'images' => []];
            }
            $combinations[$ipa]['attributes'][(int) $row['id_attribute_group']] = (int) $row['id_attribute'];
            $attribute_groups[(int) $row['id_attribute']] = (int) $row['id_attribute_group'];
        }

        // 3) Vídeos activos del producto
        $videos = $this->getVideosForFront($id_product, $attribute_groups);

        if (empty($all_images) && empty($videos)) {
            $this->context->smarty->assign(['custom_grid_images' => []]);

            return $this->display(__FILE__, 'views/templates/hook/product-grid.tpl');
        }

        $combination_images = $product->getCombinationImages($id_lang);
        if (is_array($combination_images)) {
            foreach ($combination_images as $ipa => $rows) {
                if (!isset($combinations[$ipa])) {
                    continue;
                }
                foreach ($rows as $row) {
                    $combinations[$ipa]['images'][] = (int) $row['id_image'];
                }
            }
        }

        // 4) Combinación actual:
        //    a) la de los atributos enviados (recarga AJAX al cambiar color/talla)
        //    b) la de la URL
        //    c) la combinación por defecto
        $current_ipa = 0;
        $groups = Tools::getValue('group');
        if (is_array($groups) && !empty($groups)) {
            $current_ipa = (int) Product::getIdProductAttributeByIdAttributes(
                $id_product,
                array_map('intval', array_values($groups)),
                true
            );
        }
        if (!$current_ipa || !isset($combinations[$current_ipa])) {
            $current_ipa = (int) Tools::getValue('id_product_attribute');
        }
        if (!$current_ipa || !isset($combinations[$current_ipa])) {
            $current_ipa = (int) Product::getDefaultAttribute($id_product);
        }

        $current_ids = isset($combinations[$current_ipa]) ? $combinations[$current_ipa]['images'] : [];
        $current_attrs = isset($combinations[$current_ipa]) ? $combinations[$current_ipa]['attributes'] : [];
        $initial_media = $this->buildMedia($this->filterImages($all_images, $current_ids), $videos, $current_attrs);

        $grid_data = [
            'current' => $current_ipa,
            'images' => $all_images,
            'videos' => $videos,
            'combinations' => (object) $combinations,
        ];

        $this->context->smarty->assign([
            'custom_grid_images' => $initial_media,
            'custom_grid_count' => count($initial_media),
            'custom_grid_ratio' => $this->getImageRatio(),
            'custom_grid_data' => json_encode($grid_data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES),
            'product_name' => $product_name,
        ]);

        return $this->display(__FILE__, 'views/templates/hook/product-grid.tpl');
    }

    /**
     * Devuelve las imágenes de la combinación (en el orden del producto).
     * Si la combinación no tiene imágenes asociadas, devuelve todas (comportamiento nativo de PrestaShop).
     */
    protected function filterImages(array $all_images, array $ids)
    {
        if (empty($ids)) {
            return $all_images;
        }

        $filtered = array_values(array_filter($all_images, function ($image) use ($ids) {
            return in_array($image['id'], $ids, true);
        }));

        return $filtered ?: $all_images;
    }

    /**
     * Mezcla imágenes y vídeos: cada vídeo se inserta en su posición (1 = primero).
     * Misma lógica que mediaFor() en el JavaScript del grid.
     */
    protected function buildMedia(array $images, array $videos, array $combination_attrs)
    {
        $list = [];
        foreach ($images as $image) {
            $list[] = ['type' => 'image', 'key' => (string) $image['id'], 'url' => $image['url']];
        }

        foreach ($videos as $video) {
            if (!$this->videoMatches($video, $combination_attrs)) {
                continue;
            }
            $index = max(0, min(count($list), (int) $video['position'] - 1));
            array_splice($list, $index, 0, [[
                'type' => 'video',
                'key' => 'v' . $video['id'],
                'url' => $video['url'],
                'poster' => $video['poster'],
                'fit' => $video['fit'],
            ]]);
        }

        return $list;
    }

    /**
     * Un vídeo sin atributos se muestra siempre. Con atributos, la combinación debe
     * tener en cada grupo marcado (Color, Talla...) uno de los valores marcados.
     */
    protected function videoMatches(array $video, array $combination_attrs)
    {
        foreach ((array) $video['groups'] as $id_group => $ids) {
            if (!isset($combination_attrs[$id_group]) || !in_array((int) $combination_attrs[$id_group], $ids, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Proporción de la imagen large_default, para que los vídeos encajen con las fotos.
     */
    protected function getImageRatio()
    {
        $type = ImageType::getByNameNType('large_default', 'products');
        if (is_array($type) && !empty($type['width']) && !empty($type['height'])) {
            return (int) $type['width'] . ' / ' . (int) $type['height'];
        }

        return '1 / 1';
    }

    /* ======================= Vídeos: datos ======================= */

    public function getVideoDir()
    {
        return _PS_IMG_DIR_ . self::VIDEO_DIR . '/';
    }

    public function getVideoUrl($file)
    {
        if (!$file) {
            return '';
        }

        return $this->context->link->getMediaLink(_PS_IMG_ . self::VIDEO_DIR . '/' . $file);
    }

    public function getVideoRows($id_product, $only_active = true)
    {
        try {
            $rows = Db::getInstance()->executeS(
                'SELECT * FROM `' . _DB_PREFIX_ . 'cpg_video`
                WHERE `id_product` = ' . (int) $id_product . ($only_active ? ' AND `active` = 1' : '') . '
                ORDER BY `position` ASC, `id_cpg_video` ASC'
            );
        } catch (Exception $e) {
            return []; // Tabla aún no creada (módulo sin actualizar)
        }

        return is_array($rows) ? $rows : [];
    }

    public static function parseAttributes($value)
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $value)));

        return array_values(array_unique($ids));
    }

    protected function getVideosForFront($id_product, array $attribute_groups)
    {
        $videos = [];
        foreach ($this->getVideoRows($id_product, true) as $row) {
            $groups = [];
            $attrs = self::parseAttributes($row['attributes']);
            foreach ($attrs as $id_attribute) {
                if (isset($attribute_groups[$id_attribute])) {
                    $groups[$attribute_groups[$id_attribute]][] = $id_attribute;
                }
            }
            // Tenía atributos asignados pero ya no existe ninguna combinación con ellos: no se muestra
            if ($attrs && !$groups) {
                continue;
            }

            $videos[] = [
                'id' => (int) $row['id_cpg_video'],
                'url' => $this->getVideoUrl($row['file']),
                'poster' => $this->getVideoUrl($row['poster']),
                'position' => max(1, (int) $row['position']),
                'fit' => $row['fit'] === 'contain' ? 'contain' : 'cover',
                'groups' => (object) $groups,
            ];
        }

        return $videos;
    }

    public function getVideosForAdmin($id_product)
    {
        $videos = [];
        foreach ($this->getVideoRows($id_product, false) as $row) {
            $videos[] = [
                'id' => (int) $row['id_cpg_video'],
                'file' => $row['file'],
                'url' => $this->getVideoUrl($row['file']),
                'poster' => $this->getVideoUrl($row['poster']),
                'position' => (int) $row['position'],
                'fit' => $row['fit'] === 'contain' ? 'contain' : 'cover',
                'active' => (bool) $row['active'],
                'attributes' => self::parseAttributes($row['attributes']),
                'size' => is_file($this->getVideoDir() . $row['file']) ? (int) filesize($this->getVideoDir() . $row['file']) : 0,
            ];
        }

        return $videos;
    }

    /**
     * Grupos de atributos (Color, Talla...) y valores que usa el producto, para el back office.
     */
    public function getProductAttributeGroups($id_product)
    {
        $id_lang = (int) $this->context->language->id;
        $product = new Product((int) $id_product, false, $id_lang);
        if (!Validate::isLoadedObject($product)) {
            return [];
        }

        $groups = [];
        foreach ((array) $product->getAttributesGroups($id_lang) as $row) {
            $gid = (int) $row['id_attribute_group'];
            if (!isset($groups[$gid])) {
                $groups[$gid] = [
                    'id' => $gid,
                    'name' => isset($row['public_group_name']) && $row['public_group_name'] !== '' ? $row['public_group_name'] : $row['group_name'],
                    'is_color' => !empty($row['is_color_group']),
                    'attributes' => [],
                ];
            }
            $aid = (int) $row['id_attribute'];
            $groups[$gid]['attributes'][$aid] = ['id' => $aid, 'name' => $row['attribute_name']];
        }

        // Los grupos de color primero
        usort($groups, function ($a, $b) {
            return (int) $b['is_color'] - (int) $a['is_color'];
        });

        foreach ($groups as &$group) {
            $group['attributes'] = array_values($group['attributes']);
        }

        return $groups;
    }

    public function addVideo($id_product, $file, $poster, $position, array $attributes, $fit)
    {
        $ok = Db::getInstance()->insert('cpg_video', [
            'id_product' => (int) $id_product,
            'file' => pSQL($file),
            'poster' => $poster ? pSQL($poster) : null,
            'position' => max(1, (int) $position),
            'attributes' => pSQL(implode(',', array_map('intval', $attributes))),
            'fit' => $fit === 'contain' ? 'contain' : 'cover',
            'active' => 1,
            'date_add' => date('Y-m-d H:i:s'),
        ], true);

        return $ok ? (int) Db::getInstance()->Insert_ID() : 0;
    }

    public function updateVideo($id_video, $position, array $attributes, $fit, $active)
    {
        return Db::getInstance()->update('cpg_video', [
            'position' => max(1, (int) $position),
            'attributes' => pSQL(implode(',', array_map('intval', $attributes))),
            'fit' => $fit === 'contain' ? 'contain' : 'cover',
            'active' => $active ? 1 : 0,
        ], '`id_cpg_video` = ' . (int) $id_video);
    }

    public function getVideoRow($id_video)
    {
        $row = Db::getInstance()->getRow('SELECT * FROM `' . _DB_PREFIX_ . 'cpg_video` WHERE `id_cpg_video` = ' . (int) $id_video);

        return $row ?: null;
    }

    public function deleteVideo($id_video)
    {
        $row = $this->getVideoRow($id_video);
        if (!$row) {
            return false;
        }

        Db::getInstance()->delete('cpg_video', '`id_cpg_video` = ' . (int) $id_video);

        foreach ([$row['file'], $row['poster']] as $file) {
            if (!$file) {
                continue;
            }
            // Solo se borra el archivo si ningún otro vídeo lo usa
            $used = (int) Db::getInstance()->getValue(
                'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'cpg_video` WHERE `file` = "' . pSQL($file) . '" OR `poster` = "' . pSQL($file) . '"'
            );
            $path = $this->getVideoDir() . basename($file);
            if (!$used && is_file($path)) {
                @unlink($path);
            }
        }

        return true;
    }
}
