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

class ReviCronModuleFrontController extends ModuleFrontController
{
    public $reviCurlModel;
    public $reviDatabaseModel;
    public $reviGeneralModel;
    public $reviOrdersModel;
    public $reviProductsModel;

    public $subscription;

    public $totalCycles = 100;
    public $limitOrders = 10;
    public $limitProducts = 20;

    // Progreso acumulado del run (ticket #8023). Propiedades de instancia y no
    // locales al try: el trabajo confirmado es durable en BD y su recuento debe
    // sobrevivir a la rama de error/aplazamiento para mostrarse al operador.
    public $cyclesDone = 0;
    public $ordersSent = 0;
    public $productsSent = 0;
    public $ordersFailed = 0;
    public $ordersQuarantined = 0;
    public $ordersSkipped = 0;
    public $ratingsSynced = 0;
    public $sourceEventsSent = 0;
    public $dailyPriority = false;
    private $priorWindowUnits = 0;
    private $priorWindowProgress = 0;
    private $usedWindowMargin = false;

    // Parte del presupuesto restante que se reserva al drenaje prioritario de
    // cambios de estado; el resto cubre ratings, pedidos nuevos y productos.
    const SOURCE_EVENTS_BUDGET_SHARE = 0.66;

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

        $prestashopIdShop = $this->context->shop->id;

        $this->reviCurlModel = new ReviCurlModel($prestashopIdShop);
        $this->reviDatabaseModel = new ReviDatabaseModel();
        $this->reviGeneralModel = new ReviGeneralModel();
        $this->reviOrdersModel = new ReviOrdersModel();
        $this->reviProductsModel = new ReviProductsModel();


        // Validar token cron. Authorization: Bearer is preferred; ?token= stays for legacy crons.
        $token = $this->getRequestToken();
        // Credenciales de la cuenta de la tienda del dominio: global, o la propia si la tiene.
        $reviToken = ReviGeneralModel::getConfig('REVI_CRON_TOKEN');
        $reviSecurityKey = ReviGeneralModel::getConfig('REVI_SECURITY_KEY');

        // No refrescar configuracion antes de autenticar: una request anonima
        // no debe provocar llamadas salientes ni escrituras locales.
        if (!$token) {
            $this->jsonResponse([
                'status' => 'error',
                'message' => $this->module->l('Access denied: invalid token', 'cron')
            ], 403);
        }

        if (empty($reviToken) && empty($reviSecurityKey)) {
            $this->jsonResponse([
                'status' => 'error',
                'message' => $this->module->l('Configuration error: missing tokens', 'cron')
            ], 503);
        }

