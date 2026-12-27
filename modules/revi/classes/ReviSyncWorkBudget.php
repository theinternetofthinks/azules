<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

/** Wall-clock admission and recovery for one locked sync request. */
class ReviSyncWorkBudget
{
    const INITIAL_SECONDS = 48;
    const MIN_SECONDS = 6;
    const CONFIG_LIMIT = 'REVI_SYNC_MAX_SECONDS';

    private $clock;
    private $persist;
    private $start;
    private $target;
    private $ceiling;
    private $state;
    private $slice = null;
    private $lastCheckpoint = null;
    private $closed = false;
    private $timeLimited = false;
    private $windowShop;
    private $windowStart;
    private $windowCredit = 0;

    public static function executionShop($shopId)
    {
        $scope = ReviGeneralModel::getAccountScopeForShop($shopId);
        if ($scope > 0) {
            return $scope;
        }

        $defaultShop = (int) Configuration::getGlobalValue('PS_SHOP_DEFAULT');
        return ReviGeneralModel::getAccountScopeForShop($defaultShop) === 0 ? $defaultShop : 0;
    }

    /** Called only after taking the execution lock for the account. */
    public static function open($shopId, $channel)
    {
        $key = 'REVI_SYNC_TIMING_' . strtoupper($channel);
        $scope = ReviGeneralModel::getAccountScopeForShop($shopId);
        $state = json_decode((string) self::readRuntimeConfig($key, $shopId), true);
        if (!is_array($state) || !isset($state['scope']) || $state['scope'] !== $scope || !isset($state['shop']) || $state['shop'] !== (int) $shopId) {
            $state = array();
        }
        $save = function ($value) use ($key, $scope, $shopId) {
            $value['scope'] = $scope;
            $value['shop'] = (int) $shopId;
            ReviGeneralModel::setSyncRuntimeConfig($key, json_encode($value), $shopId);
        };
        // Include bootstrap, auth and controller setup in the time estimate.
        $wallNow = microtime(true);
        $age = isset($_SERVER['REQUEST_TIME_FLOAT']) ? max(0, $wallNow - (float) $_SERVER['REQUEST_TIME_FLOAT']) : 0;
        $clock = function ($seconds) {
            return function_exists('hrtime') ? hrtime(true) / 1000000000 : microtime($seconds);
        };
        $budget = new self($clock, $save, $clock(true) - $age, ini_get('max_execution_time'),
            Configuration::get(self::CONFIG_LIMIT, null, null, $shopId), $state);

        $budget->windowShop = self::executionShop($shopId);

        // A proxy can stop waiting while PHP continues. Finish and clear the
        // checkpoint in that case, independently of delivery of the response.
        ignore_user_abort(true);
        register_shutdown_function(array($budget, 'shutdown'));
        return $budget;
    }

    public function __construct($clock, $persist, $start, $phpSeconds, $configuredSeconds, array $state)
    {
        $this->clock = $clock;
        $this->persist = $persist;
        $this->start = $start;
        $phpSeconds = max(0, (int) $phpSeconds);
        $configuredSeconds = max(0, (int) $configuredSeconds);
        $this->ceiling = $phpSeconds > 0 ? $phpSeconds : INF;
        if ($configuredSeconds > 0) {
            $this->ceiling = min($this->ceiling, $configuredSeconds);
        }
        $profile = $phpSeconds . ':' . $configuredSeconds;
        if (!isset($state['profile'], $state['target'], $state['costs']) || $state['profile'] !== $profile || !is_array($state['costs'])) {
            $initialTarget = $phpSeconds > 120 ? 64 : self::INITIAL_SECONDS;
            $state = array('profile' => $profile, 'target' => $configuredSeconds > 0 ? $configuredSeconds : $initialTarget, 'costs' => array());
        }
        if (!empty($state['active']['progress']) && empty($state['active']['rate_limited'])) {
            // The previous request no longer owns the lock. Only durable work
            // under an unclosed request is evidence of probable interruption.
            // Use an observed lower bound, never elapsed idle time between requests.
            $observed = (float) $state['active']['progress'];
            $state['target'] = max(self::MIN_SECONDS, min($state['target'] * 0.8, $observed * 0.9));
            $state['products_first'] = empty($state['active']['products']) && empty($state['products_first']);
            $state['probe_wait'] = 4;
        }
        unset($state['active']);
        $this->target = min($this->ceiling, (float) $state['target']);
        $this->state = $state;
        $this->save();
    }

