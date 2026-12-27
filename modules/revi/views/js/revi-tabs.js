/**
 * Revi.io — Tabs + sub-tabs
 *
 * Exposes a single global function `initReviTabGroup(...)`.
 * Used for both the main 5 tabs of the config screen and any nested subtab group.
 */
function initReviTabGroup(groupElement, triggerSelector, panelSelector, storageKey, readyClass) {
    const triggers = Array.from(groupElement.querySelectorAll(triggerSelector));
    const panels = Array.from(groupElement.querySelectorAll(panelSelector));

    if (!triggers.length || !panels.length) {
        return;
    }

    groupElement.classList.add(readyClass);

    const activateTab = (targetName) => {
        if (!panels.some((panel) => panel.dataset.tabPanel === targetName || panel.dataset.subtabPanel === targetName)) {
            targetName = panels[0].dataset.tabPanel || panels[0].dataset.subtabPanel;
        }

        triggers.forEach((trigger) => {
            const currentTarget = trigger.dataset.tabTarget || trigger.dataset.subtabTarget;
            const isActive = currentTarget === targetName;
            trigger.classList.toggle('is-active', isActive);
            trigger.setAttribute('aria-selected', isActive ? 'true' : 'false');
            trigger.setAttribute('tabindex', isActive ? '0' : '-1');
        });

        panels.forEach((panel) => {
            const currentPanel = panel.dataset.tabPanel || panel.dataset.subtabPanel;
            const isActive = currentPanel === targetName;
            panel.classList.toggle('is-active', isActive);
            panel.setAttribute('aria-hidden', isActive ? 'false' : 'true');
        });

        try {
            window.localStorage.setItem(storageKey, targetName);
        } catch {
            // The tab still works when preferences cannot be stored.
        }
    };

    triggers.forEach((trigger, index) => {
        const currentTarget = trigger.dataset.tabTarget || trigger.dataset.subtabTarget;
        trigger.addEventListener('click', () => activateTab(currentTarget));
        trigger.addEventListener('keydown', (event) => {
            let nextIndex = null;
            if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
                nextIndex = (index + 1) % triggers.length;
            } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
                nextIndex = (index - 1 + triggers.length) % triggers.length;
            } else if (event.key === 'Home') {
                nextIndex = 0;
            } else if (event.key === 'End') {
                nextIndex = triggers.length - 1;
            }
            if (nextIndex === null) {
                return;
            }
            event.preventDefault();
            const nextTrigger = triggers[nextIndex];
            const nextTarget = nextTrigger.dataset.tabTarget || nextTrigger.dataset.subtabTarget;
            activateTab(nextTarget);
            nextTrigger.focus();
        });
    });

    let preferredTab = panels[0].dataset.tabPanel || panels[0].dataset.subtabPanel;

    try {
        const storedTab = window.localStorage.getItem(storageKey);
        if (storedTab) {
            preferredTab = storedTab;
        }
    } catch {
        // Use the first tab when preferences cannot be read.
    }

    activateTab(preferredTab);
}
