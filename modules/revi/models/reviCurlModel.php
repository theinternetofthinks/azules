<?php

/**
 * 2007-2025 PrestaShop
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
 *  @copyright 2007-2025 Revi.io
 *  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *  International Registered Trademark & Property of PrestaShop SA
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

if (!class_exists('ReviLogger')) {
    require_once _PS_MODULE_DIR_ . 'revi/classes/ReviLogger.php';
}

require_once dirname(__FILE__) . '/../classes/ReviSyncWorkBudget.php';

class reviCurlModel
{
    private $REVI_API_URL = 'https://api.revi.io/api/v2/';
    private $REVI_API_URL_PUBLIC = 'https://revi.io/api/v2/';
    private $REVI_API_URL_BRIDGE = 'https://api.revi7.com/api/v2/';
    private $REVI_API_WORKING_URL;

    private $prestashopIdShop;
    private $prestashopIdShopExplicit = false;

    // Clasificacion tipada del resultado de la ultima llamada. El status HTTP es
    // la fuente primaria; el sniffing del body queda como fallback (proxies que
    // reescriben el status, respuestas 200 con error logico).
    const RESPONSE_OK = 'ok';
    const RESPONSE_RATE_LIMITED = 'rate_limited';
    const RESPONSE_TRANSIENT = 'transient';
    const RESPONSE_CLIENT_ERROR = 'client_error';

    // El retry con espera solo es seguro dentro de sync/cron. Los hooks de checkout
    // deben devolver el control enseguida y dejar el trabajo pendiente para el cron.
    private static $rateLimitRetriesEnabled = false;
    private static $lastRateLimitFailure = null;

    // Peticion interactiva del back office (un humano espera la pagina de
    // configuracion): un unico intento contra la base preferida, 3 s de conexion y
    // 5 s totales, y un circuit breaker de 5 min tras un fallo de transporte o un
    // 5xx. Sin el, moduleVersion + catalogo + checkModuleMessage con 2 bases x 10 s
    // dejaban la pagina hasta ~60 s colgada con la API lenta. El cron y el sync
    // manual conservan su failover y sus timeouts.
    const INTERACTIVE_CONNECT_TIMEOUT = 3;
    const INTERACTIVE_TIMEOUT = 5;
    const CIRCUIT_CONFIG_KEY = 'REVI_API_CIRCUIT_OPEN_UNTIL';
    const CIRCUIT_TTL = 300;
    private static $interactiveDepth = 0;

    // Metadatos de la ultima respuesta HTTP recibida (ultimo intento fisico).
    // status 0 = fallo de red/timeout sin respuesta.
    private static $lastResponseMeta = array(
        'status' => 0,
        'remaining' => null,
        'retry_after' => null,
    );

    // Ultimo body JSON decodificado (o null): tras agotar el failover reviCURL
    // devuelve false y el body del ultimo intento se perderia — los
    // clasificadores lo necesitan para distinguir errores de cuenta y rechazos
    // de payload aunque el retorno sea false.
    private static $lastDecodedBody = null;

    // Presupuesto de peticiones por run de sincronizacion. null = sin presupuesto
    // (hooks de checkout y llamadas fuera de sync no se limitan ni pausan jamas).
    private static $requestBudget = null;
    private static $workBudget = null;
    private static $minRemaining = 0;
    private static $requestsUsed = 0;
    private static $pauseReason = null;
    private static $syncRunId = null;
    private static $syncRunAccountScope = null;

    /**
     * Abre un contexto de sincronizacion. Todos los ReviCurlModel creados durante
     * esta peticion podran respetar retry_after sin bloquear hooks normales.
     */
    public static function beginSyncRequest($workBudget = null)
    {
        self::$workBudget = $workBudget;
        self::$rateLimitRetriesEnabled = true;
        self::$lastRateLimitFailure = null;
        self::$lastResponseMeta = array('status' => 0, 'remaining' => null, 'retry_after' => null);
    }

    /** Abre un tramo interactivo (back office); anidable, cerrar siempre con endInteractiveRequest(). */
    public static function beginInteractiveRequest()
    {
        ++self::$interactiveDepth;
    }

    public static function endInteractiveRequest()
    {
        self::$interactiveDepth = max(0, self::$interactiveDepth - 1);
    }

    /** El contexto de sincronizacion manda: dentro de un sync nunca se recorta el failover. */
    public static function isInteractiveRequest()
    {
        return self::$interactiveDepth > 0 && !self::$rateLimitRetriesEnabled;
    }

    public static function isCircuitOpen()
    {
        return (int) Configuration::getGlobalValue(self::CIRCUIT_CONFIG_KEY) > time();
    }

    private static function openCircuit()
    {
        Configuration::updateGlobalValue(self::CIRCUIT_CONFIG_KEY, time() + self::CIRCUIT_TTL);
    }

    private static function closeCircuit()
    {
        if ((int) Configuration::getGlobalValue(self::CIRCUIT_CONFIG_KEY) > 0) {
            Configuration::updateGlobalValue(self::CIRCUIT_CONFIG_KEY, 0);
        }
    }

    public static function getWorkBudget()
    {
        return self::$workBudget;
    }

    public static function confirmSyncProgress($stream = null)
    {
        if (self::$workBudget !== null) {
            self::$workBudget->confirmed($stream);
        }
    }

    /** Cierra el contexto de sincronizacion al terminar la peticion. */
    public static function endSyncRequest($learn = false)
    {
        if (self::$workBudget !== null) {
            self::$workBudget->finish($learn);
            self::$workBudget = null;
        }
        self::$rateLimitRetriesEnabled = false;
        self::$requestBudget = null;
        self::$minRemaining = 0;
        self::$requestsUsed = 0;
        self::$pauseReason = null;
        self::$syncRunId = null;
        self::$syncRunAccountScope = null;
    }

    /**
     * Devuelve el ultimo 429 que agoto los reintentos durante la sincronizacion.
     * Null significa que no hubo limite pendiente o que se recupero correctamente.
     */
    public static function getLastRateLimitFailure()
    {
        return self::$lastRateLimitFailure;
    }

    /**
     * Fija la cuota del run actual (una unidad por intento o estado) y el umbral de
     * X-RateLimit-Remaining por debajo del cual se aplaza el trabajo. Solo tiene
     * efecto dentro de beginSyncRequest()/endSyncRequest().
     */
    public static function setRequestBudget($budget, $minRemaining)
    {
        self::$requestBudget = $budget !== null ? max(0, (int) $budget) : null;
        self::$minRemaining = max(0, (int) $minRemaining);
        self::$requestsUsed = 0;
        self::$pauseReason = null;
    }

    /** Unidades consumidas, incluyendo reintentos y cada estado de un lote. */
    public static function getRequestsUsed()
    {
        return self::$requestsUsed;
    }

    /** Presupuesto restante del run, o null si no hay presupuesto activo. */
    public static function getRemainingBudget()
    {
        if (self::$requestBudget === null) {
            return null;
        }

        return max(0, self::$requestBudget - self::$requestsUsed);
    }

    /** Called once at the default local boundary, never on a gateway pause. */
    public static function extendDailyQuota()
    {
        $meta = self::$lastResponseMeta;
        if (self::$pauseReason !== 'budget' || self::$requestBudget !== 150
            || self::$requestsUsed !== 150 || self::$lastRateLimitFailure !== null
            || $meta['status'] < 200 || $meta['status'] >= 300 || !isset($meta['remaining'])) {
            return false;
        }
        // Stay strictly above the proactive pause threshold, including when
        // checkout shares the account. A real remaining_low must still stop.
        $extra = min(30, (int) $meta['remaining'] - max(20, self::$minRemaining) - 1);
        if ($extra <= 0) {
            return false;
        }
        self::$requestBudget += $extra;
        self::$pauseReason = null;
        return true;
    }

    /**
     * True si el run debe pausarse: presupuesto agotado o cupo restante del
     * gateway por debajo del umbral. Consultar SIEMPRE entre unidades de trabajo,
     * nunca dentro de una transaccion de marcado local.
     */
    public static function shouldPauseSync()
    {
        if (self::$requestBudget === null) {
            return false;
        }
        if (self::$pauseReason !== null) {
            return true;
        }
        if (self::$requestsUsed >= self::$requestBudget) {
            self::$pauseReason = 'budget';
            return true;
        }

        return self::$workBudget !== null && self::$workBudget->reason() !== null;
    }

    /** Incluye 'rate_limited' al aplazar la sincronización por un 429. */
    public static function getPauseReason()
    {
        self::shouldPauseSync();

        return self::$pauseReason !== null || self::$workBudget === null
            ? self::$pauseReason : self::$workBudget->reason();
    }

    /** Metadatos (status, remaining, retry_after) del ultimo intento HTTP. */
    public static function getLastResponseMeta()
    {
        return self::$lastResponseMeta;
    }

    /** Status HTTP del ultimo intento (0 = sin respuesta / fallo de red). */
    public static function getLastHttpStatus()
    {
        return (int) self::$lastResponseMeta['status'];
    }

    /** Body JSON decodificado del ultimo intento, o null si no era JSON. */
    public static function getLastDecodedBody()
    {
        return self::$lastDecodedBody;
    }

    /** Safe reason for a connection failure; never returns response text. */
    public static function getConnectionFailureType()
    {
        return self::classifyConnectionFailure(self::getLastHttpStatus(), self::getLastDecodedBody());
    }

    /** User-Agent shared by every Revi module: Revi-Module/<version> (<platform>). */
    public static function getModuleUserAgent()
    {
        static $userAgent = null;
        if ($userAgent === null) {
            $version = 'unknown';
            if (class_exists('Module')) {
                $module = Module::getInstanceByName('revi');
                if (is_object($module) && !empty($module->version)) {
                    $version = (string) $module->version;
                }
            }
            $userAgent = 'Revi-Module/' . $version . ' (PrestaShop)';
        }

        return $userAgent;
    }

    public static function classifyConnectionFailure($status, $body = null)
    {
        $status = (int) $status;
        if ($status === 409 && is_object($body)
            && isset($body->code, $body->reason)
            && $body->code === 'DEMO_MODE'
            && $body->reason === 'installation_not_production') {
            return 'other_live_store';
        }
        // Only the exact API authentication contract proves a rejected key;
        // an inactive connection, a proxy or a WAF can also answer 403.
        if ($status === 403 && is_object($body) && isset($body->errormsg)
            && in_array($body->errormsg, array('Invalid API key', 'API key not provided'), true)) {
            return 'key_rejected';
        }
        if ($status === 0 || in_array($status, array(408, 425, 429), true) || $status >= 500) {
            return 'temporary';
        }

        return 'unknown';
    }

    /**
     * Clasifica el resultado de la ultima llamada reviCURL(). Recibe el propio
     * resultado para poder aplicar el fallback de sniffing del body cuando el
     * status no es concluyente (p. ej. 200 con error logico de rate limit).
     */
    public static function classifyLastResponse($result)
    {
        $status = (int) self::$lastResponseMeta['status'];

        if ($status === 429 || self::getRateLimitDetails($result, $status) !== null) {
            return self::RESPONSE_RATE_LIMITED;
        }
        if ($status >= 500 || $status === 0) {
            return self::RESPONSE_TRANSIENT;
        }
        if ($status >= 400) {
            // Un 4xx real del gateway siempre trae body JSON. Un 4xx sin body
            // decodificable es un intermediario (challenge HTML de Cloudflare,
            // proxy roto): transitorio, nunca imputable al item.
            if ($result === false || $result === null) {
                return self::RESPONSE_TRANSIENT;
            }

            return self::RESPONSE_CLIENT_ERROR;
        }
        if ($result === false || $result === null) {
            // Sin status util y sin cuerpo valido: tratar como transitorio.
            return self::RESPONSE_TRANSIENT;
        }

        return self::RESPONSE_OK;
    }

    /**
     * Errores logicos del gateway que afectan a toda la CUENTA o instalacion,
     * no a un item concreto: plataforma desactivada, key invalida/ausente,
     * conflicto de identidad. Reintentar item a item solo quema presupuesto y
     * castigar pedidos por ellos vaciaria la cola: el run debe aplazarse entero.
     */
    public static function isAccountLevelApiError($result)
    {
        if (!is_object($result)) {
            return false;
        }

        $message = '';
        if (isset($result->errormsg) && is_string($result->errormsg)) {
            $message = $result->errormsg;
        } elseif (isset($result->message) && is_string($result->message)) {
            $message = $result->message;
        }
        if (isset($result->code) && is_string($result->code)) {
            $message .= ' ' . $result->code;
        }

        if ($message === '') {
            return false;
        }

        $message = Tools::strtolower($message);

        return strpos($message, 'connectable platform not found') !== false
            || strpos($message, 'api key') !== false
            || strpos($message, 'installation_identity') !== false;
    }

    /**
     * Rechazo determinista de payload del gateway aunque venga con status 500:
     * ModuleApiService responde 500 'No ... supplied' a payloads vacios, que
     * son un fallo permanente del item (truncado/encoding), no una caida.
     */
    public static function isEmptyPayloadRejection($result)
    {
        if (!is_object($result) || !isset($result->errormsg) || !is_string($result->errormsg)) {
            return false;
        }

        $message = Tools::strtolower($result->errormsg);

        return strpos($message, 'no ') === 0 && strpos($message, 'supplied') !== false;
    }

    /**
     * True si el ultimo fallo es un rechazo DETERMINISTA de payload imputable
     * al contenido enviado: 400/422 con body JSON del gateway, o el 500
     * 'No ... supplied'. Excluye errores de cuenta (que son del run, no del
     * item) y 4xx sin body JSON (challenge de proxy = transitorio).
     */
    public static function isPermanentPayloadRejection($result)
    {
        $body = is_object($result) ? $result : self::getLastDecodedBody();

        if (self::isAccountLevelApiError($body)) {
            return false;
        }

        $status = self::getLastHttpStatus();
        if (($status === 400 || $status === 422) && is_object($body)) {
            return true;
        }

        return self::isEmptyPayloadRejection($body);
    }

    /**
     * Registra los metadatos del intento HTTP que acaba de terminar y evalua el
     * umbral de cupo restante para el pacing proactivo.
     */
    private static function recordResponseMeta($status, array $headers)
    {
        $remaining = null;
        if (isset($headers['x-ratelimit-remaining']) && is_numeric($headers['x-ratelimit-remaining'])) {
            $remaining = (int) $headers['x-ratelimit-remaining'];
        }
        $retryAfter = null;
        if (isset($headers['retry-after']) && is_numeric($headers['retry-after'])) {
            $retryAfter = (int) $headers['retry-after'];
        }

        self::$lastResponseMeta = array(
            'status' => (int) $status,
            'remaining' => $remaining,
            'retry_after' => $retryAfter,
        );

        if (
            self::$requestBudget !== null
            && self::$pauseReason === null
            && $remaining !== null
            && $status >= 200 && $status < 300
            && $remaining <= self::$minRemaining
        ) {
            self::$pauseReason = 'remaining_low';
        }
    }

    /**
     * Parsea el ultimo bloque de headers de una respuesta HTTP cruda (con
     * redirects cURL puede haber varios bloques separados por linea vacia).
     * Devuelve claves en minusculas.
     */
    private static function parseRawHeaderBlock($rawHeaders)
    {
        $blocks = preg_split('/\r?\n\r?\n/', trim((string) $rawHeaders));
        $lastBlock = '';
        foreach ($blocks as $block) {
            if (trim($block) !== '') {
                $lastBlock = $block;
            }
        }

        $headers = array();
        foreach (preg_split('/\r?\n/', $lastBlock) as $line) {
            $pos = strpos($line, ':');
            if ($pos !== false) {
                $name = strtolower(trim(substr($line, 0, $pos)));
                $value = trim(substr($line, $pos + 1));
                if ($name !== '') {
                    $headers[$name] = $value;
                }
            }
        }

        return $headers;
    }

    /** Endpoints ya registrados como omitidos por el modo demo en esta peticion. */
    private static $demoSkippedEndpoints = array();

    /** true solo mientras ReviGeneralModel::claimProduction()/undoProductionClaim() envian las unicas escrituras permitidas en demo. */
    public static $productionClaimInProgress = false;

    /**
     * GET publico (sin API key) que devuelve el JSON decodificado o null. Lo usa el modo
     * demo para leer los widgets de la cuenta demo de Revi en {widgets}/demo/api/widgets.
     */
    public function fetchPublicJson($fullUrl)
    {
        $error = '';
        $result = $this->callCurl($fullUrl, 'GET', array(), true, false, $error);
        if ($this->isTimeoutOrError($result, $error, false, (int) self::$lastResponseMeta['status'])) {
            return null;
        }

        return is_object($result) ? $result : null;
    }

    public function __construct($prestashopIdShop = null)
    {
        $this->prestashopIdShopExplicit = $prestashopIdShop !== null;
        $this->prestashopIdShop = $prestashopIdShop !== null ? (int) $prestashopIdShop : $this->getContextShopId();
        $this->REVI_API_WORKING_URL = Configuration::get('REVI_API_WORKING_URL', null, null, $this->prestashopIdShop);
    }

    private function getContextShopId()
    {
        if (Context::getContext()->shop && !empty(Context::getContext()->shop->id)) {
            return (int) Context::getContext()->shop->id;
        }

        return (int) Configuration::get('PS_SHOP_DEFAULT');
    }

    /**
     * Bases de la API con failover. REVI_API_BASES_OVERRIDE (lista separada por
     * comas) existe solo para el harness de verificacion (_dev/docker), donde
     * apunta al mock local. Doble guard: ademas de no estar definida en
     * produccion, solo se lee con _PS_MODE_DEV_ activo, para que un SetEnv de
     * un tercero no pueda redirigir el trafico (lleva la API key en cabecera).
     */
    private function getApiBaseUrls()
    {
        $override = (defined('_PS_MODE_DEV_') && _PS_MODE_DEV_) ? getenv('REVI_API_BASES_OVERRIDE') : false;
        if (!empty($override)) {
            $urls = array();
            foreach (explode(',', $override) as $overrideUrl) {
                $overrideUrl = trim($overrideUrl);
                if ($overrideUrl !== '') {
                    $urls[] = rtrim($overrideUrl, '/') . '/';
                }
            }
            if (!empty($urls)) {
                return $urls;
            }
        }

        return [
            $this->REVI_API_URL,
            $this->REVI_API_URL_PUBLIC,
            $this->REVI_API_URL_BRIDGE,
        ];
    }

    public static function newSyncRunId()
    {
        // Opaque correlation ID, never used for authentication.
        $bytes = function_exists('openssl_random_pseudo_bytes') ? openssl_random_pseudo_bytes(16) : false;
        return $bytes !== false ? bin2hex($bytes) : md5(uniqid((string) mt_rand(), true));
    }

    public static function isSyncRunId($value)
    {
        return is_string($value) && preg_match('/\A[a-f0-9]{32}\z/', $value) === 1;
    }

    public static function correlateSyncRun($runId, $shopId)
    {
        self::$syncRunId = self::isSyncRunId($runId) ? $runId : null;
        self::$syncRunAccountScope = self::$syncRunId !== null
            ? ReviGeneralModel::getAccountScopeForShop($shopId)
            : null;
    }

    private function syncBatchHeaders($endpoint, $method, $data)
    {
        if (self::$syncRunId === null || strtoupper($method) !== 'POST'
            || !in_array($endpoint, array('orders', 'products'), true) || !is_array($data) || empty($data[$endpoint])) {
            return array();
        }

        $scope = $this->prestashopIdShopExplicit
            ? ReviGeneralModel::getAccountScopeForShop($this->prestashopIdShop)
            : ReviGeneralModel::getCurrentAccountScope();
        if ($scope !== self::$syncRunAccountScope) {
            return array();
        }

        return array(
            'X-Revi-Sync-Run: ' . self::$syncRunId,
            'X-Revi-Sync-Batch: ' . self::newSyncRunId(),
        );
    }

    public function reportSyncRunStart($runId, $source)
    {
        $this->sendSyncRunEvent(array('event' => 'start', 'run_id' => $runId, 'source' => $source));
    }

    public function reportSyncRunFinish($runId, $status, $pendingOrders = null, $pendingProducts = null)
    {
        $payload = array('event' => 'finish', 'run_id' => $runId, 'status' => $status);
        if (is_numeric($pendingOrders) && $pendingOrders >= 0) {
            $payload['pending_orders'] = (int) $pendingOrders;
        }
        if (is_numeric($pendingProducts) && $pendingProducts >= 0) {
            $payload['pending_products'] = (int) $pendingProducts;
        }
        $this->sendSyncRunEvent($payload);
    }

    private function sendSyncRunEvent(array $payload)
    {
        try {
            if (!self::isSyncRunId($payload['run_id']) || ReviGeneralModel::isDemoMode() || !$this->getAccountApiKey()) {
                return;
            }

            $urls = $this->getApiBaseUrls();
            $preferred = Configuration::get('REVI_API_WORKING_URL', null, null, $this->prestashopIdShop);
            $url = (in_array($preferred, $urls, true) ? $preferred : $urls[0]) . 'syncRun';
            $error = '';
            // One short attempt using the normal authentication headers. A
            // telemetry response must never affect sync, retry, budget or demo.
            $this->callCurl($url, 'POST', $payload, true, false, $error, 0, array(), true);
        } catch (Exception $error) {
            // Best effort on legacy PHP runtimes.
        } catch (Throwable $error) {
            // Best effort on PHP 7+.
        }
    }

    /**
     * Método principal de llamada a la API
     */
    public function reviCURL($url, $request_type = 'GET', $data = array(), $json_decode = true, $debug = false, $allowRateLimitRetries = null)
    {
        if (!$this->prestashopIdShopExplicit) {
            $this->prestashopIdShop = $this->getContextShopId();
        }

        // Modo «datos de demo»: kill-switch central. Solo pasan las lecturas de
        // configuracion; cualquier otro endpoint (pedidos, productos, moduleVersion,
        // createNewReviewLink, ratings...) se descarta sin HTTP. La API repite el
        // corte con 409 si algo se escapara (cabecera X-Revi-Demo-Mode).
        $claiming = self::$productionClaimInProgress && in_array((string) $url, array('claimProduction', 'undoProductionClaim'), true);
        if (ReviGeneralModel::isDemoMode() && !$claiming && !in_array((string) $url, ReviGeneralModel::getDemoAllowedEndpoints(), true)) {
            if (!isset(self::$demoSkippedEndpoints[(string) $url])) {
                self::$demoSkippedEndpoints[(string) $url] = true;
                ReviLogger::info('Demo mode: request skipped', array('endpoint' => (string) $url, 'shop_id' => (int) $this->prestashopIdShop));
            }

            return (object) array('success' => false, 'demo_skipped' => true, 'errormsg' => 'demo_mode');
        }
        $interactive = self::isInteractiveRequest();
        if ($interactive && self::isCircuitOpen()) {
            self::$lastResponseMeta = array('status' => 0, 'remaining' => null, 'retry_after' => null);
            self::$lastDecodedBody = null;
            $this->debugLog($debug, 'Revi API call skipped: circuit breaker open after a recent failure', array('endpoint' => $url));

            return false;
        }

        $this->REVI_API_WORKING_URL = Configuration::get('REVI_API_WORKING_URL', null, null, $this->prestashopIdShop);

        $urls = $this->getApiBaseUrls();

        // Si ya tenemos una URL que funcionó, la ponemos delante
        if ($this->REVI_API_WORKING_URL && in_array($this->REVI_API_WORKING_URL, $urls)) {
            array_unshift($urls, $this->REVI_API_WORKING_URL);
            $urls = array_values(array_unique($urls));
        }

        // Fuera del contexto de sincronizacion (hooks de checkout, backoffice)
        // el failover se limita a 2 bases: con la API caida, el peor caso de un
        // hook baja de 3 bases x 30s a 2 x (5+10)s. El cron con 3 bases sigue
        // siendo la via robusta de recuperacion (PS-PERF-011).
        if (!self::$rateLimitRetriesEnabled && count($urls) > 2) {
            $urls = array_slice($urls, 0, 2);
        }
        if ($interactive) {
            $urls = array_slice($urls, 0, 1);
        }

        if ($allowRateLimitRetries === null) {
            $allowRateLimitRetries = self::$rateLimitRetriesEnabled;
        }
        // El llamador puede encadenar líneas de pedido después de vaciar el
        // outbox. Conservar el 429 original hasta que termine esta ejecución.
        if (self::$rateLimitRetriesEnabled && self::$lastRateLimitFailure !== null) {
            return false;
        }
        // Create the batch ID once, before cURL fallback, redirects or retries.
        $syncHeaders = $this->syncBatchHeaders($url, $request_type, $data);

        foreach ($urls as $baseUrl) {
            $fullUrl = $baseUrl . $url;
            $error = '';
            $attempt = 0;

            do {
                $result = $this->callCurl($fullUrl, $request_type, $data, $json_decode, $debug, $error, 0, $syncHeaders);
                $rateLimit = self::getRateLimitDetails(
                    $result,
                    (int) self::$lastResponseMeta['status'],
                    self::$lastResponseMeta['retry_after']
                );

                if ($rateLimit !== null && self::$workBudget !== null) {
                    self::$workBudget->rateLimited();
                }
                // Nunca acortar Retry-After para encajarlo en el máximo de espera.
                // Si no cabe, dejar el trabajo pendiente para el próximo ciclo.
                $retryFits = $rateLimit === null || ($rateLimit['retry_after'] <= 30
                    && !self::shouldPauseSync()
                    && (self::$workBudget === null || self::$workBudget->canStart('http', $rateLimit['retry_after'])));
                if ($rateLimit !== null && isset($data['events_json'])) {
                    $cost = count((array) json_decode($data['events_json'], true));
                    $retryFits = $retryFits && self::getRemainingBudget() >= $cost
                        && (self::$workBudget === null || self::$workBudget->remaining()
                            >= $rateLimit['retry_after'] + 1.15 * $cost * self::$workBudget->estimate('http'));
                }
                if ($rateLimit === null || !$allowRateLimitRetries || $attempt >= 3 || !$retryFits) {
                    if ($rateLimit !== null && $allowRateLimitRetries && ($attempt >= 3 || !$retryFits)) {
                        if (self::$rateLimitRetriesEnabled) {
                            self::$pauseReason = 'rate_limited';
                        }
                        self::$lastRateLimitFailure = array(
                            'endpoint' => (string) $url,
                            'retry_after' => (int) $rateLimit['retry_after'],
                            'retries' => (int) $attempt,
                            'total_attempts' => (int) $attempt + 1,
                            'http_status' => (int) self::$lastResponseMeta['status'],
                            'shop_id' => (int) $this->prestashopIdShop,
                        );
                        ReviLogger::warning('Revi API rate limit retries exhausted', self::$lastRateLimitFailure);
                    }
                    break;
                }

                $attempt++;
                $waitSeconds = (int) $rateLimit['retry_after'];

                ReviLogger::warning('Revi API rate limit reached, retrying request', array(
                    'endpoint' => $url,
                    'wait_seconds' => $waitSeconds,
                    'attempt' => $attempt,
                    'shop_id' => $this->prestashopIdShop,
                ));

                sleep($waitSeconds);
                $error = '';
            } while (true);

            if (!$this->isTimeoutOrError($result, $error, $debug, (int) self::$lastResponseMeta['status'])) {
                // Guardar la URL funcional en la configuración, solo con respuesta
                // 2xx real: un 4xx logico no acredita la base y un 5xx (que ya no
                // llega aqui) mucho menos.
                $lastStatus = (int) self::$lastResponseMeta['status'];
                if ($lastStatus >= 200 && $lastStatus < 300) {
                    Configuration::updateValue('REVI_API_WORKING_URL', $baseUrl, false, null, $this->prestashopIdShop);
                    if ($interactive) {
                        self::closeCircuit();
                    }
                }

                return $result;
            }
        }

        // Solo un fallo de transporte (sin respuesta) o un 5xx pausa el resto de
        // llamadas interactivas: un 4xx es una respuesta de la API, no una caida.
        $failedStatus = (int) self::$lastResponseMeta['status'];
        if ($interactive && ($failedStatus === 0 || $failedStatus >= 500)) {
            self::openCircuit();
        }

        $this->debugLog($debug, 'All Revi API URLs failed or timed out', array('endpoint' => $url));

        return false;
    }

    /**
     * Detecta respuestas de rate limit con espera sugerida.
     *
     * Deteccion primaria: status HTTP 429 (con Retry-After de cabecera si el
     * transporte lo capturo). Fallback: sniffing del body, que cubre respuestas
     * 200 con error logico y proxies que reescriben el status.
     */
    public static function getRateLimitDetails($result, $status = 0, $headerRetryAfter = null)
    {
        $isRateLimit = ((int) $status === 429);

        if (!$isRateLimit) {
            if (!is_object($result)) {
                return null;
            }

            // No convertir mensajes informativos de una respuesta exitosa en un 429.
            if (
                isset($result->success)
                && ($result->success === true || $result->success === 1 || $result->success === '1' || $result->success === 'true')
            ) {
                return null;
            }

            if (isset($result->error) && is_string($result->error) && Tools::strtolower($result->error) === 'too many requests') {
                $isRateLimit = true;
            }

            if (
                !$isRateLimit
                && isset($result->message)
                && is_string($result->message)
                && strpos(Tools::strtolower($result->message), 'rate limit') !== false
            ) {
                $isRateLimit = true;
            }

            if (!$isRateLimit) {
                return null;
            }
        }

        // Prioridad de la espera: cabecera Retry-After > retry_after del body > 5s.
        if ($headerRetryAfter !== null && is_numeric($headerRetryAfter) && (int) $headerRetryAfter > 0) {
            $retryAfter = (int) $headerRetryAfter;
        } elseif (is_object($result) && isset($result->retry_after) && is_numeric($result->retry_after)) {
            $retryAfter = (int) $result->retry_after;
        } else {
            $retryAfter = 5;
        }

        return array(
            'retry_after' => max(1, $retryAfter),
        );
    }

    /**
     * Decide qué transporte usar (cURL o fopen)
     */
    private function callCurl($url, $request_type = 'GET', $data = [], $json_decode = true, $debug = false, &$error = '', $redirectDepth = 0, array $syncHeaders = array(), $syncEvent = false)
    {
        if (self::$workBudget !== null && ($syncEvent
            ? self::$workBudget->remaining(true) < 0.15
            : (self::shouldPauseSync() || !self::$workBudget->canStart()))) {
            if (!$syncEvent) {
                if (self::$pauseReason === null) {
                    self::$workBudget->stopForTime();
                }
                self::$lastResponseMeta = array('status' => 0, 'remaining' => null, 'retry_after' => null);
                self::$lastDecodedBody = null;
                $error = 'Sync deadline or request budget reached';
            }
            return false;
        }

        if (function_exists('curl_init')) {
            $result = $this->callWithCurl($url, $request_type, $data, $json_decode, $debug, $error, $redirectDepth, $syncHeaders, $syncEvent);

            if ($syncEvent || !$this->shouldFallbackToFopen($result, $error)) {
                return $result;
            }

            $this->debugLog($debug, 'Retrying Revi API call with fopen due to local SSL certificate validation error', array('url' => $url));

            $error = '';
        }

        if (ini_get('allow_url_fopen')) {
            if (self::$workBudget !== null && !$syncEvent && (self::shouldPauseSync() || !self::$workBudget->canStart())) {
                self::$workBudget->stopForTime();
                return false;
            }
            return $this->callWithFopen($url, $request_type, $data, $json_decode, $debug, $error, $syncHeaders, $syncEvent);
        }

        $this->debugLog($debug, 'No HTTP transport available for Revi API call', array('url' => $url));

        return false;
    }

    /**
     * Detecta errores locales de certificado en cURL y permite reintentar con fopen.
     */
    private function shouldFallbackToFopen($result, $error)
    {
        if (!ini_get('allow_url_fopen')) {
            return false;
        }

        if ($result !== false && $result !== null) {
            return false;
        }

        if (!is_string($error) || $error === '') {
            return false;
        }

        $normalizedError = Tools::strtolower($error);

        return strpos($normalizedError, 'ssl certificate problem') !== false
            || strpos($normalizedError, 'unable to get local issuer certificate') !== false
            || strpos($normalizedError, 'certificate verify failed') !== false;
    }

    public static function availableSyncUnits()
    {
        if (self::$requestBudget === null || self::shouldPauseSync()) {
            return 0;
        }
        $capacity = self::getRemainingBudget();
        // A 429's header describes the expired window after Retry-After.
        if (self::$lastResponseMeta['status'] !== 429 && isset(self::$lastResponseMeta['remaining'])) {
            $capacity = min($capacity, max(0, self::$lastResponseMeta['remaining'] - self::$minRemaining));
        }

        return $capacity;
    }

    // The gateway charges one unit per event. Reserve the entire batch before
    // each physical attempt, including failover, redirects and stream fallback.
    private static function chargeSyncRequest($data = array())
    {
        $units = 1;
        if (isset($data['events_json'])) {
            $events = json_decode($data['events_json'], true);
            if (!is_array($events) || count($events) < 2 || count($events) > min(5, self::availableSyncUnits())) {
                return false;
            }
            $units = count($events);
        }
        for ($i = 0; $i < $units; ++$i) {
            if (self::$workBudget !== null && self::$requestBudget !== null) {
                self::$workBudget->chargeRequest(self::getRemainingBudget());
            }
            ++self::$requestsUsed;
        }

        return $units;
    }

    private function isAllowedRedirectUrl($url)
    {
        $parts = parse_url($url);

        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }

        $scheme = Tools::strtolower($parts['scheme']);
        $host = Tools::strtolower($parts['host']);

        return $scheme === 'https'
            && ($host === 'revi.io' || Tools::substr($host, -8) === '.revi.io' || $host === 'api.revi7.com');
    }

    /**
     * Llamada vía cURL
     */
    private function callWithCurl($url, $request_type, $data, $json_decode, $debug, &$error, $redirectDepth = 0, array $syncHeaders = array(), $syncEvent = false)
    {
        $headers = array_merge($this->buildHeaders($request_type), $syncHeaders);
        $method  = strtoupper($request_type);

        $ch = curl_init();

        if ($method === 'GET' && !empty($data)) {
            $url .= '?' . http_build_query($data);
        }

        // Timeouts por contexto (PS-PERF-011): los hooks de checkout y el
        // backoffice no pueden colgarse 30s por intento — 5s de conexion y 10s
        // totales bastan para el gateway sano y acotan el peor caso. El cron y
        // el sync manual conservan 30/30 (payloads grandes de products).
        $interactive = self::isInteractiveRequest();
        $connectTimeout = self::$rateLimitRetriesEnabled ? 30 : ($interactive ? self::INTERACTIVE_CONNECT_TIMEOUT : 5);
        $totalTimeout = self::$rateLimitRetriesEnabled ? 30 : ($interactive ? self::INTERACTIVE_TIMEOUT : 10);
        if ($syncEvent) {
            $connectTimeout = 1;
            $totalTimeout = 2;
        }

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            // Necesario para leer X-RateLimit-Remaining y Retry-After; el body
            // se separa despues con CURLINFO_HEADER_SIZE.
            CURLOPT_HEADER         => true,
            CURLOPT_CONNECTTIMEOUT => $connectTimeout,
            CURLOPT_TIMEOUT        => $totalTimeout,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_USERAGENT      => self::getModuleUserAgent(),
            CURLOPT_FOLLOWLOCATION => false,
        ]);

        if (self::$workBudget !== null) {
            $milliseconds = max(1, (int) floor(self::$workBudget->remaining($syncEvent) * 1000));
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT_MS, min($connectTimeout * 1000, $milliseconds));
            curl_setopt($ch, CURLOPT_TIMEOUT_MS, min($totalTimeout * 1000, $milliseconds));
        }

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        }

        $this->debugLog($debug, 'Revi API cURL request', array('url' => $url, 'headers' => $this->redactHeaders($headers)));

        $units = $syncEvent ? 0 : self::chargeSyncRequest($data);
        if ($units === false) {
            curl_close($ch);
            return false;
        }

        $started = self::$workBudget !== null ? self::$workBudget->now() : null;
        $rawResponse = curl_exec($ch);
        if (!$syncEvent && self::$workBudget !== null) {
            self::$workBudget->observe('http', $started, $units);
        }
        $status      = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize  = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $redirectUrl = curl_getinfo($ch, CURLINFO_REDIRECT_URL) ?: null;
        $error       = curl_error($ch);
        curl_close($ch);
        if ($syncEvent) {
            return null;
        }

        $responseHeaders = array();
        $response = $rawResponse;
        if (is_string($rawResponse) && $headerSize > 0) {
            $responseHeaders = self::parseRawHeaderBlock(substr($rawResponse, 0, $headerSize));
            $response = (string) substr($rawResponse, $headerSize);
        }

        self::recordResponseMeta($status, $responseHeaders);

        // Manejo manual de redirecciones si FOLLOWLOCATION está desactivado
        if (
            !$redirectUrl && in_array($status, [301, 302, 303, 307, 308])
            && isset($responseHeaders['location']) && $responseHeaders['location'] !== ''
        ) {
            $redirectUrl = $responseHeaders['location'];
        }

        if ($redirectUrl) {
            if (strpos($redirectUrl, 'http://') !== 0 && strpos($redirectUrl, 'https://') !== 0) {
                $parts = parse_url($url);
                if (isset($parts['scheme'], $parts['host'])) {
                    $redirectUrl = $parts['scheme'] . '://' . $parts['host'] . '/' . ltrim($redirectUrl, '/');
                }
            }

            if ($redirectDepth >= 3) {
                $error = 'Maximum redirect depth reached';
                ReviLogger::warning('Rejected Revi API redirect: maximum depth reached', array(
                    'url' => $url,
                    'redirect_url' => $redirectUrl,
                    'shop_id' => $this->prestashopIdShop,
                ));

                return false;
            }

            if (!$this->isAllowedRedirectUrl($redirectUrl)) {
                $error = 'Rejected redirect destination';
                ReviLogger::warning('Rejected Revi API redirect: invalid destination', array(
                    'url' => $url,
                    'redirect_url' => $redirectUrl,
                    'shop_id' => $this->prestashopIdShop,
                ));

                return false;
            }

            return $this->callCurl($redirectUrl, $request_type, $data, $json_decode, $debug, $error, $redirectDepth + 1, $syncHeaders);
        }

        $processed = $this->processResponse($response, $json_decode, $debug, $error);

        $this->detectHtmlChallenge($processed, $status, $response, $url);
        $this->detectServerDemoRejection((int) $status, $processed, $url);

        return $processed;
    }

    /**
     * 409 DEMO_MODE con reason installation_not_production: Revi ya tiene otra web
     * fijada como tienda real para esta clave de conexion. La instalacion entra en
     * demo automatico en el acto, de modo que el resto del ciclo (pedidos, productos,
     * catalogo de estados) se corta en reviCURL sin mas HTTP.
     */
    private function detectServerDemoRejection($status, $processed, $url)
    {
        if ($this->candidateApiKey !== null) {
            return;
        }
        if ($status !== 409 || !is_object($processed) || !isset($processed->code) || $processed->code !== 'DEMO_MODE') {
            return;
        }
        $reason = isset($processed->reason) && is_scalar($processed->reason) ? (string) $processed->reason : '';
        if ($reason !== 'installation_not_production') {
            return;
        }
        $host = isset($processed->production_host) && is_scalar($processed->production_host) ? (string) $processed->production_host : '';
        $entered = ReviGeneralModel::enterServerDemoMode($host);
        ReviGeneralModel::applyProductionClaim($processed);
        if ($entered) {
            ReviLogger::warning('Revi rejected a write from this web: another web is the live store for this connection', array(
                'endpoint' => (string) $url,
                'production_host' => $host,
                'shop_id' => (int) $this->prestashopIdShop,
            ));
        }
    }

    /**
     * Un 403/503 con body HTML donde esperamos JSON encaja con un challenge de
     * Cloudflare (api.revi.io va tras su proxy desde 2026-08-16). Se trata como
     * transitorio (el caller hara failover), pero se deja rastro explicito para
     * distinguirlo de una caida real del gateway.
     */
    private function detectHtmlChallenge($processed, $status, $response, $url)
    {
        if (
            $processed === false
            && ($status === 403 || $status === 503)
            && is_string($response)
            && stripos($response, '<html') !== false
        ) {
            ReviLogger::warning('cloudflare_challenge_suspected', array(
                'url' => $url,
                'status' => (int) $status,
                'shop_id' => (int) $this->prestashopIdShop,
            ));
        }
    }

    /**
     * Llamada vía file_get_contents (fallback)
     */
    private function callWithFopen($url, $request_type, $data, $json_decode, $debug, &$error, array $syncHeaders = array(), $syncEvent = false)
    {
        $headers = array_merge($this->buildHeaders($request_type), $syncHeaders);
        $method  = strtoupper($request_type);

        $options = [
            'http' => [
                'method'  => $method,
                'header'  => implode("\r\n", $headers),
                // Mismo criterio de timeouts por contexto que callWithCurl.
                'timeout' => self::$rateLimitRetriesEnabled ? 30 : (self::isInteractiveRequest() ? self::INTERACTIVE_TIMEOUT : 10),
            ]
        ];

        if ($method === 'POST') {
            $options['http']['content'] = http_build_query($data);
        }

        if ($method === 'GET' && !empty($data)) {
            $url .= '?' . http_build_query($data);
        }

        // Sin ignore_errors fopen devuelve false en 4xx/5xx y perderiamos el body
        // (retry_after del 429) y el status.
        $options['http']['ignore_errors'] = true;
        if ($syncEvent) {
            $options['http']['timeout'] = 2;
            $options['http']['follow_location'] = 0;
        }

        $started = null;
        if (self::$workBudget !== null) {
            $started = self::$workBudget->now();
            $options['http']['timeout'] = min($options['http']['timeout'], max(0.001, self::$workBudget->remaining($syncEvent)));
        }
        $context  = stream_context_create($options);
        $units = $syncEvent ? 0 : self::chargeSyncRequest($data);
        if ($units === false) {
            return false;
        }
        $response = @file_get_contents($url, false, $context);
        if (!$syncEvent && self::$workBudget !== null) {
            self::$workBudget->observe('http', $started, $units);
        }
        if ($syncEvent) {
            return null;
        }

        $status = 0;
        $responseHeaders = array();
        if (isset($http_response_header) && is_array($http_response_header)) {
            // Con redirects la variable acumula todos los bloques; localizar la
            // ultima linea de status y parsear solo lo que viene despues.
            $lastStatusIndex = 0;
            foreach ($http_response_header as $index => $line) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $matches)) {
                    $status = (int) $matches[1];
                    $lastStatusIndex = $index;
                }
            }
            $lastBlockLines = array_slice($http_response_header, $lastStatusIndex);
            $responseHeaders = self::parseRawHeaderBlock(implode("\r\n", $lastBlockLines));
        }

        self::recordResponseMeta($status, $responseHeaders);

        $this->debugLog($debug, 'Revi API fopen request', array('url' => $url, 'headers' => $this->redactHeaders($headers)));

        $processed = $this->processResponse($response, $json_decode, $debug, $error);

        $this->detectHtmlChallenge($processed, $status, $response, $url);
        $this->detectServerDemoRejection((int) $status, $processed, $url);

        return $processed;
    }

    /**
     * Construye headers según método
     */
    private function buildHeaders($request_type)
    {
        $method = strtoupper($request_type);
        $installationId = $this->ensureInstallationId();

        $headersAssoc = [
            'Accept' => 'application/json',
            'Content-Type' => ($method === 'POST')
                ? 'application/x-www-form-urlencoded'
                : 'application/json',
            'X-API-KEY' => $this->getAccountApiKey(),
            'X-Revi-Installation-ID' => $installationId,
            'X-Revi-Integration' => 'prestashop',
            'X-Revi-Shop-Domain' => class_exists('Tools') ? Tools::getShopDomainSsl(true) : '',
            'X-Revi-Native-Shop-Ids' => (string) $this->prestashopIdShop,
        ];

        // Modo «datos de demo»: la API no observa la identidad de esta instalacion ni
        // acepta escrituras (409) cuando ve esta cabecera.
        if (ReviGeneralModel::isDemoMode() && !self::$productionClaimInProgress) {
            $headersAssoc['X-Revi-Demo-Mode'] = '1';
        }

        $headers = [];
        foreach ($headersAssoc as $key => $value) {
            $headers[] = $key . ': ' . $value;
        }



        return $headers;
    }

    /**
     * API key de la cuenta a la que pertenece la peticion. Un modelo creado para una
     * tienda concreta usa la cuenta de ESA tienda (el sync recorre tiendas y el
     * back-office puede estar en "Todas las tiendas"); el resto sigue el scope de
     * cuenta vigente. Sin tiendas con cuenta propia ambos caminos leen la fila global.
     */
    private $candidateApiKey;

    public function readDemoCandidate($apiKey)
    {
        $this->candidateApiKey = $apiKey;
        try {
            $response = $this->reviCURL('connectedPlatformSettings', 'GET', array('demo_identity_check' => 1));
        } catch (Exception $e) {
            $this->candidateApiKey = null;
            throw $e;
        } catch (Throwable $e) {
            $this->candidateApiKey = null;
            throw $e;
        }
        $this->candidateApiKey = null;
        return $response;
    }

    private function getAccountApiKey()
    {
        if ($this->candidateApiKey !== null) {
            return $this->candidateApiKey;
        }
        if ($this->prestashopIdShopExplicit) {
            return ReviGeneralModel::getAccountConfigForShop('REVI_API_KEY', $this->prestashopIdShop);
        }

        return ReviGeneralModel::getConfig('REVI_API_KEY');
    }

    /** Identidad estable de esta instalacion (la regenera si la BD se copio a otro host). */
    public static function getInstallationId()
    {
        $model = new self();

        return $model->ensureInstallationId();
    }

    /**
     * Huella del host principal de la tienda. Una copia de la BD en otro dominio
     * (staging) no debe compartir identidad de instalacion con la tienda real: si el
     * host cambia, el id se regenera. Se usa el dominio de la tienda por defecto, no el
     * del contexto, para que el multitienda no haga bailar el id al recorrer tiendas.
     */
    public static function currentInstallationHostHash()
    {
        $idShop = (int) Configuration::get('PS_SHOP_DEFAULT');
        $domain = (string) Configuration::get('PS_SHOP_DOMAIN_SSL', null, null, $idShop);
        if (trim($domain) === '') {
            $domain = (string) Configuration::get('PS_SHOP_DOMAIN', null, null, $idShop);
        }
        if (trim($domain) === '' && class_exists('Tools')) {
            $domain = (string) Tools::getShopDomainSsl(false);
        }
        $domain = strtolower(trim($domain));
        $domain = preg_replace('#^https?://#', '', $domain);
        $domain = preg_replace('#^www\.#', '', $domain);
        $domain = rtrim($domain, '/');

        return $domain === '' ? '' : md5($domain);
    }

    private function ensureInstallationId()
    {
        $installationId = strtolower(trim((string) Configuration::get('REVI_INSTALLATION_ID', null, 0, 0)));
        $currentHost = self::currentInstallationHostHash();
        $boundHost = strtolower(trim((string) Configuration::get('REVI_INSTALLATION_HOST', null, 0, 0)));
        if (preg_match('/^[a-f0-9]{32}$/', $installationId)) {
            if ($boundHost === '' || $currentHost === '') {
                // Instalaciones anteriores a 8.3.0: se ata la identidad existente al host actual.
                if ($currentHost !== '') {
                    Configuration::updateValue('REVI_INSTALLATION_HOST', $currentHost, false, 0, 0);
                }

                return $installationId;
            }
            if ($boundHost === $currentHost) {
                return $installationId;
            }
            ReviLogger::warning('Shop host changed since the installation id was issued: issuing a new installation id', array(
                'previous_installation_id' => $installationId,
            ));
            $installationId = '';
        }
        if (function_exists('openssl_random_pseudo_bytes')) {
            $bytes = openssl_random_pseudo_bytes(16);
            $installationId = $bytes !== false ? bin2hex($bytes) : '';
        }
        if (empty($installationId)) {
            $installationId = md5(uniqid((string) mt_rand(), true));
        }
        Configuration::updateValue('REVI_INSTALLATION_ID', $installationId, false, 0, 0);
        Configuration::updateValue('REVI_INSTALLATION_HOST', $currentHost, false, 0, 0);
        return $installationId;
    }

    /**
     * Procesa la respuesta (debug + JSON decode opcional)
     */
    private function processResponse($response, $json_decode, $debug, $error = '')
    {
        $this->debugLog($debug && !empty($response), 'Revi API raw response', array('response' => $response));

        self::$lastDecodedBody = null;

        if (!empty($response)) {
            if ($json_decode) {
                $decoded = json_decode($response, false);
                if (json_last_error() === JSON_ERROR_NONE) {
                    self::$lastDecodedBody = is_object($decoded) ? $decoded : null;
                    return $decoded;
                }

                return false;
            }
            return $response;
        }

        $this->debugLog($debug && $error, 'Revi API transport error', array('error' => $error));

        return false;
    }

    /**
     * Comprueba si hubo timeout o error que justifique failover a otra base.
     * Un 5xx es transitorio y prueba la siguiente base; un 4xx logico (excepto
     * el caso Varnish de 'api key') es determinista y NO hace failover; un 429
     * tampoco (el limite pertenece a la credencial, no a la URL).
     */
    private function isTimeoutOrError($result, $error, $debug = false, $status = 0)
    {
        $this->debugLog($debug, 'Revi API timeout/error probe', array('result' => $result, 'error' => $error, 'status' => $status));

        if ((int) $status >= 500) {
            $this->debugLog($debug, 'Revi API call considered failed', array('reason' => 'http_5xx'));
            return true;
        }

        if ((int) $status === 429) {
            // Rate limit: no es un fallo de la base, no rotar de URL.
            $this->debugLog($debug, 'Revi API call rate limited, no failover');
            return false;
        }

        if (!empty($error) || $result === false || $result === null) {
            $this->debugLog($debug, 'Revi API call considered failed', array('reason' => 'empty_error_false_or_null'));
            return true;
        }

        if (
            is_string($result) &&
            (stripos($result, 'timed out') !== false || stripos($result, 'timeout') !== false)
        ) {
            $this->debugLog($debug, 'Revi API call considered failed', array('reason' => 'timeout_string'));
            return true;
        }

        // Treat auth rejection as error so failover tries the next URL
        // (Varnish on revi.io strips X-API-KEY header, causing false rejections)
        if (
            is_object($result)
            && isset($result->success)
            && ($result->success === false || $result->success === 0 || $result->success === '0' || $result->success === 'false')
            && isset($result->errormsg)
        ) {
            $msg = strtolower($result->errormsg);
            if (strpos($msg, 'api key') !== false) {
                $this->debugLog($debug, 'Revi API call considered failed', array('reason' => 'auth_rejected'));
                return true;
            }
        }

        $this->debugLog($debug, 'Revi API call considered successful');

        return false;
    }

    private function debugLog($enabled, $message, array $context = array())
    {
        if (!$enabled) {
            return;
        }

        $context['shop_id'] = $this->prestashopIdShop;
        ReviLogger::info($message, $context);
    }

    private function redactHeaders(array $headers)
    {
        foreach ($headers as $index => $header) {
            if (stripos($header, 'X-API-KEY:') === 0) {
                $headers[$index] = 'X-API-KEY: [redacted]';
            }
        }

        return $headers;
    }
}
