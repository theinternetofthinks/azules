(function () {
    'use strict';

    const config = window.reviOrderHistoryReview;
    if (!config || !window.fetch) return;

    const markerSelector = '[data-revi-review-order]';
    const detailSelector = 'a[data-link-action="view-order-details"]';
    const actionSelector = '[data-revi-review-open]';
    const unavailable = new Set();
    const opening = new Set();
    let revision = 0;

    function holders() {
        return Array.from(document.querySelectorAll(markerSelector));
    }

    function addHistoryActions() {
        if (!config.history) return;
        document.querySelectorAll(detailSelector).forEach(function (anchor) {
            const cell = anchor.closest('.order-actions, .order-history__cell--actions, .orders .order');
            const row = anchor.closest('tr, .order-history__row, .orders .order');
            if (!cell || !row || row.querySelector(markerSelector)) return;

            const details = new URL(anchor.href, window.location.href);
            const id = details.searchParams.get('id_order');
            if (details.origin !== window.location.origin || !/^[1-9][0-9]{0,9}$/.test(id || '')) return;

            const mobile = cell.classList.contains('order');
            const holder = document.createElement(mobile ? 'div' : 'span');
            holder.dataset.reviReviewOrder = id;
            holder.hidden = true;
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.reviReviewOpen = '';
            button.className = 'btn btn-sm btn-outline-primary';
            button.textContent = config.label;
            holder.appendChild(button);
            if (mobile) {
                holder.className = 'mt-1';
            }
            cell.appendChild(holder);
        });
    }

    async function request(action, ids) {
        const response = await fetch(config.url, {
            method: 'POST',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
            body: new URLSearchParams({review_action: action, order_ids: ids.join(','), token: config.token}),
        });
        if (response.status === 409) return null;
        if (!response.ok) throw new Error('Review request unavailable');
        return response.json();
    }

    async function loadEligibility(reset) {
        if (reset) {
            revision++;
            unavailable.clear();
            holders().forEach(function (holder) {
                holder.hidden = true;
                delete holder.dataset.reviReviewChecked;
            });
        }
        addHistoryActions();
        const pending = holders().filter(function (holder) { return !holder.dataset.reviReviewChecked; });
        if (!pending.length) return;

        const currentRevision = revision;
        const ids = Array.from(new Set(pending.map(function (holder) { return holder.dataset.reviReviewOrder; })));
        pending.forEach(function (holder) { holder.dataset.reviReviewChecked = '1'; });
        for (let offset = 0; offset < ids.length; offset += 50) {
            const batch = ids.slice(offset, offset + 50);
            try {
                const result = await request('eligibility', batch);
                if (currentRevision !== revision) return;
                const eligible = new Set((result ? result.eligible_order_ids : []).map(String));
                pending.forEach(function (holder) {
                    const id = holder.dataset.reviReviewOrder;
                    if (eligible.has(id) && !unavailable.has(id)) holder.hidden = false;
                });
            } catch (error) {
                // Leave the native order history usable during a Revi outage.
                return;
            }
        }
    }

    function showError(holder) {
        let error = holder.querySelector('[data-revi-review-error]');
        if (!error) {
            error = document.createElement('span');
            error.dataset.reviReviewError = '';
            error.setAttribute('role', 'status');
            holder.appendChild(error);
        }
        error.textContent = config.error;
    }

    async function openReview(event) {
        const button = event.target instanceof Element ? event.target.closest(actionSelector) : null;
        if (!button) return;
        const holder = button.closest(markerSelector);
        if (!holder || holder.hidden) return;
        const id = holder.dataset.reviReviewOrder;
        if (opening.has(id)) return;

        const duplicates = holders().filter(function (item) { return item.dataset.reviReviewOrder === id; });
        const buttons = duplicates.map(function (item) { return item.querySelector(actionSelector); });
        opening.add(id);
        buttons.forEach(function (item) { item.disabled = true; });
        try {
            const result = await request('open', [id]);
            if (result === null) {
                unavailable.add(id);
                duplicates.forEach(function (item) { item.hidden = true; });
                return;
            }
            if (!result.review_link) throw new Error('Review link unavailable');
            window.location.assign(result.review_link);
        } catch (error) {
            showError(holder);
        } finally {
            opening.delete(id);
            buttons.forEach(function (item) { item.disabled = false; });
        }
    }

    function start() {
        loadEligibility(false);
        document.addEventListener('click', openReview);
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) loadEligibility(true);
        });
        if (config.history && config.legacy && window.MutationObserver) {
            const observer = new MutationObserver(function (mutations) {
                const addedOrder = mutations.some(function (mutation) {
                    return Array.from(mutation.addedNodes).some(function (node) {
                        return node.nodeType === 1 && (node.matches(markerSelector) || node.querySelector(markerSelector));
                    });
                });
                if (addedOrder) loadEligibility(false);
            });
            observer.observe(document.body, {childList: true, subtree: true});
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
