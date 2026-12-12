<link rel="stylesheet" href="{$urls.base_url}modules/productcustomizer/views/css/productcustomizer.css" type="text/css" media="all">

<div id="product-customizer-wrapper" class="pc-container" data-ajax-url="{$customizer_ajax_url|escape:'html':'UTF-8'}">
    <div class="pc-header">
        <div class="pc-icon-badge">
            <svg viewBox="0 0 24 24" width="28" height="28" stroke="currentColor" stroke-width="1.8" fill="none">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                <path d="M8 11l3 3 5-5"/>
            </svg>
        </div>
        <div class="pc-header-text">
            <h3>Personaliza tu pedido con tu logotipo</h3>
            <p>Elige serigrafía, bordado - Desde 1,50€ / unidad</p>
        </div>
        <a href="javascript:void(0)" class="pc-info-btn">+ info</a>
    </div>

    <div id="pc-error-message" class="pc-alert-danger" style="display: none;">
        El número de artículos con personalización debe ser superior o igual a <span id="pc-min-qty-val">10</span> unidades.
    </div>

    <div class="pc-grid">
        {foreach from=$custom_options key=id item=option}
            <div class="pc-card" data-id="{$option.id}" data-min="{$option.min}" data-name="{$option.name}" data-price="{$option.price}">
                <div class="pc-card-title">{$option.name}</div>
                <div class="pc-card-price">{$option.price|number_format:2:',':'.'}€ <small>+IVA</small></div>
                {if $option.min > 1}
                    <div class="pc-card-min">Pedido mínimo {$option.min} unidades</div>
                {/if}
            </div>
        {/foreach}
    </div>

    <input type="hidden" name="custom_option_selected" id="custom_option_selected" value="">

    <div id="pc-upload-container" class="pc-upload-box" style="display: none;">
        <div class="pc-upload-inner">
            <input type="file" name="custom_file" id="custom_file" accept=".jpg,.jpeg,.png,.pdf" class="pc-file-input">
            <div class="pc-upload-placeholder">
                <span class="pc-file-text" id="pc-file-label">Selecciona tu archivo (Imagen o PDF)</span>
                <span class="pc-file-btn">Seleccionar archivo</span>
            </div>
        </div>
    </div>
</div>


<script>
window.productCommentMandatoryMessage = window.productCommentMandatoryMessage || 'Mensaje obligatorio';
var productCommentMandatoryMessage = window.productCommentMandatoryMessage;
</script>

