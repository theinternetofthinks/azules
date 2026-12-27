<?php
/**
 * 2007-2026 Revi.io
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * http://opensource.org/licenses/afl-3.0.php
 *
 *  @author    Revi.io <hola@revi.io>
 *  @copyright 2007-2026 Revi.io
 *  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Integracion con el modulo oficial de RGPD de PrestaShop (psgdpr), 8.11.0.
 *
 * Cuando el comercio borra los datos de un cliente desde psgdpr, el modulo pide a Revi
 * (encargado del tratamiento) que anonimice a ese cliente: Revi solo anonimiza email,
 * nombre e IP y conserva pedidos y opiniones. Una peticion `customerErasure` por cuenta Revi
 * implicada, con el perfil corto de los hooks y sin lanzar nunca.
 *
 * Formas de los parametros que entrega psgdpr (ninguna documenta id_shop de forma estable):
 * - psgdpr 1.x, por cliente: el objeto Customer convertido a array, ANTES de borrarlo
 *   (claves publicas `id`, `email`, `id_shop`...).
 * - psgdpr 1.x, por email/telefono: array('email' => ...) / array('phone' => ...).
 * - psgdpr 2.x (PrestaShop 8+): Hook::exec(..., [$data]) envuelve el dato, de modo que llega
 *   array(0 => '123', 'cookie' => ..., 'cart' => ...) por cliente (DESPUES de borrar el cliente con DeleteCustomerCommand) o
 *   array(0 => array('email' => ...)) por email. El email del cliente borrado se recupera del
 *   hook actionObjectCustomerDeleteBefore de la misma peticion (solo en memoria).
 *
 * Un telefono sin email solo se envia con las cuentas cuya tienda usa o ha usado la casilla de
 * WhatsApp (8.12.0): es el unico caso en que Revi guarda telefonos. Revi interpreta un numero
 * nacional con el pais del negocio.
 *
 * psgdpr ignora el valor devuelto por actionDeleteGDPRCustomer (1.x y 2.x): el resultado se
 * deja tambien en el log del modulo, sin el email.
 */
class ReviGdprModel
{
    const ENDPOINT = 'customerErasure';
    const SOURCE = 'prestashop_psgdpr';
    const PANEL_URL = 'https://ugc.revi.io/customer-privacy';

    const RESULT_ACCEPTED = 'accepted';
    const RESULT_SKIPPED = 'skipped';
    const RESULT_FAILED = 'failed';

    /** Clientes borrados en esta peticion: id => array(email, id_shop). Nunca se persiste. */
    private static $deletedCustomers = array();

    /** Hooks que registra el modulo (instalacion, upgrade 8.11.0 y autocuracion en Configurar). */
    public static function hooks()
    {
        return array(
            'registerGDPRConsent',
            'actionDeleteGDPRCustomer',
            'actionExportGDPRData',
            'actionObjectCustomerDeleteBefore',
        );
    }

    /** Recuerda el email y la tienda de un cliente que se va a borrar (psgdpr 2.x lo borra antes del hook). */
    public static function rememberDeletedCustomer($customer)
    {
        if (!is_object($customer) || empty($customer->id)) {
            return;
        }

        $email = isset($customer->email) && is_scalar($customer->email) ? trim((string) $customer->email) : '';
        if ($email === '') {
            return;
        }

        self::$deletedCustomers[(int) $customer->id] = array(
            'email' => $email,
            'id_shop' => isset($customer->id_shop) ? (int) $customer->id_shop : 0,
        );
    }

    /**
     * Normaliza los parametros del hook a array('id' => int, 'email' => string, 'phone' => string, 'id_shop' => int).
     */
    public static function normalizeHookCustomer($params)
    {
        $customer = array('id' => 0, 'email' => '', 'phone' => '', 'id_shop' => 0);

        if (is_object($params)) {
            $params = get_object_vars($params);
        }
        // psgdpr 2.x envuelve el dato en la posicion 0; Hook::exec anade ademas `cookie` y `cart`.
        if (is_array($params) && !isset($params['email']) && !isset($params['id']) && !isset($params['id_customer'])
            && !isset($params['phone']) && array_key_exists(0, $params)) {
            $params = $params[0];
            if (is_object($params)) {
                $params = get_object_vars($params);
            }
        }

        if (is_array($params)) {
            if (isset($params['email']) && is_scalar($params['email'])) {
                $customer['email'] = trim((string) $params['email']);
            }
            if (isset($params['phone']) && is_scalar($params['phone'])) {
                $customer['phone'] = trim((string) $params['phone']);
            }
            if (isset($params['id']) && is_numeric($params['id'])) {
                $customer['id'] = (int) $params['id'];
            } elseif (isset($params['id_customer']) && is_numeric($params['id_customer'])) {
                $customer['id'] = (int) $params['id_customer'];
            }
            if (isset($params['id_shop']) && is_numeric($params['id_shop'])) {
                $customer['id_shop'] = (int) $params['id_shop'];
            }
        } elseif (is_scalar($params) && preg_match('/\A\d+\z/', trim((string) $params))) {
            $customer['id'] = (int) trim((string) $params);
        }

        if ($customer['id'] > 0 && isset(self::$deletedCustomers[$customer['id']])) {
            $remembered = self::$deletedCustomers[$customer['id']];
            if ($customer['email'] === '') {
                $customer['email'] = $remembered['email'];
            }
            if ($customer['id_shop'] <= 0) {
                $customer['id_shop'] = (int) $remembered['id_shop'];
            }
        }

        // Borrado logico (el cliente sigue en la tabla): se lee de PrestaShop.
        if ($customer['id'] > 0 && ($customer['email'] === '' || $customer['id_shop'] <= 0) && class_exists('Customer')) {
            $loaded = new Customer($customer['id']);
            if (Validate::isLoadedObject($loaded)) {
                if ($customer['email'] === '' && is_scalar($loaded->email)) {
                    $customer['email'] = trim((string) $loaded->email);
                }
                if ($customer['id_shop'] <= 0) {
                    $customer['id_shop'] = (int) $loaded->id_shop;
                }
            }
        }

        return $customer;
    }

