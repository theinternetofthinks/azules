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
     * AÑADIR AL CARRITO
     * El propio botón nativo "Guardar" (submitCustomizedData)
     * ya guarda la personalización Y añade el producto al
     * carrito con la cantidad actual en una sola petición.
     * Por eso nuestro botón NO debe hacer una llamada aparte
     * (eso era lo que doblaba la cantidad): simplemente
     * disparamos un clic sobre el botón nativo.
     *************************************************/
    function triggerNativeSave() {
        const saveBtn = document.querySelector('button[name="submitCustomizedData"]');
        if (!saveBtn) {
            console.log("🟥 No se encontró el botón nativo 'Guardar' (submitCustomizedData)");
            return false;
        }
        console.log("🛒 Disparando clic nativo en 'Guardar' con qty =", getQty());
        saveBtn.click();
        return true;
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
        // No lo tocamos ni lo sustituimos -- solo lo "vigilamos" en fase de
        // captura para bloquearlo si la cantidad no llega al mínimo. Si la
        // cantidad es correcta, no hacemos nada y dejamos que su
        // comportamiento habitual (guardar + añadir al carrito) siga igual.
        document.addEventListener('click', function (e) {
            const saveBtn = e.target.closest('button[name="submitCustomizedData"]');
            if (!saveBtn) return;

            console.log("💾 Click en Guardar personalización");

            // Por si el formulario nativo tiene además un input[name="qty"]
            // interno (oculto) distinto del spinner visible de Elementor,
            // forzamos que ambos tengan el mismo valor justo antes de que
            // PrestaShop lea el formulario para guardar/añadir al carrito.
            setQty(getQty());

            // Guardamos la técnica y cantidad justo antes de que el botón
            // nativo haga su cosa (guardar + añadir al carrito), porque
            // eso es lo que provoca el refresco/recarga que borra el
            // precio -- así, en cuanto la página se repinte, tenemos el
            // último valor bueno para reaplicar.
            persistCurrentSelection();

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

                console.log("🛒 Click añadir al carrito (redirigido al botón nativo 'Guardar')");

                if (!validateMinQuantity()) return;

                triggerNativeSave();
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
