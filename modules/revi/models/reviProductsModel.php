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

require_once dirname(__FILE__) . '/reviCategoryPathsModel.php';
require_once dirname(__FILE__) . '/reviCatalogVariantsModel.php';

if (!class_exists('ReviLogger') && defined('_PS_MODULE_DIR_')) {
    include_once _PS_MODULE_DIR_ . 'revi/classes/ReviLogger.php';
}

if (!class_exists('ReviDatabaseModel') && defined('_PS_MODULE_DIR_')) {
    include_once _PS_MODULE_DIR_ . 'revi/models/reviDatabaseModel.php';
}

class ReviProductsModel
{
    const PRODUCTS_RATINGS_SYNC_LIMIT = 5000;
    const PRODUCTS_RATINGS_MAX_PAGES = 500;

    // Ultimo resultado de la API en sendProducts() cuando fallo: permite al
    // caller clasificar con el body real (sniffing de rate limit en 200).
    private $lastSendProductsResult = null;

    // Contrato de sincronizacion que habla el modulo (solo telemetria en el receptor).
    const SYNC_CONTRACT_VERSION = '2.1';

    // Tope de imagenes de galeria enviadas por producto (contrato v2.1: max 10).
    const PRODUCT_GALLERY_MAX_IMAGES = 3;

    const IMAGE_TARGET_LONG_SIDE = 600;
    const IMAGE_TARGET_SHORT_SIDE = 120;
    const IMAGE_ORIGINAL_MAX_BYTES = 1048576;

    private static $productImageTypes = null;
    private $imageFileCache = array();
    private $externalImageHooks = array();
    private $shopImageCache = array();
    private $imageObjectCache = array();

    // Tamano del lote de borrados propagados por ciclo y tienda.
    const DELETED_PRODUCTS_DRAIN_LIMIT = 100;

    public $reviCurlModel;
    public $reviDatabaseModel;

    public function __construct()
    {
        $this->reviCurlModel = new ReviCurlModel();
        $this->reviDatabaseModel = new ReviDatabaseModel();
    }

    private function getContextShopId()
    {
        if (Context::getContext()->shop && !empty(Context::getContext()->shop->id)) {
            return (int) Context::getContext()->shop->id;
        }

        return $this->getDefaultShopId();
    }

    private function getDefaultShopId()
    {
        $idShop = (int) Configuration::get('PS_SHOP_DEFAULT');
        return $idShop > 0 ? $idShop : 1;
    }

    /** Acceso publico de solo lectura para closures que cambian el scope de cuenta. */
    public function getSelectedShopIdsForCurrentAccount()
    {
        return $this->getSelectedShopIds();
    }

    private function getSelectedShopIds()
    {
        // Con alguna tienda en cuenta Revi propia, cada cuenta sincroniza solo sus tiendas.
        $accountShopIds = ReviGeneralModel::getAccountSelectedShopIds();
        if ($accountShopIds !== null) {
            return $accountShopIds;
        }

        $selectedShops = json_decode(Configuration::get('REVI_SELECTED_MULTISTORES', null, 0, 0));
        if (!is_array($selectedShops) || empty($selectedShops)) {
            return [$this->getDefaultShopId()];
        }

        $shopIds = [];
        foreach ($selectedShops as $shopId) {
            $shopId = (int) $shopId;
            if ($shopId > 0) {
                $shopIds[] = $shopId;
            }
        }

        return !empty($shopIds) ? array_values(array_unique($shopIds)) : [$this->getDefaultShopId()];
    }

    private function getProductShopId(array $productData = [])
    {
        if (isset($productData['_revi_id_shop'])) {
            return (int) $productData['_revi_id_shop'];
        }
        if (isset($productData['id_shop'])) {
            return (int) $productData['id_shop'];
        }

        return $this->getContextShopId();
    }

    /** Cache por request de ratings, clave "<id_shop>:<id_product>". */
    private static $reviProductCache = array();

    public function getReviProduct($id_product, $idShop = null)
    {
        $idShop = $idShop === null ? $this->getContextShopId() : (int) $idShop;
        $cacheKey = (int) $idShop . ':' . (int) $id_product;

        if (isset(self::$reviProductCache[$cacheKey])) {
            $cached = self::$reviProductCache[$cacheKey];
            $cached['id_product'] = $id_product;
            return $cached;
        }

        $sql = "SELECT * FROM " . _DB_PREFIX_ . "revi_products WHERE id_product = '" . (int) $id_product . "' AND id_shop = " . (int) $idShop;
        $result = Db::getInstance()->ExecuteS($sql);

        if ($result && isset($result[0])) {
            $data = [
                'id_product' => $id_product,
                'id_shop' => $idShop,
                'num_reviews' => $result[0]['num_reviews'],
                'avg_rating' => round($result[0]['avg_rating'], 2),
            ];
        } else {
            $data = [
                'id_product' => $id_product,
                'num_reviews' => 0,
                'avg_rating' => 0
            ];
        }

        self::$reviProductCache[$cacheKey] = $data;

        return $data;
    }

    /**
     * Precarga en una sola query los ratings de los productos del listado en
     * curso (categoria, busqueda, home...). Los hooks de listado llaman a
     * getReviProduct() una vez por producto; sin esto son N queries por pagina.
     * Lee los productos ya asignados a Smarty por el controlador ('listing' en
     * PS 1.7+, 'products' en 1.6); si no estan disponibles no hace nada y
     * getReviProduct() sigue funcionando producto a producto.
     *
     * Se ejecuta en cada llamada del hook a proposito: la pertenencia a la
     * cache deja $ids vacio en las siguientes, asi que solo hay una query por
     * conjunto de productos nuevo (p.ej. varios bloques de producto en la home,
     * o un tema 1.6 donde otro modulo pisa la var 'products' antes de tiempo).
     */
    public function preloadListingReviProducts($idShop = null)
    {
        $idShop = $idShop === null ? $this->getContextShopId() : (int) $idShop;

        try {
            $ids = array();
            $smarty = Context::getContext()->smarty;
            if (!$smarty || !method_exists($smarty, 'getTemplateVars')) {
                return;
            }

            $listing = $smarty->getTemplateVars('listing');
            if (is_array($listing) && isset($listing['products']) && is_array($listing['products'])) {
                $products = $listing['products'];
            } else {
                $products = $smarty->getTemplateVars('products');
            }

            if (empty($products) || (!is_array($products) && !($products instanceof Traversable))) {
                return;
            }

            foreach ($products as $product) {
                $idProduct = 0;
                if (is_array($product) || $product instanceof ArrayAccess) {
                    if (isset($product['id_product'])) {
                        $idProduct = (int) $product['id_product'];
                    } elseif (isset($product['id'])) {
                        $idProduct = (int) $product['id'];
                    }
                } elseif (is_object($product)) {
                    if (isset($product->id_product)) {
                        $idProduct = (int) $product->id_product;
                    } elseif (isset($product->id)) {
                        $idProduct = (int) $product->id;
                    }
                }

                $cacheKey = (int) $idShop . ':' . $idProduct;
                if ($idProduct > 0 && !isset(self::$reviProductCache[$cacheKey])) {
                    $ids[$idProduct] = $idProduct;
                }

                if (count($ids) >= 100) {
                    break;
                }
            }

            if (empty($ids)) {
                return;
            }

            $sql = "SELECT id_product, num_reviews, avg_rating FROM " . _DB_PREFIX_ . "revi_products"
                . " WHERE id_product IN (" . implode(',', array_map('intval', $ids)) . ") AND id_shop = " . (int) $idShop;
            $rows = Db::getInstance()->ExecuteS($sql);

            $found = array();
            if (is_array($rows)) {
                foreach ($rows as $row) {
                    $idProduct = (int) $row['id_product'];
                    $found[$idProduct] = true;
                    self::$reviProductCache[$idShop . ':' . $idProduct] = [
                        'id_product' => $idProduct,
                        'id_shop' => $idShop,
                        'num_reviews' => $row['num_reviews'],
                        'avg_rating' => round($row['avg_rating'], 2),
                    ];
                }
            }

            // Cachear tambien los productos sin fila para no volver a preguntar.
            foreach ($ids as $idProduct) {
                if (!isset($found[$idProduct])) {
                    self::$reviProductCache[$idShop . ':' . $idProduct] = [
                        'id_product' => $idProduct,
                        'num_reviews' => 0,
                        'avg_rating' => 0,
                    ];
                }
            }
        } catch (Exception $e) {
            ReviLogger::warning('Listing ratings preload failed', array('error' => $e->getMessage()));
        }
    }

    public function addReviProduct($productData, $dateSent = null)
    {
        if (!is_array($productData) || empty($productData['id_product'])) {
            ReviLogger::warning('addReviProduct skipped: missing id_product');
            return false;
        }

        $productData['_revi_id_shop'] = $this->getProductShopId($productData);
        return $this->upsertReviProduct($productData, $dateSent);
    }

