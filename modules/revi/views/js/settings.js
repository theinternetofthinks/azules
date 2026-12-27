/**
 * Revi.io — Admin settings screen (entry point)
 *
 * This file bootstraps the interactive pieces of the admin config screen.
 * The heavier components live in dedicated files, loaded before this one:
 *   - revi-tabs.js        → initReviTabGroup()
 *   - revi-tag-picker.js  → initReviTagPicker()
 *   - revi-hook-ajax.js   → initReviHookAjaxToggles()
 *
 * What stays here:
 *   - DOMContentLoaded orchestration
 *   - Dirty-check of the save-dock
 *   - API key password toggle, delete-key confirm, chip→tab jumps
 *   - Confirmation modals ([data-revi-modal]), e.g. cron token regeneration
 *   - copyToClipboard() / fallbackCopy() used by inline onclick attrs in tpls
 */

/* -----------------------------------------------------------------------
 * Globals used by inline `onclick="copyToClipboard(...)"` in Smarty tpls.
 * Must live at global scope.
 * --------------------------------------------------------------------- */

async function copyToClipboard(elementId, buttonId) {
    const source = document.getElementById(elementId);
    const status = document.getElementById(buttonId + '-status');
    if (!source || !status) return;

    status.textContent = '';
    let copied = false;
    try {
        if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(source.textContent);
            copied = true;
        }
    } catch {
        // Use the same fallback as browsers without the Clipboard API.
    }
    if (!copied) copied = fallbackCopy(source.textContent);

    status.textContent = reviUiText(copied ? 'copied' : 'copyError');
    status.classList.toggle('is-error', !copied);
}

function fallbackCopy(text) {
    const focused = document.activeElement;
    const helper = document.createElement('textarea');
    helper.value = text;
    helper.setAttribute('readonly', 'readonly');
    helper.style.position = 'fixed';
    helper.style.insetInlineStart = '-9999px';
    document.body.appendChild(helper);

    try {
        helper.select();
        return document.execCommand('copy') === true;
    } catch {
        return false;
    } finally {
        const restoreFocus = document.activeElement === helper;
        helper.remove();
        if (restoreFocus && focused instanceof HTMLElement) {
            focused.focus({preventScroll: true});
        }
    }
}

/* -----------------------------------------------------------------------
 * Entry point
 * --------------------------------------------------------------------- */