        // Si falta la security key, solo un cron token YA persistido puede
        // autorizar el refresh que la recupera desde Revi.
        if (empty($reviSecurityKey)) {
            if (empty($reviToken) || !$this->timingSafeEquals($reviToken, $token)) {
                $this->jsonResponse([
                    'status' => 'error',
                    'message' => $this->module->l('Access denied: invalid token', 'cron')
                ], 403);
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
            $this->jsonResponse([
                'status' => 'error',
                'message' => $this->module->l('Configuration error: missing tokens', 'cron')
            ], 503);
        }

        if (!$token || (!$this->timingSafeEquals($reviToken, $token) && !$this->timingSafeEquals($reviSecurityKey, $token))) {
            $this->jsonResponse([
                'status' => 'error',
                'message' => $this->module->l('Access denied: invalid token', 'cron')
            ], 403);
        }

        // Modo «datos de demo»: la tienda de pruebas no sincroniza nada (200 explicito).
        if (ReviGeneralModel::isDemoMode()) {
            $this->jsonResponse([
                'status' => 'skipped',
                'reason' => 'demo_mode',
                'message' => $this->module->l('La sincronización de pedidos y productos se omite mientras el modo de datos de demostración está activo.', 'cron')
            ]);
        }

        $apiKey = ReviGeneralModel::getConfig('REVI_API_KEY');
        if (empty($apiKey)) {
            $this->jsonResponse([
                'status' => 'error',
                'message' => $this->module->l('Sync skipped: API key not configured. Complete the Revi setup first.', 'cron')
            ]);
        }

        $this->subscription = ReviGeneralModel::getConfig('REVI_SUBSCRIPTION');
        if (!$this->reviDatabaseModel->checkAndCreateReviTables()) {
            $this->jsonResponse(array(
                'status' => 'error',
                'message' => $this->module->l('Sync database migration failed. Check module logs before retrying.', 'cron')
            ));
        }

        $reset = (int) Tools::getValue('reset_data');
        $resetTables = (int) Tools::getValue('reset_tables');
        if ($reset === 1 || $resetTables === 1) {
            if (!$this->timingSafeEquals($reviSecurityKey, $token)) {
                ReviLogger::warning('Rejected reset request without security key', array_merge($this->buildRequestLogContext($prestashopIdShop), array('reset_tables' => $resetTables)));
                $this->jsonResponse([
                    'status' => 'error',
                    'message' => $this->module->l('Access denied: reset requires security token.', 'cron')
                ], 403);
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
                    $this->jsonResponse([
                        'status' => 'error',
                        'message' => $this->module->l('Another sync is running. Try again in a few seconds.', 'cron')
                    ]);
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
                ReviLogger::error('Remote reset failed', array_merge($this->buildRequestLogContext($prestashopIdShop), array('reset_tables' => $resetTables)));
                $this->jsonResponse([
                    'status' => 'error',
                    'message' => $this->module->l('Reset failed. Check module logs.', 'cron')
                ]);
            }
            ReviLogger::info($resetTables === 1 ? 'Remote reset_tables executed' : 'Remote reset_data executed', $this->buildRequestLogContext($prestashopIdShop));
        }

        if (!$this->validateRateLimit($prestashopIdShop)) {
            $this->jsonResponse([
                'status' => 'error',
                'message' => $this->module->l('Cron rate limit: wait before starting another sync.', 'cron')
            ]);
        }

        $limit = (int) Tools::getValue('limit');
        if ($limit > 0) {
            $limit = min(100, max(1, $limit));
            $this->limitOrders = $limit;
            $this->limitProducts = $limit;
        }

        $cyclesValue = Tools::getValue('cycles');
        $cicles = (int) ($cyclesValue !== false && $cyclesValue !== null && $cyclesValue !== '' ? $cyclesValue : Tools::getValue('cicles'));
        if ($cicles > 0) {
            $this->totalCycles = min(200, max(1, $cicles));
        }

        // Reducing products limit according to the number of languages
        $languages = Language::getLanguages(true, $prestashopIdShop);
        $langCount = max(1, count($languages));
        $this->limitProducts = max(2, (int) round($this->limitProducts / $langCount));

        // UPDATE CONFIGURATION & DATABASE
        $syncMessage = $this->sendBatchData($languages, $reset !== 1 && $resetTables !== 1);

        $this->context->smarty->assign([
            'cron_result' => $syncMessage,
        ]);

        // Prestashop Version lower than 1.7
        if (version_compare(_PS_VERSION_, '1.7.0.0', '<')) {
            $this->setTemplate('cron_result.tpl');
        } else {
            $this->setTemplate('module:revi/views/templates/front/cron_result.tpl');
        }
    }