    public function now()
    {
        return (float) call_user_func($this->clock, true);
    }

    public function elapsed()
    {
        return max(0, $this->now() - $this->start);
    }

    public function remaining($closing = false)
    {
        $reserve = $closing ? 0.5 : min(6, max(2, $this->target * 0.1));
        $remaining = $this->target - $this->elapsed() - $reserve;
        return !$closing && $this->slice !== null
            ? min($remaining, $this->slice - $this->now()) : $remaining;
    }

    public function estimate($operation)
    {
        return isset($this->state['costs'][$operation]) ? $this->state['costs'][$operation] : 0.35;
    }

    public function observe($operation, $started, $units = 1)
    {
        // A multi-state request must not inflate the estimate for a single
        // line, order or catalogue call that follows it in this same run.
        $sample = max(0.005, ($this->now() - $started) / max(1, (int) $units));
        $previous = $this->estimate($operation);
        $this->state['costs'][$operation] = max($sample, 0.8 * $previous + 0.2 * $sample);
    }

    public function canStart($operation = 'http', $wait = 0)
    {
        return $this->remaining() >= max(0.15, $this->estimate($operation) * 1.15) + $wait;
    }

    public function reason()
    {
        if ($this->timeLimited || $this->target - $this->elapsed() <= min(6, max(2, $this->target * 0.1)) + 0.15) {
            return 'time_budget';
        }

        return $this->slice !== null && !$this->canStart() ? 'time_slice' : null;
    }

    public function stopForTime()
    {
        if ($this->slice === null) {
            $this->timeLimited = true;
        }
    }

    private function slice($share)
    {
        $remaining = max(0, $this->remaining());
        $minimum = max(0.5, 1.5 * $this->estimate('http'));
        $this->slice = $this->now() + min($remaining, max($minimum, $remaining * $share));
    }

    public function runSlice($share, $callback)
    {
        $prior = $this->slice;
        $this->slice($share);
        try {
            $result = call_user_func($callback);
        } catch (Exception $error) {
            $this->slice = $prior;
            throw $error;
        } catch (Throwable $error) {
            $this->slice = $prior;
            throw $error;
        }
        $this->slice = $prior;
        return $result;
    }

    public function productsFirst()
    {
        return !empty($this->state['products_first']);
    }

    public function prioritizeProducts($prefer)
    {
        $this->state['products_first'] = (bool) $prefer;
        $this->save();
    }

    public function batchSize($operation, $limit, $callsPerItem)
    {
        $perItem = max(0.05, $this->estimate($operation) + $callsPerItem * $this->estimate('http'));
        return min($limit, max(1, (int) floor(max(0, $this->remaining() - 2 * $this->estimate('http')) / $perItem)));
    }

    public function confirmed($stream = null)
    {
        $elapsed = max(0.001, $this->elapsed());
        $productConfirmed = $stream === 'products' && empty($this->state['active']['products']);
        if ($productConfirmed || $this->lastCheckpoint === null || $elapsed - $this->lastCheckpoint >= 1
            || !empty($this->state['active']['rate_limited'])) {
            $this->lastCheckpoint = $elapsed;
            $this->state['active'] = array('progress' => $elapsed,
                'products' => $productConfirmed || !empty($this->state['active']['products']));
            $this->save();
        }
    }

    public function rateLimited()
    {
        if (isset($this->state['active']) && empty($this->state['active']['rate_limited'])) {
            $this->state['active']['rate_limited'] = true;
            $this->save();
        }
    }