document.addEventListener('DOMContentLoaded', () => {
    const settingsForm = document.querySelector('.revi__settingsForm');
    const saveDock = document.querySelector('[data-revi-save-dock]');

    const listingRatingPreview = document.querySelector('[data-revi-listing-rating-preview]');
    if (listingRatingPreview && settingsForm) {
        const style = settingsForm.elements.REVI_PRODUCT_LIST_STARS_STYLE;
        const align = settingsForm.elements.REVI_DISPLAY_PRODUCT_LIST_ALIGN;
        const count = settingsForm.elements.REVI_DISPLAY_PRODUCT_LIST_TEXT;
        const previewCount = listingRatingPreview.querySelector('.revi-listing-rating__count');
        const updateListingRatingPreview = () => {
            ['yellow', 'charcoal', 'square'].forEach((value) => {
                listingRatingPreview.classList.toggle(`revi-listing-rating--${value}`, style.value === value);
            });
            listingRatingPreview.classList.toggle('revi-listing-rating--left', align.value === 'left');
            previewCount.hidden = count.value !== '1';
        };
        settingsForm.querySelectorAll('[name="REVI_PRODUCT_LIST_STARS_STYLE"], [name="REVI_DISPLAY_PRODUCT_LIST_ALIGN"], [name="REVI_DISPLAY_PRODUCT_LIST_TEXT"]').forEach((input) => {
            input.addEventListener('change', updateListingRatingPreview);
        });
        updateListingRatingPreview();
    }

    /* --- Native <details> sync state (for the hook group accordions etc.) --- */
    document.querySelectorAll('.revi__details').forEach((details) => {
        const syncState = () => details.classList.toggle('is-open', details.open);
        details.addEventListener('toggle', syncState);
        syncState();
    });

    /* --- Main tabs + sub-tabs --- */
    const tabTriggers = Array.from(document.querySelectorAll('.revi__tabTrigger'));
    const tabPanels = Array.from(document.querySelectorAll('.revi__tabPanel'));

    if (settingsForm && tabTriggers.length && tabPanels.length && typeof initReviTabGroup === 'function') {
        initReviTabGroup(settingsForm, '.revi__tabTrigger', '.revi__tabPanel', 'reviAdminActiveTab', 'revi--tabsReady');
    }

    document.querySelectorAll('.revi__subTabGroup').forEach((subTabGroup, index) => {
        if (typeof initReviTabGroup === 'function') {
            initReviTabGroup(subTabGroup, '.revi__subTabTrigger', '.revi__subTabPanel', `reviAdminSubTab-${index}`, 'revi--subTabsReady');
        }
    });

    /* --- "Jump to tab X" buttons (chips in the status banner, shortcuts, etc.) --- */
    document.querySelectorAll('[data-tab-jump]').forEach((jumpButton) => {
        jumpButton.addEventListener('click', () => {
            const targetName = jumpButton.getAttribute('data-tab-jump');
            if (!targetName) return;
            const targetTab = document.querySelector(`.revi__tabTrigger[data-tab-target="${targetName}"]`);
            if (targetTab) {
                targetTab.click();
                targetTab.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    });

    /* --- Delete API key double-confirm --- */
    const deleteToggle = document.querySelector('[data-revi-delete-toggle]');
    const deleteConfirm = document.querySelector('[data-revi-delete-confirm]');
    const deleteCancel = document.querySelector('[data-revi-delete-cancel]');
    const discardChangesButton = document.querySelector('[data-revi-discard-changes]');

    if (deleteToggle && deleteConfirm) {
        const setDeleteConfirmState = (visible) => {
            deleteConfirm.hidden = !visible;
            deleteToggle.setAttribute('aria-expanded', visible ? 'true' : 'false');
        };
        deleteToggle.addEventListener('click', () => {
            setDeleteConfirmState(deleteConfirm.hidden);
        });
        if (deleteCancel) {
            deleteCancel.addEventListener('click', () => setDeleteConfirmState(false));
        }
    }

    /* --- Multistore account mode: shared account vs. this shop's own account --- */
    const accountMode = document.querySelector('[data-revi-account-mode]');
    const apiKeyInput = document.getElementById('revi-api-key');
    if (accountMode && apiKeyInput) {
        const currentMode = accountMode.getAttribute('data-revi-account-mode-current');
        const savedApiKey = apiKeyInput.value;
        const modeWarning = accountMode.querySelector('[data-revi-account-mode-warning]');
        accountMode.querySelectorAll('input[name="REVI_ACCOUNT_MODE"]').forEach((radio) => {
            radio.addEventListener('change', () => {
                if (!radio.checked) return;
                const changed = radio.value !== currentMode;
                // The field holds the key of the account being left: never submit it
                // as the key of the account being joined.
                apiKeyInput.value = changed ? '' : savedApiKey;
                apiKeyInput.disabled = changed && radio.value === 'shared';
                if (modeWarning) modeWarning.hidden = !changed;
                if (changed && radio.value === 'own') apiKeyInput.focus();
            });
        });
    }

    /* --- Tag pickers --- */
    if (typeof initReviTagPicker === 'function') {
        document.querySelectorAll('[data-revi-tag-picker]').forEach((picker) => initReviTagPicker(picker));
    }

    /* --- Password visibility toggle (eye icon) --- */
    document.querySelectorAll('[data-revi-password-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-revi-password-toggle');
            const input = document.getElementById(targetId);
            const icon = btn.querySelector('.material-icons');
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            if (icon) icon.textContent = show ? 'visibility_off' : 'visibility';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        });
    });

    /* --- Hook AJAX toggles (catalog) --- */
    const hookPanel = document.querySelector('[data-revi-hook-panel]');
    if (hookPanel && typeof initReviHookAjaxToggles === 'function') {
        initReviHookAjaxToggles(hookPanel);
    }

    /* --- Confirmation modals --- */
    document.querySelectorAll('[data-revi-modal]').forEach((modal) => {
        // Out of the tab panel so a hidden tab never hides it; still inside the
        // panel container for the button styles. The submit button stays bound
        // to the settings form through its `form` attribute.
        (modal.closest('.revi__backofficePanel-container') || document.body).appendChild(modal);
        const dirtyNotice = modal.querySelector('[data-revi-modal-dirty]');
        let lastTrigger = null;

        const focusableElements = () => Array.from(modal.querySelectorAll('button:not([disabled]), [href], input:not([disabled])'));
        const closeModal = () => {
            modal.hidden = true;
            document.body.classList.remove('revi--modalOpen');
            if (lastTrigger) lastTrigger.focus();
        };
        const openModal = (trigger) => {
            lastTrigger = trigger;
            if (dirtyNotice) dirtyNotice.hidden = !saveDock || saveDock.hidden;
            modal.hidden = false;
            document.body.classList.add('revi--modalOpen');
            const cancelButton = modal.querySelector('[data-revi-modal-close].btn');
            if (cancelButton) cancelButton.focus();
        };

        document.querySelectorAll(`[data-revi-modal-open="${modal.id}"]`).forEach((trigger) => {
            trigger.addEventListener('click', () => openModal(trigger));
        });
        modal.querySelectorAll('[data-revi-modal-close]').forEach((closer) => {
            closer.addEventListener('click', closeModal);
        });
        // On the document, not the modal: a click on the dialog text leaves the
        // focus on <body> and Escape/Tab must still work.
        document.addEventListener('keydown', (event) => {
            if (modal.hidden) return;
            if (event.key === 'Escape') {
                event.preventDefault();
                closeModal();
                return;
            }
            if (event.key !== 'Tab') return;
            const focusable = focusableElements();
            if (!focusable.length) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (!modal.contains(document.activeElement)) {
                event.preventDefault();
                first.focus();
            } else if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });
    });

    /* --- Save-dock dirty detection --- */
    if (settingsForm && saveDock) {
        const buildFormSnapshot = () => {
            const formData = new FormData(settingsForm);
            return new URLSearchParams(formData).toString();
        };

        const initialSnapshot = buildFormSnapshot();
        const updateSaveDockState = () => {
            const isDirty = buildFormSnapshot() !== initialSnapshot;
            saveDock.hidden = !isDirty;
        };

        settingsForm.addEventListener('change', updateSaveDockState);
        settingsForm.addEventListener('input', updateSaveDockState);
        updateSaveDockState();

        if (discardChangesButton) {
            discardChangesButton.addEventListener('click', () => window.location.reload());
        }
    }
});