    public function sendBatchData($languages, $reportRun = true)
    {
        $shopId = (int) $this->context->shop->id;
        // Mismo lock que cada ciclo manual: cron y back-office nunca procesan
        // simultaneamente el mismo ledger local.
        $executionLockName = 'revi_sync_run_' . ReviSyncWorkBudget::executionShop($shopId);
        $executionLockAcquired = false;
        $runId = null;

        try {
            $executionLockAcquired = $this->acquireExecutionLock($executionLockName);
            if (!$executionLockAcquired) {
                return "\n Cron skipped: another sync is already running";
            }

            $clock = ReviSyncWorkBudget::open($shopId, 'cron');
            ReviCurlModel::beginSyncRequest($clock);
            if ($reportRun) {
                $runId = ReviCurlModel::newSyncRunId();
                ReviCurlModel::correlateSyncRun($runId, $shopId);
                $this->reviCurlModel->reportSyncRunStart($runId, 'scheduled_url');
            }
            // Cuota compartida por ventana, también al continuar un cron largo.
            // El cron LEE y PERSISTE la misma ventana de 60s que el sync manual
            // (REVI_SYNC_WINDOW_*): si ambos se solapan, comparten presupuesto
            // en vez de sumar 2x contra el limiter del gateway.
            $window = ReviSyncWorkBudget::apiWindow(ReviSyncWorkBudget::executionShop($shopId));
            $windowAnchor = time();
            $budget = ReviGeneralModel::getSyncRequestBudget() - $window['used'];
            ReviCurlModel::setRequestBudget(
                $budget,
                ReviGeneralModel::getSyncMinRemaining()
            );
            $this->reviGeneralModel->markSyncAttempt('cron', $shopId);
            $configurationUpdated = $this->reviGeneralModel->updateConfiguration();
            $this->throwIfRateLimitDeferred();
            $versionReported = $this->reviGeneralModel->sendModuleVersion('cron');
            $this->throwIfRateLimitDeferred();
            $this->reviProductsModel->sendNumProductsLeft();
            $this->throwIfRateLimitDeferred();

            $runStatus = 'success';
            $pauseReason = null;
            $ordersStreamActive = true;
            $dailyDemand = false;

            // With a daily cron the next opportunity may be a full day away.
            // Publish one bounded group of orders before the historical queue.
            if ($this->dailyPriority && !ReviCurlModel::shouldPauseSync()) {
                $pending = $this->reviOrdersModel->getNumPendingOrdersLeft();
                if ($pending > 0) {
                    $priority = $clock->runSlice(0.35, function () {
                        return $this->reviOrdersModel->sendPriorityPendingOrders(min(10, $this->limitOrders));
                    });
                    $this->accumulateOrdersSummary($priority);
                    $this->throwIfRateLimitDeferred();
                    $dailyDemand = $pending > (int) $priority['sent'];
                    $ordersStreamActive = (int) $priority['failed'] === 0;
                    if ($priority['status'] === 'deferred' && $priority['pause_reason'] !== 'time_slice') {
                        $runStatus = 'deferred';
                        $pauseReason = $priority['pause_reason'];
                    }
                }
            }
            if ($runStatus !== 'deferred') {
                $this->drainOrderSourceEventsFirst($dailyDemand);
                $this->throwIfRateLimitDeferred();
            }

            // Ratings: recuperable y menos urgente que el drenaje; un fallo
            // transitorio ya no tumba el run completo.
            $products = $this->reviProductsModel;
            $ratingsResult = $runStatus === 'deferred' ? null : $clock->runSlice(0.20, function () use ($products) {
                return $products->syncProductRatings();
            });
            if (is_array($ratingsResult)) {
                $this->ratingsSynced += (int) $ratingsResult['synced'];
                if ($ratingsResult['status'] === 'deferred' && ReviCurlModel::getPauseReason() !== null) {
                    $runStatus = 'deferred';
                    $pauseReason = ReviCurlModel::getPauseReason();
                    if ($pauseReason === null) {
                        // deferred sin pausa local = 429 real del gateway.
                        $pauseReason = 'rate_limited';
                    }
                }
            }
            $this->throwIfRateLimitDeferred();

            if ($runStatus !== 'deferred') {
                // Contrato v2.1: drenar la cola de borrados propagados (best-effort, nunca rompe el ciclo).
                $clock->runSlice(0.15, function () use ($products) {
                    return $products->sendQueuedProductDeletions();
                });
                $this->throwIfRateLimitDeferred();
            }

            // Un stream con fallos por item se desactiva el resto del run: los
            // lotes son deterministas y volver a pedirlos re-machacaria los
            // mismos fallos gastando presupuesto.
            $productsStreamActive = true;
            $productsHadFailure = false;

            $productsFirst = $clock->productsFirst();
            if ($productsFirst && $runStatus !== 'deferred') {
                $clock->prioritizeProducts(false);
                $productsSummary = $products->sendBatchPendingProducts($languages, $this->limitProducts);
                $this->productsSent += (int) $productsSummary['sent'];
                $this->throwIfRateLimitDeferred();
                if ($productsSummary['status'] === 'deferred') {
                    $runStatus = 'deferred';
                    $pauseReason = $productsSummary['pause_reason'];
                }
                $productsHadFailure = $productsSummary['status'] === 'partial';
                $productsStreamActive = !$productsHadFailure;
            }

            // Solo informativo para el mensaje de corte por presupuesto: true
            // mientras un ciclo esta a medias (no altera cyclesDone ni el summary).
            $cycleInProgress = false;

            while ($this->cyclesDone < $this->totalCycles) {
                if ($runStatus !== 'deferred' && ReviCurlModel::shouldPauseSync()) {
                    $runStatus = 'deferred';
                    $pauseReason = ReviCurlModel::getPauseReason();
                }
                if ($runStatus === 'deferred') {
                    if ($pauseReason !== 'budget' || !$ordersStreamActive || !$productsStreamActive
                        || !$this->continueQuotaWindow($clock, $shopId, $windowAnchor)) {
                        break;
                    }
                    $runStatus = 'success';
                    $pauseReason = null;
                }

                $cycleInProgress = true;
                $ordersSummary = null;
                $productsSummary = null;

                if ($ordersStreamActive) {
                    $ordersSummary = $this->reviOrdersModel->sendBatchPendingOrders($this->limitOrders);
                    $this->accumulateOrdersSummary($ordersSummary);
                    $this->throwIfRateLimitDeferred();
                    if ($ordersSummary['status'] === 'deferred') {
                        $runStatus = 'deferred';
                        $pauseReason = $ordersSummary['pause_reason'];
                        continue;
                    }
                    // Solo los FALLOS desactivan el stream (lote determinista que
                    // se re-machacaria). Los skipped (email invalido) salen de la
                    // cola marcados -1 y no justifican frenar el drenaje.
                    if ($ordersSummary['status'] === 'partial' && (int) $ordersSummary['failed'] > 0) {
                        $ordersStreamActive = false;
                    }
                }

                if ($productsStreamActive && (!$productsFirst || $this->cyclesDone > 0)) {
                    $productsSummary = $this->reviProductsModel->sendBatchPendingProducts($languages, $this->limitProducts);
                    $this->productsSent += (int) $productsSummary['sent'];
                    $this->throwIfRateLimitDeferred();
                    if ($productsSummary['status'] === 'deferred') {
                        $runStatus = 'deferred';
                        $pauseReason = $productsSummary['pause_reason'];
                        continue;
                    }
                    if ($productsSummary['status'] === 'partial') {
                        $productsStreamActive = false;
                        $productsHadFailure = true;
                    }
                }

                // Un ciclo que solo drena cambios de estado tambien es trabajo:
                // sin contarlos, el run se cortaba con la cola de estados llena
                // en cuanto no quedaban pedidos ni productos nuevos.
                $didWork = ($ordersSummary !== null && ((int) $ordersSummary['sent'] > 0 || (int) $ordersSummary['events_sent'] > 0))
                    || ($productsSummary !== null && (int) $productsSummary['sent'] > 0);

                if (!$didWork && $ordersStreamActive && $productsStreamActive) {
                    $diagnostics = $this->reviOrdersModel->getLastOrderSourceDiagnostics();
                    if (!empty($diagnostics['events_retryable'])
                        && !$this->reviOrdersModel->getNumPendingOrdersLeft() && !$products->getNumProductsLeft()) {
                        $moreEvents = $this->reviOrdersModel->reconcileOrderSourceStates(ReviCurlModel::getRemainingBudget());
                        $this->sourceEventsSent += (int) $moreEvents;
                        $didWork = $moreEvents > 0;
                        $this->throwIfRateLimitDeferred();
                    }
                }
                if (ReviCurlModel::shouldPauseSync()) {
                    $runStatus = 'deferred';
                    $pauseReason = ReviCurlModel::getPauseReason();
                    continue;
                }
                if (!$didWork && !($productsFirst && $this->cyclesDone === 0 && $this->productsSent > 0)) {
                    break;
                }

                $this->cyclesDone++;
                $cycleInProgress = false;
            }

            if ($runStatus === 'success' && ($this->ordersFailed > 0 || $this->ordersSkipped > 0 || $productsHadFailure)) {
                $runStatus = 'partial';
            }

            $pendingProducts = $this->reviProductsModel->getNumProductsLeft();
            $pendingOrders = $this->reviOrdersModel->getNumPendingOrdersLeft();

            $pendingEvents = $this->reviOrdersModel->countPendingSourceEvents();
            if ($runStatus === 'success' && ($pendingOrders > 0 || $pendingProducts > 0 || $pendingEvents > 0)) {
                $runStatus = 'partial';
            }
            if ($pauseReason === 'time_budget') {
                $clock->prioritizeProducts(!$productsFirst && $pendingProducts > 0 && $this->productsSent === 0);
            }

            // El badge del back-office solo entiende success/error/deferred.
            // 'partial' con avance real = tono success (se registra en summary);
            // pero si NADA progreso y hubo fallos, el run esta efectivamente
            // roto (p.ej. la API rechaza todo con 500 de configuracion) y debe
            // verse en rojo, no en verde eterno.
            //
            // Corte planificado (presupuesto del run o cupo bajo del gateway)
            // con progreso confirmado = sincronizacion correcta (8.3.6, support
            // #8143): el run ha hecho lo que debia y el avance es durable, asi
            // que REVI_LAST_SYNC_SUCCESS_AT avanza y la tarjeta de salud no lo
            // presenta como aplazamiento mientras el backlog obligue a cortar
            // en cada run. Un 429 real, un error de cuenta o un corte sin nada
            // confirmado siguen siendo deferred.
            $plannedStop = in_array($pauseReason, array('budget', 'remaining_low', 'time_budget'), true);
            $confirmedProgress = ($this->ordersSent + $this->productsSent + $this->ratingsSynced + $this->sourceEventsSent) > 0;
            if ($runStatus === 'deferred') {
                $badgeStatus = ($plannedStop && $confirmedProgress) ? 'success' : 'deferred';
            } elseif (
                $runStatus === 'partial'
                && ($this->ordersSent + $this->productsSent + $this->sourceEventsSent) === 0
                && ($this->ordersFailed > 0 || $productsHadFailure)
            ) {
                $badgeStatus = 'error';
            } else {
                $badgeStatus = 'success';
            }
            $this->reviGeneralModel->markSyncResult($badgeStatus, 'cron', $this->buildRunSummary($runStatus, $pauseReason, $pendingOrders, $pendingProducts, $cycleInProgress) + array('pending_source_events' => $pendingEvents), $shopId);

            if ($runStatus !== 'deferred' && $clock->remaining() >= Revi::SCHEMA_REFRESH_BUDGET + 1) {
                // Optional public metadata must never change order sync results.
                try {
                    $this->module->refreshQueuedStorefrontSchemas();
                } catch (\Exception $error) {
                    ReviLogger::warning('Schema refresh deferred', array('shop_id' => $shopId, 'error' => $error->getMessage()));
                }
            }
            $reportedStatus = $runStatus;
            if ($runStatus === 'success') {
                $reportedStatus = 'completed';
                if ($configurationUpdated && $versionReported && isset($ratingsResult['status']) && $ratingsResult['status'] === 'ok'
                    && $this->ordersSent === 0 && $this->productsSent === 0
                    && $pendingOrders === 0 && $pendingProducts === 0) {
                    $reportedStatus = 'no_changes';
                }
            } elseif ($badgeStatus === 'error') {
                $reportedStatus = 'failed';
            }
            $this->reviCurlModel->reportSyncRunFinish($runId, $reportedStatus, $pendingOrders, $pendingProducts);
            ReviCurlModel::endSyncRequest($pauseReason === 'time_budget' || $runStatus === 'success'
                || ($this->dailyPriority && $pauseReason === 'budget' && $confirmedProgress
                    && ($pendingOrders > 0 || $pendingProducts > 0 || $pendingEvents > 0)));
            $this->releaseExecutionLock($executionLockName);
            $executionLockAcquired = false;

            $stateMessage = $pendingEvents > 0
                ? ' ' . sprintf($this->module->l('Pending order status updates: %d.', 'cron'), $pendingEvents) : '';

            if ($runStatus === 'deferred' && $pauseReason !== 'time_budget') {
                // Corte planificado por presupuesto (support #8023/#8143): el run
                // ha terminado bien y el progreso es durable; la salida debe
                // leerse como exito parcial con pendientes, no como interrupcion.
                // El ciclo cortado a mitad cuenta en el mensaje (lo confirmado en
                // el ya es durable); el summary conserva los ciclos completos.
                $message = "\n " . sprintf(
                    $this->module->l('Sync run completed successfully: %1$d orders and %2$d products synced in %3$d cycles. This run reached its request limit, so %4$d orders and %5$d products are still pending and will be sent on the next cron run.', 'cron'),
                    (int) $this->ordersSent,
                    (int) $this->productsSent,
                    (int) $this->cyclesDone + ($cycleInProgress ? 1 : 0),
                    (int) $pendingOrders,
                    (int) $pendingProducts
                );

                if (((int) $pendingOrders + (int) $pendingProducts) > 0) {
                    $message .= ' ' . $this->module->l('If items remain pending after each run, schedule the cron to run more often.', 'cron');
                }

                return $message . $stateMessage;
            }

            $message = "\n " . sprintf(
                $this->module->l('%1$d sync cycles processed: %2$d orders and %3$d products synced. Pending: %4$d orders, %5$d products.', 'cron'),
                (int) $this->cyclesDone,
                (int) $this->ordersSent,
                (int) $this->productsSent,
                (int) $pendingOrders,
                (int) $pendingProducts
            );

            if ($this->ordersFailed > 0 || $this->ordersQuarantined > 0) {
                $message .= ' ' . sprintf(
                    $this->module->l('%1$d orders failed (%2$d quarantined after repeated failures). Check the module log.', 'cron'),
                    (int) $this->ordersFailed,
                    (int) $this->ordersQuarantined
                );
            }

            if ($pauseReason === 'time_budget') {
                $message .= ' ' . $this->module->l('The time budget was reached. The next cron run will continue.', 'cron');
            }
            return $message . $stateMessage;
        } catch (Exception $e) {
            return $this->handleSyncFailure($e, $shopId, $executionLockAcquired, $executionLockName, $runId);
        } catch (Throwable $e) {
            return $this->handleSyncFailure($e, $shopId, $executionLockAcquired, $executionLockName, $runId);
        }
    }

