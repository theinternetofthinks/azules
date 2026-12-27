window.addEventListener('DOMContentLoaded', function () {
    const config = window.reviSyncConfig || {};
    let totalCycles = config.totalCycles || 10;
    const t = config.translations || {};
    // Keep the selected language even when JSON config encoding failed.
    document.querySelectorAll('[data-revi-sync-message]').forEach(function (element) {
        const key = element.getAttribute('data-revi-sync-message');
        if (!t[key]) t[key] = element.textContent;
    });
    let currentCycle = 0;
    let running = false;
    let paused = false;
    let syncTimeout = null;
    let cycleInFlight = false;
    let initialPendingOrders = null;
    let initialPendingProducts = null;
    let lastPendingOrders = null;
    let lastPendingProducts = null;
    let syncedOrdersTotal = 0;
    let syncedProductsTotal = 0;
    let deferredRetries = 0;
    let gatewayRetries = 0;
    let initialPendingEvents = 0;
    let lastPendingEvents = 0;
    let syncRunId = '';

    const reviDomain = config.domain || '';
    const reviToken = config.token || '';
    const syncUrlBase = reviDomain + "/index.php?fc=module&module=revi&controller=sync&token=" + encodeURIComponent(reviToken);
    const syncIcon = document.getElementById('sync-progress-icon');
    const icons = {
        sync: '\u25B6\uFE0F',
        start: '\u25B6\uFE0F',
        send: '\u2197\uFE0F',
        response: '\uD83D\uDFE1\u2713',
        deferred: '\uD83D\uDFE1',
        pause: '\u23F8\uFE0F',
        resume: '\u25B6\uFE0F',
        error: '\uD83D\uDD34',
        success: '\u2705',
        stop: '\uD83D\uDED1'
    };

    function buttonLabel(icon, label) {
        return icon + ' ' + label;
    }

    function parsePendingNumber(value) {
        const parsed = parseInt(value, 10);

        if (Number.isNaN(parsed) || parsed < 0) {
            return null;
        }

        return parsed;
    }

    function setPendingInfo(orders, products, events) {
        if (typeof events !== 'undefined') lastPendingEvents = parsePendingNumber(events) || 0;
        document.getElementById('pending-orders').textContent = orders;
        document.getElementById('pending-products').textContent = products;
        lastPendingOrders = parsePendingNumber(orders);
        lastPendingProducts = parsePendingNumber(products);
    }

    function appendLog(msg) {
        const log = document.getElementById('sync-log');
        log.value += msg + "\n";
        log.scrollTop = log.scrollHeight;
    }

    function appendLogLines(msg, icon) {
        if (!msg) return;

        String(msg).split(/\r?\n/).forEach(function (line) {
            const text = line.trim();
            if (text) {
                appendLog(icon + ' ' + text);
            }
        });
    }

    function resetRunCounters() {
        currentCycle = 0;
        syncedOrdersTotal = 0;
        syncedProductsTotal = 0;
        deferredRetries = 0;
        gatewayRetries = 0;
        // New launch, including a restart after completion. Pausing/retrying
        // leaves this value in place. Token authentication remains unchanged.
        syncRunId = '';
        try {
            if (window.crypto && typeof window.crypto.getRandomValues === 'function') {
                const bytes = window.crypto.getRandomValues(new Uint8Array(16));
                syncRunId = Array.from(bytes, value => ('0' + value.toString(16)).slice(-2)).join('');
            }
        } catch (error) {
            // The manual sync can still send orders and products.
        }
    }

    function updateProgress() {
        const progress = document.getElementById('sync-progress');
        const label = document.getElementById('sync-progress-label');

        if (initialPendingOrders !== null && initialPendingProducts !== null && lastPendingOrders !== null && lastPendingProducts !== null) {
            let total = initialPendingOrders + initialPendingProducts + initialPendingEvents;
            const left = lastPendingOrders + lastPendingProducts + lastPendingEvents;
            const synced = syncedOrdersTotal + syncedProductsTotal;

            // The first cycle can repopulate pending products after ratings refresh.
            // If the observed queue grows, expand the baseline instead of showing negative progress.
            if (left + synced > total) {
                total = left + synced;
            }

            let done = Math.max(synced, total - left);
            done = Math.max(0, Math.min(done, total));

            let percent = total > 0 ? Math.round((done / total) * 100) : 100;
            percent = Math.max(0, Math.min(percent, 100));

            progress.value = percent;
            label.textContent = percent + '%';
        } else {
            progress.value = 0;
            label.textContent = '0%';
        }
    }

    async function fetchInitialPending() {
        const url = syncUrlBase + "&ajax=1&cycle=-1";
        try {
            const response = await fetch(url, {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();
            if (data.status === 'success') {
                initialPendingOrders = parsePendingNumber(data.pendingOrders);
                initialPendingProducts = parsePendingNumber(data.pendingProducts);
                initialPendingEvents = parsePendingNumber(data.pendingEvents) || 0;
                setPendingInfo(data.pendingOrders, data.pendingProducts, data.pendingEvents);
                updateProgress();
            } else {
                setPendingInfo('-', '-');
                updateProgress();
            }
        } catch (e) {
            setPendingInfo('-', '-');
            updateProgress();
        }
    }

    function startSyncAuto() {
        if (!running) {
            running = true;
            paused = false;
            resetRunCounters();
            document.getElementById('sync-log').value = '';
            appendLog(icons.sync + ' ' + (t.syncStarted));
            updateProgress();
            document.getElementById('sync-toggle').textContent = buttonLabel(icons.pause, t.syncPause);
            if (syncIcon) syncIcon.style.display = '';
            runSyncCycle();
        }
    }

    fetchInitialPending().then(startSyncAuto);

    document.getElementById('sync-toggle').onclick = function () {
        if (!running) {
            running = true;
            paused = false;
            resetRunCounters();
            document.getElementById('sync-log').value = '';
            appendLog(icons.sync + ' ' + (t.syncStarted));
            updateProgress();
            this.textContent = buttonLabel(icons.pause, t.syncPause);
            if (syncIcon) syncIcon.style.display = '';
            runSyncCycle();
        } else if (!paused) {
            paused = true;
            this.textContent = buttonLabel(icons.resume, t.syncResume);
            appendLog(icons.pause + ' ' + (t.syncPaused));
            // Keep the scheduled delay so a quick resume cannot bypass it.
            if (syncIcon) syncIcon.style.display = 'none';
        } else {
            paused = false;
            this.textContent = buttonLabel(icons.pause, t.syncPause);
            appendLog(icons.resume + ' ' + (t.syncResumed));
            if (syncIcon) syncIcon.style.display = '';
            runSyncCycle();
        }
    };

    function scheduleSyncCycle(delay) {
        syncTimeout = setTimeout(function () {
            syncTimeout = null;
            runSyncCycle();
        }, delay);
    }

    async function runSyncCycle() {
        if (!running || paused || cycleInFlight || syncTimeout !== null || currentCycle >= totalCycles) return;
        cycleInFlight = true;
        try {
            const url = syncUrlBase + "&ajax=1&cycle=" + currentCycle;
            appendLog(icons.send + ' ' + (t.sendLabel) + '... (' + (t.cycle) + ' ' + (currentCycle + 1) + ')');
            const response = await fetch(syncRunId ? url + "&sync_run_id=" + syncRunId : url, {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if ([502, 503, 504].includes(response.status) && gatewayRetries < 3) {
                gatewayRetries++;
                appendLog(icons.deferred + ' ' + t.syncCycleError.replace('%s', currentCycle + 1));
                scheduleSyncCycle(5000 * gatewayRetries);
                return;
            }
            const data = await response.json();
            appendLog(icons.response + ' ' + (t.responseLabel) + '... (' + (t.cycle) + ' ' + (currentCycle + 1) + ')');
            if (data.status === 'success' || data.status === 'partial') {
                const resultIcon = data.status === 'partial' ? icons.deferred : icons.success;
                gatewayRetries = 0;
                deferredRetries = 0;
                if (typeof data.numOrders !== 'undefined') {
                    syncedOrdersTotal += parsePendingNumber(data.numOrders) || 0;
                }
                if (typeof data.numProducts !== 'undefined') {
                    syncedProductsTotal += parsePendingNumber(data.numProducts) || 0;
                }
                if (typeof data.pendingOrders !== 'undefined' && typeof data.pendingProducts !== 'undefined') {
                    setPendingInfo(data.pendingOrders, data.pendingProducts, data.pendingEvents);
                    updateProgress();
                }
                if (data.finished) {
                    appendLog(resultIcon + ' ' + (data.message || t.syncUpToDate));
                    running = false;
                    document.getElementById('sync-toggle').textContent = buttonLabel(icons.start, t.syncStart);
                    if (syncIcon) syncIcon.style.display = 'none';
                    return;
                }
                appendLogLines(data.message, resultIcon);
            } else if (data.status === 'deferred' || (data.status === 'error' && data.reason === 'busy')) {
                if (typeof data.numOrders !== 'undefined') {
                    syncedOrdersTotal += parsePendingNumber(data.numOrders) || 0;
                }
                if (typeof data.numProducts !== 'undefined') {
                    syncedProductsTotal += parsePendingNumber(data.numProducts) || 0;
                }
                appendLog(icons.deferred + ' ' + (data.message || t.syncDeferred));
                // Aplazamiento por presupuesto de la ventana (ticket #8023):
                // retry_in indica cuándo se libera; se reintenta el MISMO ciclo
                // sin consumir el contador de ciclos. Un deferred sin retry_in
                // (429 duro agotado) sigue parando la sesión como antes. El tope
                // de reintentos consecutivos evita una pestaña reintentando
                // indefinidamente si el presupuesto nunca se libera.
                if (typeof data.retry_in !== 'undefined' && data.retry_in > 0 && deferredRetries < 10) {
                    deferredRetries++;
                    if (typeof data.pendingOrders !== 'undefined' && typeof data.pendingProducts !== 'undefined') {
                        setPendingInfo(data.pendingOrders, data.pendingProducts, data.pendingEvents);
                    }
                    updateProgress();
                    scheduleSyncCycle(Math.min(60, Math.max(1, parseInt(data.retry_in, 10))) * 1000);
                    return;
                }
                running = false;
                document.getElementById('sync-toggle').textContent = buttonLabel(icons.start, t.syncStart);
                if (syncIcon) syncIcon.style.display = 'none';
                return;
            } else if (data.status === 'error') {
                appendLog(icons.error + ' ' + data.message);
                running = false;
                document.getElementById('sync-toggle').textContent = buttonLabel(icons.start, t.syncStart);
                if (syncIcon) syncIcon.style.display = 'none';
                return;
            }
        } catch (e) {
            appendLog(icons.error + ' ' + t.syncCycleError.replace('%s', currentCycle + 1));
            console.error(e);
            running = false;
            document.getElementById('sync-toggle').textContent = buttonLabel(icons.start, t.syncStart);
            updateProgress();
            if (syncIcon) syncIcon.style.display = 'none';
            return;
        } finally {
            cycleInFlight = false;
        }
        currentCycle++;
        if (currentCycle < totalCycles) {
            scheduleSyncCycle(2000);
        } else {
            const finishedMsg = t.syncFinished.replace('%s', currentCycle);
            appendLog(icons.deferred + ' ' + finishedMsg);
            running = false;
            document.getElementById('sync-toggle').textContent = buttonLabel(icons.start, t.syncStart);
            if (syncIcon) syncIcon.style.display = 'none';
        }
    }
});
