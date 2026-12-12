/*************************************************
 * MÓDULO productcustomizercart -- PERSONALIZACIÓN DESDE EL CARRITO
 *
 * Añade un enlace "Añadir personalización" bajo cada línea del carrito que
 * todavía no tenga ninguna personalización (ver el bloque .test-platilla
 * en cart-detailed-product-line.tpl, tema azuleslayouts, condicionado a
 * $product.pcc_allowed). Al pulsarlo se abre un modal con las técnicas y
 * precios de getCustomOptionsList() (productcustomizercart.php),
 * expuestas aquí vía window.productCustomizerCartOptions con
 * Media::addJsDef -- ver hookDisplayHeader. Al confirmar:
 *
 *   1. Se crea la personalización (texto de la técnica + archivo opcional)
 *      contra el carrito actual, vía el endpoint AJAX propio de este
 *      módulo (controllers/front/custom.php).
 *   2. Se añade una nueva línea de carrito con esa personalización y la
 *      MISMA cantidad que ya tenía la línea original -- reutilizando la
 *      propia URL "actualizar cantidad" que el tema ya pinta en cada fila
 *      (data-update-url del spinner de cantidad), solo que con
 *      id_customization=<la nueva> y op=up añadidos.
 *   3. Se elimina la línea original sin personalizar -- reutilizando el
 *      propio enlace de borrar de esa fila (a.remove-from-cart), el mismo
 *      que usa el icono de la papelera.
 *   4. Se recarga la página del carrito para reflejar el resultado final.
 *
 * COMPROBADO EN VIVO (test.azulesdevergara.com) antes de escribir este
 * fichero: los 3 pasos anteriores son exactamente las llamadas que ya usa
 * el propio tema (el spinner +/- y el icono de borrar de cada línea) --
 * no son endpoints inventados. Se comprobó también que "bajar cantidad a
 * 0" con el spinner NO quita la línea (el mínimo del spinner es 1) --
 * por eso el paso 3 usa el enlace de BORRAR, no el de "bajar cantidad".
 *
 * "EDITAR personalización" (enlace pintado por el hook
 * displayPccCartEditRemove en una línea que YA tiene personalización)
 * reutiliza EXACTAMENTE el mismo flujo de arriba -- crea una
 * personalización NUEVA con la técnica elegida y borra la línea de
 * origen -- así que no hace falta código aparte, solo abrir el mismo
 * modal ya con la técnica actual premarcada (ver openModal/
 * buildContextFromTrigger, parámetro "mode").
 *
 * "QUITAR personalización" hace el camino inverso: en vez de crear una
 * personalización nueva, mueve la cantidad a una línea SIN personalizar
 * (mismo update-url de la línea pero sin id_customization) y borra la
 * línea personalizada de origen -- ver onRemovePersonalization().
 *************************************************/