    /**
     * Ticket #8023 (octubre 2026): los cambios de estado deciden las invitaciones
     * y cada uno cuesta una peticion. Antes solo salian limitOrders (10) por ciclo
     * y los productos agotaban el presupuesto: con el cron diario recomendado
     * llegaban 20 estados al dia y la cola local no se vaciaba nunca. Ahora se
     * drenan primero, con una parte acotada del presupuesto restante; el resto
     * queda para ratings, pedidos nuevos y productos. Solo los de pedidos que
     * Revi ya conoce: los demas salen en el bucle tras enviar su pedido.
     */
    private function drainOrderSourceEventsFirst($dailyDemand = false)
    {
        $remaining = ReviCurlModel::getRemainingBudget();
        if ($remaining === null || $remaining <= 0) {
            return;
        }

        // A faster batch must not spend the remaining daily order quota on
        // history. Unused capacity returns to states in the normal cycle.
        $limit = (int) floor($remaining * ($dailyDemand ? 0.30 : self::SOURCE_EVENTS_BUDGET_SHARE));
        if ($limit < 1) {
            return;
        }

        $clock = ReviCurlModel::getWorkBudget();
        $orders = $this->reviOrdersModel;
        $this->sourceEventsSent += (int) $clock->runSlice($dailyDemand ? 0.20 : 0.35, function () use ($orders, $limit) {
            return $orders->reconcileOrderSourceStates($limit, true);
        });
    }

