<?php

/**
 * 2007-2024 PrestaShop
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * http://opensource.org/licenses/afl-3.0.php
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to license@prestashop.com so we can send you a copy immediately.
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade PrestaShop to newer
 * versions in the future. If you wish to customize PrestaShop for your
 * needs please refer to http://www.prestashop.com for more information.
 *
 *  @author    Revi.io <hola@revi.io>
 *  @copyright 2007-2024 Revi.io
 *  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *  International Registered Trademark & Property of PrestaShop SA
 */
if (!defined('_PS_VERSION_')) {
    exit;
}
include_once _PS_MODULE_DIR_ . 'revi/models/reviCurlModel.php';
include_once _PS_MODULE_DIR_ . 'revi/models/reviDatabaseModel.php';
include_once _PS_MODULE_DIR_ . 'revi/models/reviGeneralModel.php';
include_once _PS_MODULE_DIR_ . 'revi/models/reviOrdersModel.php';
include_once _PS_MODULE_DIR_ . 'revi/models/reviProductsModel.php';
include_once _PS_MODULE_DIR_ . 'revi/models/reviGdprModel.php';
include_once _PS_MODULE_DIR_ . 'revi/classes/Hook/ReviHookDefinition.php';
include_once _PS_MODULE_DIR_ . 'revi/classes/Hook/ReviHookRegistry.php';
include_once _PS_MODULE_DIR_ . 'revi/classes/Hook/ReviHookInstaller.php';
include_once _PS_MODULE_DIR_ . 'revi/classes/Hook/ReviThemeCompatibilityProbe.php';
include_once _PS_MODULE_DIR_ . 'revi/classes/Hook/ReviHookStatusProbe.php';
include_once _PS_MODULE_DIR_ . 'revi/classes/ReviLogger.php';
include_once _PS_MODULE_DIR_ . 'revi/classes/ReviLocale.php';
include_once _PS_MODULE_DIR_ . 'revi/classes/ReviWhatsAppConsent.php';
include_once _PS_MODULE_DIR_ . 'revi/classes/ReviSchemaRefreshQueue.php';
include_once _PS_MODULE_DIR_ . 'revi/classes/ReviThemeProductSchema.php';

class Revi extends Module
{
    /** Seconds during which a failed schema fetch is not retried (negative cache). */
    const SCHEMA_FAILURE_TTL = 600;
    const SCHEMA_REFRESH_BATCH = 50;
    const SCHEMA_REFRESH_BUDGET = 5;
    const SCHEMA_REFRESH_ATTEMPT_MS = 2000;
    /** Product data is stable enough to keep for one day. */
    const PRODUCT_SCHEMA_CACHE_TTL = 86400;
    /** Business settings should become visible shortly after a merchant saves them. */
    const ORGANIZATION_SCHEMA_CACHE_TTL = 3600;

    public $reviDatabaseModel;
    public $reviGeneralModel;
    public $reviProductsModel;
    public $reviOrdersModel;

    /** Tienda cuya cuenta Revi propia se ha activado en este envio y aun no esta verificada. */
    private $ownAccountJustEnabledShopId = 0;

    public $REVI_URL;
    public $REVI_WIDGETS_URL;
    public $REVI_UGC_URL;
    public $REVI_SUPPORT_URL;
    public $lang;
    public $iso_country;

    /** @var ReviHookRegistry|null Lazy singleton */
    private $hookRegistry;
    /** @var ReviHookStatusProbe|null Lazy singleton */
    private $hookStatusProbe;

    public function __construct()
    {
        $this->name = 'revi';
        $this->tab = 'advertising_marketing';
        $this->version = '8.13.3';
        $this->author = 'Revi.io';
        $this->need_instance = 1;

        parent::__construct();
        $this->displayName = $this->l('Revi.io - Customer and Product Reviews');
        $this->description = $this->l('Generate real customer reviews, displays a trusted widget, product reviews, rich snippets, SEO.');
        $this->confirmUninstall = $this->l('Are you sure? You are going to uninstall Revi');
        $this->bootstrap = true;
        $this->ps_versions_compliancy = [
            'min' => '1.6',
            'max' => _PS_VERSION_,
        ];

        $this->reviDatabaseModel = new ReviDatabaseModel();
        $this->reviGeneralModel = new ReviGeneralModel();
        $this->reviProductsModel  = new ReviProductsModel();
        $this->reviOrdersModel  = new ReviOrdersModel();

        $this->REVI_URL = $this->reviGeneralModel->REVI_URL;
        $this->REVI_WIDGETS_URL = $this->reviGeneralModel->REVI_WIDGETS_URL;
        $this->REVI_UGC_URL = $this->reviGeneralModel->REVI_UGC_URL;
        $this->REVI_SUPPORT_URL = $this->reviGeneralModel->REVI_SUPPORT_URL;

        // Language
        $this->lang = $this->reviGeneralModel->parseLang($this->context->language);

        $this->iso_country = $this->resolveIsoCountry();

        $this->context->smarty->assign([
            'lang' => $this->lang,
            'iso_country' => $this->iso_country,
            'REVI_URL' => $this->REVI_URL,
            'REVI_WIDGETS_URL' => $this->REVI_WIDGETS_URL,
        ]);

        $this->controllers = ['reviewspage'];
    }

    private function resolveIsoCountry()
    {
        $country = '';

        if (
            isset($this->context->country)
            && Validate::isLoadedObject($this->context->country)
            && !empty($this->context->country->iso_code)
        ) {
            $country = $this->context->country->iso_code;
        }

        if ($country === '') {
            $shopId = isset($this->context->shop) && !empty($this->context->shop->id)
                ? (int) $this->context->shop->id
                : null;
            $idCountry = (int) Configuration::get('PS_COUNTRY_DEFAULT', null, null, $shopId);

            if ($idCountry > 0) {
                $defaultCountry = new Country($idCountry);
                if (Validate::isLoadedObject($defaultCountry) && !empty($defaultCountry->iso_code)) {
                    $country = $defaultCountry->iso_code;
                }
            }
        }

        return $this->normalizeIsoCountry($country);
    }

    private function normalizeIsoCountry($isoCountry)
    {
        if (!is_scalar($isoCountry)) {
            return '';
        }

        $isoCountry = strtolower(trim((string) $isoCountry));

        return preg_match('/^[a-z]{2}$/', $isoCountry) ? $isoCountry : '';
    }

    public function install()
    {
        $this->reviGeneralModel->checkPhpVersion();
        $this->reviDatabaseModel->checkAndCreateReviTables();
        $this->createContent();

        if (!parent::install()) {
            return false;
        }

        // Protege el directorio de logs (.htaccess + index.php) en instalacion limpia.
        ReviLogger::ensureProtected();

        $installer = new ReviHookInstaller($this, $this->getHookRegistry());
        $hooksOk = $installer->installDefaults();
        $backOfficeHookOk = $this->registerHook('displayBackOfficeHeader');
        $categoryHooksOk = ReviCategoryPathsModel::registerHooks($this);
        $this->repairCatalogVariantHooks();
        $this->repairGdprHooks();
        // Hook manual del widget «Fotos de clientes»: registrado para que el fragmento
        // {hook h='reviWidgetPhotos'} funcione al pegarlo; no pinta nada si nadie lo invoca.
        // No es esencial: si falla no se da la instalacion por fallida.
        if (!$this->registerHook('reviWidgetPhotos')) {
            ReviLogger::warning('Unable to register hook on install', array('hook' => 'reviWidgetPhotos'));
        }
        // Igual para el «Sello Revi» ({hook h='reviWidgetSeal'}). La posicion del pie no se
        // registra aqui: se activa al marcar la casilla en los ajustes (apagada por defecto).
        if (!$this->registerHook('reviWidgetSeal')) {
            ReviLogger::warning('Unable to register hook on install', array('hook' => 'reviWidgetSeal'));
        }
        // Sustituye el JSON-LD Product del tema cuando Revi publica el suyo (8.13.0). PS 1.6 no
        // ejecuta este hook; no es esencial para la instalacion.
        if (!$this->registerHook('actionOutputHTMLBefore')) {
            ReviLogger::warning('Unable to register hook on install', array('hook' => 'actionOutputHTMLBefore'));
        }

        // Don't abort install if the tab fails — it's just a shortcut, not core.
        $this->installAdminTab();

        return $hooksOk && $backOfficeHookOk && $categoryHooksOk;
    }

    public function uninstall()
    {
        $this->reviDatabaseModel->deleteReviDatabase();
        $this->deleteContent();

        $installer = new ReviHookInstaller($this, $this->getHookRegistry());
        $installer->unregisterAll();

        $this->uninstallAdminTab();

        return parent::uninstall();
    }

    /**
     * Registers the "Revi" entry in the PrestaShop admin sidebar.
     * Idempotent: safe to call multiple times.
     *
     * @return bool
     */
    public function installAdminTab()
    {
        if ((int) Tab::getIdFromClassName('AdminRevi')) {
            return true; // already exists
        }

        $tab = new Tab();
        $tab->active = 1;
        $tab->class_name = 'AdminRevi';
        $tab->module = $this->name;
        $tab->icon = 'star';

        // Prefer the "Improve" column where marketing / review modules typically live.
        $parentId = (int) Tab::getIdFromClassName('IMPROVE');
        if (!$parentId) {
            $parentId = (int) Tab::getIdFromClassName('AdminParentModulesSf');
        }
        if (!$parentId) {
            $parentId = 0;
        }
        $tab->id_parent = $parentId;

        $tab->name = [];
        foreach (Language::getLanguages(true) as $lang) {
            $tab->name[(int) $lang['id_lang']] = 'Revi';
        }

        try {
            return (bool) $tab->add();
        } catch (Exception $e) {
            return false;
        }
    }

    private function uninstallAdminTab()
    {
        $id = (int) Tab::getIdFromClassName('AdminRevi');
        if (!$id) {
            return true;
        }
        try {
            $tab = new Tab($id);
            return (bool) $tab->delete();
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Loads the small, isolated brand override used by the Revi admin-menu tab.
     */
    public function hookDisplayBackOfficeHeader()
    {
        $this->context->controller->addCSS($this->_path . 'views/css/admin-menu.css', 'all');

        // Modo «datos de demo»: franja fija en TODAS las paginas del back office.
        if (ReviGeneralModel::isDemoMode()) {
            $this->context->controller->addCSS($this->_path . 'views/css/admin-demo.css', 'all');
            $this->context->controller->addJS($this->_path . 'views/js/admin-demo.js');
            $productionHost = ReviGeneralModel::getDemoProductionHost();
            $claim = ReviGeneralModel::getProductionClaim();
            if ($claim !== null) {
                // 8.3.1: otra web reclamo ser la tienda real y supero a esta; se puede deshacer 7 dias.
                $bar = array(
                    'title' => $this->l('Revi · Otra web ha pasado a ser tu tienda real'),
                    'text' => sprintf(
                        $this->l('Revi selecciona ahora %1$s como tienda real para esta clave de conexión. Aquí el modo de demostración omite la sincronización de pedidos y productos. Si no fuiste tú, puedes deshacer el cambio hasta %2$s.'),
                        $claim['new_host'] !== '' ? $claim['new_host'] : $productionHost,
                        $this->formatClaimDate($claim['undo_available_until'])
                    ),
                    'cta' => $this->l('Deshacer el cambio'),
                    'url' => $this->context->link->getAdminLink('AdminRevi', true),
                );
            } else {
                $bar = array(
                    'title' => ReviGeneralModel::isServerDemoMode()
                        ? $this->l('Revi · Web de pruebas detectada · modo demo')
                        : $this->l('Revi · Modo datos de demo activo'),
                    'text' => ReviGeneralModel::isServerDemoMode()
                        ? ($productionHost !== ''
                            ? sprintf($this->l('Tu tienda real (%s) ya envía pedidos con esta clave de conexión con Revi. Aquí los widgets muestran opiniones de ejemplo y este módulo omite la sincronización de pedidos y productos.'), $productionHost)
                            : $this->l('Otra tienda ya envía pedidos con esta clave de conexión con Revi. Aquí los widgets muestran opiniones de ejemplo y este módulo omite la sincronización de pedidos y productos.'))
                        : $this->l('Los widgets muestran opiniones de ejemplo y no se sincroniza nada con tu cuenta de Revi. No lo actives en tu web definitiva.'),
                    'cta' => ReviGeneralModel::isServerDemoMode() ? $this->l('¿Esta es tu tienda real?') : $this->l('Ir a los ajustes'),
                    'url' => $this->context->link->getAdminLink('AdminRevi', true),
                );
            }
            Media::addJsDef(array('reviDemoAdminBar' => $bar));
        }
    }

    /**
     * Safety net for upgrades that don't explicitly run their own script:
     * re-registers missing installByDefault hooks. The default catalog only marks
     * essentials this way, so merchant visual hook choices are preserved.
     */
    public function installEssentialHooks()
    {
        $installer = new ReviHookInstaller($this, $this->getHookRegistry());
        $installer->repairMissing();
    }

    /**
     * AJAX toggle: register or unregister a single hook and return an updated
     * diagnostic snapshot (row, aggregates, group counts) so the UI can refresh
     * without a full page reload.
     *
     * Public because AdminReviController dispatches here: the AJAX URL must
     * target the module's own admin controller — the legacy AdminModules
     * controller no longer exists in PrestaShop 9 and answers those POSTs
     * with an HTML "page not found" instead of JSON.
     */
    public function ajaxToggleHook()
    {
        header('Content-Type: application/json; charset=utf-8');

        // Security: authenticated admin employee required.
        if (!isset($this->context->employee) || !(int) $this->context->employee->id) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => $this->l('No autorizado.')]);
            exit;
        }

