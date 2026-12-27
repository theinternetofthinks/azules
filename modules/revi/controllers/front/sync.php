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

class ReviSyncModuleFrontController extends ModuleFrontController
{
    public $reviCurlModel;
    public $reviDatabaseModel;
    public $reviGeneralModel;
    public $reviOrdersModel;
    public $reviProductsModel;

    public $subscription;

    public $totalCycles = 200;
    public $limitOrders = 10;
    public $limitProducts = 10;
    private $syncRunId;

    public function init()
    {
        // Deshabilitar toda caché
        header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0, s-maxage=0');
        header('Pragma: no-cache');
        header('Expires: 0');

        parent::init();
    }

    public function initContent()
    {
        parent::initContent();

        $this->reviCurlModel = new ReviCurlModel();
        $this->reviDatabaseModel = new ReviDatabaseModel();
        $this->reviGeneralModel = new ReviGeneralModel();
        $this->reviOrdersModel = new ReviOrdersModel();
        $this->reviProductsModel = new ReviProductsModel();

        $prestashopIdShop = $this->context->shop->id;

        // Validar token cron. Authorization: Bearer is preferred; ?token= stays for legacy links.
        $token = $this->getRequestToken();
        // Credenciales de la cuenta de la tienda del dominio: global, o la propia si la tiene.
        $reviToken = ReviGeneralModel::getConfig('REVI_CRON_TOKEN');
        $reviSecurityKey = ReviGeneralModel::getConfig('REVI_SECURITY_KEY');


        // No refrescar configuracion antes de autenticar. Aunque el caller no
        // pudiera controlar la respuesta de Revi, antes una request anonima
        // podia provocar una llamada saliente y escrituras en Configuration.
        if (!$token) {
            $this->setHttpStatus(403);
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'error',
                'message' => $this->module->l('Acceso denegado: token no válido.', 'sync')
            ]);
            exit;
        }

        if (empty($reviToken) && empty($reviSecurityKey)) {
            $this->setHttpStatus(503);
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'error',
                'message' => $this->module->l('Error de configuración: faltan tokens.', 'sync')
            ]);
            exit;
        }

        // Si falta la security key, solo un cron token YA persistido puede
        // autorizar el refresh que la recupera desde Revi.
        if (empty($reviSecurityKey)) {
            if (empty($reviToken) || !$this->timingSafeEquals($reviToken, $token)) {
                $this->setHttpStatus(403);
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => 'error',
                    'message' => $this->module->l('Acceso denegado: token no válido.', 'sync')
                ]);
                exit;
            }
            $this->reviGeneralModel->updateConfiguration();
            $reviSecurityKey = ReviGeneralModel::getConfig('REVI_SECURITY_KEY');
        }

        // Instalacion actualizada por FTP sin pasar por el backoffice: el token cron
        // solo lo creaban install/upgrade/getContent, y sin el la sync quedaba muerta
        // hasta que alguien abriera Configurar (ticket Support #7977). Si el caller ya
        // presenta la security_key valida, crear el token aqui mismo (mismo nivel de
        // confianza: la security_key tambien autoriza este endpoint).
        if (empty($reviToken) && !empty($reviSecurityKey) && $token && $this->timingSafeEquals($reviSecurityKey, $token)) {
            $reviToken = Tools::passwdGen(32);
            ReviGeneralModel::setConfig('REVI_CRON_TOKEN', $reviToken);
            ReviLogger::info('Cron token self-healed from security key auth');
        }

        if (empty($reviToken) || empty($reviSecurityKey)) {
            $this->setHttpStatus(503);
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'error',
                'message' => $this->module->l('Error de configuración: faltan tokens.', 'sync')
            ]);
            exit;
        }

        if (!$token || (!$this->timingSafeEquals($reviToken, $token) && !$this->timingSafeEquals($reviSecurityKey, $token))) {
            $this->setHttpStatus(403);
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'error',
                'message' => $this->module->l('Acceso denegado: token no válido.', 'sync')
            ]);
            exit;
        }

        // Modo «datos de demo»: la tienda de pruebas no sincroniza nada (200 explicito).
        if (ReviGeneralModel::isDemoMode()) {
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'skipped',
                'reason' => 'demo_mode',
                'message' => $this->module->l('La sincronización de pedidos y productos se omite mientras el modo de datos de demostración está activo.', 'sync')
            ]);
            exit;
        }

        $apiKey = ReviGeneralModel::getConfig('REVI_API_KEY');
        if (empty($apiKey)) {
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'error',
                'message' => $this->module->l('Sincronización omitida: falta configurar la API key de Revi.', 'sync')
            ]);
            exit;
        }

        $this->subscription = ReviGeneralModel::getConfig('REVI_SUBSCRIPTION');

        $isAjaxCycle = isset($_GET['ajax']) && $_GET['ajax'] == 1 && isset($_GET['cycle']);
        $cycle = null;
        if ($isAjaxCycle) {
            $cycle = (int)$_GET['cycle'];
            header('Content-Type: application/json');
            if ($cycle < -1 || $cycle > $this->totalCycles) {
                echo json_encode([
                    'status' => 'error',
                    'message' => $this->module->l('Ciclo de sincronizacion no valido.', 'sync'),
                ]);
                exit;
            }
        }

        $reset = (int) Tools::getValue('reset_data');
        $resetTables = (int) Tools::getValue('reset_tables');
        if ($reset === 1 || $resetTables === 1) {
            if (!$this->timingSafeEquals($reviSecurityKey, $token)) {
                $this->setHttpStatus(403);
                ReviLogger::warning('Rejected sync reset request without security key', array_merge($this->buildRequestLogContext($prestashopIdShop), array('reset_tables' => $resetTables)));
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => 'error',
                    'message' => $this->module->l('Acceso denegado: reset requiere clave de seguridad.', 'sync')
                ]);
                exit;
            }

            if (!$this->reviDatabaseModel->checkAndCreateReviTables()) {
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => 'error',
                    'message' => $this->module->l('No se pudo preparar la base de datos de sincronizacion. Revisa los logs del modulo antes de reintentar.', 'sync'),
                ]);
                exit;
            }

            $resetLockNames = array(
                'revi_sync_run_' . ReviSyncWorkBudget::executionShop($prestashopIdShop),
                'revi_cron_run_' . (int) $prestashopIdShop,
            );
            $resetLocksAcquired = array();
            foreach ($resetLockNames as $resetLockName) {
                if (!$this->acquireExecutionLock($resetLockName)) {
                    foreach ($resetLocksAcquired as $acquiredLockName) {
                        $this->releaseExecutionLock($acquiredLockName);
                    }
                    header('Content-Type: application/json');
                    echo json_encode([
                        'status' => 'error',
                        'message' => $this->module->l('Ya hay una sincronizacion en curso. Intentalo de nuevo en unos segundos.', 'sync'),
                    ]);
                    exit;
                }
                $resetLocksAcquired[] = $resetLockName;
            }

            $resetOk = $resetTables === 1
                ? $this->reviDatabaseModel->truncateReviDatabase(array((int) $prestashopIdShop))
                : $this->reviDatabaseModel->resetSyncState(array((int) $prestashopIdShop));
            foreach ($resetLocksAcquired as $acquiredLockName) {
                $this->releaseExecutionLock($acquiredLockName);
            }
            if (!$resetOk) {
                ReviLogger::error('Remote sync reset failed', array_merge($this->buildRequestLogContext($prestashopIdShop), array('reset_tables' => $resetTables)));
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => 'error',
                    'message' => $this->module->l('No se pudo reiniciar la sincronizacion. Revisa los logs del modulo.', 'sync'),
                ]);
                exit;
            }

            ReviLogger::info($resetTables === 1 ? 'Remote sync reset_tables executed' : 'Remote sync reset_data executed', $this->buildRequestLogContext($prestashopIdShop));
        }

        // AJAX: ciclo individual
        if ($isAjaxCycle) {
            $languages = Language::getLanguages(true, $prestashopIdShop);
            $langCount = max(1, count($languages));
            $this->limitProducts = max(2, (int) round($this->limitProducts / $langCount));

            if ($cycle === -1) {
                if (!$this->reviDatabaseModel->checkAndCreateReviTables()) {
                    echo json_encode($this->syncDatabaseError());
                    exit;
                }
                $pendingProducts = $this->reviProductsModel->getNumProductsLeft();
                $pendingOrders = $this->reviOrdersModel->getNumPendingOrdersLeft();
                $msg = $this->module->l('Pendiente: %s pedidos, %s productos', 'sync');
                $msg = sprintf($msg, $pendingOrders, $pendingProducts);
                echo json_encode([
                    'status' => 'success',
                    'pendingOrders' => $pendingOrders,
                    'pendingProducts' => $pendingProducts,
                    'pendingEvents' => $this->reviOrdersModel->countPendingSourceEvents(),
                    'message' => $msg
                ]);
            } else {
                $runId = Tools::getValue('sync_run_id');
                if ($reset !== 1 && $resetTables !== 1 && ReviCurlModel::isSyncRunId($runId)) {
                    $this->syncRunId = $runId;
                }
                $syncResult = $this->sendSingleSyncCycle($languages, $cycle);
                if (is_array($syncResult) && isset($syncResult['status'])) {
                    echo json_encode($syncResult);
                } else {
                    // Para compatibilidad, si sendSingleSyncCycle no devuelve array
                    echo json_encode([
                        'status' => 'success',
                        'message' => $syncResult
                    ]);
                }
            }
            exit;
        }

        // Vista normal
        $domain = $this->context->shop->getBaseURL(true);
        $cronToken = ReviGeneralModel::getConfig('REVI_CRON_TOKEN');
        $moduleDir = _MODULE_DIR_ . 'revi/';
        $jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
        $syncTranslations = array(
                'syncStart' => $this->module->l('Iniciar sincronización', 'sync'),
                'syncPause' => $this->module->l('Pausar', 'sync'),
                'syncResume' => $this->module->l('Reanudar', 'sync'),
                'syncStarted' => $this->module->l('Sincronización iniciada.', 'sync'),
                'syncPaused' => $this->module->l('Sincronización pausada.', 'sync'),
                'syncResumed' => $this->module->l('Sincronización reanudada.', 'sync'),
                'syncFinished' => $this->module->l('Se alcanzó el límite de %s ciclos. El progreso está guardado; inicia otra sincronización o deja que el cron continúe.', 'sync'),
                'syncUpToDate' => $this->module->l('Sincronización completada. Todo está al día.', 'sync'),
                'syncDeferred' => $this->module->l('La API de Revi ha aplazado temporalmente la sincronización por alta demanda. Se reintentará automáticamente; no necesitas cambiar el cron.', 'sync'),
                'cycle' => $this->module->l('ciclo', 'sync'),
                'sendLabel' => $this->module->l('Enviando información', 'sync'),
                'responseLabel' => $this->module->l('Respuesta recibida', 'sync'),
                'error' => $this->module->l('Error', 'sync'),
                'syncCycleError' => $this->module->l('Error durante el ciclo de sincronización %s.', 'sync'),
        );
        // Module::l returns HTML-escaped text; JSON/textContent need plain strings.
        foreach ($syncTranslations as $key => $text) {
            $syncTranslations[$key] = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        }
        $syncConfigJson = json_encode(array(
            'domain' => $domain,
            'token' => $cronToken,
            'totalCycles' => (int) $this->totalCycles,
            'translations' => $syncTranslations,
        ), $jsonFlags);

        if ($syncConfigJson === false) {
            ReviLogger::error('Failed to encode sync config JSON', array('shop_id' => $prestashopIdShop));
            $syncConfigJson = '{"domain":"","token":"","totalCycles":0,"translations":{}}';
        }

        $this->context->smarty->assign([
            'sync_result' => '',
            'domain' => $domain,
            'REVI_CRON_TOKEN' => $cronToken,
            'module_dir' => $moduleDir,
            'totalCycles' => $this->totalCycles,
            'reviSyncConfigJson' => $syncConfigJson,
            'reviSyncAssetVersion' => $this->module->version,
            'reviSyncTranslations' => $syncTranslations,
            'reviSyncLocale' => $this->reviGeneralModel->parseLang($this->context->language),
            'reviSyncDirection' => !empty($this->context->language->is_rtl) ? 'rtl' : 'ltr',
        ]);
        if (version_compare(_PS_VERSION_, '1.7.0.0', '<')) {
            $this->setTemplate('sync_result.tpl');
        } else {
            $this->setTemplate('module:revi/views/templates/front/sync_result.tpl');
        }
    }

    public function sendSingleSyncCycle($languages, $cycle = 0)
    {
        $shopId = (int) $this->context->shop->id;
        $executionLockName = 'revi_sync_run_' . ReviSyncWorkBudget::executionShop($shopId);
        $executionLockAcquired = false;
        $numOrders = 0;
        $numProducts = 0;

        try {
            $executionLockAcquired = $this->acquireExecutionLock($executionLockName);
            if (!$executionLockAcquired) {
                return [
                    'status' => 'error',
                    'retry_in' => 3,
                    'reason' => 'busy',
                    'message' => $this->module->l('Ya hay un ciclo de sincronización en curso. Inténtalo de nuevo en unos segundos.', 'sync')
                ];
            }

            $rateLimitError = $this->validateAjaxRateLimit($cycle, $shopId);
            if ($rateLimitError !== null || !$this->reviDatabaseModel->checkAndCreateReviTables()) {
                $this->releaseExecutionLock($executionLockName);
                return $rateLimitError !== null ? $rateLimitError : $this->syncDatabaseError();
            }

            // Ventana persistida de 60s (ticket #8023): cada ciclo AJAX es una
            // request PHP nueva, asi que el contador estatico del transporte no
            // sobrevive entre ciclos. Sin esta ventana, 30 ciclos/min x ~12 req
            // superarian el limite global del gateway.
            $budget = ReviGeneralModel::getSyncRequestBudget();
            $windowState = ReviSyncWorkBudget::apiWindow(ReviSyncWorkBudget::executionShop($shopId));
            $remainingBudget = $budget - $windowState['used'];

            if ($remainingBudget <= 0) {
                $this->releaseExecutionLock($executionLockName);

                return $this->buildDeferredCycleResponse($shopId, 0, 0, 'budget');
            }

            $clock = ReviSyncWorkBudget::open($shopId, 'manual');
            ReviCurlModel::beginSyncRequest($clock);
            if ($this->syncRunId !== null) {
                ReviCurlModel::correlateSyncRun($this->syncRunId, $shopId);
                if ((int) $cycle === 0) {
                    $this->reviCurlModel->reportSyncRunStart($this->syncRunId, 'manual');
                }
            }
            ReviCurlModel::setRequestBudget($remainingBudget, ReviGeneralModel::getSyncMinRemaining());
            $this->reviGeneralModel->markSyncAttempt('manual', $shopId);

            // Preambulo (settings, version, contadores, ratings, borrados) una
            // sola vez por sesion de sincronizacion: repetirlo en cada ciclo
            // costaba ~5 requests/ciclo, ~1000 en un run de 200 ciclos.
            $preambleAt = (int) Configuration::get('REVI_SYNC_PREAMBLE_AT', null, null, $shopId);
            // El guard de 300s en el ciclo 0 evita repagar el preambulo cuando
            // sync.js reintenta el MISMO ciclo tras un aplazamiento por
            // presupuesto (retry_in): sin el, cada reintento del ciclo 0
            // volveria a gastar las ~5 requests que se pretenden ahorrar.
            $runPreamble = (((int) $cycle === 0) && (time() - $preambleAt) > 300)
                || (time() - $preambleAt) > 1800;

            $products = $this->reviProductsModel;
            if ($runPreamble) {
                $configurationUpdated = $this->reviGeneralModel->updateConfiguration();
                $this->throwIfRateLimitDeferred();
                if (!$configurationUpdated) {
                    if (ReviCurlModel::getPauseReason() === 'time_budget') {
                        return $this->closeDeferredCycle($shopId, $executionLockName, 0, 0, 'time_budget', $cycle);
                    }
                    throw new Exception('REVI_CONNECTION_FAILURE:' . ReviCurlModel::getConnectionFailureType());
                }
                $this->reviGeneralModel->sendModuleVersion('manual');
                $this->throwIfRateLimitDeferred();
                $this->reviProductsModel->sendNumProductsLeft();
                $this->throwIfRateLimitDeferred();

                // Sellar ANTES de ratings: si el paginado se aplaza por
                // presupuesto, la parte cara del preambulo ya se ejecuto y los
                // reintentos/ciclos siguientes no deben repagarla (los ratings
                // son recuperables y se retomaran en la proxima sesion).
                Configuration::updateValue('REVI_SYNC_PREAMBLE_AT', (string) time(), false, null, $shopId);

                $ratingsResult = $clock->runSlice(0.20, function () use ($products) {
                    return $products->syncProductRatings();
                });
                $this->throwIfRateLimitDeferred();
                if (is_array($ratingsResult) && $ratingsResult['status'] === 'deferred'
                    && ReviCurlModel::getPauseReason() !== null) {
                    return $this->closeDeferredCycle($shopId, $executionLockName, 0, 0, ReviCurlModel::getPauseReason(), $cycle);
                }

                $clock->runSlice(0.15, function () use ($products) {
                    return $products->sendQueuedProductDeletions();
                });
                $this->throwIfRateLimitDeferred();
            }

            $productsFirst = $clock->productsFirst();
            if ($productsFirst) {
                $productsSummary = $products->sendBatchPendingProducts($languages, $this->limitProducts);
                $numProducts = (int) $productsSummary['sent'];
                $this->throwIfRateLimitDeferred();
                if ($productsSummary['status'] === 'deferred') {
                    if ($productsSummary['pause_reason'] === 'time_budget') {
                        $clock->prioritizeProducts(false);
                    }
                    return $this->closeDeferredCycle($shopId, $executionLockName, 0, $numProducts, $productsSummary['pause_reason'], $cycle);
                }
            }

            $ordersSummary = $this->reviOrdersModel->sendBatchPendingOrders($this->limitOrders);
            $numOrders = (int) $ordersSummary['sent'];
            $this->throwIfRateLimitDeferred();
            $sourceDiagnostics = $this->reviOrdersModel->getLastOrderSourceDiagnostics();

            if ($ordersSummary['status'] === 'deferred') {
                if ($ordersSummary['pause_reason'] === 'time_budget') {
                    $clock->prioritizeProducts(!$productsFirst);
                }
                return $this->closeDeferredCycle($shopId, $executionLockName, $numOrders, $numProducts, $ordersSummary['pause_reason'], $cycle);
            }

            if (!$productsFirst) {
                $productsSummary = $products->sendBatchPendingProducts($languages, $this->limitProducts);
                $numProducts = (int) $productsSummary['sent'];
                $this->throwIfRateLimitDeferred();
                if ($productsSummary['status'] === 'deferred') {
                    if ($productsSummary['pause_reason'] === 'time_budget') {
                        $clock->prioritizeProducts($numProducts === 0);
                    }
                    return $this->closeDeferredCycle($shopId, $executionLockName, $numOrders, $numProducts, $productsSummary['pause_reason'], $cycle);
                }
            } else {
                $clock->prioritizeProducts(false);
            }

            $pendingProducts = (int) $this->reviProductsModel->getNumProductsLeft();
            $pendingOrders = (int) $this->reviOrdersModel->getNumPendingOrdersLeft();
            // The state stream can borrow unused time when neither primary queue needs it.
            if ($pendingProducts === 0 && $pendingOrders === 0 && !empty($sourceDiagnostics['events_retryable'])
                && !ReviCurlModel::shouldPauseSync()) {
                $remaining = ReviCurlModel::getRemainingBudget();
                $ordersSummary['events_sent'] += (int) $this->reviOrdersModel->reconcileOrderSourceStates($remaining);
                $this->throwIfRateLimitDeferred();
                $sourceDiagnostics = $this->reviOrdersModel->getLastOrderSourceDiagnostics();
                $reason = ReviCurlModel::getPauseReason();
                if ($reason !== null) {
                    return $this->closeDeferredCycle($shopId, $executionLockName, $numOrders, $numProducts, $reason, $cycle);
                }
            }

            $ordersFailed = (int) $ordersSummary['failed'];
            $ordersQuarantined = (int) $ordersSummary['quarantined'];

            // Fin de cola: nada enviado y nada fallando (un ciclo con fallos no
            // es "todo al dia", el siguiente ciclo seguira intentandolo). Un
            // stream de productos en 'partial' (fallo transitorio) tampoco es
            // fin de cola: quedan productos pendientes que no se pudieron enviar.
            // En migracion, el fin llega cuando la muestra shadow ya no puede
            // crecer (25 pedidos o todos los de una tienda pequena) y no queda
            // ningun evento enviable ahora. Los eventos en backoff o cuarentena
            // siguen en sourceDiagnostics.events_blocked: repetir ciclos no los
            // mueve y antes agotaban los 200 ciclos sin enviar nada.
            $sourceMigrationComplete = (string) ReviGeneralModel::getConfig('REVI_INVITATION_CONTROL_MODE') !== 'migrating'
                || (!empty($sourceDiagnostics['sample_exhausted']) && (int) $sourceDiagnostics['events_retryable'] === 0);
            // Un ciclo que confirma cambios de estado tampoco es fin de cola
            // (ticket #8023): pueden quedar mas en la cola local.
            if (!$numOrders && !$numProducts && !$ordersFailed && !(int) $ordersSummary['skipped']
                && !(int) $ordersSummary['events_sent']
                && $productsSummary['status'] === 'ok' && $sourceMigrationComplete
                && (int) $sourceDiagnostics['events_retryable'] === 0) {
                $pendingEvents = $this->reviOrdersModel->countPendingSourceEvents();
                $complete = $pendingOrders === 0 && $pendingProducts === 0 && $pendingEvents === 0;
                $this->reviGeneralModel->markSyncResult($complete ? 'success' : 'deferred', 'manual', [
                    'pending_source_events' => $pendingEvents,
                    'orders_synced' => 0,
                    'products_synced' => 0,
                    'pending_orders' => (int) $pendingOrders,
                    'pending_products' => (int) $pendingProducts,
                ], $shopId);

                $status = $complete ? 'completed' : 'partial';
                $this->reviCurlModel->reportSyncRunFinish($this->syncRunId, $status, $pendingOrders, $pendingProducts);
                ReviCurlModel::endSyncRequest($complete);
                $this->releaseExecutionLock($executionLockName);
                $executionLockAcquired = false;

                return [
                    'status' => $complete ? 'success' : 'partial',
                    'finished' => true,
                    'pendingEvents' => $pendingEvents,
                    'numOrders' => 0,
                    'numProducts' => 0,
                    'pendingOrders' => $pendingOrders,
                    'pendingProducts' => $pendingProducts,
                    'sourceDiagnostics' => $sourceDiagnostics,
                    'message' => $complete
                        ? $this->module->l('No hay más productos ni pedidos pendientes. La sincronización está al día.', 'sync')
                        : sprintf($this->module->l('Pendiente: %s pedidos, %s productos', 'sync'), $pendingOrders, $pendingProducts)
                            . ' ' . sprintf($this->module->l('Pending order status updates: %d.', 'cron'), $pendingEvents)
                ];
            }

            $msgOrders = sprintf($this->module->l('%s pedidos sincronizados', 'sync'), (int) $numOrders);
            $msgProducts = sprintf($this->module->l('%s productos sincronizados', 'sync'), (int) $numProducts);

            $msg = "- " . $msgOrders . "\n";
            $msg .= "- " . $msgProducts;

            if ($ordersFailed > 0) {
                $msg .= "\n- " . sprintf(
                    $this->module->l('%1$s pedidos con error (%2$s en cuarentena); el resto continúa', 'sync'),
                    (int) $ordersFailed,
                    (int) $ordersQuarantined
                );
            }

            $this->reviGeneralModel->markSyncResult('success', 'manual', [
                'orders_synced' => (int) $numOrders,
                'products_synced' => (int) $numProducts,
                'orders_failed' => $ordersFailed,
                'orders_quarantined' => $ordersQuarantined,
                'pending_orders' => (int) $pendingOrders,
                'pending_products' => (int) $pendingProducts,
            ], $shopId);

            if ((int) $cycle >= $this->totalCycles - 1) {
                $this->reviCurlModel->reportSyncRunFinish($this->syncRunId, 'partial', $pendingOrders, $pendingProducts);
            }
            ReviCurlModel::endSyncRequest($ordersFailed === 0 && $productsSummary['status'] === 'ok');
            $this->releaseExecutionLock($executionLockName);
            $executionLockAcquired = false;

            return [
                'status' => 'success',
                'numOrders' => $numOrders,
                'numProducts' => $numProducts,
                'pendingOrders' => $pendingOrders,
                'pendingProducts' => $pendingProducts,
                'sourceDiagnostics' => $sourceDiagnostics,
                'pendingEvents' => (int) $sourceDiagnostics['events_blocked'],
                'message' => $msg
            ];
        } catch (Exception $e) {
            return $this->handleSyncCycleFailure($e, $shopId, $executionLockAcquired, $executionLockName, $numOrders, $numProducts);
        } catch (Throwable $e) {
            return $this->handleSyncCycleFailure($e, $shopId, $executionLockAcquired, $executionLockName, $numOrders, $numProducts);
        }
    }

    /**
     * Respuesta de aplazamiento por presupuesto/cupo: incluye retry_in para que
     * sync.js reintente solo cuando la ventana se libere. Un 429 duro agotado
     * sigue saliendo por handleSyncCycleFailure sin retry_in (parada real).
     */
    private function buildDeferredCycleResponse($shopId, $numOrders, $numProducts, $pauseReason)
    {
        if ($pauseReason === 'remaining_low') {
            // El cupo bajo pertenece a la ventana del GATEWAY, cuyo inicio no
            // conocemos (la ventana local no sirve de proxy): esperar una
            // ventana completa garantiza cupo fresco sin arriesgar un 429.
            $retryIn = 60;
        } else {
            $window = ReviSyncWorkBudget::apiWindow(ReviSyncWorkBudget::executionShop($shopId));
            $windowStart = $window['started_at'];
            $retryIn = 60 - (time() - $windowStart);
            if ($retryIn < 5) {
                $retryIn = 5;
            }
            if ($retryIn > 60) {
                $retryIn = 60;
            }
        }

        $pendingOrders = (int) $this->reviOrdersModel->getNumPendingOrdersLeft();
        $pendingProducts = (int) $this->reviProductsModel->getNumProductsLeft();
        $reason = $pauseReason !== null ? (string) $pauseReason : 'budget';

        // Mismo criterio que el cron (8.3.6, support #8143): un ciclo cortado
        // por el presupuesto o el cupo bajo del gateway con envios confirmados
        // es una sincronizacion correcta para la tarjeta de salud; sync.js
        // reanuda solo en retry_in. Un 429 real o un error de cuenta siguen
        // siendo deferred.
        $plannedStop = in_array($reason, array('budget', 'remaining_low'), true);
        $badgeStatus = ($plannedStop && ($numOrders + $numProducts) > 0) ? 'success' : 'deferred';

        $this->reviGeneralModel->markSyncResult($badgeStatus, 'manual', array(
            'reason' => $reason,
            'orders_synced' => (int) $numOrders,
            'products_synced' => (int) $numProducts,
            'retry_in' => (int) $retryIn,
            'pending_orders' => $pendingOrders,
            'pending_products' => $pendingProducts,
        ), $shopId);

        return array(
            'status' => 'deferred',
            'retry_in' => (int) $retryIn,
            'numOrders' => (int) $numOrders,
            'numProducts' => (int) $numProducts,
            // Pendientes actualizados para que la barra de progreso de sync.js
            // no se calcule sobre un baseline obsoleto durante los reintentos.
            'pendingOrders' => $pendingOrders,
            'pendingProducts' => $pendingProducts,
            'pendingEvents' => $this->reviOrdersModel->countPendingSourceEvents(),
            'message' => sprintf(
                $this->module->l('Presupuesto de la API alcanzado en esta ventana. La sincronización continúa automáticamente en %s segundos.', 'sync'),
                (int) $retryIn
            ),
        );
    }

    private function closeDeferredCycle($shopId, $lockName, $numOrders, $numProducts, $reason, $cycle = 0)
    {
        if ($reason === 'time_budget') {
            $pendingOrders = (int) $this->reviOrdersModel->getNumPendingOrdersLeft();
            $pendingProducts = (int) $this->reviProductsModel->getNumProductsLeft();
            $pendingEvents = $this->reviOrdersModel->countPendingSourceEvents();
            $this->reviGeneralModel->markSyncResult(($numOrders + $numProducts) > 0 ? 'success' : 'deferred', 'manual', array(
                'reason' => $reason,
                'orders_synced' => $numOrders,
                'products_synced' => $numProducts,
                'pending_orders' => $pendingOrders,
                'pending_products' => $pendingProducts,
                'pending_source_events' => $pendingEvents,
            ), $shopId);
            if ((int) $cycle >= $this->totalCycles - 1) {
                $this->reviCurlModel->reportSyncRunFinish($this->syncRunId, 'partial', $pendingOrders, $pendingProducts);
            }
            $response = array(
                'status' => 'partial',
                'reason' => $reason,
                'numOrders' => $numOrders,
                'numProducts' => $numProducts,
                'pendingOrders' => $pendingOrders,
                'pendingProducts' => $pendingProducts,
                'pendingEvents' => $pendingEvents,
                'message' => sprintf($this->module->l('Pendiente: %s pedidos, %s productos', 'sync'), $pendingOrders, $pendingProducts)
                    . ' ' . sprintf($this->module->l('Pending order status updates: %d.', 'cron'), $pendingEvents),
            );
        } else {
            $response = $this->buildDeferredCycleResponse($shopId, $numOrders, $numProducts, $reason);
        }
        ReviCurlModel::endSyncRequest($reason === 'time_budget');
        $this->releaseExecutionLock($lockName);
        return $response;
    }

    private function handleSyncCycleFailure($error, $shopId, $executionLockAcquired, $executionLockName, $numOrders, $numProducts)
    {
        $rateLimitFailure = ReviCurlModel::getLastRateLimitFailure();
        if (is_array($rateLimitFailure)) {
            $this->reviGeneralModel->markSyncResult('deferred', 'manual', $this->buildRateLimitSummary($rateLimitFailure), $shopId);
            ReviLogger::warning('Manual sync deferred by Revi API rate limit', $rateLimitFailure);
            $this->reviCurlModel->reportSyncRunFinish($this->syncRunId, 'deferred');
            ReviCurlModel::endSyncRequest();
            if ($executionLockAcquired) {
                $this->releaseExecutionLock($executionLockName);
            }
            return array(
                'status' => 'deferred',
                'numOrders' => $numOrders,
                'numProducts' => $numProducts,
                'message' => $this->module->l('La API de Revi ha aplazado temporalmente la sincronización por alta demanda. Se reintentará automáticamente; no necesitas cambiar el cron.', 'sync')
            );
        }

        $this->reviGeneralModel->markSyncResult('error', 'manual', array(
            'error' => $error->getMessage(),
        ), $shopId);
        ReviLogger::error('Error sendSingleSyncCycle', array('shop_id' => $shopId, 'error' => $error->getMessage()));
        $this->reviCurlModel->reportSyncRunFinish($this->syncRunId, 'failed');
        ReviCurlModel::endSyncRequest();
        if ($executionLockAcquired) {
            $this->releaseExecutionLock($executionLockName);
        }
        $message = $this->module->l('La sincronización ha fallado. Revisa los logs del módulo.', 'sync');
        if (preg_match('/^REVI_CONNECTION_FAILURE:(key_rejected|other_live_store|temporary|unknown)$/', (string) $error->getMessage(), $matches)) {
            $message = $this->connectionFailureMessage($matches[1]);
        }
        return array(
            'status' => 'error',
            'message' => $message
        );
    }

    /** Mensaje de ayuda sin incluir el cuerpo de respuesta de la API. */
    private function connectionFailureMessage($type)
    {
        $messages = array(
            'key_rejected' => $this->module->l('Revi ha rechazado la API key o la conexión está desactivada. En Revi, abre Conexiones, selecciona esta tienda y copia su API key. Comprueba también que la conexión esté activa.', 'sync'),
            'other_live_store' => $this->module->l('Otra web está seleccionada como tienda activa para esta conexión. Revísala en Conexiones de Revi. Si esta debe ser la tienda activa, confirma la identidad desde este módulo.', 'sync'),
            'temporary' => $this->module->l('No se ha podido acceder a Revi ahora. Inténtalo de nuevo más tarde. Si continúa, abre Conexiones, selecciona esta tienda y copia su API key.', 'sync'),
        );

        if (isset($messages[$type])) {
            return $messages[$type];
        }

        return $this->module->l('No se ha podido verificar la conexión. En Revi, abre Conexiones, selecciona esta tienda y copia su API key.', 'sync');
    }

    private function syncDatabaseError()
    {
        return [
            'status' => 'error',
            'message' => $this->module->l('No se pudo preparar la base de datos de sincronización. Revisa los logs del módulo antes de reintentar.', 'sync'),
        ];
    }

    private function validateAjaxRateLimit($cycle, $shopId)
    {
        $now = time();
        $runKey = 'REVI_SYNC_RUN_STARTED_AT';
        // The timestamp prefix also supports cycles started by older releases.
        $marker = explode(':', (string) Configuration::get($runKey, null, null, $shopId), 2);
        $starts = isset($marker[1]) ? json_decode($marker[1], true) : array();
        if (!is_array($starts)) {
            $starts = array();
        }
        $tracked = $this->syncRunId !== null && isset($starts[$this->syncRunId]);

        if ($cycle <= 0 && !$tracked) {
            if ($this->syncRunId !== null) {
                $starts[$this->syncRunId] = $now;
            }
            $value = empty($starts) ? (string) $now : $now . ':' . json_encode(array_slice($starts, -64, null, true));
            Configuration::updateValue($runKey, $value, false, null, $shopId);
            return null;
        }

        $runStartedAt = $tracked ? (int) $starts[$this->syncRunId] : (int) $marker[0];
        if (!$runStartedAt || ($now - $runStartedAt) > 1800) {
            if ($runStartedAt && $this->syncRunId !== null) {
                // The cycle lock keeps this finish behind any in-flight batch.
                $this->reviCurlModel->reportSyncRunFinish($this->syncRunId, 'failed');
            }
            return [
                'status' => 'error',
                'message' => $this->module->l('La sesión de sincronización ha caducado. Inicia una nueva sincronización.', 'sync'),
            ];
        }

        return null;
    }

    private function throwIfRateLimitDeferred()
    {
        if (is_array(ReviCurlModel::getLastRateLimitFailure())) {
            throw new Exception('Revi API rate limit retries exhausted');
        }
    }

    private function buildRateLimitSummary(array $rateLimitFailure)
    {
        return array(
            'reason' => 'rate_limited',
            'endpoint' => isset($rateLimitFailure['endpoint']) ? (string) $rateLimitFailure['endpoint'] : '',
            'retry_after' => isset($rateLimitFailure['retry_after']) ? (int) $rateLimitFailure['retry_after'] : 0,
            'retries' => isset($rateLimitFailure['retries']) ? (int) $rateLimitFailure['retries'] : 0,
            'total_attempts' => isset($rateLimitFailure['total_attempts']) ? (int) $rateLimitFailure['total_attempts'] : 0,
        );
    }

    private function getRequestToken()
    {
        $header = '';
        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $header = (string) $_SERVER['HTTP_AUTHORIZATION'];
        } elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $header = (string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }

        if (stripos($header, 'Bearer ') === 0) {
            return trim(substr($header, 7));
        }

        return (string) Tools::getValue('token');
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

    private function setHttpStatus($statusCode)
    {
        if (function_exists('http_response_code')) {
            http_response_code((int) $statusCode);
        }
    }

    private function acquireExecutionLock($lockName)
    {
        return (int) Db::getInstance()->getValue("SELECT GET_LOCK('" . pSQL($lockName) . "', 0)", false) === 1;
    }

    private function releaseExecutionLock($lockName)
    {
        Db::getInstance()->execute("SELECT RELEASE_LOCK('" . pSQL($lockName) . "')");
    }

    private function buildRequestLogContext($shopId)
    {
        return array(
            'shop_id' => (int) $shopId,
            'ip' => isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '',
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '',
        );
    }
}