    /**
     * Only between completed model calls, outside transactions. Keep the same
     * execution lock, deadline and run ID. Never reset a gateway pause or a
     * custom per-run cap. A slow run may already be in a later shared window.
     */
    private function continueQuotaWindow($clock, $shopId, &$anchor)
    {
        $progress = $this->ordersSent + $this->productsSent + $this->sourceEventsSent;
        $quota = ReviGeneralModel::getSyncRequestBudget();
        if ($quota !== 150 || $progress <= $this->priorWindowProgress || $this->ordersFailed
            || ReviCurlModel::getPauseReason() !== 'budget' || ReviCurlModel::getLastRateLimitFailure()
            || $clock->reason() !== null || !$clock->canStart()) {
            return false;
        }
        // The raw queue also includes quarantine and backoff. Waiting for
        // another minute does not make those entries eligible for this run.
        $diagnostics = $this->reviOrdersModel->getLastOrderSourceDiagnostics();
        if (empty($diagnostics['events_retryable']) && !$this->reviOrdersModel->getNumPendingOrdersLeft()
            && !$this->reviProductsModel->getNumProductsLeft()) {
            return false;
        }
        $wait = max(0, $anchor + 61 - time());
        $minimum = max(5, 3 * $clock->estimate('http'));
        if ($this->dailyPriority && $clock->remaining() < $wait + $minimum) {
            $clock->planNextQuotaWindow($wait, $minimum);
        }
        // A daily run can use the confirmed spare capacity once per minute.
        // Never infer extra credit from a missing header or a previous window.
        if ($this->dailyPriority && !$this->usedWindowMargin && time() < $anchor + 60
            && ReviCurlModel::extendDailyQuota()) {
            $this->usedWindowMargin = true;
            return true;
        }
        // Align conservatively with the first request, even if a manual cycle
        // opened the durable window earlier. Never sleep through the reserve.
        if ($wait > 0 && (!$this->dailyPriority || !function_exists('sleep'))) {
            return false;
        }
        if ($clock->remaining() < $wait + $minimum) {
            return false;
        }
        if ($wait > 0) {
            sleep($wait);
        }
        if (time() < $anchor + 61 || $clock->remaining() < $minimum) {
            return false;
        }
        $window = ReviSyncWorkBudget::apiWindow(ReviSyncWorkBudget::executionShop($shopId));
        $available = $quota - $window['used'];
        if ($available <= 0 || $window['started_at'] <= $anchor) {
            return false;
        }
        $this->priorWindowProgress = $progress;
        $this->priorWindowUnits += ReviCurlModel::getRequestsUsed();
        ReviCurlModel::setRequestBudget($available, ReviGeneralModel::getSyncMinRemaining());
        $this->usedWindowMargin = false;
        $anchor = time();

        return true;
    }

