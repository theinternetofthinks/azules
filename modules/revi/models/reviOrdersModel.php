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

if (!class_exists('ReviLogger') && defined('_PS_MODULE_DIR_')) {
    include_once _PS_MODULE_DIR_ . 'revi/classes/ReviLogger.php';
}
if (!class_exists('ReviWhatsAppConsent')) {
    require_once dirname(__FILE__) . '/../classes/ReviWhatsAppConsent.php';
}
if (!class_exists('ReviDatabaseModel')) {
    require_once __DIR__ . '/reviDatabaseModel.php';
}

class ReviOrdersModel
{
    // Resultado tipado de sendOrderProducts() (ticket #8023). Sustituye al bool
    // que colapsaba un 429 transitorio y un 422 permanente en el mismo `false`.
    const ORDER_PRODUCTS_OK = 'ok';
    const ORDER_PRODUCTS_DEFERRED = 'deferred';
    const ORDER_PRODUCTS_FAILED_TRANSIENT = 'failed_transient';
    const ORDER_PRODUCTS_FAILED_PERMANENT = 'failed_permanent';

    // Pedido en cuarentena tras agotar REVI_ORDER_MAX_ATTEMPTS rechazos
    // deterministas de la API. Vuelve solo si el pedido cambia (date_upd).
    const ORDER_STATUS_QUARANTINED = -2;

    // Snapshots pendientes redundantes retirados por llamada a
    // reconcileOrderSourceStates(): solo SQL local, sin peticiones.
    const REDUNDANT_SOURCE_EVENTS_PER_RUN = 2000;

    // Estados de entrega del outbox que cuentan como «este estado ya consta»
    // para no repetir un snapshot del mismo estado (support #8023). Los
    // superseded nunca cuentan: su sustituto rebased si.
    private static $sourceStatesRecorded = array('pending', 'sent', 'quarantined', 'ignored');
    // Tras confirmar el pedido en Revi solo vale lo que llegara a Revi: un
    // evento ignored (order_not_found) se envio antes de que el pedido existiera.
    private static $sourceStatesDeliveredOrQueued = array('pending', 'sent');

    private $checkoutQueueAvailable;
    // Per sync controller instance and shop, never carried to the next HTTP request.
    private $sourceBatchLimits = array();
    private $sourceEventSeconds = array();

    public $reviCurlModel;
    public $reviProductsModel;
    private $lastOrderSourceDiagnostics = array(
        'sample_queued' => 0,
        'sample_total' => 0,
        // La muestra ya no puede crecer en este ciclo: alcanzo el objetivo o no
        // quedan pedidos candidatos (tiendas con menos de 25 pedidos).
        'sample_exhausted' => false,
        'events_sent' => 0,
        'events_blocked' => 0,
        // Eventos pending que el drenaje podria enviar ya (sin backoff vigente).
        'events_retryable' => 0,
    );

    public function __construct()
    {
        $this->reviCurlModel = new ReviCurlModel();
        $this->reviProductsModel = new ReviProductsModel();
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

    private function getOrderShopId($idOrder)
    {
        $idShop = (int) Db::getInstance()->getValue(
            'SELECT id_shop FROM ' . _DB_PREFIX_ . 'orders WHERE id_order = ' . (int) $idOrder
        );

        return $idShop > 0 ? $idShop : $this->getContextShopId();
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

    /**
     * $sentSignature / $sentState: huella de los datos y estado que Revi acaba
     * de recibir (support #8023). Null conserva la huella anterior: un envio
     * parcial (ordersStatus) nunca certifica datos que no ha mandado.
     */
    public function addReviOrder($idOrder, $status = 1, $idShop = null, $sentSignature = null, $sentState = null)
    {
        $idShop = $idShop === null ? $this->getOrderShopId($idOrder) : (int) $idShop;
        $dateSent = date('Y-m-d H:i:s');
        return $this->upsertReviOrder($idOrder, $dateSent, $status, $idShop, $sentSignature, $sentState);
    }

    public function upsertReviOrder($idOrder, $dateSent = null, $status = 1, $idShop = null, $sentSignature = null, $sentState = null)
    {
        if (empty($dateSent)) {
            $dateSent = date('Y-m-d H:i:s');
        }
        $idShop = $idShop === null ? $this->getOrderShopId($idOrder) : (int) $idShop;
        $signatureSql = $sentSignature !== null && $sentSignature !== '' ? "'" . pSQL($sentSignature) . "'" : 'NULL';
        $stateSql = $sentState !== null && $sentState !== '' ? (string) (int) $sentState : 'NULL';

        // Un envio confirmado (status 1) limpia el diagnostico de fallos: el
        // pedido ya no arrastra intentos previos.
        $sql = 'INSERT INTO `' . _DB_PREFIX_ . 'revi_orders` (id_order, id_shop, date_sent, status, sent_signature, sent_state)
            VALUES (' . (int) $idOrder . ', ' . (int) $idShop . ", '" . pSQL($dateSent) . "', " . (int) $status . ', ' . $signatureSql . ', ' . $stateSql . ')
            ON DUPLICATE KEY UPDATE
                date_sent = VALUES(date_sent),
                status = VALUES(status),
                fail_count = IF(VALUES(status) = 1, 0, fail_count),
                last_error = IF(VALUES(status) = 1, NULL, last_error),
                last_fail_at = IF(VALUES(status) = 1, NULL, last_fail_at),
                sent_signature = IFNULL(VALUES(sent_signature), sent_signature),
                sent_state = IFNULL(VALUES(sent_state), sent_state)';

        return Db::getInstance()->execute($sql);
    }

    public function insertReviOrder($idOrder, $dateSent = null, $status = 1, $idShop = null)
    {
        if (empty($dateSent)) {
            $dateSent = date('Y-m-d H:i:s');
        }
        $idShop = $idShop === null ? $this->getOrderShopId($idOrder) : (int) $idShop;

        $sql = "INSERT INTO " . _DB_PREFIX_ . "revi_orders (id_order, id_shop, date_sent, status) VALUES (" . (int)$idOrder . ", " . (int) $idShop . ", '" . pSQL($dateSent) . "', " . (int)$status . ")";
        return Db::getInstance()->Execute($sql);
    }

    public function updateReviOrders($idOrder, $dateSent = null, $status = 1, $idShop = null)
    {
        if (empty($dateSent)) {
            $dateSent = date('Y-m-d H:i:s');
        }
        $idShop = $idShop === null ? $this->getOrderShopId($idOrder) : (int) $idShop;
        $sql = "UPDATE " . _DB_PREFIX_ . "revi_orders SET date_sent = '" . pSQL($dateSent) . "', status = " . (int)$status . " WHERE id_order = " . (int)$idOrder . " AND id_shop = " . (int) $idShop;
        return Db::getInstance()->Execute($sql);
    }

    public function checkReviOrderExist($idOrder, $idShop = null)
    {
        $idShop = $idShop === null ? $this->getOrderShopId($idOrder) : (int) $idShop;
        $sql = "SELECT id_order FROM " . _DB_PREFIX_ . "revi_orders WHERE id_order = " . (int)$idOrder . " AND id_shop = " . (int) $idShop;
        $result = Db::getInstance()->ExecuteS($sql);
        if (count($result)) {
            return $result[0]['id_order'];
        } else {
            return 0;
        }
    }

    /*
    * Devuelve Order
    */
    public function getOrder($idOrder)
    {
        $selected_shops = $this->getSelectedShopIds();

        $sql = 'SELECT O.id_order, O.id_shop, O.current_state as source_status, O.date_upd as source_updated_at, O.date_add as date_order, O.id_lang, L.iso_code as lang, L.language_code as lang_code, C.email, C.firstname as customer_firstname, C.lastname as customer_lastname, CUR.iso_code as currency, O.total_shipping_tax_incl as shipping_cost, O.total_discounts_tax_incl as total_discount, O.total_paid_tax_incl as total_paid, O.total_products, O.total_paid_tax_excl as total_paid_without_taxes, CO.iso_code as iso_country, ' . $this->getOrderDataSignatureSql() . ' as revi_data_signature
        FROM ' . _DB_PREFIX_ . 'orders O 
        LEFT JOIN ' . _DB_PREFIX_ . 'customer C ON O.id_customer = C.id_customer
        LEFT JOIN ' . _DB_PREFIX_ . 'lang L ON L.id_lang = O.id_lang
        LEFT JOIN ' . _DB_PREFIX_ . 'currency CUR ON CUR.id_currency = O.id_currency
        LEFT JOIN ' . _DB_PREFIX_ . 'address A ON (O.id_address_delivery = A.id_address AND A.id_customer = C.id_customer)
        LEFT JOIN ' . _DB_PREFIX_ . 'country CO ON CO.id_country = A.id_country
        WHERE O.id_order = ' . (int)$idOrder;

        if (!empty($selected_shops) && is_array($selected_shops)) {
            $sql .= ' AND O.id_shop IN (' . implode(',', array_map('intval', $selected_shops)) . ')';
        }

        $orders = Db::getInstance()->executeS($sql, true, false);

        if (empty($orders) || !isset($orders[0])) {
            return null;
        }

        return $orders[0];
    }

    /**
     * Huella SQL de los datos del pedido que Revi recibe en `orders` y
     * `orderProducts` (support #8023), sin el estado ni date_upd: el estado
     * se compara aparte con sent_state porque el hook lo comunica por
     * ordersStatus sin reenviar el pedido. Necesita los alias O, C, L, CUR y
     * CO de las consultas de pedidos. Las lineas se agregan con
     * COUNT + SUM(CRC32): no depende del orden ni de group_concat_max_len.
     * Los textos pasan por CONVERT para que tablas con collations distintas
     * (tiendas antiguas actualizadas) no den «Illegal mix of collations».
     */
    private function getOrderDataSignatureSql()
    {
        return "SHA1(CONCAT_WS('|',
            CONVERT(IFNULL(C.email, '') USING utf8), CONVERT(IFNULL(C.firstname, '') USING utf8),
            CONVERT(IFNULL(C.lastname, '') USING utf8), CONVERT(IFNULL(L.iso_code, '') USING utf8),
            CONVERT(IFNULL(L.language_code, '') USING utf8), CONVERT(IFNULL(CUR.iso_code, '') USING utf8),
            CONVERT(IFNULL(CO.iso_code, '') USING utf8),
            IFNULL(O.date_add, ''), IFNULL(O.total_shipping_tax_incl, ''), IFNULL(O.total_discounts_tax_incl, ''),
            IFNULL(O.total_paid_tax_incl, ''), IFNULL(O.total_products, ''), IFNULL(O.total_paid_tax_excl, ''),
            IFNULL((
                SELECT CONCAT(COUNT(*), ':', IFNULL(SUM(CRC32(CONCAT_WS('|',
                    OD.product_id, OD.product_attribute_id, OD.product_quantity, OD.unit_price_tax_incl,
                    OD.total_price_tax_incl, OD.total_price_tax_excl, OD.tax_rate
                ))), 0))
                FROM `" . _DB_PREFIX_ . "order_detail` OD
                WHERE OD.id_order = O.id_order
            ), '')
        ))";
    }

