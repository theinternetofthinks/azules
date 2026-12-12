<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

class Ps_Logocustomizer extends Module
{
    public function __construct()
    {
        $this->name = 'ps_logocustomizer';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Marcos';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Logo Customizer');
        $this->description = $this->l('Permite al cliente subir un archivo para personalizar su pedido con logotipo.');
        $this->ps_versions_compliancy = [
            'min' => '9.0.0',
            'max' => _PS_VERSION_,
        ];
    }

    public function install()
    {
        if (!parent::install()) {
            return false;
        }

        if (!$this->installSql()) {
            return false;
        }

        return
            $this->registerHook('displayProductAdditionalInfo') &&
            $this->registerHook('actionFrontControllerSetMedia') &&
            $this->registerHook('actionCartSave') &&
            $this->registerHook('actionValidateOrder') &&
            $this->registerHook('displayAdminOrderMain');
    }

    public function uninstall()
    {
        $this->uninstallSql();
        return parent::uninstall();
    }

    protected function installSql()
    {
        $sqlFile = dirname(__FILE__) . '/sql/install.sql';
        if (!file_exists($sqlFile)) {
            return false;
        }

        $sql = file_get_contents($sqlFile);
        $sql = str_replace(['PREFIX_', 'ENGINE_TYPE'], [_DB_PREFIX_, 'ENGINE=InnoDB'], $sql);

        return Db::getInstance()->execute($sql);
    }

    protected function uninstallSql()
    {
        $sqlFile = dirname(__FILE__) . '/sql/uninstall.sql';
        if (!file_exists($sqlFile)) {
            return false;
        }

        $sql = file_get_contents($sqlFile);
        $sql = str_replace('PREFIX_', _DB_PREFIX_, $sql);

        return Db::getInstance()->execute($sql);
    }

    /**
     * CONFIGURACIÓN BO — CHECKBOX MULTICATEGORÍA
     */
    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitPsLogoCustomizer')) {

            $selected = Tools::getValue('PS_LOGOCUSTOMIZER_CATEGORIES');

            if (!is_array($selected)) {
                $selected = [];
            }

            Configuration::updateValue('PS_LOGOCUSTOMIZER_CATEGORIES', json_encode($selected));

            $output .= $this->displayConfirmation($this->l('Configuración actualizada'));
        }

        $helper = new HelperForm();
        $helper->show_toolbar = false;
        $helper->default_form_language = (int)Configuration::get('PS_LANG_DEFAULT');
        $helper->submit_action = 'submitPsLogoCustomizer';
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');

        $id_lang = (int)$this->context->language->id;

        $categories = Category::getCategories($id_lang, true, false);

        $options = [];
        foreach ($categories as $category) {
            $options[] = [
                'id_option' => (int)$category['id_category'],
                'name' => $category['name'],
            ];
        }

        $fields_form = [
            'form' => [
                'legend' => [
                    'title' => $this->l('Configuración Logo Customizer'),
                ],
                'input' => [
                    [
                        'type' => 'checkbox',
                        'label' => $this->l('Categorías donde mostrar el bloque'),
                        'name' => 'PS_LOGOCUSTOMIZER_CATEGORIES',
                        'values' => [
                            'query' => $options,
                            'id' => 'id_option',
                            'name' => 'name',
                        ],
                    ],
                ],
                'submit' => [
                    'title' => $this->l('Guardar'),
                ],
            ],
        ];

        $saved = json_decode(Configuration::get('PS_LOGOCUSTOMIZER_CATEGORIES'), true);
        if (!is_array($saved)) {
            $saved = [];
        }

        foreach ($options as $opt) {
            $helper->fields_value['PS_LOGOCUSTOMIZER_CATEGORIES_'.$opt['id_option']] =
                in_array($opt['id_option'], $saved);
        }

        /**
         * FIX 404 — eliminar claves generadas por HelperForm
         */
        foreach ($_POST as $key => $value) {
            if (strpos($key, 'PS_LOGOCUSTOMIZER_CATEGORIES_') === 0) {
                unset($_POST[$key]);
            }
        }

        return $output . $helper->generateForm([$fields_form]);
    }

    /**
     * Cargar CSS/JS en ficha de producto
     */
    public function hookActionFrontControllerSetMedia($params)
    {
        // Evitar warning si no existe 'controller'
        if (!isset($params['controller']) || !is_object($params['controller'])) {
            return;
        }

        $controller = $params['controller'];

        if ($controller instanceof ProductController) {
            $this->context->controller->registerStylesheet(
                'ps_logocustomizer_css',
                'modules/' . $this->name . '/views/assets/css/ps_logocustomizer.css',
                ['media' => 'all', 'priority' => 50]
            );

            $this->context->controller->registerJavascript(
                'ps_logocustomizer_js',
                'modules/' . $this->name . '/views/assets/js/ps_logocustomizer.js',
                ['position' => 'bottom', 'priority' => 50]
            );
        }
    }

    /**
     * BLOQUE EN FICHA DE PRODUCTO — COMPATIBLE CE + PS9
     */
    public function hookDisplayProductAdditionalInfo($params)
    {
        // No ejecutar el hook en el Back Office
        if ($this->context->controller instanceof AdminController) {
            return '';
        }

        if (!isset($params['product']) || empty($params['product'])) {
            return '';
        }

        $product = $params['product'];

        // Creative Elements pasa ProductLazyArray → cargar producto real
        $realProduct = new Product((int)$product['id_product'], false, $this->context->language->id);

        if (!Validate::isLoadedObject($realProduct)) {
            return '';
        }

        // Categorías seleccionadas en el BO
        $saved = json_decode(Configuration::get('PS_LOGOCUSTOMIZER_CATEGORIES'), true);
        if (!is_array($saved)) {
            $saved = [];
        }

        // Categorías del producto REAL
        $product_categories = $realProduct->getCategories();

        // Si no coincide ninguna categoría → no mostrar
        if (!array_intersect($saved, $product_categories)) {
            return '';
        }

        // Renderizar bloque
        $this->context->smarty->assign([
            'logocustomizer_product' => $realProduct,
            'logocustomizer_options' => [
                'pantalla_serigrafia'   => $this->l('Pantalla para serigrafía'),
                'picaje_bordados'       => $this->l('Picaje para bordados'),
                'vinilo_personalizado'  => $this->l('Vinilo personalizado'),
                'bordado_pecho'         => $this->l('Bordado de prenda de pecho'),
                'serigrafia_logotipo'   => $this->l('Serigrafía de logotipo'),
            ],
        ]);

        return $this->display(__FILE__, 'views/templates/hook/product_customizer.tpl');
    }


    /**
     * GUARDAR ARCHIVO EN EL CARRITO
     */
    public function hookActionCartSave($params)
    {
        $cart = $params['cart'];
        if (!$cart || !Validate::isLoadedObject($cart)) {
            return;
        }

        $id_cart = (int)$cart->id;
        $id_product = (int)Tools::getValue('id_product');
        $id_product_attribute = (int)Tools::getValue('id_product_attribute');
        $customization_type = Tools::getValue('ps_logocustomizer_type');

        if (!$id_product || !$customization_type) {
            return;
        }

        if (!isset($_FILES['ps_logocustomizer_file']) || empty($_FILES['ps_logocustomizer_file']['tmp_name'])) {
            return;
        }

        $file = $_FILES['ps_logocustomizer_file'];

        $allowed = ['image/jpeg', 'image/png', 'application/pdf'];
        if (!in_array($file['type'], $allowed)) {
            return;
        }

        $uploadDir = _PS_UPLOAD_DIR_ . 'logocustomizer/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $newName = uniqid('logo_') . '.' . $ext;
        $dest = $uploadDir . $newName;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            return;
        }

        Db::getInstance()->insert('logocustomizer_uploads', [
            'id_cart'              => $id_cart,
            'id_order'             => 0,
            'id_product'           => $id_product,
            'id_product_attribute' => $id_product_attribute,
            'customization_type'   => pSQL($customization_type),
            'file_path'            => pSQL($newName),
            'original_name'        => pSQL($file['name']),
            'mime_type'            => pSQL($file['type']),
            'date_add'             => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * ASOCIAR ARCHIVO AL PEDIDO
     */
    public function hookActionValidateOrder($params)
    {
        $order = $params['order'];
        if (!$order || !Validate::isLoadedObject($order)) {
            return;
        }

        $id_order = (int)$order->id;
        $id_cart = (int)$order->id_cart;

        Db::getInstance()->update(
            'logocustomizer_uploads',
            ['id_order' => $id_order],
            'id_cart = ' . (int)$id_cart
        );
    }

    /**
     * MOSTRAR ARCHIVOS EN EL PEDIDO (BO)
     */
    public function hookDisplayAdminOrderMain($params)
    {
        $id_order = (int)$params['id_order'];
        if (!$id_order) {
            return '';
        }

        $uploads = Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . 'logocustomizer_uploads` WHERE id_order = ' . (int)$id_order
        );

        if (!$uploads) {
            return '';
        }

        $this->context->smarty->assign([
            'logocustomizer_uploads'        => $uploads,
            'logocustomizer_download_base'  => _PS_BASE_URL_ . __PS_BASE_URI__ . 'upload/logocustomizer/',
        ]);

        return $this->display(__FILE__, 'views/templates/hook/admin_order_files.tpl');
    }
}