    /**
     * Pide a Revi la anonimizacion del cliente indicado por psgdpr.
     *
     * @return array array('status' => accepted|skipped|failed, 'reason' => string)
     */
    public static function requestErasure($params)
    {
        $customer = self::normalizeHookCustomer($params);

        if ($customer['email'] === '') {
            // Con id y sin email no se ha podido identificar al cliente: Revi no lo anonimiza.
            if ($customer['id'] > 0) {
                ReviLogger::warning('GDPR erasure not sent: customer email unavailable', array('id_customer' => $customer['id']));

                return array('status' => self::RESULT_FAILED, 'reason' => 'email_unavailable');
            }

            return $customer['phone'] !== ''
                ? self::requestPhoneErasure($customer)
                : array('status' => self::RESULT_SKIPPED, 'reason' => 'no_email');
        }
        if (!Validate::isEmail($customer['email'])) {
            ReviLogger::info('GDPR erasure skipped: value is not an email', array('id_customer' => $customer['id']));

            return array('status' => self::RESULT_SKIPPED, 'reason' => 'invalid_email');
        }

        return self::sendToTargets($customer, self::resolveTargets($customer));
    }

    /** Solo telefono: cuentas con alguna tienda que usa o ha usado la casilla de WhatsApp. */
    private static function requestPhoneErasure(array $customer)
    {
        if (!class_exists('ReviWhatsAppConsent')) {
            return array('status' => self::RESULT_SKIPPED, 'reason' => 'no_email');
        }

        // Por API key: dos tiendas con cuenta propia pueden compartirla.
        $keys = array();
        foreach (self::installationShopIds() as $shopId) {
            if (ReviWhatsAppConsent::mayHavePhones($shopId)) {
                $keys[self::accountKey($shopId)] = true;
            }
        }
        if (empty($keys)) {
            return array('status' => self::RESULT_SKIPPED, 'reason' => 'no_whatsapp');
        }

        $targets = array();
        foreach (self::resolveTargets($customer) as $shopId) {
            if (isset($keys[self::accountKey($shopId)])) {
                $targets[] = $shopId;
            }
        }

        return self::sendToTargets($customer, $targets);
    }

    /** @return array array('status' => ..., 'reason' => ...) */
    private static function sendToTargets(array $customer, array $targets)
    {
        if (empty($targets)) {
            return array('status' => self::RESULT_SKIPPED, 'reason' => 'not_connected');
        }

        $failed = false;
        foreach ($targets as $shopId) {
            if (!self::sendErasure($customer, $shopId)) {
                $failed = true;
            }
        }

        return $failed
            ? array('status' => self::RESULT_FAILED, 'reason' => 'not_accepted')
            : array('status' => self::RESULT_ACCEPTED, 'reason' => '');
    }

    /** Alguna cuenta Revi de la instalacion esta conectada (tiene API key). */
    public static function hasConnectedAccount()
    {
        $targets = self::resolveTargets(array('id' => 0, 'email' => '', 'id_shop' => 0));

        return !empty($targets);
    }

