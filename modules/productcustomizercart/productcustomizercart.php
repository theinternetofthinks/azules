<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Módulo INDEPENDIENTE de productcustomizer. Ese otro módulo pinta el
 * widget de personalización (técnica + logotipo) en la FICHA de producto,
 * integrado con Elementor/Creative Elements. Este módulo hace lo mismo
 * pero SOLO en la página del CARRITO -- añadir personalización a una
 * línea que ya está en el carrito sin personalizar -- y no depende de
 * Elementor para nada, porque la página del carrito de este tema
 * (azuleslayouts) es una plantilla Smarty normal, no un canvas de
 * Elementor.
 *
 * Guarda su PROPIA restricción de categorías (PCC_CATEGORIES), separada
 * de la del otro módulo -- puedes permitir la personalización desde el
 * carrito en categorías distintas a las de la ficha de producto si
 * quieres.
 */
class ProductCustomizerCart extends Module
{
    public function __construct()
    {
        $this->name = 'productcustomizercart';
        $this->tab = 'front_office_features';
        $this->version = '1.1.0';
        $this->author = 'Marcos';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Personalizador del Carrito');
        $this->description = $this->l('Añade personalización (técnica + logotipo) directamente desde el carrito.');
        $this->ps_versions_compliancy = ['min' => '1.7.0.0', 'max' => _PS_VERSION_];
    }

