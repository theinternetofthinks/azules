<?php
/**
 * Azules de Vergara - DataLayer GA4 Ecommerce
 *
 * Envía al dataLayer de Google Tag Manager los eventos estándar de ecommerce de GA4:
 * view_item_list, select_item, view_item, add_to_cart, remove_from_cart,
 * view_cart, begin_checkout, add_shipping_info, add_payment_info, purchase,
 * search, login y sign_up.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class Azulesdatalayer extends Module
{
    /** Evita imprimir el script de página dos veces (displayFooter + displayBeforeBodyClosingTag) */
    private static $rendered = false;

    private $categoryCache = [];
    private $brandCache = [];
    private $variantCache = [];

    /** Hooks que usa el módulo (también los registra el upgrade 1.1.0) */
    private $hooks = [
        'actionFrontControllerSetMedia',
        'displayFooter',
        'displayBeforeBodyClosingTag',
        'displayOrderConfirmation',
        'actionAuthentication',
        'actionCustomerAccountAdd',
    ];

    /** Páginas de listado de productos */
    private $listingPages = [
        'category' => null,
        'search' => 'Búsqueda',
        'manufacturer' => null,
        'supplier' => null,
        'best-sales' => 'Más vendidos',
        'new-products' => 'Novedades',
        'prices-drop' => 'Ofertas',
    ];

    public function __construct()
    {
        $this->name = 'azulesdatalayer';
        $this->tab = 'analytics_stats';
        $this->version = '1.1.0';
        $this->author = 'Azules de Vergara';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = $this->l('DataLayer GA4 Ecommerce');
        $this->description = $this->l('Envía al dataLayer de Google Tag Manager los eventos de ecommerce estándar de GA4.');
    }

    /* ------------------------------------------------------------------ */
    /* Instalación                                                         */
    /* ------------------------------------------------------------------ */

    public function install()
    {
        return parent::install()
            && $this->registerAzulesHooks()
            && $this->installDb()
            && Configuration::updateValue('AZDL_ID_MODE', 'id')
            && Configuration::updateValue('AZDL_TAX_INCL', 1)
            && Configuration::updateValue('AZDL_DEBUG', 0);
    }

    /** Público para que lo use upgrade/upgrade-1.1.0.php en instalaciones existentes */
    public function registerAzulesHooks()
    {
        foreach ($this->hooks as $hook) {
            if (!$this->registerHook($hook)) {
                return false;
            }
        }

        return true;
    }

    public function uninstall()
    {
        Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'azulesdatalayer_order`');
        Configuration::deleteByName('AZDL_ID_MODE');
        Configuration::deleteByName('AZDL_TAX_INCL');
        Configuration::deleteByName('AZDL_DEBUG');

        return parent::uninstall();
    }

    private function installDb()
    {
        return Db::getInstance()->execute(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'azulesdatalayer_order` (
                `id_order` INT UNSIGNED NOT NULL,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`id_order`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4'
        );
    }

    /* ------------------------------------------------------------------ */
    /* Configuración                                                       */
    /* ------------------------------------------------------------------ */

    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitAzulesDatalayer')) {
            $mode = Tools::getValue('AZDL_ID_MODE');
            if (!in_array($mode, ['id', 'id_attr', 'reference'], true)) {
                $mode = 'id';
            }
            Configuration::updateValue('AZDL_ID_MODE', $mode);
            Configuration::updateValue('AZDL_TAX_INCL', (int) Tools::getValue('AZDL_TAX_INCL'));
            Configuration::updateValue('AZDL_DEBUG', (int) Tools::getValue('AZDL_DEBUG'));
            $output .= $this->displayConfirmation($this->l('Configuración guardada.'));
        }

        return $output . $this->renderForm();
    }

    private function renderForm()
    {
        $fields = [
            'form' => [
                'legend' => [
                    'title' => $this->l('Configuración del dataLayer'),
                    'icon' => 'icon-cogs',
                ],
                'input' => [
                    [
                        'type' => 'select',
                        'label' => $this->l('Formato de item_id'),
                        'name' => 'AZDL_ID_MODE',
                        'desc' => $this->l('Debe coincidir con el ID que use Google Merchant Center, si lo hay.'),
                        'options' => [
                            'query' => [
                                ['id' => 'id', 'name' => $this->l('ID de producto (ej. 125)')],
                                ['id' => 'id_attr', 'name' => $this->l('ID producto-combinación (ej. 125-342)')],
                                ['id' => 'reference', 'name' => $this->l('Referencia (si está vacía, usa el ID)')],
                            ],
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Precios con IVA'),
                        'name' => 'AZDL_TAX_INCL',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'tax_on', 'value' => 1, 'label' => $this->l('Sí')],
                            ['id' => 'tax_off', 'value' => 0, 'label' => $this->l('No')],
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Modo depuración'),
                        'name' => 'AZDL_DEBUG',
                        'desc' => $this->l('Muestra en la consola del navegador cada evento enviado al dataLayer.'),
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'debug_on', 'value' => 1, 'label' => $this->l('Sí')],
                            ['id' => 'debug_off', 'value' => 0, 'label' => $this->l('No')],
                        ],
                    ],
                ],
                'submit' => ['title' => $this->l('Guardar')],
            ],
        ];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->submit_action = 'submitAzulesDatalayer';
        $helper->fields_value = [
            'AZDL_ID_MODE' => Configuration::get('AZDL_ID_MODE'),
            'AZDL_TAX_INCL' => (int) Configuration::get('AZDL_TAX_INCL'),
            'AZDL_DEBUG' => (int) Configuration::get('AZDL_DEBUG'),
        ];

        return $helper->generateForm([$fields]);
    }

    /* ------------------------------------------------------------------ */
    /* Hooks                                                               */
    /* ------------------------------------------------------------------ */

    public function hookActionFrontControllerSetMedia()
    {
        $this->context->controller->registerJavascript(
            'module-azulesdatalayer',
            'modules/' . $this->name . '/views/js/azulesdatalayer.js',
            ['position' => 'bottom', 'priority' => 200]
        );

        Media::addJsDef([
            'azulesDLConfig' => [
                'ajaxUrl' => $this->context->link->getModuleLink($this->name, 'cart', ['ajax' => 1], true),
                'currency' => $this->context->currency->iso_code,
                'debug' => (bool) Configuration::get('AZDL_DEBUG'),
            ],
        ]);
    }

    public function hookDisplayFooter()
    {
        return $this->safeRenderPageScript();
    }

    public function hookDisplayBeforeBodyClosingTag()
    {
        return $this->safeRenderPageScript();
    }

    /**
     * Login: se marca en la cookie y el evento se envía en la página siguiente,
     * porque tras iniciar sesión PrestaShop redirige.
     */
    public function hookActionAuthentication($params)
    {
        // En un registro también se dispara el login: si ya hay sign_up pendiente, no se pisa
        if ($this->getAuthFlag() === '') {
            $this->setAuthFlag('login');
        }
    }

    /** Registro de cuenta nuevo (sign_up) */
    public function hookActionCustomerAccountAdd($params)
    {
        $this->setAuthFlag('sign_up');
    }

    private function getAuthFlag()
    {
        return isset($this->context->cookie->azdl_auth) ? (string) $this->context->cookie->azdl_auth : '';
    }

    private function setAuthFlag($value)
    {
        try {
            $this->context->cookie->azdl_auth = $value;
            $this->context->cookie->write();
        } catch (\Throwable $e) {
            PrestaShopLogger::addLog('azulesdatalayer auth: ' . $e->getMessage(), 2);
        }
    }

    /** Devuelve el evento login/sign_up pendiente (una sola vez) o null */
    private function consumeAuthEvent()
    {
        $event = $this->getAuthFlag();
        if ($event === '') {
            return null;
        }
        $this->setAuthFlag('');

        return ['event' => $event, 'method' => 'email'];
    }

    /** Si algo falla, el módulo no debe romper nunca la página */
    private function safeRenderPageScript()
    {
        try {
            return $this->renderPageScript();
        } catch (\Throwable $e) {
            PrestaShopLogger::addLog('azulesdatalayer: ' . $e->getMessage(), 2);

            return '';
        }
    }

    public function hookDisplayOrderConfirmation($params)
    {
        try {
            return $this->renderPurchase($params);
        } catch (\Throwable $e) {
            PrestaShopLogger::addLog('azulesdatalayer purchase: ' . $e->getMessage(), 2);

            return '';
        }
    }

    /**
     * Evento purchase en la página de confirmación del pedido.
     * Solo se envía una vez por pedido (aunque el cliente recargue la página).
     */
    private function renderPurchase($params)
    {
        $order = isset($params['order']) ? $params['order'] : null;
        if (!Validate::isLoadedObject($order)) {
            return '';
        }

        $idOrder = (int) $order->id;
        $table = _DB_PREFIX_ . 'azulesdatalayer_order';
        if (Db::getInstance()->getValue('SELECT `id_order` FROM `' . $table . '` WHERE `id_order` = ' . $idOrder)) {
            return '';
        }
        Db::getInstance()->insert('azulesdatalayer_order', [
            'id_order' => $idOrder,
            'date_add' => date('Y-m-d H:i:s'),
        ]);

        $taxIncl = (bool) Configuration::get('AZDL_TAX_INCL');
        $currency = new Currency((int) $order->id_currency);
        $idLang = (int) $order->id_lang;

        $items = [];
        foreach ($order->getProducts() as $d) {
            $idProduct = (int) $d['product_id'];
            $idAttr = (int) $d['product_attribute_id'];

            $row = Db::getInstance()->getRow(
                'SELECT `id_manufacturer`, `id_category_default` FROM `' . _DB_PREFIX_ . 'product`
                 WHERE `id_product` = ' . $idProduct
            );

            // El nombre del pedido incluye la combinación ("Nombre - Talla - Color"): se quita para el item_name
            $fullName = (string) $d['product_name'];
            $baseName = (string) Product::getProductName($idProduct, null, $idLang);
            if ($baseName === '' || strpos($fullName, $baseName . ' - ') !== 0) {
                $baseName = $fullName;
            }

            $items[] = $this->buildItem(
                $idProduct,
                $idAttr,
                $baseName,
                $this->variantFromCombination($idAttr, $idLang),
                $taxIncl ? $d['unit_price_tax_incl'] : $d['unit_price_tax_excl'],
                (int) $d['product_quantity'],
                $row ? (int) $row['id_manufacturer'] : 0,
                $row ? (int) $row['id_category_default'] : 0,
                isset($d['product_reference']) ? $d['product_reference'] : '',
                $idLang
            );
        }

        $coupons = [];
        foreach ($order->getCartRules() as $rule) {
            if (!empty($rule['name'])) {
                $coupons[] = $rule['name'];
            }
        }

        $ecommerce = [
            'transaction_id' => $order->reference,
            'value' => round((float) ($taxIncl ? $order->total_paid_tax_incl : $order->total_paid_tax_excl), 2),
            'tax' => round((float) $order->total_paid_tax_incl - (float) $order->total_paid_tax_excl, 2),
            'shipping' => round((float) ($taxIncl ? $order->total_shipping_tax_incl : $order->total_shipping_tax_excl), 2),
            'currency' => $currency->iso_code,
            'items' => $this->stripInternal($items),
        ];
        if ($coupons) {
            $ecommerce['coupon'] = implode(',', $coupons);
        }

        $event = [
            'event' => 'purchase',
            'ecommerce' => $ecommerce,
            '_once' => 'purchase_' . $idOrder,
        ];

        return $this->scriptTag([
            'page' => null,
            'events' => [$event],
            'debug' => (bool) Configuration::get('AZDL_DEBUG'),
        ]);
    }

    /* ------------------------------------------------------------------ */
    /* Script de página                                                    */
    /* ------------------------------------------------------------------ */

    private function renderPageScript()
    {
        if (self::$rendered) {
            return '';
        }
        self::$rendered = true;

        $controller = $this->context->controller;
        $page = (isset($controller->php_self) && $controller->php_self) ? $controller->php_self : 'module';

        // login / sign_up pendientes de la acción anterior (inicio de sesión o registro)
        $events = [];
        $authEvent = $this->consumeAuthEvent();
        if ($authEvent) {
            $events[] = $authEvent;
        }

        if ($page === 'order-confirmation') {
            // El purchase lo gestiona hookDisplayOrderConfirmation
            return $this->scriptTag([
                'page' => $this->pageInfo($page),
                'events' => $events,
                'cartItems' => [],
                'debug' => (bool) Configuration::get('AZDL_DEBUG'),
            ]);
        }

        $smarty = $this->context->smarty;
        $currency = $this->context->currency->iso_code;
        $listItems = [];
        $listName = '';

        $cartItems = $this->getCartItems();

        if ($page === 'product') {
            $product = $smarty->getTemplateVars('product');
            if ($product) {
                $item = $this->itemFromPresented($product, 1);
                $events[] = [
                    'event' => 'view_item',
                    'ecommerce' => [
                        'currency' => $currency,
                        'value' => $item['price'],
                        'items' => $this->stripInternal([$item]),
                    ],
                ];
            }
        } elseif (array_key_exists($page, $this->listingPages)) {
            $listName = $this->getListName($page);
            $listing = $smarty->getTemplateVars('listing');
            if ($listing && !empty($listing['products'])) {
                $index = 0;
                foreach ($listing['products'] as $p) {
                    $item = $this->itemFromPresented($p, 1);
                    $item['index'] = $index++;
                    $item['item_list_name'] = $listName;
                    $listItems[] = $item;
                }
                if ($listItems) {
                    $events[] = [
                        'event' => 'view_item_list',
                        'ecommerce' => [
                            'item_list_name' => $listName,
                            'items' => $this->stripInternal($listItems),
                        ],
                    ];
                }
            }
        } elseif ($page === 'cart' && $cartItems) {
            $events[] = [
                'event' => 'view_cart',
                'ecommerce' => [
                    'currency' => $currency,
                    'value' => $this->itemsValue($cartItems),
                    'items' => $this->stripInternal($cartItems),
                ],
            ];
        } elseif ($page === 'order' && $cartItems) {
            $ecommerce = [
                'currency' => $currency,
                'value' => $this->itemsValue($cartItems),
                'items' => $this->stripInternal($cartItems),
            ];
            $coupon = $this->getCartCoupons();
            if ($coupon) {
                $ecommerce['coupon'] = $coupon;
            }
            $events[] = [
                'event' => 'begin_checkout',
                'ecommerce' => $ecommerce,
                // Solo una vez por carrito, aunque /pedido se recargue en cada paso
                '_once' => 'begin_checkout_' . (int) $this->context->cart->id,
            ];
        }

        // Búsqueda: además del view_item_list, el evento search con el término buscado
        if ($page === 'search') {
            $term = trim((string) Tools::getValue('s', Tools::getValue('search_query', '')));
            if ($term !== '') {
                $events[] = [
                    'event' => 'search',
                    'search_term' => $term,
                ];
            }
        }

        return $this->scriptTag([
            'page' => $this->pageInfo($page),
            'events' => $events,
            'cartItems' => $cartItems,
            'listItems' => $listItems,
            'listName' => $listName,
            'debug' => (bool) Configuration::get('AZDL_DEBUG'),
        ]);
    }

    private function pageInfo($page)
    {
        return [
            'page_type' => $page,
            'page_language' => $this->context->language->iso_code,
            'currency' => $this->context->currency->iso_code,
            'user_logged_in' => (bool) $this->context->customer->isLogged(),
        ];
    }

    private function getListName($page)
    {
        $smarty = $this->context->smarty;

        if ($page === 'category') {
            $category = $smarty->getTemplateVars('category');
            if ($category && isset($category['name'])) {
                return (string) $category['name'];
            }

            return 'Categoría';
        }
        if ($page === 'manufacturer') {
            $m = $smarty->getTemplateVars('manufacturer');

            return ($m && isset($m['name'])) ? 'Marca: ' . $m['name'] : 'Marca';
        }
        if ($page === 'supplier') {
            $s = $smarty->getTemplateVars('supplier');

            return ($s && isset($s['name'])) ? 'Proveedor: ' . $s['name'] : 'Proveedor';
        }

        return $this->listingPages[$page] ?: $page;
    }

    /**
     * Devuelve el <script> que hace los push al dataLayer.
     * Los eventos con "_once" solo se envían una vez por navegador (sessionStorage).
     */
    private function scriptTag(array $data)
    {
        $json = json_encode(
            $data,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
        );
        if ($json === false) {
            return '';
        }

        return '<script data-keepinline="true">
(function () {
  var d = ' . $json . ';
  window.dataLayer = window.dataLayer || [];
  window.azulesDL = window.azulesDL || {};
  if (d.cartItems) { window.azulesDL.cartItems = d.cartItems; }
  if (d.listItems) { window.azulesDL.listItems = d.listItems; window.azulesDL.listName = d.listName; }
  if (d.page) { window.dataLayer.push(d.page); }
  (d.events || []).forEach(function (e) {
    if (e._once) {
      var k = "azdl_" + e._once;
      try {
        if (window.localStorage.getItem(k) || window.sessionStorage.getItem(k)) { return; }
        (e.event === "purchase" ? window.localStorage : window.sessionStorage).setItem(k, "1");
      } catch (x) {}
      delete e._once;
    }
    window.dataLayer.push({ ecommerce: null });
    window.dataLayer.push(e);
    if (d.debug && window.console) { console.log("[azulesDL]", e); }
  });
})();
</script>';
    }

    /* ------------------------------------------------------------------ */
    /* Construcción de items                                               */
    /* ------------------------------------------------------------------ */

    /**
     * Items del carrito actual en formato GA4 (con "_key" interno para comparar cambios).
     * Público porque lo usa el controlador AJAX.
     */
    public function getCartItems()
    {
        $cart = $this->context->cart;
        if (!Validate::isLoadedObject($cart)) {
            return [];
        }

        $taxIncl = (bool) Configuration::get('AZDL_TAX_INCL');
        $idLang = (int) $this->context->language->id;
        $items = [];

        foreach ($cart->getProducts() as $p) {
            $item = $this->buildItem(
                (int) $p['id_product'],
                (int) $p['id_product_attribute'],
                (string) $p['name'],
                $this->variantFromCombination((int) $p['id_product_attribute'], $idLang),
                $taxIncl ? $p['price_wt'] : $p['price'],
                (int) $p['cart_quantity'],
                isset($p['id_manufacturer']) ? (int) $p['id_manufacturer'] : 0,
                isset($p['id_category_default']) ? (int) $p['id_category_default'] : 0,
                isset($p['reference']) ? (string) $p['reference'] : ''
            );
            $item['_key'] = (int) $p['id_product'] . '-' . (int) $p['id_product_attribute'] . '-'
                . (isset($p['id_customization']) ? (int) $p['id_customization'] : 0);
            $items[] = $item;
        }

        return $items;
    }

    private function getCartCoupons()
    {
        $names = [];
        foreach ($this->context->cart->getCartRules() as $rule) {
            if (!empty($rule['name'])) {
                $names[] = $rule['name'];
            }
        }

        return implode(',', $names);
    }

    /** Item a partir de un producto "presentado" (ficha o listado) */
    private function itemFromPresented($p, $qty)
    {
        $taxIncl = (bool) Configuration::get('AZDL_TAX_INCL');
        $idLang = (int) $this->context->language->id;
        $idAttr = (int) $this->val($p, 'id_product_attribute', 0);

        $price = $taxIncl ? $this->val($p, 'price_amount', 0) : $this->val($p, 'price_tax_exc', 0);

        $item = $this->buildItem(
            (int) $this->val($p, 'id_product', 0),
            $idAttr,
            (string) $this->val($p, 'name', ''),
            $this->variantFromCombination($idAttr, $idLang),
            $price,
            $qty,
            (int) $this->val($p, 'id_manufacturer', 0),
            (int) $this->val($p, 'id_category_default', 0),
            (string) $this->val($p, 'reference', '')
        );
        $item['_key'] = (int) $this->val($p, 'id_product', 0) . '-' . $idAttr . '-0';

        return $item;
    }

    /**
     * Formato único de item_variant para ficha, listado, carrito y pedido:
     * valores de la combinación ordenados por grupo, separados por " / " (ej. "Marino / 48").
     */
    private function variantFromCombination($idProductAttribute, $idLang)
    {
        $idProductAttribute = (int) $idProductAttribute;
        if (!$idProductAttribute) {
            return '';
        }

        $key = $idProductAttribute . '_' . (int) $idLang;
        if (!isset($this->variantCache[$key])) {
            $rows = Db::getInstance()->executeS(
                'SELECT al.`name` AS `value`
                 FROM `' . _DB_PREFIX_ . 'product_attribute_combination` pac
                 INNER JOIN `' . _DB_PREFIX_ . 'attribute` a ON a.`id_attribute` = pac.`id_attribute`
                 INNER JOIN `' . _DB_PREFIX_ . 'attribute_group` ag ON ag.`id_attribute_group` = a.`id_attribute_group`
                 INNER JOIN `' . _DB_PREFIX_ . 'attribute_lang` al
                    ON al.`id_attribute` = a.`id_attribute` AND al.`id_lang` = ' . (int) $idLang . '
                 WHERE pac.`id_product_attribute` = ' . $idProductAttribute . '
                 ORDER BY ag.`position` ASC, a.`position` ASC'
            );

            $values = [];
            foreach ((array) $rows as $r) {
                if ($r['value'] !== '' && $r['value'] !== null) {
                    $values[] = (string) $r['value'];
                }
            }
            $this->variantCache[$key] = implode(' / ', $values);
        }

        return $this->variantCache[$key];
    }

    private function buildItem($idProduct, $idAttr, $name, $variant, $price, $qty, $idManufacturer, $idCategory, $reference, $idLang = null)
    {
        $idLang = $idLang ?: (int) $this->context->language->id;

        $item = [
            'item_id' => $this->formatId($idProduct, $idAttr, $reference),
            'item_name' => $name,
        ];

        $brand = $this->getBrand($idManufacturer);
        if ($brand !== '') {
            $item['item_brand'] = $brand;
        }

        $i = 0;
        foreach ($this->getCategoryPath($idCategory, $idLang) as $catName) {
            $item[$i === 0 ? 'item_category' : 'item_category' . ($i + 1)] = $catName;
            ++$i;
        }

        if ($variant !== '') {
            $item['item_variant'] = $variant;
        }

        $item['price'] = round((float) $price, 2);
        $item['quantity'] = (int) $qty;

        return $item;
    }

    private function formatId($idProduct, $idAttr, $reference)
    {
        switch (Configuration::get('AZDL_ID_MODE')) {
            case 'id_attr':
                return $idAttr ? $idProduct . '-' . $idAttr : (string) $idProduct;
            case 'reference':
                return $reference !== '' ? $reference : (string) $idProduct;
            default:
                return (string) $idProduct;
        }
    }

    private function getBrand($idManufacturer)
    {
        if (!$idManufacturer) {
            return '';
        }
        if (!isset($this->brandCache[$idManufacturer])) {
            $this->brandCache[$idManufacturer] = (string) Manufacturer::getNameById((int) $idManufacturer);
        }

        return $this->brandCache[$idManufacturer];
    }

    /** Ruta de categorías de arriba a abajo, sin Raíz/Inicio, máximo 5 niveles */
    private function getCategoryPath($idCategory, $idLang)
    {
        if (!$idCategory) {
            return [];
        }
        $cacheKey = $idCategory . '_' . $idLang;
        if (isset($this->categoryCache[$cacheKey])) {
            return $this->categoryCache[$cacheKey];
        }

        $skip = [
            (int) Configuration::get('PS_ROOT_CATEGORY'),
            (int) Configuration::get('PS_HOME_CATEGORY'),
        ];

        $path = [];
        $parents = [];
        $category = new Category((int) $idCategory, (int) $idLang);
        if (Validate::isLoadedObject($category)) {
            $parents = $category->getParentsCategories((int) $idLang);
        }
        if (is_array($parents)) {
            foreach ($parents as $c) {
                if (in_array((int) $c['id_category'], $skip, true) || !empty($c['is_root_category'])) {
                    continue;
                }
                $path[] = (string) $c['name'];
            }
        }
        $path = array_slice(array_reverse($path), 0, 5);

        return $this->categoryCache[$cacheKey] = $path;
    }

    private function itemsValue(array $items)
    {
        $total = 0;
        foreach ($items as $i) {
            $total += $i['price'] * $i['quantity'];
        }

        return round($total, 2);
    }

    /** Quita las claves internas (_key) antes de enviar al dataLayer */
    private function stripInternal(array $items)
    {
        return array_map(function ($i) {
            unset($i['_key']);

            return $i;
        }, $items);
    }

    /** Lectura segura de arrays y "lazy arrays" de PrestaShop */
    private function val($arr, $key, $default = null)
    {
        try {
            return (isset($arr[$key]) && $arr[$key] !== null) ? $arr[$key] : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