    private function accumulateOrdersSummary(array $summary)
    {
        $this->ordersSent += (int) $summary['sent'];
        $this->ordersFailed += (int) $summary['failed'];
        $this->ordersQuarantined += (int) $summary['quarantined'];
        $this->ordersSkipped += (int) $summary['skipped'];
        $this->sourceEventsSent += (int) $summary['events_sent'];
    }

    private function buildRunSummary($runStatus, $pauseReason, $pendingOrders, $pendingProducts, $cycleInProgress = false)
    {
        return array(
            'run_status' => (string) $runStatus,
            'cycles' => (int) $this->cyclesDone,
            // Ciclos iniciados = los completos mas el cortado a mitad; es la
            // cifra que lleva el mensaje del cron y la que repite el back office.
            'cycles_started' => (int) $this->cyclesDone + ($cycleInProgress ? 1 : 0),
            'orders_sent' => (int) $this->ordersSent,
            'products_sent' => (int) $this->productsSent,
            'orders_failed' => (int) $this->ordersFailed,
            'orders_quarantined' => (int) $this->ordersQuarantined,
            'orders_skipped' => (int) $this->ordersSkipped,
            'ratings_synced' => (int) $this->ratingsSynced,
            'source_events_sent' => (int) $this->sourceEventsSent,
            'requests_used' => $this->priorWindowUnits + (int) ReviCurlModel::getRequestsUsed(),
            'pause_reason' => $pauseReason !== null ? (string) $pauseReason : null,
            'pending_orders' => (int) $pendingOrders,
            'pending_products' => (int) $pendingProducts,
        );
    }

