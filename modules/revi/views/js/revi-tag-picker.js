/**
 * Revi.io — Tag picker
 *
 * Replaces native `<select multiple>` with an accessible chip/combobox pattern.
 * Exposes `initReviTagPicker(picker)` plus `reviCssEscape` / `reviEscapeAttr`
 * helpers used by the AJAX module too.
 */
function reviUiText(key) {
    const panel = document.querySelector('[data-revi-i18n]');
    return panel ? panel.dataset[key] || '' : '';
}

function reviCssEscape(value) {
    if (window.CSS && CSS.escape) return CSS.escape(value);
    return String(value).replace(/(["\\])/g, '\\$1');
}

function reviEscapeAttr(value) {
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function initReviTagPicker(picker) {
    const fieldName = picker.dataset.fieldName;
    const chipsContainer = picker.querySelector('.revi__tagPickerChips');
    const input = picker.querySelector('.revi__tagPickerInput');
    const dropdown = picker.querySelector('.revi__tagPickerDropdown');
    const options = Array.from(dropdown.querySelectorAll('.revi__tagPickerOption'));
    const emptyMsg = dropdown.querySelector('.revi__tagPickerEmpty');

    if (!fieldName || !chipsContainer || !input || !dropdown || !options.length) {
        return;
    }

    const optionsByValue = new Map();
    options.forEach((opt) => {
        optionsByValue.set(opt.dataset.optionValue, opt);
        const isSelected = picker.querySelector(`.revi__tag[data-tag-value="${reviCssEscape(opt.dataset.optionValue)}"]`) !== null;
        opt.classList.toggle('is-selected', isSelected);
        opt.setAttribute('aria-selected', 'false');
    });

    let activeIndex = -1;

    const visibleOptions = () => options.filter((opt) => !opt.hidden && !opt.classList.contains('is-selected'));

    const setExpanded = (expanded) => {
        input.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        dropdown.hidden = !expanded;
        if (!expanded) {
            activeIndex = -1;
            options.forEach((opt) => opt.classList.remove('is-active'));
            input.removeAttribute('aria-activedescendant');
        }
    };

    const filter = (query) => {
        const q = (query || '').trim().toLowerCase();
        let anyVisible = false;
        options.forEach((opt) => {
            const isAlreadySelected = opt.classList.contains('is-selected');
            const matches = !q || opt.dataset.optionName.toLowerCase().includes(q);
            opt.hidden = isAlreadySelected || !matches;
            if (!opt.hidden) anyVisible = true;
        });
        if (emptyMsg) emptyMsg.hidden = anyVisible;
        if (!anyVisible) {
            activeIndex = -1;
            options.forEach((opt) => opt.classList.remove('is-active'));
            input.removeAttribute('aria-activedescendant');
        }
    };

    const setActiveOption = (index) => {
        const visible = visibleOptions();
        if (!visible.length) return;
        activeIndex = (index + visible.length) % visible.length;
        options.forEach((opt) => opt.classList.remove('is-active'));
        const opt = visible[activeIndex];
        opt.classList.add('is-active');
        opt.scrollIntoView({ block: 'nearest' });
        const id = opt.id || `${picker.dataset.fieldId}-opt-${activeIndex}`;
        opt.id = id;
        input.setAttribute('aria-activedescendant', id);
    };

    const addTag = (value, name) => {
        if (!value) return;
        const opt = optionsByValue.get(value);
        if (!opt || opt.classList.contains('is-selected')) return;
        opt.classList.add('is-selected');
        opt.hidden = true;

        const tag = document.createElement('span');
        tag.className = 'revi__tag';
        tag.setAttribute('role', 'listitem');
        tag.dataset.tagValue = value;
        tag.innerHTML = `
            <span class="revi__tagLabel"></span>
            <button type="button" class="revi__tagRemove" data-tag-remove>×</button>
            <input type="hidden" name="${reviEscapeAttr(fieldName)}" value="${reviEscapeAttr(value)}">
        `;
        tag.querySelector('.revi__tagLabel').textContent = name;
        tag.querySelector('.revi__tagRemove').setAttribute('aria-label', `${reviUiText('remove')}: ${name}`);
        chipsContainer.appendChild(tag);

        input.value = '';
        filter('');
        setExpanded(false);
        chipsContainer.dispatchEvent(new Event('change', { bubbles: true }));
    };

    const removeTag = (value) => {
        const tag = chipsContainer.querySelector(`.revi__tag[data-tag-value="${reviCssEscape(value)}"]`);
        if (!tag) return;
        tag.remove();
        const opt = optionsByValue.get(value);
        if (opt) {
            opt.classList.remove('is-selected');
            opt.hidden = false;
        }
        chipsContainer.dispatchEvent(new Event('change', { bubbles: true }));
    };

    chipsContainer.addEventListener('click', (event) => {
        const removeBtn = event.target.closest('[data-tag-remove]');
        if (!removeBtn) return;
        const tag = removeBtn.closest('.revi__tag');
        if (!tag) return;
        removeTag(tag.dataset.tagValue);
    });

    input.addEventListener('focus', () => {
        filter(input.value);
        setExpanded(true);
    });

    input.addEventListener('input', () => {
        filter(input.value);
        setExpanded(true);
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setExpanded(true);
            setActiveOption(activeIndex < 0 ? 0 : activeIndex + 1);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            setExpanded(true);
            setActiveOption(activeIndex < 0 ? -1 : activeIndex - 1);
        } else if (event.key === 'Enter') {
            const visible = visibleOptions();
            if (visible.length && activeIndex >= 0) {
                event.preventDefault();
                const opt = visible[activeIndex];
                addTag(opt.dataset.optionValue, opt.dataset.optionName);
            } else if (visible.length === 1) {
                event.preventDefault();
                const opt = visible[0];
                addTag(opt.dataset.optionValue, opt.dataset.optionName);
            }
        } else if (event.key === 'Escape') {
            setExpanded(false);
        } else if (event.key === 'Backspace' && input.value === '') {
            const tags = chipsContainer.querySelectorAll('.revi__tag');
            if (tags.length) {
                event.preventDefault();
                removeTag(tags[tags.length - 1].dataset.tagValue);
            }
        }
    });

    dropdown.addEventListener('mousedown', (event) => {
        const opt = event.target.closest('.revi__tagPickerOption');
        if (!opt || opt.hidden) return;
        event.preventDefault();
        addTag(opt.dataset.optionValue, opt.dataset.optionName);
        input.focus();
    });

    document.addEventListener('click', (event) => {
        if (!picker.contains(event.target)) {
            setExpanded(false);
        }
    });

    filter('');
}
