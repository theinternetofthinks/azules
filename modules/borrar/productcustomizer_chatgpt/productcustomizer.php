<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

class ProductCustomizer extends Module
{
    public function __construct()
    {
        $this->name = 'productcustomizer';
        $this->tab = 'front_office_features';
        $this->version = '1.1.0';
        $this->author = 'Marcos';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Personalizador de Productos');
        $this->description = $this->l('Permite añadir opciones de personalización, imágenes y recargos en Elementor.');
        $this->ps_versions_compliancy = ['min' => '1.7.0.0', 'max' => _PS_VERSION_];
    }

    public function install()
    {
        return parent::install()
            && $this->registerHook('displayProductButtons')
            && $this->registerHook('displayHeader')
            && $this->registerHook('actionCartSave')
            && $this->registerHook('actionCartPresenterDataModifier')
            && Configuration::updateValue('PRODUCT_CUSTOMIZER_ACTIVE', 1)
            && Configuration::updateValue('PRODUCT_CUSTOMIZER_CATEGORIES', '');
    }

    public function uninstall()
    {
        return Configuration::deleteByName('PRODUCT_CUSTOMIZER_ACTIVE')
            && Configuration::deleteByName('PRODUCT_CUSTOMIZER_CATEGORIES')
            && parent::uninstall();
    }

    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitProductCustomizer')) {
            $active = (int)Tools::getValue('PRODUCT_CUSTOMIZER_ACTIVE');
            $categories = Tools::getValue('PRODUCT_CUSTOMIZER_CATEGORIES');

            if (is_array($categories)) {
                $categories = implode(',', array_map('intval', $categories));
            } else {
                $categories = '';
            }

            Configuration::updateValue('PRODUCT_CUSTOMIZER_ACTIVE', $active);
            Configuration::updateValue('PRODUCT_CUSTOMIZER_CATEGORIES', $categories);