    private function handleSyncFailure($error, $shopId, $executionLockAcquired, $executionLockName, $runId)
    {
        $rateLimitFailure = ReviCurlModel::getLastRateLimitFailure();

        // El trabajo confirmado antes del fallo es durable: incluir el progreso
        // en el summary y en el mensaje para que el operador lo vea (ticket #8023).
        $progressSummary = array(
            'cycles' => (int) $this->cyclesDone,
            'orders_sent' => (int) $this->ordersSent,
            'products_sent' => (int) $this->productsSent,
            'orders_failed' => (int) $this->ordersFailed,
            'orders_quarantined' => (int) $this->ordersQuarantined,
            'source_events_sent' => (int) $this->sourceEventsSent,
            'requests_used' => $this->priorWindowUnits + (int) ReviCurlModel::getRequestsUsed(),
        );


        $progressMessage = sprintf(
            $this->module->l('Progress saved before stopping: %1$d orders and %2$d products synced.', 'cron'),
            (int) $this->ordersSent,
            (int) $this->productsSent
        );

        if (is_array($rateLimitFailure)) {
            $this->reviGeneralModel->markSyncResult(
                'deferred',
                'cron',
                array_merge($this->buildRateLimitSummary($rateLimitFailure), $progressSummary),
                $shopId
            );
            ReviLogger::warning('Cron sync deferred by Revi API rate limit', $rateLimitFailure);
            $this->reviCurlModel->reportSyncRunFinish($runId, 'deferred');
            ReviCurlModel::endSyncRequest();
            if ($executionLockAcquired) {
                $this->releaseExecutionLock($executionLockName);
            }

            return "\n " . $this->module->l('Sync deferred temporarily: Revi API is busy. It will retry automatically; do not change the cron.', 'cron')
                . ' ' . $progressMessage;
        }

        $this->reviGeneralModel->markSyncResult('error', 'cron', array_merge(array(
            'error' => $error->getMessage(),
        ), $progressSummary), $shopId);
        ReviLogger::error('Error sendBatchData', array('shop_id' => $shopId, 'error' => $error->getMessage()));
        $this->reviCurlModel->reportSyncRunFinish($runId, 'failed');
        ReviCurlModel::endSyncRequest();
        if ($executionLockAcquired) {
            $this->releaseExecutionLock($executionLockName);
        }

        return "\n " . $this->module->l('Error: sync failed. Check module logs.', 'cron') . ' ' . $progressMessage;
    }