    /** A fast daily run can exhaust its quota before normal time learning
     * starts. Probe one additional window on the next run, never this one.
     * After a hard interruption keep the ordinary conservative recovery. */
    public function planNextQuotaWindow($wait, $minimum)
    {
        if ($this->lastCheckpoint === null || !empty($this->state['active']['rate_limited'])
            || isset($this->state['probe_wait']) || $this->ceiling <= $this->target) {
            return;
        }
        // A 150-unit sample may grow to 180 when the gateway confirms room.
        $next = $this->elapsed() + $wait + max($minimum, min(60, 1.2 * $this->elapsed())) + 6;
        $this->state['target'] = min($this->ceiling, max($this->target, $next));
    }

    public function finish($learn)
    {
        if ($this->closed) {
            return;
        }
        if ($learn && $this->lastCheckpoint !== null && empty($this->state['active']['rate_limited'])
            && $this->elapsed() >= $this->target * 0.75) {
            if (!empty($this->state['probe_wait'])) {
                --$this->state['probe_wait'];
            } else {
                $growth = isset($this->state['probe_wait']) ? 0.04 : 0.12;
                $this->state['target'] = max($this->state['target'],
                    min($this->ceiling, $this->target + max(1, $this->target * $growth)));
            }
        }
        unset($this->state['active']);
        $this->refundWindowCredit();
        $this->save();
        $this->closed = true;
    }

    public function shutdown()
    {
        if ($this->closed) {
            return;
        }
        $error = error_get_last();
        if (is_array($error) && ($error['type'] & (E_ERROR | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR | E_PARSE))
            && strpos($error['message'], 'Maximum execution time') === false) {
            $this->finish(false);
        }
    }

    // Configuration is preloaded by PrestaShop before taking the execution
    // lock. A cached checkpoint can belong to a worker that just finished.
    private static function readRuntimeConfig($key, $shopId)
    {
        $scope = $shopId > 0 ? 'id_shop = ' . (int) $shopId
            : 'COALESCE(id_shop, 0) = 0 AND COALESCE(id_shop_group, 0) = 0';
        return Db::getInstance()->getValue(
            "SELECT value FROM `" . _DB_PREFIX_ . "configuration` WHERE name = '" . pSQL($key) . "' AND " . $scope,
            false
        );
    }

    public static function apiWindow($shopId)
    {
        $now = time();
        $start = (int) self::readRuntimeConfig('REVI_SYNC_WINDOW_STARTED_AT', $shopId);
        if (!$start || $now - $start >= 60) {
            ReviGeneralModel::setSyncRuntimeConfig('REVI_SYNC_WINDOW_STARTED_AT', (string) $now, $shopId);
            ReviGeneralModel::setSyncRuntimeConfig('REVI_SYNC_WINDOW_REQUESTS', '0', $shopId);
            return array('started_at' => $now, 'used' => 0);
        }

        return array(
            'started_at' => $start,
            'used' => (int) self::readRuntimeConfig('REVI_SYNC_WINDOW_REQUESTS', $shopId),
        );
    }

    /** Reserve small blocks durably before calling the API. A killed worker
     * leaves at most three unused requests charged to the current window. */
    public function chargeRequest($remaining)
    {
        if ($this->windowShop === null) {
            return;
        }
        if ($this->windowCredit === 0 || time() - $this->windowStart >= 60) {
            $window = self::apiWindow($this->windowShop);
            $this->windowStart = $window['started_at'];
            $this->windowCredit = min(4, $remaining);
            ReviGeneralModel::setSyncRuntimeConfig('REVI_SYNC_WINDOW_REQUESTS', (string) ($window['used'] + $this->windowCredit),
                $this->windowShop);
        }
        --$this->windowCredit;
    }

    private function refundWindowCredit()
    {
        if ($this->windowCredit > 0 && time() - $this->windowStart < 60) {
            $window = self::apiWindow($this->windowShop);
            ReviGeneralModel::setSyncRuntimeConfig('REVI_SYNC_WINDOW_REQUESTS', (string) max(0, $window['used'] - $this->windowCredit),
                $this->windowShop);
        }
        $this->windowCredit = 0;
    }

    private function save()
    {
        call_user_func($this->persist, $this->state);
    }
}