            $output .= $this->displayConfirmation($this->l('Configuración guardada correctamente.'));
        }

        return $output . $this->renderForm();
    }

    public function renderForm()
    {
        $selected_categories = explode(',', Configuration::get('PRODUCT_CUSTOMIZER_CATEGORIES', ''));

        $fields_form = [
            'form' => [
                'legend' => [
                    'title' => $this->l('Ajustes del Personalizador de Productos'),
                    'icon' => 'icon-cogs'
                ],
                'input' => [
                    [
                        'type' => 'switch',
                        'label' => $this->l('Activar Módulo'),
                        'name' => 'PRODUCT_CUSTOMIZER_ACTIVE',
                        'is_bool' => true,
                        'desc' => $this->l('Habilita o deshabilita la personalización en la tienda.'),
                        'values' => [
                            ['id' => 'active_on', 'value' => 1, 'label' => $this->l('Sí')],
                            ['id' => 'active_off', 'value' => 0, 'label' => $this->l('No')]
                        ]
                    ],
                    [
                        'type' => 'categories',
                        'label' => $this->l('Categorías permitidas'),
                        'name' => 'PRODUCT_CUSTOMIZER_CATEGORIES',
                        'desc' => $this->l('Selecciona las categorías permitidas. Si dejas TODAS desmarcadas, se mostrará en todos los productos.'),
                        'tree' => [
                            'id' => 'categories-tree',
                            'selected_categories' => $selected_categories,
                            'use_search' => true,
                            'use_checkbox' => true
                        ]
                    ]
                ],
                'submit' => [
                    'title' => $this->l('Guardar Configuración'),
                    'class' => 'btn btn-default pull-right'
                ]
            ]
        ];

        $helper = new HelperForm();
        $helper->show_toolbar = false;
        $helper->table = $this->table;
        $lang = new Language((int)Configuration::get('PS_LANG_DEFAULT'));
        $helper->default_form_language = $lang->id;
        $helper->allow_employee_form_lang = Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG') ? Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG') : 0;
        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submitProductCustomizer';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false) . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');

        $helper->fields_value['PRODUCT_CUSTOMIZER_ACTIVE'] = Configuration::get('PRODUCT_CUSTOMIZER_ACTIVE', 1);

        return $helper->generateForm([$fields_form]);
    }

    public function hookDisplayHeader()
    {
        if (!Configuration::get('PRODUCT_CUSTOMIZER_ACTIVE', 1)) {
            return;
        }

        // Carga estricta de CSS para FrontOffice y Elementor
        $this->context->controller->addCSS($this->_path . 'views/css/productcustomizer.css', 'all');

        if (class_exists('CE\Plugin') || class_exists('Elementor\Plugin')) {
            $this->registerShortcode();
        }
    }

    public function registerShortcode()
    {
        if (function_exists('add_shortcode')) {
            add_shortcode('product_customizer', [$this, 'renderElementorWidget']);
        }
    }

    public function renderElementorWidget($atts = [])
    {
        return $this->hookDisplayProductButtons([]);
    }

    public function hookDisplayProductButtons($params)
    {
        if (!Configuration::get('PRODUCT_CUSTOMIZER_ACTIVE', 1)) {
            return '';
        }

        $id_product = 0;
        if (isset($params['product']['id_product'])) {
            $id_product = (int)$params['product']['id_product'];
        } elseif (isset($params['product']) && is_object($params['product'])) {
            $id_product = (int)$params['product']->id;
        } else {
            $id_product = (int)Tools::getValue('id_product');
        }

        if ($id_product > 0 && !$this::isProductAllowed($id_product)) {
            return '';
        }

        // Asegurar que exista el campo de personalización para este producto
        if ($id_product > 0) {
            $this->ensureCustomizationField($id_product);
        }

        return $this->renderCustomWidget($params);
    }
    /**
     * Crea automáticamente un campo de personalización nativo si no existe para el producto
     */
    private function ensureCustomizationField($id_product)
    {
        $id_product = (int)$id_product;
        if (!$id_product) {
            return;
        }

        $product = new Product($id_product);
        $customizationFields = $product->getCustomizationFields($this->context->language->id);

        $hasActiveField = false;
        if ($customizationFields && is_array($customizationFields)) {
            foreach ($customizationFields as $field) {
                if (empty($field['is_deleted'])) {
                    $hasActiveField = true;
                    break;
                }
            }
        }

        if (!$hasActiveField) {
            $languages = Language::getLanguages(false);
            $labels = [];
            foreach ($languages as $lang) {
                $labels[(int)$lang['id_lang']] = 'Personalización Logotipo';
            }

            $field = new CustomizationField();
            $field->id_product = $id_product;
            $field->type = 1; // Product::CUSTOMIZE_TEXTFIELD
            $field->required = false;
            $field->is_deleted = false;
            $field->name = $labels;
            
            if ($field->save()) {
                $product->customizable = 1;
                $product->text_fields = (int)$product->text_fields + 1;
                $product->save();
            }
        }
    }

    public static function isProductAllowed($id_product)
    {
        $allowed_cats = Configuration::get('PRODUCT_CUSTOMIZER_CATEGORIES', '');
        if (empty($allowed_cats)) {
            return true;
        }

        $allowed_array = array_filter(array_map('intval', explode(',', $allowed_cats)));
        if (empty($allowed_array)) {
            return true;
        }

        $product_cats = Product::getProductCategories($id_product);
        return (bool)count(array_intersect($allowed_array, $product_cats));
    }

    private function renderCustomWidget($params)
    {
        $custom_options = $this->getCustomOptionsList();

        try {
            $ajax_url = $this->context->link->getModuleLink($this->name, 'custom', [], true);
        } catch (Exception $e) {
            $ajax_url = '';
        }

        $this->context->smarty->assign([
            'custom_options' => $custom_options,
            'customizer_ajax_url' => $ajax_url
        ]);

        return $this->display(__FILE__, 'views/templates/hook/displayProductButtons.tpl');
    }

    public function getCustomOptionsList()
    {
        return [
            1 => ['id' => 1, 'name' => 'Pantalla para serigrafía', 'price' => 35.00, 'min' => 10],
            2 => ['id' => 2, 'name' => 'Picaje para bordados', 'price' => 35.00, 'min' => 10],
            3 => ['id' => 3, 'name' => 'Vinilo personalizado', 'price' => 4.50, 'min' => 1],
            4 => ['id' => 4, 'name' => 'Bordado de prenda de pecho', 'price' => 4.50, 'min' => 1],
            5 => ['id' => 5, 'name' => 'Serigrafía de logotipo', 'price' => 1.50, 'min' => 10],
        ];
    }

    public function hookActionCartSave($params)
    {
        if (!isset($params['cart']) || !Configuration::get('PRODUCT_CUSTOMIZER_ACTIVE', 1)) {
            return;
        }

        $cart = $params['cart'];
        if (!$cart->id) {
            return;
        }

        $products = $cart->getProducts(true); // Forzar refresco de productos de la sesión
        $options = $this->getCustomOptionsList();

        foreach ($products as $product) {
            if (empty($product['id_customization']) || !isset($product['id_product'])) {
                continue;
            }

            $customizationData = $cart->getProductCustomization($product['id_product']);
            if (!is_array($customizationData)) {
                continue;
            }

            // Cantidad real de esta línea del carrito -- la necesitamos para
            // las técnicas de coste fijo (ver más abajo). Nunca 0, para no
            // dividir por cero.
            $qty = isset($product['quantity']) ? max(1, (int)$product['quantity']) : 1;

            foreach ($customizationData as $custom) {
                // Blindaje: si falta 'value' o 'id_customization' (p.ej. campos de
                // tipo archivo/imagen, que no llevan texto), simplemente se ignora
                // esa entrada en vez de lanzar un notice de PHP.
                if (!isset($custom['id_customization'], $custom['value'])) {
                    continue;
                }

                if ($custom['id_customization'] != $product['id_customization']) {
                    continue;
                }

                foreach ($options as $opt) {
                    if (!isset($opt['name'], $opt['price'])) {
                        continue;
                    }

                    if (strpos($custom['value'], $opt['name']) !== false) {
                        // "Pantalla" y "Picaje" son un coste FIJO por pedido
                        // (no por unidad) -- así los trata también el JS de
                        // la ficha de producto (ver "isFixed" en
                        // displayProductButtons.tpl). Pero el mecanismo
                        // nativo de PrestaShop para el precio de una
                        // personalización (customized_data.price, sumado
                        // por Customization::getCustomizationPrice() dentro
                        // de Product::priceCalculation()) SIEMPRE se trata
                        // como un extra POR UNIDAD que luego se multiplica
                        // por la cantidad al calcular el total. Para que un
                        // coste "fijo" siga siendo fijo aunque cambie la
                        // cantidad, lo guardamos ya DIVIDIDO entre la
                        // cantidad, de forma que (precio_unitario × cantidad)
                        // vuelva a dar el importe fijo original.
                        $isFixed = (bool)preg_match('/pantalla|picaje/i', $opt['name']);
                        $extra_price = $isFixed ? ((float)$opt['price'] / $qty) : (float)$opt['price'];

                        // IMPORTANTE: el precio extra de una personalización
                        // NO lo lee PrestaShop desde `customization`.`price`
                        // (esa columna existe pero el cálculo nativo del
                        // carrito no la usa) sino desde
                        // `customized_data`.`price` -- la tabla donde vive
                        // cada campo individual de la personalización
                        // (texto/archivo). Apuntamos a la fila concreta por
                        // `id_customization` + `value` para no tocar otros
                        // campos de la misma personalización.
                        //
                        // Usamos "=" y no "+=" a propósito: este hook
                        // (actionCartSave) se dispara varias veces por cada
                        // operación sobre el carrito, así que tiene que ser
                        // idempotente -- fijar siempre el mismo valor
                        // absoluto, nunca ir sumando.
                        Db::getInstance()->execute('
                            UPDATE `' . _DB_PREFIX_ . 'customized_data`
                            SET `price` = ' . (float)$extra_price . '
                            WHERE `id_customization` = ' . (int)$product['id_customization'] . '
                              AND `value` = "' . pSQL($custom['value']) . '"
                        ');
                    }
                }
            }
        }
    }
    public static function getOrCreateCustomField($id_product, $name, $type = 1)
    {
        $db = Db::getInstance();
        $id_product = (int)$id_product;
        $type = (int)$type;

        $sqlSearch = '
            SELECT cf.id_customization_field 
            FROM `' . _DB_PREFIX_ . 'customization_field` cf
            INNER JOIN `' . _DB_PREFIX_ . 'customization_field_lang` cfl 
                ON (cf.id_customization_field = cfl.id_customization_field)
            WHERE cf.id_product = ' . $id_product . ' 
              AND cf.type = ' . $type . ' 
              AND cfl.name = "' . pSQL($name) . '"
        ';

        $field_id = (int)$db->getValue($sqlSearch);

        if ($field_id > 0) {
            return $field_id;
        }

        $db->insert('customization_field', [
            'id_product' => $id_product,
            'type' => $type,
            'required' => 0,
            'is_module' => 1,
            'is_deleted' => 0
        ]);

        $field_id = (int)$db->Insert_ID();

        if ($field_id > 0) {
            $languages = Language::getLanguages(false);
            foreach ($languages as $lang) {
                $db->insert('customization_field_lang', [
                    'id_customization_field' => $field_id,
                    'id_lang' => (int)$lang['id_lang'],
                    'id_shop' => (int)Context::getContext()->shop->id,
                    'name' => pSQL($name)
                ]);
            }

            $db->execute('UPDATE `' . _DB_PREFIX_ . 'product` SET customizable = 1 WHERE id_product = ' . $id_product);
            $db->execute('UPDATE `' . _DB_PREFIX_ . 'product_shop` SET customizable = 1 WHERE id_product = ' . $id_product . ' AND id_shop = ' . (int)Context::getContext()->shop->id);

            return $field_id;
        }

        return false;
    }
    public function hookActionCartSummaryCallbacks($params)
    {
        // Obtener personalizaciones activas en este carrito
        $cart = $this->context->cart;
        if (!$cart->id) {
            return;
        }

        $sql = 'SELECT SUM(cd.price) as total_extra 
                FROM `' . _DB_PREFIX_ . 'customization` c
                INNER JOIN `' . _DB_PREFIX_ . 'customized_data` cd ON (c.id_customization = cd.id_customization)
                WHERE c.id_cart = ' . (int)$cart->id . ' AND c.in_cart = 1';

        $extraPrice = (float)Db::getInstance()->getValue($sql);

        if ($extraPrice > 0) {
            // Impacta el extra en el total del carrito
            return [
                'custom_extra' => $extraPrice
            ];
        }
    }
    public function hookActionCartPresenterDataModifier($params)
    {
        if (empty($params['presentedCart']['products']) || !$this->context->cart->id) {
            return;
        }

        $db = Db::getInstance();
        $idCart = (int)$this->context->cart->id;

        foreach ($params['presentedCart']['products'] as &$product) {
            // BLINDAJE: el tema (detailed-product-line.tpl.php) da por hecho
            // que TODOS los campos de personalización traen una clave
            // 'text' -- comprobado en vivo que eso no es así para los
            // campos de tipo archivo/imagen (los que PrestaShop rellena de
            // forma nativa en $product['customizations'] antes de que se
            // ejecute este hook), y el propio tema lanza un aviso PHP
            // "Undefined array key 'text'" visible en la página del
            // carrito del cliente al intentar leerla. Como ese archivo es
            // del tema y no de este módulo, lo arreglamos aquí: a
            // cualquier campo que ya venga sin 'text' le ponemos una
            // cadena vacía, así el aviso desaparece sin tocar el tema.
            if (!empty($product['customizations']) && is_array($product['customizations'])) {
                foreach ($product['customizations'] as &$customization) {
                    if (empty($customization['fields']) || !is_array($customization['fields'])) {
                        continue;
                    }
                    foreach ($customization['fields'] as &$field) {
                        if (is_array($field) && !isset($field['text'])) {
                            $field['text'] = '';
                        }
                    }
                    unset($field);
                }
                unset($customization);
            }

            if (!isset($product['id_product'])) {
                continue;
            }

            $idProduct = (int)$product['id_product'];

            // Solo los campos de TEXTO (cd.type = 1, Product::CUSTOMIZE_TEXTFIELD)
            // -- los de archivo/imagen (type = 0) ya los muestra PrestaShop
            // de forma nativa como miniatura; si los metiéramos aquí también
            // se vería el hash/nombre de fichero interno como si fuera texto
            // legible, duplicando además la personalización en pantalla.
            $customData = $db->executeS('
                SELECT cd.value
                FROM `' . _DB_PREFIX_ . 'customization` c
                INNER JOIN `' . _DB_PREFIX_ . 'customized_data` cd ON (c.id_customization = cd.id_customization)
                WHERE c.id_cart = ' . $idCart . '
                AND c.id_product = ' . $idProduct . '
                AND c.in_cart = 1
                AND cd.type = 1
            ');

            if (!empty($customData) && is_array($customData)) {
                $fields = [];
                foreach ($customData as $row) {
                    if (!isset($row['value'])) {
                        continue;
                    }
                    $fields[] = [
                        'label' => 'Personalización',
                        'text'  => $row['value'],
                        'type'  => 'text'
                    ];
                }

                if (!empty($fields)) {
                    if (!isset($product['customizations']) || !is_array($product['customizations'])) {
                        $product['customizations'] = [];
                    }
                    $product['customizations'][] = [
                        'fields' => $fields
                    ];
                }
            }
        }
        unset($product);
    }

}