    /**
     * Misma idea que en productcustomizer: una única lista de hooks,
     * compartida por install() y ensureHooksRegistered(), para que un hook
     * nuevo que se añada en el futuro quede cubierto también en
     * instalaciones ya existentes con solo subir un zip nuevo.
     */
    private function getRequiredHooks()
    {
        return [
            'displayHeader',
            'displayPccCartTrigger',
            'displayPccCartEditRemove',
            'actionCartPresenterDataModifier',
            'actionCartSave',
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

        $ok = Configuration::updateValue('PCC_ACTIVE', 1)
            && Configuration::updateValue('PCC_CATEGORIES', '')
            && Configuration::updateValue('PCC_FEE_PICAJE_ID', 0)
            && Configuration::updateValue('PCC_FEE_PANTALLA_ID', 0);

        // Crea (o reutiliza) los dos productos ocultos de "cargo único".
        // Si falla algo aquí NO se aborta la instalación: se reintenta al
        // abrir la configuración del módulo y al cargar el carrito.
        $this->ensureFeeProducts();

        return $ok;
    }

    /**
     * Auto-registro de hooks en instalaciones ya existentes (ver el
     * comentario largo de la misma función en productcustomizer.php --
     * misma razón exacta: subir un zip nuevo no vuelve a ejecutar
     * install(), así que un hook añadido en una versión posterior no
     * quedaría nunca registrado sin esto). Con try/catch para blindarse
     * ante el mismo choque de claves duplicadas por peticiones
     * concurrentes que ya causó una caída completa del sitio con el otro
     * módulo -- ver el historial de esa función.
     */
    private function ensureHooksRegistered()
    {
        foreach ($this->getRequiredHooks() as $hookName) {
            if ($this->isRegisteredInHook($hookName)) {
                continue;
            }
            try {
                $this->registerHook($hookName);
            } catch (\Throwable $e) {
                if (!$this->isRegisteredInHook($hookName) && class_exists('PrestaShopLogger')) {
                    PrestaShopLogger::addLog(
                        'ProductCustomizerCart: fallo registrando el hook "' . $hookName . '": ' . $e->getMessage(),
                        3
                    );
                }
            }
        }
    }

    public function uninstall()
    {
        return Configuration::deleteByName('PCC_ACTIVE')
            && Configuration::deleteByName('PCC_CATEGORIES')
            && Configuration::deleteByName('PCC_FEE_PICAJE_ID')
            && Configuration::deleteByName('PCC_FEE_PANTALLA_ID')
            && Configuration::deleteByName('PCC_FEE_LAST_ERROR')
            && parent::uninstall();
    }

    public function getContent()
    {
        $this->ensureHooksRegistered();
        $feeErrors = $this->ensureFeeProducts();

        $output = '';

        // Estado de los productos de cargo único (Picaje / Pantalla): se
        // crean solos; si no se ha podido, aquí se ve el motivo.
        if (!empty($feeErrors)) {
            foreach ($feeErrors as $feeKey => $feeMsg) {
                $defs = $this->getFeeDefinitions();
                $output .= $this->displayError(
                    sprintf($this->l('No se ha podido crear el producto de cargo "%1$s": %2$s'), $defs[$feeKey]['name'], $feeMsg)
                );
            }
        }

        if (Tools::isSubmit('submitProductCustomizerCart')) {
            $active = (int)Tools::getValue('PCC_ACTIVE');
            $categories = Tools::getValue('PCC_CATEGORIES');

            if (is_array($categories)) {
                $categories = implode(',', array_map('intval', $categories));
            } else {
                $categories = '';
            }

            Configuration::updateValue('PCC_ACTIVE', $active);
            Configuration::updateValue('PCC_CATEGORIES', $categories);

            $output .= $this->displayConfirmation($this->l('Configuración guardada correctamente.'));
        }

        return $output . $this->renderForm();
    }

    public function renderForm()
    {
        $selected_categories = explode(',', Configuration::get('PCC_CATEGORIES', ''));

        $fields_form = [
            'form' => [
                'legend' => [
                    'title' => $this->l('Ajustes del Personalizador del Carrito'),
                    'icon' => 'icon-cogs',
                ],
                'input' => [
                    [
                        'type' => 'switch',
                        'label' => $this->l('Activar Módulo'),
                        'name' => 'PCC_ACTIVE',
                        'is_bool' => true,
                        'desc' => $this->l('Habilita o deshabilita el botón "Añadir personalización" en el carrito.'),
                        'values' => [
                            ['id' => 'active_on', 'value' => 1, 'label' => $this->l('Sí')],
                            ['id' => 'active_off', 'value' => 0, 'label' => $this->l('No')],
                        ],
                    ],
                    [
                        'type' => 'categories',
                        'label' => $this->l('Categorías permitidas'),
                        'name' => 'PCC_CATEGORIES',
                        'desc' => $this->l('Selecciona en qué categorías se puede personalizar desde el carrito. Si dejas TODAS desmarcadas, se permite en todos los productos.'),
                        'tree' => [
                            'id' => 'categories-tree',
                            'selected_categories' => $selected_categories,
                            'use_search' => true,
                            'use_checkbox' => true,
                        ],
                    ],
                ],
                'submit' => [
                    'title' => $this->l('Guardar Configuración'),
                    'class' => 'btn btn-default pull-right',
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->show_toolbar = false;
        $helper->table = $this->table;
        $lang = new Language((int)Configuration::get('PS_LANG_DEFAULT'));
        $helper->default_form_language = $lang->id;
        $helper->allow_employee_form_lang = Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG') ? Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG') : 0;
        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submitProductCustomizerCart';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false) . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');

        $helper->fields_value['PCC_ACTIVE'] = Configuration::get('PCC_ACTIVE', 1);

        return $helper->generateForm([$fields_form]);
    }

    /**
     * Lista de técnicas y precios -- misma información que
     * ProductCustomizer::getCustomOptionsList() (ficha de producto). Se
     * mantiene aquí como copia propia a propósito para que este módulo
     * pueda funcionar de forma independiente, sin depender de que el otro
     * módulo esté instalado. OJO: si cambias un precio en un sitio,
     * cámbialo también aquí para que ambos flujos cobren lo mismo por la
     * misma técnica.
     */
    public function getCustomOptionsList()
    {
        // "Pantalla para serigrafía" y "Picaje para bordados" YA NO son
        // técnicas elegibles: ahora son cargos únicos (35 € + IVA) que se
        // añaden al carrito como producto aparte cuando el cliente marca
        // "primera vez" en Bordado (-> Picaje) o Serigrafía (-> Pantalla).
        // La clave 'fee' enlaza cada técnica con su cargo (ver
        // getFeeDefinitions()).
        return [
            3 => ['id' => 3, 'name' => 'Vinilo personalizado', 'price' => 4.50, 'min' => 1, 'fee' => null],
            4 => ['id' => 4, 'name' => 'Bordado de prenda de pecho', 'price' => 4.50, 'min' => 10, 'fee' => 'picaje'],
            5 => ['id' => 5, 'name' => 'Serigrafía de logotipo', 'price' => 1.50, 'min' => 10, 'fee' => 'pantalla'],
        ];
    }

    /**
     * Cargos únicos "primera vez". El PRECIO no está en el código: sale del
     * producto cuyo ID se configura en el módulo (35 € sin IVA + la regla
     * de IVA de ese producto), así que si algún día cambia el importe o el
     * IVA basta con editar ese producto.
     */
    public function getFeeDefinitions()
    {
        return [
            'picaje' => ['name' => 'Picaje para bordados', 'config' => 'PCC_FEE_PICAJE_ID', 'default_price' => 35.00],
            'pantalla' => ['name' => 'Pantalla para serigrafía', 'config' => 'PCC_FEE_PANTALLA_ID', 'default_price' => 35.00],
        ];
    }

    /**
     * Garantiza que existen los dos productos ocultos de "cargo único"
     * (Picaje para bordados / Pantalla para serigrafía). Si ya hay un
     * producto con ese nombre lo reutiliza; si no, lo crea. Se llama SOLO
     * desde el panel de administración (instalar / abrir la configuración
     * del módulo): crear productos desde la parte pública de la tienda
     * falla (no hay empleado en el contexto). Devuelve los errores
     * encontrados, por clave, para poder mostrarlos en la configuración.
     */
    /**
     * ID del producto de cargo de una clave (picaje/pantalla). Usa el ID
     * guardado si el producto sigue existiendo; si no, lo busca por nombre
     * (sin distinguir mayúsculas) en el catálogo y lo memoriza. Solo lee:
     * no crea nada, así que es seguro desde la tienda. Devuelve 0 si no hay.
     */
    public function resolveFeeProductId($key)
    {
        $defs = $this->getFeeDefinitions();
        if (!isset($defs[$key])) {
            return 0;
        }
        static $cache = [];
        if (isset($cache[$key])) {
            return $cache[$key];
        }

        $id = (int)Configuration::get($defs[$key]['config'], 0);
        if ($id > 0 && Validate::isLoadedObject(new Product($id))) {
            return $cache[$key] = $id;
        }

        $found = (int)Db::getInstance()->getValue('
            SELECT p.id_product
            FROM `' . _DB_PREFIX_ . 'product` p
            INNER JOIN `' . _DB_PREFIX_ . 'product_lang` pl ON (pl.id_product = p.id_product)
            WHERE LOWER(TRIM(pl.name)) = "' . pSQL(Tools::strtolower($defs[$key]['name'])) . '"
            ORDER BY p.active DESC, p.id_product ASC
        ');
        if ($found > 0 && Validate::isLoadedObject(new Product($found))) {
            Configuration::updateValue($defs[$key]['config'], $found);
            return $cache[$key] = $found;
        }

        return $cache[$key] = 0;
    }

    /**
     * (ver arriba) Crea los productos de cargo que falten.
     */
    public function ensureFeeProducts()
    {
        $errors = [];

        foreach ($this->getFeeDefinitions() as $key => $def) {
            if ($this->resolveFeeProductId($key) > 0) {
                continue;
            }

            $err = '';
            $newId = $this->createFeeProduct($def['name'], $err);
            if ($newId > 0) {
                Configuration::updateValue($def['config'], $newId);
            } else {
                $errors[$key] = $err !== '' ? $err : 'error desconocido';
            }
        }

        Configuration::updateValue('PCC_FEE_LAST_ERROR', $errors ? json_encode($errors) : '');

        return $errors;
    }

    private function createFeeProduct($name, &$error)
    {
        // 1) ¿Ya existe un producto con ese nombre (p. ej. creado en un
        //    intento anterior)? Se reutiliza en vez de duplicarlo.
        $existing = (int)Db::getInstance()->getValue('
            SELECT p.id_product
            FROM `' . _DB_PREFIX_ . 'product` p
            INNER JOIN `' . _DB_PREFIX_ . 'product_lang` pl ON (pl.id_product = p.id_product)
            WHERE pl.name = "' . pSQL($name) . '"
            ORDER BY p.id_product ASC
        ');
        if ($existing > 0) {
            return $existing;
        }

        // 2) Crear el producto.
        try {
            $homeCat = (int)Configuration::get('PS_HOME_CATEGORY');

            $product = new Product();
            foreach (Language::getLanguages(false) as $lang) {
                $product->name[(int)$lang['id_lang']] = $name;
                $product->link_rewrite[(int)$lang['id_lang']] = Tools::str2url($name);
            }
            $product->price = 35.00; // sin IVA
            $product->id_tax_rules_group = $this->guessTaxRulesGroup();
            $product->id_category_default = $homeCat;
            $product->active = 1;
            $product->visibility = 'none';
            $product->available_for_order = 1;
            $product->show_price = 1;
            $product->online_only = 0;
            $product->minimal_quantity = 1;
            $product->condition = 'new';
            $product->indexed = 0;

            if (!$product->add()) {
                $error = 'Product::add() devolvió false';
                return 0;
            }
        } catch (\Throwable $e) {
            $error = 'crear producto: ' . $e->getMessage();
            if (class_exists('PrestaShopLogger')) {
                PrestaShopLogger::addLog('ProductCustomizerCart: ' . $error, 3);
            }
            return 0;
        }

        // 3) El producto YA existe: lo que falle a partir de aquí no debe
        //    perderlo (si no, cada intento dejaría un producto huérfano).
        $id = (int)$product->id;
        try {
            $product->addToCategories([$homeCat]);
        } catch (\Throwable $e) {
            $error .= ' | categorías: ' . $e->getMessage();
        }
        try {
            StockAvailable::setProductOutOfStock($id, 1);
            StockAvailable::setQuantity($id, 0, 99999);
        } catch (\Throwable $e) {
            $error .= ' | stock: ' . $e->getMessage();
        }

        return $id;
    }

    /**
     * Regla de IVA para los productos de cargo: la más usada por los
     * productos de la tienda (en España, el 21 %). Se puede cambiar luego
     * editando el producto.
     */
    private function guessTaxRulesGroup()
    {
        return (int)Db::getInstance()->getValue('
            SELECT id_tax_rules_group
            FROM `' . _DB_PREFIX_ . 'product_shop`
            WHERE id_shop = ' . (int)$this->context->shop->id . '
              AND id_tax_rules_group > 0
            GROUP BY id_tax_rules_group
            ORDER BY COUNT(*) DESC
            LIMIT 1
        ');
    }

    /**
     * Info del cargo único asociado a una técnica, o null si esa técnica
     * no tiene cargo o el producto del cargo no está configurado/existe.
     * Devuelve: key, name, id_product, price (sin IVA).
     */
    public function getFeeForOption($optionId)
    {
        $options = $this->getCustomOptionsList();
        if (!isset($options[$optionId]) || empty($options[$optionId]['fee'])) {
            return null;
        }

        $defs = $this->getFeeDefinitions();
        $key = $options[$optionId]['fee'];
        if (!isset($defs[$key])) {
            return null;
        }

        // La pregunta "¿primera vez?" se muestra siempre en las técnicas con
        // cargo; el producto del cargo solo hace falta para cobrarlo. Si aún
        // no existe, se enseña el importe por defecto y 'available' = false.
        $idProduct = $this->resolveFeeProductId($key);
        $available = $idProduct > 0;
        $price = $available
            ? (float)Product::getPriceStatic($idProduct, false, null, 6)
            : (float)$defs[$key]['default_price'];

        return [
            'key' => $key,
            'name' => $defs[$key]['name'],
            'id_product' => $available ? $idProduct : 0,
            'price' => $price,
            'available' => $available,
        ];
    }

    /** [id_product => key] de los productos "cargo único" configurados. */
    public static function getFeeProductIds()
    {
        $map = [];
        $instance = Module::getInstanceByName('productcustomizercart');
        if (!$instance) {
            return $map;
        }
        foreach ($instance->getFeeDefinitions() as $key => $def) {
            $id = $instance->resolveFeeProductId($key);
            if ($id > 0) {
                $map[$id] = $key;
            }
        }
        return $map;
    }

    /** Formatea un importe con la moneda actual (compatible PS 8/9). */
    private function formatMoney($amount)
    {
        try {
            $locale = $this->context->getCurrentLocale();
            if ($locale && isset($this->context->currency->iso_code)) {
                return $locale->formatPrice((float)$amount, $this->context->currency->iso_code);
            }
        } catch (\Throwable $e) {
            // cae al formato manual
        }
        return number_format((float)$amount, 2, ',', '.') . ' €';
    }

    public function hookDisplayHeader()
    {
        if (!Configuration::get('PCC_ACTIVE', 1)) {
            return;
        }

        $this->ensureHooksRegistered();

        // Solo cargamos JS/CSS cuando la página actual es de verdad el
        // carrito -- comprobado en vivo contra test.azulesdevergara.com
        // que esta página la sirve el CartController nativo del tema
        // (plantilla checkout/cart.tpl), no un canvas de Elementor, así
        // que no hace falta nada especial para Elementor/CE aquí.
        if (!$this->isCartController()) {
            return;
        }

        $this->context->controller->addCSS($this->_path . 'views/css/productcustomizercart.css', 'all');
        $this->context->controller->addJS($this->_path . 'views/js/productcustomizercart.js');

        try {
            $ajax_url = $this->context->link->getModuleLink($this->name, 'custom', [], true);
        } catch (Exception $e) {
            $ajax_url = '';
        }

        // Media::addJsDef() expone estos datos como variables JS globales
        // ya escapadas correctamente.
        // Cada técnica lleva (si procede) los datos de su cargo "primera
        // vez" -- nombre e importe sin IVA -- para pintar la casilla.
        $jsOptions = [];
        foreach ($this->getCustomOptionsList() as $opt) {
            $fee = $this->getFeeForOption($opt['id']);
            $opt['fee'] = $fee ? ['name' => $fee['name'], 'price' => $fee['price'], 'available' => $fee['available']] : null;
            $jsOptions[] = $opt;
        }

        // Mínimo de unidades (Bordado / Serigrafía): ya NO se mira la
        // cantidad de una sola línea, sino el TOTAL de unidades del carrito
        // de productos de las categorías personalizables (PCC_CATEGORIES).
        $minInfo = ['eligible_qty' => 0, 'min_required' => 0];
        try {
            if (isset($this->context->cart) && Validate::isLoadedObject($this->context->cart)) {
                $minInfo = $this->getCartMinInfo($this->context->cart);
            }
        } catch (\Throwable $e) {
            // sin datos: el JS los pedirá con action=sync
        }

        Media::addJsDef([
            'productCustomizerCartOptions' => $jsOptions,
            'productCustomizerCartAjaxUrl' => $ajax_url,
            'productCustomizerCartEligibleQty' => (int)$minInfo['eligible_qty'],
            'productCustomizerCartMinRequired' => (int)$minInfo['min_required'],
        ]);
    }

    /**
     * Regla de mínimo GLOBAL del carrito (v1.1.0):
     *  - eligible_qty: suma de unidades de TODAS las líneas del carrito
     *    (personalizadas o no) cuyo producto está en las categorías
     *    personalizables de este módulo (PCC_CATEGORIES; sin categorías
     *    marcadas = todos los productos). Las líneas de cargo único
     *    (Picaje / Pantalla) no cuentan.
     *  - min_required: el mayor 'min' de las técnicas ya aplicadas en el
     *    carrito (10 si hay algún Bordado o Serigrafía, 0 si no hay
     *    personalizaciones con mínimo).
     * Así, 4 polos + 6 camisetas de categorías personalizables = 10, y se
     * puede bordar/serigrafiar cualquiera de esas líneas.
     */
    public function getCartMinInfo($cart)
    {
        $info = ['eligible_qty' => 0, 'min_required' => 0];
        if (!$cart || !$cart->id) {
            return $info;
        }

        $feeIds = self::getFeeProductIds();
        $options = $this->getCustomOptionsList();
        $allowedCache = [];

        foreach ($cart->getProducts() as $line) {
            $idProduct = (int)$line['id_product'];
            if (isset($feeIds[$idProduct])) {
                continue;
            }
            if (!isset($allowedCache[$idProduct])) {
                $allowedCache[$idProduct] = self::isCategoryAllowed($idProduct);
            }
            if ($allowedCache[$idProduct]) {
                $info['eligible_qty'] += (int)$line['cart_quantity'];
            }
            if (!empty($line['id_customization'])) {
                $parsed = $this->parseCustomizationText(
                    $this->getLineCustomizationText($cart, $idProduct, (int)$line['id_customization'])
                );
                if ($parsed['option'] && (int)$parsed['option']['min'] > $info['min_required']) {
                    $info['min_required'] = (int)$parsed['option']['min'];
                }
            }
        }

        return $info;
    }

    /**
     * true solo cuando el controlador actual es el del carrito (página
     * carrito?action=show). Así el JS/CSS de este módulo no se carga en
     * ninguna otra página de la tienda.
     */
    private function isCartController()
    {
        return isset($this->context->controller) && $this->context->controller instanceof CartController;
    }

    /**
     * Restricción de categorías propia de ESTE módulo (PCC_CATEGORIES) --
     * deliberadamente independiente de PRODUCT_CUSTOMIZER_CATEGORIES (la
     * de la ficha de producto). Mismo criterio: sin categorías marcadas =
     * permitido en todos los productos.
     */
    public static function isCategoryAllowed($id_product)
    {
        $allowed_cats = Configuration::get('PCC_CATEGORIES', '');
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

    /**
     * Igual que ProductCustomizer::getOrCreateCustomField() -- copia
     * propia por el mismo motivo de independencia explicado más arriba.
     * Busca (o crea) el campo de personalización de tipo texto/archivo
     * para un producto dado.
     */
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
            'is_deleted' => 0,
        ]);

        $field_id = (int)$db->Insert_ID();

        if ($field_id > 0) {
            $languages = Language::getLanguages(false);
            foreach ($languages as $lang) {
                $db->insert('customization_field_lang', [
                    'id_customization_field' => $field_id,
                    'id_lang' => (int)$lang['id_lang'],
                    'id_shop' => (int)Context::getContext()->shop->id,
                    'name' => pSQL($name),
                ]);
            }

            $db->execute('UPDATE `' . _DB_PREFIX_ . 'product` SET customizable = 1 WHERE id_product = ' . $id_product);
            $db->execute('UPDATE `' . _DB_PREFIX_ . 'product_shop` SET customizable = 1 WHERE id_product = ' . $id_product . ' AND id_shop = ' . (int)Context::getContext()->shop->id);

            return $field_id;
        }

        return false;
    }

    /**
     * NOTA IMPORTANTE (dejar este comentario): se comprobó en vivo, con
     * varias reinstalaciones limpias del módulo (sin ningún error de
     * registro de hooks), que este hook -- actionCartPresenterDataModifier
     * -- sencillamente NO se está invocando nunca en la página del
     * carrito de esta tienda/tema/versión de PrestaShop, aunque está bien
     * registrado. Por eso el enlace "Añadir personalización" ya NO
     * depende de ningún dato que este hook intente inyectar en $product
     * (esa vía -- la clave pcc_allowed -- se ha eliminado). Este hook se
     * conserva solo para el arreglo defensivo del aviso "Undefined array
     * key text" y el desglose de texto de personalizaciones existentes;
     * si en esta tienda tampoco llega a ejecutarse nunca, no pasa nada,
     * porque la plantilla ya comprueba $field.type=='text' antes de leer
     * $field.text de todos modos.
     */
    public function hookActionCartPresenterDataModifier($params)
    {
        if (!Configuration::get('PCC_ACTIVE', 1)) {
            return;
        }

        if (empty($params['presentedCart']['products']) || !$this->context->cart->id) {
            return;
        }

        $db = Db::getInstance();
        $idCart = (int)$this->context->cart->id;

        foreach ($params['presentedCart']['products'] as &$product) {
            if (!empty($product['customizations']) && is_array($product['customizations'])) {
                $this->ensureTextKeyRecursive($product['customizations']);
            }

            if (!isset($product['id_product'])) {
                continue;
            }

            $idProduct = (int)$product['id_product'];

            // BUG ENCONTRADO Y CORREGIDO: esta consulta filtraba solo por
            // id_cart + id_product, así que si el MISMO producto tenía dos
            // líneas en el carrito (una personalizada con id_customization=N
            // y otra normal, sin personalizar, con id_customization=0 -- por
            // ejemplo porque el cliente lo añadió dos veces, o porque quedó
            // una personalización de una prueba anterior en el mismo
            // carrito), esta consulta encontraba el texto de LA OTRA línea
            // (la sí-personalizada) y lo enganchaba también en la línea SIN
            // personalizar. Eso hacía que $product.customizations|count
            // fuera > 0 para la línea normal, así que la plantilla entraba
            // en la rama {if isset($product.customizations)...} en vez de
            // {elseif !empty($product.pcc_allowed)} -- y por eso el enlace
            // "Añadir personalización" no aparecía nunca en esa línea,
            // aunque pcc_allowed sí estuviera correctamente a true. Se
            // arregla filtrando también por el id_customization exacto de
            // ESTA línea concreta (0 en una línea sin personalizar, que no
            // puede coincidir con ningún id_customization real, siempre >0).
            $idCustomizationLine = (int)($product['id_customization'] ?? 0);

            // Solo los campos de TEXTO (cd.type = 1) -- los de archivo/
            // imagen (type = 0) ya los muestra PrestaShop de forma nativa
            // como miniatura.
            $customData = [];
            if ($idCustomizationLine > 0) {
                $customData = $db->executeS('
                    SELECT cd.value
                    FROM `' . _DB_PREFIX_ . 'customization` c
                    INNER JOIN `' . _DB_PREFIX_ . 'customized_data` cd ON (c.id_customization = cd.id_customization)
                    WHERE c.id_cart = ' . $idCart . '
                    AND c.id_product = ' . $idProduct . '
                    AND c.id_customization = ' . $idCustomizationLine . '
                    AND c.in_cart = 1
                    AND cd.type = 1
                ');
            }

            if (!empty($customData) && is_array($customData)) {
                $fields = [];
                foreach ($customData as $row) {
                    if (!isset($row['value'])) {
                        continue;
                    }
                    $fields[] = [
                        'label' => 'Personalización',
                        'text' => $row['value'],
                        'value' => $row['value'],
                        'type' => 'text',
                    ];
                }

                if (!empty($fields)) {
                    if (!isset($product['customizations']) || !is_array($product['customizations'])) {
                        $product['customizations'] = [];
                    }
                    $product['customizations'][] = [
                        'fields' => $fields,
                    ];
                }
            }
        }
        unset($product);
    }

    /**
     * Pinta el enlace "Añadir personalización" en cada línea del carrito
     * que todavía no tiene personalización. Hook PROPIO llamado
     * directamente desde cart-detailed-product-line.tpl con
     * {hook h='displayPccCartTrigger' product=$product} (un {hook} escrito
     * en la plantilla SIEMPRE se ejecuta; actionCartPresenterDataModifier,
     * en cambio, no se dispara nunca en esta tienda).
     *
     * OJO: en esta tienda cada línea llega como CartProductLazyArray
     * (implementa ArrayAccess, pero is_array() da FALSE).
     *
     * En las líneas de "cargo único" (Picaje / Pantalla) no se ofrece
     * personalizar: se pinta solo una marca que el CSS usa para ocultar el
     * selector de cantidad y la papelera (esa línea la gestiona el módulo).
     */
    public function hookDisplayPccCartTrigger($params)
    {
        if (!Configuration::get('PCC_ACTIVE', 1)) {
            return '';
        }

        if (empty($params['product'])) {
            return '';
        }

        $product = $params['product'];
        if (!is_array($product) && !($product instanceof ArrayAccess)) {
            return '';
        }

        if (!isset($product['id_product'])) {
            return '';
        }

        $idProduct = (int)$product['id_product'];

        if (isset(self::getFeeProductIds()[$idProduct])) {
            return '<span class="pcc-fee-line-marker"></span>'
                . '<div class="pc-cart-fee-note">Cargo único por personalización (primera vez). Se ajusta solo según tus personalizaciones.</div>';
        }

        $customizations = isset($product['customizations']) ? $product['customizations'] : null;
        if ((is_array($customizations) || $customizations instanceof \Countable) && count($customizations) > 0) {
            return '';
        }

        if (!self::isCategoryAllowed($idProduct)) {
            return '';
        }

        $idProductAttribute = isset($product['id_product_attribute']) ? (int)$product['id_product_attribute'] : 0;
        $productName = isset($product['name']) ? $product['name'] : '';

        return '<a href="#" class="pc-cart-add-link js-pc-cart-add-personalization"'
            . ' data-id-product="' . $idProduct . '"'
            . ' data-id-product-attribute="' . $idProductAttribute . '"'
            . ' data-product-name="' . htmlspecialchars($productName, ENT_QUOTES, 'UTF-8') . '">'
            . '<i class="material-icons">brush</i>Añadir personalización'
            . '</a>';
    }

    /**
     * Texto de personalización (type=1) de una línea concreta del carrito:
     * devuelve el valor guardado o ''.
     */
    private function getLineCustomizationText($cart, $idProduct, $idCustomization)
    {
        $rows = $cart->getProductCustomization((int)$idProduct);
        if (!is_array($rows)) {
            return '';
        }
        foreach ($rows as $row) {
            if (isset($row['id_customization'], $row['value']) && (int)$row['id_customization'] === (int)$idCustomization) {
                return (string)$row['value'];
            }
        }
        return '';
    }

    /**
     * A partir del texto guardado, deduce la técnica elegida y si lleva el
     * cargo "primera vez": ['option' => array|null, 'fee_key' => string|null].
     */
    private function parseCustomizationText($text)
    {
        $result = ['option' => null, 'fee_key' => null];
        if ($text === '') {
            return $result;
        }

        foreach ($this->getCustomOptionsList() as $opt) {
            if (stripos($text, $opt['name']) !== false) {
                $result['option'] = $opt;
                break;
            }
        }

        foreach ($this->getFeeDefinitions() as $key => $def) {
            if (stripos($text, $def['name']) !== false) {
                $result['fee_key'] = $key;
                break;
            }
        }

        return $result;
    }

    /**
     * Enlaces "Editar" / "Quitar" + DESGLOSE DE PRECIO bajo una línea YA
     * personalizada (hook propio displayPccCartEditRemove, llamado desde la
     * plantilla justo debajo del texto de la personalización).
     */
    public function hookDisplayPccCartEditRemove($params)
    {
        if (!Configuration::get('PCC_ACTIVE', 1)) {
            return '';
        }

        if (empty($params['product'])) {
            return '';
        }

        $product = $params['product'];
        if (!is_array($product) && !($product instanceof ArrayAccess)) {
            return '';
        }

        if (!isset($product['id_product'])) {
            return '';
        }

        $idCustomization = isset($product['id_customization']) ? (int)$product['id_customization'] : 0;
        if ($idCustomization <= 0) {
            return '';
        }

        $idProduct = (int)$product['id_product'];
        $idProductAttribute = isset($product['id_product_attribute']) ? (int)$product['id_product_attribute'] : 0;
        $productName = isset($product['name']) ? $product['name'] : '';
        $qty = 1;
        if (isset($product['cart_quantity'])) {
            $qty = (int)$product['cart_quantity'];
        } elseif (isset($product['quantity'])) {
            $qty = (int)$product['quantity'];
        }
        if ($qty < 1) {
            $qty = 1;
        }

        $cart = $this->context->cart;
        $parsed = $this->parseCustomizationText($this->getLineCustomizationText($cart, $idProduct, $idCustomization));
        $opt = $parsed['option'];
        $currentOptionId = $opt ? (int)$opt['id'] : 0;
        $firstTime = $parsed['fee_key'] !== null ? 1 : 0;

        // ---- DESGLOSE (importes SIN IVA; el IVA va incluido en el precio
        // de la línea que ya muestra el carrito) ----
        $breakdown = '';
        if ($opt) {
            $baseExcl = (float)Product::getPriceStatic($idProduct, false, $idProductAttribute, 6, null, false, true, $qty);
            $unitExtra = (float)$opt['price'];

            $rows = [];
            $rows[] = ['Prenda', $qty . ' × ' . $this->formatMoney($baseExcl), $this->formatMoney($baseExcl * $qty)];
            $rows[] = [$opt['name'], $qty . ' × ' . $this->formatMoney($unitExtra), $this->formatMoney($unitExtra * $qty)];

            if ($parsed['fee_key'] !== null) {
                $feeInfo = $this->getFeeForOption($opt['id']);
                if ($feeInfo) {
                    $rows[] = [$feeInfo['name'] . ' (primera vez, cargo único)', '1 × ' . $this->formatMoney($feeInfo['price']), $this->formatMoney($feeInfo['price']) . ' *'];
                }
            }

            $breakdown = '<div class="pc-cart-breakdown"><table>';
            foreach ($rows as $r) {
                $breakdown .= '<tr><td>' . htmlspecialchars($r[0], ENT_QUOTES, 'UTF-8') . '</td>'
                    . '<td class="pc-cart-bd-detail">' . htmlspecialchars($r[1], ENT_QUOTES, 'UTF-8') . '</td>'
                    . '<td class="pc-cart-bd-amount">' . htmlspecialchars($r[2], ENT_QUOTES, 'UTF-8') . '</td></tr>';
            }
            $breakdown .= '</table><div class="pc-cart-bd-note">Importes sin IVA (el IVA ya está incluido en el precio de la línea)'
                . ($parsed['fee_key'] !== null ? '. * El cargo único aparece como línea aparte en el carrito.' : '.')
                . '</div></div>';
        }

        return $breakdown
            . '<div class="pc-cart-existing-actions">'
            . '<a href="#" class="pc-cart-edit-link js-pc-cart-edit-personalization"'
            . ' data-id-product="' . $idProduct . '"'
            . ' data-id-product-attribute="' . $idProductAttribute . '"'
            . ' data-id-customization="' . $idCustomization . '"'
            . ' data-current-option-id="' . $currentOptionId . '"'
            . ' data-current-first-time="' . $firstTime . '"'
            . ' data-product-name="' . htmlspecialchars($productName, ENT_QUOTES, 'UTF-8') . '">'
            . '<i class="material-icons">edit</i>Editar personalización</a> '
            . '<a href="#" class="pc-cart-remove-link js-pc-cart-remove-personalization"'
            . ' data-id-product="' . $idProduct . '"'
            . ' data-id-product-attribute="' . $idProductAttribute . '"'
            . ' data-id-customization="' . $idCustomization . '">'
            . '<i class="material-icons">delete_outline</i>Quitar personalización</a>'
            . '</div>';
    }

    /**
     * Recorre recursivamente cualquier array dentro de $node y, en cada
     * array que "parece" un campo de personalización (trae 'value' y/o
     * 'type') pero le falta 'text' -- la clave que el tema da por hecho
     * que SIEMPRE existe -- se la añade. Copia de la misma función de
     * productcustomizer.php, ver el comentario allí para el detalle
     * completo de por qué hace falta.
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

    /**
     * Cada vez que se guarda el carrito: (1) aplica el recargo POR UNIDAD de
     * la técnica elegida en customized_data.price (el núcleo lo multiplica
     * por la cantidad), y (2) sincroniza las líneas de "cargo único".
     */
    public function hookActionCartSave($params)
    {
        if (!isset($params['cart']) || !Configuration::get('PCC_ACTIVE', 1)) {
            return;
        }

        $cart = $params['cart'];
        if (!$cart->id) {
            return;
        }

        // FrontController::init() llama a $cart->update() ANTES de asignar el
        // carrito al contexto (visitas nuevas, cambio de idioma/moneda...).
        // En ese momento Cart::getProducts() lanza "If no employee is
        // assigned in the context, cart ID must be provided" y rompía todo
        // el carrito con un error fatal. Si el contexto aún no tiene este
        // mismo carrito, no hacemos nada: el siguiente guardado ya lo aplica.
        $context = Context::getContext();
        if (!isset($context->cart) || !Validate::isLoadedObject($context->cart) || (int)$context->cart->id !== (int)$cart->id) {
            return;
        }

        try {
            $this->applyUnitSurcharges($cart);
            $this->syncFeeLines($cart);
        } catch (\Throwable $e) {
            if (class_exists('PrestaShopLogger')) {
                PrestaShopLogger::addLog('ProductCustomizerCart: fallo sincronizando cargos únicos: ' . $e->getMessage(), 3);
            }
        }
    }

    private function applyUnitSurcharges($cart)
    {
        $products = $cart->getProducts(true);
        $options = $this->getCustomOptionsList();

        foreach ($products as $product) {
            if (empty($product['id_customization']) || !isset($product['id_product'])) {
                continue;
            }

            $customizationData = $cart->getProductCustomization($product['id_product']);
            if (!is_array($customizationData)) {
                continue;
            }

            foreach ($customizationData as $custom) {
                if (!isset($custom['id_customization'], $custom['value'])) {
                    continue;
                }
                if ($custom['id_customization'] != $product['id_customization']) {
                    continue;
                }

                foreach ($options as $opt) {
                    if (stripos($custom['value'], $opt['name']) !== false) {
                        Db::getInstance()->execute('
                            UPDATE `' . _DB_PREFIX_ . 'customized_data`
                            SET `price` = ' . (float)$opt['price'] . '
                            WHERE `id_customization` = ' . (int)$product['id_customization'] . '
                              AND `value` = "' . pSQL($custom['value']) . '"
                        ');
                    }
                }
            }
        }
    }

    /**
     * Deja en el carrito EXACTAMENTE tantas unidades de cada producto
     * "cargo único" como líneas personalizadas marcadas "primera vez" haya
     * para esa técnica. Idempotente: si ya cuadra no toca nada. Devuelve
     * true si ha cambiado algo en el carrito.
     */
    public function syncFeeLines($cart)
    {
        static $syncing = false;
        if ($syncing || !$cart || !$cart->id) {
            return false;
        }

        $feeIds = self::getFeeProductIds(); // [id_product => key]
        if (empty($feeIds)) {
            return false;
        }

        $products = $cart->getProducts(true);

        $needed = array_fill_keys(array_values($feeIds), 0); // key => unidades necesarias
        $current = array_fill_keys(array_keys($feeIds), 0);   // id_product => unidades en carrito

        foreach ($products as $line) {
            $idProduct = (int)$line['id_product'];
            if (isset($feeIds[$idProduct])) {
                $current[$idProduct] += (int)$line['cart_quantity'];
                continue;
            }
            if (empty($line['id_customization'])) {
                continue;
            }
            $text = $this->getLineCustomizationText($cart, $idProduct, (int)$line['id_customization']);
            $parsed = $this->parseCustomizationText($text);
            if ($parsed['fee_key'] !== null && isset($needed[$parsed['fee_key']])) {
                $needed[$parsed['fee_key']]++;
            }
        }

        $changed = false;
        $syncing = true;
        try {
            foreach ($feeIds as $idFeeProduct => $key) {
                $diff = $needed[$key] - $current[$idFeeProduct];
                if ($diff === 0) {
                    continue;
                }
                $cart->updateQty(abs($diff), $idFeeProduct, 0, false, $diff > 0 ? 'up' : 'down');
                $changed = true;
            }
        } finally {
            $syncing = false;
        }

        return $changed;
    }
}