(function () {
    'use strict';

    function getOptions() {
        return window.productCustomizerCartOptions || [];
    }

    function getAjaxUrl() {
        return window.productCustomizerCartAjaxUrl || '';
    }

    function escapeHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    /*************************************************
     * MÍNIMO GLOBAL DEL CARRITO (v1.1.0): el mínimo de Bordado / Serigrafía
     * ya no se mide por línea, sino con el TOTAL de unidades del carrito de
     * productos de las categorías personalizables (las del módulo). Los
     * datos los calcula el servidor (getCartMinInfo) y llegan en la carga
     * de página y en cada action=sync.
     *   eligible: unidades personalizables en el carrito
     *   required: mínimo exigido por las técnicas YA aplicadas (0 si ninguna)
     *************************************************/
    var cartMin = {
        eligible: parseInt(window.productCustomizerCartEligibleQty, 10) || 0,
        required: parseInt(window.productCustomizerCartMinRequired, 10) || 0
    };

    function isBelowMinimum() {
        return cartMin.required > 1 && cartMin.eligible < cartMin.required;
    }

    // Aviso fijo en el carrito si, después de personalizar, el cliente baja
    // cantidades y se queda por debajo del mínimo. Se vuelve a pintar tras
    // cada refresco del carrito (el tema re-renderiza partes de la página).
    function renderMinBanner() {
        var banner = document.getElementById('pcc-cart-min-banner');
        if (!isBelowMinimum()) {
            if (banner) {
                banner.parentNode.removeChild(banner);
            }
            return;
        }
        if (!banner) {
            banner = document.createElement('div');
            banner.id = 'pcc-cart-min-banner';
            banner.className = 'pc-cart-min-warning pc-cart-min-banner';
            var anchor = document.querySelector('.cart-grid-body') || document.querySelector('.cart-grid') || document.querySelector('#main');
            if (!anchor) {
                return;
            }
            anchor.insertBefore(banner, anchor.firstChild);
        }
        banner.textContent = 'Bordado y Serigrafía requieren un mínimo de ' + cartMin.required +
            ' prendas personalizables en el carrito y ahora hay ' + cartMin.eligible +
            '. Añade ' + (cartMin.required - cartMin.eligible) + ' más (pueden ser de productos distintos) o cambia la técnica para poder finalizar el pedido.';
    }

    // Mientras se esté por debajo del mínimo, no se deja pasar al checkout.
    document.addEventListener('click', function (e) {
        if (!isBelowMinimum()) {
            return;
        }
        var link = e.target.closest('.cart-detailed-actions a, .js-cart-detailed-actions a, .checkout a.btn');
        if (!link) {
            return;
        }
        e.preventDefault();
        e.stopPropagation();
        renderMinBanner();
        var banner = document.getElementById('pcc-cart-min-banner');
        if (banner && banner.scrollIntoView) {
            banner.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }, true);

    function formatPrice(value) {
        return Number(value).toFixed(2).replace('.', ',') + ' €';
    }

    /*************************************************
     * SINCRONIZAR LÍNEAS DE "CARGO ÚNICO" (Picaje / Pantalla): pide al
     * servidor que deje en el carrito tantas unidades de cada cargo como
     * personalizaciones marcadas "primera vez" haya. Devuelve una promesa
     * con true si el servidor ha cambiado algo. Nunca rechaza.
     *************************************************/
    function syncFees() {
        var ajaxUrl = getAjaxUrl();
        if (!ajaxUrl) {
            return Promise.resolve(false);
        }
        var sep = ajaxUrl.indexOf('?') === -1 ? '?' : '&';
        return fetch(ajaxUrl + sep + 'action=sync', { credentials: 'same-origin' })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data && typeof data.eligible_qty !== 'undefined') {
                    cartMin.eligible = parseInt(data.eligible_qty, 10) || 0;
                    cartMin.required = parseInt(data.min_required, 10) || 0;
                    renderMinBanner();
                }
                return !!(data && data.changed);
            })
            .catch(function () { return false; });
    }

    // Al cargar el carrito y tras cada refresco AJAX del propio tema
    // (spinner de cantidad, papelera...) comprobamos que los cargos
    // cuadran; si el servidor ha tenido que corregir algo, recargamos una
    // sola vez para ver los importes buenos.
    function syncAndReloadIfChanged() {
        syncFees().then(function (changed) {
            if (changed) {
                window.location.reload();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        renderMinBanner();
        syncAndReloadIfChanged();
    });
    if (window.prestashop && typeof window.prestashop.on === 'function') {
        window.prestashop.on('updatedCart', syncAndReloadIfChanged);
    }

    /*************************************************
     * MODAL -- se crea una sola vez y se reutiliza en cada apertura.
     *************************************************/
    var modalState = {
        overlay: null,
        selectedId: null,
        context: null // { idProduct, idProductAttribute, productName, qty, updateUrlBase, deleteUrl }
    };

    function buildModal() {
        if (modalState.overlay) {
            return modalState.overlay;
        }

        var overlay = document.createElement('div');
        overlay.className = 'pc-modal-overlay';
        overlay.style.display = 'none';

        var optionsHtml = getOptions().map(function (opt) {
            return (
                '<div class="pc-cart-option" data-id="' + escapeHtml(opt.id) + '" data-min="' + escapeHtml(opt.min) + '" data-name="' + escapeHtml(opt.name) + '" data-price="' + escapeHtml(opt.price) + '">' +
                    '<div>' +
                        '<span class="pc-cart-option-name">' + escapeHtml(opt.name) + '</span>' +
                        (opt.min > 1 ? '<span class="pc-cart-option-min">Mínimo ' + escapeHtml(opt.min) + ' prendas personalizables en el carrito (se suman todos los productos)</span>' : '') +
                    '</div>' +
                    '<span class="pc-cart-option-price">+' + formatPrice(opt.price) + '/unid.</span>' +
                '</div>'
            );
        }).join('');

        overlay.innerHTML =
            '<div class="pc-modal" role="dialog" aria-modal="true">' +
                '<button type="button" class="pc-modal-close" id="pcc-modal-close" aria-label="Cerrar">&times;</button>' +
                '<p class="pc-cart-modal-title">Añadir personalización</p>' +
                '<p class="pc-cart-modal-subtitle" id="pcc-modal-product-name"></p>' +
                '<div id="pcc-modal-error" class="pc-cart-modal-error" style="display:none;"></div>' +
                '<div id="pcc-modal-min-warning" class="pc-cart-min-warning" style="display:none;"></div>' +
                '<div class="pc-cart-options-list">' + optionsHtml + '</div>' +
                '<div class="pc-cart-firsttime" id="pcc-firsttime-wrap" style="display:none;">' +
                    '<p class="pc-cart-firsttime-q">¿Es la primera vez que haces este trabajo con este logotipo?</p>' +
                    '<label><input type="radio" name="pcc-first-time" value="1"> <span id="pcc-firsttime-yes"></span></label>' +
                    '<label><input type="radio" name="pcc-first-time" value="0"> <span>No, ya lo hemos hecho antes (no se añade ningún cargo)</span></label>' +
                '</div>' +
                '<div class="pc-cart-upload" id="pcc-file-wrap" style="display:none;">' +
                    '<label class="pc-cart-upload-title" for="pcc-file-input">' +
                        '<span class="pc-cart-upload-icon" aria-hidden="true">&#8679;</span> Sube tu logotipo <span class="pc-cart-upload-req">(obligatorio)</span>' +
                    '</label>' +
                    '<p class="pc-cart-upload-hint">Necesitamos tu logotipo para realizar el trabajo. Formatos admitidos: PNG, JPG, GIF, WEBP, PDF, AI, EPS (máx. 10 MB).</p>' +
                    '<input type="file" id="pcc-file-input" class="pc-cart-upload-input">' +
                '</div>' +
                '<div class="pc-modal-actions">' +
                    '<button type="button" class="pc-modal-btn-secondary" id="pcc-modal-cancel">Cancelar</button>' +
                    '<button type="button" class="pc-modal-btn-primary" id="pcc-modal-confirm">Añadir al pedido</button>' +
                '</div>' +
            '</div>';

        document.body.appendChild(overlay);
        modalState.overlay = overlay;

        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) {
                closeModal();
            }
        });

        overlay.querySelector('#pcc-modal-close').addEventListener('click', closeModal);
        overlay.querySelector('#pcc-modal-cancel').addEventListener('click', closeModal);

        overlay.querySelectorAll('.pc-cart-option').forEach(function (card) {
            card.addEventListener('click', function () {
                overlay.querySelectorAll('.pc-cart-option').forEach(function (c) {
                    c.classList.remove('active');
                });
                card.classList.add('active');
                modalState.selectedId = card.dataset.id;
                updateMinWarning();
                updateFirstTimeBox();
            });
        });

        overlay.querySelector('#pcc-modal-confirm').addEventListener('click', onConfirm);

        overlay.querySelectorAll('input[name="pcc-first-time"]').forEach(function (r) {
            r.addEventListener('change', updateFirstTimeBox);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && overlay.style.display !== 'none') {
                closeModal();
            }
        });

        return overlay;
    }

    function selectedOption() {
        return getOptions().filter(function (o) {
            return String(o.id) === String(modalState.selectedId);
        })[0] || null;
    }

    // Respuesta a "¿primera vez?": '1', '0' o null (sin contestar).
    function getFirstTimeAnswer() {
        var checked = modalState.overlay.querySelector('input[name="pcc-first-time"]:checked');
        return checked ? checked.value : null;
    }

    function setFirstTimeAnswer(value) {
        modalState.overlay.querySelectorAll('input[name="pcc-first-time"]').forEach(function (r) {
            r.checked = (value !== null && r.value === value);
        });
    }

    // Bordado / Serigrafía: se pregunta SIEMPRE si es la primera vez. Si
    // contesta "Sí" se añade el cargo (Picaje / Pantalla, 35 € + IVA) y el
    // logotipo es OBLIGATORIO; si contesta "No" no se añade nada ni se pide
    // archivo. Vinilo: el logotipo es obligatorio siempre. Sin técnica
    // elegida (o sin contestar la pregunta) el selector de archivo no se ve.
    function needsLogo() {
        var opt = selectedOption();
        if (!opt) {
            return false;
        }
        return opt.fee ? getFirstTimeAnswer() === '1' : true;
    }

    function updateFirstTimeBox() {
        var overlay = modalState.overlay;
        var wrap = overlay.querySelector('#pcc-firsttime-wrap');
        var fileWrap = overlay.querySelector('#pcc-file-wrap');
        var opt = selectedOption();

        if (opt && opt.fee) {
            overlay.querySelector('#pcc-firsttime-yes').textContent =
                'Sí, es la primera vez: se añade ' + opt.fee.name + ' (' + formatPrice(opt.fee.price) + ' + IVA, cargo único)';
            wrap.style.display = 'block';
        } else {
            wrap.style.display = 'none';
            setFirstTimeAnswer(null);
        }

        fileWrap.style.display = needsLogo() ? 'block' : 'none';
        if (!needsLogo()) {
            overlay.querySelector('#pcc-file-input').value = '';
        }
        fileWrap.classList.remove('pc-cart-upload-error');
    }

    function updateMinWarning() {
        var overlay = modalState.overlay;
        var box = overlay.querySelector('#pcc-modal-min-warning');
        var opt = selectedOption();
        var total = cartMin.eligible;

        if (opt && opt.min > total) {
            box.textContent = 'Esta técnica requiere un mínimo de ' + opt.min + ' prendas personalizables en el carrito y ahora hay ' + total + '. Añade más unidades (pueden ser de productos distintos) antes de personalizar con esta técnica.';
            box.style.display = 'block';
        } else {
            box.style.display = 'none';
        }
    }

    function showError(message) {
        var box = modalState.overlay.querySelector('#pcc-modal-error');
        box.textContent = message;
        box.style.display = 'block';
    }

    function hideError() {
        modalState.overlay.querySelector('#pcc-modal-error').style.display = 'none';
    }

    function setConfirmLoading(isLoading) {
        var btn = modalState.overlay.querySelector('#pcc-modal-confirm');
        if (isLoading) {
            if (!btn.dataset.originalText) {
                btn.dataset.originalText = btn.textContent;
            }
            btn.textContent = 'Añadiendo...';
            btn.disabled = true;
        } else {
            if (btn.dataset.originalText) {
                btn.textContent = btn.dataset.originalText;
            }
            btn.disabled = false;
        }
    }

    function openModal(context) {
        var overlay = buildModal();

        modalState.context = context;
        modalState.selectedId = context.preselectedOptionId ? String(context.preselectedOptionId) : null;

        overlay.querySelectorAll('.pc-cart-option').forEach(function (c) {
            c.classList.toggle('active', !!modalState.selectedId && c.dataset.id === modalState.selectedId);
        });
        overlay.querySelector('#pcc-modal-product-name').textContent = context.productName || '';
        overlay.querySelector('#pcc-modal-min-warning').style.display = 'none';
        hideError();
        overlay.querySelector('#pcc-file-input').value = '';
        setConfirmLoading(false);

        // En modo "editar" cambiamos el texto del botón de confirmar para
        // que quede claro que se está sustituyendo la personalización
        // existente, no añadiendo una nueva de cero.
        var confirmBtn = overlay.querySelector('#pcc-modal-confirm');
        var label = context.mode === 'edit' ? 'Actualizar personalización' : 'Añadir al pedido';
        confirmBtn.textContent = label;
        confirmBtn.dataset.originalText = label;

        setFirstTimeAnswer(null);
        if (modalState.selectedId) {
            updateMinWarning();
            // Al editar, se recuerda lo que se contestó la vez anterior.
            if (context.mode === 'edit' && selectedOption() && selectedOption().fee) {
                setFirstTimeAnswer(context.preselectedFirstTime ? '1' : '0');
            }
        }
        updateFirstTimeBox();

        overlay.style.display = 'flex';
    }

    function closeModal() {
        if (modalState.overlay) {
            modalState.overlay.style.display = 'none';
        }
    }

    /*************************************************
     * CONFIRMAR: crear personalización -> mover cantidad -> recargar.
     *************************************************/
    function onConfirm() {
        hideError();

        var opt = selectedOption();
        if (!opt) {
            showError('Elige una técnica de personalización.');
            return;
        }

        var ctx = modalState.context;
        if (opt.min > cartMin.eligible) {
            showError('Esta técnica requiere un mínimo de ' + opt.min + ' prendas personalizables en el carrito (ahora hay ' + cartMin.eligible + '). Puedes sumar unidades de distintos productos.');
            return;
        }

        if (opt.fee && getFirstTimeAnswer() === null) {
            showError('Indica si es la primera vez que haces este trabajo con este logotipo.');
            return;
        }

        var logoInput = modalState.overlay.querySelector('#pcc-file-input');
        if (needsLogo() && !(logoInput.files && logoInput.files.length)) {
            modalState.overlay.querySelector('#pcc-file-wrap').classList.add('pc-cart-upload-error');
            showError('Sube el logotipo: es obligatorio para esta personalización.');
            return;
        }

        if (needsLogo()) {
            var f = logoInput.files[0];
            var ext = (f.name.split('.').pop() || '').toLowerCase();
            if (['png', 'jpg', 'jpeg', 'gif', 'webp', 'pdf', 'ai', 'eps'].indexOf(ext) === -1) {
                modalState.overlay.querySelector('#pcc-file-wrap').classList.add('pc-cart-upload-error');
                showError('Formato de logotipo no admitido. Sube un archivo PNG, JPG, GIF, WEBP, PDF, AI o EPS.');
                return;
            }
            if (f.size > 10 * 1024 * 1024) {
                modalState.overlay.querySelector('#pcc-file-wrap').classList.add('pc-cart-upload-error');
                showError('El archivo pesa más de 10 MB. Sube uno más ligero.');
                return;
            }
        }

        var ajaxUrl = getAjaxUrl();
        if (!ajaxUrl) {
            showError('No se ha podido determinar la URL del personalizador. Recarga la página e inténtalo de nuevo.');
            return;
        }

        setConfirmLoading(true);

        var fileInput = modalState.overlay.querySelector('#pcc-file-input');
        var fd = new FormData();
        fd.append('id_product', ctx.idProduct);
        fd.append('id_product_attribute', ctx.idProductAttribute);
        fd.append('custom_option_selected', opt.id);
        var firstTime = getFirstTimeAnswer();
        if (firstTime === '1') {
            fd.append('first_time', '1');
        }
        if (fileInput.files && fileInput.files.length && needsLogo()) {
            fd.append('custom_file', fileInput.files[0]);
        }

        fetch(ajaxUrl, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin'
        })
            .then(function (res) {
                return res.text();
            })
            .then(function (text) {
                var data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    throw new Error('Respuesta inválida del servidor al crear la personalización.');
                }
                if (!data.success || !data.id_customization) {
                    throw new Error(data.message || 'No se ha podido crear la personalización.');
                }
                return data.id_customization;
            })
            .then(function (idCustomization) {
                var upUrl = ctx.updateUrlBase + '&id_customization=' + encodeURIComponent(idCustomization) + '&qty=' + encodeURIComponent(ctx.qty) + '&op=up&ajax=1';
                return fetch(upUrl, { credentials: 'same-origin' }).then(function () {
                    return ctx.deleteUrl
                        ? fetch(ctx.deleteUrl, { credentials: 'same-origin' })
                        : Promise.resolve();
                });
            })
            .then(function () {
                return syncFees();
            })
            .then(function () {
                window.location.reload();
            })
            .catch(function (err) {
                setConfirmLoading(false);
                showError(err && err.message ? err.message : 'Ha ocurrido un error. Inténtalo de nuevo.');
            });
    }

    /*************************************************
     * ENGANCHE DE LOS ENLACES "Añadir personalización" / "Editar
     * personalización" DE CADA LÍNEA -- ambos casos usan EXACTAMENTE el
     * mismo flujo de confirmación (crear nueva personalización -> mover
     * cantidad a ella -> borrar esta línea, sea la línea de partida una
     * línea normal o una ya personalizada), así que comparten la misma
     * función de contexto y el mismo onConfirm().
     *************************************************/
    function buildContextFromTrigger(trigger, mode) {
        var li = trigger.closest('li.cart-item');
        if (!li) {
            return null;
        }

        var qtyInput = li.querySelector('input.js-cart-line-product-quantity');
        var deleteLink = li.querySelector('a.remove-from-cart');

        if (!qtyInput || !qtyInput.dataset.updateUrl || !deleteLink) {
            return null;
        }

        var preselectedOptionId = trigger.dataset.currentOptionId;
        if (!preselectedOptionId || preselectedOptionId === '0') {
            preselectedOptionId = null;
        }

        return {
            mode: mode || 'add',
            idProduct: trigger.dataset.idProduct,
            idProductAttribute: trigger.dataset.idProductAttribute || '0',
            productName: trigger.dataset.productName || '',
            qty: parseInt(qtyInput.value, 10) || 1,
            updateUrlBase: qtyInput.dataset.updateUrl,
            deleteUrl: deleteLink.getAttribute('href'),
            preselectedOptionId: preselectedOptionId,
            preselectedFirstTime: trigger.dataset.currentFirstTime === '1'
        };
    }

    /*************************************************
     * "QUITAR PERSONALIZACIÓN" -- flujo inverso al de añadir: en vez de
     * crear una personalización nueva, movemos la cantidad a una línea SIN
     * personalizar (quitando id_customization de la propia update-url de
     * esta línea) y borramos la línea personalizada de origen.
     *************************************************/
    function onRemovePersonalization(trigger) {
        var li = trigger.closest('li.cart-item');
        if (!li) {
            return;
        }

        var qtyInput = li.querySelector('input.js-cart-line-product-quantity');
        var deleteLink = li.querySelector('a.remove-from-cart');

        if (!qtyInput || !qtyInput.dataset.updateUrl || !deleteLink) {
            return;
        }

        if (!window.confirm('¿Seguro que quieres quitar la personalización de esta línea? Volverá al producto normal, sin técnica ni logotipo.')) {
            return;
        }

        var qty = parseInt(qtyInput.value, 10) || 1;
        var plainUrl;

        try {
            var url = new URL(qtyInput.dataset.updateUrl, window.location.origin);
            url.searchParams.delete('id_customization');
            url.searchParams.set('qty', qty);
            url.searchParams.set('op', 'up');
            url.searchParams.set('ajax', '1');
            plainUrl = url.toString();
        } catch (e) {
            plainUrl = qtyInput.dataset.updateUrl + '&qty=' + encodeURIComponent(qty) + '&op=up&ajax=1';
        }

        var deleteUrl = deleteLink.getAttribute('href');

        trigger.classList.add('pc-cart-link-disabled');

        fetch(plainUrl, { credentials: 'same-origin' })
            .then(function () {
                return fetch(deleteUrl, { credentials: 'same-origin' });
            })
            .then(function () {
                return syncFees();
            })
            .then(function () {
                window.location.reload();
            })
            .catch(function () {
                trigger.classList.remove('pc-cart-link-disabled');
                window.alert('No se ha podido quitar la personalización. Inténtalo de nuevo.');
            });
    }

    document.addEventListener('click', function (e) {
        var addTrigger = e.target.closest('.js-pc-cart-add-personalization');
        if (addTrigger) {
            e.preventDefault();
            var addContext = buildContextFromTrigger(addTrigger, 'add');
            if (addContext) {
                openModal(addContext);
            }
            return;
        }

        var editTrigger = e.target.closest('.js-pc-cart-edit-personalization');
        if (editTrigger) {
            e.preventDefault();
            var editContext = buildContextFromTrigger(editTrigger, 'edit');
            if (editContext) {
                openModal(editContext);
            }
            return;
        }

        var removeTrigger = e.target.closest('.js-pc-cart-remove-personalization');
        if (removeTrigger) {
            e.preventDefault();
            onRemovePersonalization(removeTrigger);
        }
    });
})();
