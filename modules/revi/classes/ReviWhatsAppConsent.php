<?php
/**
 * 2007-2026 Revi.io
 *
 * @author    Revi.io <hola@revi.io>
 * @copyright 2007-2026 Revi.io
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

if (!class_exists('ReviWhatsAppConsentTexts')) {
    require_once dirname(__FILE__) . '/ReviWhatsAppConsentTexts.php';
}

/**
 * Invitaciones por WhatsApp (8.12.0): casilla opcional del checkout, evidencia por pedido y
 * campos del pedido que se envian a Revi.
 *
 * Todo depende del ajuste REVI_WHATSAPP_INVITATIONS (apagado por defecto). Apagado, ni se
 * pinta la casilla ni cambia el payload de pedidos. Encendido, solo un pedido con evidencia
 * (el comprador marco la casilla) lleva `customer_phone` y `whatsapp_consent`; sin ella el
 * telefono nunca sale de la tienda. No se guarda IP, user-agent ni capturas.
 *
 * Flujo: la casilla (hook displayPaymentTop) guarda la marca por carrito en
 * revi_whatsapp_consent_cart; al validar el pedido (actionValidateOrder, tambien cuando el
 * pago se confirma por notificacion servidor-servidor y no hay cookie del comprador) se copia
 * a revi_whatsapp_consent por pedido.
 */
class ReviWhatsAppConsent
{
    /** Lo escribe connectedPlatformSettings: Revi habilita el canal para la cuenta de la tienda. */
    const CONFIG_AVAILABLE = 'REVI_WHATSAPP_AVAILABLE';
    const CONFIG_ENABLED = 'REVI_WHATSAPP_INVITATIONS';
    const CONFIG_PRIVACY_URL = 'REVI_WHATSAPP_PRIVACY_URL';
    const TABLE_ORDER = 'revi_whatsapp_consent';
    const TABLE_CART = 'revi_whatsapp_consent_cart';
    /** Las marcas de carritos abandonados se retiran pasado este plazo. */
    const CART_CHOICE_RETENTION_DAYS = 90;

    /**
     * Sin habilitar, el ajuste no se muestra y la casilla no puede salir.
     *
     * @param int|null $idShop
     * @return bool
     */
    public static function isAvailable($idShop = null)
    {
        if (!class_exists('ReviGeneralModel')) {
            return false;
        }

        return (string) ($idShop === null || (int) $idShop <= 0
            ? ReviGeneralModel::getConfig(self::CONFIG_AVAILABLE)
            : ReviGeneralModel::getAccountConfigForShop(self::CONFIG_AVAILABLE, (int) $idShop)) === '1';
    }

    /**
     * @param int|null $idShop
     * @return bool
     */
    public static function isEnabled($idShop = null)
    {
        return (int) self::getShopConfig(self::CONFIG_ENABLED, $idShop) === 1 && self::isAvailable($idShop);
    }

    /**
     * Idioma del texto mostrado para un iso_code de PrestaShop (EN si no hay texto propio).
     *
     * @param string $isoCode
     * @return string
     */
    public static function resolveTextLang($isoCode)
    {
        $isoCode = strtolower(trim((string) $isoCode));
        $map = ReviWhatsAppConsentTexts::languageMap();

        return isset($map[$isoCode]) ? $map[$isoCode] : ReviWhatsAppConsentTexts::FALLBACK_LANG;
    }

    /**
     * Texto EXACTO que ve el comprador, sin HTML: es lo que se resume en text_sha256.
     *
     * @param string $textLang
     * @param string $shopName
     * @param string $privacyUrl
     * @return string
     */
    public static function renderText($textLang, $shopName, $privacyUrl)
    {
        return str_replace(
            array('[Comercio]', '[enlace]'),
            array((string) $shopName, (string) $privacyUrl),
            self::getTemplate($textLang)
        );
    }