{literal}
<script>
(function () {

    console.log("🟦 SCRIPT INICIADO (Elementor + CE + ProductCustomizer)");

    const wrapper = document.getElementById('product-customizer-wrapper');
    if (!wrapper) {
        console.log("🟥 No existe #product-customizer-wrapper, abortando script");
        return;
    }

    let basePrices = null;

    /*************************************************
     * HELPERS DE FORMULARIO NATIVO
     *************************************************/
    function getMainForm() {
        return document.getElementById('add-to-cart-or-refresh');
    }

    // El textarea nativo de personalización de PrestaShop/CE.
    // Solo hay uno por producto, así que basta con este selector.
    function getCustomizationTextarea() {
        return document.querySelector('.ce-product-customization textarea');
    }

    function getQty() {
        const form = getMainForm();
        const psQty = form ? form.querySelector('input[name="qty"]') : null;
        return psQty ? (parseInt(psQty.value, 10) || 1) : 1;
    }

    function setQty(value) {
        const form = getMainForm();
        const psQty = form ? form.querySelector('input[name="qty"]') : null;
        const elQty = document.querySelector('.elementor-field[name="qty"]');
        if (psQty) psQty.value = value;
        if (elQty) elQty.value = value;
    }

    /*************************************************
     * TÉCNICA ACTIVA — se lee de los data-* de la tarjeta,
     * así siempre coincide con getCustomOptionsList() del PHP.
     *************************************************/
    function detectTechnique() {
        const card = wrapper.querySelector('.pc-card.active');
        if (!card) return null;

        return {
            id: card.dataset.id,
            name: card.dataset.name,
            price: parseFloat(card.dataset.price) || 0,
            minQty: parseInt(card.dataset.min, 10) || 1
        };
    }

    /*************************************************
     * PRECIO MOSTRADO EN LA FICHA (AZ theme)
     * Guardamos SOLO los números base (nunca los nodos DOM,
     * que el tema puede reemplazar tras guardar/refrescar).
     * Un MutationObserver reaplica el extra si algo externo
     * (p.ej. el "Guardar" nativo) vuelve a pintar el precio base.
     *************************************************/
    let priceObserver = null;

    function getAzBasePrices() {
        if (basePrices) return basePrices;

        const inclEl = document.querySelector('[data-az-price-incl]');
        const exclEl = document.querySelector('[data-az-price-excl]');
        if (!inclEl || !exclEl) return null;

        const parsePrice = el => parseFloat(el.innerText.replace(/[^\d.,]/g, '').replace(',', '.')) || 0;

        basePrices = { incl: parsePrice(inclEl), excl: parsePrice(exclEl) };
        console.log("💶 Precio base cacheado:", basePrices);
        return basePrices;
    }

    function applyTechniquePriceOnAz() {
        const base = getAzBasePrices();
        if (!base) return;

        const inclEl = document.querySelector('[data-az-price-incl]');
        const exclEl = document.querySelector('[data-az-price-excl]');
        if (!inclEl || !exclEl) return;

        // Desconectamos el observer mientras escribimos nosotros,
        // para no disparar nuestro propio cambio en bucle.
        if (priceObserver) priceObserver.disconnect();

        const technique = detectTechnique();

        if (!technique) {
            inclEl.innerText = base.incl.toFixed(2).replace('.', ',') + ' €';
            exclEl.innerText = base.excl.toFixed(2).replace('.', ',') + ' €';
        } else {
            const qty = getQty();
            // "Pantalla" y "Picaje" son coste fijo único; el resto se cobra por unidad.
            const isFixed = /pantalla|picaje/i.test(technique.name);
            const extra = isFixed ? technique.price : technique.price * qty;

            inclEl.innerText = (base.incl + extra).toFixed(2).replace('.', ',') + ' €';
            exclEl.innerText = (base.excl + extra).toFixed(2).replace('.', ',') + ' €';

            console.log("🟩 Precio actualizado. Extra aplicado:", extra);
        }

        startPriceObserver();
    }

    function startPriceObserver() {
        const container = document.body;
        if (!priceObserver) {
            priceObserver = new MutationObserver(function () {
                console.log("👀 Cambio externo detectado en el precio, reaplicando…");
                applyTechniquePriceOnAz();
            });
        }
        priceObserver.observe(container, { childList: true, subtree: true, characterData: true });
    }

    /*************************************************
     * VALIDAR MÍNIMO (usa la caja de error del propio módulo)
     *************************************************/
    function showMinError(minQty) {
        const box = document.getElementById('pc-error-message');
        const span = document.getElementById('pc-min-qty-val');
        if (span) span.textContent = minQty;
        if (box) box.style.display = 'block';
    }

    function hideMinError() {
        const box = document.getElementById('pc-error-message');
        if (box) box.style.display = 'none';
    }

    function validateMinQuantity() {
        const technique = detectTechnique();
        if (!technique) {
            hideMinError();
            return true;
        }

        const qty = getQty();
        if (qty < technique.minQty) {
            console.log("🟥 Mínimo no cumplido:", technique.minQty);
            showMinError(technique.minQty);
            setQty(technique.minQty);
            applyTechniquePriceOnAz();
            return false;
        }

        hideMinError();
        return true;
    }

    /*************************************************
     * RELLENAR EL TEXTAREA NATIVO DE PERSONALIZACIÓN
     * Al pulsar una burbuja, se mete el texto de la técnica
     * en el textarea de PrestaShop. Como ese textarea está
     * asociado al formulario principal (aunque esté fuera de
     * él en el DOM, vía form="add-to-cart-or-refresh"), el
     * navegador lo incluye automáticamente al enviar el
     * formulario — no hace falta guardarlo aparte.
     *************************************************/
    function fillCustomizationTextarea(technique) {
        const textarea = getCustomizationTextarea();
        if (!textarea) {
            console.log("🟥 No se encontró .ce-product-customization textarea");
            return;
        }

        const text = technique
            ? `${technique.name} (+${technique.price.toFixed(2).replace('.', ',')}€/unidad)`
            : '';

        textarea.value = text;
        // Disparamos los eventos por si algún otro script (validaciones,
        // contador de caracteres, etc.) necesita enterarse del cambio.
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
        textarea.dispatchEvent(new Event('change', { bubbles: true }));

        console.log("📝 Textarea de personalización actualizado:", text);
    }

    /*************************************************
     * AÑADIR AL CARRITO (formulario nativo de PS)
     * El textarea de personalización y el resto de
     * campos asociados vía form="" se incluyen solos
     * en el FormData del formulario principal.
     *************************************************/
    function addToCartNative() {
        const mainForm = getMainForm();
        if (!mainForm) {
            console.log("🟥 No se encontró #add-to-cart-or-refresh");
            return;
        }

        const fd = new FormData(mainForm);
        fd.set('qty', getQty());
        fd.append('add', '1');
        fd.append('action', 'add-to-cart');

        for (const [key, val] of fd.entries()) {
            console.log("📤 FormData →", key, ":", val);
        }

        fetch(mainForm.action, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            console.log("🟩 Respuesta carrito:", data);
            prestashop.emit('updateCart', {
                reason: {
                    idProduct: mainForm.querySelector('[name="id_product"]').value,
                    idProductAttribute: mainForm.querySelector('[name="id_product_attribute"]')
                        ? mainForm.querySelector('[name="id_product_attribute"]').value
                        : 0,
                    linkAction: 'add-to-cart'
                },
                resp: data
            });
        })
        .catch(err => console.log("🟥 Error al añadir al carrito:", err));
    }

    /*************************************************
     * INICIALIZACIÓN
     *************************************************/
    function init() {
        console.log("🚀 INIT");

        // Selección de técnica (tarjetas)
        wrapper.addEventListener('click', function (e) {
            const card = e.target.closest('.pc-card');
            if (!card) return;

            console.log("🟦 Seleccionando técnica:", card.dataset.name);

            wrapper.querySelectorAll('.pc-card').forEach(c => c.classList.remove('active'));
            card.classList.add('active');

            const hiddenInput = document.getElementById('custom_option_selected');
            if (hiddenInput) hiddenInput.value = card.dataset.id;

            fillCustomizationTextarea(detectTechnique());
            applyTechniquePriceOnAz();
            validateMinQuantity(); // corrige la cantidad ya al seleccionar la técnica
        });

        // Qty Elementor -> PS + recalcular precio
        const elQty = document.querySelector('.elementor-field[name="qty"]');
        if (elQty) {
            elQty.addEventListener('input', function () {
                setQty(parseInt(this.value, 10) || 1);
                applyTechniquePriceOnAz();
                validateMinQuantity(); // corrige/avisa en cuanto el usuario cambia la cantidad a mano
            });
        } else {
            console.log("🟥 No se encontró el input de cantidad de Elementor");
        }

        // Botón "Guardar personalización" nativo (name="submitCustomizedData").
        // No lo tocamos ni lo sustituimos -- solo lo "vigilamos" en fase de
        // captura para bloquearlo si la cantidad no llega al mínimo. Si la
        // cantidad es correcta, no hacemos nada y dejamos que su
        // comportamiento habitual (guardar + añadir al carrito) siga igual.
        document.addEventListener('click', function (e) {
            const saveBtn = e.target.closest('button[name="submitCustomizedData"]');
            if (!saveBtn) return;

            console.log("💾 Click en Guardar personalización");

            if (!validateMinQuantity()) {
                console.log("🟥 Bloqueado: cantidad insuficiente para la técnica seleccionada");
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
            }
        }, true); // captura: se ejecuta antes que cualquier otro listener del botón

        // Botón "Añadir al carrito" del CE (#ce-action=addToCart).
        // Se CLONA para eliminar cualquier listener nativo de CE ya
        // asociado a ese enlace (esa era la causa del refresco de página),
        // y se sustituye por uno limpio con nuestra propia lógica.
        const originalBtn = document.querySelector('a[href="#ce-action=addToCart"]');
        if (originalBtn) {
            const cleanBtn = originalBtn.cloneNode(true);
            originalBtn.parentNode.replaceChild(cleanBtn, originalBtn);

            cleanBtn.addEventListener('click', async function (e) {
                e.preventDefault();

                console.log("🛒 Click añadir al carrito");

                if (!validateMinQuantity()) return;

                addToCartNative();
            });
        } else {
            console.log("🟥 No se encontró el botón #ce-action=addToCart");
        }
    }

    document.readyState === 'loading'
        ? document.addEventListener('DOMContentLoaded', init)
        : init();

})();
</script>
{/literal}
