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
        $this->version = '1.0.0';
        $this->author = 'Marcos';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Personalizador de Productos');
        $this->description = $this->l('Permite añadir opciones de personalización, imágenes y recargos en Elementor.');
        $this->ps_versions_compliancy = ['min' => '1.7.0.0', 'max' => _PS_VERSION_];
    }

    /**
     * Lista única de hooks que necesita el módulo. Es la MISMA lista que
     * usan install() y ensureHooksRegistered() a propósito -- así, cuando
     * en el futuro se añada un hook nuevo, basta con añadirlo aquí UNA
     * vez y automáticamente queda cubierto tanto en instalaciones nuevas
     * como en el auto-registro de instalaciones ya existentes (ver el
     * comentario de ensureHooksRegistered más abajo). Antes esta lista
     * estaba duplicada a mano en dos sitios y ensureHooksRegistered() se
     * había quedado corta -- solo comprobaba actionProductAdd y
     * actionProductUpdate, sin incluir actionCartSave ni
     * actionCartPresenterDataModifier, que son justamente los dos hooks
     * que arreglan el aviso "Undefined array key text" en el carrito y el
     * recargo de precio de la personalización. Si el módulo se instaló
     * alguna vez en una versión anterior a que existieran esos dos hooks,
     * y desde entonces solo se han subido zips nuevos (sin desinstalar/
     * reinstalar), esos dos hooks nunca habían quedado registrados en
     * base de datos -- el código que los arregla existía pero nunca se
     * ejecutaba. Con esta lista unificada, la próxima carga de cualquier
     * página del FrontOffice (ver hookDisplayHeader) los registra solos,
     * sin tener que reinstalar el módulo.
     */
    private function getRequiredHooks()
    {
        return [
            'displayProductButtons',
            'displayHeader',
            'actionCartSave',
            'actionCartPresenterDataModifier',
            'actionProductAdd',
            'actionProductUpdate',
        ];
    }

    public function install()
    {
        if (!parent::install()) {
            return false;
        }

        foreach ($this->getRequiredHooks() as $hookName) {
            if (!$this->registerHook($hookName)) {
                return false;
            }
        }

        return Configuration::updateValue('PRODUCT_CUSTOMIZER_ACTIVE', 1)
            && Configuration::updateValue('PRODUCT_CUSTOMIZER_CATEGORIES', '');
    }

    /**
     * Auto-registro de hooks nuevos (o que por lo que sea nunca llegaron a
     * registrarse) en instalaciones YA existentes. Cuando se sube un zip
     * nuevo sobre un módulo ya instalado desde el gestor de módulos,
     * PrestaShop normalmente solo reemplaza los archivos -- NO vuelve a
     * ejecutar install(), así que un hook que falte en base de datos
     * nunca quedaría registrado a menos que el usuario desinstale y
     * vuelva a instalar el módulo desde cero. Para no depender de eso,
     * comprobamos y registramos aquí (se ejecuta en cada carga de página
     * de FrontOffice mientras el módulo esté activo, ver hookDisplayHeader,
     * y también al abrir la configuración del módulo en el back office,
     * ver getContent) cualquier hook de getRequiredHooks() que falte.
     */
    private function ensureHooksRegistered()
    {
        foreach ($this->getRequiredHooks() as $hookName) {
            if ($this->isRegisteredInHook($hookName)) {
                continue;
            }

            // BUG ENCONTRADO EN VIVO (tumbó la web entera): esta función se
            // ejecuta en CADA carga de página del FrontOffice (ver
            // hookDisplayHeader), y el propio widget del módulo dispara
            // varias peticiones AJAX casi a la vez (guardar personalización,
            // añadir al carrito, consultar el carrito...). Si dos peticiones
            // llegan lo bastante próximas, las dos pueden pasar el
            // isRegisteredInHook() de arriba como "false" ANTES de que la
            // primera termine de insertar la fila -- y entonces las dos
            // intentan registerHook() para el mismo hook. La segunda choca
            // con la clave primaria (id_module, id_hook, id_shop) que la
            // primera ya insertó una fracción de segundo antes, y
            // registerHook() deja escapar una PrestaShopDatabaseException
            // sin capturar -- eso es lo que devolvía un error fatal en TODA
            // página del front, no solo en la del producto.
            //
            // Como el objetivo de esta función es únicamente "que el hook
            // quede registrado" -- y si el error es justo ese duplicado,
            // el hook YA está registrado, que es exactamente lo que
            // queríamos -- capturamos cualquier fallo aquí y jamás dejamos
            // que tumbe el renderizado de la página. Si el fallo NO fuera
            // ese duplicado benigno (por lo que sea el hook sigue sin
            // registrarse), lo dejamos anotado en el log de PrestaShop para
            // poder diagnosticarlo, pero tampoco en ese caso interrumpimos
            // la página.
            try {
                $this->registerHook($hookName);
            } catch (\Throwable $e) {
                if (!$this->isRegisteredInHook($hookName)) {
                    if (class_exists('PrestaShopLogger')) {
                        PrestaShopLogger::addLog(
                            'ProductCustomizer: fallo registrando el hook "' . $hookName . '": ' . $e->getMessage(),
                            3
                        );
                    }
                }
            }
        }
    }

    public function uninstall()
    {
        return Configuration::deleteByName('PRODUCT_CUSTOMIZER_ACTIVE')
            && Configuration::deleteByName('PRODUCT_CUSTOMIZER_CATEGORIES')
            && parent::uninstall();
    }

    public function getContent()
    {
        $this->ensureHooksRegistered();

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

        $this->ensureHooksRegistered();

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

        // Asegurar que existan los DOS campos de personalización nativos
        // (archivo + texto) para este producto -- ver
        // ensureCustomizationFields() más abajo.
        if ($id_product > 0) {
            $this->ensureCustomizationFields($id_product);
        }

        return $this->renderCustomWidget($params);
    }

    /**
     * Crea automáticamente los DOS campos de personalización nativos que
     * necesita el widget (uno de tipo Archivo -- "Personalización
     * Logotipo" -- y uno de tipo Texto -- "Material personalización",
     * ambos NO requeridos), pero SOLO si el producto no tiene todavía
     * NINGÚN campo de personalización propio.
     *
     * IMPORTANTE (respetar lo que ya existe): si el producto ya tiene
     * cualquier campo de personalización activo -- sea de este módulo, de
     * una configuración manual anterior, o de cualquier otro origen -- no
     * se toca nada. Esta función solo actúa sobre productos que arrancan
     * completamente en blanco, nunca reemplaza ni añade campos junto a
     * los que ya existan.
     *
     * Se llama desde dos sitios:
     *  1. hookDisplayProductButtons -- red de seguridad de siempre, por si
     *     un producto llega a mostrarse en la ficha sin haber pasado por
     *     el punto 2 (por ejemplo, productos que ya existían antes de
     *     instalar esta versión del módulo).
     *  2. hookActionProductAdd / hookActionProductUpdate -- para que un
     *     producto nuevo (o recién editado/asignado a una categoría
     *     permitida) quede listo desde el back office, sin depender de
     *     que un cliente visite antes la ficha.
     */
    private function ensureCustomizationFields($id_product)
    {
        $id_product = (int)$id_product;
        if (!$id_product) {
            return;
        }

        $product = new Product($id_product);
        if (!Validate::isLoadedObject($product)) {
            return;
        }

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

        if ($hasActiveField) {
            return; // ya tiene campos propios -- no se toca
        }

        $languages = Language::getLanguages(false);

        $makeLabels = function ($text) use ($languages) {
            $labels = [];
            foreach ($languages as $lang) {
                $labels[(int)$lang['id_lang']] = $text;
            }
            return $labels;
        };

        $fileField = new CustomizationField();
        $fileField->id_product = $id_product;
        $fileField->type = Product::CUSTOMIZE_FILE;
        $fileField->required = false;
        $fileField->is_deleted = false;
        $fileField->name = $makeLabels('Personalización Logotipo');
        $fileSaved = $fileField->save();

        $textField = new CustomizationField();
        $textField->id_product = $id_product;
        $textField->type = Product::CUSTOMIZE_TEXTFIELD;
        $textField->required = false;
        $textField->is_deleted = false;
        $textField->name = $makeLabels('Material personalización');
        $textSaved = $textField->save();

        if ($fileSaved || $textSaved) {
            $product->customizable = 1;
            if ($fileSaved) {
                $product->uploadable_files = (int)$product->uploadable_files + 1;
            }
            if ($textSaved) {
                $product->text_fields = (int)$product->text_fields + 1;
            }
            $product->save();
        }
    }

    /**
     * Producto nuevo creado en el back office. Si cae dentro de una
     * categoría permitida (ver PRODUCT_CUSTOMIZER_CATEGORIES /
     * isProductAllowed) y todavía no tiene campos de personalización
     * propios, le añadimos los dos campos automáticamente -- así no hace
     * falta configurarlos a mano producto por producto.
     *
     * NOTA sobre el orden de guardado: según la versión de PrestaShop, las
     * categorías del producto pueden guardarse justo antes o justo
     * después de que se dispare este hook al crear un producto totalmente
     * nuevo. Si en el momento de la creación las categorías aún no están
     * guardadas, isProductAllowed() no lo detectará todavía -- por eso
     * también nos enganchamos a actionProductUpdate: en cuanto el
     * producto se guarde una vez más (algo casi seguro al terminar de
     * configurarlo), se aplicará entonces sin falta.
     */
    public function hookActionProductAdd($params)
    {
        $this->autoProvisionFromHookParams($params);
    }

    public function hookActionProductUpdate($params)
    {
        $this->autoProvisionFromHookParams($params);
    }

    private function autoProvisionFromHookParams($params)
    {
        if (!Configuration::get('PRODUCT_CUSTOMIZER_ACTIVE', 1)) {
            return;
        }

        $id_product = 0;
        if (isset($params['id_product'])) {
            $id_product = (int)$params['id_product'];
        } elseif (isset($params['product'])) {
            if (is_object($params['product']) && isset($params['product']->id)) {
                $id_product = (int)$params['product']->id;
            } elseif (is_array($params['product']) && isset($params['product']['id_product'])) {
                $id_product = (int)$params['product']['id_product'];
            }
        }

        if ($id_product <= 0) {
            return;
        }

        if (!self::isProductAllowed($id_product)) {
            return;
        }

        $this->ensureCustomizationFields($id_product);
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

                    if (stripos($custom['value'], $opt['name']) !== false) {
                        // ACLARADO EXPLÍCITAMENTE POR EL CLIENTE: ninguna
                        // técnica es un coste fijo por pedido -- TODAS
                        // (incluidas "Pantalla para serigrafía" y "Picaje
                        // para bordados") se multiplican por la cantidad de
                        // unidades. Antes estas dos se guardaban YA
                        // DIVIDIDAS entre la cantidad para que, al
                        // multiplicarlas de nuevo por esa misma cantidad en
                        // el cálculo nativo del precio, el resultado fuera
                        // un importe fijo -- eso es justo lo que se ha
                        // quitado (y se ha quitado igual en el JS de
                        // displayProductButtons.tpl, ver computeExtra). El
                        // mecanismo nativo de PrestaShop para el precio de
                        // una personalización (customized_data.price,
                        // sumado por Customization::getCustomizationPrice()
                        // dentro de Product::priceCalculation()) trata este
                        // valor como un extra POR UNIDAD que luego se
                        // multiplica por la cantidad al calcular el total --
                        // así que basta con guardar el precio de la técnica
                        // tal cual.
                        $extra_price = (float)$opt['price'];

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

                        // DIAGNÓSTICO TEMPORAL: no podemos ver en directo la
                        // base de datos del cliente, así que dejamos aquí un
                        // rastro visible en Parámetros Avanzados > Registro
                        // de errores del back office. Con esto se puede
                        // confirmar, sin adivinar, si el hook se ejecuta, si
                        // encuentra la técnica dentro del texto guardado, y
                        // cuántas filas ha tocado realmente la actualización
                        // (0 filas = el UPDATE no encontró ninguna fila con
                        // ese id_customization + value exactos, la causa más
                        // probable si el precio sigue sin aplicarse).
                        $this->debugLog(sprintf(
                            'actionCartSave: id_customization=%d value="%s" -> técnica "%s" detectada. qty=%d, price fijado=%.2f, filas afectadas=%d',
                            (int)$product['id_customization'],
                            $custom['value'],
                            $opt['name'],
                            $qty,
                            $extra_price,
                            (int)Db::getInstance()->Affected_rows()
                        ));
                    }
                }
            }
        }
    }

    /**
     * Log visible en el back office (Parámetros Avanzados > Registro de
     * errores) -- únicamente para poder diagnosticar en remoto lo que pasa
     * en la base de datos real del cliente sin necesidad de acceso directo
     * a ella. Quitar estas llamadas (o esta función) una vez confirmado que
     * el precio se aplica correctamente en el carrito.
     */
    private function debugLog($message)
    {
        if (class_exists('PrestaShopLogger')) {
            PrestaShopLogger::addLog('ProductCustomizer: ' . $message, 1);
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
            // 'text'. La primera versión de este arreglo asumía que esos
            // campos siempre cuelgan de $customization['fields'] (la misma
            // forma con la que este módulo construye SUS propios campos más
            // abajo) -- pero comprobado en vivo que el aviso "Undefined
            // array key text" seguía saliendo igual con eso puesto, señal de
            // que los campos que PrestaShop rellena de forma NATIVA (antes
            // de que se ejecute este hook) NO están anidados bajo esa misma
            // clave, sino con otra forma que puede variar según la versión.
            // En vez de perseguir el nombre exacto, recorremos TODO el árbol
            // de 'customizations' y arreglamos cualquier array con pinta de
            // "campo de personalización" (por traer 'value' y/o 'type',
            // las claves nativas de PrestaShop) al que le falte 'text' --
            // sea cual sea su nivel de anidación o el nombre de la clave
            // que lo contiene. Como ese archivo es del tema y no de este
            // módulo, lo arreglamos aquí sin tocarlo.
            if (!empty($product['customizations']) && is_array($product['customizations'])) {
                $this->ensureTextKeyRecursive($product['customizations']);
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
                        'value' => $row['value'],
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

    /**
     * Recorre recursivamente cualquier array dentro de $node y, en cada
     * array que "parece" un campo de personalización (trae 'value' y/o
     * 'type' -- las claves nativas de PrestaShop para el contenido y el
     * tipo de un campo) pero le falta 'text' -- la clave que el tema da
     * por hecho que SIEMPRE existe -- se la añade (copiando 'value' si lo
     * hay, cadena vacía si no). Se usa para blindar
     * hookActionCartPresenterDataModifier() sin tener que acertar la forma
     * EXACTA en la que esta versión de PrestaShop / este tema anidan los
     * campos nativos dentro de $product['customizations'] (ver el
     * comentario junto a su uso).
     */
    private function ensureTextKeyRecursive(&$node)
    {
        if (!is_array($node)) {
            return;
        }

        $looksLikeField = array_key_exists('value', $node) || array_key_exists('type', $node);
        if ($looksLikeField && !array_key_exists('text', $node)) {
            $node['text'] = array_key_exists('value', $node) ? $node['value'] : '';
        }

        foreach ($node as &$child) {
            if (is_array($child)) {
                $this->ensureTextKeyRecursive($child);
            }
        }
        unset($child);
    }

}