    /**
     * Pedido pendiente: no enviado nunca, o con date_upd posterior al ultimo
     * envio Y algun cambio que Revi use (support #8023). Los modulos de
     * transporte (MRW, SendCloud) o de precios tocan ps_orders.date_upd sin
     * cambiar nada de eso y antes cada toque reenviaba el pedido entero.
     * Sin huella (envios anteriores a 8.3.9, filas creadas por el hook, fallo
     * o cuarentena) se conserva el criterio anterior: basta con date_upd.
     */
    private function getPendingOrderPredicateSql()
    {
        $predicate = '(RO.id_order IS NULL OR (RO.date_sent < O.date_upd AND (
            RO.status NOT IN (1, -1)
            OR RO.sent_signature IS NULL
            OR RO.sent_state IS NULL
            OR RO.sent_state <> O.current_state
            OR RO.sent_signature <> ' . $this->getOrderDataSignatureSql() . '
        )))';
        if ($this->checkoutQueueExists()) {
            $predicate .= ' AND NOT EXISTS (SELECT 1 FROM `' . _DB_PREFIX_ . 'revi_checkout_queue` Q
                WHERE Q.id_order = O.id_order AND Q.id_shop = O.id_shop
                  AND (Q.needs_order = 1 OR (RO.status = 1 AND RO.sent_signature IS NOT NULL))
                  AND ' . $this->checkoutQueueScopeSql() . ')';
        }
        return $predicate;
    }

    /*
    * Devuelve orders que no estén en revi_orders o que se hayan actualizado
    */
    public function getPendingOrders($limit = 100)
    {
        $selected_shops = $this->getSelectedShopIds();

        // revi_sync_status permite detectar pedidos en cuarentena (-2) que vuelven
        // a la cola porque el merchant los actualizo (date_upd > date_sent): en ese
        // caso el lote resetea su fail_count antes de reintentar.
        $sql = 'SELECT O.id_order, O.id_shop, O.current_state as source_status, O.date_upd as source_updated_at, O.date_add as date_order, O.id_lang, L.iso_code as lang, L.language_code as lang_code, C.email, C.firstname as customer_firstname, C.lastname as customer_lastname, CUR.iso_code as currency, O.total_shipping_tax_incl as shipping_cost, O.total_discounts_tax_incl as total_discount, O.total_paid_tax_incl as total_paid, O.total_products, O.total_paid_tax_excl as total_paid_without_taxes, CO.iso_code as iso_country, RO.status as revi_sync_status, RO.fail_count as revi_fail_count
        FROM ' . _DB_PREFIX_ . 'orders O
        LEFT JOIN ' . _DB_PREFIX_ . 'customer C ON O.id_customer = C.id_customer
        LEFT JOIN ' . _DB_PREFIX_ . 'lang L ON L.id_lang = O.id_lang
        LEFT JOIN ' . _DB_PREFIX_ . 'currency CUR ON CUR.id_currency = O.id_currency
        LEFT JOIN ' . _DB_PREFIX_ . 'address A ON (O.id_address_delivery = A.id_address AND A.id_customer = C.id_customer)
        LEFT JOIN ' . _DB_PREFIX_ . 'country CO ON CO.id_country = A.id_country
        LEFT JOIN ' . _DB_PREFIX_ . 'revi_orders RO ON (O.id_order = RO.id_order AND O.id_shop = RO.id_shop)
        WHERE O.date_add > NOW() - INTERVAL 365 DAY
        AND ' . $this->getPendingOrderPredicateSql() . ' ';

        if (!empty($selected_shops) && is_array($selected_shops)) {
            $sql .= 'AND O.id_shop IN (' . implode(',', array_map('intval', $selected_shops)) . ') ';
        }

        $sql .= 'GROUP BY O.id_order ORDER BY O.date_add DESC
        LIMIT ' . (int)$limit;

        return $this->attachOrderDataSignatures(Db::getInstance()->ExecuteS($sql));
    }

    /**
     * Huella de los pedidos ya elegidos (como mucho $limit): en el SELECT del
     * lote MySQL la calcularia para todas las filas antes del LIMIT.
     */
    private function attachOrderDataSignatures($orders)
    {
        if (empty($orders) || !is_array($orders)) {
            return $orders;
        }
        $ids = array();
        foreach ($orders as $order) {
            $ids[] = (int) $order['id_order'];
        }
        $rows = Db::getInstance()->executeS(
            'SELECT O.id_order, ' . $this->getOrderDataSignatureSql() . ' as revi_data_signature
            FROM ' . _DB_PREFIX_ . 'orders O
            LEFT JOIN ' . _DB_PREFIX_ . 'customer C ON O.id_customer = C.id_customer
            LEFT JOIN ' . _DB_PREFIX_ . 'lang L ON L.id_lang = O.id_lang
            LEFT JOIN ' . _DB_PREFIX_ . 'currency CUR ON CUR.id_currency = O.id_currency
            LEFT JOIN ' . _DB_PREFIX_ . 'address A ON (O.id_address_delivery = A.id_address AND A.id_customer = C.id_customer)
            LEFT JOIN ' . _DB_PREFIX_ . 'country CO ON CO.id_country = A.id_country
            WHERE O.id_order IN (' . implode(',', $ids) . ')'
        );
        $signatures = array();
        foreach ((array) $rows as $row) {
            $signatures[(int) $row['id_order']] = $row['revi_data_signature'];
        }
        foreach ($orders as &$order) {
            $order['revi_data_signature'] = isset($signatures[(int) $order['id_order']]) ? $signatures[(int) $order['id_order']] : null;
        }
        unset($order);

        return $orders;
    }

    /**
     * Registra un rechazo determinista de la API (4xx) para un pedido sin sacarlo
     * de la cola: no toca date_sent, asi el pedido sigue pendiente hasta agotar
     * REVI_ORDER_MAX_ATTEMPTS. Al agotarlos pasa a cuarentena (status -2,
     * date_sent = NOW()) y deja de reintentar hasta que el pedido cambie.
     *
     * @return bool true si el pedido ha quedado en cuarentena
     */
    public function registerOrderPermanentFailure($idOrder, $idShop, $errorMessage)
    {
        $idShop = $idShop === null ? $this->getOrderShopId($idOrder) : (int) $idShop;
        $maxAttempts = (int) Configuration::get('REVI_ORDER_MAX_ATTEMPTS');
        if ($maxAttempts <= 0) {
            $maxAttempts = 3;
        }

        $errorMessage = Tools::substr(trim((string) $errorMessage), 0, 255);

        // Fechas SIEMPRE con date() de PHP, nunca NOW() de SQL: el resto del
        // ledger (addReviOrder, ps_orders.date_upd de PrestaShop) usa la zona
        // horaria de PHP y mezclarlas rompe la comparacion date_sent/date_upd
        // de la que depende la salida de la cola.
        $now = date('Y-m-d H:i:s');

        // Epoch (nunca 0000-00-00: MySQL estricto lo rechaza) para filas nuevas:
        // date_sent < date_upd garantiza que el pedido sigue en la cola.
        $sql = 'INSERT INTO `' . _DB_PREFIX_ . 'revi_orders` (id_order, id_shop, date_sent, status, fail_count, last_error, last_fail_at)
            VALUES (' . (int) $idOrder . ', ' . (int) $idShop . ", '1970-01-01 00:00:01', 0, 1, '" . pSQL($errorMessage) . "', '" . pSQL($now) . "')
            ON DUPLICATE KEY UPDATE
                fail_count = fail_count + 1,
                last_error = VALUES(last_error),
                last_fail_at = VALUES(last_fail_at)";

        if (!Db::getInstance()->execute($sql)) {
            return false;
        }

        $failCount = (int) Db::getInstance()->getValue(
            'SELECT fail_count FROM `' . _DB_PREFIX_ . 'revi_orders`
            WHERE id_order = ' . (int) $idOrder . ' AND id_shop = ' . (int) $idShop,
            false
        );

        if ($failCount < $maxAttempts) {
            return false;
        }

        Db::getInstance()->execute(
            'UPDATE `' . _DB_PREFIX_ . 'revi_orders`
            SET status = ' . (int) self::ORDER_STATUS_QUARANTINED . ", date_sent = '" . pSQL($now) . "'
            WHERE id_order = " . (int) $idOrder . ' AND id_shop = ' . (int) $idShop
        );

        ReviLogger::warning('Order quarantined after repeated permanent failures', array(
            'id_order' => (int) $idOrder,
            'id_shop' => (int) $idShop,
            'fail_count' => $failCount,
            'last_error' => $errorMessage,
        ));

        return true;
    }

    /**
     * Un pedido en cuarentena que vuelve a la cola (el merchant lo actualizo)
     * recupera su derecho a REVI_ORDER_MAX_ATTEMPTS intentos. No toca date_sent
     * para que siga siendo elegible en este mismo lote.
     */
    public function resetOrderFailureState($idOrder, $idShop)
    {
        $idShop = $idShop === null ? $this->getOrderShopId($idOrder) : (int) $idShop;

        return Db::getInstance()->execute(
            'UPDATE `' . _DB_PREFIX_ . 'revi_orders`
            SET status = 0, fail_count = 0, last_error = NULL, last_fail_at = NULL
            WHERE id_order = ' . (int) $idOrder . ' AND id_shop = ' . (int) $idShop
        );
    }

    public function getNumPendingOrdersLeft()
    {
        $selected_shops = $this->getSelectedShopIds();

        $sql = 'SELECT COUNT(*) as num_orders
        FROM ' . _DB_PREFIX_ . 'orders O 
        LEFT JOIN ' . _DB_PREFIX_ . 'customer C ON O.id_customer = C.id_customer
        LEFT JOIN ' . _DB_PREFIX_ . 'lang L ON L.id_lang = O.id_lang
        LEFT JOIN ' . _DB_PREFIX_ . 'currency CUR ON CUR.id_currency = O.id_currency
        LEFT JOIN ' . _DB_PREFIX_ . 'address A ON (O.id_address_delivery = A.id_address AND A.id_customer = C.id_customer)
        LEFT JOIN ' . _DB_PREFIX_ . 'country CO ON CO.id_country = A.id_country
        LEFT JOIN ' . _DB_PREFIX_ . 'revi_orders RO ON (O.id_order = RO.id_order AND O.id_shop = RO.id_shop)
        WHERE O.date_add > NOW() - INTERVAL 365 DAY 
        AND ' . $this->getPendingOrderPredicateSql() . ' ';

        if (!empty($selected_shops) && is_array($selected_shops)) {
            $sql .= 'AND O.id_shop IN (' . implode(',', array_map('intval', $selected_shops)) . ') ';
        }

        $db = Db::getInstance();
        $result = $db->getRow($sql, false);
        $checkoutPending = $this->checkoutQueueExists() ? (int) $db->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'revi_checkout_queue` Q WHERE ' . $this->checkoutQueueScopeSql(),
            false
        ) : 0;
        return (int) $result['num_orders'] + $checkoutPending;
    }

    // ORDER PRODUCTS
    public function getOrderProducts($idOrder)
    {
        $sql = 'SELECT O.product_id as id_product, O.product_quantity as quantity, O.unit_price_tax_incl as price_unit, O.total_price_tax_incl as total_price, O.total_price_tax_excl as total_paid_without_taxes, O.tax_rate as vat, P.cache_is_pack as is_pack, PA.id_product_attribute as id_external_product_combination
            FROM ' . _DB_PREFIX_ . 'order_detail O 
            LEFT JOIN ' . _DB_PREFIX_ . 'product P ON P.id_product = O.product_id
            LEFT JOIN ' . _DB_PREFIX_ . "product_attribute PA ON PA.id_product_attribute = O.product_attribute_id
            WHERE O.id_order = '" . (int) $idOrder . "'";

        $products = Db::getInstance()->ExecuteS($sql);
        if (is_array($products)) {
            $idShop = $this->getOrderShopId($idOrder);
            foreach ($products as &$product) {
                $product['id_shop'] = $idShop;
            }
        }

        return $products;
    }

    public function getPackProducts($id_product_pack)
    {
        try {
            $sql = 'SELECT id_product_item as id_product, id_product_attribute_item as id_product_combination, quantity
        FROM ' . _DB_PREFIX_ . "pack 
        WHERE id_product_pack = '" . (int) $id_product_pack . "'";

            return Db::getInstance()->ExecuteS($sql) ?: [];
        } catch (Exception $e) {
            return [];
        }
    }

    public function getOrderStatus($idOrder)
    {
        $idShop = $this->getOrderShopId($idOrder);
        // Obtener arrays de estados válidos y cancelados
        $validStatusArray = $this->getOrderStatusValidArray($idShop);
        $cancelledStatusArray = $this->getOrderStatusCancelledArray($idShop);

        // Obtener el estado actual del pedido
        $sql = 'SELECT current_state FROM ' . _DB_PREFIX_ . 'orders WHERE id_order = ' . (int) $idOrder;
        $currentState = Db::getInstance()->getValue($sql);

        // Reloj de la invitacion (Revi, 2026-10-06): el plazo cuenta desde la
        // PRIMERA vez que el pedido entro en uno de los estados validos, no
        // desde el ultimo cambio. Enviado -> entregado (ambos validos) no mueve
        // la fecha. Los estados cancelados usan la fecha de su cambio.
        if (in_array($currentState, $cancelledStatusArray)) {
            $sqlDate = 'SELECT date_add FROM ' . _DB_PREFIX_ . 'order_history
                    WHERE id_order = ' . (int) $idOrder . '
                    AND id_order_state = ' . (int) $currentState . '
                    ORDER BY date_add DESC';

            return ['status' => 0, 'date_status_upd' => Db::getInstance()->getValue($sqlDate)];
        }

        $firstValidAt = $this->getFirstValidStateDate($idOrder, $validStatusArray);

        // Estado actual valido, o un estado valido anterior en el historial
        // (el pedido ya fue entregado aunque ahora este en un estado neutro).
        if (!empty($firstValidAt)) {
            return ['status' => 2, 'date_status_upd' => $firstValidAt];
        }
        if (in_array($currentState, $validStatusArray)) {
            // Estado valido sin fila de historial (pedido creado directamente en
            // ese estado por un modulo de terceros): mejor la fecha del pedido
            // que ninguna.
            $dateAdd = Db::getInstance()->getValue('SELECT date_add FROM ' . _DB_PREFIX_ . 'orders WHERE id_order = ' . (int) $idOrder);

            return ['status' => 2, 'date_status_upd' => $dateAdd ?: null];
        }

        // Si no hay estado válido ni cancelado en el historial
        return ['status' => 1, 'date_status_upd' => null];
    }

    /**
     * Primera fecha del historial en la que el pedido entro en uno de los
     * estados validos (reloj de la invitacion); null si no hay ninguna fila.
     */
    public function getFirstValidStateDate($idOrder, array $validStatusArray)
    {
        if (empty($validStatusArray)) {
            return null;
        }
        $date = Db::getInstance()->getValue(
            'SELECT MIN(date_add) FROM ' . _DB_PREFIX_ . 'order_history
             WHERE id_order = ' . (int) $idOrder . '
             AND id_order_state IN (' . implode(',', array_map('intval', $validStatusArray)) . ')'
        );

        return !empty($date) ? $date : null;
    }

    /**
     * Fecha real de entrada en el estado actual, para el reloj de invitacion
     * de Revi (`state_changed_at`): la fila mas antigua de la racha final del
     * historial con ese estado. UTC ISO 8601: PrestaShop guarda el historial
     * en la hora local de la tienda y PHP corre con PS_TIMEZONE, asi que
     * gmdate(strtotime()) convierte correctamente. Null sin historial.
     */
    public function getOrderStateChangedAt($idOrder, $currentState)
    {
        $rows = Db::getInstance()->executeS(
            'SELECT id_order_state, date_add FROM ' . _DB_PREFIX_ . 'order_history
             WHERE id_order = ' . (int) $idOrder . '
             ORDER BY date_add DESC, id_order_history DESC
             LIMIT 50'
        );
        $stateChangedAt = null;
        foreach (is_array($rows) ? array_reverse($rows) : array() as $row) {
            $timestamp = strtotime($row['date_add']);
            if ($timestamp === false) {
                continue;
            }
            if ((int) $row['id_order_state'] === (int) $currentState) {
                if ($stateChangedAt === null) {
                    $stateChangedAt = gmdate('c', $timestamp);
                }
            } else {
                $stateChangedAt = null;
            }
        }

        return $stateChangedAt;
    }

    public function parseOrderData($order)
    {
        require_once dirname(__FILE__) . '/../classes/ReviLocale.php';
        if (empty($order['email']) || !filter_var($order['email'], FILTER_VALIDATE_EMAIL)) {
            ReviLogger::warning('parseOrderData: invalid email for order', array('id_order' => (int) $order['id_order']));
            return null;
        }

        $statusData = $this->getOrderStatus($order['id_order']);

        $orderData = [
            'id_external_order' => $order['id_order'],
            '_revi_id_shop' => isset($order['id_shop']) ? (int) $order['id_shop'] : $this->getOrderShopId($order['id_order']),
            '_revi_source_status' => isset($order['source_status']) ? (int) $order['source_status'] : null,
            '_revi_source_updated_at' => isset($order['source_updated_at']) ? $order['source_updated_at'] : null,
            '_revi_data_signature' => isset($order['revi_data_signature']) ? $order['revi_data_signature'] : null,
            'iso_code' => ReviLocale::fromOrder($order),
            'iso_country' => $order['iso_country'],
            'customer_firstname' => $order['customer_firstname'],
            'customer_lastname' => $order['customer_lastname'],
            'email' => $order['email'],
            'currency' => $order['currency'],
            'shipping_cost' => $order['shipping_cost'],
            'total_discount' => $order['total_discount'],
            'total_products' => $order['total_products'],
            'total_paid' => $order['total_paid'],
            'taxes' => round((float)$order['total_paid'] - (float)$order['total_paid_without_taxes'], 2),
            'status' => $statusData['status'],
            'date_order' => $order['date_order'],
            'date_status_upd' => $statusData['date_status_upd'],
            'timezone' => Configuration::get('PS_TIMEZONE'),
        ];

        // Prevenir división por cero y que de infinito
        if (isset($order['total_paid']) && ($order['total_paid'] > 0) && isset($order['total_paid_without_taxes']) && ($order['total_paid_without_taxes'] > 0)) {
            $vat = round(((float)$order['total_paid'] / (float)$order['total_paid_without_taxes']) - 1, 2);

            if (!is_infinite($vat) && (!function_exists('is_nan') || !is_nan($vat))) {
                $orderData['vat'] = $vat;
            }
        }

        // Invitaciones por WhatsApp (8.12.0): customer_phone y whatsapp_consent solo con el
        // ajuste activo en la tienda del pedido y evidencia de la casilla del checkout.
        // Sin ellos el payload es el de siempre y el telefono no sale de la tienda.
        $whatsAppFields = ReviWhatsAppConsent::buildOrderPayloadFields((int) $order['id_order'], (int) $orderData['_revi_id_shop']);
        if (!empty($whatsAppFields)) {
            $orderData = array_merge($orderData, $whatsAppFields);
        }

        return $orderData;
    }

    /**
     * Envia los productos de un pedido y sus lineas (orderProducts).
     *
     * Devuelve un resultado tipado (ticket #8023):
     *   array('code' => self::ORDER_PRODUCTS_*, 'error' => string|null)
     * - OK: lineas confirmadas por la API.
     * - DEFERRED: presupuesto/limite de la API; el pedido queda pendiente integro.
     * - FAILED_TRANSIENT: 5xx/timeout/red; el pedido queda pendiente, sin castigo.
     * - FAILED_PERMANENT: rechazo determinista (4xx); cuenta para la cuarentena.
     */
    public function sendOrderProducts($idOrder, $orderMeta = [], $requireAcknowledgement = false)
    {
        try {
            if (ReviCurlModel::shouldPauseSync()) {
                return array('code' => self::ORDER_PRODUCTS_DEFERRED, 'error' => 'budget');
            }

            $orderProducts = $this->getOrderProducts($idOrder);

            if (empty($orderProducts)) {
                return array('code' => self::ORDER_PRODUCTS_OK, 'error' => null);
            }
            $idShop = $this->getOrderShopId($idOrder);
            $orderProductsParsed = $this->parseOrderProducts($orderProducts);

            // WEE_TODO resuelto (ticket #8023): no reenviar el catalogo de lineas
            // que ya esta sincronizado y sin cambios. La asociacion orderProducts
            // no se resiente: esos productos ya existen en Revi. Con catalogo
            // caliente esto elimina 1 de las 2 requests por pedido (~50% del
            // coste del lote).
            $catalogProducts = array();
            foreach ($orderProductsParsed as $orderProduct) {
                $idProduct = (int) $orderProduct['id_external_product'];
                $catalogProducts[$idProduct] = array('id_product' => $idProduct, 'id_shop' => (int) $idShop);
            }
            $idsNeedingSync = $this->reviProductsModel->filterProductIdsNeedingSync(array_keys($catalogProducts), (int) $idShop);

            $productsPendingSync = array();
            foreach ($idsNeedingSync as $idProduct) {
                $productsPendingSync[] = $catalogProducts[$idProduct];
            }

            if (!empty($productsPendingSync)) {
                $products = $this->reviProductsModel->parseProductsWithLanguages($productsPendingSync);

                if ($products === false) {
                    return $this->classifyOrderProductsFailure('products', $idOrder, false);
                }
                if (!empty($products) && $this->reviProductsModel->sendProducts($products) === false) {
                    return $this->classifyOrderProductsFailure('products', $idOrder, false);
                }
            }

            // API-BUG-020: enviar date_order/email/customer en el payload evita
            // que el gateway cree ordenes fantasma con sentinel 1999-01-01 si
            // el sync posterior de 'orders' falla. Los callers (sendOrder y
            // sendBatchPendingOrders) ya tienen parsedOrder cuando invocan.
            $payload = [
                'id_external_order' => $idOrder,
                'id_external_shop' => (int) $idShop,
                'order_products' => $this->encodeJsonPayload($orderProductsParsed, 'order_products'),
                'delete_products' => true,
            ];
            foreach (['date_order', 'email', 'customer_firstname', 'customer_lastname'] as $metaField) {
                if (!empty($orderMeta[$metaField])) {
                    $payload[$metaField] = $orderMeta[$metaField];
                }
            }

            $curlModel = new ReviCurlModel((int) $idShop);
            $result = $curlModel->reviCURL('orderProducts', 'POST', $payload);

            if (!$this->isSuccessfulApiResponse($result)
                || ($requireAcknowledgement && (ReviCurlModel::getLastHttpStatus() < 200
                    || ReviCurlModel::getLastHttpStatus() >= 300 || !isset($result->orders_count)
                    || (int) $result->orders_count !== count($orderProductsParsed)))) {
                ReviLogger::error('reviCURL orderProducts failed', array('response' => json_encode($result)));
                return $this->classifyOrderProductsFailure('orderProducts', $idOrder, $result);
            }

            // Nota: los productos enviados ya quedaron marcados dentro de
            // sendProducts(); el marcado redundante por linea que habia aqui
            // se elimina (los filtrados no necesitan re-marcado).

            return array('code' => self::ORDER_PRODUCTS_OK, 'error' => null);
        } catch (Exception $e) {
            ReviLogger::error('sendOrderProducts failed', array('error' => $e->getMessage()));

            return array(
                'code' => self::ORDER_PRODUCTS_FAILED_TRANSIENT,
                'error' => 'exception: ' . $e->getMessage(),
            );
        }
    }

    /**
     * Traduce el fallo de una llamada del pipeline de orderProducts al codigo
     * tipado, usando el status HTTP real capturado por el transporte.
     */
    private function classifyOrderProductsFailure($endpoint, $idOrder, $result)
    {
        $classification = ReviCurlModel::classifyLastResponse($result);
        $status = ReviCurlModel::getLastHttpStatus();

        // Tras agotar el failover, reviCURL devuelve false y el body del ultimo
        // intento solo sobrevive en el transporte: recuperarlo para clasificar.
        $body = is_object($result) ? $result : ReviCurlModel::getLastDecodedBody();

        $apiMessage = '';
        if (is_object($body)) {
            if (isset($body->errormsg) && is_string($body->errormsg)) {
                $apiMessage = $body->errormsg;
            } elseif (isset($body->message) && is_string($body->message)) {
                $apiMessage = $body->message;
            } elseif (isset($body->error) && is_string($body->error)) {
                $apiMessage = $body->error;
            }
            if (isset($body->code) && is_string($body->code) && $body->code !== '') {
                $apiMessage = trim($body->code . ' ' . $apiMessage);
            }
        }

        $error = Tools::substr(
            $endpoint . ' HTTP ' . (int) $status . ' order ' . (int) $idOrder
                . ($apiMessage !== '' ? ': ' . $apiMessage : ''),
            0,
            255
        );

        if ($classification === ReviCurlModel::RESPONSE_RATE_LIMITED) {
            return array('code' => self::ORDER_PRODUCTS_DEFERRED, 'error' => $error);
        }

        // Error de CUENTA/instalacion (plataforma desactivada, key invalida,
        // identidad): comun a todo el lote — aplazar el run entero en vez de
        // quemar presupuesto pedido a pedido o castigar a ninguno.
        if (ReviCurlModel::isAccountLevelApiError($body)) {
            return array('code' => self::ORDER_PRODUCTS_DEFERRED, 'error' => $error);
        }

        // Un 500 'No ... supplied' del gateway es un rechazo determinista de
        // payload (vacio por truncado/encoding), no una caida: sin esto el
        // pedido reintentaria para siempre como transitorio.
        if (
            $classification === ReviCurlModel::RESPONSE_TRANSIENT
            && ReviCurlModel::isEmptyPayloadRejection($body)
        ) {
            return array('code' => self::ORDER_PRODUCTS_FAILED_PERMANENT, 'error' => $error);
        }

        if ($classification === ReviCurlModel::RESPONSE_CLIENT_ERROR) {
            // Solo los rechazos de PAYLOAD son imputables al pedido: 400 (falta
            // id) y 422 (validacion). Un 401/403/409 es estado de la CUENTA o
            // instalacion (key rotada, IP bloqueada, conflicto de identidad):
            // reversible y comun a todo el lote — cuarentenar pedidos por eso
            // vaciaria la cola entera en silencio. El 422 de identidad
            // (INSTALLATION_IDENTITY_CONFLICT) tampoco es del pedido.
            $isPayloadRejection = ($status === 400 || $status === 422)
                && stripos($apiMessage, 'INSTALLATION_IDENTITY') === false;

            if ($isPayloadRejection) {
                return array('code' => self::ORDER_PRODUCTS_FAILED_PERMANENT, 'error' => $error);
            }

            return array('code' => self::ORDER_PRODUCTS_FAILED_TRANSIENT, 'error' => $error);
        }

        return array('code' => self::ORDER_PRODUCTS_FAILED_TRANSIENT, 'error' => $error);
    }

    public function parseOrderProducts($orderProducts)
    {
        $orderProductsParsed = [];
        $directLines = [];
        $components = [];
        $packContents = [];
        $keysToMerge = [];
        foreach ($orderProducts as $product) {
            $idProduct = (int) $product['id_product'];
            $key = $idProduct . ':' . (int) $product['id_external_product_combination'];
            $directLines[$key][] = count($orderProductsParsed);
            $keysToMerge[$key] = true;
            $orderProductsParsed[] = [
                'id_external_product' => $product['id_product'],
                'id_external_product_combination' => $product['id_external_product_combination'],
                'quantity' => $product['quantity'],
                'price_unit' => $product['price_unit'],
                'vat' => $product['vat'],
                'total_price' => $product['total_price'],
                'taxes' => round((float) $product['total_price'] - (float) $product['total_paid_without_taxes'], 2),
            ];

            if (isset($product['is_pack']) && $product['is_pack'] == 1) {
                if (!array_key_exists($idProduct, $packContents)) {
                    $packContents[$idProduct] = $this->getPackProducts($idProduct);
                }
                foreach ($packContents[$idProduct] as $item) {
                    $itemId = (int) $item['id_product'];
                    $combination = (int) $item['id_product_combination'];
                    if ($itemId <= 0 || $itemId === $idProduct || $product['quantity'] <= 0 || $item['quantity'] <= 0) {
                        continue;
                    }
                    $itemKey = $itemId . ':' . $combination;
                    $keysToMerge[$itemKey] = true;
                    if (!isset($components[$itemKey])) {
                        $components[$itemKey] = [
                            'id_external_product' => $itemId,
                            'id_external_product_combination' => $combination ?: null,
                            'quantity' => 0,
                        ];
                    }
                    $components[$itemKey]['quantity'] += (int) $product['quantity'] * (int) $item['quantity'];
                }
            }
        }

        // API v2 keeps the first line per product/combination and only counts
        // that one in its receipt. Consolidate repeated lines (packs, several
        // customizations of a product) and preserve the actual charges.
        foreach (array_keys($keysToMerge) as $key) {
            if (empty($directLines[$key])) {
                $orderProductsParsed[] = $components[$key];
                continue;
            }

            $indices = $directLines[$key];
            $first = array_shift($indices);
            if (isset($components[$key])) {
                $orderProductsParsed[$first]['quantity'] += $components[$key]['quantity'];
            }
            foreach ($indices as $index) {
                $orderProductsParsed[$first]['quantity'] += $orderProductsParsed[$index]['quantity'];
                $orderProductsParsed[$first]['total_price'] += $orderProductsParsed[$index]['total_price'];
                $orderProductsParsed[$first]['taxes'] += $orderProductsParsed[$index]['taxes'];
                unset($orderProductsParsed[$index]);
            }
        }

        return array_values($orderProductsParsed);
    }

    /** Native checkout hooks persist work without accessing the Revi API. */
    public function enqueueCheckoutOrder($idOrder)
    {
        return $this->enqueueCheckoutWork($idOrder, $this->getOrderShopId($idOrder), 1, 0);
    }

    public function enqueueCheckoutStatus($idOrder, $idStatus)
    {
        if (empty($idOrder) || empty($idStatus)) {
            return false;
        }
        $order = Db::getInstance()->getRow(
            'SELECT id_order, id_shop, current_state AS source_status, date_upd AS source_updated_at
             FROM `' . _DB_PREFIX_ . 'orders` WHERE id_order = ' . (int) $idOrder,
            false
        );
        if (!$order || !in_array((int) $order['id_shop'], $this->getSelectedShopIds(), true)) {
            return false;
        }
        $queued = $this->enqueueCheckoutWork($idOrder, (int) $order['id_shop'], 0, 1);
        $recorded = $this->recordCheckoutSourceState($order);
        return $queued && $recorded;
    }

    private function recordCheckoutSourceState(array $order, $knownRemoteOrder = false)
    {
        $idOrder = (int) $order['id_order'];
        $idShop = (int) $order['id_shop'];
        $recorded = $this->queueAndSendOrderSourceState(
            $idOrder,
            $idShop,
            (int) $order['source_status'],
            'live',
            isset($order['source_updated_at']) ? $order['source_updated_at'] : null,
            false,
            $knownRemoteOrder ? self::$sourceStatesDeliveredOrQueued : self::$sourceStatesRecorded,
            true
        );
        if (!$recorded) {
            ReviLogger::error('Checkout could not persist source event', array('id_order' => $idOrder, 'id_shop' => $idShop));
        }
        return $recorded;
    }

    private function checkoutQueueExists()
    {
        if ($this->checkoutQueueAvailable === null) {
            $database = new ReviDatabaseModel();
            $this->checkoutQueueAvailable = $database->tableExists('revi_checkout_queue');
        }
        return $this->checkoutQueueAvailable;
    }

    private function enqueueCheckoutWork($idOrder, $idShop, $needsOrder, $needsStatus)
    {
        if (!$idOrder || !$idShop || !in_array((int) $idShop, array_map('intval', $this->getSelectedShopIds()), true)) {
            return false;
        }
        $accountScope = (int) ReviGeneralModel::getCurrentAccountScope();
        $businessStore = (int) ReviGeneralModel::getConfig('REVI_ID_BUSINESS_STORE');
        $queued = $this->checkoutQueueExists() && Db::getInstance()->execute(
            'INSERT INTO `' . _DB_PREFIX_ . 'revi_checkout_queue`
            (id_shop, id_order, account_scope, business_store_id, needs_order, needs_status, next_attempt_at)
            VALUES (' . (int) $idShop . ', ' . (int) $idOrder . ', ' . $accountScope . ', ' . $businessStore . ',
            ' . (int) $needsOrder . ', ' . (int) $needsStatus . ', NOW())
            ON DUPLICATE KEY UPDATE
                needs_order = IF(account_scope = VALUES(account_scope) AND business_store_id = VALUES(business_store_id),
                    GREATEST(needs_order, VALUES(needs_order)), VALUES(needs_order)),
                needs_status = IF(account_scope = VALUES(account_scope) AND business_store_id = VALUES(business_store_id),
                    GREATEST(needs_status, VALUES(needs_status)), VALUES(needs_status)),
                next_attempt_at = IF(account_scope = VALUES(account_scope) AND business_store_id = VALUES(business_store_id),
                    next_attempt_at, NOW()),
                attempts = IF(account_scope = VALUES(account_scope) AND business_store_id = VALUES(business_store_id), attempts, 0),
                products_ack_signature = IF(account_scope = VALUES(account_scope) AND business_store_id = VALUES(business_store_id),
                    products_ack_signature, NULL),
                account_scope = VALUES(account_scope), business_store_id = VALUES(business_store_id), revision = revision + 1'
        );
        if (!$queued) {
            ReviLogger::error('Checkout Revi sync could not be queued', array('id_order' => (int) $idOrder, 'id_shop' => (int) $idShop));
        }
        return $queued;
    }

    /**
     * Checkout intents are snapshots of the current native state on each attempt.
     * Raw source transitions retain their own append-only order and revisions.
     */
    private function drainCheckoutQueue($limit)
    {
        $summary = array('orders' => 0, 'statuses' => 0, 'failed' => 0);
        if (!$this->checkoutQueueExists() || ReviGeneralModel::isDemoMode()
            || !ReviGeneralModel::getConfig('REVI_API_KEY') || ReviCurlModel::shouldPauseSync()) {
            return $summary;
        }

        $scope = (int) ReviGeneralModel::getCurrentAccountScope();
        $store = (int) ReviGeneralModel::getConfig('REVI_ID_BUSINESS_STORE');
        if (!$store) {
            return $summary;
        }

        $db = Db::getInstance();
        $lock = 'revi_checkout_' . sha1(_DB_NAME_ . _DB_PREFIX_ . ':' . $scope);
        if ((int) $db->getValue("SELECT GET_LOCK('" . pSQL($lock) . "', 0)", false) !== 1) {
            return $summary;
        }

        try {
            $work = $db->executeS(
                'SELECT Q.* FROM `' . _DB_PREFIX_ . 'revi_checkout_queue` Q
                 WHERE ' . $this->checkoutQueueScopeSql() . ' AND Q.next_attempt_at <= NOW()
                 ORDER BY Q.next_attempt_at ASC, Q.id_work ASC LIMIT ' . max(1, (int) $limit),
                true,
                false
            );
            foreach ((array) $work as $item) {
                if (ReviCurlModel::shouldPauseSync()) {
                    break;
                }
                $shop = (int) $item['id_shop'];
                $model = $this;
                $result = ReviGeneralModel::runInAccountScopeForShop($shop, function () use ($model, $item) {
                    return $model->deliverCheckoutWork($item);
                });

                $due = ' WHERE id_work = ' . (int) $item['id_work'] . ' AND revision = ' . (int) $item['revision'];
                if ($result === false) {
                    if (ReviCurlModel::shouldPauseSync()) {
                        break;
                    }
                    $nextAttempt = min(3600, 60 * pow(2, min(6, (int) $item['attempts'])));
                    $db->execute(
                        'UPDATE `' . _DB_PREFIX_ . 'revi_checkout_queue`
                         SET attempts = LEAST(65535, attempts + 1), next_attempt_at = DATE_ADD(NOW(), INTERVAL ' . (int) $nextAttempt . ' SECOND)' . $due
                    );
                    $summary['failed']++;
                    continue;
                }

                // CAS: a transition recorded while HTTP was in flight must remain pending.
                if ($db->execute('DELETE FROM `' . _DB_PREFIX_ . 'revi_checkout_queue`' . $due)) {
                    $summary['orders'] += $result['orders'];
                    $summary['statuses'] += $result['statuses'];
                    ReviCurlModel::confirmSyncProgress();
                }
            }
        } catch (Exception $error) {
            $db->getValue("SELECT RELEASE_LOCK('" . pSQL($lock) . "')", false);
            throw $error;
        } catch (Throwable $error) {
            $db->getValue("SELECT RELEASE_LOCK('" . pSQL($lock) . "')", false);
            throw $error;
        }

        $db->getValue("SELECT RELEASE_LOCK('" . pSQL($lock) . "')", false);
        return $summary;
    }

    private function checkoutQueueScopeSql()
    {
        return 'Q.account_scope = ' . (int) ReviGeneralModel::getCurrentAccountScope()
            . ' AND Q.business_store_id IN (0, ' . (int) ReviGeneralModel::getConfig('REVI_ID_BUSINESS_STORE') . ')'
            . ' AND Q.id_shop IN (' . implode(',', array_map('intval', $this->getSelectedShopIds())) . ')';
    }

    private function deliverCheckoutWork(array $item)
    {
        // Credential/account changes during an authenticated run never move an intent to another account.
        $store = (int) ReviGeneralModel::getConfig('REVI_ID_BUSINESS_STORE');
        if (ReviGeneralModel::isDemoMode() || !ReviGeneralModel::getConfig('REVI_API_KEY')
            || !$store || ((int) $item['business_store_id'] !== 0 && (int) $item['business_store_id'] !== $store)
            || (int) $item['account_scope'] !== (int) ReviGeneralModel::getCurrentAccountScope()) {
            return false;
        }

        $idOrder = (int) $item['id_order'];
        $idShop = (int) $item['id_shop'];
        $order = $this->getOrder($idOrder);
        $summary = array('orders' => 0, 'statuses' => 0);
        if (!$order || (int) $order['id_shop'] !== $idShop) {
            // A locally removed order has no data left to transfer.
            return $summary;
        }

        $alreadySent = $this->hasAcknowledgedCheckoutOrder($order);

        if ((int) $item['needs_order'] && !$alreadySent) {
            if (!$this->sendCheckoutOrderSnapshot($order, $item)) {
                return false;
            }
            $summary['orders'] = 1;
        }

        if (!$this->recordCheckoutSourceState($order, $alreadySent || $summary['orders'])) {
            return false;
        }
        if ((int) $item['needs_status']) {
            $latest = $this->getOrder($idOrder);
            if (!$latest || $latest['source_status'] !== $order['source_status']
                || ReviCurlModel::shouldPauseSync() || !$this->sendLegacyOrderStatus($latest)) {
                return false;
            }
            $summary['statuses'] = 1;
        }
        return $summary;
    }

    /**
     * The legacy popup endpoint may create an order or find a historic external
     * ID. Only a matching complete local receipt allows that lookup to run.
     */
    public function hasAcknowledgedCheckoutOrder(array $order)
    {
        $ledger = Db::getInstance()->getRow(
            'SELECT status, sent_signature, sent_state FROM `' . _DB_PREFIX_ . 'revi_orders`
             WHERE id_order = ' . (int) $order['id_order'] . ' AND id_shop = ' . (int) $order['id_shop'],
            false
        );
        return $ledger && (int) $ledger['status'] === 1 && !empty($ledger['sent_signature'])
            && $ledger['sent_signature'] === $order['revi_data_signature']
            && $ledger['sent_state'] !== null && (int) $ledger['sent_state'] === (int) $order['source_status'];
    }

    /** Compatibility entry point; synchronous use remains confined to workers and test fixtures. */
    public function sendOrderStatus($idOrder, $idStatus)
    {
        if (empty($idOrder) || empty($idStatus)) {
            return false;
        }
        $order = $this->getOrder($idOrder);
        if (!$order) {
            return false;
        }
        $recorded = $this->recordCheckoutSourceState($order);
        return $this->sendLegacyOrderStatus($order) && $recorded;
    }

    private function sendLegacyOrderStatus(array $currentOrder)
    {
        $idOrder = (int) $currentOrder['id_order'];
        $idShop = (int) $currentOrder['id_shop'];
        $idStatus = (int) $currentOrder['source_status'];
        $orderStatusValidArray = $this->getOrderStatusValidArray($idShop);
        $orderStatusCancelledArray = $this->getOrderStatusCancelledArray($idShop);
        $sentState = Db::getInstance()->getValue(
            'SELECT sent_state FROM `' . _DB_PREFIX_ . 'revi_orders`
             WHERE id_order = ' . (int) $idOrder . ' AND id_shop = ' . (int) $idShop,
            false
        );
        $sentState = ($sentState === false || $sentState === null) ? null : (int) $sentState;

        if (in_array($idStatus, $orderStatusValidArray)) {
            $status = 2;
        } elseif (in_array($idStatus, $orderStatusCancelledArray)) {
            $status = 0;
        } else {
            // Compatibilidad estricta: los estados neutrales nunca se enviaban
            // al endpoint 0/1/2. El raw sí se registra para el motor central.
            // Para `orders` el estado neutral no cambia nada (status 1, o 2 con
            // la misma fecha si ya fue valido), salvo al salir de un cancelado:
            // ese pedido se reenvia en el siguiente toque.
            return $this->markOrderStateSent(
                $idOrder,
                $idShop,
                ($sentState !== null && in_array($sentState, $orderStatusCancelledArray)) ? null : $idStatus
            );
        }

        // Un modulo que repite el estado (seguimiento de envios) no debe
        // costar otra peticion: Revi ya tiene este 0/1/2 y su fecha.
        if ($sentState === $idStatus) {
            return true;
        }

        // Misma fecha que calcula el cron (primera entrada en un estado valido,
        // o fecha del estado cancelado) y la zona horaria de la tienda, para
        // que Revi la convierta a UTC igual que en `orders`. Antes se enviaba
        // date() local sin zona (PS-BUG-007).
        //
        // OJO: actionOrderStatusPostUpdate se dispara ANTES de que PrestaShop
        // inserte la fila del nuevo estado en order_history
        // (OrderHistory::changeIdOrderState -> hook -> add()). Si aun no hay
        // fila del estado que se esta entrando, la fecha de esa transicion es
        // ahora mismo; solo cuando ya existia un estado valido anterior cuenta
        // la primera entrada registrada. Nunca usar la fecha del pedido aqui.
        $dateStatusUpd = null;
        if ($status === 2) {
            $dateStatusUpd = $this->getFirstValidStateDate($idOrder, $orderStatusValidArray);
        } else {
            $dateStatusUpd = Db::getInstance()->getValue(
                'SELECT date_add FROM ' . _DB_PREFIX_ . 'order_history
                 WHERE id_order = ' . (int) $idOrder . ' AND id_order_state = ' . (int) $idStatus . '
                 ORDER BY date_add DESC'
            );
        }
        $ordersData[0] = [
            'id_external_order' => $idOrder,
            'id_external_shop' => (int) $idShop,
            'status' => $status,
            'date_status_upd' => !empty($dateStatusUpd) ? $dateStatusUpd : $currentOrder['source_updated_at'],
            'timezone' => Configuration::get('PS_TIMEZONE'),
        ];

        $curlModel = new ReviCurlModel((int) $idShop);
        $result = $curlModel->reviCURL('ordersStatus', 'POST', [
            'orders' => $this->encodeJsonPayload($ordersData, 'orders_status'),
        ]);

        if (!$this->hasOrderAcknowledgement($result, 'orders_status_count')) {
            return false;
        }
        return $this->markOrderStateSent($idOrder, $idShop, $idStatus);
    }

    /**
     * Support #8023: en un pedido ya registrado el hook de estado solo
     * certifica el estado comunicado (sent_state). No adelanta date_sent:
     * hasta 8.3.8 lo hacia y ocultaba los cambios de datos simultaneos
     * (edicion en el back office + cambio de estado) hasta el siguiente toque.
     * Sin fila previa conserva el ledger legacy (status 1, date_sent ahora).
     * $sentState null = no certificar ningun estado.
     */
    private function markOrderStateSent($idOrder, $idShop, $sentState)
    {
        $stateSql = $sentState === null ? 'NULL' : (string) (int) $sentState;

        return Db::getInstance()->execute(
            'INSERT INTO `' . _DB_PREFIX_ . 'revi_orders` (id_order, id_shop, date_sent, status, sent_state)
            VALUES (' . (int) $idOrder . ', ' . (int) $idShop . ", '" . pSQL(date('Y-m-d H:i:s')) . "', 1, " . $stateSql . ')
            ON DUPLICATE KEY UPDATE sent_state = IFNULL(VALUES(sent_state), sent_state)'
        );
    }

    public function getOrderStatusValidArray($idShop = null)
    {
        $selected_status = json_decode(ReviGeneralModel::getConfig('REVI_ORDER_STATUSES_VALID', $idShop));
        if (empty($selected_status)) {
            $selected_status = [4, 5];
        }

        return $selected_status;
    }

    public function getOrderStatusCancelledArray($idShop = null)
    {
        $selected_status = json_decode(ReviGeneralModel::getConfig('REVI_ORDER_STATUSES_CANCELLED', $idShop));
        if (empty($selected_status)) {
            $selected_status = [6];
        }

        return $selected_status;
    }

    public function sendOrder($idOrder)
    {
        $order = $this->getOrder($idOrder);
        if (!$order) {
            return false;
        }
        return $this->sendCheckoutOrderSnapshot($order, null) && $this->recordCheckoutSourceState($order, true);
    }

    private function sendCheckoutOrderSnapshot(array $order, $item)
    {
        $idOrder = (int) $order['id_order'];
        $idShop = (int) $order['id_shop'];
        $parsed = $this->parseOrderData($order);
        if (!$parsed) {
            return $this->addReviOrder($idOrder, -1, $idShop);
        }

        if (!$item || $item['products_ack_signature'] !== $order['revi_data_signature']) {
            $productsResult = $this->sendOrderProducts($idOrder, $parsed, true);
            if (!is_array($productsResult) || $productsResult['code'] !== self::ORDER_PRODUCTS_OK) {
                return false;
            }
            if ($item && !Db::getInstance()->execute(
                'UPDATE `' . _DB_PREFIX_ . "revi_checkout_queue` SET products_ack_signature = '" . pSQL($order['revi_data_signature']) . "'
                 WHERE id_work = " . (int) $item['id_work'] . ' AND revision = ' . (int) $item['revision']
            )) {
                return false;
            }
        }
        if (ReviCurlModel::shouldPauseSync()) {
            return false;
        }

        $latest = $this->getOrder($idOrder);
        if (!$latest || $latest['source_status'] !== $order['source_status']
            || $latest['revi_data_signature'] !== $order['revi_data_signature']) {
            return false;
        }

        $api = new ReviCurlModel($idShop);
        $result = $api->reviCURL('orders', 'POST', array(
            'orders' => $this->encodeJsonPayload($this->stripInternalFields(array($parsed)), 'checkout_order'),
        ));
        if (!$this->hasOrderAcknowledgement($result, 'orders_count')) {
            return false;
        }

        return $this->addReviOrder(
            $idOrder,
            1,
            $idShop,
            $order['revi_data_signature'],
            $order['source_status']
        );
    }

    private function hasOrderAcknowledgement($response, $countField)
    {
        $status = ReviCurlModel::getLastHttpStatus();
        return $status >= 200 && $status < 300
            && $this->isSuccessfulApiResponse($response)
            && isset($response->$countField) && in_array($response->$countField, array(1, '1'), true);
    }

    /**
     * Drena un lote de pedidos pendientes.
     *
     * Contrato de retorno (ticket #8023) — array con:
     * - status: 'ok' (lote limpio), 'partial' (hubo fallos por pedido pero el
     *   resto avanzo), 'deferred' (presupuesto agotado o limite de la API).
     * - sent / failed / quarantined / skipped: contadores del lote.
     * - pause_reason: 'budget' | 'remaining_low' | 'rate_limited' | null.
     *
     * Un pedido con fallo transitorio (5xx/timeout) queda pendiente sin castigo.
     * Un rechazo determinista (4xx) suma fail_count y, al agotar intentos, pasa a
     * cuarentena sin bloquear al resto (fix del poison pill). Un 429 o el
     * presupuesto detienen el lote conservando todo lo no confirmado.
     */
    public function sendBatchPendingOrders($limit = 100)
    {
        return $this->sendPendingOrders($limit, false);
    }

    /** The next cron phase drains the durable states of these newly confirmed orders. */
    public function sendPriorityPendingOrders($limit)
    {
        return $this->sendPendingOrders($limit, true);
    }

    private function sendPendingOrders($limit, $priority)
    {
        $summary = array(
            'status' => 'ok',
            'sent' => 0,
            'failed' => 0,
            'quarantined' => 0,
            'skipped' => 0,
            // Cambios de estado confirmados en este lote: el cron y el sync
            // manual los cuentan como trabajo para no cortar con cola pendiente.
            'events_sent' => 0,
            'pause_reason' => null,
        );

        try {
            $clock = ReviCurlModel::getWorkBudget();
            $model = $this;
            if ($clock !== null) {
                $limit = $clock->batchSize('order_item', $limit, 0.5);
            }
            $checkout = $clock === null ? $this->drainCheckoutQueue($limit) : $clock->runSlice(0.25, function () use ($model, $limit) {
                return $model->drainCheckoutQueue($limit);
            });
            $summary['sent'] += $checkout['orders'];
            $summary['events_sent'] += $checkout['statuses'];
            $summary['failed'] += $checkout['failed'];
            if (ReviCurlModel::shouldPauseSync()) {
                $summary['status'] = 'deferred';
                $summary['pause_reason'] = ReviCurlModel::getPauseReason();
                return $summary;
            }

            if (!$priority) {
                $backfillDiscovered = $this->backfillOrderSourceStates($limit);
                // Repara primero cualquier raw que hubiese quedado pendiente tras
                // un timeout/404 sin reabrir ni duplicar el envío legacy.
                $summary['events_sent'] += (int) ($clock === null
                    ? $this->reconcileOrderSourceStates($limit)
                    : $clock->runSlice(0.25, function () use ($model, $limit) {
                        return $model->reconcileOrderSourceStates($limit);
                    }));
                if ($backfillDiscovered === 0) {
                    $this->requestOrderSourceBackfillRecompute();
                }
            }
            $orders = $this->getPendingOrders($limit);

            if (empty($orders)) {
                return $summary;
            }

            $ordersData = [];
            $shopsToPublish = array();
            foreach ($orders as $order) {
                if ($clock !== null && ($priority || !empty($ordersData))) {
                    // Leave room for orderProducts and the final POST per shop.
                    $posts = count($shopsToPublish) + (int) !isset($shopsToPublish[(int) $order['id_shop']]);
                    if (ReviCurlModel::availableSyncUnits() < 1 + $posts
                        || $clock->remaining() < $clock->estimate('order_item') + 1.15 * $posts * $clock->estimate('http')) {
                        break;
                    }
                }
                if ($clock !== null && !empty($ordersData)
                    && $clock->remaining() < $clock->estimate('order_item') + 2 * $clock->estimate('http')) {
                    break;
                }
                if (ReviCurlModel::shouldPauseSync()) {
                    $summary['status'] = 'deferred';
                    $summary['pause_reason'] = ReviCurlModel::getPauseReason();
                    break;
                }

                // Pedido en cuarentena que reaparece: el merchant lo actualizo
                // (date_upd avanzo), recupera sus intentos.
                if (isset($order['revi_sync_status']) && (int) $order['revi_sync_status'] === self::ORDER_STATUS_QUARANTINED) {
                    $this->resetOrderFailureState($order['id_order'], isset($order['id_shop']) ? (int) $order['id_shop'] : null);
                }

                $started = $clock !== null ? $clock->now() : null;
                $parsedOrder = $this->parseOrderData($order);

                if (empty($parsedOrder)) {
                    // Guardar en revi_orders con status -1; con la huella, un
                    // toque sin cambios no lo vuelve a sacar a la cola.
                    $this->addReviOrder(
                        $order['id_order'],
                        -1,
                        isset($order['id_shop']) ? (int) $order['id_shop'] : null,
                        isset($order['revi_data_signature']) ? $order['revi_data_signature'] : null,
                        isset($order['source_status']) ? $order['source_status'] : null
                    );
                    $summary['skipped']++;
                    continue;
                }

                $productsResult = $this->sendOrderProducts($order['id_order'], $parsedOrder);
                if ($clock !== null) {
                    $clock->observe('order_item', $started);
                }
                $code = is_array($productsResult) ? $productsResult['code'] : self::ORDER_PRODUCTS_FAILED_TRANSIENT;
                $errorDetail = is_array($productsResult) ? $productsResult['error'] : null;

                if ($code === self::ORDER_PRODUCTS_DEFERRED || in_array(ReviCurlModel::getPauseReason(), array('time_budget', 'time_slice'), true)) {
                    $summary['status'] = 'deferred';
                    $pauseReason = ReviCurlModel::getPauseReason();
                    $summary['pause_reason'] = $pauseReason !== null ? $pauseReason : 'rate_limited';
                    ReviLogger::warning('Order batch deferred, keeping queue intact', array(
                        'id_order' => (int) $order['id_order'],
                        'pause_reason' => $summary['pause_reason'],
                        'detail' => $errorDetail,
                    ));
                    break;
                }

                if ($code === self::ORDER_PRODUCTS_FAILED_TRANSIENT) {
                    $summary['failed']++;
                    ReviLogger::warning('Order sync transient failure, order kept pending', array(
                        'id_order' => (int) $order['id_order'],
                        'detail' => $errorDetail,
                    ));
                    continue;
                }

                if ($code === self::ORDER_PRODUCTS_FAILED_PERMANENT) {
                    $summary['failed']++;
                    $quarantined = $this->registerOrderPermanentFailure(
                        $order['id_order'],
                        isset($order['id_shop']) ? (int) $order['id_shop'] : null,
                        $errorDetail
                    );
                    if ($quarantined) {
                        $summary['quarantined']++;
                    }
                    continue;
                }

                $shopsToPublish[(int) $order['id_shop']] = true;
                $ordersData[] = $parsedOrder;
            }

            if (empty($ordersData)) {
                if ($summary['status'] === 'ok' && ($summary['failed'] > 0 || $summary['skipped'] > 0)) {
                    $summary['status'] = 'partial';
                }

                return $summary;
            }

            $ordersByShop = [];
            foreach ($ordersData as $orderData) {
                $idShop = (int) $orderData['_revi_id_shop'];
                if (!isset($ordersByShop[$idShop])) {
                    $ordersByShop[$idShop] = [];
                }
                $ordersByShop[$idShop][] = $orderData;
            }

            // Solo se marcan los pedidos de las tiendas cuyo POST 'orders' fue
            // confirmado. Un fallo aqui deja esos pedidos pendientes (se
            // reintentaran; el gateway deduplica por id_external_order).
            $confirmedData = [];
            foreach ($ordersByShop as $idShop => $shopOrdersData) {
                if (ReviCurlModel::shouldPauseSync()) {
                    $summary['status'] = 'deferred';
                    $summary['pause_reason'] = ReviCurlModel::getPauseReason();
                    break;
                }
                $ordersPayload = $this->stripInternalFields($shopOrdersData);
                $curlModel = new ReviCurlModel((int) $idShop);
                $result = $curlModel->reviCURL('orders', 'POST', [
                    'orders' => $this->encodeJsonPayload($ordersPayload, 'orders'),
                ]);

                if (!$this->isSuccessfulApiResponse($result)) {
                    if (in_array(ReviCurlModel::getPauseReason(), array('time_budget', 'time_slice'), true)) {
                        $summary['status'] = 'deferred';
                        $summary['pause_reason'] = ReviCurlModel::getPauseReason();
                        break;
                    }
                    $errorMsg = is_object($result) ? json_encode($result) : (string) $result;
                    ReviLogger::error('reviCURL orders failed', array('response' => $errorMsg, 'id_shop' => (int) $idShop));

                    if (ReviCurlModel::classifyLastResponse($result) === ReviCurlModel::RESPONSE_RATE_LIMITED) {
                        $summary['failed'] += count($shopOrdersData);
                        $summary['status'] = 'deferred';
                        $summary['pause_reason'] = 'rate_limited';
                        break;
                    }

                    $lastBody = is_object($result) ? $result : ReviCurlModel::getLastDecodedBody();
                    if (ReviCurlModel::isAccountLevelApiError($lastBody)) {
                        $summary['failed'] += count($shopOrdersData);
                        $summary['status'] = 'deferred';
                        $summary['pause_reason'] = 'account_error';
                        break;
                    }

                    if (ReviCurlModel::isPermanentPayloadRejection($result)) {
                        // Rechazo determinista del LOTE: el gateway no identifica
                        // que pedido lo provoca. Aislar reenviando de uno en uno:
                        // los buenos se confirman y el venenoso acumula
                        // fail_count hacia la cuarentena (ticket #8023).
                        $this->isolateOrdersBatchFailure((int) $idShop, $shopOrdersData, $summary, $confirmedData);
                        if ($summary['status'] === 'deferred') {
                            break;
                        }
                        continue;
                    }

                    // Transitorio: conservar la cola y no marcar nada de esta
                    // tienda, sin castigo.
                    $summary['failed'] += count($shopOrdersData);
                    continue;
                }

                foreach ($shopOrdersData as $orderData) {
                    $confirmedData[] = $orderData;
                }
            }

            $transactionStarted = false;
            if (!empty($confirmedData)) {
                if (!Db::getInstance()->execute('START TRANSACTION')) {
                    throw new Exception('Local order sync transaction failed to start');
                }
                $transactionStarted = true;
                foreach ($confirmedData as $orderData) {
                    if (!$this->addReviOrder(
                        $orderData['id_external_order'],
                        1,
                        $orderData['_revi_id_shop'],
                        isset($orderData['_revi_data_signature']) ? $orderData['_revi_data_signature'] : null,
                        isset($orderData['_revi_source_status']) ? $orderData['_revi_source_status'] : null
                    )) {
                        throw new Exception('Local order sync mark failed for order ' . (int) $orderData['id_external_order']);
                    }
                    // Revi ya conoce el pedido: solo hace falta un evento si el
                    // ultimo enviado o pendiente no tiene ya este estado.
                    $queued = $this->queueAndSendOrderSourceState(
                        $orderData['id_external_order'],
                        $orderData['_revi_id_shop'],
                        isset($orderData['_revi_source_status']) ? $orderData['_revi_source_status'] : null,
                        'live',
                        isset($orderData['_revi_source_updated_at']) ? $orderData['_revi_source_updated_at'] : null,
                        false,
                        self::$sourceStatesDeliveredOrQueued,
                        true
                    );
                    if (!$queued) {
                        throw new Exception('Local order source event persist failed for order ' . (int) $orderData['id_external_order']);
                    }
                    $summary['sent']++;
                }
                if (!Db::getInstance()->execute('COMMIT')) {
                    throw new Exception('Local order sync transaction failed to commit');
                }
                $transactionStarted = false;
                ReviCurlModel::confirmSyncProgress();
                // Nunca mantener la transacción local abierta durante HTTP. El
                // outbox ya es durable; se drena después respetando el mismo
                // presupuesto físico del run.
                if (!$priority) {
                    $confirmedCount = count($confirmedData);
                    $summary['events_sent'] += (int) ($clock === null
                        ? $this->reconcileOrderSourceStates($confirmedCount)
                        : $clock->runSlice(0.30, function () use ($model, $confirmedCount) {
                            return $model->reconcileOrderSourceStates($confirmedCount);
                        }));
                }
            }

            if ($summary['status'] === 'ok' && ($summary['failed'] > 0 || $summary['skipped'] > 0)) {
                $summary['status'] = 'partial';
            }

            return $summary;
        } catch (Exception $e) {
            if (isset($transactionStarted) && $transactionStarted) {
                Db::getInstance()->execute('ROLLBACK');
            }
            ReviLogger::error('sendBatchPendingOrders failed', array('error' => $e->getMessage()));
            throw $e;
        }
    }

    /**
     * Aislamiento tras un rechazo determinista del POST orders en lote
     * (ticket #8023): reenvia los pedidos de uno en uno para atribuir el
     * fallo. Los confirmados se anaden a $confirmedData (los marcara la
     * transaccion del caller); los rechazados individualmente suman
     * fail_count hacia la cuarentena; un transitorio o el presupuesto dejan
     * el resto pendiente sin castigo.
     */
    private function isolateOrdersBatchFailure($idShop, array $shopOrdersData, array &$summary, array &$confirmedData)
    {
        ReviLogger::warning('Orders batch rejected deterministically, isolating order by order', array(
            'id_shop' => (int) $idShop,
            'orders' => count($shopOrdersData),
        ));

        foreach ($shopOrdersData as $orderData) {
            if (ReviCurlModel::shouldPauseSync()) {
                $summary['status'] = 'deferred';
                $summary['pause_reason'] = ReviCurlModel::getPauseReason();

                return;
            }

            $curlModel = new ReviCurlModel((int) $idShop);
            $result = $curlModel->reviCURL('orders', 'POST', [
                'orders' => $this->encodeJsonPayload($this->stripInternalFields(array($orderData)), 'orders'),
            ]);

            if ($this->isSuccessfulApiResponse($result)) {
                $confirmedData[] = $orderData;
                continue;
            }

            $summary['failed']++;

            if (ReviCurlModel::classifyLastResponse($result) === ReviCurlModel::RESPONSE_RATE_LIMITED) {
                $summary['status'] = 'deferred';
                $summary['pause_reason'] = 'rate_limited';

                return;
            }

            if (ReviCurlModel::isPermanentPayloadRejection($result)) {
                $quarantined = $this->registerOrderPermanentFailure(
                    $orderData['id_external_order'],
                    isset($orderData['_revi_id_shop']) ? (int) $orderData['_revi_id_shop'] : (int) $idShop,
                    'orders HTTP ' . ReviCurlModel::getLastHttpStatus() . ' rechazo individual tras fallo del lote'
                );
                if ($quarantined) {
                    $summary['quarantined']++;
                }
            }
            // Transitorio: queda pendiente sin castigo y se sigue con el resto.
        }
    }

    /**
     * Persiste una transición append-only con revision monotona por pedido.
     *
     * $coveringStatuses (support #8023): si el ultimo evento registrado del
     * pedido ya tiene este estado con una de esas entregas, no se añade otro
     * y devuelve true. Null = añadir siempre (muestra shadow). $liveOnly: un
     * evento backfill no cubre (Revi no abre invitaciones con backfill). Ver
     * isOrderSourceStateCovered().
     */
    private function queueAndSendOrderSourceState($idOrder, $idShop, $idStatus, $syncMode, $sourceUpdatedAt = null, $sendNow = true, $coveringStatuses = null, $liveOnly = false)
    {
        if (empty($idOrder) || empty($idShop) || $idStatus === null || $idStatus === '') {
            return false;
        }

        $sourceUpdatedAt = $sourceUpdatedAt ? date('Y-m-d H:i:s', strtotime($sourceUpdatedAt)) : date('Y-m-d H:i:s');
        $syncMode = in_array($syncMode, array('live', 'backfill', 'manual'), true) ? $syncMode : 'live';
        $db = Db::getInstance();
        $lockName = 'revi_source_order_' . (int) $idShop . '_' . (int) $idOrder;
        if ((int) $db->getValue("SELECT GET_LOCK('" . pSQL($lockName) . "', 2)", false) !== 1) {
            ReviLogger::warning('Unable to acquire order source append lock', array('id_order' => (int) $idOrder, 'id_shop' => (int) $idShop));
            return false;
        }

        // Live producers may resume after slower HTTP or another hook. Read the
        // authoritative shop row while holding the same lock that assigns the
        // revision, so an older snapshot can never receive a later revision.
        if ($syncMode === 'live') {
            $authoritative = $db->getRow(
                'SELECT current_state, date_upd FROM `' . _DB_PREFIX_ . 'orders`
                WHERE id_order = ' . (int) $idOrder . ' AND id_shop = ' . (int) $idShop,
                false
            );
            if (!empty($authoritative) && isset($authoritative['current_state'])) {
                $idStatus = (int) $authoritative['current_state'];
                if (!empty($authoritative['date_upd'])) {
                    $sourceUpdatedAt = date('Y-m-d H:i:s', strtotime($authoritative['date_upd']));
                }
            }
        }
        // Bajo el mismo lock que asigna revisiones: un productor concurrente
        // no puede colar entre la comprobacion y el INSERT otro estado.
        if (is_array($coveringStatuses) && $this->isOrderSourceStateCovered($idOrder, $idShop, $idStatus, $coveringStatuses, $liveOnly)) {
            $db->getValue("SELECT RELEASE_LOCK('" . pSQL($lockName) . "')", false);

            return true;
        }
        $sql = 'INSERT INTO `' . _DB_PREFIX_ . 'revi_order_source_sequences`
            (`id_order`, `id_shop`, `revision`, `updated_at`)
            VALUES (' . (int) $idOrder . ', ' . (int) $idShop . ", LAST_INSERT_ID(1), '" . pSQL(date('Y-m-d H:i:s')) . "')
            ON DUPLICATE KEY UPDATE
                revision = LAST_INSERT_ID(revision + 1),
                updated_at = VALUES(updated_at)";
        if (!$db->execute($sql)) {
            $db->getValue("SELECT RELEASE_LOCK('" . pSQL($lockName) . "')", false);
            ReviLogger::error('Unable to persist order source outbox event', array('id_order' => (int) $idOrder, 'id_shop' => (int) $idShop));
            return false;
        }

        $revision = (int) $db->Insert_ID();
        if ($revision <= 0) {
            $db->getValue("SELECT RELEASE_LOCK('" . pSQL($lockName) . "')", false);
            ReviLogger::error('Unable to reserve order source revision', array('id_order' => (int) $idOrder, 'id_shop' => (int) $idShop));
            return false;
        }

        $inserted = $db->execute(
            'INSERT INTO `' . _DB_PREFIX_ . 'revi_order_source_events`
            (`id_order`, `id_shop`, `revision`, `source_status`, `source_updated_at`, `sync_mode`, `delivery_status`, `created_at`)
            VALUES (' . (int) $idOrder . ', ' . (int) $idShop . ', ' . (int) $revision . ', ' . (int) $idStatus . ", '" . pSQL($sourceUpdatedAt) . "', '" . pSQL($syncMode) . "', 'pending', '" . pSQL(date('Y-m-d H:i:s')) . "')"
        );
        if (!$inserted) {
            $db->getValue("SELECT RELEASE_LOCK('" . pSQL($lockName) . "')", false);
            ReviLogger::error('Unable to append order source event', array('id_order' => (int) $idOrder, 'id_shop' => (int) $idShop, 'revision' => $revision));
            return false;
        }
        $eventId = (int) $db->Insert_ID();
        $db->getValue("SELECT RELEASE_LOCK('" . pSQL($lockName) . "')", false);

        if (!$sendNow) {
            return true;
        }

        return $this->sendQueuedOrderSourceState($eventId);
    }

    private function sendQueuedOrderSourceState($eventId)
    {
        $item = $this->prepareSourceEvent($eventId);

        return $item && $this->sendSourceEvent($item);
    }

    private function prepareSourceEvent($eventId)
    {
        $db = Db::getInstance();
        $event = $db->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'revi_order_source_events` WHERE id_event = ' . (int) $eventId,
            false
        );
        if (empty($event) || $event['delivery_status'] !== 'pending') {
            return false;
        }
        $idOrder = (int) $event['id_order'];
        $idShop = (int) $event['id_shop'];
        $revision = (int) $event['revision'];
        $idStatus = (int) $event['source_status'];
        $sourceUpdatedAt = $event['source_updated_at'];
        $syncMode = $event['sync_mode'];
        // FIFO por pedido: una revision posterior nunca adelanta a una previa
        // que siga pendiente (incluido su backoff). Esto evita que un estado
        // antiguo pueda ser rebased por encima del snapshot mas reciente.
        $hasEarlierPending = (int) $db->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'revi_order_source_events`
             WHERE id_order = ' . $idOrder . ' AND id_shop = ' . $idShop . '
               AND delivery_status = \'pending\' AND revision < ' . $revision,
            false
        );
        if ($hasEarlierPending > 0) {
            return false;
        }
        // Reloj de invitacion: fecha real de entrada en el estado reportado
        // (metadato; Revi calcula el plazo con su ledger y su politica).
        $stateChangedAt = $this->getOrderStateChangedAt($idOrder, $idStatus);
        $sourcePayload = array(
            'order_id' => (string) $idOrder,
            'event_id' => 'prestashop:' . (int) $idShop . ':' . (string) $idOrder . ':' . (int) $revision,
            'revision' => (int) $revision,
            'source_updated_at' => gmdate('c', strtotime($sourceUpdatedAt)),
            'states' => array('order' => (string) $idStatus),
            'tags' => array(),
            'sync_mode' => $syncMode,
        );
        if (!empty($stateChangedAt)) {
            $sourcePayload['state_changed_at'] = $stateChangedAt;
        }

        return array('event' => $event, 'payload' => $sourcePayload);
    }

    protected function postSourceState($shop, array $payload)
    {
        $curl = new ReviCurlModel($shop);

        return $curl->reviCURL('orderSourceState', 'POST', $payload);
    }

    private function sendSourceEvent(array $item)
    {
        $shop = (int) $item['event']['id_shop'];
        $clock = ReviCurlModel::getWorkBudget();
        $started = $clock ? $clock->now() : null;
        $result = $this->postSourceState($shop, $item['payload']);
        $status = (int) ReviCurlModel::getLastHttpStatus();
        $success = $status === 200 && $this->isSuccessfulApiResponse($result);
        if ($success && $clock && !isset($this->sourceBatchLimits[$shop])
            && isset($result->source_batch_limit) && is_int($result->source_batch_limit) && $result->source_batch_limit >= 2) {
            $this->sourceBatchLimits[$shop] = min(5, $result->source_batch_limit);
        }
        if ($success && $clock) {
            $this->sourceEventSeconds[$shop] = max(0.05, $clock->now() - $started);
        }

        return $this->applySourceResult($item['event'], $status, ReviCurlModel::getLastDecodedBody(), $success);
    }

    private function applySourceResult(array $event, $httpStatus, $body, $success, $batch = false)
    {
        $eventId = (int) $event['id_event'];
        $idOrder = (int) $event['id_order'];
        $idShop = (int) $event['id_shop'];
        $revision = (int) $event['revision'];
        if (!$success) {
            if (!$batch && in_array(ReviCurlModel::getPauseReason(), array('time_budget', 'time_slice', 'budget'), true)) {
                return false;
            }
            $attempt = (int) $event['attempt_count'] + 1;
            $delay = min(1440, (int) pow(2, min(10, $attempt)) * 5);
            $errorCode = is_object($body) && isset($body->error_code) ? (string) $body->error_code : 'http_' . $httpStatus;
            if ($httpStatus === 404 && $errorCode === 'order_not_found') {
                // El contrato legacy no sincronizaba todos los estados. Un
                // snapshot histórico puede pertenecer legítimamente a un
                // pedido inexistente en Revi: queda trazado como terminal y no
                // bloquea ni se reintenta. Si el pedido se sincroniza después,
                // sendOrder crea una revisión nueva y autoritativa.
                $ignored = Db::getInstance()->execute(
                    'UPDATE `' . _DB_PREFIX_ . 'revi_order_source_events`
                    SET attempt_count = ' . (int) $attempt . ', next_attempt_at = NULL,
                        last_http_status = 404, last_error = \'order_not_found\',
                        delivery_status = \'ignored\', sent_at = \'' . pSQL(date('Y-m-d H:i:s')) . '\'
                    WHERE id_event = ' . (int) $eventId . ' AND delivery_status = \'pending\''
                );
                if ($ignored) {
                    ReviLogger::info('Order source state ignored because the legacy order does not exist remotely', array(
                        'id_order' => $idOrder,
                        'id_shop' => $idShop,
                        'revision' => $revision,
                    ));
                }

                return (bool) $ignored;
            }
            if ($httpStatus === 409 && is_object($body) && isset($body->current_revision)) {
                $rebased = $this->rebasePendingOrderSourceEvents($idOrder, $idShop, (int) $body->current_revision);
                ReviLogger::warning($rebased ? 'Order source revisions rebased after conflict' : 'Order source rebase deferred after conflict', array(
                    'id_order' => $idOrder,
                    'id_shop' => $idShop,
                    'remote_revision' => (int) $body->current_revision,
                ));
                return false;
            }
            $permanentPayload = in_array($httpStatus, array(400, 422), true);
            $deliveryStatus = ($permanentPayload && $attempt >= 3) ? 'quarantined' : 'pending';
            Db::getInstance()->execute(
                'UPDATE `' . _DB_PREFIX_ . 'revi_order_source_events`
                SET attempt_count = ' . (int) $attempt . ',
                    next_attempt_at = ' . ($deliveryStatus === 'pending' ? "'" . pSQL(date('Y-m-d H:i:s', time() + $delay * 60)) . "'" : 'NULL') . ',
                    last_http_status = ' . ($httpStatus > 0 ? (int) $httpStatus : 'NULL') . ",
                    last_error = '" . pSQL(substr($errorCode, 0, 255)) . "',
                    delivery_status = '" . pSQL($deliveryStatus) . "'
                WHERE id_event = " . (int) $eventId . " AND delivery_status = 'pending'"
            );
            ReviLogger::warning('Order source state kept pending for reconciliation', array(
                'id_order' => (int) $idOrder,
                'id_shop' => (int) $idShop,
                'revision' => (int) $revision,
                'http_status' => $httpStatus,
            ));
            return false;
        }

        return (bool) Db::getInstance()->execute(
            'UPDATE `' . _DB_PREFIX_ . 'revi_order_source_events`
            SET delivery_status = \'sent\', sent_at = \'' . pSQL(date('Y-m-d H:i:s')) . '\', next_attempt_at = NULL
            WHERE id_event = ' . (int) $eventId . ' AND delivery_status = \'pending\''
        );
    }

    private function sourceBatchSize($shop)
    {
        $clock = ReviCurlModel::getWorkBudget();
        if (!$clock || empty($this->sourceBatchLimits[$shop])) {
            return 1;
        }
        // Fit the current cron/AJAX slice and the owner's four-second soft limit.
        $seconds = min(4, $clock->remaining());
        $byTime = (int) floor($seconds / (1.2 * $this->sourceEventSeconds[$shop]));

        return max(1, min($this->sourceBatchLimits[$shop], ReviCurlModel::availableSyncUnits(), $byTime));
    }

    private function drainSourceRows(array $rows)
    {
        $sent = 0;
        $cursor = 0;
        while ($cursor < count($rows) && !ReviCurlModel::shouldPauseSync() && !ReviCurlModel::getLastRateLimitFailure()) {
            $shop = (int) $rows[$cursor]['id_shop'];
            $items = array();
            $orders = array();
            while ($cursor < count($rows) && count($items) < $this->sourceBatchSize($shop)) {
                $row = $rows[$cursor];
                // Flush before the next revision of an order. Its FIFO check
                // must see the actual outcome (including rebase or backoff).
                if ((int) $row['id_shop'] !== $shop || isset($orders[$row['id_order']]) || ReviCurlModel::shouldPauseSync()) {
                    break;
                }
                ++$cursor;
                $item = $this->prepareSourceEvent($row['id_event']);
                if ($item) {
                    $orders[$row['id_order']] = true;
                    $items[] = $item;
                }
            }
            if (!$items || ReviCurlModel::shouldPauseSync()) {
                continue;
            }
            if (count($items) === 1) {
                if ($this->sendSourceEvent($items[0])) {
                    ++$sent;
                    ReviCurlModel::confirmSyncProgress();
                }
                continue;
            }
            $sent += $this->sendSourceBatch($shop, $items);
        }

        return $sent;
    }

    private function validSourcePrefix($result, array $items)
    {
        if (ReviCurlModel::getLastHttpStatus() !== 200 || !is_object($result)
            || !isset($result->success, $result->results) || $result->success !== true
            || !is_array($result->results) || count($result->results) > count($items)) {
            return false;
        }
        foreach ($result->results as $i => $ack) {
            if (!is_object($ack) || !isset($ack->event_id, $ack->status, $ack->body->success)
                || !isset($items[$i]) || $ack->event_id !== $items[$i]['payload']['event_id']) {
                return false;
            }
            $body = $ack->body;
            if ($ack->status === 200 && $body->success === true && isset($body->data) && is_object($body->data)
                && count((array) $body->data) > 0) {
                continue;
            }
            if ($body->success !== false || !isset($body->error_code) || !is_string($body->error_code)
                || !(($ack->status === 404 && $body->error_code === 'order_not_found')
                    || ($ack->status === 409 && isset($body->current_revision)
                        && is_int($body->current_revision) && $body->current_revision >= 0))) {
                return false;
            }
        }

        return true;
    }

    private function sendSourceBatch($shop, array $items)
    {
        $events = array();
        foreach ($items as $item) {
            $events[] = $item['payload'];
        }
        $json = json_encode($events);
        $clock = ReviCurlModel::getWorkBudget();
        if ($json === false || strlen($json) > 32768 || count($items) > $this->sourceBatchSize($shop)) {
            // Preparation took longer than expected. Reconsider one at a time.
            $this->sourceBatchLimits[$shop] = 0;
            return $this->drainSourceRows(array_map(function ($item) {
                return $item['event'];
            }, $items));
        }
        $started = $clock->now();
        $result = $this->postSourceState($shop, array('events_json' => $json));
        if (!$this->validSourcePrefix($result, $items) || !$result->results) {
            // No per-event backoff or quarantine for a transport/envelope error.
            // The durable rows retain their IDs for deduplicated replay.
            $this->sourceBatchLimits[$shop] = 0;
            return 0;
        }
        $count = count($result->results);
        $this->sourceEventSeconds[$shop] = max(0.05, ($clock->now() - $started) / $count);
        if ($count < count($items)) {
            $this->sourceBatchLimits[$shop] = $count;
        }
        $sent = 0;
        foreach ($result->results as $i => $ack) {
            if ($this->applySourceResult($items[$i]['event'], $ack->status, $ack->body, $ack->status === 200, true)) {
                ++$sent;
                ReviCurlModel::confirmSyncProgress();
            }
        }

        return $sent;
    }

    /**
     * Con $onlyConfirmedOrders solo drena eventos de pedidos que Revi ya conoce
     * (revi_orders.status = 1). Lo usa el drenaje prioritario del cron: un
     * evento de un pedido aun no enviado acaba en order_not_found y gastaria el
     * presupuesto que necesita ese mismo pedido en el lote siguiente.
     */
    public function reconcileOrderSourceStates($limit = 100, $onlyConfirmedOrders = false)
    {
        if (ReviCurlModel::shouldPauseSync()) {
            return 0;
        }
        // 8.0.4: las primeras instalaciones 8.0.x pudieron recibir 422 porque
        // el transporte form omitía tags=[] en plataformas sin etiquetas. El
        // servidor ya interpreta la ausencia como una lista vacía. Conservamos
        // esos intentos append-only como superseded y repair... crea después un
        // snapshot autoritativo actual; nunca se reenvía el estado obsoleto.
        $this->recoverTagsOptionalContractQuarantine();
        // 8.0.5 empezó a distinguir el 404 contractual order_not_found del
        // 404 genérico. Adelantamos una sola vez los reintentos antiguos que
        // quedaron con backoff antes de que el servidor devolviera ese código.
        // El reintento sigue siendo fail-closed: solo el body estructurado lo
        // vuelve terminal; un proxy/WAF que devuelva 404 genérico permanece
        // pending con un nuevo backoff.
        $this->recoverLegacyOrderNotFoundRetries();
        // Antes de gastar peticiones: los snapshots que solo repiten el estado
        // anterior no aportan nada a Revi (support #8023).
        $this->supersedeRedundantPendingOrderSourceEvents(self::REDUNDANT_SOURCE_EVENTS_PER_RUN);
        $this->lastOrderSourceDiagnostics['sample_queued'] = $this->ensureMigrationShadowSample(min(25, max(1, (int) $limit)));
        // Recupera hooks que no pudieron reservar el advisory lock o
        // instalaciones que estuvieron desconectadas. Solo añade snapshots
        // que no tienen ya un evento igual o mas reciente.
        $this->repairOrderSourceSnapshotGaps($limit);
        $eventsTable = '`' . _DB_PREFIX_ . 'revi_order_source_events`';
        // Con cuentas Revi propias, cada run drena solo los eventos de SUS tiendas: los
        // de otra cuenta los envia su propio cron (y pueden ser de una cuenta
        // desconectada). Sin ellas el drenaje historico no filtra por tienda.
        $accountShopIds = ReviGeneralModel::getAccountSelectedShopIds();
        $pendingShopFilter = $accountShopIds === null
            ? ''
            : ' AND id_shop IN (' . implode(',', array_map('intval', $accountShopIds)) . ')';
        $confirmedOrderFilter = $onlyConfirmedOrders
            ? ' AND EXISTS (
                    SELECT 1 FROM `' . _DB_PREFIX_ . 'revi_orders` RO
                    WHERE RO.id_order = S.id_order AND RO.id_shop = S.id_shop AND RO.status = 1
                )'
            : '';
        if ($this->checkoutQueueExists()) {
            $confirmedOrderFilter .= ' AND NOT EXISTS (SELECT 1 FROM `' . _DB_PREFIX_ . 'revi_checkout_queue` Q
                WHERE Q.id_shop = S.id_shop AND Q.id_order = S.id_order AND Q.needs_order = 1
                  AND ' . $this->checkoutQueueScopeSql() . ')';
        }
        $rows = Db::getInstance()->executeS(
            'SELECT E.id_event, E.id_shop, E.id_order
             FROM ' . $eventsTable . ' E
             INNER JOIN (
                SELECT id_shop, id_order,
                       MAX(CASE WHEN sync_mode = \'live\' THEN 1 ELSE 0 END) AS has_live,
                       MAX(source_updated_at) AS priority_updated_at
                FROM ' . $eventsTable . ' S
                WHERE delivery_status = \'pending\'
                  AND (next_attempt_at IS NULL OR next_attempt_at <= NOW())' . $pendingShopFilter . $confirmedOrderFilter . '
                GROUP BY id_shop, id_order
             ) P ON P.id_shop = E.id_shop AND P.id_order = E.id_order
             WHERE E.delivery_status = \'pending\'
               AND (E.next_attempt_at IS NULL OR E.next_attempt_at <= NOW())
             ORDER BY P.has_live DESC, P.priority_updated_at DESC,
                      E.id_shop ASC, E.id_order DESC, E.revision ASC, E.id_event ASC
             LIMIT ' . max(1, (int) $limit)
        );
        $sent = $this->drainSourceRows(is_array($rows) ? $rows : array());

        $stored = json_decode((string) ReviGeneralModel::getConfig('REVI_ORDER_SOURCE_SHADOW_SAMPLE'), true);
        $this->lastOrderSourceDiagnostics['sample_total'] = is_array($stored) && isset($stored['orders']) && is_array($stored['orders'])
            ? count(array_unique($stored['orders'])) : 0;
        $this->lastOrderSourceDiagnostics['events_sent'] = $sent;
        $this->lastOrderSourceDiagnostics['events_blocked'] = $this->countPendingSourceEvents();
        // Mismo alcance que el SELECT del drenaje: lo que este run aun podria
        // enviar. Los eventos en backoff o cuarentena no avanzan repitiendo
        // ciclos; los retoma el cron cuando vence su next_attempt_at. Tampoco
        // cuenta una revision retenida por el guard FIFO de
        // sendQueuedOrderSourceState(): espera a una previa del mismo pedido
        // que sigue pending (normalmente en backoff).
        $this->lastOrderSourceDiagnostics['events_retryable'] = (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM ' . $eventsTable . ' S
             WHERE S.delivery_status = \'pending\'
               AND (S.next_attempt_at IS NULL OR S.next_attempt_at <= NOW())
               AND NOT EXISTS (
                    SELECT 1 FROM ' . $eventsTable . ' EP
                    WHERE EP.id_order = S.id_order AND EP.id_shop = S.id_shop
                      AND EP.delivery_status = \'pending\' AND EP.revision < S.revision
               )' . $pendingShopFilter . $confirmedOrderFilter,
            false
        );

        return $sent;
    }

    /** Count the durable outbox, including rows in backoff and quarantine. */
    public function countPendingSourceEvents()
    {
        $selectedShops = $this->getSelectedShopIds();
        return (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'revi_order_source_events`
             WHERE delivery_status IN (\'pending\', \'quarantined\')
               AND id_shop IN (' . implode(',', array_map('intval', $selectedShops)) . ')',
            false
        );
    }

    private function recoverLegacyOrderNotFoundRetries()
    {
        $marker = 'REVI_ORDER_SOURCE_ORDER_NOT_FOUND_RECOVERY_V1';
        if ((string) ReviGeneralModel::getConfig($marker) === '1') {
            return true;
        }

        $selectedShops = $this->getSelectedShopIds();
        if (empty($selectedShops)) {
            return false;
        }

        $recovered = Db::getInstance()->execute(
            'UPDATE `' . _DB_PREFIX_ . 'revi_order_source_events`
             SET next_attempt_at = NOW()
             WHERE delivery_status = \'pending\'
               AND last_http_status = 404
               AND last_error = \'http_404\'
               AND id_shop IN (' . implode(',', array_map('intval', $selectedShops)) . ')'
        );
        if (!$recovered) {
            return false;
        }

        ReviGeneralModel::setConfig($marker, '1');

        return true;
    }

    private function recoverTagsOptionalContractQuarantine()
    {
        $marker = 'REVI_ORDER_SOURCE_TAGS_OPTIONAL_RECOVERY_V1';
        if ((string) ReviGeneralModel::getConfig($marker) === '1') {
            return true;
        }

        $selectedShops = $this->getSelectedShopIds();
        if (empty($selectedShops)) {
            return false;
        }

        $recovered = Db::getInstance()->execute(
            'UPDATE `' . _DB_PREFIX_ . 'revi_order_source_events`
             SET delivery_status = \'superseded\', next_attempt_at = NULL,
                 last_error = \'superseded_after_tags_optional_contract\'
             WHERE delivery_status = \'quarantined\'
               AND last_http_status = 422
               AND last_error = \'http_422\'
               AND id_shop IN (' . implode(',', array_map('intval', $selectedShops)) . ')'
        );
        if (!$recovered) {
            return false;
        }

        ReviGeneralModel::setConfig($marker, '1');

        return true;
    }

    public function getLastOrderSourceDiagnostics()
    {
        return $this->lastOrderSourceDiagnostics;
    }

    /**
     * Recupera una instalacion restaurada o un timeout confirmado por 409 sin
     * mutar el historico: los eventos viejos quedan superseded y se crean
     * copias append-only con revisiones posteriores a la autoridad remota.
     */
    private function rebasePendingOrderSourceEvents($idOrder, $idShop, $remoteRevision)
    {
        $db = Db::getInstance();
        $lockName = 'revi_source_order_' . (int) $idShop . '_' . (int) $idOrder;
        if ((int) $db->getValue("SELECT GET_LOCK('" . pSQL($lockName) . "', 2)", false) !== 1) {
            return false;
        }
        try {
            if (!$db->execute('START TRANSACTION')) {
                $db->getValue("SELECT RELEASE_LOCK('" . pSQL($lockName) . "')", false);
                return false;
            }
            $latestPending = $db->getRow(
                'SELECT * FROM `' . _DB_PREFIX_ . 'revi_order_source_events`
                WHERE id_order = ' . (int) $idOrder . '
                  AND id_shop = ' . (int) $idShop . "
                  AND delivery_status = 'pending'
                ORDER BY revision DESC, id_event DESC",
                false
            );
            if (empty($latestPending)) {
                $db->execute('COMMIT');
                $db->getValue("SELECT RELEASE_LOCK('" . pSQL($lockName) . "')", false);
                return true;
            }
            $authoritative = $db->getRow(
                'SELECT current_state, date_upd FROM `' . _DB_PREFIX_ . 'orders`
                 WHERE id_order = ' . (int) $idOrder . ' AND id_shop = ' . (int) $idShop,
                false
            );
            $sourceStatus = !empty($authoritative) && isset($authoritative['current_state'])
                ? (int) $authoritative['current_state'] : (int) $latestPending['source_status'];
            $sourceUpdatedAt = !empty($authoritative['date_upd'])
                ? $authoritative['date_upd'] : $latestPending['source_updated_at'];
            $localRevision = (int) $db->getValue(
                'SELECT revision FROM `' . _DB_PREFIX_ . 'revi_order_source_sequences`
                WHERE id_order = ' . (int) $idOrder . ' AND id_shop = ' . (int) $idShop,
                false
            );
            $next = max((int) $remoteRevision, $localRevision) + 1;
            if (!$db->execute(
                'UPDATE `' . _DB_PREFIX_ . 'revi_order_source_events`
                 SET delivery_status = \'superseded\', last_http_status = 409,
                     last_error = \'rebased_after_remote_conflict\'
                 WHERE id_order = ' . (int) $idOrder . ' AND id_shop = ' . (int) $idShop . "
                   AND delivery_status = 'pending'"
            ) || !$db->execute(
                'INSERT INTO `' . _DB_PREFIX_ . 'revi_order_source_events`
                (`id_order`, `id_shop`, `revision`, `source_status`, `source_updated_at`, `sync_mode`, `delivery_status`, `created_at`)
                VALUES (' . (int) $idOrder . ', ' . (int) $idShop . ', ' . (int) $next . ', ' . $sourceStatus . ", '" . pSQL($sourceUpdatedAt) . "', '" . pSQL($latestPending['sync_mode']) . "', 'pending', '" . pSQL(date('Y-m-d H:i:s')) . "')"
            )) {
                $db->execute('ROLLBACK');
                $db->getValue("SELECT RELEASE_LOCK('" . pSQL($lockName) . "')", false);
                return false;
            }
            if (!$db->execute(
                'INSERT INTO `' . _DB_PREFIX_ . 'revi_order_source_sequences` (`id_order`, `id_shop`, `revision`, `updated_at`)
                VALUES (' . (int) $idOrder . ', ' . (int) $idShop . ', ' . (int) $next . ", '" . pSQL(date('Y-m-d H:i:s')) . "')
                ON DUPLICATE KEY UPDATE revision = GREATEST(revision, VALUES(revision)), updated_at = VALUES(updated_at)"
            )) {
                $db->execute('ROLLBACK');
                $db->getValue("SELECT RELEASE_LOCK('" . pSQL($lockName) . "')", false);
                return false;
            }

            $db->execute('COMMIT');
            $db->getValue("SELECT RELEASE_LOCK('" . pSQL($lockName) . "')", false);
            return true;
        } catch (Exception $e) {
            $db->execute('ROLLBACK');
            $db->getValue("SELECT RELEASE_LOCK('" . pSQL($lockName) . "')", false);
            ReviLogger::error('Order source rebase failed', array('error' => $e->getMessage()));
            return false;
        }
    }

    /**
     * Descubre gradualmente todo el historico local sin abrir invitaciones. Un
     * pedido deja de salir del selector al existir su primer evento backfill.
     */
    public function backfillOrderSourceStates($limit = 100)
    {
        $selectedShops = $this->getSelectedShopIds();
        $sql = 'SELECT O.id_order, O.id_shop, O.current_state, O.date_upd
            FROM `' . _DB_PREFIX_ . 'orders` O
            WHERE NOT ' . $this->getOrderSourceCoveredSql(self::$sourceStatesRecorded);
        if (!empty($selectedShops)) {
            $sql .= ' AND O.id_shop IN (' . implode(',', array_map('intval', $selectedShops)) . ')';
        }
        $sql .= ' ORDER BY O.id_order ASC LIMIT ' . max(1, (int) $limit);
        $rows = Db::getInstance()->executeS($sql);
        foreach ((array) $rows as $row) {
            if (!$this->queueAndSendOrderSourceState(
                $row['id_order'], $row['id_shop'], $row['current_state'], 'backfill', $row['date_upd'], false,
                self::$sourceStatesRecorded
            )) {
                break;
            }
        }

        return count((array) $rows);
    }

    private function requestOrderSourceBackfillRecompute()
    {
        $selectedShops = $this->getSelectedShopIds();
        sort($selectedShops);
        $shopPredicate = ' AND O.id_shop IN (' . implode(',', array_map('intval', $selectedShops)) . ')';
        $eventShopPredicate = ' AND E.id_shop IN (' . implode(',', array_map('intval', $selectedShops)) . ')';
        $pending = (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'revi_order_source_events`
            WHERE delivery_status IN (\'pending\', \'quarantined\')' .
            str_replace('E.', '', $eventShopPredicate)
        );
        if ($pending > 0) {
            return false;
        }
        $uncovered = (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'orders` O
             WHERE NOT ' . $this->getOrderSourceCoveredSql(array('sent', 'ignored')) . $shopPredicate
        );
        if ($uncovered > 0) {
            return false;
        }
        $coverage = Db::getInstance()->getRow(
            'SELECT MIN(O.date_upd) AS covered_from, MAX(O.date_upd) AS covered_until,
                    MAX(O.id_order) AS source_cursor, COUNT(*) AS total
             FROM `' . _DB_PREFIX_ . 'orders` O WHERE 1=1' . $shopPredicate
        );
        if (empty($coverage)) {
            return false;
        }
        if ((int) $coverage['total'] < 1) {
            $coverage = array(
                'covered_from' => date('Y-m-d H:i:s'),
                'covered_until' => date('Y-m-d H:i:s'),
                'source_cursor' => '0',
                'total' => 0,
            );
        }
        $apiBinding = hash('sha256',
            (string) ReviGeneralModel::getConfig('REVI_API_KEY') . '|' . implode(',', $selectedShops) . '|' .
            (string) $coverage['covered_from'] . '|' . (string) $coverage['covered_until'] . '|' .
            (string) $coverage['source_cursor'] . '|' . (string) $coverage['total']
        );
        if ((string) ReviGeneralModel::getConfig('REVI_ORDER_SOURCE_BACKFILL_REQUESTED') === $apiBinding) {
            return true;
        }
        $key = 'prestashop-source-backfill:' . hash('sha256',
            (string) ReviGeneralModel::getConfig('REVI_API_KEY') . '|' .
            implode(',', $selectedShops) . '|' .
            (string) $coverage['covered_from'] . '|' . (string) $coverage['covered_until'] . '|' .
            (string) $coverage['source_cursor'] . '|' . (string) $coverage['total']
        );
        $curlModel = new ReviCurlModel($this->getContextShopId());
        $result = $curlModel->reviCURL('orderSourceBackfill', 'POST', array(
            'idempotency_key' => $key,
            'covered_from' => gmdate('c', strtotime($coverage['covered_from'])),
            'covered_until' => gmdate('c', strtotime($coverage['covered_until'])),
            'source_cursor' => (string) $coverage['source_cursor'],
        ));
        if ($this->isSuccessfulApiResponse($result)) {
            ReviGeneralModel::setConfig('REVI_ORDER_SOURCE_BACKFILL_REQUESTED', $apiBinding);
            return true;
        }

        return false;
    }

    /**
     * Publica una muestra durable de pedidos actuales cuando la conexion entra
     * en shadow. Los eventos historicos del outbox pueden constar como enviados
     * antes de que UGC empezase a conservarlos; por eso esta muestra crea una
     * revision nueva sin modificar el estado fuente ni tocar el flujo 0/1/2.
     *
     * El progreso se guarda por API key y multitienda tras cada pedido para que
     * un timeout o una ejecucion concurrente no repita los pedidos ya muestreados.
     */
    private function ensureMigrationShadowSample($limit)
    {
        $this->lastOrderSourceDiagnostics['sample_exhausted'] = false;
        if ((string) ReviGeneralModel::getConfig('REVI_INVITATION_CONTROL_MODE') !== 'migrating') {
            $this->lastOrderSourceDiagnostics['sample_exhausted'] = true;
            return 0;
        }

        $selectedShops = $this->getSelectedShopIds();
        sort($selectedShops);
        $binding = hash('sha256',
            (string) ReviGeneralModel::getConfig('REVI_API_KEY') . '|' .
            implode(',', $selectedShops) . '|order-source-shadow-v1'
        );
        $stored = json_decode((string) ReviGeneralModel::getConfig('REVI_ORDER_SOURCE_SHADOW_SAMPLE'), true);
        // No es un secreto: solo invalida el checkpoint si cambia la cuenta o
        // el alcance de tiendas. La comparacion directa conserva PHP 5.4.
        if (!is_array($stored) || !isset($stored['binding']) || $binding !== (string) $stored['binding']) {
            $stored = array('binding' => $binding, 'orders' => array());
        }
        $sampled = array();
        foreach ((array) $stored['orders'] as $identity) {
            if (is_string($identity) && preg_match('/^\d+:\d+$/', $identity)) {
                $sampled[$identity] = true;
            }
        }
        $target = 25;
        if (count($sampled) >= $target) {
            $this->lastOrderSourceDiagnostics['sample_exhausted'] = true;
            return 0;
        }

        $rows = Db::getInstance()->executeS(
            'SELECT O.id_order, O.id_shop, O.current_state, O.date_upd
             FROM `' . _DB_PREFIX_ . 'orders` O
             WHERE O.id_shop IN (' . implode(',', array_map('intval', $selectedShops)) . ')
             ORDER BY O.date_upd DESC, O.id_order DESC
             LIMIT ' . max($target * 4, (int) $limit)
        );
        $queued = 0;
        // Solo un corte por el limite del lote deja candidatos sin revisar; si
        // el recorrido termina por falta de filas, una tienda con menos de 25
        // pedidos (o con pedidos sin estado) ya no puede ampliar la muestra.
        $stoppedByBatchLimit = false;
        foreach ((array) $rows as $row) {
            if (count($sampled) >= $target) {
                break;
            }
            if ($queued >= max(1, (int) $limit)) {
                $stoppedByBatchLimit = true;
                break;
            }
            $identity = (int) $row['id_shop'] . ':' . (int) $row['id_order'];
            if (isset($sampled[$identity])) {
                continue;
            }
            if (!$this->queueAndSendOrderSourceState(
                $row['id_order'], $row['id_shop'], $row['current_state'], 'live', $row['date_upd'], false
            )) {
                continue;
            }
            $sampled[$identity] = true;
            ++$queued;
            ReviGeneralModel::setConfig('REVI_ORDER_SOURCE_SHADOW_SAMPLE', json_encode(array(
                'binding' => $binding,
                'orders' => array_keys($sampled),
            )));
        }
        $this->lastOrderSourceDiagnostics['sample_exhausted'] = count($sampled) >= $target || !$stoppedByBatchLimit;

        return $queued;
    }

    /** Repara snapshots actuales que ningun hook consiguio persistir. */
    private function repairOrderSourceSnapshotGaps($limit)
    {
        $selectedShops = $this->getSelectedShopIds();
        $rows = Db::getInstance()->executeS(
            'SELECT O.id_order, O.id_shop, O.current_state, O.date_upd
             FROM `' . _DB_PREFIX_ . 'orders` O
             WHERE O.id_shop IN (' . implode(',', array_map('intval', $selectedShops)) . ')
               AND NOT ' . $this->getOrderSourceCoveredSql(self::$sourceStatesRecorded) . '
             ORDER BY O.date_upd DESC, O.id_order DESC
             LIMIT ' . max(1, (int) $limit)
        );
        foreach ((array) $rows as $row) {
            $this->queueAndSendOrderSourceState(
                $row['id_order'], $row['id_shop'], $row['current_state'], 'live', $row['date_upd'], false,
                self::$sourceStatesRecorded
            );
        }

        return count((array) $rows);
    }

    /**
     * Support #8023: ¿ya consta este estado del pedido? Si: el ultimo evento
     * registrado (por revision) tiene el mismo estado, su entrega esta en
     * $coveringStatuses y el historial no muestra otro estado registrado
     * despues de crearse el evento (A -> B -> A sin evento de B se vuelve a
     * comunicar). Se compara con created_at y no con source_updated_at (copia
     * de date_upd): la fila de historial de una transicion se inserta despues
     * de actualizar el pedido. Repetir el estado no aporta nada a Revi: su
     * reloj de invitacion no se mueve por un evento que repite el estado
     * (revi.laravel.ugc/_docs/order-invitation-clock.md) y state_changed_at se
     * recalcula del historial al enviar.
     */
    private function isOrderSourceStateCovered($idOrder, $idShop, $idStatus, array $coveringStatuses, $liveOnly = false)
    {
        $db = Db::getInstance();
        $latest = $db->getRow(
            'SELECT source_status, delivery_status, sync_mode, created_at
             FROM `' . _DB_PREFIX_ . 'revi_order_source_events`
             WHERE id_order = ' . (int) $idOrder . ' AND id_shop = ' . (int) $idShop . '
               AND delivery_status IN (' . $this->quoteSqlList(self::$sourceStatesRecorded) . ')
             ORDER BY revision DESC, id_event DESC',
            false
        );
        if (empty($latest)
            || (int) $latest['source_status'] !== (int) $idStatus
            || !in_array($latest['delivery_status'], $coveringStatuses, true)
            || ($liveOnly && $latest['sync_mode'] === 'backfill')
        ) {
            return false;
        }

        return !(int) $db->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'order_history`
             WHERE id_order = ' . (int) $idOrder . '
               AND id_order_state <> ' . (int) $idStatus . "
               AND date_add > '" . pSQL($latest['created_at']) . "'",
            false
        );
    }

    /**
     * Mismo criterio que isOrderSourceStateCovered() (sin $liveOnly) en SQL, para los
     * selectores que recorren ps_orders (alias O). Sustituye a la antigua
     * condicion `source_updated_at >= date_upd`: cualquier toque de date_upd
     * sin cambio de estado volvia a encolar el mismo snapshot (support #8023).
     */
    private function getOrderSourceCoveredSql(array $coveringStatuses)
    {
        $events = '`' . _DB_PREFIX_ . 'revi_order_source_events`';

        return 'EXISTS (
            SELECT 1 FROM ' . $events . ' E
            WHERE E.id_order = O.id_order AND E.id_shop = O.id_shop
              AND E.source_status = O.current_state
              AND E.delivery_status IN (' . $this->quoteSqlList($coveringStatuses) . ')
              AND NOT EXISTS (
                  SELECT 1 FROM ' . $events . ' L
                  WHERE L.id_order = E.id_order AND L.id_shop = E.id_shop
                    AND L.delivery_status IN (' . $this->quoteSqlList(self::$sourceStatesRecorded) . ')
                    AND L.revision > E.revision
              )
              AND NOT EXISTS (
                  SELECT 1 FROM `' . _DB_PREFIX_ . 'order_history` H
                  WHERE H.id_order = O.id_order
                    AND H.id_order_state <> O.current_state
                    AND H.date_add > E.created_at
              )
        )';
    }

    /**
     * Support #8023: retira de la cola los snapshots pendientes que solo
     * repiten el estado del evento anterior (enviado o pendiente) del mismo
     * pedido. Hasta 8.3.8 los creaban los toques de date_upd de otros modulos
     * y cada uno costaba una peticion. Quedan como superseded (append-only,
     * trazables). Se conserva el evento si el anterior es ignored/quarantined
     * o backfill (y el evento no), si el historial muestra otro estado entre
     * ambos, o si el pedido esta en la muestra shadow (revision deliberada).
     */
    private function supersedeRedundantPendingOrderSourceEvents($limit)
    {
        $selectedShops = $this->getSelectedShopIds();
        if (empty($selectedShops)) {
            return 0;
        }
        $events = '`' . _DB_PREFIX_ . 'revi_order_source_events`';
        $shadowFilter = '';
        $sample = json_decode((string) ReviGeneralModel::getConfig('REVI_ORDER_SOURCE_SHADOW_SAMPLE'), true);
        if (is_array($sample) && isset($sample['orders']) && is_array($sample['orders'])) {
            $identities = array();
            foreach ($sample['orders'] as $identity) {
                if (is_string($identity) && preg_match('/^\d+:\d+$/', $identity)) {
                    $identities[] = "'" . pSQL($identity) . "'";
                }
            }
            if (!empty($identities)) {
                $shadowFilter = ' AND CONCAT(E.id_shop, \':\', E.id_order) NOT IN (' . implode(', ', $identities) . ')';
            }
        }
        $rows = Db::getInstance()->executeS(
            'SELECT E.id_event
             FROM ' . $events . ' E
             INNER JOIN ' . $events . ' P
                ON P.id_order = E.id_order AND P.id_shop = E.id_shop
               AND P.revision < E.revision
               AND P.source_status = E.source_status
               AND P.delivery_status IN (' . $this->quoteSqlList(self::$sourceStatesDeliveredOrQueued) . ')
             WHERE E.delivery_status = \'pending\'
               AND E.id_shop IN (' . implode(',', array_map('intval', $selectedShops)) . ')
               AND (P.sync_mode <> \'backfill\' OR E.sync_mode = \'backfill\')' . $shadowFilter . '
               AND NOT EXISTS (
                   SELECT 1 FROM ' . $events . ' M
                   WHERE M.id_order = E.id_order AND M.id_shop = E.id_shop
                     AND M.delivery_status IN (' . $this->quoteSqlList(self::$sourceStatesRecorded) . ')
                     AND M.revision > P.revision AND M.revision < E.revision
               )
               AND NOT EXISTS (
                   SELECT 1 FROM `' . _DB_PREFIX_ . 'order_history` H
                   WHERE H.id_order = E.id_order
                     AND H.id_order_state <> E.source_status
                     AND H.date_add > P.created_at
                     AND H.date_add <= E.created_at
               )
             ORDER BY E.id_event ASC
             LIMIT ' . max(1, (int) $limit)
        );
        $ids = array();
        foreach ((array) $rows as $row) {
            $ids[] = (int) $row['id_event'];
        }
        if (empty($ids)) {
            return 0;
        }
        $updated = Db::getInstance()->execute(
            'UPDATE ' . $events . '
             SET delivery_status = \'superseded\', next_attempt_at = NULL,
                 last_error = \'superseded_same_state\'
             WHERE id_event IN (' . implode(',', $ids) . ')
               AND delivery_status = \'pending\''
        );

        return $updated ? count($ids) : 0;
    }

    private function quoteSqlList(array $values)
    {
        $quoted = array();
        foreach ($values as $value) {
            $quoted[] = "'" . pSQL((string) $value) . "'";
        }

        return implode(', ', $quoted);
    }

    private function isSuccessfulApiResponse($result)
    {
        return is_object($result)
            && isset($result->success)
            && ($result->success === true || $result->success === 1 || $result->success === '1' || $result->success === 'true');
    }

    private function stripInternalFields(array $rows)
    {
        $payload = [];
        foreach ($rows as $row) {
            $row['id_external_shop'] = isset($row['_revi_id_shop']) ? (int) $row['_revi_id_shop'] : $this->getContextShopId();
            unset($row['_revi_id_shop']);
            unset($row['_revi_source_status']);
            unset($row['_revi_source_updated_at']);
            unset($row['_revi_data_signature']);
            $payload[] = $row;
        }

        return $payload;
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