    public function upsertReviProduct($productData, $dateSent = null)
    {
        // Invalidar la cache por request: un upsert no debe convivir con un rating servido de cache.
        unset(self::$reviProductCache[(int) $this->getProductShopId($productData) . ':' . (int) $productData['id_product']]);

        $hasDateSent = !empty($dateSent);
        $insertDateSent = $hasDateSent ? $dateSent : '1970-01-01 00:00:00';
        $hasNumReviews = isset($productData['num_reviews']) && $productData['num_reviews'] !== '';
        $hasAvgRating = isset($productData['avg_rating']) && $productData['avg_rating'] !== '';

        if (!$hasNumReviews) {
            $productData['num_reviews'] = 0;
        }

        if (!$hasAvgRating) {
            $productData['avg_rating'] = 5;
        }

        $idShop = $this->getProductShopId($productData);
        $sql = 'INSERT INTO `' . _DB_PREFIX_ . 'revi_products` (id_product, id_shop, num_reviews, avg_rating, date_sent)
            VALUES (' . (int) $productData['id_product'] . ', ' . (int) $idShop . ', ' . (int) $productData['num_reviews'] . ', ' . (float) $productData['avg_rating'] . ", '" . pSQL($insertDateSent) . "')";

        $updates = [];
        if ($hasNumReviews) {
            $updates[] = 'num_reviews = VALUES(num_reviews)';
        }
        if ($hasAvgRating) {
            $updates[] = 'avg_rating = VALUES(avg_rating)';
        }
        if ($hasDateSent) {
            $updates[] = 'date_sent = VALUES(date_sent)';
        }

        if (!empty($updates)) {
            $sql .= ' ON DUPLICATE KEY UPDATE ' . implode(', ', $updates);
        } else {
            $sql .= ' ON DUPLICATE KEY UPDATE id_product = id_product';
        }

        return Db::getInstance()->execute($sql);
    }

    public function checkReviProductExist($id_product, $idShop = null)
    {
        $idShop = $idShop === null ? $this->getContextShopId() : (int) $idShop;
        $sql = "SELECT id_product FROM " . _DB_PREFIX_ . "revi_products WHERE id_product = " . (int)$id_product . " AND id_shop = " . (int) $idShop;
        return Db::getInstance()->ExecuteS($sql);
    }

    /**
     * De un conjunto de ids de producto, devuelve solo los que necesitan sync:
     * nunca enviados o modificados despues del ultimo envio (mismo criterio de
     * frescura que getProductsUpdated: date_upd de product y de product_shop).
     * Una sola query batch — sustituye al reenvio incondicional por pedido
     * (WEE_TODO, ticket #8023).
     *
     * @return array ids (int) que requieren envio
     */
    public function filterProductIdsNeedingSync(array $productIds, $idShop)
    {
        $ids = [];
        foreach ($productIds as $productId) {
            $productId = (int) $productId;
            if ($productId > 0) {
                $ids[$productId] = $productId;
            }
        }

        if (empty($ids)) {
            return [];
        }

        $idShop = (int) $idShop;
        $sql = 'SELECT P.id_product
        FROM ' . _DB_PREFIX_ . 'product P
        LEFT JOIN ' . _DB_PREFIX_ . 'product_shop PS ON (PS.id_product = P.id_product AND PS.id_shop = ' . $idShop . ')
        LEFT JOIN ' . _DB_PREFIX_ . 'revi_products RP ON (RP.id_product = P.id_product AND RP.id_shop = ' . $idShop . ')
        WHERE P.id_product IN (' . implode(',', $ids) . ')
        AND (
            RP.id_product IS NULL
            OR P.date_upd > RP.date_sent
            OR (PS.date_upd IS NOT NULL AND PS.date_upd > RP.date_sent)
            OR (RP.category_retry_after IS NOT NULL AND RP.category_retry_after <= UTC_TIMESTAMP())
        )';

        $rows = Db::getInstance()->ExecuteS($sql);

        $needingSync = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $needingSync[] = (int) $row['id_product'];
            }
        }