    /**
     * Mismo texto en HTML: el nombre de la tienda en negrita y el enlace con la propia URL
     * como texto visible, de modo que lo leido coincide caracter a caracter con renderText().
     *
     * @param string $textLang
     * @param string $shopName
     * @param string $privacyUrl
     * @return string
     */
    public static function renderHtml($textLang, $shopName, $privacyUrl)
    {
        $parts = preg_split('/(\[Comercio\]|\[enlace\])/', self::getTemplate($textLang), -1, PREG_SPLIT_DELIM_CAPTURE);
        $html = '';
        foreach ($parts as $part) {
            if ($part === '[Comercio]') {
                $html .= '<strong>' . self::escape($shopName) . '</strong>';
            } elseif ($part === '[enlace]') {
                $html .= '<a href="' . self::escape($privacyUrl) . '" target="_blank" rel="noopener noreferrer">'
                    . self::escape($privacyUrl) . '</a>';
            } else {
                $html .= self::escape($part);
            }
        }

        return $html;
    }

    /**
     * @param string $text
     * @return string
     */
    public static function hashText($text)
    {
        return hash('sha256', (string) $text);
    }

    /**
     * Casilla lista para pintar en una tienda e idioma, o null si falta el nombre de la
     * tienda o el enlace de privacidad (sin informacion del tratamiento no se pide consentimiento).
     *
     * @param int $idShop
     * @param int $idLang
     * @param string $isoCode
     * @return array|null
     */
    public static function build($idShop, $idLang, $isoCode)
    {
        $shopName = self::getShopName($idShop);
        $privacyUrl = self::getPrivacyUrl($idShop, $idLang);
        if ($shopName === '' || $privacyUrl === '') {
            return null;
        }

        $textLang = self::resolveTextLang($isoCode);
        $text = self::renderText($textLang, $shopName, $privacyUrl);

        return array(
            'text_version' => ReviWhatsAppConsentTexts::TEXT_VERSION,
            'text_lang' => $textLang,
            'text' => $text,
            'html' => self::renderHtml($textLang, $shopName, $privacyUrl),
            'text_sha256' => self::hashText($text),
            'privacy_url' => $privacyUrl,
        );
    }

    /**
     * Reconstruye la evidencia solo si coincide con el texto mostrado en el checkout.
     *
     * @return array|null
     */
    public static function buildFromShownText($idShop, $idLang, $isoCode, $shownHash)
    {
        if (!is_string($shownHash) || !preg_match('/\A[0-9a-f]{64}\z/', $shownHash)) {
            return null;
        }

        $consent = self::build($idShop, $idLang, $isoCode);

        return $consent !== null && $consent['text_sha256'] === $shownHash ? $consent : null;
    }

    /**
     * URL de la informacion de privacidad: la configurada o, si esta vacia, la pagina CMS
     * de privacidad de la tienda. '' si no hay ninguna.
     *
     * @param int $idShop
     * @param int $idLang
     * @return string
     */
    public static function getPrivacyUrl($idShop, $idLang)
    {
        $configured = self::normalizePrivacyUrl(self::getShopConfig(self::CONFIG_PRIVACY_URL, $idShop));
        if ($configured !== '') {
            return $configured;
        }

        $idCms = self::findPrivacyCmsId($idShop, $idLang);
        if ($idCms <= 0) {
            return '';
        }

        try {
            $link = Context::getContext()->link;
            if (!is_object($link)) {
                $link = new Link();
            }
            $url = (string) $link->getCMSLink((int) $idCms, null, null, (int) $idLang, (int) $idShop);
        } catch (Exception $e) {
            self::log('warning', 'WhatsApp consent: privacy CMS link failed', array('id_cms' => (int) $idCms, 'error' => $e->getMessage()));
            return '';
        }

        return self::normalizePrivacyUrl($url);
    }