    /**
     * Una tienda representativa por cuenta Revi conectada, sin repetir API key.
     * Tienda conocida (la del cliente, las de sus registros con ese email y las de sus pedidos):
     * sus cuentas.
     * Tienda desconocida: todas las cuentas de la instalacion, que son del mismo comercio.
     *
     * @return int[]
     */
    public static function resolveTargets(array $customer)
    {
        $shopIds = array();
        $customerIds = array();
        if (!empty($customer['id_shop'])) {
            $shopIds[] = (int) $customer['id_shop'];
        }
        if (!empty($customer['id'])) {
            $customerIds[] = (int) $customer['id'];
        }
        if (!empty($customer['email'])) {
            $rows = Db::getInstance()->executeS(
                'SELECT `id_customer`, `id_shop` FROM `' . _DB_PREFIX_ . "customer`
                WHERE `email` = '" . pSQL($customer['email']) . "'"
            );
            foreach ((array) $rows as $row) {
                if (isset($row['id_shop']) && (int) $row['id_shop'] > 0) {
                    $shopIds[] = (int) $row['id_shop'];
                }
                if (isset($row['id_customer']) && (int) $row['id_customer'] > 0) {
                    $customerIds[] = (int) $row['id_customer'];
                }
            }
        }
        // Con clientes compartidos en un grupo de tiendas, el cliente compra en tiendas distintas
        // de la de su alta: sus pedidos (que psgdpr conserva) dicen que cuentas los recibieron.
        $customerIds = array_values(array_unique($customerIds));
        if (!empty($customerIds)) {
            $rows = Db::getInstance()->executeS(
                'SELECT DISTINCT `id_shop` FROM `' . _DB_PREFIX_ . 'orders`
                WHERE `id_customer` IN (' . implode(',', array_map('intval', $customerIds)) . ')'
            );
            foreach ((array) $rows as $row) {
                if (isset($row['id_shop']) && (int) $row['id_shop'] > 0) {
                    $shopIds[] = (int) $row['id_shop'];
                }
            }
        }

        if (empty($shopIds)) {
            $shopIds = self::installationShopIds();
        }

        $byScope = array();
        foreach ($shopIds as $shopId) {
            if ($shopId <= 0) {
                continue;
            }
            $scope = ReviGeneralModel::getAccountScopeForShop($shopId);
            if (!isset($byScope[$scope])) {
                $byScope[$scope] = $shopId;
            }
        }

        $targets = array();
        $seenKeys = array();
        foreach ($byScope as $shopId) {
            $apiKey = self::accountKey($shopId);
            if ($apiKey === '' || isset($seenKeys[$apiKey])) {
                continue;
            }
            $seenKeys[$apiKey] = true;
            $targets[] = $shopId;
        }

        return $targets;
    }

    private static function accountKey($shopId)
    {
        return trim((string) ReviGeneralModel::getAccountConfigForShop('REVI_API_KEY', $shopId));
    }

    /** @return int[] */
    private static function installationShopIds()
    {
        $shopIds = array((int) Configuration::get('PS_SHOP_DEFAULT'));
        if (class_exists('Shop') && method_exists('Shop', 'getCompleteListOfShopsID')) {
            foreach ((array) Shop::getCompleteListOfShopsID() as $shopId) {
                $shopIds[] = (int) $shopId;
            }
        }

        return array_values(array_unique($shopIds));
    }

    /** Una peticion customerErasure con la cuenta de la tienda; true solo con 2xx y status accepted. */
    private static function sendErasure(array $customer, $shopId)
    {
        $requestId = self::newRequestId();
        $payload = $customer['email'] !== '' ? array('email' => $customer['email']) : array('phone' => $customer['phone']);
        $payload['request_id'] = $requestId;
        $payload['source'] = self::SOURCE;

        $outcome = ReviGeneralModel::runInAccountScopeForShop($shopId, function () use ($payload, $shopId) {
            if (ReviGeneralModel::isDemoMode()) {
                return array('ok' => false, 'reason' => 'demo_mode', 'http_status' => 0);
            }

            // Perfil de hook (5 s de conexion, 10 s en total, hasta 2 bases, sin esperas por 429).
            // No el interactivo: su circuit breaker omitiria la peticion sin HTTP tras cualquier
            // fallo reciente del back office, y psgdpr no reintenta.
            $curl = new ReviCurlModel($shopId);
            $response = $curl->reviCURL(ReviGdprModel::ENDPOINT, 'POST', $payload, true, false, false);
            $status = ReviCurlModel::getLastHttpStatus();
            $accepted = $status >= 200 && $status < 300
                && is_object($response) && isset($response->status) && $response->status === 'accepted';

            return array('ok' => $accepted, 'reason' => $accepted ? '' : 'not_accepted', 'http_status' => $status);
        });

        $context = array(
            'request_id' => $requestId,
            'id_shop' => (int) $shopId,
            'http_status' => (int) $outcome['http_status'],
        );
        if ($outcome['ok']) {
            ReviLogger::info('GDPR erasure request accepted by Revi', $context);

            return true;
        }

        $context['reason'] = $outcome['reason'];
        ReviLogger::warning($outcome['reason'] === 'demo_mode'
            ? 'GDPR erasure request not sent: demo mode'
            : 'GDPR erasure request not accepted by Revi', $context);

        return false;
    }

    /** UUID v4 (RFC 4122) compatible con PHP 5.4. */
    public static function newRequestId()
    {
        $bytes = false;
        if (function_exists('random_bytes')) {
            try {
                $bytes = random_bytes(16);
            } catch (Exception $e) {
                $bytes = false;
            }
        }
        if (($bytes === false || strlen($bytes) !== 16) && function_exists('openssl_random_pseudo_bytes')) {
            $bytes = openssl_random_pseudo_bytes(16);
        }
        if ($bytes === false || strlen($bytes) !== 16) {
            $bytes = '';
            for ($i = 0; $i < 16; ++$i) {
                $bytes .= chr(mt_rand(0, 255));
            }
        }

        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);

        return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4) . '-'
            . substr($hex, 16, 4) . '-' . substr($hex, 20, 12);
    }
}
