<?php
/**
 * AV Slider — Carrusel de imágenes para la home.
 *
 * Igual que ps_imageslider, pero:
 *  - Si solo hay una diapositiva activa no se pintan flechas ni indicadores
 *    y el carrusel no rota.
 *  - Cada diapositiva permite elegir la etiqueta del título: <p>, <h1>, <h2> o <h3>.
 *  - Al instalar importa las diapositivas existentes de ps_imageslider.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/AvSlide.php';

class AvSlider extends Module
{
    const TITLE_TAGS = ['p', 'h1', 'h2', 'h3'];
    const TEMPLATE = 'module:avslider/views/templates/hook/slider.tpl';

    /** @var bool */
    protected $formHasErrors = false;

    public function __construct()
    {
        $this->name = 'avslider';
        $this->tab = 'front_office_features';
        $this->version = '1.0.1';
        $this->author = 'Azules de Vergara';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = $this->t('Carrusel de imágenes AV');
        $this->description = $this->t('Carrusel para la home con flechas solo si hay más de una diapositiva y etiqueta de título configurable (p, h1, h2, h3).');
        $this->confirmUninstall = $this->t('¿Seguro? Se borrarán todas las diapositivas y sus imágenes.');
    }

    protected function t($string)
    {
        return $this->trans($string, [], 'Modules.Avslider.Admin');
    }

    /* ------------------------------------------------------------------ */
    /* Instalación                                                         */
    /* ------------------------------------------------------------------ */

    public function install()
    {
        return parent::install()
            && $this->installDb()
            && $this->registerHook('displayHome')
            && $this->registerHook('actionFrontControllerSetMedia')
            && Configuration::updateValue('AVSLIDER_SPEED', 5000)
            && Configuration::updateValue('AVSLIDER_PAUSE_ON_HOVER', 1)
            && Configuration::updateValue('AVSLIDER_WRAP', 1)
            && $this->importFromImageSlider();
    }

    public function uninstall()
    {
        $dir = AvSlide::getImageDir();
        foreach ((array) glob($dir . '*') as $file) {
            if (is_file($file) && basename($file) !== 'index.php') {
                @unlink($file);
            }
        }

        return Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'avslider_slide_lang`')
            && Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'avslider_slide`')
            && Configuration::deleteByName('AVSLIDER_SPEED')
            && Configuration::deleteByName('AVSLIDER_PAUSE_ON_HOVER')
            && Configuration::deleteByName('AVSLIDER_WRAP')
            && parent::uninstall();
    }

    protected function installDb()
    {
        $engine = _MYSQL_ENGINE_;
        $p = _DB_PREFIX_;

        return Db::getInstance()->execute("
            CREATE TABLE IF NOT EXISTS `{$p}avslider_slide` (
                `id_avslider_slide` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_shop` INT(10) UNSIGNED NOT NULL DEFAULT 1,
                `position` INT(10) UNSIGNED NOT NULL DEFAULT 0,
                `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `title_tag` VARCHAR(4) NOT NULL DEFAULT 'h2',
                `image` VARCHAR(255) NOT NULL DEFAULT '',
                PRIMARY KEY (`id_avslider_slide`),
                KEY `id_shop` (`id_shop`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4;
        ") && Db::getInstance()->execute("
            CREATE TABLE IF NOT EXISTS `{$p}avslider_slide_lang` (
                `id_avslider_slide` INT(10) UNSIGNED NOT NULL,
                `id_lang` INT(10) UNSIGNED NOT NULL,
                `title` VARCHAR(255) NOT NULL DEFAULT '',
                `description` TEXT,
                `legend` VARCHAR(255) NOT NULL DEFAULT '',
                `url` VARCHAR(255) NOT NULL DEFAULT '',
                PRIMARY KEY (`id_avslider_slide`, `id_lang`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4;
        ");
    }

    /**
     * Copia las diapositivas (e imágenes) del módulo ps_imageslider, si existe.
     * Nunca bloquea la instalación.
     */
    protected function importFromImageSlider()
    {
        try {
            $db = Db::getInstance();
            $p = _DB_PREFIX_;

            if (!$db->executeS("SHOW TABLES LIKE '" . pSQL($p) . "homeslider_slides'")) {
                return true;
            }
            if ((int) $db->getValue("SELECT COUNT(*) FROM `{$p}avslider_slide`") > 0) {
                return true;
            }

            $rows = $db->executeS("
                SELECT hs.`id_homeslider_slides` AS id, hs.`position`, hs.`active`, h.`id_shop`
                FROM `{$p}homeslider_slides` hs
                INNER JOIN `{$p}homeslider` h ON h.`id_homeslider_slides` = hs.`id_homeslider_slides`
                ORDER BY h.`id_shop`, hs.`position`
            ");

            $srcDir = _PS_MODULE_DIR_ . 'ps_imageslider/images/';
            $dstDir = AvSlide::getImageDir();
            $defaultLang = (int) Configuration::get('PS_LANG_DEFAULT');
            $positions = [];

            foreach ((array) $rows as $row) {
                $langs = $db->executeS(
                    "SELECT * FROM `{$p}homeslider_slides_lang` WHERE `id_homeslider_slides` = " . (int) $row['id']
                );

                // Imagen: la del idioma por defecto o, si no, la primera que haya
                $image = '';
                foreach ((array) $langs as $l) {
                    if (!empty($l['image']) && ((int) $l['id_lang'] === $defaultLang || $image === '')) {
                        $image = $l['image'];
                    }
                }
                if ($image && is_file($srcDir . $image)) {
                    @copy($srcDir . $image, $dstDir . $image);
                }

                $idShop = (int) $row['id_shop'];
                $positions[$idShop] = isset($positions[$idShop]) ? $positions[$idShop] + 1 : 1;

                $db->insert('avslider_slide', [
                    'id_shop' => $idShop,
                    'position' => $positions[$idShop],
                    'active' => (int) $row['active'],
                    'title_tag' => 'h2',
                    'image' => pSQL($image),
                ]);
                $newId = (int) $db->Insert_ID();

                foreach ((array) $langs as $l) {
                    $db->insert('avslider_slide_lang', [
                        'id_avslider_slide' => $newId,
                        'id_lang' => (int) $l['id_lang'],
                        'title' => pSQL($l['title']),
                        'description' => pSQL($l['description'], true),
                        'legend' => pSQL($l['legend']),
                        'url' => pSQL($l['url']),
                    ]);
                }
            }
        } catch (Exception $e) {
            PrestaShopLogger::addLog('avslider: error importando ps_imageslider: ' . $e->getMessage(), 2);
        }

        return true;
    }

    /* ------------------------------------------------------------------ */
    /* Back office                                                         */
    /* ------------------------------------------------------------------ */

    /**
     * URL absoluta de la configuración del módulo (sin token).
     * Se genera con Link::getAdminLink para que funcione igual en PS 8 y PS 9,
     * en lugar de usar AdminController::$currentIndex, que es relativa.
     */
    protected function getBaseIndex()
    {
        return $this->context->link->getAdminLink(
            'AdminModules',
            false,
            [],
            ['configure' => $this->name, 'tab_module' => $this->tab, 'module_name' => $this->name]
        );
    }

    protected function getAdminToken()
    {
        return Tools::getAdminTokenLite('AdminModules');
    }

    protected function redirectToList($conf = 4)
    {
        Tools::redirectAdmin($this->getBaseIndex() . '&token=' . $this->getAdminToken() . '&conf=' . (int) $conf);
    }

    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitAvSliderSettings')) {
            $output .= $this->processSettings();
        } elseif (Tools::isSubmit('submitAvSlide')) {
            $output .= $this->processSaveSlide();
        } elseif (Tools::isSubmit('deleteavslider_slide')) {
            $slide = new AvSlide((int) Tools::getValue('id_avslider_slide'));
            if (Validate::isLoadedObject($slide)) {
                $slide->delete();
            }
            $this->redirectToList(1);
        } elseif (Tools::isSubmit('statusavslider_slide')) {
            $slide = new AvSlide((int) Tools::getValue('id_avslider_slide'));
            if (Validate::isLoadedObject($slide)) {
                $slide->active = !$slide->active;
                $slide->update();
            }
            $this->redirectToList(5);
        }

        if ($this->formHasErrors || Tools::isSubmit('addSlide') || Tools::isSubmit('updateavslider_slide')) {
            return $output . $this->renderSlideForm();
        }

        return $output . $this->renderSettingsForm() . $this->renderList();
    }

    protected function processSettings()
    {
        $speed = (int) Tools::getValue('AVSLIDER_SPEED');
        if ($speed < 0) {
            return $this->displayError($this->t('La velocidad no es válida.'));
        }
        Configuration::updateValue('AVSLIDER_SPEED', $speed);
        Configuration::updateValue('AVSLIDER_PAUSE_ON_HOVER', (int) Tools::getValue('AVSLIDER_PAUSE_ON_HOVER'));
        Configuration::updateValue('AVSLIDER_WRAP', (int) Tools::getValue('AVSLIDER_WRAP'));

        return $this->displayConfirmation($this->t('Ajustes guardados.'));
    }

    protected function processSaveSlide()
    {
        $errors = [];
        $id = (int) Tools::getValue('id_avslider_slide');
        $slide = new AvSlide($id ?: null);

        if ($id && !Validate::isLoadedObject($slide)) {
            $this->formHasErrors = true;

            return $this->displayError($this->t('Diapositiva no encontrada.'));
        }

        if (!$id) {
            $slide->id_shop = (int) $this->context->shop->id;
        }

        $tag = (string) Tools::getValue('title_tag');
        $slide->title_tag = in_array($tag, self::TITLE_TAGS, true) ? $tag : 'h2';
        $slide->active = (int) Tools::getValue('active');

        $position = (int) Tools::getValue('position');
        $slide->position = $position > 0 ? $position : AvSlide::getNextPosition($slide->id_shop);

        foreach (Language::getLanguages(false) as $lang) {
            $idLang = (int) $lang['id_lang'];
            $slide->title[$idLang] = trim((string) Tools::getValue('title_' . $idLang));
            $slide->url[$idLang] = trim((string) Tools::getValue('url_' . $idLang));
            $slide->legend[$idLang] = trim((string) Tools::getValue('legend_' . $idLang));
            $slide->description[$idLang] = (string) Tools::getValue('description_' . $idLang);
        }

        // Imagen
        $oldImage = $slide->image;
        $newImage = null;
        if (!empty($_FILES['image']['tmp_name'])) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $ext = Tools::strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed, true)) {
                $errors[] = $this->t('Formato de imagen no permitido (jpg, png, gif, webp).');
            } elseif ($err = ImageManager::validateUpload($_FILES['image'], Tools::getMaxUploadSize())) {
                $errors[] = $err;
            } else {
                $newImage = md5(uniqid('', true)) . '.' . $ext;
                if (!move_uploaded_file($_FILES['image']['tmp_name'], AvSlide::getImageDir() . $newImage)) {
                    $errors[] = $this->t('No se pudo guardar la imagen. Revisa los permisos de modules/avslider/img/slides/.');
                    $newImage = null;
                } else {
                    $slide->image = $newImage;
                }
            }
        } elseif (!$slide->image) {
            $errors[] = $this->t('Debes subir una imagen.');
        }

        if (!$errors) {
            $fieldErr = $slide->validateFields(false, true);
            if ($fieldErr !== true) {
                $errors[] = $fieldErr;
            }
            $langErr = $slide->validateFieldsLang(false, true);
            if ($langErr !== true) {
                $errors[] = $langErr;
            }
        }

        if (!$errors) {
            try {
                if (!$slide->save()) {
                    $errors[] = $this->t('No se pudo guardar la diapositiva.');
                }
            } catch (Exception $e) {
                $errors[] = $e->getMessage();
            }
        }

        if ($errors) {
            if ($newImage) {
                @unlink(AvSlide::getImageDir() . $newImage);
                $slide->image = $oldImage;
            }
            $this->formHasErrors = true;

            return $this->displayError(implode('<br>', $errors));
        }

        // Imagen anterior sustituida
        if ($newImage && $oldImage && $oldImage !== $newImage && is_file(AvSlide::getImageDir() . $oldImage)) {
            @unlink(AvSlide::getImageDir() . $oldImage);
        }
        AvSlide::reorderPositions($slide->id_shop);

        $this->redirectToList($id ? 4 : 3);

        return '';
    }

    protected function renderSettingsForm()
    {
        $yesNo = [
            ['id' => 'on', 'value' => 1, 'label' => $this->t('Sí')],
            ['id' => 'off', 'value' => 0, 'label' => $this->t('No')],
        ];

        $form = ['form' => [
            'legend' => ['title' => $this->t('Ajustes del carrusel'), 'icon' => 'icon-cogs'],
            'input' => [
                [
                    'type' => 'text',
                    'label' => $this->t('Velocidad'),
                    'name' => 'AVSLIDER_SPEED',
                    'suffix' => 'ms',
                    'class' => 'fixed-width-sm',
                    'desc' => $this->t('Tiempo entre transiciones. 0 = sin rotación automática.'),
                ],
                [
                    'type' => 'switch',
                    'label' => $this->t('Pausar al pasar el ratón'),
                    'name' => 'AVSLIDER_PAUSE_ON_HOVER',
                    'is_bool' => true,
                    'values' => $yesNo,
                ],
                [
                    'type' => 'switch',
                    'label' => $this->t('Bucle'),
                    'name' => 'AVSLIDER_WRAP',
                    'is_bool' => true,
                    'values' => $yesNo,
                    'desc' => $this->t('Volver a la primera diapositiva al llegar a la última.'),
                ],
            ],
            'submit' => ['title' => $this->t('Guardar'), 'name' => 'submitAvSliderSettings'],
        ]];

        $helper = $this->getFormHelper();
        $helper->submit_action = 'submitAvSliderSettings';
        $helper->tpl_vars['fields_value'] = [
            'AVSLIDER_SPEED' => (int) Configuration::get('AVSLIDER_SPEED'),
            'AVSLIDER_PAUSE_ON_HOVER' => (int) Configuration::get('AVSLIDER_PAUSE_ON_HOVER'),
            'AVSLIDER_WRAP' => (int) Configuration::get('AVSLIDER_WRAP'),
        ];

        return $helper->generateForm([$form]);
    }

    protected function renderList()
    {
        $p = _DB_PREFIX_;
        $rows = Db::getInstance()->executeS("
            SELECT s.`id_avslider_slide`, s.`position`, s.`active`, s.`title_tag`, s.`image`, sl.`title`
            FROM `{$p}avslider_slide` s
            LEFT JOIN `{$p}avslider_slide_lang` sl
                ON sl.`id_avslider_slide` = s.`id_avslider_slide` AND sl.`id_lang` = " . (int) $this->context->language->id . '
            WHERE s.`id_shop` = ' . (int) $this->context->shop->id . '
            ORDER BY s.`position` ASC
        ');
        $rows = (array) $rows;
        foreach ($rows as &$row) {
            $row['title_tag'] = '<' . $row['title_tag'] . '>';
        }
        unset($row);

        $fields = [
            'position' => ['title' => $this->t('Posición'), 'align' => 'center', 'class' => 'fixed-width-xs', 'search' => false, 'orderby' => false],
            'image' => ['title' => $this->t('Imagen'), 'callback' => 'displayThumb', 'callback_object' => $this, 'search' => false, 'orderby' => false],
            'title' => ['title' => $this->t('Título'), 'search' => false, 'orderby' => false],
            'title_tag' => ['title' => $this->t('Etiqueta'), 'align' => 'center', 'search' => false, 'orderby' => false],
            'active' => ['title' => $this->t('Activado'), 'active' => 'status', 'type' => 'bool', 'align' => 'center', 'search' => false, 'orderby' => false],
        ];

        $helper = new HelperList();
        $helper->module = $this;
        $helper->shopLinkType = '';
        $helper->simple_header = false;
        $helper->show_toolbar = true;
        $helper->no_link = true;
        $helper->actions = ['edit', 'delete'];
        $helper->identifier = 'id_avslider_slide';
        $helper->table = 'avslider_slide';
        $helper->title = $this->t('Diapositivas');
        $helper->token = $this->getAdminToken();
        $helper->currentIndex = $this->getBaseIndex();
        $helper->listTotal = count($rows);
        $helper->toolbar_btn['new'] = [
            'href' => $this->getBaseIndex() . '&addSlide=1&token=' . $this->getAdminToken(),
            'desc' => $this->t('Añadir diapositiva'),
        ];

        $hint = '';
        if (count(array_filter($rows, function ($r) { return (int) $r['active'] === 1; })) <= 1) {
            $hint = '<div class="alert alert-info">' . $this->t('Con una sola diapositiva activa el carrusel se muestra sin flechas ni indicadores.') . '</div>';
        }

        return $hint . $helper->generateList($rows, $fields);
    }

    public function displayThumb($value, $row)
    {
        if (!$value) {
            return '--';
        }

        return '<img src="' . $this->_path . 'img/slides/' . htmlspecialchars($value) . '" alt="" style="max-width:140px;max-height:70px;">';
    }

    protected function renderSlideForm()
    {
        $id = (int) Tools::getValue('id_avslider_slide');
        $slide = new AvSlide($id ?: null);

        $thumb = '';
        if ($slide->image) {
            $thumb = '<img src="' . $this->_path . 'img/slides/' . htmlspecialchars($slide->image) . '" alt="" style="max-width:300px;">';
        }

        $tagOptions = [
            ['id' => 'p', 'name' => 'p — Párrafo (sin peso SEO)'],
            ['id' => 'h1', 'name' => 'h1 — Título principal (solo uno por página)'],
            ['id' => 'h2', 'name' => 'h2 — Título de sección'],
            ['id' => 'h3', 'name' => 'h3 — Subtítulo'],
        ];

        $form = ['form' => [
            'legend' => [
                'title' => $id ? $this->t('Editar diapositiva') : $this->t('Nueva diapositiva'),
                'icon' => 'icon-picture',
            ],
            'input' => [
                [
                    'type' => 'file',
                    'label' => $this->t('Imagen'),
                    'name' => 'image',
                    'required' => !$id,
                    'display_image' => true,
                    'image' => $thumb,
                    'desc' => $this->t('jpg, png, gif o webp. Se usa la imagen tal cual, sin redimensionar.'),
                ],
                ['type' => 'text', 'label' => $this->t('Tratamiento (título)'), 'name' => 'title', 'lang' => true],
                [
                    'type' => 'select',
                    'label' => $this->t('Etiqueta del título'),
                    'name' => 'title_tag',
                    'options' => ['query' => $tagOptions, 'id' => 'id', 'name' => 'name'],
                    'desc' => $this->t('Elemento HTML con el que se pinta el título. El aspecto visual no cambia.'),
                ],
                ['type' => 'text', 'label' => $this->t('URL de destino'), 'name' => 'url', 'lang' => true],
                [
                    'type' => 'text',
                    'label' => $this->t('Leyenda'),
                    'name' => 'legend',
                    'lang' => true,
                    'desc' => $this->t('Se usa como texto alternativo (alt) de la imagen.'),
                ],
                ['type' => 'textarea', 'label' => $this->t('Descripción'), 'name' => 'description', 'lang' => true, 'autoload_rte' => true],
                ['type' => 'text', 'label' => $this->t('Posición'), 'name' => 'position', 'class' => 'fixed-width-sm'],
                [
                    'type' => 'switch',
                    'label' => $this->t('Activado'),
                    'name' => 'active',
                    'is_bool' => true,
                    'values' => [
                        ['id' => 'active_on', 'value' => 1, 'label' => $this->t('Sí')],
                        ['id' => 'active_off', 'value' => 0, 'label' => $this->t('No')],
                    ],
                ],
                ['type' => 'hidden', 'name' => 'id_avslider_slide'],
            ],
            'submit' => ['title' => $this->t('Guardar'), 'name' => 'submitAvSlide'],
            'buttons' => [[
                'href' => $this->getBaseIndex() . '&token=' . $this->getAdminToken(),
                'title' => $this->t('Volver a la lista'),
                'icon' => 'process-icon-back',
            ]],
        ]];

        // Valores (si hubo error, se repintan los enviados)
        $posted = $this->formHasErrors;
        $values = [
            'id_avslider_slide' => $id,
            'title_tag' => $posted ? Tools::getValue('title_tag') : ($slide->title_tag ?: 'h2'),
            'position' => $posted ? Tools::getValue('position') : ($id ? (int) $slide->position : AvSlide::getNextPosition((int) $this->context->shop->id)),
            'active' => $posted ? (int) Tools::getValue('active') : ($id ? (int) $slide->active : 1),
        ];
        foreach (Language::getLanguages(false) as $lang) {
            $l = (int) $lang['id_lang'];
            foreach (['title', 'url', 'legend', 'description'] as $f) {
                $stored = is_array($slide->$f) && isset($slide->$f[$l]) ? $slide->$f[$l] : '';
                $values[$f][$l] = $posted ? Tools::getValue($f . '_' . $l, $stored) : $stored;
            }
        }

        $helper = $this->getFormHelper();
        $helper->submit_action = 'submitAvSlide';
        $helper->tpl_vars['fields_value'] = $values;

        return $helper->generateForm([$form]);
    }

    protected function getFormHelper()
    {
        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->identifier = 'id_avslider_slide';
        $helper->show_toolbar = false;
        $helper->table = 'avslider_slide';
        $helper->token = $this->getAdminToken();
        $helper->currentIndex = $this->getBaseIndex();
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->languages = $this->context->controller->getLanguages();
        $helper->tpl_vars = [
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => (int) $this->context->language->id,
        ];

        return $helper;
    }

    /* ------------------------------------------------------------------ */
    /* Front office                                                        */
    /* ------------------------------------------------------------------ */

    public function hookActionFrontControllerSetMedia()
    {
        if (isset($this->context->controller->php_self) && $this->context->controller->php_self === 'index') {
            $this->context->controller->registerStylesheet(
                'module-avslider',
                'modules/' . $this->name . '/views/css/avslider.css',
                ['media' => 'all', 'priority' => 200]
            );
        }
    }

    public function hookDisplayHome($params)
    {
        $slides = $this->getFrontSlides();
        if (!$slides) {
            return '';
        }

        $speed = (int) Configuration::get('AVSLIDER_SPEED');

        $this->smarty->assign('avslider', [
            'slides' => $slides,
            'multiple' => count($slides) > 1,
            'speed' => $speed > 0 ? $speed : 'false',
            'pause' => Configuration::get('AVSLIDER_PAUSE_ON_HOVER') ? 'hover' : 'false',
            'wrap' => Configuration::get('AVSLIDER_WRAP') ? 'true' : 'false',
        ]);

        return $this->fetch(self::TEMPLATE);
    }

    protected function getFrontSlides()
    {
        $p = _DB_PREFIX_;
        $rows = Db::getInstance()->executeS("
            SELECT s.`id_avslider_slide`, s.`title_tag`, s.`image`,
                   sl.`title`, sl.`description`, sl.`legend`, sl.`url`
            FROM `{$p}avslider_slide` s
            LEFT JOIN `{$p}avslider_slide_lang` sl
                ON sl.`id_avslider_slide` = s.`id_avslider_slide` AND sl.`id_lang` = " . (int) $this->context->language->id . '
            WHERE s.`id_shop` = ' . (int) $this->context->shop->id . ' AND s.`active` = 1 AND s.`image` <> \'\'
            ORDER BY s.`position` ASC
        ');

        $slides = [];
        foreach ((array) $rows as $row) {
            $file = AvSlide::getImageDir() . $row['image'];
            if (!is_file($file)) {
                continue;
            }
            $size = @getimagesize($file);
            $row['title_tag'] = in_array($row['title_tag'], self::TITLE_TAGS, true) ? $row['title_tag'] : 'h2';
            $row['image_url'] = $this->context->link->getMediaLink(_MODULE_DIR_ . $this->name . '/img/slides/' . $row['image']);
            $row['width'] = $size ? (int) $size[0] : 0;
            $row['height'] = $size ? (int) $size[1] : 0;
            $slides[] = $row;
        }

        return $slides;
    }
}
