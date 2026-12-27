/**
 * Revi.io — Hook catalog AJAX toggles
 *
 * Handles activate/deactivate buttons of the hook catalog. Sends a POST to
 * the module's AJAX endpoint (CSRF-protected via the admin token in the URL)
 * and updates the matching row, group counter and the aggregate dashboard
 * without a full page reload.
 *
 * Depends on `reviCssEscape` from revi-tag-picker.js (loaded before this file).
 */
function initReviHookAjaxToggles(panel) {
    const ajaxUrl = panel.dataset.ajaxUrl;
    const toast = panel.querySelector('[data-revi-hook-toast]');
    if (!ajaxUrl) return;

    const showToast = (message, ok) => {
        if (!toast) return;
        toast.textContent = message;
        toast.className = 'revi__hookToast is-visible ' + (ok ? 'revi__hookToast--good' : 'revi__hookToast--error');
        toast.hidden = false;
        clearTimeout(showToast._t);
        showToast._t = setTimeout(() => {
            toast.classList.remove('is-visible');
            setTimeout(() => { toast.hidden = true; }, 250);
        }, 3200);
    };

    const toneClasses = ['revi__hookItem--good','revi__hookItem--info','revi__hookItem--warning','revi__hookItem--danger','revi__hookItem--neutral'];

    const updateRow = (row) => {
        const li = panel.querySelector(`[data-hook-row][data-hook-id="${reviCssEscape(row.id)}"]`);
        if (!li) return;
        toneClasses.forEach((c) => li.classList.remove(c));
        li.classList.add('revi__hookItem--' + (row.tone || 'neutral'));
        const statusEl = li.querySelector('[data-hook-status-label]');
        if (statusEl) statusEl.textContent = row.status_label || '';
        const btn = li.querySelector('[data-revi-hook-toggle]');
        if (btn) {
            const nowRegistered = !!row.registered;
            btn.dataset.hookAction = nowRegistered ? 'deactivate' : 'activate';
            btn.textContent = nowRegistered ? btn.dataset.labelDeactivate || reviUiText('deactivate') : btn.dataset.labelActivate || reviUiText('activate');
            btn.classList.toggle('revi__buttonGhost', nowRegistered);
        }
    };

    const updateGroupCount = (groupId, counts) => {
        const groupEl = panel.querySelector(`[data-group-id="${reviCssEscape(groupId)}"]`);
        if (!groupEl) return;
        const countEl = groupEl.querySelector('.revi__hookGroupCount');
        if (!countEl) return;
        countEl.textContent = counts.registered + '/' + counts.total;
        countEl.dataset.registered = counts.registered;
        countEl.dataset.total = counts.total;
    };

    const updateAggregates = (aggregates) => {
        ['good','info','warning','danger','neutral'].forEach((tone) => {
            const el = panel.querySelector(`.revi__hookStat-value[data-tone="${tone}"]`);
            if (el && typeof aggregates[tone] !== 'undefined') {
                el.textContent = aggregates[tone];
            }
        });
    };

    panel.addEventListener('click', async (event) => {
        const btn = event.target.closest('[data-revi-hook-toggle]');
        if (!btn || btn.disabled) return;

        event.preventDefault();

        const hookId = btn.dataset.hookId;
        const action = btn.dataset.hookAction;
        if (!hookId || !action) return;

        // Cache labels for UI restoration
        if (!btn.dataset.labelActivate) {
            btn.dataset.labelActivate = action === 'activate' ? btn.textContent.trim() : reviUiText('activate');
        }
        if (!btn.dataset.labelDeactivate) {
            btn.dataset.labelDeactivate = action === 'deactivate' ? btn.textContent.trim() : reviUiText('deactivate');
        }

        btn.disabled = true;
        const originalText = btn.textContent;
        btn.classList.add('is-loading');
        btn.textContent = '…';

        try {
            const formData = new FormData();
            formData.append('hook_id', hookId);
            formData.append('hook_action', action);

            const response = await fetch(ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData,
            });

            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }

            const data = await response.json();
            if (!data.ok) {
                throw new Error(data.error || reviUiText('hookError'));
            }

            updateRow(data.row);
            if (data.group_id && data.group_counts && data.group_counts[data.group_id]) {
                updateGroupCount(data.group_id, data.group_counts[data.group_id]);
            }
            if (data.aggregates) {
                updateAggregates(data.aggregates);
            }

            showToast(data.message || 'OK', true);
        } catch (err) {
            btn.textContent = originalText;
            showToast(err.message || reviUiText('hookError'), false);
        } finally {
            btn.disabled = false;
            btn.classList.remove('is-loading');
        }
    });
}
