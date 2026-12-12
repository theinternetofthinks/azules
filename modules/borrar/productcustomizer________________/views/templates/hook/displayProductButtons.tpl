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

    // Este bloque (hook displayProductButtons) puede llegar a pintarse más
    // de una vez en la misma página -- por ejemplo si el hook nativo Y el
    // shortcode de Elementor lo renderizan los dos, o si algo refresca por
    // AJAX una zona que reinyecta este mismo <script>. Cuando eso pasa,
    // este IIFE se ejecuta varias veces, y CADA ejecución montaba su propio
    // setInterval y su propia caché de "precio base" -- dos (o más)
    // instancias totalmente independientes escribiendo sobre el MISMO
    // precio en pantalla, cada una "corrigiendo" lo que la otra acababa de
    // escribir. Eso era el bucle infinito de "Precio actualizado" / "Precio
    // externo distinto del esperado" alternando sin parar en consola.
    //
    // La solución: todo el estado que tiene que ser único en la página
    // (el intervalo de polling y el precio base cacheado) vive en
    // window.__pcState en vez de en variables locales del IIFE. Así, sea
    // cual sea el número de veces que este script se ejecute, solo hay
    // NUNCA un intervalo vivo y una única caché de precio base.
    window.__pcState = window.__pcState || {};
    const pcState = window.__pcState;

    console.log("🟦 SCRIPT INICIADO (Elementor + CE + ProductCustomizer)");

    // Re-consultamos el wrapper en vivo en vez de guardarlo en una const
    // capturada una sola vez: si este bloque se vuelve a renderizar más
    // adelante con un nodo DOM nuevo, esto sigue encontrando el correcto
    // en lugar de quedarse apuntando a uno viejo y desconectado del DOM.
    function getWrapper() {
        return document.getElementById('product-customizer-wrapper');
    }

    if (!getWrapper()) {
        console.log("🟥 No existe #product-customizer-wrapper, abortando script");
        return;
    }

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
        const elQty = document.querySelector('.elementor-field[name="qty"]');
        // El campo que el usuario ve y edita es el spinner de Elementor.
        // Suele estar FUERA del <form> en el DOM y solo vinculado a él
        // vía el atributo form="add-to-cart-or-refresh", así que
        // form.querySelector() (que solo mira descendientes) nunca lo
        // encuentra y esta función devolvía siempre 1 sin importar lo
        // que el usuario hubiera escrito. Por eso el precio se calculaba
        // mal y, peor, validateMinQuantity() creía que la cantidad
        // siempre era 1 y la forzaba al mínimo de la técnica justo antes
        // de guardar, pisando la cantidad real que el usuario quería.
        const source = elQty || psQty;
        return source ? (parseInt(source.value, 10) || 1) : 1;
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
        const wrapper = getWrapper();
        const card = wrapper ? wrapper.querySelector('.pc-card.active') : null;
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
     * En vez de un MutationObserver (que observaba TODO el
     * <body> y entraba en bucle: cualquier mutación de la
     * página, incluida la nuestra, volvía a disparar el
     * callback), usamos un polling ligero: cada cierto tiempo
     * comparamos el precio pintado con el que "debería" haber
     * y solo reaplicamos si de verdad difieren.
     * (Estado compartido en pcState -- ver comentario al principio
     * del archivo sobre por qué no puede ser una variable local.)
     *************************************************/
    const PRICE_POLL_MS = 400;

    function getAzBasePrices() {
        if (pcState.basePrices) return pcState.basePrices;

        const inclEl = document.querySelector('[data-az-price-incl]');
        const exclEl = document.querySelector('[data-az-price-excl]');
        if (!inclEl || !exclEl) return null;

        const parsePrice = el => parseFloat(el.innerText.replace(/[^\d.,]/g, '').replace(',', '.')) || 0;

        pcState.basePrices = { incl: parsePrice(inclEl), excl: parsePrice(exclEl) };
        console.log("💶 Precio base cacheado:", pcState.basePrices);
        return pcState.basePrices;
    }

    function applyTechniquePriceOnAz() {
        const base = getAzBasePrices();
        if (!base) return;

        const inclEl = document.querySelector('[data-az-price-incl]');
        const exclEl = document.querySelector('[data-az-price-excl]');
        if (!inclEl || !exclEl) return;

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
    }

    // Calcula cuál DEBERÍA ser el precio ahora mismo (base + extra de la
    // técnica activa, si hay alguna) y lo compara con lo que hay pintado.
    // Solo reaplicamos si no coinciden -- así el propio polling nunca se
    // dispara a sí mismo, que era justo lo que provocaba el bucle infinito
    // con el MutationObserver.
    function pricesNeedReapply() {
        const base = getAzBasePrices();
        if (!base) return false;

        const inclEl = document.querySelector('[data-az-price-incl]');
        const exclEl = document.querySelector('[data-az-price-excl]');
        if (!inclEl || !exclEl) return false;

        const technique = detectTechnique();
        let extra = 0;
        if (technique) {
            const isFixed = /pantalla|picaje/i.test(technique.name);
            extra = isFixed ? technique.price : technique.price * getQty();
        }

        const expectedIncl = (base.incl + extra).toFixed(2).replace('.', ',') + ' €';
        const expectedExcl = (base.excl + extra).toFixed(2).replace('.', ',') + ' €';

        return inclEl.innerText !== expectedIncl || exclEl.innerText !== expectedExcl;
    }

    function startPricePolling() {
        // Si ya había un intervalo vivo (de esta misma ejecución o de una
        // anterior del script), lo paramos antes de crear uno nuevo -- así
        // nunca hay dos intervalos corriendo a la vez.
        if (pcState.priceCheckInterval) {
            clearInterval(pcState.priceCheckInterval);
        }
        pcState.priceCheckInterval = setInterval(function () {
            if (pricesNeedReapply()) {
                console.log("👀 Precio externo distinto del esperado, reaplicando…");
                applyTechniquePriceOnAz();
            }
        }, PRICE_POLL_MS);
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
            persistCurrentSelection();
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
     * AÑADIR AL CARRITO (acción real)
     * El botón nativo "Guardar" (submitCustomizedData) es, por debajo,
     * el único mecanismo que de verdad guarda la personalización Y
     * añade el producto al carrito -- en una sola petición al servidor.
     * Pero a nivel de UX queremos que eso solo ocurra cuando el usuario
     * pulsa "Añadir al carrito" (con la cantidad ya elegida), NO cuando
     * pulsa "Guardar Personalización" (que ahora es solo una
     * confirmación en pantalla, ver el handler de submitCustomizedData
     * más abajo, que SIEMPRE cancela su envío nativo).
     *
     * Así que esta función no simula un clic sobre el botón visible
     * (eso volvería a caer en el handler que lo cancela) -- envía el
     * <form> ella misma, directamente, a través del mismo mecanismo
     * "sin recargar la página" (ver submitFormIntoHiddenFrame más
     * abajo), y muestra el modal completo de "producto añadido".
     *************************************************/
    function performAddToCart() {
        const saveBtn = document.querySelector('button[name="submitCustomizedData"]');
        const form = saveBtn ? (saveBtn.closest('form') || getMainForm()) : getMainForm();

        if (!saveBtn || !form) {
            console.log("🟥 No se encontró el botón/form nativo 'Guardar' (submitCustomizedData) -- no se puede añadir al carrito");
            return false;
        }

        console.log("🛒 Añadiendo al carrito con qty =", getQty());
        submitFormIntoHiddenFrame(form, saveBtn);
        showAddedToCartModal();
        return true;
    }

    /*************************************************
     * EVITAR LA RECARGA COMPLETA DE PÁGINA AL GUARDAR
     * El botón nativo "Guardar Personalización" vive dentro de un
     * <form> normal (method="post") que el tema NUNCA intercepta con
     * AJAX -- al pulsarlo, el navegador hace un envío de formulario de
     * toda la vida: recarga la página entera con la respuesta del
     * servidor. Eso es lo que llevábamos varias rondas persiguiendo:
     * por eso se perdía la cantidad/precio en pantalla, y por eso el
     * modal de "producto añadido" (que se pinta al instante, antes de
     * que llegue la respuesta) desaparece a la vez que la página, un
     * segundo después.
     *
     * El guardado en sí SÍ funciona bien server-side (confirmado: cada
     * envío añade correctamente el producto personalizado al carrito).
     * El problema es solo que ese envío se hace navegando la pestaña
     * entera. La solución de toda la vida para esto -- sin tocar nada
     * del lado servidor ni depender de que el tema exponga algún
     * mecanismo AJAX propio -- es apuntar el <form> a un <iframe>
     * oculto en vez de a la ventana visible: el envío ocurre exactamente
     * igual (mismos campos, mismo método), pero la respuesta se carga
     * dentro del iframe invisible y la página que el usuario ve no se
     * mueve ni se recarga.
     *************************************************/
    function getHiddenSubmitFrame() {
        let frame = document.getElementById('pc-hidden-save-frame');
        if (!frame) {
            frame = document.createElement('iframe');
            frame.id = 'pc-hidden-save-frame';
            frame.name = 'pc-hidden-save-frame';
            frame.style.display = 'none';
            document.body.appendChild(frame);
        }
        return frame;
    }

    // Tras el envío, el contador del carrito de la cabecera se queda
    // desactualizado (esa parte de la página no se ha tocado, ya que no
    // ha habido recarga real). Lo actualizamos leyéndolo de la propia
    // respuesta que ha cargado en el iframe oculto -- es la misma página,
    // así que trae el contador ya actualizado por el servidor.
    function syncCartCountFromFrame(frame) {
        try {
            const frameDoc = frame.contentDocument || frame.contentWindow.document;
            const freshCount = frameDoc.querySelector('.cart-products-count');
            if (!freshCount) return;
            document.querySelectorAll('.cart-products-count').forEach(el => {
                el.textContent = freshCount.textContent;
            });
        } catch (e) {
            // Si por lo que sea no se puede leer (política de mismo origen,
            // etc.), no pasa nada -- el contador se actualizará solo la
            // próxima vez que se cargue una página normal.
        }
    }

    function submitFormIntoHiddenFrame(form, submitterBtn) {
        const frame = getHiddenSubmitFrame();
        const originalTarget = form.getAttribute('target');
        form.target = frame.name;

        frame.addEventListener('load', function onLoad() {
            frame.removeEventListener('load', onLoad);
            syncCartCountFromFrame(frame);
        });

        if (typeof form.requestSubmit === 'function') {
            // requestSubmit(submitterBtn) es importante: incluye el
            // name=value del botón pulsado en el envío (con form.submit()
            // a secas NO se incluiría, y PrestaShop necesita ese
            // submitCustomizedData=1 para saber que hay que guardar la
            // personalización).
            form.requestSubmit(submitterBtn);
        } else {
            // Navegadores muy antiguos sin requestSubmit(): replicamos el
            // name=value del botón a mano con un input oculto temporal.
            const hiddenField = document.createElement('input');
            hiddenField.type = 'hidden';
            hiddenField.name = submitterBtn.name;
            hiddenField.value = submitterBtn.value || '1';
            form.appendChild(hiddenField);
            form.submit();
            setTimeout(() => hiddenField.remove(), 0);
        }

        // Restauramos el target original para no dejar el formulario
        // apuntando permanentemente al iframe oculto.
        setTimeout(() => {
            if (originalTarget === null) {
                form.removeAttribute('target');
            } else {
                form.target = originalTarget;
            }
        }, 0);
    }

    /*************************************************
     * MODAL PROPIO DE "PRODUCTO AÑADIDO AL CARRITO"
     * Sustituye al modal nativo del tema, que se cerraba solo por culpa
     * de la recarga de página descrita arriba. Este se queda abierto
     * hasta que el usuario elige "Seguir comprando" (lo cierra) o
     * "Finalizar compra" (le lleva directamente al carrito), igual que
     * en el resto de productos de la tienda.
     *************************************************/
    function closeAddedToCartModal() {
        const overlay = document.getElementById('pc-modal-overlay');
        if (overlay) overlay.remove();
    }

    function showAddedToCartModal() {
        closeAddedToCartModal(); // por si hubiera uno abierto de antes

        const cartUrl = (window.prestashop
            && window.prestashop.urls
            && window.prestashop.urls.pages
            && window.prestashop.urls.pages.cart)
            || (window.location.origin + '/index.php?controller=cart');

        const overlay = document.createElement('div');
        overlay.id = 'pc-modal-overlay';
        overlay.className = 'pc-modal-overlay';
        overlay.innerHTML = `
            <div class="pc-modal" role="dialog" aria-modal="true">
                <div class="pc-modal-check">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <p class="pc-modal-title">Producto añadido correctamente a su carrito de compra</p>
                <div class="pc-modal-actions">
                    <button type="button" class="pc-modal-btn-secondary" id="pc-modal-continue">Seguir comprando</button>
                    <a href="${cartUrl}" class="pc-modal-btn-primary">Finalizar compra</a>
                </div>
            </div>
        `;

        // Cerrar al hacer click fuera del cuadro, o con "Seguir comprando".
        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) closeAddedToCartModal();
        });

        document.body.appendChild(overlay);
        document.getElementById('pc-modal-continue').addEventListener('click', closeAddedToCartModal);
    }

    /*************************************************
     * MODAL "PERSONALIZACIÓN GUARDADA"
     * "Guardar Personalización" NO añade nada al carrito -- solo
     * confirma que la técnica elegida (y el mínimo de unidades, si
     * aplica) son correctos. El producto solo se añade de verdad al
     * carrito cuando el usuario pulsa "Añadir al carrito" (ver más
     * abajo), momento en el que se muestra el modal de arriba.
     *************************************************/
    function showSavedConfirmationModal() {
        closeAddedToCartModal(); // reutiliza el mismo overlay/cierre

        const overlay = document.createElement('div');
        overlay.id = 'pc-modal-overlay';
        overlay.className = 'pc-modal-overlay';
        overlay.innerHTML = `
            <div class="pc-modal" role="dialog" aria-modal="true">
                <div class="pc-modal-check">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <p class="pc-modal-title">Personalización guardada correctamente</p>
                <div class="pc-modal-actions">
                    <button type="button" class="pc-modal-btn-primary" id="pc-modal-saved-ok" style="flex:1;">Entendido</button>
                </div>
            </div>
        `;

        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) closeAddedToCartModal();
        });

        document.body.appendChild(overlay);
        document.getElementById('pc-modal-saved-ok').addEventListener('click', closeAddedToCartModal);
    }

    /*************************************************
     * PERSISTENCIA DE LA SELECCIÓN
     * Al pulsar "Guardar Personalización", el tema refresca/recarga la
     * página (o al menos esta zona), y esa recarga vuelve a pintar el
     * precio y la cantidad "de fábrica" -- se pierde la técnica elegida y
     * lo que había escrito el usuario. Guardamos ambas cosas en
     * sessionStorage (sobrevive a una recarga real de la página, a
     * diferencia de las variables JS) y las reaplicamos en cuanto este
     * script se vuelve a ejecutar.
     *************************************************/
    const PC_STORAGE_KEY = 'pc_last_selection';

    function persistCurrentSelection() {
        try {
            const technique = detectTechnique();
            sessionStorage.setItem(PC_STORAGE_KEY, JSON.stringify({
                path: window.location.pathname,
                techniqueId: technique ? technique.id : null,
                qty: getQty()
            }));
        } catch (e) {
            // sessionStorage puede no estar disponible (navegación privada,
            // cookies de terceros bloqueadas...) -- no es crítico, seguimos
            // sin persistencia entre recargas.
        }
    }

    function restoreSelectionFromStorage() {
        let saved = null;
        try {
            const raw = sessionStorage.getItem(PC_STORAGE_KEY);
            saved = raw ? JSON.parse(raw) : null;
        } catch (e) {
            saved = null;
        }

        // Solo restauramos si es la misma página de producto -- si el
        // usuario navegó a otro producto, esta selección no le pertenece.
        if (!saved || saved.path !== window.location.pathname) return;

        const wrapper = getWrapper();

        if (saved.techniqueId && wrapper) {
            const card = wrapper.querySelector('.pc-card[data-id="' + saved.techniqueId + '"]');
            if (card) {
                wrapper.querySelectorAll('.pc-card').forEach(c => c.classList.remove('active'));
                card.classList.add('active');

                const hiddenInput = document.getElementById('custom_option_selected');
                if (hiddenInput) hiddenInput.value = card.dataset.id;

                fillCustomizationTextarea(detectTechnique());
            }
        }

        if (saved.qty) {
            setQty(saved.qty);
        }

        applyTechniquePriceOnAz();
        validateMinQuantity();

        console.log("♻️ Selección restaurada tras el refresco de la página:", saved);
    }

    /*************************************************
     * INICIALIZACIÓN
     *************************************************/
    function init() {
        // Reaplicamos la última técnica/cantidad conocidas ANTES de nada
        // más -- esto tiene que pasar sí o sí en cada ejecución del
        // script (recarga completa incluida), así que va antes del guard
        // de pcState.initDone de más abajo.
        restoreSelectionFromStorage();

        // Vigilancia periódica del precio (sustituye al MutationObserver
        // anterior, que observaba todo el <body> y entraba en bucle). Esto
        // se rearranca siempre, incluso si el resto de init() ya se había
        // ejecutado antes (ver guard justo debajo), por si el intervalo
        // se hubiera perdido por algún motivo.
        startPricePolling();

        if (pcState.initDone) {
            // Los listeners de abajo (clicks, input de cantidad, etc.) ya
            // se engancharon en una ejecución anterior de este script. Si
            // volviéramos a añadirlos aquí, cada click/input dispararía
            // el doble (o el triple...) de lógica -- redundante en el
            // mejor de los casos, y capaz de duplicar el guardado o el
            // añadir-al-carrito en el peor. Así que no se repite.
            console.log("🟨 init() ya se había ejecutado antes, no se repiten los listeners");
            return;
        }
        pcState.initDone = true;

        console.log("🚀 INIT");

        // Selección de técnica (tarjetas). Delegado en document (no en el
        // wrapper directamente) y con #product-customizer-wrapper en el
        // propio selector, para que siga funcionando aunque el bloque se
        // vuelva a renderizar más adelante con un nodo DOM distinto.
        document.addEventListener('click', function (e) {
            const card = e.target.closest('#product-customizer-wrapper .pc-card');
            if (!card) return;
            const wrapper = getWrapper();
            if (!wrapper) return;

            console.log("🟦 Seleccionando técnica:", card.dataset.name);

            wrapper.querySelectorAll('.pc-card').forEach(c => c.classList.remove('active'));
            card.classList.add('active');

            const hiddenInput = document.getElementById('custom_option_selected');
            if (hiddenInput) hiddenInput.value = card.dataset.id;

            fillCustomizationTextarea(detectTechnique());
            applyTechniquePriceOnAz();
            validateMinQuantity(); // corrige la cantidad ya al seleccionar la técnica
            persistCurrentSelection();
        });

        // Qty Elementor -> PS + recalcular precio. También delegado, por si
        // el campo se sustituye por uno nuevo en un futuro refresco.
        document.addEventListener('input', function (e) {
            if (!e.target.matches('.elementor-field[name="qty"]')) return;
            setQty(parseInt(e.target.value, 10) || 1);
            applyTechniquePriceOnAz();
            validateMinQuantity(); // corrige/avisa en cuanto el usuario cambia la cantidad a mano
            persistCurrentSelection();
        });

        if (!document.querySelector('.elementor-field[name="qty"]')) {
            console.log("🟥 No se encontró el input de cantidad de Elementor");
        }

        // Botón "Guardar personalización" nativo (name="submitCustomizedData").
        // A nivel de UX, este botón YA NO añade nada al carrito -- solo
        // confirma que la técnica elegida (y su cantidad mínima, si
        // aplica) son correctas. El producto solo se añade de verdad al
        // pulsar "Añadir al carrito" (más abajo). Por eso este handler
        // SIEMPRE cancela el envío nativo del formulario (si no, además
        // de añadir al carrito sin que el usuario lo pidiera, ese envío
        // navegaría la página entera -- ver el comentario largo junto a
        // submitFormIntoHiddenFrame más arriba con el porqué).
        document.addEventListener('click', function (e) {
            const saveBtn = e.target.closest('button[name="submitCustomizedData"]');
            if (!saveBtn) return;

            console.log("💾 Click en Guardar personalización (solo confirmación, no añade al carrito)");

            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();

            // Por si el formulario nativo tiene además un input[name="qty"]
            // interno (oculto) distinto del spinner visible de Elementor,
            // mantenemos ambos sincronizados.
            setQty(getQty());
            persistCurrentSelection();

            if (!validateMinQuantity()) {
                console.log("🟥 Bloqueado: cantidad insuficiente para la técnica seleccionada");
                return;
            }

            showSavedConfirmationModal();
        }, true); // captura: se ejecuta antes que cualquier otro listener del botón

        // Botón "Añadir al carrito" del CE (#ce-action=addToCart).
        // CE reconoce y gestiona este botón por su propia cuenta -- no por
        // un listener enganchado al nodo en sí, sino leyendo el propio
        // atributo href="#ce-action=addToCart" (es su forma de marcar
        // "esto es una acción de CE") desde un listener suyo que vive más
        // arriba en el árbol (document/body), probablemente en fase de
        // captura. Eso significa que NINGÚN truco a nivel del botón
        // (clonarlo, af.stopPropagation(), stopImmediatePropagation...) lo
        // frena: en fase de captura el evento pasa primero por ese
        // listener de arriba, antes incluso de llegar a nuestro botón, así
        // que ya ha actuado cuando nuestro código se entera del clic. El
        // síntoma exacto era este: al pulsar "Añadir al carrito" saltaban
        // DOS altas al carrito en paralelo -- la nuestra (con técnica y
        // precio correctos, vía el iframe oculto) y la propia de CE (un
        // alta genérica al carrito, SIN nuestros datos de personalización,
        // que además reabre su propio modal nativo) -- de ahí los 2
        // modales y que el precio de la personalización no llegara bien.
        //
        // La solución no es pelear por la propagación del evento, sino
        // quitarle a CE la pista que usa para reconocer el botón: le
        // borramos el atributo href (y de paso clonamos el nodo, para
        // eliminar cualquier otro listener que pudiera tener enganchado
        // directamente). Sin ese href, el listener de CE simplemente no
        // identifica este elemento como "una acción suya" y no hace nada
        // -- el único que reacciona al clic es nuestro propio listener.
        const originalBtn = document.querySelector('a[href="#ce-action=addToCart"]');
        if (originalBtn) {
            const cleanBtn = originalBtn.cloneNode(true);
            cleanBtn.removeAttribute('href');
            cleanBtn.style.cursor = 'pointer';
            originalBtn.parentNode.replaceChild(cleanBtn, originalBtn);

            cleanBtn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();

                console.log("🛒 Click en Añadir al carrito");

                setQty(getQty());
                persistCurrentSelection();

                if (!validateMinQuantity()) {
                    console.log("🟥 Bloqueado: cantidad insuficiente para la técnica seleccionada");
                    return;
                }

                performAddToCart();
            }, true);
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