    private function validateRateLimit($shopId)
    {
        $now = time();
        $key = 'REVI_CRON_RATE_LIMIT_AT';
        $lockName = 'revi_cron_rate_' . (int) $shopId;
        // getValue(..., false): sin ello PrestaShop cachea el resultado de GET_LOCK
        // (SQL cache activa) y el lock deja de ejecutarse, volviendose ficticio.
        $lockAcquired = (int) Db::getInstance()->getValue("SELECT GET_LOCK('" . pSQL($lockName) . "', 5)", false);
        if ($lockAcquired !== 1) {
            return false;
        }

        $lastStart = (int) Configuration::get($key, null, null, $shopId);

        if ($lastStart > 0 && ($now - $lastStart) < 60) {
            Db::getInstance()->execute("SELECT RELEASE_LOCK('" . pSQL($lockName) . "')");
            return false;
        }

        // Allow for daylight saving and ordinary scheduling jitter. This only
        // affects work order, never the configured frequency or rate limit.
        $this->dailyPriority = $lastStart <= 0 || ($now - $lastStart) >= 20 * 3600;
        Configuration::updateValue($key, (string) $now, false, null, $shopId);
        Db::getInstance()->execute("SELECT RELEASE_LOCK('" . pSQL($lockName) . "')");
        return true;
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

    private function jsonResponse(array $payload, $statusCode = 200)
    {
        if ((int) $statusCode !== 200 && function_exists('http_response_code')) {
            http_response_code((int) $statusCode);
        }
        header('Content-Type: application/json');
        echo json_encode($payload);
        exit;
    }

    private function buildRequestLogContext($shopId)
    {
        return array(
            'shop_id' => (int) $shopId,
            'ip' => isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '',
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '',
        );
    }

    private function acquireExecutionLock($lockName)
    {
        return (int) Db::getInstance()->getValue("SELECT GET_LOCK('" . pSQL($lockName) . "', 0)", false) === 1;
    }

    private function releaseExecutionLock($lockName)
    {
        Db::getInstance()->execute("SELECT RELEASE_LOCK('" . pSQL($lockName) . "')");
    }
}