        return $needingSync;
    }

    public function insertReviProduct($productData, $dateSent)
    {
        if (empty($dateSent)) {
            $dateSent = '1970-01-01 00:00:00';
        }

        if (!isset($productData['num_reviews']) || $productData['num_reviews'] === '') {
            $productData['num_reviews'] = 0;
        }

        if (!isset($productData['avg_rating']) || $productData['avg_rating'] === '') {
            $productData['avg_rating'] = 5;
        }

        $idShop = $this->getProductShopId($productData);
        $sql = "INSERT INTO " . _DB_PREFIX_ . "revi_products (id_product, id_shop, num_reviews, avg_rating, date_sent) VALUES (" . (int)$productData['id_product'] . ", " . (int) $idShop . ", " . (int)$productData['num_reviews'] . ", " . (float)$productData['avg_rating'] . ", '" . pSQL($dateSent) . "')";
        return Db::getInstance()->Execute($sql);
    }

    public function updateReviProduct($productData, $dateSent = null)
    {
        $sql = 'UPDATE `' . _DB_PREFIX_ . 'revi_products` SET ';

        $fields = [];
        if (array_key_exists('num_reviews', $productData)) {
            $fields[] = "num_reviews = " . (int)$productData['num_reviews'];
        }
        if (array_key_exists('avg_rating', $productData)) {
            $fields[] = "avg_rating = " . (float)$productData['avg_rating'];
        }

        if (!empty($fields)) {
            $sql .= implode(', ', $fields);
        } else if ($dateSent) {
            $sql .= "date_sent = '" . pSQL($dateSent) . "'";
        } else {
            ReviLogger::warning('updateReviProduct: no data to update', array('product_data' => json_encode($productData)));
            return null;
        }

        $sql .= " WHERE id_product = " . (int)$productData['id_product'] . " AND id_shop = " . (int) $this->getProductShopId($productData);

        return Db::getInstance()->Execute($sql);
    }

    /**
     * Num products not sent
     **/
    public function getNumProductsNotSent($idShop = null)
    {
        $shopIds = $idShop === null
            ? implode(',', array_map('intval', $this->getSelectedShopIds()))
            : (string) (int) $idShop;
        $sql = 'SELECT COUNT(*) as num_products
        FROM ' . _DB_PREFIX_ . 'product P
        INNER JOIN ' . _DB_PREFIX_ . 'product_shop PS ON (PS.id_product = P.id_product)
        LEFT JOIN ' . _DB_PREFIX_ . 'revi_products RP ON (RP.id_product = P.id_product AND RP.id_shop = PS.id_shop)
        WHERE RP.id_product IS NULL
        AND PS.id_shop IN (' . $shopIds . ')';

        return Db::getInstance()->ExecuteS($sql);
    }

    /**
     * Obtiene los productos que no se han enviado a Revi.
     **/
    public function getProductsNotSent($limit = 15)
    {
        $shopIds = implode(',', array_map('intval', $this->getSelectedShopIds()));
        $sql = 'SELECT P.id_product, PS.id_shop
        FROM ' . _DB_PREFIX_ . 'product P
        INNER JOIN ' . _DB_PREFIX_ . 'product_shop PS ON (PS.id_product = P.id_product)
        LEFT JOIN ' . _DB_PREFIX_ . 'revi_products RP ON (RP.id_product = P.id_product AND RP.id_shop = PS.id_shop)
        WHERE RP.id_product IS NULL
        AND PS.id_shop IN (' . $shopIds . ')
        ORDER BY PS.active DESC LIMIT ' . (int)$limit;

        return Db::getInstance()->ExecuteS($sql);
    }

    /**
     * Num products updated
     **/
    public function getNumProductsUpdated($idShop = null)
    {
        $shopIds = $idShop === null
            ? implode(',', array_map('intval', $this->getSelectedShopIds()))
            : (string) (int) $idShop;
        $sql = 'SELECT COUNT(*) as num_products
        FROM ' . _DB_PREFIX_ . 'product P
        INNER JOIN ' . _DB_PREFIX_ . 'product_shop PS ON (PS.id_product = P.id_product)
        LEFT JOIN ' . _DB_PREFIX_ . 'revi_products RP ON (RP.id_product = P.id_product AND RP.id_shop = PS.id_shop)
        WHERE RP.id_product IS NOT NULL
        AND PS.id_shop IN (' . $shopIds . ')
        AND (P.date_upd > RP.date_sent OR PS.date_upd > RP.date_sent OR RP.category_retry_after IS NOT NULL)';

        return Db::getInstance()->ExecuteS($sql);
    }

    /**
     * Obtiene los productos que se han actualizado tras haberlos sincronizado con Revi.
     **/
    public function getProductsUpdated($limit = 15)
    {
        $shopIds = implode(',', array_map('intval', $this->getSelectedShopIds()));
        $sql = 'SELECT P.id_product, PS.id_shop
        FROM ' . _DB_PREFIX_ . 'product P
        INNER JOIN ' . _DB_PREFIX_ . 'product_shop PS ON (PS.id_product = P.id_product)
        LEFT JOIN ' . _DB_PREFIX_ . 'revi_products RP ON (RP.id_product = P.id_product AND RP.id_shop = PS.id_shop)
        WHERE RP.id_product IS NOT NULL
        AND PS.id_shop IN (' . $shopIds . ')
        AND (P.date_upd > RP.date_sent OR PS.date_upd > RP.date_sent OR RP.category_retry_after IS NOT NULL)
        AND (RP.category_retry_after IS NULL OR RP.category_retry_after <= UTC_TIMESTAMP())
        ORDER BY RP.category_retry_after IS NOT NULL, PS.active DESC LIMIT ' . (int)$limit;

        return Db::getInstance()->ExecuteS($sql);
    }

    public function sendNumProductsLeft()
    {
        foreach ($this->getSelectedShopIds() as $idShop) {
            // Sentinela 0: la cuenta vigente no tiene ninguna tienda asignada.
            if ((int) $idShop <= 0) {
                continue;
            }
            $numProductsLeft = (int) $this->getNumProductsLeft((int) $idShop);
            $curlModel = new ReviCurlModel((int) $idShop);
            $curlModel->reviCURL('productsLeft', 'POST', ['num_products_left' => $numProductsLeft]);
        }
    }

    /**
     * Num products left
     **/
    public function getNumProductsLeft($idShop = null)
    {
        $num_products_not_sent = $this->getNumProductsNotSent($idShop);
        $num_products_not_updated = $this->getNumProductsUpdated($idShop);

        return $num_products_not_sent[0]['num_products'] + $num_products_not_updated[0]['num_products'];
    }

    /**
     * Obtiene todas las combinaciones de un producto
     * Necesario:
     *
     * @param int $id_product
     **/
    public function getProductCombinations($id_product)
    {
        $extraSelect = '';
        if (version_compare(_PS_VERSION_, '1.7.7.0', '>=')) {
            $extraSelect = ' , PA.mpn';
        }

        $sql = 'SELECT PA.id_product_attribute as id_external_product_combination, PA.ean13 as ean, PA.upc, PA.reference' . $extraSelect . '
            FROM ' . _DB_PREFIX_ . 'product_attribute PA 
            WHERE PA.id_product = ' . (int)$id_product;

        return Db::getInstance()->ExecuteS($sql);
    }

    public function countProductCombinations($id_product)
    {
        $sql = 'SELECT COUNT(*) as combinations_number FROM ' . _DB_PREFIX_ . 'product_attribute PA WHERE PA.id_product = ' . (int)$id_product;
        $sql_result = Db::getInstance()->ExecuteS($sql);

        return $sql_result[0]['combinations_number'];
    }

    /**
     * Obtener todos los productos para sincronizar con Revi
     **/
    public function getProductsToSend($limit = 15)
    {
        $products = [];

        $productsNotSent = $this->getProductsNotSent($limit);
        $productsUpdated = $this->getProductsUpdated($limit);

        if (!empty($productsUpdated)) {
            $products = array_merge($products, $productsUpdated);
        }

        // Éste tiene prioridad sobre el anterior, sus valores predominan
        if (!empty($productsNotSent)) {
            $products = array_merge($products, $productsNotSent);
        }

        $uniqueProducts = [];
        foreach ($products as $product) {
            $key = (int) $product['id_product'] . '-' . (int) $product['id_shop'];
            $uniqueProducts[$key] = $product;
        }

        return array_values($uniqueProducts);
    }

    public function parseProductsWithLanguages($products, $languages = null)
    {
        $imageType = $this->getImageTypes();

        $tokensByShop = array();
        $productsParsed = [];
        $clock = ReviCurlModel::getWorkBudget();
        foreach ($products as $product) {
            if ($clock !== null && !empty($productsParsed)
                && $clock->remaining() < $clock->estimate('product_item') + 2 * $clock->estimate('http')) {
                break;
            }
            $started = $clock !== null ? $clock->now() : null;
            $idShop = isset($product['id_shop']) ? (int) $product['id_shop'] : $this->getContextShopId();
            if (!array_key_exists($idShop, $tokensByShop)) {
                $tokensByShop[$idShop] = null;
                if (ReviGeneralModel::getAccountConfigForShop('REVI_ORDERED_PRODUCT_RECEIPTS', $idShop) === '1') {
                    $reservation = $this->createProductCurlModel($idShop)->reviCURL(
                        'products', 'POST', array('reserve_catalog_snapshot' => '1')
                    );
                    if (!$this->isSuccessfulApiResponse($reservation) || !is_object($reservation)
                        || !property_exists($reservation, 'catalog_snapshot_token')
                        || ($reservation->catalog_snapshot_token !== null && !is_string($reservation->catalog_snapshot_token))) {
                        $this->lastSendProductsResult = $reservation;
                        if (!empty($productsParsed) && ReviCurlModel::getPauseReason() === 'time_budget') {
                            break;
                        }
                        return false;
                    }
                    $tokensByShop[$idShop] = $reservation->catalog_snapshot_token;
                }
            }
            try {
                $hasParsedLanguages = false;
                $productLanguages = Language::getLanguages(true, $idShop);
                if (empty($productLanguages) && $languages !== null) {
                    $productLanguages = $languages;
                }
                if (empty($productLanguages)) {
                    ReviLogger::warning('Product parse skipped: no languages found for shop', array(
                        'shop_id' => $idShop,
                        'product_id' => isset($product['id_product']) ? (int) $product['id_product'] : 0,
                    ));
                    $this->quarantineProductForSync($product, $idShop, 'no_languages');
                    continue;
                }

                foreach ($productLanguages as $language) {
                    require_once dirname(__FILE__) . '/../classes/ReviLocale.php';
                    $productParsed = $this->parseProduct($product['id_product'], $language['id_lang'], ReviLocale::fromLanguage($language), $imageType, $idShop);

                    if (!empty($productParsed)) {
                        if ($tokensByShop[$idShop] !== null) {
                            $productParsed['_revi_catalog_snapshot_token'] = $tokensByShop[$idShop];
                        }
                        $productsParsed[] = $productParsed;
                        $hasParsedLanguages = true;
                    }
                }
                if (!$hasParsedLanguages && !empty($product['id_product'])) {
                    $this->quarantineProductForSync($product, $idShop, 'no_parseable_languages');
                }
                if ($clock !== null) {
                    $clock->observe('product_item', $started);
                }
            } catch (Exception $e) {
                $idShop = isset($product['id_shop']) ? (int) $product['id_shop'] : $this->getContextShopId();
                ReviLogger::warning('Product parse skipped after exception', array(
                    'shop_id' => $idShop,
                    'product_id' => isset($product['id_product']) ? (int) $product['id_product'] : 0,
                    'error' => $e->getMessage(),
                ));
                $this->quarantineProductForSync($product, $idShop, 'parse_exception');
                continue;
            }
        }

        return $productsParsed;
    }

    private function quarantineProductForSync($product, $idShop, $reason)
    {
        if (empty($product['id_product'])) {
            return;
        }

        ReviLogger::warning('Product quarantined from sync batch', array(
            'shop_id' => (int) $idShop,
            'product_id' => (int) $product['id_product'],
            'reason' => $reason,
        ));

        $this->addReviProduct(array(
            'id_product' => (int) $product['id_product'],
            '_revi_id_shop' => (int) $idShop,
            'num_reviews' => 0,
            'avg_rating' => 0,
        ), date('Y-m-d H:i:s'));
    }

    public function getImageTypes()
    {
        $types = $this->getProductImageTypes();
        usort($types, array($this, 'compareImageCandidates'));
        return empty($types) ? null : $types[0];
    }

    private function getProductImageTypes()
    {
        if (self::$productImageTypes === null) {
            $rows = Db::getInstance()->executeS('SELECT name, width, height FROM ' . _DB_PREFIX_ . 'image_type WHERE products = 1 ORDER BY name ASC');
            self::$productImageTypes = array();
            foreach (is_array($rows) ? $rows : array() as $row) {
                // Names also become filesystem suffixes. Never allow path components.
                if (!empty($row['name']) && preg_match('/^[a-zA-Z0-9_-]+$/D', $row['name'])
                    && (int) $row['width'] > 0 && (int) $row['height'] > 0) {
                    self::$productImageTypes[] = $row;
                }
            }
        }
        return self::$productImageTypes;
    }

    private function inspectImageFile($path)
    {
        if (!array_key_exists($path, $this->imageFileCache)) {
            $data = false;
            if (is_file($path) && is_readable($path)) {
                $size = @getimagesize($path);
                $bytes = @filesize($path);
                if (is_array($size) && $size[0] > 0 && $size[1] > 0 && $bytes > 0) {
                    $data = array('width' => (int) $size[0], 'height' => (int) $size[1], 'bytes' => $bytes);
                }
            }
            $this->imageFileCache[$path] = $data;
        }
        return $this->imageFileCache[$path];
    }

    private function imageMeetsTarget($image)
    {
        return max($image['width'], $image['height']) >= self::IMAGE_TARGET_LONG_SIDE
            && min($image['width'], $image['height']) >= self::IMAGE_TARGET_SHORT_SIDE;
    }

    /** Sufficient first; otherwise best target coverage. Avoid extra pixels at equal quality. */
    private function compareImageCandidates($a, $b)
    {
        $aEnough = $this->imageMeetsTarget($a);
        $bEnough = $this->imageMeetsTarget($b);
        if ($aEnough !== $bEnough) {
            return $aEnough ? -1 : 1;
        }
        if (!$aEnough) {
            $aCoverage = min(max($a['width'], $a['height']) / self::IMAGE_TARGET_LONG_SIDE,
                min($a['width'], $a['height']) / self::IMAGE_TARGET_SHORT_SIDE);
            $bCoverage = min(max($b['width'], $b['height']) / self::IMAGE_TARGET_LONG_SIDE,
                min($b['width'], $b['height']) / self::IMAGE_TARGET_SHORT_SIDE);
            if ($aCoverage != $bCoverage) {
                return $aCoverage > $bCoverage ? -1 : 1;
            }
        }
        $aArea = (float) $a['width'] * $a['height'];
        $bArea = (float) $b['width'] * $b['height'];
        if ($aArea != $bArea) {
            return $aArea < $bArea ? -1 : 1;
        }
        $aBytes = isset($a['bytes']) ? $a['bytes'] : PHP_INT_MAX;
        $bBytes = isset($b['bytes']) ? $b['bytes'] : PHP_INT_MAX;
        if ($aBytes != $bBytes) {
            return $aBytes < $bBytes ? -1 : 1;
        }
        return strcmp($a['name'], $b['name']);
    }

    /** Same JPG paths and legacy ids used by Link::getImageLink, without any HTTP. */
    private function getNativeImagePath($image, $type)
    {
        $root = defined('_PS_PRODUCT_IMG_DIR_') ? _PS_PRODUCT_IMG_DIR_ : _PS_PROD_IMG_DIR_;
        $suffix = $type === null ? '' : '-' . $type;
        $legacy = (int) $image->id_product . '-' . (int) $image->id;
        $shop = Context::getContext()->shop;
        $theme = isset($shop->theme_name) ? $shop->theme_name : '';
        $legacyTheme = $theme !== '' && Shop::isFeatureActive() && is_file($root . $legacy . $suffix . '-' . $theme . '.jpg')
            ? '-' . $theme : '';
        if (Configuration::get('PS_LEGACY_IMAGES') && is_file($root . $legacy . $suffix . $legacyTheme . '.jpg')) {
            return $root . $legacy . $suffix . $legacyTheme . '.jpg';
        }
        $base = $image->getImgPath();
        // Modern core casts the theme name when testing its filesystem suffix.
        $themeSuffix = $theme !== '' && Shop::isFeatureActive() && is_file($root . $base . $suffix . '-' . (int) $theme . '.jpg')
            ? '-' . $theme : '';
        return $root . $base . $suffix . $themeSuffix . '.jpg';
    }

    private function normalizeImageLink($url)
    {
        if (!is_string($url) || trim($url) === '') {
            return '';
        }
        $url = trim($url);
        if (strpos($url, '//') === 0) {
            return 'https:' . $url;
        }
        return preg_match('#^https?://#i', $url) ? $url : 'https://' . ltrim($url, '/');
    }

    private function isExternalImageLink($url)
    {
        $host = parse_url($url, PHP_URL_HOST);
        $shop = Context::getContext()->shop;
        $domains = array();
        foreach (array('domain', 'domain_ssl') as $key) {
            if (!empty($shop->$key)) {
                $domains[] = strtolower((string) parse_url('https://' . $shop->$key, PHP_URL_HOST));
            }
        }
        if ($host && !empty($domains) && !in_array(strtolower($host), $domains, true)) {
            return true;
        }
        // Same-domain offloading can use native image hooks too. Cache per shop.
        $idShop = $this->getContextShopId();
        if (!isset($this->externalImageHooks[$idShop])) {
            $enabled = false;
            if (class_exists('Hook') && method_exists('Hook', 'getHookModuleExecList')) {
                $enabled = (bool) Hook::getHookModuleExecList('overrideImageLink')
                    || (bool) Hook::getHookModuleExecList('adaptImageLink');
            }
            $this->externalImageHooks[$idShop] = $enabled;
        }
        return $this->externalImageHooks[$idShop];
    }

    /** Resolve one image, keeping native Link hooks/CDN and never fetching remote files. */
    private function resolveProductImageUrl($product, $imageId)
    {
        if (!isset($this->imageObjectCache[(int) $imageId])) {
            $this->imageObjectCache[(int) $imageId] = new Image((int) $imageId);
        }
        $image = $this->imageObjectCache[(int) $imageId];
        if (!Validate::isLoadedObject($image) || (int) $image->id_product !== (int) $product->id) {
            return '';
        }
        $link = new Link();
        $ids = (int) $product->id . '-' . (int) $imageId;
        $candidates = array();
        $external = array();
        $hasLocalFiles = false;
        foreach ($this->getProductImageTypes() as $type) {
            $path = $this->getNativeImagePath($image, $type['name']);
            $hasLocalFiles = $hasLocalFiles || is_file($path);
            $data = $this->inspectImageFile($path);
            $url = $this->normalizeImageLink($link->getImageLink($product->link_rewrite, $ids, $type['name']));
            if ($url === '') {
                continue;
            }
            if ($data !== false) {
                $data['name'] = $type['name'];
                $data['url'] = $url;
                $candidates[] = $data;
            } elseif ($this->isExternalImageLink($url)) {
                $type['url'] = $url;
                $external[] = $type;
            }
        }
        usort($candidates, array($this, 'compareImageCandidates'));
        if (!empty($candidates) && $this->imageMeetsTarget($candidates[0])) {
            return $candidates[0]['url'];
        }
        $originalPath = $this->getNativeImagePath($image, null);
        $hasLocalFiles = $hasLocalFiles || is_file($originalPath);
        $original = $this->inspectImageFile($originalPath);
        $best = empty($candidates) ? null : $candidates[0];
        if ($original !== false && $original['bytes'] <= self::IMAGE_ORIGINAL_MAX_BYTES
            && ($best === null || ($original['width'] >= $best['width'] && $original['height'] >= $best['height']
                && ($original['width'] > $best['width'] || $original['height'] > $best['height'])))) {
            return $this->normalizeImageLink($link->getImageLink($product->link_rewrite, $ids, null));
        }
        if ($best !== null) {
            return $best['url'];
        }
        if (!$hasLocalFiles && !empty($external)) {
            usort($external, array($this, 'compareImageCandidates'));
            return $external[0]['url']; // Declared dimensions only: remote quality is unverified.
        }
        return '';
    }

    public function parseProduct($idProduct, $idLang, $isoCode, $imageType = null, $idShop = null)
    {
        if (!isset($idProduct)) {
            return null;
        }

        // Obtener datos del producto
        $auxProduct = $this->getProductData($idProduct, $idLang, $isoCode, $imageType, $idShop);
        if (empty($auxProduct)) {
            return null;
        }

        // Filtrar descripciones según configuración
        $auxProduct = $this->filterProductDescriptions($auxProduct);

        return $auxProduct;
    }

    /**
     * Obtiene los datos principales del producto.
     */
    public function getProductData($idProduct, $idLang, $isoCode, $imageType = null, $idShop = null)
    {
        $idShop = $idShop === null ? $this->getContextShopId() : (int) $idShop;
        $context = Context::getContext();
        $previousShop = isset($context->shop) ? $context->shop : null;
        if ($idShop > 0) {
            $context->shop = new Shop($idShop);
        }

        try {
            $product = new Product((int)$idProduct, false, (int)$idLang, (int) $idShop);
            if (!Validate::isLoadedObject($product)) {
                $context->shop = $previousShop;
                return array();
            }
            $categoryRevision = ReviCategoryPathsModel::captureRevision($idProduct, $idShop);

        // Obtener combinación predeterminada
        $id_default_combination = $this->getDefaultProductAttributeForShop($idProduct, $idShop);
        $default_combination = ($id_default_combination) ? new Combination($id_default_combination, null, (int) $idShop) : null;

        // Obtener imagen principal
        $id_image = $this->getDefaultProductImage($idProduct, $idLang, $default_combination);

        // Obtener marca
        $manufacturer = new Manufacturer($product->id_manufacturer, $idLang);

        // El producto se carga con $full=false por coste (evita precios/impuestos), asi que
        // PrestaShop no ejecuta loadStockData() y $product->out_of_stock conserva el valor
        // heredado de la columna `product`, que el back office ya no mantiene. La fuente real
        // del permiso de pedido bajo demanda es `stock_available.out_of_stock` por tienda.
        // Semantica de PS: 1 = permitido, 0 = denegado, 2 = segun PS_ORDER_OUT_OF_STOCK.
        $outOfStock = (int) StockAvailable::outOfStock((int) $product->id, (int) $idShop);
        $allow_out_of_stock_orders = (bool) Product::isAvailableWhenOutOfStock($outOfStock);

        $id_currency = (int) Configuration::get('PS_CURRENCY_DEFAULT');
        $currency = new Currency($id_currency);
        $category = new Category((int) $product->id_category_default, (int) $idLang, (int) $idShop);

        $auxProduct = array(
            'id_product' => $product->id,
            '_revi_category_revision' => $categoryRevision,
            'name' => $product->name,
            'price' => $product->getPrice(true, null, 2, null, false, true, 1, false, null, null, null, $id_currency),
            'currency' => $currency->iso_code,
            'ean' => (isset($product->ean13)) ? $product->ean13 : null,
            'sku' => $product->reference,
            'mpn' => (isset($product->mpn)) ? $product->mpn : null,
            'brand' => (isset($manufacturer->name)) ? $manufacturer->name : null,
            'link_rewrite' => $product->link_rewrite,
            'description' => $product->description,
            'description_short' => $product->description_short,
            'ean_default_combination' => ($default_combination) ? $default_combination->ean13 : null,
            'id_product_attribute' => ($id_default_combination !== null) ? $id_default_combination : null,
            'id_image' => $id_image,
            'id_category_default' => $product->id_category_default,
            'category' => isset($category->name) ? $category->name : null,
            'condition' => isset($product->condition) ? $product->condition : 'new',
            'stock' => StockAvailable::getQuantityAvailableByProduct((int)$product->id, null, (int) $idShop),
            'allow_out_of_stock_orders' => $allow_out_of_stock_orders,
            'active' => $product->active,
            'source_status' => ((int) $product->active === 1) ? 'active' : 'inactive',
            'source_status_detail' => ((int) $product->active === 1) ? null : 'prestashop_inactive',
            'weight' => (float) $product->weight > 0 ? (float) $product->weight : null,
            'weight_unit' => (float) $product->weight > 0 ? Configuration::get('PS_WEIGHT_UNIT', null, null, null, 'kg') : null,
            // PS static API: Product::getFrontFeaturesStatic($id_lang, $id_product).
            // getFrontFeatures() is instance-only in PS 1.7.x and uses $this — calling it statically fatals.
            'features' => method_exists('Product', 'getFrontFeaturesStatic') ? Product::getFrontFeaturesStatic((int)$idLang, (int)$idProduct) : [],
        );

        if (empty($imageType)) {
            $imageType = $this->getImageTypes();
        }

        // Agregar valores adicionales
        $auxProduct['id_external_product'] = $idProduct;
        $auxProduct['_revi_id_shop'] = $idShop;
        $auxProduct['iso_code'] = $isoCode;
        $categoryPaths = ReviCategoryPathsModel::canReadSnapshot($idProduct, $idShop) ? ReviCategoryPathsModel::forProduct($idProduct, $idLang, $idShop) : null;
        $auxProduct['_revi_category_snapshot_complete'] = $categoryPaths !== null;
        if ($categoryPaths !== null) {
            $auxProduct['category_paths'] = $categoryPaths;
        }
        $auxProduct['url'] = $this->getProductUrl($idProduct, $idLang, $idShop);
        $auxProduct['image_url'] = $this->getProductImageUrl($idProduct, $idLang, $imageType, $idShop);

        // Contrato v2.1 (aditivo): identificadores nativos adicionales de PrestaShop.
        // Se copian directamente del objeto Product, igual que ean13/mpn/reference.
        // Vacios => no se incluye la clave (el receptor tolera la ausencia).
        $upc = isset($product->upc) ? trim((string) $product->upc) : '';
        if ($upc !== '') {
            $auxProduct['upc'] = $upc;
        }
        $isbn = isset($product->isbn) ? trim((string) $product->isbn) : '';
        if ($isbn !== '') {
            $auxProduct['isbn'] = $isbn;
        }

        // Contrato v2.1 (aditivo): galeria de imagenes. `image_url` (portada) queda intacto;
        // `images[]` la complementa (portada primero, URLs absolutas, max 3, dedupe).
        $galleryImages = $this->getProductGalleryUrls($product, $idLang, $imageType);
        $auxProduct['_revi_gallery_snapshot_complete'] = $galleryImages !== null;
        if ($galleryImages !== null) {
            $auxProduct['images'] = $galleryImages;
        }

        // Contrato v2.1 (aditivo): version de contrato hablada por el modulo (solo telemetria).
        $auxProduct['sync_contract'] = self::SYNC_CONTRACT_VERSION;

        // Ajustar EAN y MPN
        $auxProduct = $this->normalizeProductIdentifiers($auxProduct);

        // Obtener combinaciones
        $auxProduct = $this->getProductCombinationsData($auxProduct, $idLang, $isoCode, $imageType, $idShop);
        $catalogVariants = ReviCatalogVariantsModel::snapshot(
            $idProduct, $idLang, $idShop, isset($product->product_type) ? $product->product_type : '', $product->reference
        );
        $auxProduct['_revi_catalog_variants_retry'] = $catalogVariants === false;
        if (is_array($catalogVariants)) {
            $auxProduct['catalog_variants'] = $catalogVariants;
        }

            $context->shop = $previousShop;

            return $auxProduct;
        } catch (Exception $e) {
            $context->shop = $previousShop;
            throw $e;
        }
    }

    private function getDefaultProductAttributeForShop($idProduct, $idShop)
    {
        $idProductAttribute = (int) Db::getInstance()->getValue(
            'SELECT PAS.id_product_attribute
            FROM ' . _DB_PREFIX_ . 'product_attribute_shop PAS
            INNER JOIN ' . _DB_PREFIX_ . 'product_attribute PA ON (PA.id_product_attribute = PAS.id_product_attribute)
            WHERE PA.id_product = ' . (int) $idProduct . '
            AND PAS.id_shop = ' . (int) $idShop . '
            AND PAS.default_on = 1'
        );

        if ($idProductAttribute > 0) {
            return $idProductAttribute;
        }

        $product = new Product((int) $idProduct, false, null, (int) $idShop);
        return $product->getDefaultIdProductAttribute();
    }

    /**
     * Obtiene la URL del producto.
     */
    private function getProductUrl($id_product, $idLang, $idShop)
    {
        return Context::getContext()->link->getProductLink((int) $id_product, null, null, null, (int) $idLang, (int) $idShop);
    }

    /**
     * Normaliza los identificadores EAN y MPN del producto.
     */
    private function normalizeProductIdentifiers($auxProduct)
    {
        if (empty($auxProduct['ean']) && !empty($auxProduct['ean_default_combination'])) {
            $auxProduct['ean'] = $auxProduct['ean_default_combination'];
        }

        return $auxProduct;
    }

    /**
     * Obtiene las combinaciones del producto.
     */
    private function getProductCombinationsData($auxProduct, $idLang, $isoCode, $imageType, $idShop)
    {
        $combinations = $this->getProductAttributeIdsForShop($auxProduct['id_product'], $idShop);
        if (empty($combinations) || count($combinations) > 50) {
            return $auxProduct;
        }

        $product_combinations = [];

        foreach ($combinations as $combination) {
            $comb = new Combination($combination['id_product_attribute'], null, (int) $idShop);
            $image_url = $this->getCombinationImageUrl($auxProduct['id_product'], $comb->id, $idLang, $imageType);

            $combinationData = [
                'id_external_product_combination' => $comb->id,
                'sku' => !empty($comb->reference) ? $comb->reference : null,
                'ean' => !empty($comb->ean13) ? $comb->ean13 : null,
                'mpn' => !empty($comb->mpn) ? $comb->mpn : null,
                'image_url' => $image_url,
            ];

            if (empty($combinationData['ean'])) {
                unset($combinationData['ean']);
            }

            $product_combinations[] = $combinationData;
        }

        $auxProduct['combinations'] = $product_combinations;

        return $auxProduct;
    }

    private function getProductAttributeIdsForShop($idProduct, $idShop)
    {
        $sql = 'SELECT PA.id_product_attribute
            FROM ' . _DB_PREFIX_ . 'product_attribute PA
            INNER JOIN ' . _DB_PREFIX_ . 'product_attribute_shop PAS ON (PAS.id_product_attribute = PA.id_product_attribute)
            WHERE PA.id_product = ' . (int) $idProduct . '
            AND PAS.id_shop = ' . (int) $idShop;

        $rows = Db::getInstance()->executeS($sql);
        if (is_array($rows)) {
            return $rows;
        }

        return Product::getProductAttributesIds((int) $idProduct);
    }

    /**
     * Obtiene la imagen de la combinación del producto.
     */
    private function getCombinationImageUrl($id_product, $id_combination, $idLang, $imageType)
    {
        $product = new Product((int) $id_product, false, (int) $idLang, $this->getContextShopId());
        $allowed = $this->getShopImageIds($product, $idLang);
        $images = Image::getImages($idLang, $id_product, $id_combination);
        foreach (is_array($images) ? $images : array() as $image) {
            if (isset($allowed[(int) $image['id_image']])) {
                return $this->resolveProductImageUrl($product, $image['id_image']);
            }
        }
        return '';
    }

    private function getShopImageIds($product, $idLang)
    {
        $ids = array();
        $images = $this->getShopProductImages($product, $idLang);
        foreach (is_array($images) ? $images : array() as $image) {
            $ids[(int) $image['id_image']] = true;
        }
        return $ids;
    }

    private function getShopProductImages($product, $idLang)
    {
        $key = $this->getContextShopId() . ':' . (int) $product->id . ':' . (int) $idLang;
        if (!array_key_exists($key, $this->shopImageCache)) {
            $previousContext = null;
            $previousContextId = null;
            if (Shop::isFeatureActive()) {
                $previousContext = Shop::getContext();
                $previousContextId = $previousContext === Shop::CONTEXT_SHOP ? Shop::getContextShopID()
                    : ($previousContext === Shop::CONTEXT_GROUP ? Shop::getContextShopGroupID() : null);
                // Product::getImages uses Shop::addSqlAssociation's static context,
                // even when the Product and Context::shop already name a shop.
                Shop::setContext(Shop::CONTEXT_SHOP, $this->getContextShopId());
            }
            try {
                $images = $product->getImages((int) $idLang);
                // A failed core read must not become a confirmed empty gallery.
                $this->shopImageCache[$key] = is_array($images) ? $images : null;
            } catch (Exception $e) {
                $this->shopImageCache[$key] = null;
            }
            if ($previousContext !== null) {
                Shop::setContext($previousContext, $previousContextId);
            }
        }
        return $this->shopImageCache[$key];
    }

    /**
     * Obtiene la imagen predeterminada del producto.
     */
    private function getDefaultProductImage($id_product, $id_lang, $default_combination)
    {
        if ($default_combination && isset($default_combination->id_product_attribute)) {
            $images = Image::getImages($id_lang, $id_product, $default_combination->id_product_attribute);
            $product = new Product((int) $id_product, false, (int) $id_lang, $this->getContextShopId());
            $allowed = $this->getShopImageIds($product, $id_lang);
            foreach (is_array($images) ? $images : array() as $image) {
                if (isset($allowed[(int) $image['id_image']])) {
                    return $image['id_image'];
                }
            }
            return null;
        }

        $cover = Image::getCover($id_product);
        return isset($cover['id_image']) ? $cover['id_image'] : null;
    }

    /**
     * Filtra las descripciones del producto según la configuración.
     */
    private function filterProductDescriptions($auxProduct)
    {
        switch (Configuration::get('REVI_SYNC_PRODUCT_DESCRIPTION')) {
            case 1:
                unset($auxProduct['description']);
                break;
            case 2:
                unset($auxProduct['description_short']);
                break;
            case 3:
                // No hacer nada, se envían ambas descripciones
                break;
            default:
                unset($auxProduct['description'], $auxProduct['description_short']);
                break;
        }

        return $auxProduct;
    }


    /**
     * Obtiene la URL de la imagen del producto.
     */
    private function getProductImageUrl($productId, $languageId, $imageType, $idShop)
    {
        $product = new Product((int) $productId, false, (int) $languageId, (int) $idShop);
        $images = $this->getShopProductImages($product, $languageId);
        if (!is_array($images) || empty($images)) {
            return '';
        }
        $cover = Image::getCover((int) $productId);
        $selected = $images[0]['id_image'];
        foreach ($images as $image) {
            if (!empty($image['cover']) || (isset($cover['id_image']) && $image['id_image'] == $cover['id_image'])) {
                $selected = $image['id_image'];
                break;
            }
        }
        return $this->resolveProductImageUrl($product, $selected);
    }

    /**
     * Contrato v2.1: construye la galeria de imagenes del producto.
     * Portada primero, URLs absolutas (mismo helper de link que la portada actual),
     * recortada a PRODUCT_GALLERY_MAX_IMAGES y deduplicada por URL.
     *
     * @param Product $product Producto ya cargado (aporta id y link_rewrite)
     * @param int $idLang
     * @param array|null $imageType Tipo de imagen (misma estructura que getImageTypes())
     *
     * @return array|null Lista de URLs (vacia confirma borrado); null conserva ante fallo
     */
    private function getProductGalleryUrls($product, $idLang, $imageType)
    {
        try {
            if (!Validate::isLoadedObject($product) || empty($product->link_rewrite)) {
                return null;
            }

            $idProduct = (int) $product->id;
            // Instancia scope-de-tienda (misma via que getProductImageUrl/getAnyProductImage):
            // Image::getImages() estatico NO filtra por tienda, asi que en multitienda con
            // imagenes asociadas por tienda colaria imagenes ajenas. getImages() de instancia
            // aplica la asociacion image_shop del contexto (fijado a la tienda destino).
            $images = $this->getShopProductImages($product, $idLang);
            if (!is_array($images)) {
                return null;
            }
            if (empty($images)) {
                return array();
            }

            // Conjunto de imagenes validas para este idioma/tienda (evita colar una portada ajena).
            $validImageIds = array();
            foreach ($images as $image) {
                if (isset($image['id_image'])) {
                    $validImageIds[(int) $image['id_image']] = true;
                }
            }

            // Portada primero: se prefiere el flag `cover` scope-de-tienda de las propias filas;
            // fallback a Image::getCover() (tambien scope-de-tienda) si ninguna fila lo marca.
            $coverId = 0;
            foreach ($images as $image) {
                if (!empty($image['cover']) && isset($image['id_image'])) {
                    $coverId = (int) $image['id_image'];
                    break;
                }
            }
            if ($coverId <= 0) {
                $cover = Image::getCover($idProduct);
                if (is_array($cover) && isset($cover['id_image'])) {
                    $coverId = (int) $cover['id_image'];
                }
            }

            $orderedImageIds = array();
            if ($coverId > 0 && isset($validImageIds[$coverId])) {
                $orderedImageIds[] = $coverId;
            }
            foreach ($images as $image) {
                if (!isset($image['id_image'])) {
                    continue;
                }
                $imageId = (int) $image['id_image'];
                if ($imageId > 0 && $imageId !== $coverId) {
                    $orderedImageIds[] = $imageId;
                }
            }

            $urls = array();
            foreach ($orderedImageIds as $imageId) {
                if (count($urls) >= self::PRODUCT_GALLERY_MAX_IMAGES) {
                    break;
                }

                $url = $this->resolveProductImageUrl($product, $imageId);
                if ($url === '') {
                    // Preserve the whole prior gallery if an eligible image could not be read.
                    return null;
                }
                if ($url !== '' && !in_array($url, $urls, true)) {
                    $urls[] = $url;
                }
            }

            // Image rows existed: no resolvable URL is an incomplete read, not a deletion.
            return empty($urls) ? null : $urls;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Sincroniza ratings paginados desde la API.
     *
     * Contrato de retorno (ticket #8023): array con
     * - status: 'ok' | 'partial' (fallo transitorio o sub-tope alcanzado; se
     *   retoma en el siguiente run) | 'deferred' (limite/presupuesto).
     * - synced: productos actualizados.
     * Antes un fallo aqui devolvia false y tumbaba el run completo del cron.
     *
     * El paginado respeta un sub-tope (~30% del presupuesto restante) para no
     * monopolizar el run: los ratings son recuperables y menos urgentes que el
     * drenaje de pedidos.
     */
    public function syncProductRatings()
    {
        $numProducts = 0;
        $status = 'ok';

        try {
            $shopIds = $this->getSelectedShopIds();

            $ratingsRequestCap = null;
            $remainingBudget = ReviCurlModel::getRemainingBudget();
            if ($remainingBudget !== null) {
                $ratingsRequestCap = max(1, (int) floor($remainingBudget * 0.3));
            }
            $requestsAtStart = ReviCurlModel::getRequestsUsed();

            foreach ($shopIds as $idShop) {
                // Sentinela 0: la cuenta vigente no tiene ninguna tienda asignada.
                if ((int) $idShop <= 0) {
                    continue;
                }
                $curlModel = new ReviCurlModel((int) $idShop);
                $cursor = 0;
                $page = 0;
                $hasMore = true;

                while ($hasMore && $page < self::PRODUCTS_RATINGS_MAX_PAGES) {
                    if (ReviCurlModel::shouldPauseSync()) {
                        return array('status' => 'deferred', 'synced' => $numProducts);
                    }
                    if (
                        $ratingsRequestCap !== null
                        && (ReviCurlModel::getRequestsUsed() - $requestsAtStart) >= $ratingsRequestCap
                    ) {
                        ReviLogger::info('syncProductRatings paused: ratings budget share reached', array(
                            'cap' => $ratingsRequestCap,
                            'synced' => $numProducts,
                        ));

                        return array('status' => 'partial', 'synced' => $numProducts);
                    }

                    $page++;

                    $response = $curlModel->reviCURL('productsRatings', 'GET', [
                        'limit' => self::PRODUCTS_RATINGS_SYNC_LIMIT,
                        'cursor' => $cursor,
                    ]);

                    if (!$this->isSuccessfulApiResponse($response)) {
                        ReviLogger::error('syncProductRatings reviCURL response error', array('response' => json_encode($response)));

                        if (ReviCurlModel::classifyLastResponse($response) === ReviCurlModel::RESPONSE_RATE_LIMITED) {
                            return array('status' => 'deferred', 'synced' => $numProducts);
                        }

                        // Transitorio: se abandona solo el sync de ratings, el
                        // resto del run continua (fix del abort total).
                        return array('status' => 'partial', 'synced' => $numProducts);
                    }

                    $products = (isset($response->products) && is_array($response->products)) ? $response->products : [];

                    foreach ($products as $product) {

                        if (
                            empty($product->id_external_product)
                            || !property_exists($product, 'num_reviews')
                            || !property_exists($product, 'avg_rating')
                        ) {
                            continue;
                        }

                        if (!$this->checkReviProductExist((int) $product->id_external_product, (int) $idShop)) {
                            continue;
                        }

                        $this->addReviProduct([
                            'id_product' => $product->id_external_product,
                            'id_shop' => (int) $idShop,
                            'num_reviews' => $product->num_reviews,
                            'avg_rating' => $product->avg_rating,
                        ], null);
                        $numProducts++;
                    }

                    $pagination = isset($response->pagination) ? $response->pagination : null;
                    $hasMore = !empty($pagination->has_more);
                    $nextCursor = isset($pagination->next_cursor) ? (int) $pagination->next_cursor : 0;

                    if (!$hasMore || $nextCursor <= $cursor) {
                        break;
                    }

                    $cursor = $nextCursor;
                }
            }

            return array('status' => $status, 'synced' => $numProducts);
        } catch (Exception $e) {
            ReviLogger::error('syncProductRatings failed', array('error' => $e->getMessage()));

            return array('status' => 'partial', 'synced' => $numProducts);
        }
    }

    protected function createProductCurlModel($idShop)
    {
        return new ReviCurlModel((int) $idShop);
    }

    public function sendProducts($products)
    {
        $transactionStarted = false;
        try {
            if (empty($products)) {
                return false;
            }

            $productsByShop = [];
            foreach ($products as $product) {
                $idShop = isset($product['_revi_id_shop']) ? (int) $product['_revi_id_shop'] : $this->getContextShopId();
                if (!isset($productsByShop[$idShop])) {
                    $productsByShop[$idShop] = [];
                }
                $productsByShop[$idShop][] = $product;
            }

            $acknowledged = array();
            foreach ($productsByShop as $idShop => $shopProducts) {
                $productsForApi = [];
                $snapshotToken = isset($shopProducts[0]['_revi_catalog_snapshot_token'])
                    ? $shopProducts[0]['_revi_catalog_snapshot_token'] : null;
                foreach ($shopProducts as $product) {
                    $entryToken = isset($product['_revi_catalog_snapshot_token']) ? $product['_revi_catalog_snapshot_token'] : null;
                    if ($entryToken !== $snapshotToken) {
                        throw new Exception('Product batch combines different catalog snapshots');
                    }
                    $productForApi = $product;
                    $productForApi['id_external_shop'] = (int) $idShop;
                    unset($productForApi['_revi_id_shop'], $productForApi['_revi_category_revision'], $productForApi['_revi_category_snapshot_complete'], $productForApi['_revi_gallery_snapshot_complete'], $productForApi['_revi_catalog_variants_retry'], $productForApi['_revi_catalog_snapshot_token']);
                    $productsForApi[] = $productForApi;
                }

                $curlModel = $this->createProductCurlModel((int) $idShop);
                $request = array(
                    'products' => $this->encodeJsonPayload($productsForApi, 'products'),
                    'product_receipts' => '1',
                );
                if ($snapshotToken !== null) {
                    $request['catalog_snapshot_token'] = $snapshotToken;
                }
                $result = $curlModel->reviCURL('products', 'POST', $request);

                if (!$this->isSuccessfulApiResponse($result)) {
                    ReviLogger::error('sendBatchPendingProducts reviCURL result error', array('response' => json_encode($result)));
                    // Conservar el resultado real para que el caller pueda
                    // clasificar con el fallback de sniffing del body (un 200
                    // con error logico de rate limit no debe pasar por transitorio).
                    $this->lastSendProductsResult = $result;
                    if (ReviCurlModel::getPauseReason() === 'time_budget') {
                        break;
                    }
                    return false;
                }

                if (is_object($result) && property_exists($result, 'accepted_product_indices')) {
                    $confirmed = $this->productsConfirmedByReceipt($shopProducts, $result, $pending);
                    if ($confirmed === null) {
                        ReviLogger::warning('product_sync_invalid_receipt', array('id_shop' => (int) $idShop));
                        return false;
                    }
                    if (isset($result->partial_products) && is_array($result->partial_products)) {
                        $revisions = array();
                        foreach ($shopProducts as $product) {
                            $productId = (int) $product['id_external_product'];
                            if (!isset($pending[$productId], $product['_revi_category_revision'])) {
                                continue;
                            }
                            $revision = (string) $product['_revi_category_revision'];
                            if (!isset($revisions[$productId]) || ReviCategoryPathsModel::revisionBefore($revision, $revisions[$productId])) {
                                $revisions[$productId] = $revision;
                            }
                        }
                        foreach ($revisions as $productId => $revision) {
                            if (!ReviCategoryPathsModel::deferPending($productId, $idShop, $revision)) {
                                ReviLogger::warning('product_sync_receipt_retry_delay_failed', array('id_shop' => (int) $idShop));
                            }
                        }
                    }
                    $acknowledged = array_merge($acknowledged, $confirmed);
                    continue;
                }

                // El gateway devuelve un contador agregado sin errores por item:
                // si acepta menos productos distintos de los enviados, dejar
                // rastro para soporte (el desajuste es invisible de otro modo).
                // Solo se avisa por debajo del minimo, porque el payload lleva
                // una entrada por producto x idioma y el contador remoto puede
                // usar cualquiera de las dos granularidades. No se aborta: el
                // 201 ya confirmo el lote a efectos del contrato.
                if (isset($result->products_count) && is_numeric($result->products_count)) {
                    $distinctProducts = [];
                    foreach ($productsForApi as $productForApi) {
                        if (isset($productForApi['id_external_product'])) {
                            $distinctProducts[(int) $productForApi['id_external_product']] = true;
                        }
                    }
                    if ((int) $result->products_count < count($distinctProducts)) {
                        ReviLogger::warning('product_sync_partial_response', array(
                            'id_shop' => (int) $idShop,
                            'sent_distinct' => count($distinctProducts),
                            'accepted' => (int) $result->products_count,
                        ));
                    }
                }
                $acknowledged = array_merge($acknowledged, $shopProducts);
            }

            if ($acknowledged === array()) {
                return false;
            }
            $products = $acknowledged;
            if (!Db::getInstance()->execute('START TRANSACTION')) {
                throw new Exception('Local product sync transaction failed to start');
            }
            $transactionStarted = true;

            $capturedRevisions = array();
            $blockedCategoryKeys = array();
            foreach ($products as $product) {
                $revisionKey = (int) $product['id_external_product'] . '-' . (isset($product['_revi_id_shop']) ? (int) $product['_revi_id_shop'] : $this->getContextShopId());
                $revision = isset($product['_revi_category_revision']) ? (string) $product['_revi_category_revision'] : '0';
                if (isset($product['_revi_category_snapshot_complete']) && !$product['_revi_category_snapshot_complete']) {
                    $blockedCategoryKeys[$revisionKey] = true;
                }
                // The existing bounded product-snapshot retry also covers gallery reads.
                // A successful metadata ACK must not permanently consume a failed gallery.
                if (isset($product['_revi_gallery_snapshot_complete']) && !$product['_revi_gallery_snapshot_complete']) {
                    $blockedCategoryKeys[$revisionKey] = true;
                }
                if (!empty($product['_revi_catalog_variants_retry'])) {
                    $blockedCategoryKeys[$revisionKey] = true;
                }
                if (!isset($capturedRevisions[$revisionKey]) || ReviCategoryPathsModel::revisionBefore($revision, $capturedRevisions[$revisionKey])) {
                    $capturedRevisions[$revisionKey] = $revision;
                }
            }
            $syncedProducts = [];
            foreach ($products as $product) {
                $productId = (int) $product['id_external_product'];
                $idShop = isset($product['_revi_id_shop']) ? (int) $product['_revi_id_shop'] : $this->getContextShopId();
                $syncKey = $productId . '-' . $idShop;

                if (isset($syncedProducts[$syncKey])) {
                    continue;
                }

                ReviCategoryPathsModel::captureRevision($productId, $idShop);
                if (!ReviCategoryPathsModel::acknowledge($productId, $idShop, $capturedRevisions[$syncKey], date('Y-m-d H:i:s'), !isset($blockedCategoryKeys[$syncKey]))) {
                    throw new Exception('Local product sync mark failed for product ' . $productId);
                }

                $syncedProducts[$syncKey] = true;
            }

            if (!Db::getInstance()->execute('COMMIT')) {
                throw new Exception('Local product sync transaction failed to commit');
            }
            $transactionStarted = false;
            ReviCurlModel::confirmSyncProgress('products');

            return count($syncedProducts);
        } catch (Exception $e) {
            if ($transactionStarted) {
                Db::getInstance()->execute('ROLLBACK');
            }
            ReviLogger::error('sendProducts failed', array('error' => $e->getMessage()));
            return false;
        }
    }

    private function productsConfirmedByReceipt($products, $response, &$pending = null)
    {
        $indices = $response->accepted_product_indices;
        if (!is_array($indices) || !isset($response->products_count) || $response->products_count !== count($indices)) {
            return null;
        }

        $accepted = array();
        foreach ($indices as $index) {
            if (!is_int($index) || !isset($products[$index]) || isset($accepted[$index])) {
                return null;
            }
            $accepted[$index] = true;
        }

        $superseded = isset($response->superseded_product_indices) ? $response->superseded_product_indices : array();
        if (!is_array($superseded)) {
            return null;
        }
        $supersededProducts = array();
        $seen = array();
        foreach ($superseded as $index) {
            if (!is_int($index) || !isset($products[$index]) || isset($accepted[$index]) || isset($seen[$index])) {
                return null;
            }
            $seen[$index] = true;
            $supersededProducts[(string) $products[$index]['id_external_product']] = true;
        }

        // A catalog queue row represents the whole product in this shop, including all its languages.
        $unconfirmed = array();
        foreach ($products as $index => $product) {
            if (!isset($accepted[$index])) {
                $unconfirmed[(string) $product['id_external_product']] = true;
            }
        }
        $pending = array_diff_key($unconfirmed, $supersededProducts);

        return array_values(array_filter($products, function ($product) use ($unconfirmed) {
            return !isset($unconfirmed[(string) $product['id_external_product']]);
        }));
    }

    /**
     * Drena un lote de productos pendientes.
     *
     * Contrato de retorno (ticket #8023): array con
     * - status: 'ok' | 'partial' (fallo transitorio, cola conservada) |
     *   'deferred' (presupuesto o limite de la API).
     * - sent: productos distintos confirmados.
     * - pause_reason: 'budget' | 'remaining_low' | 'rate_limited' | null.
     */
    public function sendBatchPendingProducts($languages, $limit)
    {
        $summary = array('status' => 'ok', 'sent' => 0, 'pause_reason' => null);

        try {
            if (ReviCurlModel::shouldPauseSync()) {
                $summary['status'] = 'deferred';
                $summary['pause_reason'] = ReviCurlModel::getPauseReason();

                return $summary;
            }

            $numProductsLeft = (int) $this->getNumProductsLeft();

            if (!$numProductsLeft) {
                return $summary;
            }

            $clock = ReviCurlModel::getWorkBudget();
            if ($clock !== null) {
                $limit = $clock->batchSize('product_item', $limit, 0);
            }
            $products = $this->getProductsToSend($limit);
            $products = $this->parseProductsWithLanguages($products, $languages);
            if ($products === array()) {
                return $summary;
            }
            $sentProducts = $products === false ? false : $this->sendProducts($products);

            if (ReviCurlModel::getPauseReason() === 'time_budget') {
                $summary['sent'] = (int) $sentProducts;
                $summary['status'] = 'deferred';
                $summary['pause_reason'] = 'time_budget';

                return $summary;
            }

            if ($sentProducts === false) {
                if (ReviCurlModel::classifyLastResponse($this->lastSendProductsResult) === ReviCurlModel::RESPONSE_RATE_LIMITED) {
                    $summary['status'] = 'deferred';
                    $summary['pause_reason'] = 'rate_limited';

                    return $summary;
                }

                // Error de cuenta (plataforma desactivada, key, identidad):
                // aplazar el run entero, reintentar por lotes solo quema cupo.
                $lastBody = is_object($this->lastSendProductsResult)
                    ? $this->lastSendProductsResult
                    : ReviCurlModel::getLastDecodedBody();
                if (ReviCurlModel::isAccountLevelApiError($lastBody)) {
                    $summary['status'] = 'deferred';
                    $summary['pause_reason'] = 'account_error';

                    return $summary;
                }

                // Transitorio (5xx/timeout) o rechazo del lote: nada marcado,
                // la cola se conserva y el controlador decide si sigue el run.
                $summary['status'] = 'partial';
                ReviLogger::warning('Product batch failed, queue preserved', array('pending' => $numProductsLeft));

                return $summary;
            }

            $summary['sent'] = (int) $sentProducts;

            return $summary;
        } catch (Exception $e) {
            ReviLogger::error('sendBatchPendingProducts failed', array('error' => $e->getMessage()));
            throw $e;
        }
    }

    /**
     * Contrato v2.1: encola el borrado de un producto para propagarlo en el siguiente
     * ciclo de sync (nunca HTTP sincrono desde la accion del admin). Se registra una fila
     * por cada tienda sindicada; el drenaje envia `source_status = deleted` por el canal
     * ligero `productsStatus`.
     *
     * @param int $idProduct
     * @param array|null $shopIds Tiendas destino; por defecto las seleccionadas para sync
     *
     * @return bool
     */
    public function enqueueProductDeletion($idProduct, $shopIds = null)
    {
        $idProduct = (int) $idProduct;
        if ($idProduct <= 0) {
            return false;
        }

        try {
            if (!$this->reviDatabaseModel->ensureDeletedProductsTable()) {
                ReviLogger::warning('enqueueProductDeletion skipped: delete queue table unavailable', array(
                    'product_id' => $idProduct,
                ));
                return false;
            }

            $targetShopIds = $this->normalizeDeletionShopIds($shopIds);
            if (empty($targetShopIds)) {
                return false;
            }

            $now = date('Y-m-d H:i:s');
            $values = array();
            foreach ($targetShopIds as $idShop) {
                $values[] = '(' . $idProduct . ', ' . (int) $idShop . ", '" . pSQL($now) . "')";
            }

            $sql = 'INSERT INTO `' . _DB_PREFIX_ . 'revi_deleted_products` (`id_product`, `id_shop`, `date_added`)
                VALUES ' . implode(', ', $values) . '
                ON DUPLICATE KEY UPDATE `date_added` = VALUES(`date_added`)';

            return (bool) Db::getInstance()->execute($sql);
        } catch (Exception $e) {
            ReviLogger::error('Error enqueueProductDeletion', array(
                'product_id' => $idProduct,
                'error' => $e->getMessage(),
            ));
            return false;
        }
    }

    private function normalizeDeletionShopIds($shopIds)
    {
        if ($shopIds === null || $shopIds === '') {
            return $this->getDeletionFallbackShopIds();
        }

        if (!is_array($shopIds)) {
            $shopIds = array($shopIds);
        }

        $ids = array();
        foreach ($shopIds as $shopId) {
            $shopId = (int) $shopId;
            if ($shopId > 0) {
                $ids[] = $shopId;
            }
        }

        return !empty($ids) ? array_values(array_unique($ids)) : $this->getDeletionFallbackShopIds();
    }

    /**
     * Un borrado sin tienda explicita se encola para todas las tiendas sincronizadas.
     * Con cuentas Revi propias eso incluye las de TODAS las cuentas, no solo la vigente:
     * el hook se dispara desde el back-office con cualquier selector y cada cuenta
     * drena despues su propia tienda con su API key.
     */
    private function getDeletionFallbackShopIds()
    {
        if (!ReviGeneralModel::hasOwnAccountShops()) {
            return $this->getSelectedShopIds();
        }

        // Closure con $this: PHP 5.4+, el minimo soportado por el modulo.
        $self = $this;
        $shopIds = ReviGeneralModel::runInAccountScopeForShop(0, function () use ($self) {
            return $self->getSelectedShopIdsForCurrentAccount();
        });

        $shopIds = array_merge($shopIds, ReviGeneralModel::getOwnAccountShopIds());
        $ids = array();
        foreach ($shopIds as $shopId) {
            $shopId = (int) $shopId;
            if ($shopId > 0 && !in_array($shopId, $ids, true)) {
                $ids[] = $shopId;
            }
        }

        return $ids;
    }

    /**
     * Contrato v2.1: drena la cola de borrados encolados y los propaga al receptor via el
     * canal ligero `productsStatus` (`source_status = deleted`). Best-effort: nunca lanza,
     * de modo que un fallo aqui jamas rompe el ciclo de sync principal; los borrados no
     * confirmados permanecen en cola para el siguiente ciclo.
     *
     * @param int $limitPerShop
     *
     * @return int Numero de borrados confirmados por el receptor
     */
    public function sendQueuedProductDeletions($limitPerShop = self::DELETED_PRODUCTS_DRAIN_LIMIT)
    {
        try {
            if (!$this->reviDatabaseModel->deletedProductsTableExists()) {
                return 0;
            }

            $limitPerShop = (int) $limitPerShop > 0 ? (int) $limitPerShop : self::DELETED_PRODUCTS_DRAIN_LIMIT;

            $totalSent = 0;
            foreach ($this->getSelectedShopIds() as $idShop) {
                if (ReviCurlModel::shouldPauseSync()) {
                    break;
                }
                // Sentinela 0: la cuenta vigente no tiene ninguna tienda asignada.
                if ((int) $idShop <= 0) {
                    continue;
                }
                $totalSent += $this->drainProductDeletionsForShop((int) $idShop, $limitPerShop);
            }

            return $totalSent;
        } catch (Exception $e) {
            ReviLogger::error('Error sendQueuedProductDeletions', array('error' => $e->getMessage()));
            return 0;
        }
    }

    private function drainProductDeletionsForShop($idShop, $limit)
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_product`, `date_added`
            FROM `' . _DB_PREFIX_ . 'revi_deleted_products`
            WHERE `id_shop` = ' . (int) $idShop . '
            ORDER BY `date_added` ASC
            LIMIT ' . (int) $limit
        );

        if (!is_array($rows) || empty($rows)) {
            return 0;
        }

        $productIds = array();
        $statusPayload = array();
        foreach ($rows as $row) {
            $idProduct = (int) $row['id_product'];
            if ($idProduct <= 0) {
                continue;
            }

            $deletedAt = !empty($row['date_added']) ? (string) $row['date_added'] : date('Y-m-d H:i:s');
            $productIds[] = $idProduct;
            $statusPayload[] = array(
                'id_external_product' => $idProduct,
                'source_status' => 'deleted',
                'source_status_detail' => 'prestashop_deleted',
                'source_deleted_at' => $deletedAt,
                'source_updated_at' => $deletedAt,
            );
        }

        if (empty($statusPayload)) {
            return 0;
        }

        $curlModel = new ReviCurlModel((int) $idShop);
        $result = $curlModel->reviCURL('productsStatus', 'POST', array(
            'products' => $this->encodeJsonPayload($statusPayload, 'productsStatus'),
        ));

        if (!$this->isSuccessfulApiResponse($result)) {
            ReviLogger::error('sendQueuedProductDeletions reviCURL result error', array('response' => json_encode($result)));
            return 0;
        }

        $this->removeQueuedProductDeletions((int) $idShop, $productIds);

        return count($productIds);
    }

    private function removeQueuedProductDeletions($idShop, array $productIds)
    {
        $ids = array();
        foreach ($productIds as $idProduct) {
            $idProduct = (int) $idProduct;
            if ($idProduct > 0) {
                $ids[] = $idProduct;
            }
        }

        if (empty($ids)) {
            return;
        }

        Db::getInstance()->execute(
            'DELETE FROM `' . _DB_PREFIX_ . 'revi_deleted_products`
            WHERE `id_shop` = ' . (int) $idShop . '
            AND `id_product` IN (' . implode(',', $ids) . ')'
        );
    }

    private function isSuccessfulApiResponse($result)
    {
        return is_object($result)
            && isset($result->success)
            && ($result->success === true || $result->success === 1 || $result->success === '1' || $result->success === 'true');
    }

    private function encodeJsonPayload($data, $label)
    {
        $json = json_encode($data);
        if ($json === false) {
            throw new Exception('JSON encode failed for ' . $label . ': ' . $this->getJsonLastErrorMessage());
        }

        return $json;
    }

    private function getJsonLastErrorMessage()
    {
        if (function_exists('json_last_error_msg')) {
            return json_last_error_msg();
        }

        return 'error code ' . json_last_error();
    }
}