        if (isset($_SERVER['REQUEST_METHOD']) && strtoupper((string) $_SERVER['REQUEST_METHOD']) !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'error' => $this->l('Acción no válida.')]);
            exit;
        }

        // CSRF: the URL passed to the JS carries the admin controller token that
        // PrestaShop generates per employee+controller. Compare it with what the
        // request actually sent to reject cross-origin forgeries that don't have
        // access to the DOM admin link. AdminRevi is the canonical endpoint;
        // AdminModules is still accepted for configure pages rendered by older
        // module versions that post to the legacy URL.
        if (!$this->isAdminRequestTokenValid()) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => $this->l('Token inválido.')]);
            exit;
        }

        $hookId = (string) Tools::getValue('hook_id');
        $action = (string) Tools::getValue('hook_action');
        $def = $this->getHookRegistry()->get($hookId);

        if ($def === null) {
            echo json_encode(['ok' => false, 'error' => $this->l('Hook desconocido.')]);
            exit;
        }
        if ($def->isRequired()) {
            echo json_encode(['ok' => false, 'error' => sprintf($this->l('%s es obligatorio y no puede desactivarse.'), $def->title)]);
            exit;
        }
        if ($action !== 'activate' && $action !== 'deactivate') {
            echo json_encode(['ok' => false, 'error' => $this->l('Acción no válida.')]);
            exit;
        }

        $installer = new ReviHookInstaller($this, $this->getHookRegistry());
        $ok = $installer->toggle($hookId, $action === 'activate');

        if (!$ok) {
            echo json_encode(['ok' => false, 'error' => $this->l('No se pudo modificar el hook. Revisa Módulos → Posiciones.')]);
            exit;
        }

        $this->updateProductWidgetLocationForHook($hookId, $action);

        // Re-instantiate probes so we don't return stale data (the installer just changed state).
        $this->hookStatusProbe = null;
        $row = $this->getHookStatusProbe()->probe($def, $this->getProductWidgetLocation());
        $aggregates = $this->getHookAggregates();
        $catalog = $this->getFullHookCatalog();
        $groupCounts = [];
        foreach ($catalog as $gid => $g) {
            $groupCounts[$gid] = ['registered' => (int) $g['registered_count'], 'total' => (int) $g['total_count']];
        }

        echo json_encode([
            'ok' => true,
            'action' => $action,
            'message' => $action === 'activate'
                ? sprintf($this->l('Hook «%s» activado.'), $def->title)
                : sprintf($this->l('Hook «%s» desactivado.'), $def->title),
            'row' => $row,
            'aggregates' => $aggregates,
            'group_counts' => $groupCounts,
            'group_id' => $def->group,
        ]);
        exit;
    }

    private function isAdminRequestTokenValid()
    {
        $givenToken = (string) Tools::getValue('token');
        foreach (array('AdminRevi', 'AdminModules') as $tokenController) {
            $expectedToken = Tools::getAdminTokenLite($tokenController);
            if ($expectedToken && $this->timingSafeEquals((string) $expectedToken, $givenToken)) {
                return true;
            }
        }

        // PrestaShop 9: admin tokens are rotating Symfony CSRF tokens, so a
        // string compare against a freshly generated one always fails.
        // Delegate to the core token manager, which validates the request
        // token against the employee session.
        return $this->isRequestTokenValidViaCore();
    }

    private function timingSafeEquals($known, $given)
    {
        if (function_exists('hash_equals')) {
            return hash_equals((string) $known, (string) $given);
        }

        $known = (string) $known;
        $given = (string) $given;
        if (strlen($known) !== strlen($given)) {
            return false;
        }

        $result = 0;
        for ($i = 0; $i < strlen($known); $i++) {
            $result |= ord($known[$i]) ^ ord($given[$i]);
        }

        return $result === 0;
    }

    /**
     * PrestaShop 9 fallback: validate the request admin token through the core
     * UserTokenManager (session-bound CSRF validation). Returns false on older
     * versions where the service does not exist.
     */
    private function isRequestTokenValidViaCore()
    {
        if (!class_exists('PrestaShop\\PrestaShop\\Adapter\\SymfonyContainer')) {
            return false;
        }

        try {
            $container = PrestaShop\PrestaShop\Adapter\SymfonyContainer::getInstance();
            if ($container === null) {
                return false;
            }

            $managerClass = 'PrestaShopBundle\\Security\\Admin\\UserTokenManager';
            if (!class_exists($managerClass) || !$container->has($managerClass)) {
                return false;
            }

            $manager = $container->get($managerClass);
            if (is_object($manager) && method_exists($manager, 'isTokenValid')) {
                return (bool) $manager->isTokenValid();
            }
        } catch (Exception $e) {
            return false;
        }

        return false;
    }

    /** @return ReviHookRegistry */
    public function getHookRegistry()
    {
        if ($this->hookRegistry === null) {
            $this->hookRegistry = new ReviHookRegistry();
        }
        return $this->hookRegistry;
    }

    /** @return ReviHookStatusProbe */
    public function getHookStatusProbe()
    {
        if ($this->hookStatusProbe === null) {
            $themeProbe = new ReviThemeCompatibilityProbe();
            $this->hookStatusProbe = new ReviHookStatusProbe($this, $this->getHookRegistry(), $themeProbe);
        }
        return $this->hookStatusProbe;
    }

    /**
     * 8.13.0: retira del HTML final el JSON-LD Product del tema u otros modulos cuando Revi
     * publica el suyo en la ficha (ReviThemeProductSchema). PrestaShop pasa 'html' por referencia.
     */
    public function hookActionOutputHTMLBefore($params)
    {
        if (!isset($params['html']) || !is_string($params['html'])
            || strpos($params['html'], ReviThemeProductSchema::MARKER) === false
            || !(int) ReviGeneralModel::getConfig(ReviThemeProductSchema::CONFIG_KEY)) {
            return;
        }

        try {
            $params['html'] = ReviThemeProductSchema::removeForeignProductJsonLd($params['html']);
        } catch (Exception $e) {
            ReviLogger::warning('Theme product schema filter failed', array('error' => $e->getMessage()));
        }
    }

    public function hookDisplayHeader($params)
    {
        // Modo demo: nunca JSON-LD con opiniones de ejemplo en la web de pruebas.
        if (ReviGeneralModel::isDemoMode()) {
            return '';
        }

        $subscription = (int) ReviGeneralModel::getConfig('REVI_SUBSCRIPTION');
        $output = '';

        // Product schema on product pages (API first for richer schema, local fallback)
        if (ReviGeneralModel::getConfig('REVI_PRODUCT_METADATA') && $subscription >= 2 && $this->context->controller->php_self == 'product') {
            try {
                // Las URLs canónicas amigables no incluyen `id_product` en la
                // query string. El resolver usa el producto activo del
                // controlador cuando el parámetro técnico no está presente.
                $idProduct = $this->resolveCurrentProductId($params);
                if ($idProduct) {
                    $json = $this->getCachedStorefrontSchema('Product', $idProduct);
                    if (!$json) {
                        $json = $this->buildProductSchemaJson($idProduct);
                    }
                    if ($json) {
                        $output .= '<!-- Revi.io | Product Schema (server-side) -->';
                        // data-revi-schema identifica el bloque propio ante ReviThemeProductSchema.
                        $output .= '<script type="application/ld+json" data-revi-schema="product">' . $json . '</script>';
                        $output .= '<meta name="revi-schema-active" content="product">';
                    }
                }
            } catch (Exception $e) {
                ReviLogger::warning('Product schema render failed', array('error' => $e->getMessage()));
            }
        }

        // Organization/Business schema on all pages (server-side, visible to LLMs)
        if (ReviGeneralModel::getConfig('REVI_ORGANIZATION_METADATA') && $subscription >= 2) {
            try {
                $orgJson = $this->getCachedStorefrontSchema(null, 0);
                if ($orgJson) {
                    $output .= '<!-- Revi.io | Organization Schema (server-side) -->';
                    $output .= '<script type="application/ld+json">' . $orgJson . '</script>';
                    $output .= '<meta name="revi-schema-active" content="organization">';
                }
            } catch (Exception $e) {
                ReviLogger::warning('Organization schema render failed', array('error' => $e->getMessage()));
            }
        }

        return $output;
    }

    private function buildProductSchemaJson($idProduct)
    {
        $productInfo = $this->reviProductsModel->getReviProduct($idProduct);
        $lang = [
            'id_lang'  => (int) Context::getContext()->language->id,
            'iso_code' => ReviLocale::fromLanguage(Context::getContext()->language),
        ];
        $productData = $this->reviProductsModel->getProductData($idProduct, $lang['id_lang'], $lang['iso_code']);
        if (empty($productData)) {
            return null;
        }

        $category = new Category((int) $productData['id_category_default'], $lang['id_lang']);
        $currency = new Currency((int) Context::getContext()->currency->id);

        // Fix: stock can be negative (reserved), use <= 0
        if (!$productData['active']) {
            $availability = 'https://schema.org/OutOfStock';
        } elseif ($productData['stock'] <= 0 && $productData['allow_out_of_stock_orders']) {
            $availability = 'https://schema.org/BackOrder';
        } elseif ($productData['stock'] <= 0) {
            $availability = 'https://schema.org/OutOfStock';
        } else {
            $availability = 'https://schema.org/InStock';
        }

        $conditionMap = [
            'new'         => 'https://schema.org/NewCondition',
            'used'        => 'https://schema.org/UsedCondition',
            'refurbished' => 'https://schema.org/RefurbishedCondition',
        ];
        $itemCondition = isset($conditionMap[$productData['condition']]) ? $conditionMap[$productData['condition']] : 'https://schema.org/NewCondition';

        $schema = [
            '@context' => 'https://schema.org',
            '@type'    => 'Product',
            'name'     => $productData['name'],
            'url'      => $productData['url'],
            'category' => isset($category->name) ? $category->name : '',
        ];

        if (!empty($productData['description_short'])) {
            $schema['description'] = strip_tags($productData['description_short']);
        }
        if (!empty($productData['ean'])) {
            $schema['gtin13'] = $productData['ean'];
        }
        if (!empty($productData['sku'])) {
            $schema['sku'] = $productData['sku'];
        }
        if (!empty($productData['mpn'])) {
            $schema['mpn'] = $productData['mpn'];
        }
        if (!empty($productData['image_url'])) {
            $schema['image'] = $productData['image_url'];
        }
        if (!empty($productData['brand'])) {
            $schema['brand'] = ['@type' => 'Brand', 'name' => $productData['brand']];
        }
        if (!empty($productData['weight'])) {
            $schema['weight'] = [
                '@type'    => 'QuantitativeValue',
                'value'    => $productData['weight'],
                'unitCode' => 'KGM',
            ];
        }
        if (!empty($productData['features'])) {
            $schema['additionalProperty'] = array_map(function ($f) {
                $name = isset($f['name']) ? $f['name'] : (isset($f['feature_name']) ? $f['feature_name'] : '');
                $value = isset($f['value']) ? $f['value'] : (isset($f['feature_value']) ? $f['feature_value'] : '');
                return ['@type' => 'PropertyValue', 'name' => $name, 'value' => $value];
            }, $productData['features']);
        }

        $schema['offers'] = [
            '@type'           => 'Offer',
            'url'             => $productData['url'],
            'price'           => (float) $productData['price'],
            'priceCurrency'   => $currency->iso_code,
            'priceValidUntil' => date('Y-m-d', strtotime('+30 days')),
            'itemCondition'   => $itemCondition,
            'availability'    => $availability,
            'seller'          => [
                '@type' => 'Organization',
                'name'  => Configuration::get('PS_SHOP_NAME', null, null, Shop::getContextShopID()),
                'url'   => Tools::getShopDomainSsl(true, true) . __PS_BASE_URI__,
            ],
        ];

        if ((int) $productInfo['num_reviews'] > 0) {
            $schema['aggregateRating'] = [
                '@type'              => 'AggregateRating',
                'worstRating'        => 1,
                'bestRating'         => 5,
                'ratingValue'        => round((float) $productInfo['avg_rating'], 2),
                'reviewCount'        => (int) $productInfo['num_reviews'],
            ];

            // sameAs: link to Revi product profile for entity reconciliation
            $slug = ReviGeneralModel::getConfig('REVI_BUSINESS_SLUG');
            if (!empty($slug)) {
                $schema['sameAs'] = ['https://revi.io/' . ReviLocale::forPublicProfile($lang['iso_code']) . '/reviews-p/' . $slug . '/' . $idProduct];
            }
        }

        return $this->safeSchemaJsonEncode($schema, 'local_product_schema', array('id_product' => (int) $idProduct));
    }

    /**
     * Render from local storage; refreshes belong to the authenticated cron.
     * Product callers retain their locally generated JSON-LD on a cold cache.
     */
    private function getCachedStorefrontSchema($type, $idProduct)
    {
        $slug = (string) ReviGeneralModel::getConfig('REVI_BUSINESS_SLUG');
        if ($slug === '') {
            return null;
        }

        $context = $this->getSchemaRequestContext($slug, $type === 'Product');
        $scope = ReviGeneralModel::getCurrentAccountScope();
        $cacheFile = $this->getSchemaCacheFile($idProduct, $scope, $context['cache_key']);
        $cached = $this->getSafeStaleSchema($cacheFile, $type);
        if ($cached === null || !$this->isSchemaCacheFresh($cacheFile, $idProduct)) {
            $queue = new ReviSchemaRefreshQueue(Shop::getContextShopID());
            $queue->add(array(
                'product' => (int) $idProduct,
                'scope' => (int) $scope,
                'slug' => $slug,
                'query' => $context['query'],
                'key' => $context['cache_key'],
            ));
        }

        return $cached;
    }

    /** Called with an authenticated cron and its per-shop execution lock. */
    public function refreshQueuedStorefrontSchemas()
    {
        if (ReviGeneralModel::isDemoMode()
            || (int) ReviGeneralModel::getConfig('REVI_SUBSCRIPTION') < 2
            || !function_exists('curl_init')
            || $this->isSchemaFetchSuppressed()) {
            return;
        }

        $queue = new ReviSchemaRefreshQueue(Shop::getContextShopID());
        $slug = (string) ReviGeneralModel::getConfig('REVI_BUSINESS_SLUG');
        $scope = (int) ReviGeneralModel::getCurrentAccountScope();
        $productEnabled = ReviGeneralModel::getConfig('REVI_PRODUCT_METADATA');
        $organizationEnabled = ReviGeneralModel::getConfig('REVI_ORGANIZATION_METADATA');
        $completed = array();
        $deadline = microtime(true) + self::SCHEMA_REFRESH_BUDGET;

        foreach ($queue->first(self::SCHEMA_REFRESH_BATCH) as $key => $target) {
            if (microtime(true) >= $deadline) {
                break;
            }
            if (!is_array($target) || !isset($target['product'], $target['scope'], $target['slug'], $target['key'], $target['query'])
                || !is_string($target['key']) || !preg_match('/^[a-f0-9]{40}$/D', $target['key'])
                || !is_string($target['query'])) {
                $completed[] = $key;
                continue;
            }

            $idProduct = $target['product'];
            if ($slug === '' || $target['slug'] !== $slug || $target['scope'] !== $scope
                || ($idProduct ? !$productEnabled : !$organizationEnabled)) {
                $completed[] = $key;
                continue;
            }

            $cacheFile = $this->getSchemaCacheFile($idProduct, $scope, $target['key']);
            $type = $idProduct ? 'Product' : null;
            if (!is_writable(dirname($cacheFile))) {
                $completed[] = $key;
                continue;
            }

            if ($this->isSchemaCacheFresh($cacheFile, $idProduct) && $this->getSafeStaleSchema($cacheFile, $type) !== null) {
                $completed[] = $key;
                continue;
            }

            if (!$this->refreshStorefrontSchema($cacheFile, $slug, $idProduct, $target['query'], $deadline)) {
                break;
            }
            $completed[] = $key;
        }

        $queue->remove($completed);
    }

    private function getSchemaCacheFile($idProduct, $scope, $key)
    {
        $directory = _PS_MODULE_DIR_ . 'revi/cache/';
        if ($idProduct > 0) {
            return $directory . 'products/product_' . (int) $idProduct
                . ($scope > 0 ? '_s' . (int) $scope : '') . '_' . $key . '.json';
        }

        return $directory . 'org_schema_' . (int) Shop::getContextShopID() . '_' . $key . '.json';
    }

    private function isSchemaCacheFresh($cacheFile, $idProduct)
    {
        $ttl = $idProduct ? self::PRODUCT_SCHEMA_CACHE_TTL : self::ORGANIZATION_SCHEMA_CACHE_TTL;
        return is_file($cacheFile) && (time() - filemtime($cacheFile)) < $ttl;
    }

    /**
     * Return false on outage to stop this drain and preserve pending work.
     * A definitive resource miss is removed so one key cannot block the queue.
     */
    private function refreshStorefrontSchema($cacheFile, $slug, $idProduct, $query, $deadline)
    {
        $path = $idProduct
            ? '/api/public/v1/product/' . rawurlencode($slug) . '/' . (int) $idProduct . '/schema.jsonld?'
            : '/api/public/v1/business/' . rawurlencode($slug) . '/schema.jsonld?type=organization&';
        $expectedType = $idProduct ? 'Product' : null;
        $transientFailure = false;

        foreach ($this->getSchemaApiBases() as $baseUrl) {
            $timeout = min(self::SCHEMA_REFRESH_ATTEMPT_MS, (int) (($deadline - microtime(true)) * 1000));
            if ($timeout <= 0) {
                return false;
            }

            $curl = curl_init(rtrim($baseUrl, '/') . $path . $query);
            curl_setopt_array($curl, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT_MS => $timeout,
                CURLOPT_CONNECTTIMEOUT_MS => min(1000, $timeout),
                CURLOPT_NOSIGNAL => true,
                CURLOPT_HTTPHEADER => array('Accept: application/ld+json'),
                CURLOPT_SSL_VERIFYPEER => true,
            ));
            $response = curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);

            if ($status === 200) {
                $schema = $this->sanitizeSchemaJson($response, $expectedType, array('source' => 'remote_schema'));
                if ($schema !== null) {
                    $this->rememberSchemaApiBase($baseUrl);
                    $this->clearSchemaFetchFailure();
                    return $this->saveStorefrontSchema($cacheFile, $schema);
                }
            }

            $transientFailure = $transientFailure || $status === 0 || $status === 429 || $status >= 500;
        }

        if ($transientFailure) {
            $this->rememberSchemaFetchFailure();
        }

        return !$transientFailure;
    }

    private function saveStorefrontSchema($cacheFile, $schema)
    {
        $directory = dirname($cacheFile);
        $temporary = is_writable($directory) ? @tempnam($directory, 'revi-schema-') : false;
        if ($temporary === false) {
            return false;
        }

        if (@file_put_contents($temporary, $schema) === strlen($schema) && @rename($temporary, $cacheFile)) {
            return true;
        }

        @unlink($temporary);
        return false;
    }

    private function getSafeStaleSchema($cacheFile, $expectedType = null, array $context = array())
    {
        if (file_exists($cacheFile)) {
            $stale = file_get_contents($cacheFile);
            $safeStale = $this->sanitizeSchemaJson($stale, $expectedType, $context);
            if ($safeStale !== null) {
                return $safeStale;
            }
        }

        return null;
    }

    private function sanitizeSchemaJson($json, $expectedType = null, array $context = array())
    {
        if (!is_string($json) || trim($json) === '') {
            return null;
        }

        $decoded = json_decode($json, true);
        if (!is_array($decoded) || !isset($decoded['@type'])) {
            ReviLogger::warning('Invalid schema JSON ignored', $context);
            return null;
        }

        if ($expectedType !== null && $decoded['@type'] !== $expectedType) {
            $context['expected_type'] = $expectedType;
            $context['actual_type'] = is_scalar($decoded['@type']) ? $decoded['@type'] : gettype($decoded['@type']);
            ReviLogger::warning('Unexpected schema type ignored', $context);
            return null;
        }

        return $this->safeSchemaJsonEncode($decoded, 'remote_schema', $context);
    }

    private function safeSchemaJsonEncode($data, $label, array $context = array())
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        if ($json === false) {
            $context['label'] = $label;
            $context['json_error'] = function_exists('json_last_error_msg') ? json_last_error_msg() : 'error code ' . json_last_error();
            ReviLogger::warning('Schema json_encode failed', $context);
            return null;
        }

        return $json;
    }

    /** Suppress further background refreshes for ten minutes after a transport failure. */
    private function isSchemaFetchSuppressed()
    {
        $failedAt = (int) Configuration::get('REVI_SCHEMA_API_FAILED_AT', null, 0, 0);

        return $failedAt > 0 && (time() - $failedAt) < self::SCHEMA_FAILURE_TTL;
    }

    private function rememberSchemaFetchFailure()
    {
        Configuration::updateValue('REVI_SCHEMA_API_FAILED_AT', (string) time(), false, 0, 0);
    }

    private function clearSchemaFetchFailure()
    {
        if ((int) Configuration::get('REVI_SCHEMA_API_FAILED_AT', null, 0, 0) > 0) {
            Configuration::updateValue('REVI_SCHEMA_API_FAILED_AT', '0', false, 0, 0);
        }
    }

    /**
     * Returns schema API bases ordered by last successful one.
     */
    /** A language changes product content, never which remote storefront owns it. */
    private function getSchemaRequestContext($slug, $includeLanguage)
    {
        $query = array('website' => Tools::getShopDomainSsl(true, true) . __PS_BASE_URI__);
        if ($includeLanguage) {
            $query['lang'] = ReviLocale::fromLanguage(Context::getContext()->language);
        }

        return array(
            'query' => http_build_query($query, '', '&', PHP_QUERY_RFC3986),
            'cache_key' => sha1(json_encode(array((int) Shop::getContextShopID(), (string) $slug, $query))),
        );
    }

    private function getSchemaApiBases()
    {
        // Override solo para el harness de verificacion (_dev/docker): apunta el
        // fetch de schema al mock local. Solo se lee con _PS_MODE_DEV_ activo.
        $override = (defined('_PS_MODE_DEV_') && _PS_MODE_DEV_) ? getenv('REVI_SCHEMA_API_BASES_OVERRIDE') : false;
        if (!empty($override)) {
            $bases = array();
            foreach (explode(',', $override) as $overrideUrl) {
                $overrideUrl = trim($overrideUrl);
                if ($overrideUrl !== '') {
                    $bases[] = rtrim($overrideUrl, '/');
                }
            }
            if (!empty($bases)) {
                return $bases;
            }
        }

        $bases = ['https://api.revi.io', 'https://revi.io'];
        $preferred = rtrim((string) Configuration::get('REVI_SCHEMA_API_BASE_URL'), '/');

        if (!empty($preferred) && in_array($preferred, $bases, true)) {
            array_unshift($bases, $preferred);
            $bases = array_values(array_unique($bases));
        }

        return $bases;
    }

    /**
     * Persists the last working schema API base.
     */
    private function rememberSchemaApiBase($baseUrl)
    {
        $baseUrl = rtrim((string) $baseUrl, '/');
        if ($baseUrl === 'https://api.revi.io' || $baseUrl === 'https://revi.io') {
            Configuration::updateValue('REVI_SCHEMA_API_BASE_URL', $baseUrl);
        }
    }

    public function hookActionFrontControllerSetMedia()
    {
        // Modo «datos de demo»: el JS cliente apunta a {widgets}/demo y pinta la pildora discreta.
        if (ReviGeneralModel::isDemoMode()) {
            Media::addJsDef(array(
                'reviDemoWidgetsDomain' => ReviGeneralModel::getDemoWidgetsDomain(),
                'reviDemoPillLabel' => $this->l('Revi · datos de demo'),
                'reviDemoPillTitle' => $this->l('Opiniones de ejemplo, no de clientes reales. Modo de pruebas del módulo Revi.'),
            ));
        } elseif (ReviGeneralModel::getWidgetsBaseUrl() !== 'https://widgets.revi.io/') {
            // Solo con _PS_MODE_DEV_ y REVI_WIDGETS_BASE_OVERRIDE (harness): carga los widgets
            // reales de ese entorno en vez de los de produccion.
            Media::addJsDef(array(
                'reviWidgetsBaseOverride' => rtrim(ReviGeneralModel::getWidgetsBaseUrl(), '/'),
            ));
        }

        $manifest = __DIR__ . '/front-assets.php';
        $assets = is_file($manifest) ? require $manifest : array();
        $css = $this->getVersionedFrontAsset('views/css/front.css', $assets);
        $js = $this->getVersionedFrontAsset('views/js/widget.js', $assets);

        if (method_exists($this->context->controller, 'registerStylesheet') && method_exists($this->context->controller, 'registerJavascript')) {
            $this->context->controller->registerStylesheet(
                'revi-front-css',
                'modules/' . $this->name . '/' . $css
            );
            $this->context->controller->registerJavascript(
                'revi-front-js',
                'modules/' . $this->name . '/' . $js
            );
        } else {
            $this->context->controller->addCSS(
                $this->_path . $css
            );
            $this->context->controller->addJS(
                $this->_path . $js
            );
        }

        $page = isset($this->context->controller->php_self) ? $this->context->controller->php_self : '';
        if (in_array($page, array('history', 'order-detail'), true)) {
            $this->registerOrderHistoryReviewAsset($page, $assets);
        } elseif ($page === 'order-confirmation') {
            $popupAsset = $this->getVersionedFrontAsset('views/js/checkout-popup.js', $assets);
            if (method_exists($this->context->controller, 'registerJavascript')) {
                $this->context->controller->registerJavascript(
                    'revi-checkout-popup',
                    'modules/' . $this->name . '/' . $popupAsset,
                    array('position' => 'bottom', 'attributes' => 'defer')
                );
            } else {
                $this->context->controller->addJS($this->_path . $popupAsset);
            }
        }
    }

    private function registerOrderHistoryReviewAsset($page, $assets)
    {
        require_once __DIR__ . '/classes/ReviOrderHistoryReview.php';
        if (!ReviOrderHistoryReview::isEnabled($this->context)) {
            return;
        }

        $controller = $this->context->controller;
        $path = $this->getVersionedFrontAsset('views/js/order-history-review.js', $assets);
        $errorLabel = method_exists($this->context, 'getTranslator')
            ? $this->context->getTranslator()->trans('An error occurred.', array(), 'Shop.Notifications.Error')
            : Tools::displayError('An error occurred.', false, $this->context);
        Media::addJsDef(array('reviOrderHistoryReview' => array(
            'url' => $this->context->link->getModuleLink($this->name, 'orderhistoryreview', array(), true),
            'token' => Tools::getToken(ReviOrderHistoryReview::TOKEN_PURPOSE),
            'label' => html_entity_decode($this->l('Leave Review', 'order_history'), ENT_QUOTES, 'UTF-8'),
            'error' => html_entity_decode($errorLabel, ENT_QUOTES, 'UTF-8'),
            'history' => $page === 'history',
            'legacy' => version_compare(_PS_VERSION_, '1.7.0.0', '<'),
        )));
        if (method_exists($controller, 'registerJavascript')) {
            $controller->registerJavascript('revi-order-history-review', 'modules/' . $this->name . '/' . $path);
        } else {
            $controller->addJS($this->_path . $path);
        }
    }

    private function getVersionedFrontAsset($path, $assets)
    {
        if (!isset($assets[$path]) || !is_file(__DIR__ . '/' . $assets[$path])) {
            return $path;
        }

        // Keep explicit theme overrides discoverable by the native asset managers.
        $relativeModulePath = 'modules/' . $this->name . '/' . $path;
        foreach (array('_PS_THEME_DIR_', '_PS_PARENT_THEME_DIR_') as $constant) {
            $directory = defined($constant) ? constant($constant) : '';
            if ($directory !== '' && is_file($directory . $relativeModulePath)) {
                return $path;
            }
        }

        // CCC uses the local file path, rather than the query string, to identify its bundle.
        return $assets[$path];
    }

    private function createToken()
    {
        // Generar y guardar el token cron si no existe
        if (!ReviGeneralModel::getConfig('REVI_CRON_TOKEN')) {
            $token = Tools::passwdGen(32);
            ReviGeneralModel::setConfig('REVI_CRON_TOKEN', $token);
        }
    }

    /**
     * Sustituye el token del cron de la cuenta vigente por uno nuevo (Support #8152):
     * la URL anterior deja de autorizar cron, sync y diagnostico. Solo por POST del
     * back-office con el token de administrador. No toca la security key de Revi,
     * que esos endpoints siguen aceptando y que el modulo no puede rotar.
     *
     * @return array Mensaje para la cabecera de la pantalla de configuracion.
     */
    private function regenerateCronTokenFromBackOffice()
    {
        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
        if ($method !== 'POST') {
            return ['label' => 'danger', 'message' => $this->l('Acción no válida.')];
        }
        if (!$this->isAdminRequestTokenValid()) {
            return ['label' => 'danger', 'message' => $this->l('Token inválido.')];
        }

        // El formulario lleva la huella del token con el que se pintó. Si ya no coincide,
        // es un reenvío (F5 tras confirmar) o el token cambió desde otra pestaña: volver a
        // regenerar invalidaría el comando que el comercio acaba de copiar.
        $currentToken = (string) ReviGeneralModel::getConfig('REVI_CRON_TOKEN');
        $postedFingerprint = (string) Tools::getValue('REVI_CRON_TOKEN_FINGERPRINT');
        if ($currentToken !== '' && !$this->timingSafeEquals(self::cronTokenFingerprint($currentToken), $postedFingerprint)) {
            return [
                'label' => 'success',
                'message' => $this->l('Token del cron regenerado. La URL anterior ya no funciona: actualiza la tarea programada con el nuevo comando.'),
            ];
        }

        $newToken = Tools::passwdGen(32);
        ReviGeneralModel::setConfig('REVI_CRON_TOKEN', $newToken);
        if ((string) ReviGeneralModel::getConfig('REVI_CRON_TOKEN') !== $newToken) {
            ReviLogger::error('Cron token regeneration was not persisted', array(
                'account_scope' => ReviGeneralModel::getCurrentAccountScope(),
            ));

            return ['label' => 'danger', 'message' => $this->l('No se ha podido regenerar el token del cron. Inténtalo de nuevo.')];
        }

        ReviLogger::info('Cron token regenerated from back office', array(
            'account_scope' => ReviGeneralModel::getCurrentAccountScope(),
            'employee_id' => isset($this->context->employee->id) ? (int) $this->context->employee->id : 0,
        ));

        // El panel de Conexiones de Revi muestra la cron_url que reporta el modulo. El
        // token nuevo cambia la huella: si este intento falla, queda pendiente y lo
        // repite la siguiente visita a la configuracion (y el cron).
        try {
            $generalModel = $this->reviGeneralModel;
            ReviGeneralModel::runInteractive(function () use ($generalModel) {
                return $generalModel->sendModuleVersionIfPending();
            });
        } catch (Exception $e) {
            ReviLogger::warning('Cron URL report after token regeneration failed', array('error' => $e->getMessage()));
        } catch (Throwable $e) {
            ReviLogger::warning('Cron URL report after token regeneration failed', array('error' => $e->getMessage()));
        }

        return [
            'label' => 'success',
            'message' => $this->l('Token del cron regenerado. La URL anterior ya no funciona: actualiza la tarea programada con el nuevo comando.'),
        ];
    }

    /**
     * Huella corta del token del cron para detectar reenvíos del formulario sin
     * publicar el token en un campo más.
     */
    private static function cronTokenFingerprint($token)
    {
        return substr(sha1((string) $token), 0, 16);
    }

    /**
     * Borra los `config_<iso>.xml` que hayan quedado obsoletos.
     *
     * PrestaShop cachea ahi el nombre/version/descripcion del modulo por idioma. El ZIP no los trae
     * ni los refresca (solo lleva `config.xml`), asi que tras reemplazar ficheros pueden seguir
     * anunciando una version antigua y dejar a PrestaShop ciego a la actualizacion. Se borran solo
     * los que declaran una version distinta a la del codigo en ejecucion; PrestaShop los regenera.
     *
     * `config.xml` (el de ingles) NO se toca: ese es nuestro, viene en el ZIP y es la fuente buena.
     */
    private function purgeStaleConfigXmlCache()
    {
        $moduleDir = _PS_MODULE_DIR_ . $this->name . '/';

        foreach ((array) @glob($moduleDir . 'config_*.xml') as $cacheFile) {
            $contents = @file_get_contents($cacheFile);
            if ($contents === false) {
                continue;
            }

            // Solo se borra si el cache declara una version distinta de la que se esta ejecutando.
            if (preg_match('#<version>\s*(?:<!\[CDATA\[)?\s*([0-9.]+)#', $contents, $matches)
                && trim($matches[1]) !== (string) $this->version
            ) {
                @unlink($cacheFile);
                ReviLogger::info('Removed stale PrestaShop module config cache', array(
                    'file' => basename($cacheFile),
                    'cached_version' => trim($matches[1]),
                    'module_version' => $this->version,
                ));
            }
        }
    }

    /**
     * Repara una instalacion que se quedo a medio actualizar.
     *
     * Si PrestaShop extrae los ficheros nuevos pero no completa el upgrade, la tienda queda con el
     * codigo nuevo y `ps_module.version` en la version vieja. Ese estado no se arregla solo ni desde
     * el back office: `ModuleDataUpdater::upgrade()` pide a `Module::getModulesOnDisk()` la version
     * "en disco", y esa lectura puede devolver un valor obsoleto (el cache `config_<iso>.xml` que
     * genera PrestaShop y que el ZIP no refresca). Si esa version no es mayor que la registrada,
     * `needUpgrade()` dice que no hay nada que hacer y el boton "Actualizar" no hace *nada*, sin
     * error ni log. Caso real: ticket #7977 (`revi.laravel.support/_docs/tickets/7977.md`).
     *
     * Aqui se replica el flujo de PrestaShop saltandose ese eslabon: la version de referencia es
     * `$this->version`, que es la del codigo que se esta ejecutando, no la de ningun cache.
     *
     * @return bool true si se aplico alguna reparacion
     */
    private function selfHealRegisteredVersion()
    {
        try {
            $this->purgeStaleConfigXmlCache();

            $registeredVersion = Db::getInstance()->getValue(
                'SELECT `version` FROM `' . _DB_PREFIX_ . 'module` WHERE `name` = \'' . pSQL($this->name) . '\''
            );

            if (empty($registeredVersion) || !Tools::version_compare($registeredVersion, $this->version, '<')) {
                return false;
            }

            // El modulo soporta desde PS 1.6 y esta rutina se apoya en la API legacy de upgrades.
            // Si una version de PrestaShop no la expone, se deja el estado como esta en vez de
            // reventar: sin auto-curacion, pero sin romper la tienda.
            if (!method_exists('Module', 'initUpgradeModule')
                || !method_exists('Module', 'upgradeModuleVersion')
                || !method_exists($this, 'runUpgradeModule')
            ) {
                ReviLogger::warning('Skipping module version self-heal: legacy upgrade API unavailable', array(
                    'ps_version' => _PS_VERSION_,
                ));

                return false;
            }

            // Forma minima que espera Module::initUpgradeModule().
            $descriptor = new stdClass();
            $descriptor->name = $this->name;
            $descriptor->version = $this->version;
            $descriptor->database_version = $registeredVersion;
            $descriptor->installed = 1;

            if (Module::initUpgradeModule($descriptor)) {
                $this->runUpgradeModule();
            }

            // Los upgrades van envueltos en ReviUpgradeGuard, asi que no pueden dejar el modulo
            // desactivado; alinear la version cierra el estado zombi.
            Module::upgradeModuleVersion($this->name, $this->version);

            ReviLogger::info('Revi module version self-healed', array(
                'from' => $registeredVersion,
                'to' => $this->version,
            ));

            return true;
        } catch (Exception $e) {
            ReviLogger::error('Error self-healing module version', array('error' => $e->getMessage()));

            return false;
        } catch (Throwable $e) {
            // PHP 7+: los Error (TypeError, fatal al incluir un fichero de upgrade...) no son
            // Exception. Sin esto, la pantalla de Configurar devolveria un 500 y el comerciante
            // perderia el unico sitio desde el que se repara una instalacion a medias.
            ReviLogger::error('Fatal error self-healing module version', array('error' => $e->getMessage()));

            return false;
        }
    }

    private function normalizeProductWidgetLocation($location)
    {
        $allowedLocations = ['extra_content', 'footer_product'];

        if (!is_scalar($location)) {
            return 'extra_content';
        }

        $location = trim((string) $location);

        if (!in_array($location, $allowedLocations, true)) {
            return 'extra_content';
        }

        return $location;
    }

    private function getProductWidgetLocation()
    {
        return $this->normalizeProductWidgetLocation(ReviGeneralModel::getConfig('REVI_PRODUCT_WIDGET_LOCATION'));
    }

    private function shouldRenderProductWidgetsIn($location)
    {
        return $this->getProductWidgetLocation() === $location;
    }

    /**
     * Paginas en las que se pinta el widget «Fotos de clientes» por el hook
     * displayContentWrapperBottom, en orden fijo. Valores fuera de la lista se descartan.
     *
     * @param mixed $pages Lista o CSV
     * @return string[]
     */
    private function normalizePhotosWidgetPages($pages)
    {
        if (is_scalar($pages)) {
            $pages = explode(',', (string) $pages);
        }

        if (!is_array($pages)) {
            return [];
        }

        $selected = [];
        foreach ($pages as $page) {
            if (is_scalar($page)) {
                $selected[] = strtolower(trim((string) $page));
            }
        }

        return array_values(array_intersect($this->getPhotosWidgetPageOptions(), $selected));
    }

    /** Sin constante de array: el modulo conserva compatibilidad con PHP 5.4. */
    private function getPhotosWidgetPageOptions()
    {
        return ['home', 'category', 'product', 'cms'];
    }

    /**
     * Plan minimo del widget «Fotos de clientes»: Premium (3), el mismo que exige Widgets
     * (`widgets.photo_carousel.min_plan`). Por debajo, Widgets lo devuelve vacio.
     */
    private function canUsePhotosWidget()
    {
        return (int) ReviGeneralModel::getConfig('REVI_SUBSCRIPTION') >= 3;
    }

    private function getPhotosWidgetPages()
    {
        return $this->normalizePhotosWidgetPages(ReviGeneralModel::getConfig('REVI_PHOTOS_WIDGET_PAGES'));
    }

    /**
     * Tipo de pagina publica actual en los terminos de REVI_PHOTOS_WIDGET_PAGES, o '' si el
     * widget no tiene posicion automatica en ella (busqueda, carrito, cuenta...).
     */
    private function getCurrentPhotosWidgetPage()
    {
        $controller = isset($this->context->controller) ? $this->context->controller : null;
        $phpSelf = ($controller && isset($controller->php_self) && is_scalar($controller->php_self))
            ? (string) $controller->php_self
            : '';
        $pagesByController = [
            'index' => 'home',
            'category' => 'category',
            'product' => 'product',
            'cms' => 'cms',
        ];

        return isset($pagesByController[$phpSelf]) ? $pagesByController[$phpSelf] : '';
    }

    /** Casilla «Mostrar el Sello Revi en el pie de página» (8.6.0); ausente equivale a apagada. */
    private function isSealFooterEnabled()
    {
        return $this->normalizeBooleanValue(ReviGeneralModel::getConfig('REVI_SEAL_FOOTER'), 0) === 1;
    }

    /**
     * Hook del pie en el que se pinta el sello. displayFooterBefore (PS 1.7+: classic lo invoca
     * en su propio contenedor, sobre las columnas del pie) es exclusivo
     * del sello, asi que encenderlo no activa el widget flotante, que vive en displayFooter.
     * PS 1.6 no tiene displayFooterBefore: alli se usa displayFooter junto al flotante.
     */
    private function getSealFooterHookId()
    {
        return version_compare(_PS_VERSION_, '1.7.0.0', '>=') ? 'displayFooterBefore' : 'displayFooter';
    }

    /** Sello en el pie, centrado y sin reserva de alto; '' si la casilla esta apagada o no hay sello. */
    private function renderSealFooter()
    {
        if (!$this->isSealFooterEnabled()) {
            return '';
        }

        $html = (string) $this->reviWidget('seal');

        return $html === '' ? '' : '<div class="revi-seal-footer">' . $html . '</div>';
    }

    private function isCreativeElementsModuleWidgetCall()
    {
        if (!function_exists('debug_backtrace')) {
            return false;
        }

        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 20) as $frame) {
            $class = isset($frame['class']) ? (string) $frame['class'] : '';
            $file = isset($frame['file']) ? str_replace('\\', '/', (string) $frame['file']) : '';

            if (stripos($class, 'ModulesXPremiumXWidgetsXModule') !== false) {
                return true;
            }

            if (stripos($file, '/creativeelements/modules/premium/widgets/module.php') !== false) {
                return true;
            }
        }

        return false;
    }

    private function updateProductWidgetLocationForHook($hookId, $action)
    {
        if ($action !== 'activate') {
            return;
        }

        if ($hookId === 'displayProductExtraContent') {
            ReviGeneralModel::setConfig('REVI_PRODUCT_WIDGET_LOCATION', 'extra_content');
        } elseif ($hookId === 'displayFooterProduct') {
            ReviGeneralModel::setConfig('REVI_PRODUCT_WIDGET_LOCATION', 'footer_product');
        }
    }

    /**
     * Returns the diagnostic rows for a given hook group, ready to feed the admin template.
     * Each row follows the shape produced by ReviHookStatusProbe::probe().
     *
     * @param string $group One of ReviHookDefinition::GROUP_*
     * @return array[]
     */
    public function getHookGroupDiagnostics($group)
    {
        return $this->getHookStatusProbe()->probeGroup($group, $this->getProductWidgetLocation());
    }

    /**
     * Aggregated counters over the full hook catalog for the mini-dashboard.
     *
     * @return array{good:int, info:int, warning:int, danger:int, neutral:int, total:int, theme:?string, last_scan_relative:?string}
     */
    public function getHookAggregates()
    {
        $counters = ['good' => 0, 'info' => 0, 'warning' => 0, 'danger' => 0, 'neutral' => 0, 'total' => 0];
        foreach ($this->getHookRegistry()->all() as $def) {
            if (!$this->getHookStatusProbe()->isListed($def)) {
                continue;
            }
            $row = $this->getHookStatusProbe()->probe($def, $this->getProductWidgetLocation());
            $counters['total']++;
            if (isset($counters[$row['tone']])) {
                $counters[$row['tone']]++;
            }
        }

        $themeProbe = new ReviThemeCompatibilityProbe();
        $themeName = null;
        $lastScanRelative = null;
        $cacheKey = 'REVI_THEME_HOOKS_' . strtoupper(preg_replace('/[^a-z0-9]+/i', '_', (string) (defined('_THEME_NAME_') ? _THEME_NAME_ : 'unknown')));
        $raw = (string) Configuration::get($cacheKey);
        if ($raw !== '') {
            $data = json_decode($raw, true);
            if (is_array($data) && !empty($data['ts'])) {
                $themeName = isset($data['theme']) ? (string) $data['theme'] : null;
                $lastScanRelative = $this->formatRelativeTime(date('Y-m-d H:i:s', (int) $data['ts']));
            }
        }

        $counters['theme'] = $themeName;
        $counters['last_scan_relative'] = $lastScanRelative;
        return $counters;
    }

    /**
     * Returns the full hook catalog grouped and ready for the Sincronización accordion.
     *
     * @return array<string, array{title:string, description:string, rows:array[]}>
     */
    public function getFullHookCatalog()
    {
        $groupOrder = [
            ReviHookDefinition::GROUP_REQUIRED => [
                'title' => $this->l('Esenciales del módulo'),
                'description' => $this->l('Imprescindibles para el funcionamiento. No pueden desactivarse.'),
            ],
            ReviHookDefinition::GROUP_REVIEW_PAGE => [
                'title' => $this->l('Página pública de reseñas'),
                'description' => $this->l('Ruta /reviewspage y widget general para publicar las reseñas de la tienda.'),
            ],
            ReviHookDefinition::GROUP_DISPLAY_PRODUCT => [
                'title' => $this->l('Ficha de producto'),
                'description' => $this->l('Hooks que pintan bloques dentro de la página de producto.'),
            ],
            ReviHookDefinition::GROUP_DISPLAY_LIST => [
                'title' => $this->l('Listados de producto'),
                'description' => $this->l('Estrellas y reseñas en categorías, buscador y carruseles.'),
            ],
            ReviHookDefinition::GROUP_DISPLAY_GLOBAL => [
                'title' => $this->l('Widgets globales'),
                'description' => $this->l('Home, footer, reassurance, sidebar.'),
            ],
            ReviHookDefinition::GROUP_MANUAL_WIDGET => [
                'title' => $this->l('Widgets manuales (para integradores)'),
                'description' => $this->l('Sólo aparecen si los invocas desde tu plantilla. Copia el snippet donde quieras que aparezcan.'),
            ],
            ReviHookDefinition::GROUP_OPT_IN => [
                'title' => $this->l('Disponibles bajo demanda'),
                'description' => $this->l('No se instalan por defecto. Actívalos si tu theme o integración los necesita.'),
            ],
        ];

        $catalog = [];
        foreach ($groupOrder as $groupId => $meta) {
            $rows = $this->getHookGroupDiagnostics($groupId);
            $catalog[$groupId] = [
                'title' => $meta['title'],
                'description' => $meta['description'],
                'rows' => $rows,
                'registered_count' => count(array_filter($rows, function ($r) { return !empty($r['registered']); })),
                'total_count' => count($rows),
            ];
        }

        return $catalog;
    }

    /**
     * Helper for the template: true when any hook in the array is not registered.
     *
     * @param array[] $rows
     * @return bool
     */
    public function rowsHaveMissingHook(array $rows)
    {
        foreach ($rows as $row) {
            if (empty($row['registered'])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Helper for the template: true when any hook in the array is registered but the theme
     * does not appear to invoke it.
     *
     * @param array[] $rows
     * @return bool
     */
    public function rowsHaveThemeMismatch(array $rows)
    {
        foreach ($rows as $row) {
            if (!empty($row['registered']) && $row['theme_renders'] === false) {
                return true;
            }
        }
        return false;
    }

    /**
     * @return array{repaired:int, failed:string[]}
     */
    private function repairMissingHooks()
    {
        $installer = new ReviHookInstaller($this, $this->getHookRegistry());
        return $installer->repairMissing();
    }

    private function normalizeBooleanValue($value, $default = 0)
    {
        if ($value === null || $value === '' || $value === false) {
            return (int) $default;
        }

        return ((string) $value === '1' || $value === 1 || $value === true) ? 1 : 0;
    }

    private function normalizeChoice($value, array $allowedValues, $defaultValue)
    {
        if (!is_scalar($value)) {
            return $defaultValue;
        }

        $value = (string) $value;

        if (!in_array($value, $allowedValues, true)) {
            return $defaultValue;
        }

        return $value;
    }

    private function normalizeIdList($values)
    {
        if (!is_array($values)) {
            return [];
        }

        $normalizedValues = [];

        foreach ($values as $value) {
            $value = (int) $value;

            if ($value > 0) {
                $normalizedValues[] = $value;
            }
        }

        $normalizedValues = array_values(array_unique($normalizedValues));
        sort($normalizedValues);

        return $normalizedValues;
    }

    private function normalizeProductListAlign($value)
    {
        return $this->normalizeChoice($value, ['center', 'left'], 'center');
    }

    private function getProductListAlign()
    {
        return $this->normalizeProductListAlign(ReviGeneralModel::getConfig('REVI_DISPLAY_PRODUCT_LIST_ALIGN'));
    }

    private function normalizeProductListStarsStyle($value, $defaultValue = 'yellow')
    {
        return $this->normalizeChoice($value, ['yellow', 'charcoal', 'square'], $defaultValue);
    }

    private function getProductListStarsStyle()
    {
        return $this->normalizeProductListStarsStyle(ReviGeneralModel::getConfig('REVI_PRODUCT_LIST_STARS_STYLE'));
    }

    private function getListingRatingGlyphTemplate()
    {
        // A theme can override product_list.tpl without copying this partial.
        return __DIR__ . '/views/templates/hook/listing-rating-glyph.tpl';
    }

    private function getListingRatingCompileId()
    {
        // The compiled templates must follow the module version even when Smarty never recompiles.
        $theme = method_exists($this, 'getDefaultCompileId')
            ? $this->getDefaultCompileId()
            : (defined('_THEME_NAME_') ? _THEME_NAME_ : '');
        $languageId = isset($this->context->language->id) ? (int) $this->context->language->id : 0;

        return $theme . '|revi-' . $this->version . '|lang-' . $languageId;
    }

    private function normalizeProductListNoReviewsMode($value)
    {
        return $this->normalizeChoice($value, ['hidden', 'stars', 'space'], 'stars');
    }

    private function getProductListNoReviewsMode()
    {
        $displayEmpty = (int) ReviGeneralModel::getConfig('REVI_DISPLAY_PRODUCT_LIST_EMPTY');
        $displayBlankSpace = (int) ReviGeneralModel::getConfig('REVI_DISPLAY_PRODUCT_LIST_BLANK_SPACE');

        if ($displayEmpty === 1) {
            return 'stars';
        }

        if ($displayBlankSpace === 1) {
            return 'space';
        }

        return 'hidden';
    }

    private function getProductListNoReviewsConfigValues($mode)
    {
        $mode = $this->normalizeProductListNoReviewsMode($mode);

        if ($mode === 'hidden') {
            return [
                'REVI_DISPLAY_PRODUCT_LIST_EMPTY' => 0,
                'REVI_DISPLAY_PRODUCT_LIST_BLANK_SPACE' => 0,
            ];
        }

        if ($mode === 'space') {
            return [
                'REVI_DISPLAY_PRODUCT_LIST_EMPTY' => 0,
                'REVI_DISPLAY_PRODUCT_LIST_BLANK_SPACE' => 1,
            ];
        }

        return [
            'REVI_DISPLAY_PRODUCT_LIST_EMPTY' => 1,
            'REVI_DISPLAY_PRODUCT_LIST_BLANK_SPACE' => 0,
        ];
    }

    private function normalizeSyncProductDescription($value)
    {
        return (int) $this->normalizeChoice($value, ['0', '1', '2', '3'], '0');
    }

    private function normalizeWidgetReserveHeight($value)
    {
        if (!is_scalar($value)) {
            return '';
        }

        $value = strtolower(trim((string) $value));
        if ($value === '') {
            return '';
        }

        if (substr($value, -2) === 'px') {
            $value = trim(substr($value, 0, -2));
        }

        if (!preg_match('/^\d+(\.\d+)?$/', $value)) {
            return '';
        }

        $height = (float) $value;
        if ($height <= 0 || $height > 2000) {
            return '';
        }

        if (floor($height) == $height) {
            return (string) (int) $height . 'px';
        }

        return rtrim(rtrim(number_format($height, 2, '.', ''), '0'), '.') . 'px';
    }

    private function getDefaultWidgetReserveHeight($widgetTypeName)
    {
        $defaults = array(
            'questions' => '360px',
            'questions_small' => '60px',
            'stars' => '60px',
        );

        return isset($defaults[$widgetTypeName]) ? $defaults[$widgetTypeName] : '';
    }

    private function getWidgetReserveConfigKey($widgetTypeName)
    {
        if (!is_scalar($widgetTypeName)) {
            return '';
        }

        $widgetTypeName = strtolower(trim((string) $widgetTypeName));
        $widgetTypeName = preg_replace('/[^a-z0-9_]+/', '_', $widgetTypeName);
        $widgetTypeName = trim($widgetTypeName, '_');

        if ($widgetTypeName === '') {
            return '';
        }

        return 'REVI_WIDGET_RESERVE_' . strtoupper($widgetTypeName);
    }

    private function getWidgetReserveHeight($widgetTypeName)
    {
        if ($widgetTypeName === 'floating' || $widgetTypeName === 'popup') {
            return '';
        }

        $configKey = $this->getWidgetReserveConfigKey($widgetTypeName);
        if ($configKey !== '') {
            $configuredHeight = $this->normalizeWidgetReserveHeight(ReviGeneralModel::getConfig($configKey));
            if ($configuredHeight !== '') {
                return $configuredHeight;
            }
        }

        return $this->getDefaultWidgetReserveHeight($widgetTypeName);
    }

    private function shouldUseInlineWidgetReserveStyle()
    {
        return $this->normalizeBooleanValue(ReviGeneralModel::getConfig('REVI_WIDGET_RESERVE_INLINE_STYLE'), 0) === 1;
    }

    private function assignWidgetReserveVariables($widgetTypeName)
    {
        $reserveHeight = $this->getWidgetReserveHeight($widgetTypeName);

        $this->context->smarty->assign(array(
            'reviWidgetType' => is_scalar($widgetTypeName) ? (string) $widgetTypeName : '',
            'reviReserveHeight' => $reserveHeight,
            'reviReserveStyle' => ($reserveHeight !== '' && $this->shouldUseInlineWidgetReserveStyle()) ? $reserveHeight : '',
        ));
    }

    private function countSelectedItems(array $items)
    {
        $count = 0;

        foreach ($items as $item) {
            if (!empty($item['selected'])) {
                ++$count;
            }
        }

        return $count;
    }

    /**
     * Modo «datos de demo»: activar/desactivar desde la pantalla de ajustes (y desde la
     * pantalla inicial sin API key). Con key, la configuracion de widgets se refresca por
     * lectura; sin key, los widgets vienen de la cuenta demo de Revi.
     */
    private function applyDemoModeSubmission()
    {
        if (!isset($_SERVER['REQUEST_METHOD']) || strtoupper((string) $_SERVER['REQUEST_METHOD']) !== 'POST') {
            return [['label' => 'danger', 'message' => $this->l('Acción no válida.')]];
        }

        if (ReviGeneralModel::isServerDemoMode()) {
            return [[
                'label' => 'warning',
                'message' => $this->l('Este modo lo ha activado Revi porque otra web ya envía pedidos con esta clave de conexión. Si esta es tu tienda real, usa «Esta es mi tienda real»; si no, mantenla como web de pruebas.'),
            ]];
        }
        if (Tools::isSubmit('submitDemoModeOff')) {
            $this->reviGeneralModel->disableDemoMode();

            return [[
                'label' => 'success',
                'message' => trim((string) ReviGeneralModel::getConfig('REVI_API_KEY')) !== ''
                    ? $this->l('Modo de datos de demostración desactivado. La sincronización normal podrá reanudarse en la siguiente ejecución programada o manual si la conexión con Revi está activa. Si esta no es tu tienda real, elimina su clave de conexión con Revi.')
                    : $this->l('Modo datos de demo desactivado. Esta web queda sin conectar hasta que añadas tu clave de conexión con Revi.'),
            ]];
        }

        $result = $this->reviGeneralModel->enableDemoMode();
        if (!$result['ok']) {
            $this->reviGeneralModel->disableDemoMode();

            return [[
                'label' => 'danger',
                'message' => $result['source'] === ReviGeneralModel::DEMO_SOURCE_REVI
                    ? $this->l('No se pudieron obtener los widgets de demostración de Revi. Comprueba la conexión del servidor e inténtalo de nuevo.')
                    : $this->l('No se pudo leer la configuración de tu cuenta de Revi. Comprueba la clave de conexión con Revi e inténtalo de nuevo.'),
            ]];
        }

        return [[
            'label' => 'success',
            'message' => $result['source'] === ReviGeneralModel::DEMO_SOURCE_REVI
                ? sprintf($this->l('Modo datos de demo activado con la cuenta de demostración de Revi (%d widgets). No se sincroniza nada.'), (int) $result['widgets'])
                : sprintf($this->l('Modo datos de demo activado con tu configuración de widgets (%d widgets) y opiniones de ejemplo. No se sincroniza nada con tu cuenta.'), (int) $result['widgets']),
        ]];
    }

    /** «Esta es mi tienda real»: reclama produccion para esta web y sale del demo automatico. */
    private function applyClaimProductionSubmission()
    {
        if (!isset($_SERVER['REQUEST_METHOD']) || strtoupper((string) $_SERVER['REQUEST_METHOD']) !== 'POST') {
            return [['label' => 'danger', 'message' => $this->l('Acción no válida.')]];
        }
        if (!ReviGeneralModel::isServerDemoMode()) {
            return [['label' => 'warning', 'message' => $this->l('Esta web no está en modo demo automático: no hay nada que reclamar.')]];
        }
        if ((string) Tools::getValue('revi_claim_confirm') !== '1') {
            return [['label' => 'danger', 'message' => $this->l('Marca la casilla de confirmación para continuar.')]];
        }

        $result = $this->reviGeneralModel->claimProduction();
        if (!$result['ok']) {
            if (isset($result['code']) && $result['code'] === 'PRODUCTION_CLAIM_REQUIRES_MIGRATION') {
                // El bloque de cuenta muestra los siguientes pasos en el idioma del panel.
                return [];
            }
            return [[
                'label' => 'danger',
                'message' => $result['errormsg'] !== ''
                    ? sprintf($this->l('Revi no ha aceptado el cambio: %s'), $result['errormsg'])
                    : $this->l('Revi no ha aceptado el cambio. Inténtalo de nuevo o decide desde tu panel de Revi (Conexiones).'),
            ]];
        }

        // La tienda real ha cambiado: Revi debe volver a oir esta web aunque la version
        // ya constara como reportada; si ahora falla, lo repiten la configuracion y el cron.
        ReviGeneralModel::markModuleVersionReportPending();
        $generalModel = $this->reviGeneralModel;
        ReviGeneralModel::runInteractive(function () use ($generalModel) {
            return $generalModel->sendModuleVersionIfPending();
        });

        return [[
            'label' => 'success',
            'message' => $this->l('Esta instalación está seleccionada ahora como tienda real en Revi. Comprueba su estado de sincronización. La instalación anterior podrá detectar el modo de demostración en una consulta posterior y deshacer este cambio durante los 7 días siguientes a la confirmación.'),
        ]];
    }

    /** «Deshacer»: esta web (tienda real anterior) deshace el claim que la supero y vuelve a enviar pedidos. */
    private function applyUndoProductionClaimSubmission()
    {
        if (!isset($_SERVER['REQUEST_METHOD']) || strtoupper((string) $_SERVER['REQUEST_METHOD']) !== 'POST') {
            return [['label' => 'danger', 'message' => $this->l('Acción no válida.')]];
        }
        if (ReviGeneralModel::getProductionClaim() === null) {
            return [['label' => 'warning', 'message' => $this->l('No hay ningún cambio de tienda real que deshacer desde esta web (o la ventana de 7 días ya ha pasado).')]];
        }

        $result = $this->reviGeneralModel->undoProductionClaim();
        if (!$result['ok']) {
            if ($result['code'] === 'CLAIM_EXPIRED') {
                return [['label' => 'warning', 'message' => $this->l('Ese cambio ya no se puede deshacer: han pasado más de 7 días o ya se deshizo. Si esta sigue siendo tu tienda real, usa «Esta es mi tienda real».')]];
            }
            if ($result['code'] === 'CLAIM_NOT_FOUND' || $result['code'] === 'CLAIM_NOT_PREVIOUS_STORE') {
                return [['label' => 'warning', 'message' => $this->l('Revi no reconoce ese cambio desde esta web. Si esta sigue siendo tu tienda real, usa «Esta es mi tienda real» o decide desde tu panel de Revi (Conexiones).')]];
            }

            return [[
                'label' => 'danger',
                'message' => $result['errormsg'] !== ''
                    ? sprintf($this->l('Revi no ha podido deshacer el cambio: %s'), $result['errormsg'])
                    : $this->l('Revi no ha podido deshacer el cambio. Inténtalo de nuevo o decide desde tu panel de Revi (Conexiones).'),
            ]];
        }

        // La tienda real ha cambiado: Revi debe volver a oir esta web aunque la version
        // ya constara como reportada; si ahora falla, lo repiten la configuracion y el cron.
        ReviGeneralModel::markModuleVersionReportPending();
        $generalModel = $this->reviGeneralModel;
        ReviGeneralModel::runInteractive(function () use ($generalModel) {
            return $generalModel->sendModuleVersionIfPending();
        });

        return [[
            'label' => 'success',
            'message' => $this->l('Cambio deshecho: Revi vuelve a seleccionar esta instalación como tienda real. Comprueba su estado de sincronización. La otra instalación detectará el modo de demostración en una consulta posterior a Revi.'),
        ]];
    }

    /** Fecha ISO del servidor en el formato del empleado (fallback: tal cual). */
    private function formatClaimDate($iso)
    {
        $ts = $iso !== '' ? strtotime((string) $iso) : false;
        if ($ts === false) {
            return (string) $iso;
        }

        return Tools::displayDate(date('Y-m-d H:i:s', $ts), null, true);
    }

    private function getDemoDaysActive()
    {
        $since = (string) ReviGeneralModel::getConfig('REVI_DEMO_ACTIVATED_AT');
        if (!ReviGeneralModel::isDemoMode() || $since === '') {
            return 0;
        }
        $timestamp = strtotime($since);
        if ($timestamp === false) {
            return 0;
        }

        return (int) floor(max(0, time() - $timestamp) / 86400);
    }

    /**
     * Estrellas de listado en modo demo: valoracion determinista por producto (3,5-5,0 y
     * 3-47 opiniones) para que el listado se vea poblado sin tabla local ni API.
     */
    private function buildDemoProductListInfo($idProduct)
    {
        $seed = crc32('revi-demo-' . (int) $idProduct);

        return [
            'id_product' => (int) $idProduct,
            'num_reviews' => 3 + ($seed % 45),
            'avg_rating' => round(3.5 + (($seed >> 8) % 16) / 10, 1),
        ];
    }

    private function buildConnectionStatus()
    {
        $hasApiKey = trim((string) ReviGeneralModel::getConfig('REVI_API_KEY')) !== '';
        $hasVerifiedConnection = trim((string) ReviGeneralModel::getConfig('REVI_SECURITY_KEY')) !== '';

        // Modo «datos de demo»: la pantalla completa de ajustes se muestra aunque no
        // haya API key (los widgets vienen de la cuenta demo de Revi).
        if (ReviGeneralModel::isServerDemoMode()) {
            return [
                'connected' => true,
                'label' => $this->l('Web de pruebas detectada · modo demo'),
                'description' => $this->l('Otra tienda ya envía pedidos con esta clave de conexión con Revi. Aquí los widgets muestran opiniones de ejemplo y este módulo omite la sincronización de pedidos y productos.'),
                'class' => 'is-demo',
            ];
        }

        if (ReviGeneralModel::isDemoMode()) {
            return [
                'connected' => true,
                'label' => $this->l('Modo datos de demo'),
                'description' => $hasApiKey
                    ? $this->l('Los widgets usan tu configuración de Revi con opiniones de ejemplo. No se sincroniza nada con tu cuenta.')
                    : $this->l('Los widgets usan la cuenta de demostración de Revi con opiniones de ejemplo. No hay ninguna cuenta conectada.'),
                'class' => 'is-demo',
            ];
        }

        if (!$hasApiKey) {
            return [
                'connected' => false,
                'label' => $this->l('Falta configurar'),
                'description' => $this->l('Añade tu API key para conectar la tienda con Revi.'),
                'class' => 'is-pending',
            ];
        }

        if (!$hasVerifiedConnection) {
            return [
                'connected' => false,
                'label' => $this->l('Pendiente de verificar'),
                'description' => $this->l('Hay una API key guardada, pero todavía no hemos podido verificar la conexión con Revi.'),
                'class' => 'is-pending',
            ];
        }

        return [
            'connected' => true,
            'label' => $this->l('API key guardada'),
            'description' => $this->l('La API key está guardada y la conexión con Revi se ha verificado correctamente.'),
            'class' => 'is-ready',
        ];
    }

    private function buildActivationChecklist(array $orderStatusValid, array $multistores, $numProductsLeft, $numOrdersLeft)
    {
        $connectionStatus = $this->buildConnectionStatus();
        $selectedValidStatuses = $this->countSelectedItems($orderStatusValid);
        $selectedStores = $this->countSelectedItems($multistores);
        $hasMultipleStores = count($multistores) > 1;

        return [
            [
                'label' => $connectionStatus['label'],
                'description' => $connectionStatus['description'],
                'completed' => $connectionStatus['connected'],
            ],
            [
                'label' => $this->l('Invitaciones configuradas'),
                'description' => $selectedValidStatuses > 0
                    ? sprintf(
                        $selectedValidStatuses === 1
                            ? $this->l('%d estado configurado para enviar invitaciones.')
                            : $this->l('%d estados configurados para enviar invitaciones.'),
                        $selectedValidStatuses
                    )
                    : $this->l('Todavía no hay estados configurados para enviar invitaciones.'),
                'completed' => $selectedValidStatuses > 0,
            ],
            [
                'label' => $this->l('Tiendas asociadas'),
                'description' => $hasMultipleStores
                    ? sprintf(
                        $selectedStores === 1
                            ? $this->l('%d tienda asociada a esta cuenta.')
                            : $this->l('%d tiendas asociadas a esta cuenta.'),
                        $selectedStores
                    )
                    : $this->l('Esta cuenta trabaja con una única tienda.'),
                'completed' => !$hasMultipleStores || $selectedStores > 0,
            ],
        ];
    }

    private function shouldShowActivationChecklist(array $activationChecklist)
    {
        foreach ($activationChecklist as $checkItem) {
            if (empty($checkItem['completed'])) {
                return true;
            }
        }

        return false;
    }

    private function formatAdminDateTime($dateTime)
    {
        if (empty($dateTime)) {
            return null;
        }

        $timestamp = strtotime((string) $dateTime);
        if (!$timestamp) {
            return null;
        }

        return date('d/m/Y H:i', $timestamp);
    }

    private function formatRelativeTime($dateTime)
    {
        $timestamp = strtotime((string) $dateTime);
        if (!$timestamp) {
            return null;
        }

        $diffSeconds = max(0, time() - $timestamp);
        $diffHours = (int) floor($diffSeconds / 3600);

        if ($diffHours < 1) {
            $diffMinutes = max(1, (int) floor($diffSeconds / 60));
            return sprintf($this->l('hace %d min'), $diffMinutes);
        }

        if ($diffHours < 24) {
            return sprintf($this->l('hace %d h'), $diffHours);
        }

        $diffDays = (int) floor($diffHours / 24);

        if ($diffDays === 1) {
            return sprintf($this->l('hace %d día'), $diffDays);
        }

        return sprintf($this->l('hace %d días'), $diffDays);
    }

    private function getScopedConfigurationValue($key, $shopId = null)
    {
        if ($shopId === null || $shopId <= 0) {
            return Configuration::get($key);
        }

        return Configuration::get($key, null, null, (int) $shopId);
    }

    private function buildSyncHealthStatus($numProductsLeft, $numOrdersLeft, $shopId = null)
    {
        $lastSuccessAt = (string) $this->getScopedConfigurationValue('REVI_LAST_SYNC_SUCCESS_AT', $shopId);
        $lastAttemptAt = (string) $this->getScopedConfigurationValue('REVI_LAST_SYNC_ATTEMPT_AT', $shopId);
        $lastSource = (string) $this->getScopedConfigurationValue('REVI_LAST_SYNC_SOURCE', $shopId);
        $lastAttemptSource = (string) $this->getScopedConfigurationValue('REVI_LAST_SYNC_ATTEMPT_SOURCE', $shopId);
        $lastResult = (string) $this->getScopedConfigurationValue('REVI_LAST_SYNC_RESULT', $shopId);
        $lastSummary = json_decode((string) $this->getScopedConfigurationValue('REVI_LAST_SYNC_SUMMARY', $shopId), true);

        $summary = [
            'tone' => 'pending',
            'label' => $this->l('Sin sincronización aún'),
            'description' => $this->l('Aún no hay sincronización registrada. Lanza una manual o programa el cron.'),
            'meta' => '',
            'pending' => '',
        ];

        $lastSuccessTimestamp = strtotime($lastSuccessAt);

        if (empty($lastSuccessAt) || !$lastSuccessTimestamp) {
            if (!empty($lastAttemptAt) && $lastResult === 'deferred') {
                $summary['tone'] = 'watch';
                $summary['label'] = $this->l('Sincronización aplazada temporalmente');
                $summary['description'] = sprintf(
                    $this->l('La API de Revi aplazó el intento %s del %s por alta demanda. Se reintentará automáticamente; no necesitas cambiar el cron.'),
                    $this->getSyncSourceLabel($lastAttemptSource),
                    $this->formatAdminDateTime($lastAttemptAt)
                );
                $summary['meta'] = $this->buildDeferredSyncMeta($lastSummary);
            } elseif (!empty($lastAttemptAt) && $lastResult === 'error') {
                $summary['tone'] = 'danger';
                $summary['label'] = $this->l('Último intento falló');
                $summary['description'] = sprintf(
                    $this->l('Intento %s del %s no se completó.'),
                    $this->getSyncSourceLabel($lastAttemptSource),
                    $this->formatAdminDateTime($lastAttemptAt)
                );

                $errorMessage = '';
                if (is_array($lastSummary) && !empty($lastSummary['error'])) {
                    $errorMessage = $this->sanitizeSyncErrorMessage($lastSummary['error']);
                }
                $summary['meta'] = $errorMessage !== ''
                    ? sprintf($this->l('Causa: %s'), $errorMessage)
                    : $this->l('Vuelve a intentarlo o revisa la API key.');
            } elseif (!empty($lastAttemptAt)) {
                $summary['meta'] = sprintf(
                    $this->l('Último intento %s del %s (sin resultado registrado).'),
                    $this->getSyncSourceLabel($lastAttemptSource),
                    $this->formatAdminDateTime($lastAttemptAt)
                );
            }

            return $summary;
        }

        $hoursSinceLastSuccess = (time() - $lastSuccessTimestamp) / 3600;

        if ($hoursSinceLastSuccess < 24) {
            $summary['tone'] = 'good';
            $summary['label'] = $this->l('Salud correcta');
        } elseif ($hoursSinceLastSuccess < 72) {
            $summary['tone'] = 'watch';
            $summary['label'] = $this->l('Conviene revisar');
        } elseif ($hoursSinceLastSuccess < 168) {
            $summary['tone'] = 'warning';
            $summary['label'] = $this->l('Sincronización atrasada');
        } else {
            $summary['tone'] = 'danger';
            $summary['label'] = $this->l('Sincronización muy antigua');
        }

        $summary['description'] = sprintf(
            $this->l('Última sincronización correcta: %s (%s).'),
            $this->formatAdminDateTime($lastSuccessAt),
            $this->formatRelativeTime($lastSuccessAt)
        );

        $sourceLabel = $this->getSyncSourceLabel($lastSource);
        $summary['meta'] = sprintf($this->l('Origen de la última sincronización correcta: %s.'), $sourceLabel);

        if ($lastResult === 'success') {
            $budgetStopMeta = $this->buildBudgetStopSyncMeta($lastSummary);
            if ($budgetStopMeta !== '') {
                $summary['meta'] .= ' ' . $budgetStopMeta;
            }
        }

        if (!empty($lastAttemptAt) && $lastResult === 'deferred' && strtotime($lastAttemptAt) > $lastSuccessTimestamp) {
            $summary['tone'] = 'watch';
            $summary['label'] = $this->l('Sincronización aplazada temporalmente');
            $summary['description'] = sprintf(
                $this->l('La API de Revi aplazó el intento %s del %s por alta demanda. Se reintentará automáticamente; no necesitas cambiar el cron.'),
                $this->getSyncSourceLabel($lastAttemptSource),
                $this->formatAdminDateTime($lastAttemptAt)
            );
            $summary['meta'] = $this->buildDeferredSyncMeta($lastSummary) . ' ' . sprintf(
                $this->l('La última sincronización correcta fue el %s.'),
                $this->formatAdminDateTime($lastSuccessAt)
            );
        } elseif (!empty($lastAttemptAt) && $lastResult === 'error' && strtotime($lastAttemptAt) > $lastSuccessTimestamp) {
            $summary['tone'] = 'danger';
            $summary['label'] = $this->l('Último intento falló');
            $summary['description'] = sprintf(
                $this->l('Intento %s del %s no se completó.'),
                $this->getSyncSourceLabel($lastAttemptSource),
                $this->formatAdminDateTime($lastAttemptAt)
            );
            $summary['meta'] = sprintf(
                $this->l('La última sincronización correcta fue el %s.'),
                $this->formatAdminDateTime($lastSuccessAt)
            );

            if (is_array($lastSummary) && !empty($lastSummary['error'])) {
                $errorMessage = $this->sanitizeSyncErrorMessage($lastSummary['error']);
                if ($errorMessage !== '') {
                    $summary['meta'] .= ' ' . sprintf($this->l('Causa: %s'), $errorMessage);
                }
            }
        }

        if (is_array($lastSummary) && isset($lastSummary['pending_orders'], $lastSummary['pending_products'])) {
            $summary['pending'] = sprintf(
                $this->l('Pendientes ahora: pedidos (%d) y productos (%d). Estas cantidades pueden cambiar cuando entran nuevos pedidos o productos.'),
                (int) $numOrdersLeft,
                (int) $numProductsLeft
            );
        }

        return $summary;
    }

    /**
     * Nota de la tarjeta de salud cuando la ultima sincronizacion correcta fue
     * un run del cron cortado por su presupuesto de peticiones (o por cupo bajo
     * del gateway) con progreso confirmado (8.3.6, support #8143). Reutiliza las
     * dos cadenas del contexto 'cron' para que el back office diga exactamente
     * lo mismo que la salida del cron: totales, pendientes y, si quedan
     * elementos, la sugerencia de programarlo con mas frecuencia.
     */
    private function buildBudgetStopSyncMeta($lastSummary)
    {
        if (!is_array($lastSummary) || !isset($lastSummary['run_status'], $lastSummary['pause_reason'])) {
            return '';
        }
        if ($lastSummary['run_status'] !== 'deferred'
            || !in_array($lastSummary['pause_reason'], array('budget', 'remaining_low'), true)) {
            return '';
        }

        $pendingOrders = isset($lastSummary['pending_orders']) ? (int) $lastSummary['pending_orders'] : 0;
        $pendingProducts = isset($lastSummary['pending_products']) ? (int) $lastSummary['pending_products'] : 0;
        $cycles = isset($lastSummary['cycles_started'])
            ? (int) $lastSummary['cycles_started']
            : (isset($lastSummary['cycles']) ? (int) $lastSummary['cycles'] : 0);

        $meta = sprintf(
            $this->l('Sync run completed successfully: %1$d orders and %2$d products synced in %3$d cycles. This run reached its request limit, so %4$d orders and %5$d products are still pending and will be sent on the next cron run.', 'cron'),
            isset($lastSummary['orders_sent']) ? (int) $lastSummary['orders_sent'] : 0,
            isset($lastSummary['products_sent']) ? (int) $lastSummary['products_sent'] : 0,
            $cycles,
            $pendingOrders,
            $pendingProducts
        );

        if (($pendingOrders + $pendingProducts) > 0) {
            $meta .= ' ' . $this->l('If items remain pending after each run, schedule the cron to run more often.', 'cron');
        }

        return $meta;
    }

    private function buildDeferredSyncMeta($lastSummary)
    {
        $retryAfter = is_array($lastSummary) && isset($lastSummary['retry_after']) ? (int) $lastSummary['retry_after'] : 0;

        if ($retryAfter > 0) {
            return sprintf($this->l('La API solicitó esperar %d segundos antes del siguiente intento.'), $retryAfter);
        }

        return $this->l('Las colas de pedidos y productos se conservan para el siguiente intento.');
    }

    private function sanitizeSyncErrorMessage($message)
    {
        $message = trim(preg_replace('/\s+/', ' ', strip_tags((string) $message)));

        return Tools::substr($message, 0, 240);
    }

    private function getSyncSourceLabel($source)
    {
        if ($source === 'cron') {
            return $this->l('automatica (cron)');
        }

        if ($source === 'manual') {
            return $this->l('manual');
        }

        return $this->l('sin origen definido');
    }

    private function buildSyncChannelStatuses($shopId = null)
    {
        return [
            'manual' => $this->buildSingleSyncChannelStatus('manual', $shopId),
            'cron' => $this->buildSingleSyncChannelStatus('cron', $shopId),
        ];
    }

    private function buildSingleSyncChannelStatus($source, $shopId = null)
    {
        $configKey = $source === 'cron' ? 'REVI_LAST_CRON_SYNC_SUCCESS_AT' : 'REVI_LAST_MANUAL_SYNC_SUCCESS_AT';
        $lastSuccessAt = (string) $this->getScopedConfigurationValue($configKey, $shopId);
        $lastSuccessTimestamp = strtotime($lastSuccessAt);

        if ($source === 'cron') {
            $status = [
                'title' => $this->l('Sincronización automática'),
                'label' => $this->l('Configurar cron'),
                'description' => $this->l('Todavía no hay sincronización automática registrada.'),
                'meta' => $this->l('Importante: programa el cron cada hora para que Revi se mantenga sincronizado sin depender de acciones manuales.'),
                'show_hint' => true,
                'tone' => 'warning',
            ];
        } else {
            $status = [
                'title' => $this->l('Manual'),
                'label' => $this->l('Sin actividad'),
                'description' => $this->l('Todavía no has ejecutado una sincronización manual desde esta tienda.'),
                'meta' => $this->l('Útil para adelantar cambios puntuales, pero no sustituye al cron.'),
                'show_hint' => false,
                'tone' => 'neutral',
            ];
        }

        if (empty($lastSuccessAt) || !$lastSuccessTimestamp) {
            return $status;
        }

        $hoursSinceLastSuccess = (time() - $lastSuccessTimestamp) / 3600;

        if ($hoursSinceLastSuccess < 24) {
            $status['tone'] = 'good';
        } elseif ($hoursSinceLastSuccess < 72) {
            $status['tone'] = 'watch';
        } elseif ($hoursSinceLastSuccess < 168) {
            $status['tone'] = $source === 'cron' ? 'warning' : 'watch';
        } else {
            $status['tone'] = $source === 'cron' ? 'danger' : 'warning';
        }

        $status['label'] = $this->formatRelativeTime($lastSuccessAt);
        $status['description'] = sprintf(
            $source === 'cron'
                ? $this->l('Última sincronización automática correcta: %s.')
                : $this->l('Última sincronización manual correcta: %s.'),
            $this->formatAdminDateTime($lastSuccessAt)
        );

        if ($source === 'cron') {
            $status['meta'] = $this->l('Recomendado: mantén este cron programado cada hora para asegurar una sincronización completa sin depender de acciones manuales.');
            $status['show_hint'] = true;
        } else {
            $status['meta'] = $this->l('Úsala cuando conectes la cuenta o quieras adelantar una puesta al día concreta sin esperar al cron.');
            $status['show_hint'] = false;
        }

        return $status;
    }

    private function buildStatusChips(array $connectionStatus, array $orderStatusValid, array $syncChannelStatuses)
    {
        $selectedValidStatuses = $this->countSelectedItems($orderStatusValid);
        $cronStatus = isset($syncChannelStatuses['cron']) ? $syncChannelStatuses['cron'] : null;

        $connectionChip = [
            'label' => $connectionStatus['connected'] ? $this->l('Conectado') : $this->l('Sin conectar'),
            'detail' => $connectionStatus['connected']
                ? $this->l('API Revi verificada')
                : $this->l('Pega tu API key para empezar'),
            'tone' => $connectionStatus['connected'] ? 'good' : 'warning',
            'target' => 'account',
        ];

        $invitationsChip = [
            'label' => $selectedValidStatuses > 0 ? $this->l('Estados de invitación configurados') : $this->l('No hay estados seleccionados'),
            'detail' => $selectedValidStatuses > 0
                ? sprintf(
                    $selectedValidStatuses === 1
                        ? $this->l('Estados de invitación configurados: %d')
                        : $this->l('Estados de invitación configurados: %d'),
                    $selectedValidStatuses
                )
                : $this->l('Elige cuándo pedir la reseña'),
            'tone' => $selectedValidStatuses > 0 ? 'good' : 'warning',
            'target' => 'invitations',
        ];

        if ($cronStatus === null) {
            $cronChip = [
                'label' => $this->l('Automática sin configurar'),
                'detail' => $this->l('Programa el cron cada hora'),
                'tone' => 'warning',
                'target' => 'sync',
            ];
        } else {
            $cronTone = $cronStatus['tone'];
            if ($cronTone === 'good') {
                $cronLabel = $this->l('Automática activa');
                $cronDetail = sprintf($this->l('Última ejecución %s'), $cronStatus['label']);
            } elseif ($cronTone === 'watch') {
                $cronLabel = $this->l('Automática atrasada');
                $cronDetail = sprintf($this->l('Última ejecución %s'), $cronStatus['label']);
            } elseif ($cronTone === 'warning' || $cronTone === 'danger') {
                $cronLabel = $this->l('Automática sin configurar');
                $cronDetail = $this->l('Programa el cron cada hora');
            } else {
                $cronLabel = $this->l('Automática pendiente');
                $cronDetail = $this->l('Programa el cron cada hora');
            }

            $cronChip = [
                'label' => $cronLabel,
                'detail' => $cronDetail,
                'tone' => $cronTone,
                'target' => 'sync',
            ];
        }

        return [$connectionChip, $invitationsChip, $cronChip];
    }

    private function getRecommendedAdminConfiguration(array $multistores)
    {
        $recommendedStoreIds = [];
        $availableOrderStatusIds = [];

        foreach ($multistores as $multistore) {
            if (!empty($multistore['id_shop'])) {
                $recommendedStoreIds[] = (int) $multistore['id_shop'];
            }
        }

        foreach ($this->reviGeneralModel->getOrderStatusValid() as $status) {
            if (!empty($status['id_order_state'])) {
                $availableOrderStatusIds[] = (int) $status['id_order_state'];
            }
        }

        $recommendedValidStatuses = array_values(array_intersect([4, 5], $availableOrderStatusIds));
        $recommendedCancelledStatuses = array_values(array_intersect([6], $availableOrderStatusIds));

        if (empty($recommendedValidStatuses)) {
            $recommendedValidStatuses = $this->normalizeIdList(json_decode((string) ReviGeneralModel::getConfig('REVI_ORDER_STATUSES_VALID'), true));
        }

        if (empty($recommendedCancelledStatuses)) {
            $recommendedCancelledStatuses = $this->normalizeIdList(json_decode((string) ReviGeneralModel::getConfig('REVI_ORDER_STATUSES_CANCELLED'), true));
        }

        return [
            'status_valid' => $recommendedValidStatuses,
            'status_cancelled' => $recommendedCancelledStatuses,
            'REVI_SELECTED_MULTISTORES' => $recommendedStoreIds,
            'REVI_SYNC_PRODUCT_DESCRIPTION' => 1,
            'REVI_DISPLAY_PRODUCT_LIST_ALIGN' => 'center',
            'REVI_PRODUCT_LIST_NO_REVIEWS_MODE' => 'stars',
            'REVI_DISPLAY_PRODUCT_LIST_TEXT' => 1,
            'REVI_DISPLAY_WIDGET_PRODUCT' => 1,
            'REVI_DISPLAY_WIDGET_WITHOUT_REVIEWS' => 1,
            'REVI_DISPLAY_WIDGET_QUESTIONS_BIG' => 1,
            'REVI_DISPLAY_WIDGET_QUESTIONS_SMALL' => 1,
            'REVI_PRODUCT_WIDGET_LOCATION' => 'extra_content',
            'REVI_PRODUCT_METADATA' => 1,
            'REVI_ORGANIZATION_METADATA' => 1,
        ];
    }

    public function createContent()
    {
        $recommendedConfiguration = $this->getRecommendedAdminConfiguration($this->reviGeneralModel->getMultistores());

        if (
            !ReviGeneralModel::setConfig('REVI_LANG', 'en')
            || !ReviGeneralModel::setConfig('REVI_API_KEY', '')
            || !ReviGeneralModel::setConfig('REVI_SUBSCRIPTION', '1')
            || !ReviGeneralModel::setConfig('REVI_ORDER_STATUSES_VALID', json_encode($recommendedConfiguration['status_valid']))
            || !ReviGeneralModel::setConfig('REVI_ORDER_STATUSES_CANCELLED', json_encode($recommendedConfiguration['status_cancelled']))
            || !ReviGeneralModel::setConfig('REVI_SELECTED_MULTISTORES', json_encode($recommendedConfiguration['REVI_SELECTED_MULTISTORES']))
            || !ReviGeneralModel::setConfig('REVI_SYNC_PRODUCT_DESCRIPTION', 0)
            || !ReviGeneralModel::setConfig('REVI_DISPLAY_PRODUCT_LIST_ALIGN', 'center')
            || !ReviGeneralModel::setConfig('REVI_DISPLAY_PRODUCT_LIST_EMPTY', 1)
            || !ReviGeneralModel::setConfig('REVI_DISPLAY_PRODUCT_LIST_BLANK_SPACE', 0)
            || !ReviGeneralModel::setConfig('REVI_DISPLAY_PRODUCT_LIST_TEXT', 1)
            || !ReviGeneralModel::setConfig('REVI_DISPLAY_WIDGET_PRODUCT', 1)
            || !ReviGeneralModel::setConfig('REVI_DISPLAY_WIDGET_WITHOUT_REVIEWS', 1)
            || !ReviGeneralModel::setConfig('REVI_DISPLAY_WIDGET_QUESTIONS_BIG', 1)
            || !ReviGeneralModel::setConfig('REVI_DISPLAY_WIDGET_QUESTIONS_SMALL', 1)
            || !ReviGeneralModel::setConfig('REVI_PRODUCT_WIDGET_LOCATION', 'extra_content')
            || !ReviGeneralModel::setConfig('REVI_PHOTOS_WIDGET_PAGES', '')
            || !ReviGeneralModel::setConfig(ReviWhatsAppConsent::CONFIG_ENABLED, 0)
            || !ReviGeneralModel::setConfig(ReviWhatsAppConsent::CONFIG_PRIVACY_URL, '')
            || !ReviGeneralModel::setConfig('REVI_SEAL_FOOTER', 0)
            || !ReviGeneralModel::setConfig('REVI_WIDGET_RESERVE_INLINE_STYLE', 0)
            || !ReviGeneralModel::setConfig('REVI_WIDGET_RESERVE_GENERAL', '')
            || !ReviGeneralModel::setConfig('REVI_WIDGET_RESERVE_GRID', '')
            || !ReviGeneralModel::setConfig('REVI_WIDGET_RESERVE_WIDE', '')
            || !ReviGeneralModel::setConfig('REVI_WIDGET_RESERVE_VERTICAL', '')
            || !ReviGeneralModel::setConfig('REVI_WIDGET_RESERVE_MINIMAL', '')
            || !ReviGeneralModel::setConfig('REVI_WIDGET_RESERVE_PRODUCT', '')
            || !ReviGeneralModel::setConfig('REVI_WIDGET_RESERVE_QUESTIONS', '')
            || !ReviGeneralModel::setConfig('REVI_WIDGET_RESERVE_QUESTIONS_SMALL', '')
            || !ReviGeneralModel::setConfig('REVI_WIDGET_RESERVE_STARS', '')
            // 8.13.0 (plan de choque, punto 3, pieza 5): schema de producto encendido en
            // instalaciones nuevas, sustituyendo el Product del tema. Las ya instaladas conservan
            // su ajuste (upgrade-8.13.0.php).
            || !ReviGeneralModel::setConfig('REVI_PRODUCT_METADATA', 1)
            || !ReviGeneralModel::setConfig(ReviThemeProductSchema::CONFIG_KEY, 1)
            || !ReviGeneralModel::setConfig('REVI_ORGANIZATION_METADATA', 1)
            || !ReviGeneralModel::setConfig('REVI_LAST_SYNC_SUCCESS_AT', '')
            || !ReviGeneralModel::setConfig('REVI_LAST_SYNC_ATTEMPT_AT', '')
            || !ReviGeneralModel::setConfig('REVI_LAST_SYNC_SOURCE', '')
            || !ReviGeneralModel::setConfig('REVI_LAST_SYNC_ATTEMPT_SOURCE', '')
            || !ReviGeneralModel::setConfig('REVI_LAST_SYNC_RESULT', '')
            || !ReviGeneralModel::setConfig('REVI_LAST_SYNC_SUMMARY', '')
            || !ReviGeneralModel::setConfig('REVI_LAST_MANUAL_SYNC_SUCCESS_AT', '')
            || !ReviGeneralModel::setConfig('REVI_LAST_CRON_SYNC_SUCCESS_AT', '')
        ) {
            return false;
        }

        $this->createToken();

        return true;
    }

    public function deleteContent()
    {
        $configurationRows = Db::getInstance()->executeS(
            "SELECT DISTINCT `name` FROM `" . _DB_PREFIX_ . "configuration` WHERE `name` LIKE 'REVI\\_%'"
        );

        if (is_array($configurationRows)) {
            foreach ($configurationRows as $row) {
                if (!empty($row['name'])) {
                    Configuration::deleteByName($row['name']);
                }
            }
        }

        return true;
    }

    public function hookModuleRoutes()
    {
        return [
            'revi-reviewspage' => [
                'controller' => 'reviewspage',
                'rule' => 'reviewspage',
                'meta_url_rewrite' => 'reviewspage',
                'keywords' => [],
                'params' => [
                    'fc' => 'module',
                    'module' => 'revi',
                    'controller' => 'reviewspage',
                ],
            ],
        ];
    }

    /* CONFIGURACION DEL MODULO */
    public function getContent()
    {
        // AJAX endpoints (short-circuit before the regular render)
        if ((bool) Tools::getValue('ajax') && Tools::getValue('action') === 'reviToggleHook') {
            return $this->ajaxToggleHook();
        }

        $this->selfHealRegisteredVersion(); // repara instalaciones que quedaron a medio actualizar
        $this->createToken();
        $this->reviDatabaseModel->checkAndCreateReviTables();
        // UpgradeGuard keeps the module enabled on a failed upgrade. Retry the
        // non-visual category hooks here without changing any merchant choice.
        try {
            if (!ReviCategoryPathsModel::registerHooks($this)) {
                ReviLogger::warning('Category synchronization hook repair incomplete');
            }
        } catch (Exception $e) {
            ReviLogger::warning('Category synchronization hook repair failed');
        }
        $this->repairCatalogVariantHooks();
        $this->repairGdprHooks();
        // Solo si hay algo pendiente y con el perfil interactivo: con la API lenta la
        // configuracion no puede esperar al failover completo en cada visita.
        $generalModel = $this->reviGeneralModel;
        $isSettingsView = isset($_SERVER['REQUEST_METHOD']) && strtoupper((string) $_SERVER['REQUEST_METHOD']) === 'GET';
        ReviGeneralModel::runInteractive(function () use ($generalModel, $isSettingsView) {
            $reported = $generalModel->sendModuleVersionIfPending();
            // Una copia ya detectada necesita conocer si puede reclamar el dominio
            // antes de mostrar el botón. No sondear la clave anterior en un guardado.
            if ($isSettingsView && $generalModel->refreshServerDemoGuidance()) {
                return true;
            }

            return $reported;
        });
        $this->installAdminTab(); // idempotent — self-heals the sidebar entry for existing installs

        // SUBMIT FORM SETTINGS / LOGIN
        $saveFormMessages = [];
        if (Tools::isSubmit('submitUndoProductionClaim')) {
            $saveFormMessages = $this->applyUndoProductionClaimSubmission();
        } elseif (Tools::isSubmit('submitClaimProduction')) {
            $saveFormMessages = $this->applyClaimProductionSubmission();
        } elseif (Tools::isSubmit('submitDemoModeOn') || Tools::isSubmit('submitDemoModeOff')) {
            $saveFormMessages = $this->applyDemoModeSubmission();
        } elseif (Tools::isSubmit('submitConfigForm') || Tools::isSubmit('submitRecommendedConfig') || Tools::isSubmit('submitClearApiKey')) {
            $saveFormMessages = $this->saveFormContent();
        }

        if (Tools::isSubmit('submitToggleHook')) {
            $hookId = (string) Tools::getValue('hook_id');
            $action = (string) Tools::getValue('hook_action');
            $def = $this->getHookRegistry()->get($hookId);
            $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
            if ($method !== 'POST') {
                $saveFormMessages[] = [
                    'label' => 'danger',
                    'message' => $this->l('Acción no válida.'),
                ];
            } elseif ($def === null) {
                $saveFormMessages[] = [
                    'label' => 'danger',
                    'message' => $this->l('Hook desconocido.'),
                ];
            } elseif ($def->isRequired()) {
                $saveFormMessages[] = [
                    'label' => 'danger',
                    'message' => sprintf($this->l('%s es obligatorio y no puede desactivarse.'), $def->title),
                ];
            } elseif ($action !== 'activate' && $action !== 'deactivate') {
                $saveFormMessages[] = [
                    'label' => 'danger',
                    'message' => $this->l('Acción no válida.'),
                ];
            } else {
                $installer = new ReviHookInstaller($this, $this->getHookRegistry());
                $ok = $installer->toggle($hookId, $action === 'activate');
                if ($ok) {
                    $this->updateProductWidgetLocationForHook($hookId, $action);
                    $saveFormMessages[] = [
                        'label' => 'success',
                        'message' => $action === 'activate'
                            ? sprintf($this->l('Hook «%s» activado.'), $def->title)
                            : sprintf($this->l('Hook «%s» desactivado.'), $def->title),
                    ];
                } else {
                    $saveFormMessages[] = [
                        'label' => 'warning',
                        'message' => sprintf($this->l('No se pudo modificar «%s». Revisa el estado en Módulos → Posiciones.'), $def->title),
                    ];
                }
            }
        }

        if (Tools::isSubmit('submitRescanTheme')) {
            $deep = (bool) Tools::getValue('deep_scan');
            $themeProbe = new ReviThemeCompatibilityProbe();
            $map = $themeProbe->rebuildCache($deep);
            $saveFormMessages[] = [
                'label' => 'success',
                'message' => $deep
                    ? sprintf($this->l('Análisis completo del theme finalizado. Se detectaron %d hooks invocados desde la plantilla.'), count($map))
                    : sprintf($this->l('Análisis rápido finalizado. Se detectaron %d hooks. Si falta alguno, prueba el análisis completo.'), count($map)),
            ];
        }

        if (Tools::isSubmit('submitRegenerateCronToken')) {
            $saveFormMessages[] = $this->regenerateCronTokenFromBackOffice();
        }

        if (Tools::isSubmit('submitRepairHooks')) {
            $result = $this->repairMissingHooks();
            if ($result['repaired'] > 0 && empty($result['failed'])) {
                $saveFormMessages[] = [
                    'label' => 'success',
                    'message' => sprintf(
                        $result['repaired'] === 1
                            ? $this->l('%d hook reconectado correctamente.')
                            : $this->l('%d hooks reconectados correctamente.'),
                        $result['repaired']
                    ),
                ];
            } elseif ($result['repaired'] === 0 && empty($result['failed'])) {
                $saveFormMessages[] = [
                    'label' => 'success',
                    'message' => $this->l('Todos los hooks ya estaban conectados.'),
                ];
            } else {
                $saveFormMessages[] = [
                    'label' => 'warning',
                    'message' => sprintf(
                        $this->l('Reconectados %d. No se pudieron reconectar: %s.'),
                        $result['repaired'],
                        implode(', ', $result['failed'])
                    ),
                ];
            }
        }

        // Se almacenan las variables
        $this->assignAdminDisplayData($saveFormMessages);

        // IF API KEY IS VERIFIED - SETTINGS
        if ($this->buildConnectionStatus()['connected']) {
            return $this->displayAdminSettings();
        }

        // NOT LOGGED IN
        return $this->displayAdminLogin();
    }

    private function displayAdminSettings()
    {
        $this->assignDisplayAlert();
        $this->assignAdminSettingsViewData(false);

        return $this->display(__FILE__, 'views/templates/admin/settings.tpl', null, $this->getListingRatingCompileId());
    }

    private function displayAdminLogin()
    {
        $this->context->smarty->assign([
            'moduleAlert' => null,
        ]);

        $this->assignAdminSettingsViewData(true);

        return $this->display(__FILE__, 'views/templates/admin/settings.tpl', null, $this->getListingRatingCompileId());
    }

    /* Actualiza la información de la tienda con la API de Revi */
    private function saveFormContent()
    {
        $messages = [];

        // Cuenta Revi propia por tienda (Support #8068). Se resuelve ANTES de leer la
        // API key vigente: cambiar de modo cambia el scope de cuenta de todo lo que sigue.
        $this->ownAccountJustEnabledShopId = 0;
        $accountModeResult = $this->applyAccountModeSubmission();
        if ($accountModeResult !== null) {
            return $accountModeResult;
        }

        $previousApiKey = trim((string) ReviGeneralModel::getConfig('REVI_API_KEY'));
        $apiKey = trim((string) Tools::getValue('REVI_API_KEY', $previousApiKey));
        $ownAccountScope = ReviGeneralModel::getCurrentAccountScope();

        // Radio de cuenta cambiado pero enviado con otro boton ("Restablecer recomendados"):
        // el cambio de cuenta no se aplica, asi que la key tecleada para la OTRA cuenta
        // tampoco puede guardarse en la vigente.
        $requestedAccountMode = (string) Tools::getValue('REVI_ACCOUNT_MODE', '');
        if (!Tools::isSubmit('submitConfigForm') && $this->getAccountModeShopId() > 0
            && in_array($requestedAccountMode, array('own', 'shared'), true)
            && $requestedAccountMode !== ($ownAccountScope > 0 ? 'own' : 'shared')
        ) {
            $apiKey = $previousApiKey;
        }

        // Mismo control que al activar la cuenta propia: una tienda que ya la tiene
        // tampoco puede acabar apuntando a la cuenta compartida por su API key.
        if ($ownAccountScope > 0 && $apiKey !== ''
            && $apiKey === trim((string) ReviGeneralModel::getAccountConfig('REVI_API_KEY', 0))
            && !Tools::isSubmit('submitClearApiKey')
        ) {
            return [[
                'label' => 'danger',
                'message' => $this->l('Esa API key es la de la cuenta compartida. Para usar una cuenta propia en esta tienda, pega la API key de esa otra cuenta de Revi.'),
            ]];
        }

        if (Tools::isSubmit('submitClearApiKey')) {
            $this->clearConnectionConfiguration();

            return [[
                'label' => 'success',
                'message' => $ownAccountScope > 0
                    ? $this->l('La API key propia de esta tienda se ha eliminado. La tienda queda sin conectar hasta que añadas otra API key o la devuelvas a la cuenta compartida.')
                    : $this->l('La API key se ha eliminado y la pantalla ha vuelto al modo de conexión inicial.'),
            ]];
        }

        if ($apiKey === '') {
            return [[
                'label' => 'danger',
                'message' => $this->l('Añade la API key de Revi para guardar la configuración.'),
            ]];
        }

        $multistores = $this->reviGeneralModel->getMultistores();
        $useRecommendedConfig = Tools::isSubmit('submitRecommendedConfig');
        $invitationControlMode = (string) ReviGeneralModel::getConfig('REVI_INVITATION_CONTROL_MODE');
        $centralInvitationControl = $invitationControlMode === 'central';
        $recommendedConfiguration = $this->getRecommendedAdminConfiguration($multistores);

        $canUseAdvancedFeatures = (int) ReviGeneralModel::getConfig('REVI_SUBSCRIPTION') >= 2;
        $syncProductDescription = $useRecommendedConfig
            ? $this->normalizeSyncProductDescription($recommendedConfiguration['REVI_SYNC_PRODUCT_DESCRIPTION'])
            : $this->normalizeSyncProductDescription(Tools::getValue('REVI_SYNC_PRODUCT_DESCRIPTION', ReviGeneralModel::getConfig('REVI_SYNC_PRODUCT_DESCRIPTION')));
        $productListAlign = $useRecommendedConfig
            ? $recommendedConfiguration['REVI_DISPLAY_PRODUCT_LIST_ALIGN']
            : $this->normalizeProductListAlign(Tools::getValue('REVI_DISPLAY_PRODUCT_LIST_ALIGN', $this->getProductListAlign()));
        $postedStarsStyle = isset($_POST['REVI_PRODUCT_LIST_STARS_STYLE'])
            ? $this->normalizeProductListStarsStyle(Tools::getValue('REVI_PRODUCT_LIST_STARS_STYLE'), null)
            : null;
        if ($useRecommendedConfig) {
            $productListNoReviewsMode = $recommendedConfiguration['REVI_PRODUCT_LIST_NO_REVIEWS_MODE'];
        } else {
            $postedNoReviewsMode = Tools::getValue('REVI_PRODUCT_LIST_NO_REVIEWS_MODE', null);

            if ($postedNoReviewsMode === null || $postedNoReviewsMode === false || $postedNoReviewsMode === '') {
                $legacyDisplayEmpty = Tools::getValue('REVI_DISPLAY_PRODUCT_LIST_EMPTY', null);
                $legacyDisplayBlankSpace = Tools::getValue('REVI_DISPLAY_PRODUCT_LIST_BLANK_SPACE', null);

                if ($legacyDisplayEmpty !== null || $legacyDisplayBlankSpace !== null) {
                    if ($this->normalizeBooleanValue($legacyDisplayEmpty, 0) === 1) {
                        $productListNoReviewsMode = 'stars';
                    } elseif ($this->normalizeBooleanValue($legacyDisplayBlankSpace, 0) === 1) {
                        $productListNoReviewsMode = 'space';
                    } else {
                        $productListNoReviewsMode = 'hidden';
                    }
                } else {
                    $productListNoReviewsMode = $this->getProductListNoReviewsMode();
                }
            } else {
                $productListNoReviewsMode = $this->normalizeProductListNoReviewsMode($postedNoReviewsMode);
            }
        }
        $productListNoReviewsConfig = $this->getProductListNoReviewsConfigValues($productListNoReviewsMode);
        $displayProductListText = $useRecommendedConfig
            ? (int) $recommendedConfiguration['REVI_DISPLAY_PRODUCT_LIST_TEXT']
            : $this->normalizeBooleanValue(Tools::getValue('REVI_DISPLAY_PRODUCT_LIST_TEXT', ReviGeneralModel::getConfig('REVI_DISPLAY_PRODUCT_LIST_TEXT')), 1);
        $displayWidgetProduct = $useRecommendedConfig
            ? (int) $recommendedConfiguration['REVI_DISPLAY_WIDGET_PRODUCT']
            : $this->normalizeBooleanValue(Tools::getValue('REVI_DISPLAY_WIDGET_PRODUCT', ReviGeneralModel::getConfig('REVI_DISPLAY_WIDGET_PRODUCT')), 1);
        $displayWidgetWithoutReviews = $useRecommendedConfig
            ? (int) $recommendedConfiguration['REVI_DISPLAY_WIDGET_WITHOUT_REVIEWS']
            : $this->normalizeBooleanValue(Tools::getValue('REVI_DISPLAY_WIDGET_WITHOUT_REVIEWS', ReviGeneralModel::getConfig('REVI_DISPLAY_WIDGET_WITHOUT_REVIEWS')), 1);
        $displayQuestionsBig = $useRecommendedConfig
            ? (int) $recommendedConfiguration['REVI_DISPLAY_WIDGET_QUESTIONS_BIG']
            : $this->normalizeBooleanValue(Tools::getValue('REVI_DISPLAY_WIDGET_QUESTIONS_BIG', ReviGeneralModel::getConfig('REVI_DISPLAY_WIDGET_QUESTIONS_BIG')), 1);
        $displayQuestionsSmall = $useRecommendedConfig
            ? (int) $recommendedConfiguration['REVI_DISPLAY_WIDGET_QUESTIONS_SMALL']
            : $this->normalizeBooleanValue(Tools::getValue('REVI_DISPLAY_WIDGET_QUESTIONS_SMALL', ReviGeneralModel::getConfig('REVI_DISPLAY_WIDGET_QUESTIONS_SMALL')), 1);
        $productWidgetLocation = $useRecommendedConfig
            ? $recommendedConfiguration['REVI_PRODUCT_WIDGET_LOCATION']
            : $this->normalizeProductWidgetLocation(Tools::getValue('REVI_PRODUCT_WIDGET_LOCATION', $this->getProductWidgetLocation()));
        // Fotos de clientes: casillas, asi que solo se toca si el formulario las envio.
        // La configuracion recomendada no las cambia (la posicion es decision del comercio).
        $photosWidgetPages = $this->getPhotosWidgetPages();
        if (!$useRecommendedConfig && $this->canUsePhotosWidget() && (bool) Tools::getValue('REVI_PHOTOS_WIDGET_PAGES_PRESENT')) {
            $photosWidgetPages = $this->normalizePhotosWidgetPages(Tools::getValue('REVI_PHOTOS_WIDGET_PAGES', []));
        }
        // Invitaciones por WhatsApp: decision del comercio, asi que la configuracion
        // recomendada no la cambia; solo se toca si el formulario envio la tarjeta.
        $whatsAppSubmitted = !$useRecommendedConfig && ReviWhatsAppConsent::isAvailable() && (bool) Tools::getValue('REVI_WHATSAPP_PRESENT');
        $whatsAppEnabled = $this->normalizeBooleanValue(ReviGeneralModel::getConfig(ReviWhatsAppConsent::CONFIG_ENABLED), 0);
        $whatsAppPrivacyUrl = (string) ReviGeneralModel::getConfig(ReviWhatsAppConsent::CONFIG_PRIVACY_URL);
        $whatsAppPrivacyUrlRejected = false;
        if ($whatsAppSubmitted) {
            $whatsAppEnabled = $this->normalizeBooleanValue(Tools::getValue(ReviWhatsAppConsent::CONFIG_ENABLED, $whatsAppEnabled), 0);
            $postedPrivacyUrl = trim((string) Tools::getValue(ReviWhatsAppConsent::CONFIG_PRIVACY_URL, ''));
            $normalizedPrivacyUrl = ReviWhatsAppConsent::normalizePrivacyUrl($postedPrivacyUrl);
            if ($postedPrivacyUrl !== '' && $normalizedPrivacyUrl === '') {
                $whatsAppPrivacyUrlRejected = true;
            } else {
                $whatsAppPrivacyUrl = $normalizedPrivacyUrl;
            }
        }
        // Sello Revi en el pie: casilla, asi que solo se toca si el formulario la envio. La
        // configuracion recomendada no la enciende (publicar el sello es decision del comercio).
        $sealFooter = $this->isSealFooterEnabled() ? 1 : 0;
        if (!$useRecommendedConfig && (bool) Tools::getValue('REVI_SEAL_FOOTER_PRESENT')) {
            $sealFooter = $this->normalizeBooleanValue(Tools::getValue('REVI_SEAL_FOOTER', 0), 0);
        }
        $productMetadata = $useRecommendedConfig
            ? (int) $recommendedConfiguration['REVI_PRODUCT_METADATA']
            : $this->normalizeBooleanValue(Tools::getValue('REVI_PRODUCT_METADATA', ReviGeneralModel::getConfig('REVI_PRODUCT_METADATA')), 0);
        $organizationMetadata = $useRecommendedConfig
            ? (int) $recommendedConfiguration['REVI_ORGANIZATION_METADATA']
            : $this->normalizeBooleanValue(Tools::getValue('REVI_ORGANIZATION_METADATA', ReviGeneralModel::getConfig('REVI_ORGANIZATION_METADATA')), 1);

        if (!$canUseAdvancedFeatures) {
            $displayQuestionsBig = 0;
            $displayQuestionsSmall = 0;
            $productMetadata = 0;
            $organizationMetadata = 0;
        }
        $currentStatusValidValues = $this->normalizeIdList(json_decode((string) ReviGeneralModel::getConfig('REVI_ORDER_STATUSES_VALID'), true));
        $currentStatusCancelledValues = $this->normalizeIdList(json_decode((string) ReviGeneralModel::getConfig('REVI_ORDER_STATUSES_CANCELLED'), true));
        $currentSelectedMultistores = $this->normalizeIdList(json_decode((string) ReviGeneralModel::getConfig('REVI_SELECTED_MULTISTORES'), true));
        $hasStatusValidSubmission = !$centralInvitationControl && ($useRecommendedConfig || (bool) Tools::getValue('status_valid_present'));
        $hasStatusCancelledSubmission = !$centralInvitationControl && ($useRecommendedConfig || (bool) Tools::getValue('status_cancelled_present'));
        // La lista de tiendas es de la cuenta compartida: una cuenta propia cubre solo su tienda.
        $hasSelectedMultistoresSubmission = $ownAccountScope <= 0
            && ($useRecommendedConfig || (bool) Tools::getValue('REVI_SELECTED_MULTISTORES_PRESENT'));

        $statusValid = $hasStatusValidSubmission
            ? ($useRecommendedConfig
                ? $recommendedConfiguration['status_valid']
                : $this->normalizeIdList(Tools::getValue('status_valid', [])))
            : $currentStatusValidValues;
        $statusCancelled = $hasStatusCancelledSubmission
            ? ($useRecommendedConfig
                ? $recommendedConfiguration['status_cancelled']
                : $this->normalizeIdList(Tools::getValue('status_cancelled', [])))
            : $currentStatusCancelledValues;
        $selectedMultistores = $hasSelectedMultistoresSubmission
            ? ($useRecommendedConfig
                ? $recommendedConfiguration['REVI_SELECTED_MULTISTORES']
                : $this->normalizeIdList(Tools::getValue('REVI_SELECTED_MULTISTORES', [])))
            : $currentSelectedMultistores;

        $currentStatusesValid = json_encode($currentStatusValidValues);
        $currentStatusesCancelled = json_encode($currentStatusCancelledValues);
        $newStatusesValid = json_encode($statusValid);
        $newStatusesCancelled = json_encode($statusCancelled);

        $shouldTruncateOrders = $currentStatusesValid !== $newStatusesValid || $currentStatusesCancelled !== $newStatusesCancelled;
        $shouldTruncateProducts = (string) $syncProductDescription !== (string) ReviGeneralModel::getConfig('REVI_SYNC_PRODUCT_DESCRIPTION');

        $settingsSaved = true;
        $hasApiKeyChanged = $previousApiKey !== '' && $previousApiKey !== $apiKey;
        $demoCandidate = $previousApiKey !== $apiKey && $apiKey !== '' && ReviGeneralModel::isServerDemoMode();
        if (!$demoCandidate) {
            $settingsSaved = ReviGeneralModel::setConfig('REVI_API_KEY', $apiKey) && $settingsSaved;
        }
        $settingsSaved = ReviGeneralModel::setConfig('REVI_SYNC_PRODUCT_DESCRIPTION', $syncProductDescription) && $settingsSaved;
        $syncTimeout = Tools::getValue(ReviSyncWorkBudget::CONFIG_LIMIT, null);
        if (!$useRecommendedConfig && $syncTimeout !== null
            && (!Shop::isFeatureActive() || Shop::getContext() === Shop::CONTEXT_SHOP)) {
            $validTimeout = is_scalar($syncTimeout) && preg_match('/^\d{1,5}$/D', (string) $syncTimeout)
                && ((int) $syncTimeout === 0 || (int) $syncTimeout >= ReviSyncWorkBudget::MIN_SECONDS);
            $shopId = (int) $this->context->shop->id;
            $renderedShopId = (int) Tools::getValue('REVI_SYNC_SETTINGS_SHOP');
            $settingsSaved = $validTimeout && $renderedShopId === $shopId && Configuration::updateValue(ReviSyncWorkBudget::CONFIG_LIMIT,
                (string) (int) $syncTimeout, false, null, (int) $this->context->shop->id) && $settingsSaved;
        }
        $settingsSaved = ReviGeneralModel::setConfig('REVI_DISPLAY_PRODUCT_LIST_ALIGN', $productListAlign) && $settingsSaved;
        if (!$useRecommendedConfig && $postedStarsStyle !== null) {
            $settingsSaved = ReviGeneralModel::setConfig('REVI_PRODUCT_LIST_STARS_STYLE', $postedStarsStyle) && $settingsSaved;
        }
        $settingsSaved = ReviGeneralModel::setConfig('REVI_DISPLAY_PRODUCT_LIST_EMPTY', $productListNoReviewsConfig['REVI_DISPLAY_PRODUCT_LIST_EMPTY']) && $settingsSaved;
        $settingsSaved = ReviGeneralModel::setConfig('REVI_DISPLAY_PRODUCT_LIST_BLANK_SPACE', $productListNoReviewsConfig['REVI_DISPLAY_PRODUCT_LIST_BLANK_SPACE']) && $settingsSaved;
        $settingsSaved = ReviGeneralModel::setConfig('REVI_DISPLAY_PRODUCT_LIST_TEXT', $displayProductListText) && $settingsSaved;
        $settingsSaved = ReviGeneralModel::setConfig('REVI_DISPLAY_WIDGET_PRODUCT', $displayWidgetProduct) && $settingsSaved;
        $settingsSaved = ReviGeneralModel::setConfig('REVI_DISPLAY_WIDGET_WITHOUT_REVIEWS', $displayWidgetWithoutReviews) && $settingsSaved;
        $settingsSaved = ReviGeneralModel::setConfig('REVI_DISPLAY_WIDGET_QUESTIONS_BIG', $displayQuestionsBig) && $settingsSaved;
        $settingsSaved = ReviGeneralModel::setConfig('REVI_DISPLAY_WIDGET_QUESTIONS_SMALL', $displayQuestionsSmall) && $settingsSaved;
        $settingsSaved = ReviGeneralModel::setConfig('REVI_PRODUCT_WIDGET_LOCATION', $productWidgetLocation) && $settingsSaved;
        if ($photosWidgetPages !== $this->getPhotosWidgetPages()) {
            $settingsSaved = ReviGeneralModel::setConfig('REVI_PHOTOS_WIDGET_PAGES', implode(',', $photosWidgetPages)) && $settingsSaved;
        }
        if (!empty($photosWidgetPages)) {
            // Elegir paginas activa la posicion; no se retira al desmarcarlas para no
            // pisar una activacion hecha desde el catalogo de hooks.
            $photosHookInstaller = new ReviHookInstaller($this, $this->getHookRegistry());
            $settingsSaved = $photosHookInstaller->toggle('displayContentWrapperBottom', true) && $settingsSaved;
        }
        if ($whatsAppSubmitted) {
            $settingsSaved = ReviGeneralModel::setConfig(ReviWhatsAppConsent::CONFIG_ENABLED, $whatsAppEnabled) && $settingsSaved;
            $settingsSaved = ReviGeneralModel::setConfig(ReviWhatsAppConsent::CONFIG_PRIVACY_URL, $whatsAppPrivacyUrl) && $settingsSaved;
            if ($whatsAppEnabled === 1) {
                // Red de seguridad si el upgrade no llego a ejecutarse: tablas y hook de la casilla
                // en las tiendas del contexto actual (ambas operaciones son idempotentes).
                $settingsSaved = $this->reviDatabaseModel->ensureWhatsAppConsentTables() && $settingsSaved;
                $settingsSaved = (bool) $this->registerHook('displayPaymentTop') && $settingsSaved;
            }
        }
        if ($sealFooter !== ($this->isSealFooterEnabled() ? 1 : 0)) {
            $settingsSaved = ReviGeneralModel::setConfig('REVI_SEAL_FOOTER', $sealFooter) && $settingsSaved;
        }
        if ($sealFooter === 1) {
            // Igual que las fotos: encender registra el hook del pie y apagar no lo retira; el
            // handler consulta REVI_SEAL_FOOTER en cada pagina.
            $sealHookInstaller = new ReviHookInstaller($this, $this->getHookRegistry());
            $settingsSaved = $sealHookInstaller->toggle($this->getSealFooterHookId(), true) && $settingsSaved;
        }
        $settingsSaved = ReviGeneralModel::setConfig('REVI_PRODUCT_METADATA', $productMetadata) && $settingsSaved;
        if ((int) $productMetadata === 1) {
            // Red de seguridad si el upgrade no llego a ejecutarse (idempotente).
            $settingsSaved = (bool) $this->registerHook('actionOutputHTMLBefore') && $settingsSaved;
        }
        $settingsSaved = ReviGeneralModel::setConfig('REVI_ORGANIZATION_METADATA', $organizationMetadata) && $settingsSaved;
        $settingsSaved = ReviGeneralModel::setConfig('REVI_ORDER_STATUSES_VALID', $newStatusesValid) && $settingsSaved;
        $settingsSaved = ReviGeneralModel::setConfig('REVI_ORDER_STATUSES_CANCELLED', $newStatusesCancelled) && $settingsSaved;

        if ($hasSelectedMultistoresSubmission) {
            $settingsSaved = ReviGeneralModel::setConfig('REVI_SELECTED_MULTISTORES', json_encode($selectedMultistores)) && $settingsSaved;
        }

        // Sin cuentas propias $ledgerShopIds es null y se vacia el ledger entero, como
        // siempre. Con ellas, solo el de las tiendas de la cuenta que se esta editando.
        $ledgerShopIds = $this->getAccountLedgerShopIds();
        $canResetLedger = $ledgerShopIds === null || !empty($ledgerShopIds);

        if ($settingsSaved && $shouldTruncateOrders && $canResetLedger) {
            $this->reviDatabaseModel->truncateOrders($ledgerShopIds);
        }

        if ($settingsSaved && $shouldTruncateProducts && $canResetLedger) {
            $this->reviDatabaseModel->truncateProducts($ledgerShopIds);
        }

        if ($settingsSaved) {
            $messages[] = [
                'label' => 'success',
                'message' => $useRecommendedConfig
                    ? $this->l('Se ha aplicado la configuración recomendada y los ajustes locales se han guardado correctamente.')
                    : $this->l('Los ajustes locales se han guardado correctamente.'),
            ];
        } else {
            $messages[] = [
                'label' => 'danger',
                'message' => $this->l('No hemos podido guardar todos los ajustes locales. Revisa la configuración e inténtalo de nuevo.'),
            ];
        }

        if ($whatsAppPrivacyUrlRejected) {
            $messages[] = [
                'label' => 'warning',
                'message' => $this->l('La URL de privacidad no es válida (debe empezar por https:// o http://), así que no se ha guardado.'),
            ];
        }

        if (empty($statusValid)) {
            $messages[] = [
                'label' => 'warning',
                'message' => $this->l('No hay estados de pedido seleccionados. Mientras la selección esté vacía, el módulo usa los valores predeterminados heredados (estados 4 y 5).'),
            ];
        }

        if (count($multistores) > 1 && empty($selectedMultistores)) {
            $messages[] = [
                'label' => 'warning',
                'message' => $this->l('No hay tiendas asociadas a esta cuenta. Si trabajas con multitienda, selecciona al menos una para evitar sincronizaciones vacías.'),
            ];
        }

        if ($settingsSaved) {
            $connectionVerified = (bool) $this->reviGeneralModel->updateConfiguration($previousApiKey !== $apiKey, $demoCandidate ? $apiKey : null);
            $connectionFailureType = $connectionVerified
                ? 'unknown'
                : ReviCurlModel::getConnectionFailureType();

            if ($connectionVerified && $this->ownAccountJustEnabledShopId > 0) {
                // Key propia verificada: el cambio de cuenta es firme. Solo AHORA se
                // reinicia el ledger de la tienda; una key mal escrita no borra nada.
                ReviGeneralModel::resetShopLedgerForAccountChange($this->ownAccountJustEnabledShopId);
            }

            if ($connectionVerified && $hasApiKeyChanged) {
                ReviGeneralModel::setConfig('REVI_LAST_SYNC_SUCCESS_AT', '');
                ReviGeneralModel::setConfig('REVI_LAST_SYNC_ATTEMPT_AT', '');
                ReviGeneralModel::setConfig('REVI_LAST_SYNC_SOURCE', '');
                ReviGeneralModel::setConfig('REVI_LAST_SYNC_ATTEMPT_SOURCE', '');
                ReviGeneralModel::setConfig('REVI_LAST_SYNC_RESULT', '');
                ReviGeneralModel::setConfig('REVI_LAST_SYNC_SUMMARY', '');
                ReviGeneralModel::setConfig('REVI_LAST_MANUAL_SYNC_SUCCESS_AT', '');
                ReviGeneralModel::setConfig('REVI_LAST_CRON_SYNC_SUCCESS_AT', '');
            } elseif (!$connectionVerified) {
                if ($hasApiKeyChanged && !$demoCandidate) {
                    ReviGeneralModel::setConfig('REVI_API_KEY', $previousApiKey);
                } elseif ($previousApiKey === '') {
                    // Rechazar una clave candidata no equivale a eliminar la cuenta.
                    // Solo se deshace el scope provisional creado por este formulario.
                    ReviGeneralModel::setConfig('REVI_API_KEY', '');
                    if ($this->ownAccountJustEnabledShopId > 0) {
                        $this->clearConnectionConfiguration();
                        $messages[] = [
                            'label' => 'warning',
                            'message' => $this->l('No hemos podido verificar la API key propia de esta tienda, así que sigue usando la cuenta compartida de la instalación.'),
                        ];
                    }
                }
            }

            $messages[] = [
                'label' => $connectionVerified ? 'success' : 'warning',
                'message' => $connectionVerified
                    ? $this->l('Conexión con Revi verificada correctamente.')
                    : $this->connectionFailureMessage($connectionFailureType),
            ];
        }

        return $messages;
    }

    /** Mensaje de ayuda sin exponer cuerpos arbitrarios de la API. */
    private function connectionFailureMessage($type)
    {
        $messages = [
            'key_rejected' => $this->l('Revi ha rechazado la API key o la conexión está desactivada. En Revi, abre Conexiones, selecciona esta tienda y copia su API key. Comprueba también que la conexión esté activa.'),
            'other_live_store' => $this->l('Otra web está seleccionada como tienda activa para esta conexión. Revísala en Conexiones de Revi. Si esta debe ser la tienda activa, confirma la identidad desde este módulo.'),
            'temporary' => $this->l('No se ha podido acceder a Revi ahora. Inténtalo de nuevo más tarde. Si continúa, abre Conexiones, selecciona esta tienda y copia su API key.'),
        ];

        if (isset($messages[$type])) {
            return $messages[$type];
        }

        return $this->l('No se ha podido verificar la conexión. En Revi, abre Conexiones, selecciona esta tienda y copia su API key.');
    }

    private function clearConnectionConfiguration()
    {
        // Tienda con cuenta propia: se borran SOLO sus credenciales; la cuenta compartida
        // no se toca. La tienda sigue marcada como "cuenta propia" y queda sin conectar,
        // igual que una instalacion de una sola tienda: eliminar una key nunca inscribe
        // la tienda en otra cuenta. Excepcion: si la cuenta propia se acaba de activar en
        // este mismo envio y no se ha verificado, la tienda nunca llego a cambiar de
        // cuenta y vuelve a la compartida con su ledger intacto.
        $ownAccountScope = ReviGeneralModel::getCurrentAccountScope();
        if ($ownAccountScope > 0) {
            if ((int) $this->ownAccountJustEnabledShopId === (int) $ownAccountScope) {
                ReviGeneralModel::disableOwnAccountForShop($ownAccountScope, false);
            } else {
                ReviGeneralModel::deleteAccountConfigRowsForShop($ownAccountScope);
                ReviGeneralModel::resetShopLedgerForAccountChange($ownAccountScope);
            }
            foreach (array(
                'REVI_LAST_SYNC_SUCCESS_AT', 'REVI_LAST_SYNC_ATTEMPT_AT', 'REVI_LAST_SYNC_SOURCE',
                'REVI_LAST_SYNC_ATTEMPT_SOURCE', 'REVI_LAST_SYNC_RESULT', 'REVI_LAST_SYNC_SUMMARY',
                'REVI_LAST_MANUAL_SYNC_SUCCESS_AT', 'REVI_LAST_CRON_SYNC_SUCCESS_AT',
            ) as $lastSyncKey) {
                ReviGeneralModel::setConfig($lastSyncKey, '', $ownAccountScope);
            }

            return;
        }

        ReviGeneralModel::setConfig('REVI_API_KEY', '');
        ReviGeneralModel::setConfig('REVI_SUBSCRIPTION', '0');
        ReviGeneralModel::setConfig('REVI_SECURITY_KEY', '');
        ReviGeneralModel::setConfig('REVI_CRON_TOKEN', '');
        ReviGeneralModel::setConfig('REVI_ID_BUSINESS_STORE', '');
        ReviGeneralModel::setConfig('REVI_BUSINESS_SLUG', '');
        ReviGeneralModel::setConfig('REVI_LAST_SYNC_SUCCESS_AT', '');
        ReviGeneralModel::setConfig('REVI_LAST_SYNC_ATTEMPT_AT', '');
        ReviGeneralModel::setConfig('REVI_LAST_SYNC_SOURCE', '');
        ReviGeneralModel::setConfig('REVI_LAST_SYNC_ATTEMPT_SOURCE', '');
        ReviGeneralModel::setConfig('REVI_LAST_SYNC_RESULT', '');
        ReviGeneralModel::setConfig('REVI_LAST_SYNC_SUMMARY', '');
        ReviGeneralModel::setConfig('REVI_LAST_MANUAL_SYNC_SUCCESS_AT', '');
        ReviGeneralModel::setConfig('REVI_LAST_CRON_SYNC_SUCCESS_AT', '');

        // Limpia tambien los hash de widgets (REVI_WIDGET_*) en TODAS las filas,
        // global y por-tienda, para que no queden residuos de instalaciones antiguas
        // que sombreen al valor global cuando se reconecte la cuenta.
        // Las tiendas con cuenta propia conservan los suyos: son de otra cuenta.
        $ownAccountShopIds = ReviGeneralModel::getOwnAccountShopIds();
        Db::getInstance()->execute(
            'DELETE FROM `' . _DB_PREFIX_ . "configuration` WHERE name LIKE 'REVI\\_WIDGET\\_%'"
            . (!empty($ownAccountShopIds)
                ? ' AND COALESCE(`id_shop`, 0) NOT IN (' . implode(',', array_map('intval', $ownAccountShopIds)) . ')'
                : '')
        );
        if (!empty($ownAccountShopIds)) {
            ReviGeneralModel::refreshConfigurationCache();
        }
    }

    /**
     * Tienda cuyo modo de cuenta se puede editar: solo con la multitienda activa y una
     * tienda concreta en el selector del back-office. 0 en cualquier otro caso.
     */
    private function getAccountModeShopId()
    {
        if (!Shop::isFeatureActive() || Shop::getContext() !== Shop::CONTEXT_SHOP) {
            return 0;
        }

        return (int) Shop::getContextShopID();
    }

    /** @return int[]|null null = instalacion sin cuentas propias (ledger completo). */
    private function getAccountLedgerShopIds()
    {
        $shopIds = ReviGeneralModel::getAccountSelectedShopIds();
        if ($shopIds === null) {
            return null;
        }

        return array_values(array_filter(array_map('intval', $shopIds)));
    }

    /**
     * Aplica el cambio "cuenta compartida" <-> "cuenta propia de esta tienda".
     *
     * @return array|null Mensajes si el envio termina aqui; null para seguir guardando.
     */
    private function applyAccountModeSubmission()
    {
        $shopId = $this->getAccountModeShopId();
        $requestedMode = (string) Tools::getValue('REVI_ACCOUNT_MODE', '');

        // Con cuentas propias, el campo API key muestra la key de la cuenta del selector
        // con el que se PINTO el formulario. Si el selector cambio desde entonces (otra
        // pestana), guardar escribiria la key de una cuenta en otra. Instalaciones sin
        // cuentas propias no pasan por aqui: su comportamiento no cambia.
        $renderedShopId = Tools::getValue('REVI_FORM_ACCOUNT_SHOP', null);
        if ($renderedShopId !== null && $renderedShopId !== false
            && (int) $renderedShopId !== (int) $shopId
            && (ReviGeneralModel::hasOwnAccountShops() || $requestedMode === 'own')
        ) {
            return [[
                'label' => 'danger',
                'message' => $this->l('El selector de tienda ha cambiado desde que se abrió esta pantalla. Hemos recargado los ajustes de la tienda actual; revisa los datos y vuelve a guardar.'),
            ]];
        }
        if ($shopId <= 0 || !in_array($requestedMode, array('own', 'shared'), true)) {
            return null;
        }

        // Solo "Guardar" cambia de cuenta: "Restablecer recomendados" comparte formulario
        // (y por tanto los radios) y promete no tocar la conexion.
        if (!Tools::isSubmit('submitConfigForm')) {
            return null;
        }

        $hasOwnAccount = ReviGeneralModel::getAccountScopeForShop($shopId) === $shopId;

        if ($requestedMode === 'shared') {
            if (!$hasOwnAccount) {
                return null;
            }
            if (!ReviGeneralModel::disableOwnAccountForShop($shopId)) {
                return [[
                    'label' => 'danger',
                    'message' => $this->l('No hemos podido devolver esta tienda a la cuenta compartida. Inténtalo de nuevo.'),
                ]];
            }
            $this->addShopToSharedAccountSelection($shopId);

            // El formulario traia la API key PROPIA: seguir guardando la escribiria como
            // clave de la cuenta compartida de toda la instalacion.
            return [[
                'label' => 'success',
                'message' => $this->l('Esta tienda vuelve a usar la cuenta compartida de la instalación. Sus productos y pedidos se sincronizarán de nuevo con esa cuenta.'),
            ]];
        }

        if ($hasOwnAccount) {
            return null;
        }

        $apiKey = trim((string) Tools::getValue('REVI_API_KEY', ''));
        if ($apiKey === '') {
            return [[
                'label' => 'danger',
                'message' => $this->l('Añade la API key de la cuenta de Revi que quieres usar solo en esta tienda.'),
            ]];
        }
        if ($apiKey === trim((string) ReviGeneralModel::getAccountConfig('REVI_API_KEY', 0))) {
            return [[
                'label' => 'danger',
                'message' => $this->l('Esa API key es la de la cuenta compartida. Para usar una cuenta propia en esta tienda, pega la API key de esa otra cuenta de Revi.'),
            ]];
        }
        // Sin reiniciar el ledger: eso se hace en saveFormContent() cuando Revi verifica la key.
        if (!ReviGeneralModel::enableOwnAccountForShop($shopId, false)) {
            return [[
                'label' => 'danger',
                'message' => $this->l('No hemos podido activar la cuenta propia de esta tienda. Inténtalo de nuevo.'),
            ]];
        }
        $this->ownAccountJustEnabledShopId = $shopId;
        $this->createToken();

        return null;
    }

    /** Volver a la cuenta compartida implica que esa cuenta sincronice la tienda. */
    private function addShopToSharedAccountSelection($shopId)
    {
        $selected = $this->normalizeIdList(json_decode((string) ReviGeneralModel::getConfig('REVI_SELECTED_MULTISTORES'), true));
        if (!in_array((int) $shopId, $selected)) {
            $selected[] = (int) $shopId;
            ReviGeneralModel::setConfig('REVI_SELECTED_MULTISTORES', json_encode($selected));
        }
    }

    public function assignAdminDisplayData($saveFormMessages)
    {
        $this->context->smarty->assign([
            'this_path' => $this->_path,
            'saveFormMessages' => $saveFormMessages,
            '_PS_MODULE_DIR_' => _PS_MODULE_DIR_,
        ]);
    }

    private function assignAdminSettingsViewData($connectOnlyMode)
    {
        $subscriptionName = $this->reviGeneralModel->getSubscriptionName();
        $subscriptionLevel = (int) ReviGeneralModel::getConfig('REVI_SUBSCRIPTION');
        $shopId = (int) $this->context->shop->id;
        $numProductsLeft = $connectOnlyMode ? 0 : $this->reviProductsModel->getNumProductsLeft();
        $numOrdersLeft = $connectOnlyMode ? 0 : $this->reviOrdersModel->getNumPendingOrdersLeft();

        $orderStatusValid = $connectOnlyMode ? [] : $this->reviGeneralModel->getOrderStatusValid();
        $orderStatusCancelled = $connectOnlyMode ? [] : $this->reviGeneralModel->getOrderStatusCancelled();
        $multistores = $connectOnlyMode ? [] : $this->reviGeneralModel->getMultistores();
        // Cuenta Revi propia por tienda (Support #8068): el selector de tiendas es de la
        // cuenta compartida y solo ofrece las tiendas que no tienen cuenta propia.
        $accountModeShopId = $this->getAccountModeShopId();
        $ownAccountScope = ReviGeneralModel::getCurrentAccountScope();
        $ownAccountShopNames = [];
        $sharedMultistores = [];
        foreach ($multistores as $multistore) {
            if (!empty($multistore['own_account'])) {
                $ownAccountShopNames[] = (string) $multistore['name'];
                continue;
            }
            $sharedMultistores[] = $multistore;
        }
        if ($connectOnlyMode) {
            foreach ($this->reviGeneralModel->getMultistores() as $multistore) {
                if (!empty($multistore['own_account'])) {
                    $ownAccountShopNames[] = (string) $multistore['name'];
                }
            }
        }
        // Una cuenta propia cubre solo su tienda: ni selector ni paso "tiendas" en el checklist.
        $multistores = $ownAccountScope > 0 ? [] : $sharedMultistores;
        $showMultistoreSelector = !$connectOnlyMode && $ownAccountScope <= 0 && count($multistores) > 1;
        $connectionStatus = $this->buildConnectionStatus();
        $activationChecklist = $connectOnlyMode
            ? $this->buildConnectOnlyChecklist()
            : $this->buildActivationChecklist($orderStatusValid, $multistores, $numProductsLeft, $numOrdersLeft);
        $showActivationChecklist = $connectOnlyMode || $this->shouldShowActivationChecklist($activationChecklist);
        $syncHealthStatus = $connectOnlyMode ? null : $this->buildSyncHealthStatus($numProductsLeft, $numOrdersLeft, $shopId);
        $syncChannelStatuses = $connectOnlyMode ? [] : $this->buildSyncChannelStatuses($shopId);
        $statusChips = $connectOnlyMode
            ? []
            : $this->buildStatusChips($connectionStatus, $orderStatusValid, $syncChannelStatuses);

        // PHP 5.x no admite (expr)->metodo(): la tienda de entrada va a una variable.
        $entryShop = ReviGeneralModel::getAccountEntryShop();
        if (empty($entryShop)) {
            $entryShop = $this->context->shop;
        }
        $domain = $entryShop->getBaseURL(true);
        // Use a namespaced cache buster: some stores reserve generic query names for routing.
        $syncCacheBuster = Tools::passwdGen(5);

        $multishopActive = Shop::isFeatureActive();
        $multishopContext = Shop::getContext();
        $multishopIsAllScope = $multishopActive && $multishopContext !== Shop::CONTEXT_SHOP;
        $multishopContextLabel = $multishopIsAllScope
            ? $this->l('Todas las tiendas')
            : (isset($this->context->shop->name) ? (string) $this->context->shop->name : '');

        $this->context->smarty->assign([
            'reviUiLabels' => array(
                // Module::l returns HTML-escaped text; Smarty escapes the data
                // attributes once at output, before JavaScript reads plain text.
                'copied' => html_entity_decode($this->l('Copiado'), ENT_QUOTES, 'UTF-8'),
                'remove' => html_entity_decode($this->l('Quitar'), ENT_QUOTES, 'UTF-8'),
                'activate' => html_entity_decode($this->l('Activar'), ENT_QUOTES, 'UTF-8'),
                'deactivate' => html_entity_decode($this->l('Desactivar'), ENT_QUOTES, 'UTF-8'),
                'hookError' => html_entity_decode($this->l('Error al modificar el hook.'), ENT_QUOTES, 'UTF-8'),
                'copyError' => html_entity_decode($this->l('Error de copia:'), ENT_QUOTES, 'UTF-8'),
            ),
            'multishopActive' => $multishopActive,
            'multishopIsAllScope' => $multishopIsAllScope,
            'multishopContextLabel' => $multishopContextLabel,
            'reviAccountModeAvailable' => $accountModeShopId > 0,
            'reviFormAccountShop' => (int) $accountModeShopId,
            'reviAccountMode' => $ownAccountScope > 0 ? 'own' : 'shared',
            'reviOwnAccountShopNames' => implode(', ', $ownAccountShopNames),
            'REVI_API_KEY' => ReviGeneralModel::getConfig('REVI_API_KEY'),
            'reviDemoMode' => ReviGeneralModel::isDemoMode(),
            'reviDemoSource' => (string) ReviGeneralModel::getConfig('REVI_DEMO_SOURCE'),
            'reviDemoActivatedAt' => (string) ReviGeneralModel::getConfig('REVI_DEMO_ACTIVATED_AT'),
            'reviDemoDaysActive' => $this->getDemoDaysActive(),
            'reviDemoWidgetsCount' => ReviGeneralModel::isDemoMode() ? $this->reviGeneralModel->countConfiguredWidgets() : 0,
            'reviDemoProductionHost' => ReviGeneralModel::getDemoProductionHost(),
            'reviDemoProductionMigrationRequired' => ReviGeneralModel::productionClaimRequiresMigration(),
            'reviDemoClaim' => ($claimForView = ReviGeneralModel::getProductionClaim()) !== null
                ? $claimForView + array('undo_until_label' => $this->formatClaimDate($claimForView['undo_available_until']))
                : null,
            'reviShopDomain' => Tools::getShopDomainSsl(false),
            'reviSyncSettingsShop' => (int) $this->context->shop->id,
            'reviSyncMaxSeconds' => max(0, (int) Configuration::get(ReviSyncWorkBudget::CONFIG_LIMIT, null, null, (int) $this->context->shop->id)),
            'reviSyncMaxSecondsLabel' => $this->l('Maximum sync duration (seconds, 0 = automatic)'),
            'REVI_SYNC_PRODUCT_DESCRIPTION' => $this->normalizeSyncProductDescription(ReviGeneralModel::getConfig('REVI_SYNC_PRODUCT_DESCRIPTION')),
            'REVI_DISPLAY_PRODUCT_LIST_ALIGN' => $this->getProductListAlign(),
            'REVI_PRODUCT_LIST_STARS_STYLE' => $this->getProductListStarsStyle(),
            'reviListingRatingGlyphTemplate' => $this->getListingRatingGlyphTemplate(),
            'REVI_PRODUCT_LIST_NO_REVIEWS_MODE' => $this->getProductListNoReviewsMode(),
            'REVI_DISPLAY_PRODUCT_LIST_TEXT' => ReviGeneralModel::getConfig('REVI_DISPLAY_PRODUCT_LIST_TEXT'),
            'REVI_DISPLAY_WIDGET_PRODUCT' => $this->normalizeBooleanValue(ReviGeneralModel::getConfig('REVI_DISPLAY_WIDGET_PRODUCT'), 1),
            'REVI_DISPLAY_WIDGET_PRODUCT_PANEL_OFF' => !$this->isWidgetEnabledInReviPanel('product'),
            'REVI_DISPLAY_WIDGET_WITHOUT_REVIEWS' => ReviGeneralModel::getConfig('REVI_DISPLAY_WIDGET_WITHOUT_REVIEWS'),
            'REVI_DISPLAY_WIDGET_QUESTIONS_BIG' => ReviGeneralModel::getConfig('REVI_DISPLAY_WIDGET_QUESTIONS_BIG'),
            'REVI_DISPLAY_WIDGET_QUESTIONS_SMALL' => ReviGeneralModel::getConfig('REVI_DISPLAY_WIDGET_QUESTIONS_SMALL'),
            'REVI_PRODUCT_WIDGET_LOCATION' => $this->getProductWidgetLocation(),
            'REVI_PHOTOS_WIDGET_PAGES' => $this->getPhotosWidgetPages(),
            'canUsePhotosWidget' => $this->canUsePhotosWidget(),
            'REVI_PHOTOS_WIDGET_CONFIGURED' => trim((string) ReviGeneralModel::getConfig('REVI_WIDGET_photos')) !== '',
            'REVI_PHOTOS_WIDGET_PANEL_OFF' => !$this->isWidgetEnabledInReviPanel('photos'),
            'REVI_SEAL_FOOTER' => $this->isSealFooterEnabled() ? 1 : 0,
            'REVI_SEAL_WIDGET_CONFIGURED' => trim((string) ReviGeneralModel::getConfig('REVI_WIDGET_seal')) !== '',
            'REVI_SEAL_WIDGET_PANEL_OFF' => !$this->isWidgetEnabledInReviPanel('seal'),
            'REVI_PRODUCT_METADATA' => ReviGeneralModel::getConfig('REVI_PRODUCT_METADATA'),
            'REVI_ORGANIZATION_METADATA' => ReviGeneralModel::getConfig('REVI_ORGANIZATION_METADATA'),
            'reviWhatsAppAvailable' => ReviWhatsAppConsent::isAvailable(),
            'REVI_WHATSAPP_INVITATIONS' => $this->normalizeBooleanValue(ReviGeneralModel::getConfig(ReviWhatsAppConsent::CONFIG_ENABLED), 0),
            'REVI_WHATSAPP_PRIVACY_URL' => (string) ReviGeneralModel::getConfig(ReviWhatsAppConsent::CONFIG_PRIVACY_URL),
            'reviWhatsAppPrivacyUrlInUse' => $connectOnlyMode ? '' : ReviWhatsAppConsent::getPrivacyUrl($shopId, (int) Configuration::get('PS_LANG_DEFAULT', null, null, $shopId)),
            'REVI_PRODUCT_WIDGET_HOOK_STATUS' => $connectOnlyMode ? [] : $this->getHookGroupDiagnostics(ReviHookDefinition::GROUP_DISPLAY_PRODUCT),
            'REVI_PRODUCT_LIST_HOOK_STATUS' => $connectOnlyMode ? [] : $this->getHookGroupDiagnostics(ReviHookDefinition::GROUP_DISPLAY_LIST),
            'REVI_PRODUCT_WIDGET_HAS_MISSING_HOOK' => $connectOnlyMode ? false : $this->rowsHaveMissingHook($this->getHookGroupDiagnostics(ReviHookDefinition::GROUP_DISPLAY_PRODUCT)),
            'REVI_PRODUCT_LIST_HAS_MISSING_HOOK' => $connectOnlyMode ? false : $this->rowsHaveMissingHook($this->getHookGroupDiagnostics(ReviHookDefinition::GROUP_DISPLAY_LIST)),
            'REVI_PRODUCT_WIDGET_HAS_THEME_MISMATCH' => $connectOnlyMode ? false : $this->rowsHaveThemeMismatch($this->getHookGroupDiagnostics(ReviHookDefinition::GROUP_DISPLAY_PRODUCT)),
            'REVI_PRODUCT_LIST_HAS_THEME_MISMATCH' => $connectOnlyMode ? false : $this->rowsHaveThemeMismatch($this->getHookGroupDiagnostics(ReviHookDefinition::GROUP_DISPLAY_LIST)),
            'REVI_HOOK_CATALOG' => $connectOnlyMode ? [] : $this->getFullHookCatalog(),
            'REVI_HOOK_AGGREGATES' => $connectOnlyMode ? null : $this->getHookAggregates(),
            'REVI_HOOK_AJAX_URL' => $this->context->link->getAdminLink('AdminRevi', true) . '&ajax=1&action=reviToggleHook',
            'revi_assets_version' => (string) max(
                @filemtime(_PS_MODULE_DIR_ . 'revi/views/js/settings.js') ?: 0,
                @filemtime(_PS_MODULE_DIR_ . 'revi/views/js/revi-tabs.js') ?: 0,
                @filemtime(_PS_MODULE_DIR_ . 'revi/views/js/revi-tag-picker.js') ?: 0,
                @filemtime(_PS_MODULE_DIR_ . 'revi/views/js/revi-hook-ajax.js') ?: 0,
                @filemtime(_PS_MODULE_DIR_ . 'revi/views/css/back.css') ?: 0,
                @filemtime(_PS_MODULE_DIR_ . 'revi/views/css/front.css') ?: 0
            ),
            'orderStatusValid' => $orderStatusValid,
            'orderStatusCancelled' => $orderStatusCancelled,
            'multistores' => $multistores,
            'showMultistoreSelector' => $showMultistoreSelector,
            'version' => $this->version,
            'connectionStatus' => $connectionStatus,
            'activationChecklist' => $activationChecklist,
            'canUseAdvancedFeatures' => $subscriptionLevel >= 2,
            'REVI_UGC_URL' => $this->REVI_UGC_URL,
            'REVI_INVITATION_SETTINGS_URL' => (string) ReviGeneralModel::getConfig('REVI_INVITATION_SETTINGS_URL') !== ''
                ? (string) ReviGeneralModel::getConfig('REVI_INVITATION_SETTINGS_URL')
                : $this->REVI_UGC_URL . 'connect/platforms',
            'REVI_SUPPORT_URL' => $this->REVI_SUPPORT_URL,
            'domain' => $domain,
            'syncCacheBuster' => $syncCacheBuster,
            'subscriptionName' => $subscriptionName,
            'numProductsLeft' => $numProductsLeft,
            'numOrdersLeft' => $numOrdersLeft,
            'REVI_CRON_TOKEN' => ReviGeneralModel::getConfig('REVI_CRON_TOKEN'),
            'reviCronTokenFingerprint' => self::cronTokenFingerprint(ReviGeneralModel::getConfig('REVI_CRON_TOKEN')),
            'reviSetupMode' => $connectOnlyMode ? 'connect_only' : 'full',
            'showActivationChecklist' => $showActivationChecklist,
            'syncHealthStatus' => $syncHealthStatus,
            'syncChannelStatuses' => $syncChannelStatuses,
            'statusChips' => $statusChips,
            'centralInvitationControl' => (string) ReviGeneralModel::getConfig('REVI_INVITATION_CONTROL_MODE') === 'central',
            'migratingInvitationControl' => (string) ReviGeneralModel::getConfig('REVI_INVITATION_CONTROL_MODE') === 'migrating',
        ]);
    }

    private function buildConnectOnlyChecklist()
    {
        return [
            [
                'label' => $this->l('Añade tu API key'),
                'description' => $this->l('Es la única acción necesaria para conectar la tienda con tu cuenta de Revi.'),
                'completed' => false,
            ],
            [
                'label' => $this->l('Guarda y verifica la conexión'),
                'description' => $this->l('Al guardar comprobaremos si la API key es válida y si la tienda puede comunicarse con Revi.'),
                'completed' => false,
            ],
            [
                'label' => $this->l('Configura invitaciones y widgets'),
                'description' => $this->l('Cuando la cuenta esté conectada verás el resto de ajustes para terminar la activación.'),
                'completed' => false,
            ],
        ];
    }

    public function assignDisplayAlert()
    {
        $generalModel = $this->reviGeneralModel;
        $moduleMessage = ReviGeneralModel::runInteractive(function () use ($generalModel) {
            return $generalModel->checkModuleMessage();
        });

        $moduleAlert = null;
        if (is_object($moduleMessage)
            && !empty($moduleMessage->success)
            && isset($moduleMessage->label, $moduleMessage->message)
            && is_scalar($moduleMessage->label)
            && is_scalar($moduleMessage->message)
        ) {
            $label = (string) $moduleMessage->label;
            if (!in_array($label, array('success', 'info', 'warning', 'danger'), true)) {
                $label = 'info';
            }

            $downloadUrl = null;
            if (!empty($moduleMessage->download_url)
                && is_string($moduleMessage->download_url)
                && strpos($moduleMessage->download_url, 'https://') === 0
                && filter_var($moduleMessage->download_url, FILTER_VALIDATE_URL) !== false
            ) {
                $downloadUrl = $moduleMessage->download_url;
            }

            $latestVersion = null;
            if (!empty($moduleMessage->latest_version) && is_scalar($moduleMessage->latest_version)) {
                $latestVersion = (string) $moduleMessage->latest_version;
            }

            $updateAvailable = $downloadUrl !== null && $latestVersion !== null
                && preg_match('/\A\d+(\.\d+){1,3}\z/', $latestVersion) === 1
                && version_compare($latestVersion, $this->version, '>');

            $moduleAlert = [
                'label' => $updateAvailable ? 'warning' : $label,
                'message' => (string) $moduleMessage->message,
                'latestVersion' => $latestVersion,
                'downloadUrl' => $downloadUrl,
                'updateAvailable' => $updateAvailable,
                'installedVersion' => $this->version,
                'moduleManagerUrl' => $updateAvailable ? $this->getModuleManagerUrl() : null,
                'legacyModuleManager' => version_compare(_PS_VERSION_, '1.7.0.0', '<'),
            ];
        }

        $this->context->smarty->assign([
            'moduleAlert' => $moduleAlert,
        ]);
    }

    /**
     * Back-office page where the merchant uploads a module ZIP: the module manager since
     * PrestaShop 1.7, "Modules and Services" in 1.6. Null when the link cannot be built.
     */
    private function getModuleManagerUrl()
    {
        try {
            $controller = version_compare(_PS_VERSION_, '1.7.0.0', '<') ? 'AdminModules' : 'AdminModulesManage';
            $url = $this->context->link->getAdminLink($controller, true);

            return is_string($url) && $url !== '' ? $url : null;
        } catch (Exception $e) {
            ReviLogger::warning('Module manager link unavailable', array('error' => $e->getMessage()));

            return null;
        }
    }

    public function hookReviWidgetGeneral($params)
    {
        return $this->reviWidget("general");
    }

    public function hookReviWidgetWide($params)
    {
        return $this->reviWidget("wide");
    }

    public function hookReviWidgetVertical($params)
    {
        return $this->reviWidget("vertical");
    }

    public function hookReviWidgetMinimal($params)
    {
        return $this->reviWidget("minimal");
    }

    public function hookReviWidgetFloating($params)
    {
        return $this->reviWidget("floating");
    }

    public function hookReviWidgetQuestions($params)
    {
        return $this->reviWidget("questions", $params);
    }

    public function hookReviWidgetQuestionsSmall($params)
    {
        return $this->reviWidget("questions_small", $params);
    }

    public function hookReviWidgetProduct($params)
    {
        return $this->reviWidget("product", $params);
    }

    public function hookReviWidgetProductStars($params)
    {
        return $this->reviWidget("stars", $params);
    }

    public function hookReviWidgetProductList($params)
    {
        return $this->hookDisplayProductListReviews($params);
    }

    /**
     * Widget «Fotos de clientes» (8.4.0, #6730) colocado a mano con {hook h='reviWidgetPhotos'}:
     * se pinta en cualquier página, sin depender de las páginas elegidas en los ajustes.
     */
    public function hookReviWidgetPhotos($params)
    {
        return $this->reviWidget('photos', $params);
    }

    /**
     * Posición automática del widget «Fotos de clientes»: al final del contenido de las
     * páginas elegidas en los ajustes (inicio, categorías, fichas de producto y CMS).
     */
    public function hookDisplayContentWrapperBottom($params)
    {
        $page = $this->getCurrentPhotosWidgetPage();

        if ($page === '' || !in_array($page, $this->getPhotosWidgetPages(), true)) {
            return '';
        }

        return $this->reviWidget('photos', $params);
    }

    /**
     * «Sello Revi» (8.6.0, punto 87) colocado a mano con {hook h='reviWidgetSeal'}: se pinta en
     * cualquier pagina, este o no encendida la casilla del pie. El modelo se elige en el Builder.
     */
    public function hookReviWidgetSeal($params)
    {
        return $this->reviWidget('seal', $params);
    }

    /** Posicion del sello en el pie (PS 1.7+), solo con la casilla de los ajustes encendida. */
    public function hookDisplayFooterBefore($params)
    {
        if ($this->getSealFooterHookId() !== 'displayFooterBefore') {
            return '';
        }

        return $this->renderSealFooter();
    }

    public function getWidgetVariables($hookName = null, $configuration = [])
    {
        return [];
    }

    public function renderWidget($hookName = null, $configuration = [])
    {
        $hookName = is_scalar($hookName) ? strtolower((string) $hookName) : '';

        if (strpos($hookName, 'seal') !== false) {
            return $this->reviWidget('seal', $configuration);
        }

        if (strpos($hookName, 'photo') !== false) {
            return $this->reviWidget('photos', $configuration);
        }

        if (strpos($hookName, 'question') !== false) {
            return $this->reviWidget('questions', $configuration);
        }

        if (strpos($hookName, 'star') !== false || strpos($hookName, 'rating') !== false) {
            return $this->reviWidget('stars', $configuration);
        }

        $idProduct = $this->resolveCurrentProductId($configuration);
        if ($idProduct) {
            return $this->reviWidget('product', $configuration);
        }

        if (strpos($hookName, 'product') !== false) {
            return '';
        }

        return $this->reviWidget('general');
    }




    public function hookDisplayHome($params)
    {
        return $this->reviWidget("wide");
    }

    public function hookDisplayHomeTabContent($params)
    {
        return $this->hookDisplayHome($params);
    }

    public function hookDisplayManufacturer($params)
    {
        return $this->hookDisplayHome($params);
    }



    public function hookDisplayShoppingCartFooter($params)
    {
        return $this->hookDisplayReassurance($params);
    }

    public function hookDisplayReassurance($params)
    {
        return $this->reviWidget("minimal");
    }

    public function hookDisplayCrossSellingShoppingCart($params)
    {
        return $this->hookDisplayHome($params);
    }

    public function hookDisplayAfterProductThumbs($params)
    {
        return $this->hookDisplayHome($params);
    }

    public function hookDisplayFooter($params)
    {
        $html = (string) $this->reviWidget("floating");

        // PS 1.6: el sello del pie comparte este hook con el flotante (ver getSealFooterHookId).
        if ($this->getSealFooterHookId() === 'displayFooter') {
            $html .= $this->renderSealFooter();
        }

        return $html;
    }




    public function hookProductInList($params)
    {
        return $this->hookDisplayProductListReviews($params);
    }

    private function extractProductIdFromHookParams($params)
    {
        if (!is_array($params)) {
            return 0;
        }

        if (isset($params['id_product'])) {
            return (int) $params['id_product'];
        }

        if (!isset($params['product'])) {
            return 0;
        }

        $product = $params['product'];
        if (is_array($product) && isset($product['id_product'])) {
            return (int) $product['id_product'];
        }
        if (is_array($product) && isset($product['id'])) {
            return (int) $product['id'];
        }
        if ($product instanceof ArrayAccess && isset($product['id_product'])) {
            return (int) $product['id_product'];
        }
        if ($product instanceof ArrayAccess && isset($product['id'])) {
            return (int) $product['id'];
        }
        if (is_object($product)) {
            if (isset($product->id_product)) {
                return (int) $product->id_product;
            }
            if (isset($product->id)) {
                return (int) $product->id;
            }
        }

        return 0;
    }

    private function resolveCurrentProductId($params = [])
    {
        $idProduct = $this->extractProductIdFromHookParams($params);
        if (!empty($idProduct)) {
            return $idProduct;
        }

        $idProduct = (int) Tools::getValue('id_product');
        if (!empty($idProduct)) {
            return $idProduct;
        }

        if (isset($this->context->controller)) {
            $controller = $this->context->controller;

            if (is_callable([$controller, 'getProduct'])) {
                $product = $controller->getProduct();
                $idProduct = $this->extractProductIdFromHookParams(['product' => $product]);
                if (!empty($idProduct)) {
                    return $idProduct;
                }
            }

            if (isset($controller->product)) {
                $idProduct = $this->extractProductIdFromHookParams(['product' => $controller->product]);
                if (!empty($idProduct)) {
                    return $idProduct;
                }
            }
        }

        if (isset($this->context->smarty) && method_exists($this->context->smarty, 'getTemplateVars')) {
            $product = $this->context->smarty->getTemplateVars('product');
            $idProduct = $this->extractProductIdFromHookParams(['product' => $product]);
            if (!empty($idProduct)) {
                return $idProduct;
            }
        }

        return 0;
    }

    private function supportsProductExtraContentTabs()
    {
        return version_compare(_PS_VERSION_, '1.7.0.0', '>=')
            && class_exists('PrestaShop\\PrestaShop\\Core\\Product\\ProductExtraContent')
            && method_exists($this, 'fetch');
    }

    public function hookDisplayProductListReviews($params)
    {
        try {
            $idProduct = $this->extractProductIdFromHookParams($params);

            if (empty($idProduct)) {
                return '';
            }

            if (ReviGeneralModel::isDemoMode()) {
                // Modo demo: estrellas deterministas por producto, sin tabla local ni API.
                $productInfo = $this->buildDemoProductListInfo($idProduct);
            } else {
                // Una sola query para todos los productos del listado (PS-PERF-001).
                $this->reviProductsModel->preloadListingReviProducts();
                $productInfo = $this->reviProductsModel->getReviProduct($idProduct);
            }

            $this->context->smarty->caching = false;

            $this->context->smarty->assign([
                'REVI_DISPLAY_PRODUCT_LIST_ALIGN' => $this->getProductListAlign(),
                'REVI_PRODUCT_LIST_STARS_STYLE' => $this->getProductListStarsStyle(),
                'REVI_DISPLAY_PRODUCT_LIST_EMPTY' => ReviGeneralModel::getConfig('REVI_DISPLAY_PRODUCT_LIST_EMPTY'),
                'REVI_DISPLAY_PRODUCT_LIST_BLANK_SPACE' => ReviGeneralModel::getConfig('REVI_DISPLAY_PRODUCT_LIST_BLANK_SPACE'),
                'REVI_DISPLAY_PRODUCT_LIST_TEXT' => ReviGeneralModel::getConfig('REVI_DISPLAY_PRODUCT_LIST_TEXT'),
            ]);

            $averageRating = (float) $productInfo['avg_rating'];
            $displayRating = max(0, min(5, $averageRating));
            $this->context->smarty->assign([
                'avg_rating' => $averageRating,
                'reviListingRatingFormattedValue' => rtrim(rtrim(sprintf('%.2F', $displayRating), '0'), '.'),
                'reviListingRatingGlyphTemplate' => $this->getListingRatingGlyphTemplate(),
                'num_reviews' => (int) $productInfo['num_reviews'],
                'reviDemoMode' => ReviGeneralModel::isDemoMode(),
                'reviDemoListLabel' => $this->l('demo'),
            ]);

            return $this->display(__FILE__, 'product_list.tpl', null, $this->getListingRatingCompileId());
        } catch (Exception $e) {
            ReviLogger::warning('Product list reviews render failed', array('error' => $e->getMessage()));
            return '';
        }
    }

    public function hookDisplayRightColumn($params)
    {
        return $this->hookDisplayLeftColumn($params);
    }

    public function hookDisplayProductSecondaryColumn($params)
    {
        return $this->hookDisplayLeftColumn($params);
    }

    public function hookDisplayHomeSecondaryLeft($params)
    {
        return $this->hookDisplayLeftColumn($params);
    }

    public function hookDisplayFooterProduct($params)
    {
        if (!$this->shouldRenderProductWidgetsIn('footer_product') && !$this->isCreativeElementsModuleWidgetCall()) {
            return '';
        }

        return $this->reviMultipleWidgets(["product", "questions"], $params);
    }

    public function hookDisplayProductExtraContent($params)
    {
        if (!$this->shouldRenderProductWidgetsIn('extra_content')) {
            return [];
        }

        if (!$this->supportsProductExtraContentTabs()) {
            return $this->reviMultipleWidgets(["product", "questions"], $params);
        }

        $idProduct = $this->resolveCurrentProductId($params);
        if (empty($idProduct)) {
            return [];
        }

        $psTabProduct = $this->getWidgetProductTab($idProduct);
        $psTabQuestions = $this->getWidgetQuestionsTab($idProduct);

        $psTabArray = [];
        if (!empty($psTabProduct)) {
            $psTabArray[] = $psTabProduct;
        }

        if (!empty($psTabQuestions)) {
            $psTabArray[] = $psTabQuestions;
        }

        return $psTabArray;
    }

    public function getWidgetQuestionsTab($idProduct)
    {
        if (!$this->supportsProductExtraContentTabs()) {
            return null;
        }

        if (ReviGeneralModel::getConfig('REVI_DISPLAY_WIDGET_QUESTIONS_BIG') == 0) {
            return null;
        }

        if (ReviGeneralModel::getConfig('REVI_SUBSCRIPTION') < 2) {
            return null;
        }

        $hashId = $this->getWidgetHashId('questions');

        if (empty($hashId)) {
            return null;
        }

        // Variables solo para esta vista
        $this->context->smarty->assign([
            'hashId' => $hashId,
            'idProduct' => $idProduct,
            'idBusinessStore' => ReviGeneralModel::getConfig('REVI_ID_BUSINESS_STORE'),
        ]);
        $this->assignWidgetReserveVariables('questions');

        return (new PrestaShop\PrestaShop\Core\Product\ProductExtraContent())
            ->setTitle($this->l('Questions'))
            ->setContent($this->fetch('module:' . $this->name . '/views/templates/hook/widget-product.tpl'))
            ->setAttr(['id' => 'tab-revi-questions', 'class' => 'tab-revi']);
    }

    public function getWidgetProductTab($idProduct)
    {
        if (!$this->supportsProductExtraContentTabs()) {
            return null;
        }

        if (!$this->isProductReviewsBlockEnabled()) {
            return null;
        }

        $productInfo = $this->reviProductsModel->getReviProduct($idProduct);

        if ($productInfo['num_reviews'] == 0 && ReviGeneralModel::getConfig('REVI_DISPLAY_WIDGET_WITHOUT_REVIEWS') == 0) {
            return null;
        }

        $hashId = $this->getWidgetHashId('product');

        if (empty($hashId)) {
            return null;
        }

        // Variables solo para esta vista
        $this->context->smarty->assign([
            'hashId' => $hashId,
            'idProduct' => $idProduct,
            'idBusinessStore' => ReviGeneralModel::getConfig('REVI_ID_BUSINESS_STORE'),
        ]);
        $this->assignWidgetReserveVariables('product');

        return (new PrestaShop\PrestaShop\Core\Product\ProductExtraContent())
            ->setTitle($this->l('Reviews'))
            ->setContent($this->fetch('module:' . $this->name . '/views/templates/hook/widget-product.tpl'))
            ->setAttr(['id' => 'tab-revi-reviews', 'class' => 'tab-revi']);
    }

    public function hookExtraRight($params)
    {
        return $this->reviMultipleWidgets(["stars", "questions_small"], $params);
    }

    public function hookDisplayProductActions($params)
    {
        return $this->reviMultipleWidgets(["stars", "questions_small"], $params);
    }

    public function hookDisplayProductButtons($params)
    {
        return $this->reviMultipleWidgets(["stars", "questions_small"], $params);
    }

    public function hookDisplayProductAdditionalInfo($params)
    {
        return $this->reviMultipleWidgets(["stars", "questions_small"], $params);
    }

    public function hookDisplayReviProductReviewCount($params)
    {
        return $this->reviMultipleWidgets(["stars", "questions_small"], $params);
    }

    public function hookExtraLeft($params)
    {
        return $this->reviMultipleWidgets(["stars", "questions_small"], $params);
    }

    public function hookLeftColumnProduct($params)
    {
        return $this->reviMultipleWidgets(["stars", "questions_small"], $params);
    }

    public function hookDisplayProductPriceBlock($params)
    {
        if (isset($params['type']) && $params['type'] == 'after_price') {
            return $this->reviMultipleWidgets(["stars", "questions_small"], $params);
        }
    }

    public function hookProductActions($params)
    {
        return $this->reviMultipleWidgets(["stars", "questions_small"], $params);
    }

    public function hookDisplayProductRating($params)
    {
        return $this->reviMultipleWidgets(["stars", "questions_small"], $params);
    }

    public function hookDisplayOrderConfirmation($params)
    {
        // PrestaShop 1.6 sends objOrder; newer versions send order.
        $order = isset($params['order']) ? $params['order'] : (isset($params['objOrder']) ? $params['objOrder'] : null);
        if (!Validate::isLoadedObject($order) || (int) $order->id_shop !== (int) $this->context->shop->id) {
            return;
        }

        require_once __DIR__ . '/classes/ReviCheckoutPopup.php';
        $token = ReviCheckoutPopup::issue($order, Tools::getValue('key'));
        if ($token === null) {
            return;
        }

        $widget = $this->checkoutPopupWidget((int) $order->id_shop);
        if ($widget === null) {
            return;
        }
        $this->context->smarty->assign(array(
            'reviPopupOrderId' => (int) $order->id,
            'reviPopupToken' => $token,
            'reviPopupEndpoint' => $this->context->link->getModuleLink($this->name, 'checkoutpopup', array(), true),
            'reviPopupWidget' => $widget,
        ));
        return $this->display(__FILE__, 'checkout-popup.tpl');
    }

    private function checkoutPopupWidget($idShop)
    {
        $module = $this;
        return ReviGeneralModel::runInAccountScopeForShop($idShop, function () use ($module) {
            return ReviGeneralModel::isDemoMode() || !ReviGeneralModel::getConfig('REVI_API_KEY')
                ? null : $module->getWidgetHashId('popup');
        });
    }

    public function requestCheckoutPopupLink($order)
    {
        $idShop = (int) $order->id_shop;
        if ((int) $this->context->shop->id !== $idShop || $this->checkoutPopupWidget($idShop) === null) {
            return null;
        }

        $model = $this->reviGeneralModel;
        $orders = $this->reviOrdersModel;
        $idOrder = (int) $order->id;
        return ReviGeneralModel::runInAccountScopeForShop($idShop, function () use ($model, $orders, $idOrder, $idShop) {
            $native = $orders->getOrder($idOrder);
            $cancelled = array_map('intval', $orders->getOrderStatusCancelledArray($idShop));
            if (!$native || !(int) $native['source_status'] || in_array((int) $native['source_status'], $cancelled, true)
                || !$orders->hasAcknowledgedCheckoutOrder($native)) {
                return null;
            }

            $result = ReviGeneralModel::runInteractive(function () use ($model, $idOrder) {
                return $model->getNewReviewUrl($idOrder, 1);
            });
            return is_object($result) && isset($result->success, $result->newreview_link)
                && in_array($result->success, array(true, 1, '1', 'true'), true) ? $result->newreview_link : null;
        });
    }

    public function hookReviOrderHistory($params)
    {
        require_once __DIR__ . '/classes/ReviOrderHistoryReview.php';
        $orderId = isset($params['id_order']) ? (int) $params['id_order'] : 0;
        if ($orderId < 1 || !ReviOrderHistoryReview::isEnabled($this->context)) {
            return;
        }

        $this->context->smarty->assign('revi_history_order_id', $orderId);
        return $this->display(__FILE__, 'order_history.tpl');
    }

    public function hookDisplayOrderDetail($params)
    {
        require_once __DIR__ . '/classes/ReviOrderHistoryReview.php';
        if (!ReviOrderHistoryReview::isEnabled($this->context)) {
            return;
        }

        $order = isset($params['order']) ? $params['order'] : null;
        // Hummingbird also invokes the hook from its template without parameters.
        if (!$order && isset($this->context->controller->php_self) && $this->context->controller->php_self === 'order-detail') {
            $orderId = (int) Tools::getValue('id_order');
            $order = $orderId > 0 ? new Order($orderId) : null;
        }
        if (Validate::isLoadedObject($order) && (int) $order->id_customer === (int) $this->context->customer->id
            && (int) $order->id_shop === (int) $this->context->shop->id) {
            return $this->hookReviOrderHistory(array('id_order' => $order->id));
        }
    }

    public function hookDisplayLeftColumn($params)
    {
        $hashId = $this->getWidgetHashId('vertical');
        if (empty($hashId)) {
            return '';
        }

        $this->context->smarty->assign([
            'hashId' => $hashId,
        ]);
        $this->assignWidgetReserveVariables('vertical');

        return $this->display(__FILE__, 'sidebar.tpl');
    }

    public function hookActionValidateOrder($params)
    {
        // Antes de enviar el pedido: si el comprador marco la casilla de WhatsApp, el pedido
        // sale ya con su evidencia. Es local y no depende del modo demo.
        $this->persistWhatsAppConsentEvidence($params);
        try {
            if (!Validate::isLoadedObject($params['order'])) {
                ReviLogger::error('hookActionValidateOrder: order object not loaded');
                return;
            }

            $idOrder = $params['order']->id;

            $ordersModel = $this->reviOrdersModel;
            ReviGeneralModel::runInAccountScopeForShop(
                $this->getOrderAccountShopId($idOrder),
                function () use ($ordersModel, $idOrder) {
                    return !ReviGeneralModel::isDemoMode() && $ordersModel->enqueueCheckoutOrder($idOrder);
                }
            );
        } catch (Exception $e) {
            ReviLogger::error('hookActionValidateOrder failed', array('error' => $e->getMessage()));
        }
    }

    /**
     * Copia la marca de la casilla de WhatsApp del carrito al pedido (8.12.0). Funciona
     * tambien cuando el pago se confirma por notificacion servidor-servidor: la marca va
     * por carrito, no por cookie. Nunca interrumpe la validacion del pedido.
     */
    private function persistWhatsAppConsentEvidence($params)
    {
        try {
            if (!isset($params['order']) || !Validate::isLoadedObject($params['order'])) {
                return;
            }
            $order = $params['order'];
            $idCart = (isset($params['cart']) && is_object($params['cart']) && !empty($params['cart']->id))
                ? (int) $params['cart']->id
                : (int) $order->id_cart;
            ReviWhatsAppConsent::persistOrderEvidence((int) $order->id, $idCart, (int) $order->id_shop, $this->version, (int) $order->id_customer);
        } catch (Exception $e) {
            ReviLogger::error('WhatsApp consent evidence failed', array('error' => $e->getMessage()));
        } catch (Throwable $e) {
            // PHP 7+: un Error aqui no puede interrumpir la validacion de un pedido ya pagado.
            ReviLogger::error('WhatsApp consent evidence failed', array('error' => $e->getMessage()));
        }
    }

    /**
     * Casilla opcional de invitaciones por WhatsApp (8.12.0), al principio del paso de pago.
     *
     * displayPaymentTop existe en PrestaShop 1.6, 1.7, 8 y 9 y los temas lo invocan dentro
     * del paso de pago, que se muestra siempre (cliente con sesion o invitado, direccion
     * nueva o guardada) y cuando las direcciones del pedido ya estan elegidas: se sabe que
     * telefono se usara. Los campos adicionales de cliente o de direccion no se muestran a
     * un cliente con sesion o con direccion guardada, y los de condiciones del pago son
     * obligatorios para comprar. Sin ajuste, sin enlace de privacidad, sin telefono en el
     * pedido o sin secure_key no se pinta nada.
     *
     * Una marca guardada solo vale para el texto y el cliente que la dieron: si el texto
     * cambio (idioma, nombre de la tienda, enlace) o el cliente del carrito es otro, se
     * retira y la casilla sale sin marcar, de modo que la pantalla y la evidencia coinciden.
     */
    public function hookDisplayPaymentTop($params)
    {
        try {
            $cart = $this->context->cart;
            if (!Validate::isLoadedObject($cart) || trim((string) $cart->secure_key) === '' || (int) $cart->id_customer <= 0) {
                return '';
            }
            $idShop = (int) $this->context->shop->id;
            if (!ReviWhatsAppConsent::isEnabled($idShop)) {
                return '';
            }
            $choice = ReviWhatsAppConsent::getCartChoice((int) $cart->id);
            $consent = ReviWhatsAppConsent::build($idShop, (int) $this->context->language->id, (string) $this->context->language->iso_code);
            $choiceValid = $choice !== null && $consent !== null
                && (string) $choice['text_sha256'] === $consent['text_sha256']
                && (int) $choice['id_customer'] === (int) $cart->id_customer;
            if ($choice !== null && !$choiceValid) {
                ReviWhatsAppConsent::saveCartChoice((int) $cart->id, $idShop, array(), false);
            }
            if ($consent === null
                || ReviWhatsAppConsent::getPhoneForAddresses($cart->id_address_delivery, $cart->id_address_invoice) === ''
            ) {
                return '';
            }

            $this->context->smarty->assign(array(
                'reviWaConsentHtml' => $consent['html'],
                'reviWaConsentHash' => $consent['text_sha256'],
                'reviWaConsentChecked' => $choiceValid,
                'reviWaConsentUrl' => $this->context->link->getModuleLink($this->name, 'whatsappconsent', array(), true),
                'reviWaConsentToken' => ReviWhatsAppConsent::cartToken((int) $cart->id, (string) $cart->secure_key),
            ));

            return $this->display(__FILE__, 'whatsapp_consent.tpl');
        } catch (Exception $e) {
            ReviLogger::error('hookDisplayPaymentTop failed', array('error' => $e->getMessage()));
            return '';
        } catch (Throwable $e) {
            ReviLogger::error('hookDisplayPaymentTop failed', array('error' => $e->getMessage()));
            return '';
        }
    }

    /**
     * Un pedido se procesa con la cuenta Revi de SU tienda. El hook puede dispararse
     * desde el back-office con el selector en "Todas las tiendas" o en otra tienda, y el
     * scope de cuenta del contexto no seria el del pedido (Support #8068). Sin tiendas
     * con cuenta propia no consulta nada y el scope forzado es el global de siempre.
     */
    private function getOrderAccountShopId($idOrder)
    {
        if (!ReviGeneralModel::hasOwnAccountShops()) {
            return 0;
        }

        return (int) Db::getInstance()->getValue(
            'SELECT `id_shop` FROM `' . _DB_PREFIX_ . 'orders` WHERE `id_order` = ' . (int) $idOrder
        );
    }


    public function hookActionOrderStatusPostUpdate($params)
    {
        try {
            $idOrder = $params['id_order'];
            $idOrderStatus = $params['newOrderStatus']->id;

            $ordersModel = $this->reviOrdersModel;
            ReviGeneralModel::runInAccountScopeForShop(
                $this->getOrderAccountShopId($idOrder),
                function () use ($ordersModel, $idOrder, $idOrderStatus) {
                    return !ReviGeneralModel::isDemoMode() && $ordersModel->enqueueCheckoutStatus($idOrder, $idOrderStatus);
                }
            );

        } catch (Exception $e) {
            // La etiqueta anterior decia hookActionValidateOrder (copy-paste del hook vecino).
            ReviLogger::error('hookActionOrderStatusPostUpdate failed', array('error' => $e->getMessage()));
        }
    }

    /**
     * Contrato v2.1: propaga el borrado de un producto en la tienda.
     *
     * Encola {id_product, deleted} para enviarlo en el siguiente ciclo de sync (canal
     * ligero `productsStatus`). NUNCA hace HTTP sincrono aqui: borrar un producto en el
     * admin no debe colgar la pantalla del comerciante ni acoplar su UX a Revi.
     */
    public function hookActionObjectProductUpdateAfter($params)
    {
        if (isset($params['object']->id)) {
            ReviCategoryPathsModel::markProductPending((int) $params['object']->id);
        }
    }

    private function repairCatalogVariantHooks()
    {
        try {
            if (!ReviCategoryPathsModel::registerHooks($this, ReviCatalogVariantsModel::hooks())) {
                ReviLogger::warning('Catalog variant synchronization hook repair incomplete');
            }
        } catch (Exception $e) {
            ReviLogger::warning('Catalog variant synchronization hook repair failed');
        }
    }

    /**
     * Hooks del modulo oficial de RGPD (psgdpr): no visuales y registrados en todas las
     * tiendas activas. Idempotente; se reintenta al abrir Configurar.
     */
    private function repairGdprHooks()
    {
        try {
            if (!ReviCategoryPathsModel::registerHooks($this, ReviGdprModel::hooks())) {
                ReviLogger::warning('GDPR hook repair incomplete');
            }
        } catch (Exception $e) {
            ReviLogger::warning('GDPR hook repair failed');
        }
    }

    /** psgdpr lista los modulos enganchados aqui; Revi no anade casillas de consentimiento propias. */
    public function hookRegisterGDPRConsent($params)
    {
        return '';
    }

    /** psgdpr 2.x borra el cliente antes de avisar a los modulos: se recuerda su email solo en memoria. */
    public function hookActionObjectCustomerDeleteBefore($params)
    {
        try {
            if (isset($params['object'])) {
                ReviGdprModel::rememberDeletedCustomer($params['object']);
            }
        } catch (Exception $e) {
            // Nunca interrumpir el borrado de un cliente.
        } catch (Throwable $e) {
            // PHP 7+.
        }
    }

    /**
     * Supresion desde psgdpr: Revi anonimiza email, nombre e IP del cliente y conserva pedidos
     * y opiniones. Convencion psgdpr: json_encode(true) o json_encode(mensaje de error).
     */
    public function hookActionDeleteGDPRCustomer($params)
    {
        try {
            $result = ReviGdprModel::requestErasure($params);
            if ($result['status'] !== ReviGdprModel::RESULT_FAILED) {
                return json_encode(true);
            }
        } catch (Exception $e) {
            ReviLogger::error('hookActionDeleteGDPRCustomer failed', array('error_class' => get_class($e)));
        } catch (Throwable $e) {
            ReviLogger::error('hookActionDeleteGDPRCustomer failed', array('error_class' => get_class($e)));
        }

        return json_encode(sprintf(
            $this->l('Revi no ha podido registrar la supresión de datos de este cliente. Solicítala desde el panel de Revi: %s'),
            ReviGdprModel::PANEL_URL
        ));
    }

    /**
     * Exportacion desde psgdpr: los datos de Revi viven en Revi y no se consultan desde aqui.
     * Sin cuenta conectada se devuelve una lista vacia (psgdpr muestra «sin datos»).
     */
    public function hookActionExportGDPRData($params)
    {
        try {
            if (!ReviGdprModel::hasConnectedAccount()) {
                return json_encode(array());
            }
        } catch (Exception $e) {
            ReviLogger::warning('hookActionExportGDPRData: account lookup failed');
        } catch (Throwable $e) {
            ReviLogger::warning('hookActionExportGDPRData: account lookup failed');
        }

        return json_encode($this->l('Los datos que Revi trata por cuenta de esta tienda (opiniones e invitaciones) no se incluyen en esta exportación. La tienda puede solicitarlos desde su panel de Revi.'));
    }

    public function hookActionObjectCombinationAddAfter($params)
    {
        $this->hookActionObjectCombinationUpdateAfter($params);
    }

    public function hookActionObjectCombinationUpdateAfter($params)
    {
        if (isset($params['object']->id_product)) {
            ReviCategoryPathsModel::markProductPending((int) $params['object']->id_product);
        }
    }

    public function hookActionObjectCombinationDeleteAfter($params)
    {
        $this->hookActionObjectCombinationUpdateAfter($params);
    }

    public function hookActionAttributeCombinationSave($params)
    {
        if (isset($params['id_product_attribute'])) {
            ReviCatalogVariantsModel::markCombinationPending((int) $params['id_product_attribute']);
        }
    }

    public function hookActionAttributeSave($params)
    {
        if (isset($params['id_attribute'])) {
            ReviCatalogVariantsModel::markOptionPending((int) $params['id_attribute']);
        }
    }

    public function hookActionAttributeGroupSave($params)
    {
        if (isset($params['id_attribute_group'])) {
            ReviCatalogVariantsModel::markOptionPending((int) $params['id_attribute_group'], true);
        }
    }

    public function hookActionCategoryUpdate($params)
    {
        // Category::update dispatches this after rebuilding the nested set.
        if (isset($params['category']->id)) {
            ReviCategoryPathsModel::markCategoryPending((int) $params['category']->id);
        }
    }

    public function hookActionObjectCategoryDeleteBefore($params)
    {
        if (isset($params['object']->id)) {
            ReviCategoryPathsModel::markCategoryPending((int) $params['object']->id);
        }
    }

    public function hookActionProductDelete($params)
    {
        if (ReviGeneralModel::isDemoMode()) {
            return; // Modo demo: no se encola nada hacia Revi.
        }

        try {
            $idProduct = 0;
            if (isset($params['id_product'])) {
                $idProduct = (int) $params['id_product'];
            } elseif (isset($params['product']) && is_object($params['product']) && isset($params['product']->id)) {
                $idProduct = (int) $params['product']->id;
            }

            if ($idProduct <= 0) {
                return;
            }

            $this->reviProductsModel->enqueueProductDeletion($idProduct);
        } catch (Exception $e) {
            ReviLogger::error('hookActionProductDelete failed', array('error' => $e->getMessage()));
        }
    }

    public function reviMultipleWidgets($widgetTypeNames, $params = [])
    {
        $html = '';

        foreach ($widgetTypeNames as $widgetTypeName) {
            try {
                $html .= (string) $this->reviWidget($widgetTypeName, $params);
            } catch (Exception $e) {
                ReviLogger::warning('Widget render failed', array(
                    'widget' => $widgetTypeName,
                    'error' => $e->getMessage(),
                ));
            }
        }

        return $html;
    }

    public function reviWidget($widgetTypeName, $params = [])
    {
        // Fotos de clientes es Premium: sin el plan no se inserta el contenedor, que
        // reservaria alto para un widget que Widgets devolveria vacio.
        if ($widgetTypeName === 'photos' && !$this->canUsePhotosWidget()) {
            return;
        }

        // El sello muestra la cifra real de la cuenta y Widgets nunca lo pinta en modo demo:
        // sin contenedor vacio en las tiendas de pruebas.
        if ($widgetTypeName === 'seal' && ReviGeneralModel::isDemoMode()) {
            return;
        }

        $hashId = $this->getWidgetHashId($widgetTypeName);

        if (empty($hashId)) {
            return;
        }

        $this->context->smarty->assign([
            'hashId' => $hashId,
        ]);
        $this->assignWidgetReserveVariables($widgetTypeName);

        // PRODUCT TYPE WIDGETS
        if (in_array($widgetTypeName, ['product', 'stars'])) {
            return $this->reviWidgetProduct($widgetTypeName, $params);
        }

        // QUESTIONS TYPE WIDGETS
        if (in_array($widgetTypeName, ['questions', 'questions_small'])) {
            return $this->reviWidgetQuestions($widgetTypeName, $params);
        }

        // REST OF WIDGETS
        return $this->display(__FILE__, 'widget.tpl');
    }

    /**
     * Estado del interruptor del widget en el panel de Revi (Builder), sincronizado por
     * `connectedPlatformSettings` en `REVI_WIDGET_ENABLED_{tipo}`.
     *
     * Si no hay valor guardado (instalacion que aun no ha sincronizado con un servicio que
     * envie el campo `enabled`) se asume habilitado: nunca ocultamos un bloque por falta de
     * dato, solo cuando el merchant lo ha apagado de forma explicita. Support #7997.
     *
     * @param string $widgetTypeName
     * @return bool
     */
    private function isWidgetEnabledInReviPanel($widgetTypeName)
    {
        $value = ReviGeneralModel::getConfig('REVI_WIDGET_ENABLED_' . $widgetTypeName);

        if ($value === false || $value === null || $value === '') {
            return true;
        }

        return (int) $value === 1;
    }

    private function getWidgetHashId($widgetTypeName)
    {
        $hashId = ReviGeneralModel::getConfig('REVI_WIDGET_' . $widgetTypeName);
        // Tipo del que sale realmente el hash: los fallbacks de abajo pueden reutilizar el
        // widget de otro tipo, y el interruptor que hay que respetar es el de ese otro.
        $resolvedTypeName = $widgetTypeName;

        if ($widgetTypeName === 'general' && empty($hashId)) {
            $hashId = ReviGeneralModel::getConfig('REVI_WIDGET_grid');
            $resolvedTypeName = 'grid';
        }

        if ($widgetTypeName === 'general' && empty($hashId)) {
            $hashId = ReviGeneralModel::getConfig('REVI_WIDGET_wide');
            $resolvedTypeName = 'wide';
        }

        if ($widgetTypeName === 'general' && empty($hashId)) {
            $hashId = ReviGeneralModel::getConfig('REVI_WIDGET_KEY');
            $resolvedTypeName = null;
        }

        if ($widgetTypeName === 'wide' && empty($hashId)) {
            $hashId = ReviGeneralModel::getConfig('REVI_WIDGET_grid');
            $resolvedTypeName = 'grid';
        }

        if ($widgetTypeName === 'wide' && empty($hashId)) {
            $hashId = ReviGeneralModel::getConfig('REVI_WIDGET_KEY');
            $resolvedTypeName = null;
        }

        if (!is_scalar($hashId)) {
            return null;
        }

        $hashId = trim((string) $hashId);

        if (empty($hashId)) {
            return null;
        }

        // Widget apagado desde el panel de Revi: no insertar nada. Antes se insertaba igual
        // y el servicio devolvia vacio, dejando el hueco del tema (titulo, pestana, padding)
        // sin contenido. Support #7997.
        if ($resolvedTypeName !== null && !$this->isWidgetEnabledInReviPanel($resolvedTypeName)) {
            return null;
        }

        return $hashId;
    }

    /**
     * Interruptor local del bloque de resenas de la ficha de producto (ajustes del modulo).
     * Independiente del interruptor del panel de Revi: basta con que uno de los dos este
     * apagado para no insertar el bloque. Support #7997.
     *
     * @return bool
     */
    private function isProductReviewsBlockEnabled()
    {
        return $this->normalizeBooleanValue(ReviGeneralModel::getConfig('REVI_DISPLAY_WIDGET_PRODUCT'), 1) === 1;
    }

    private function reviWidgetProduct($widgetTypeName, $params = [])
    {
        if ($widgetTypeName === 'product' && !$this->isProductReviewsBlockEnabled()) {
            return;
        }

        $idProduct = $this->resolveCurrentProductId($params);

        if (empty($idProduct)) {
            return;
        }

        $productInfo = $this->reviProductsModel->getReviProduct($idProduct);

        if (
            in_array($widgetTypeName, ['product', 'stars'])
            && $productInfo['num_reviews'] == 0
            && ReviGeneralModel::getConfig('REVI_DISPLAY_WIDGET_WITHOUT_REVIEWS') == 0
        ) {
            return;
        }

        $this->context->smarty->assign([
            'idProduct' => $idProduct,
            'idBusinessStore' => ReviGeneralModel::getConfig('REVI_ID_BUSINESS_STORE'),
        ]);
        $this->assignWidgetReserveVariables($widgetTypeName);

        return $this->display(__FILE__, 'widget-product.tpl');
    }

    private function reviWidgetQuestions($widgetTypeName, $params = [])
    {
        if (ReviGeneralModel::getConfig('REVI_SUBSCRIPTION') < 2) {
            return;
        }

        $idProduct = $this->resolveCurrentProductId($params);

        if (empty($idProduct)) {
            return;
        }

        if ($widgetTypeName == 'questions' && ReviGeneralModel::getConfig('REVI_DISPLAY_WIDGET_QUESTIONS_BIG') == 0) {
            return;
        }

        if ($widgetTypeName == 'questions_small' && ReviGeneralModel::getConfig('REVI_DISPLAY_WIDGET_QUESTIONS_SMALL') == 0) {
            return;
        }

        $this->context->smarty->assign([
            'idProduct' => $idProduct,
            'idBusinessStore' => ReviGeneralModel::getConfig('REVI_ID_BUSINESS_STORE'),
        ]);
        $this->assignWidgetReserveVariables($widgetTypeName);

        return $this->display(__FILE__, 'widget-product.tpl');
    }
}