    /**
     * URL absoluta http(s) sin espacios ni caracteres de control, o '' si no lo es.
     *
     * @param mixed $url
     * @return string
     */
    public static function normalizePrivacyUrl($url)
    {
        $url = trim((string) $url);
        if ($url === '' || strlen($url) > 512 || preg_match('/[\s\x00-\x1F\x7F]/', $url)) {
            return '';
        }
        if (!preg_match('#^https?://[^/?\#]+#i', $url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return '';
        }

        return $url;
    }

    /**
     * Primera pagina CMS activa de la tienda cuyo slug parece de privacidad.
     *
     * @param int $idShop
     * @param int $idLang
     * @return int
     */
    public static function findPrivacyCmsId($idShop, $idLang)
    {
        $patterns = array('%privac%', '%datenschutz%', '%confidentialit%', '%prywatno%', '%rgpd%', '%gdpr%', '%proteccion-de-datos%', '%protezione-dei-dati%');
        $conditions = array();
        foreach ($patterns as $pattern) {
            $conditions[] = "cl.`link_rewrite` LIKE '" . pSQL($pattern) . "'";
        }
        // cms_lang tiene id_shop desde PrestaShop 1.6.1.
        $cmsLangShop = (defined('_PS_VERSION_') && version_compare(_PS_VERSION_, '1.6.1.0', '>='))
            ? ' AND cl.`id_shop` = ' . (int) $idShop
            : '';

        try {
            return (int) Db::getInstance()->getValue(
                'SELECT c.`id_cms`
                FROM `' . _DB_PREFIX_ . 'cms` c
                INNER JOIN `' . _DB_PREFIX_ . 'cms_shop` cs ON (cs.`id_cms` = c.`id_cms` AND cs.`id_shop` = ' . (int) $idShop . ')
                INNER JOIN `' . _DB_PREFIX_ . 'cms_lang` cl ON (cl.`id_cms` = c.`id_cms` AND cl.`id_lang` = ' . (int) $idLang . $cmsLangShop . ')
                WHERE c.`active` = 1 AND (' . implode(' OR ', $conditions) . ')
                ORDER BY c.`id_cms` ASC'
            );
        } catch (Exception $e) {
            self::log('warning', 'WhatsApp consent: privacy CMS lookup failed', array('error' => $e->getMessage()));
            return 0;
        }
    }

    /**
     * Telefono preferido: movil de la direccion de entrega, fijo de la de entrega, movil de
     * la de facturacion y fijo de la de facturacion, en ese orden.
     *
     * @param array|null $delivery fila con phone / phone_mobile
     * @param array|null $invoice
     * @return string
     */
    public static function pickPhone($delivery, $invoice)
    {
        foreach (array($delivery, $invoice) as $address) {
            if (!is_array($address)) {
                continue;
            }
            foreach (array('phone_mobile', 'phone') as $field) {
                $phone = isset($address[$field]) ? trim((string) $address[$field]) : '';
                if ($phone !== '') {
                    return $phone;
                }
            }
        }

        return '';
    }

    /**
     * @param int $idAddressDelivery
     * @param int $idAddressInvoice
     * @return string
     */
    public static function getPhoneForAddresses($idAddressDelivery, $idAddressInvoice)
    {
        $ids = array_values(array_unique(array_filter(array((int) $idAddressDelivery, (int) $idAddressInvoice))));
        if (empty($ids)) {
            return '';
        }

        $rows = Db::getInstance()->executeS(
            'SELECT `id_address`, `phone`, `phone_mobile` FROM `' . _DB_PREFIX_ . 'address`
            WHERE `id_address` IN (' . implode(',', $ids) . ')'
        );
        $byId = array();
        foreach ((array) $rows as $row) {
            $byId[(int) $row['id_address']] = $row;
        }

        return self::pickPhone(
            isset($byId[(int) $idAddressDelivery]) ? $byId[(int) $idAddressDelivery] : null,
            isset($byId[(int) $idAddressInvoice]) ? $byId[(int) $idAddressInvoice] : null
        );
    }

    /**
     * @param int $idOrder
     * @return string
     */
    public static function getOrderPhone($idOrder)
    {
        $order = Db::getInstance()->getRow(
            'SELECT `id_address_delivery`, `id_address_invoice` FROM `' . _DB_PREFIX_ . 'orders`
            WHERE `id_order` = ' . (int) $idOrder
        );
        if (empty($order)) {
            return '';
        }

        return self::getPhoneForAddresses($order['id_address_delivery'], $order['id_address_invoice']);
    }

    /**
     * Token de la casilla ligado al carrito y a su secure_key: otra web no puede marcarla
     * por el comprador (CSRF) aunque el navegador envie la cookie.
     *
     * @param int $idCart
     * @param string $secureKey
     * @return string
     */
    public static function cartToken($idCart, $secureKey)
    {
        $secret = defined('_COOKIE_KEY_') ? _COOKIE_KEY_ : '';

        return hash('sha256', $secret . '|revi-wa-consent|' . (int) $idCart . '|' . (string) $secureKey);
    }

    /**
     * @param string $known
     * @param string $given
     * @return bool
     */
    public static function tokensMatch($known, $given)
    {
        $known = (string) $known;
        $given = (string) $given;
        if (function_exists('hash_equals')) {
            return hash_equals($known, $given);
        }
        if (strlen($known) !== strlen($given)) {
            return false;
        }
        $diff = 0;
        for ($i = 0, $len = strlen($known); $i < $len; $i++) {
            $diff |= ord($known[$i]) ^ ord($given[$i]);
        }

        return $diff === 0;
    }

    /**
     * Guarda (marcada) o retira (desmarcada) la eleccion del comprador para su carrito. La
     * marca queda ligada al cliente del carrito: si otro cliente acaba comprando con ese
     * carrito (ordenador compartido, invitado que inicia sesion con otra cuenta), no hereda
     * el consentimiento.
     *
     * @param int $idCart
     * @param int $idShop
     * @param array $consent resultado de build()
     * @param bool $granted
     * @param int $idCustomer
     * @return bool
     */
    public static function saveCartChoice($idCart, $idShop, array $consent, $granted, $idCustomer = 0)
    {
        $idCart = (int) $idCart;
        if ($idCart <= 0) {
            return false;
        }
        $db = Db::getInstance();

        if (!$granted) {
            return self::runWithTables(function () use ($db, $idCart) {
                return (bool) $db->execute(
                    'DELETE FROM `' . _DB_PREFIX_ . ReviWhatsAppConsent::TABLE_CART . '` WHERE `id_cart` = ' . $idCart
                );
            });
        }

        if ((int) $idCustomer <= 0) {
            return false;
        }
        $row = array(
            'id_cart' => $idCart,
            'id_shop' => (int) $idShop,
            'id_customer' => (int) $idCustomer,
            'granted_at' => pSQL(gmdate('Y-m-d\TH:i:s\Z')),
            'text_version' => pSQL($consent['text_version']),
            'text_lang' => pSQL($consent['text_lang']),
            'text_sha256' => pSQL($consent['text_sha256']),
        );
        $saved = self::runWithTables(function () use ($db, $row) {
            return (bool) $db->execute(
                'REPLACE INTO `' . _DB_PREFIX_ . ReviWhatsAppConsent::TABLE_CART . '`
                (`id_cart`, `id_shop`, `id_customer`, `granted_at`, `text_version`, `text_lang`, `text_sha256`, `updated_at`)
                VALUES (' . (int) $row['id_cart'] . ', ' . (int) $row['id_shop'] . ', ' . (int) $row['id_customer'] . ", '"
                . $row['granted_at'] . "', '" . $row['text_version'] . "', '" . $row['text_lang'] . "', '"
                . $row['text_sha256'] . "', NOW())"
            );
        });

        if ($saved && mt_rand(1, 50) === 1) {
            // Limpieza perezosa: una marca de un carrito que nunca llego a pedido no sirve de nada.
            try {
                $db->execute(
                    'DELETE FROM `' . _DB_PREFIX_ . self::TABLE_CART . '`
                    WHERE `updated_at` < DATE_SUB(NOW(), INTERVAL ' . (int) self::CART_CHOICE_RETENTION_DAYS . ' DAY)'
                );
            } catch (Exception $e) {
                self::log('warning', 'WhatsApp consent: cart choice cleanup failed', array('error' => $e->getMessage()));
            }
        }

        return $saved;
    }

    /**
     * @param int $idCart
     * @return array|null
     */
    public static function getCartChoice($idCart)
    {
        if ((int) $idCart <= 0) {
            return null;
        }
        try {
            $row = Db::getInstance()->getRow(
                'SELECT * FROM `' . _DB_PREFIX_ . self::TABLE_CART . '` WHERE `id_cart` = ' . (int) $idCart
            );
        } catch (Exception $e) {
            return null;
        }

        return is_array($row) && !empty($row) ? $row : null;
    }

    /**
     * Copia la marca del carrito al pedido. Idempotente: un pedido conserva su primera
     * evidencia. Un carrito dividido en varios pedidos deja evidencia en cada uno.
     *
     * @param int $idOrder
     * @param int $idCart
     * @param int $idShop
     * @param string $moduleVersion
     * @param int $idCustomer cliente del pedido; debe ser el que marco la casilla
     * @return bool true si el pedido tiene evidencia tras la llamada
     */
    public static function persistOrderEvidence($idOrder, $idCart, $idShop, $moduleVersion, $idCustomer)
    {
        $idOrder = (int) $idOrder;
        if ($idOrder <= 0) {
            return false;
        }
        $choice = self::getCartChoice($idCart);
        if ($choice === null) {
            return false;
        }
        if ((int) $idCustomer <= 0 || !isset($choice['id_customer']) || (int) $choice['id_customer'] !== (int) $idCustomer) {
            return false;
        }

        $db = Db::getInstance();
        $values = '(' . $idOrder . ', ' . (int) $idShop . ', ' . (int) $idCart . ", '"
            . pSQL($choice['granted_at']) . "', '" . pSQL($choice['text_version']) . "', '"
            . pSQL($choice['text_lang']) . "', '" . pSQL($choice['text_sha256']) . "', '"
            . pSQL(self::buildEvidenceRef($idOrder, $moduleVersion)) . "', '" . pSQL(date('Y-m-d H:i:s')) . "')";

        return self::runWithTables(function () use ($db, $values) {
            return (bool) $db->execute(
                'INSERT IGNORE INTO `' . _DB_PREFIX_ . ReviWhatsAppConsent::TABLE_ORDER . '`
                (`id_order`, `id_shop`, `id_cart`, `granted_at`, `text_version`, `text_lang`, `text_sha256`, `evidence_ref`, `created_at`)
                VALUES ' . $values
            );
        });
    }

    /**
     * @param int $idOrder
     * @param string $moduleVersion
     * @return string
     */
    public static function buildEvidenceRef($idOrder, $moduleVersion)
    {
        return 'ps:order:' . (int) $idOrder . ':v' . preg_replace('/[^0-9A-Za-z.\-]/', '', (string) $moduleVersion);
    }

    /**
     * @param int $idOrder
     * @return array|null
     */
    public static function getOrderEvidence($idOrder)
    {
        if ((int) $idOrder <= 0) {
            return null;
        }
        try {
            $row = Db::getInstance()->getRow(
                'SELECT `granted_at`, `text_version`, `text_lang`, `text_sha256`, `evidence_ref`
                FROM `' . _DB_PREFIX_ . self::TABLE_ORDER . '` WHERE `id_order` = ' . (int) $idOrder
            );
        } catch (Exception $e) {
            // Tabla ausente (upgrade incompleto): sin evidencia, sin telefono.
            return null;
        }

        return is_array($row) && !empty($row) ? $row : null;
    }

    /**
     * La tienda usa o ha usado el canal: Revi puede tener telefonos de sus compradores.
     *
     * @param int $idShop
     * @return bool
     */
    public static function mayHavePhones($idShop)
    {
        if (self::isEnabled($idShop)) {
            return true;
        }
        try {
            return (bool) Db::getInstance()->getValue(
                'SELECT 1 FROM `' . _DB_PREFIX_ . self::TABLE_ORDER . '` WHERE `id_shop` = ' . (int) $idShop
            );
        } catch (Exception $e) {
            // Tabla ausente: el canal nunca se ha usado.
            return false;
        }
    }

    /**
     * Campos que se anaden al pedido enviado a Revi. Vacio salvo ajuste activo en la tienda
     * del pedido, evidencia valida y telefono en el pedido.
     *
     * @param int $idOrder
     * @param int $idShop
     * @return array
     */
    public static function buildOrderPayloadFields($idOrder, $idShop)
    {
        // La sincronizacion de pedidos nunca debe romperse por este canal opcional.
        try {
            return self::collectOrderPayloadFields($idOrder, $idShop);
        } catch (Exception $e) {
            self::log('warning', 'WhatsApp consent: order payload skipped', array('id_order' => (int) $idOrder, 'error' => $e->getMessage()));
        } catch (Throwable $e) {
            self::log('warning', 'WhatsApp consent: order payload skipped', array('id_order' => (int) $idOrder, 'error' => $e->getMessage()));
        }

        return array();
    }

    /**
     * @param int $idOrder
     * @param int $idShop
     * @return array
     */
    private static function collectOrderPayloadFields($idOrder, $idShop)
    {
        if (!self::isEnabled($idShop)) {
            return array();
        }

        $evidence = self::getOrderEvidence($idOrder);
        if ($evidence === null
            || (string) $evidence['text_version'] !== ReviWhatsAppConsentTexts::TEXT_VERSION
            || !preg_match('/^[0-9a-f]{64}$/', (string) $evidence['text_sha256'])
            || trim((string) $evidence['text_lang']) === ''
        ) {
            return array();
        }

        $phone = self::getOrderPhone($idOrder);
        if ($phone === '') {
            return array();
        }

        return array(
            'customer_phone' => $phone,
            'whatsapp_consent' => array(
                'granted_at' => (string) $evidence['granted_at'],
                'text_version' => (string) $evidence['text_version'],
                'text_lang' => (string) $evidence['text_lang'],
                'text_sha256' => (string) $evidence['text_sha256'],
                'evidence_ref' => (string) $evidence['evidence_ref'],
            ),
        );
    }

    /**
     * Ejecuta una escritura y, si falla porque las tablas no existen (upgrade sin ejecutar),
     * las crea y la reintenta una vez.
     *
     * @param callable $write
     * @return bool
     */
    private static function runWithTables($write)
    {
        try {
            if (call_user_func($write)) {
                return true;
            }
        } catch (Exception $e) {
            // Se reintenta tras asegurar las tablas.
        } catch (Throwable $e) {
            // Idem en PHP 7+.
        }

        try {
            if (!class_exists('reviDatabaseModel') && defined('_PS_MODULE_DIR_')) {
                include_once _PS_MODULE_DIR_ . 'revi/models/reviDatabaseModel.php';
            }
            $databaseModel = new reviDatabaseModel();
            if (!$databaseModel->ensureWhatsAppConsentTables()) {
                return false;
            }

            return (bool) call_user_func($write);
        } catch (Exception $e) {
            self::log('error', 'WhatsApp consent write failed', array('error' => $e->getMessage()));
            return false;
        } catch (Throwable $e) {
            self::log('error', 'WhatsApp consent write failed', array('error' => $e->getMessage()));
            return false;
        }
    }

    /**
     * @param string $textLang
     * @return string
     */
    private static function getTemplate($textLang)
    {
        $texts = ReviWhatsAppConsentTexts::all();
        $template = isset($texts[$textLang]) ? $texts[$textLang] : $texts[ReviWhatsAppConsentTexts::FALLBACK_LANG];

        return str_replace('[edad]', (string) ReviWhatsAppConsentTexts::MINIMUM_AGE, $template);
    }

    /**
     * @param int $idShop
     * @return string
     */
    private static function getShopName($idShop)
    {
        $name = (string) self::getShopConfig('PS_SHOP_NAME', $idShop);
        if (trim($name) === '' && isset(Context::getContext()->shop->name)) {
            $name = (string) Context::getContext()->shop->name;
        }

        // El HTML colapsa los espacios: se colapsan tambien aqui para que el texto resumido
        // sea exactamente el que se ve.
        return trim(preg_replace('/\s+/u', ' ', $name));
    }

    /**
     * Ajuste de visualizacion por tienda (con herencia del global), como el resto de
     * claves no ligadas a la cuenta.
     *
     * @param string $key
     * @param int|null $idShop
     * @return mixed
     */
    private static function getShopConfig($key, $idShop)
    {
        if ($idShop === null || (int) $idShop <= 0) {
            return Configuration::get($key);
        }
        // Con el grupo de la propia tienda: desde el cron el contexto puede ser otra tienda.
        $idShopGroup = (class_exists('Shop') && method_exists('Shop', 'getGroupFromShop'))
            ? (int) Shop::getGroupFromShop((int) $idShop)
            : null;

        return Configuration::get($key, null, $idShopGroup ? $idShopGroup : null, (int) $idShop);
    }

    /**
     * Registro tolerante: los comprobadores aislados cargan el modelo de pedidos sin ReviLogger.
     *
     * @param string $level warning|error
     * @param string $message
     * @param array $context
     */
    private static function log($level, $message, array $context = array())
    {
        if (!class_exists('ReviLogger')) {
            return;
        }
        if ($level === 'error') {
            ReviLogger::error($message, $context);
        } else {
            ReviLogger::warning($message, $context);
        }
    }

    /**
     * @param string $value
     * @return string
     */
    private static function escape($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
