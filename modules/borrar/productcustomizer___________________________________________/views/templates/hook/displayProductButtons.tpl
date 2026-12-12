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

    console.log("🏷️ PRODUCTCUSTOMIZER BUILD MARK: fixed15-file-poll");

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

            // Comprobado en vivo: el widget de adjuntar archivo de CE tarda
            // varios segundos en (re)inicializarse tras cualquier
            // interacción (elegir técnica, cambiar cantidad...) -- durante
            // esos segundos el <input type="file"> ni siquiera existe en
            // el DOM. Antes solo intentábamos restaurar el archivo UNA
            // VEZ, justo al momento del cambio, así que ese intento
            // siempre caía "demasiado pronto" (el campo aún no existía) y
            // nadie lo volvía a intentar cuando el widget por fin
            // reaparecía -- de ahí que el adjunto se perdiera para
            // siempre. Reutilizamos este mismo intervalo (que ya corre
            // cada poco tiempo) para seguir intentándolo hasta que el
            // campo vuelva a existir y podamos rellenarlo.
            restoreSelectedFileIfLost();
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
            restoreSelectedFileIfLost();
            return false;
        }

        hideMinError();
        restoreSelectedFileIfLost();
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
     * CONSERVAR EL ARCHIVO ADJUNTO AL CAMBIAR CANTIDAD/TÉCNICA
     * El campo de subida de archivo ("Personalización Logotipo") es un
     * widget propio de CE (Creative Elements), no nuestro -- vive en su
     * propio <form class="ce-product-customization" ...>. El navegador
     * no permite rellenar un <input type="file"> por código salvo con
     * un objeto File que ya tengamos en la mano (por seguridad), así
     * que en cuanto el usuario elige un archivo lo guardamos en
     * memoria (pcState.selectedFile). Si en algún momento posterior
     * (cambio de cantidad, corrección automática del mínimo, etc.)
     * detectamos que el input ya no tiene ningún archivo pero SÍ
     * tenemos uno guardado, se lo volvemos a poner con un
     * DataTransfer -- así sobrevive aunque CE reinicialice el widget o
     * lo sustituya por un nodo nuevo.
     *************************************************/
    function getFileInput() {
        return document.querySelector('.ce-product-customization .ce-upload-file, .ce-product-customization input[type="file"]');
    }

    function cacheSelectedFile() {
        const input = getFileInput();
        if (input && input.files && input.files.length) {
            pcState.selectedFile = input.files[0];
            console.log("📎 Archivo adjunto guardado en memoria:", pcState.selectedFile.name);
        }
    }

    function restoreSelectedFileIfLost() {
        if (!pcState.selectedFile) return;
        const input = getFileInput();
        if (!input) return;
        if (input.files && input.files.length) return; // sigue ahí, nada que hacer

        try {
            const dt = new DataTransfer();
            dt.items.add(pcState.selectedFile);
            input.files = dt.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
            console.log("📎 Archivo adjunto restaurado tras perderse:", pcState.selectedFile.name);
        } catch (e) {
            console.log("🟥 No se pudo restaurar el archivo adjunto:", e);
        }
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
     * abajo).
     *
     * IMPORTANTE — POR QUÉ NO SE LLEVABA BIEN LA CANTIDAD:
     * Este formulario (.ce-product-customization, el que CE usa para
     * el textarea/adjunto) NO tiene ningún campo "qty" -- solo el
     * archivo y el texto. Por eso, aunque el servidor SÍ añadía el
     * producto personalizado al carrito con esta petición, lo hacía
     * siempre con la cantidad por defecto (1), ignorando lo que el
     * usuario había puesto en el selector de cantidad. Lo arreglamos
     * añadiendo nosotros mismos un campo oculto "qty" a este
     * formulario justo antes de enviarlo (ensureQtyFieldOnForm).
     *
     * SOBRE EL MODAL: como este formulario NO se envía al endpoint AJAX
     * normal del tema (va contra la propia URL de producto, no contra
     * /carrito), el tema nunca se entera por su cuenta y su modal
     * nativo (#blockcart-modal) no se abre solo. PERO el HTML de ese
     * modal SÍ viene igualmente dentro de la respuesta completa de la
     * página que carga en nuestro iframe oculto -- el servidor lo
     * pinta igual que lo haría en una recarga normal, con los datos ya
     * correctos (precio, cantidad, imagen...); simplemente nunca
     * llegábamos a mostrarlo porque se queda "atrapado" dentro del
     * iframe invisible. Así que en vez de fabricar nuestro propio
     * modal, lo que hacemos es sacar ese modal nativo YA RENDERIZADO
     * del iframe y mostrarlo en la página real (extractAndShowNativeCartModal).
     * Solo si por lo que sea no está en la respuesta, recurrimos a
     * nuestro modal propio como red de seguridad.
     *************************************************/
    function ensureQtyFieldOnForm(form) {
        let qtyField = form.querySelector('input[name="qty"]');
        if (!qtyField) {
            qtyField = document.createElement('input');
            qtyField.type = 'hidden';
            qtyField.name = 'qty';
            form.appendChild(qtyField);
        }
        qtyField.value = getQty();
    }

    function performAddToCart() {
        const saveBtn = document.querySelector('button[name="submitCustomizedData"]');
        const form = saveBtn ? (saveBtn.closest('form') || getMainForm()) : getMainForm();

        if (!saveBtn || !form) {
            console.log("🟥 No se encontró el botón/form nativo 'Guardar' (submitCustomizedData) -- no se puede añadir al carrito");
            return false;
        }

        ensureQtyFieldOnForm(form);

        console.log("🛒 Añadiendo al carrito con qty =", getQty());
        submitFormIntoHiddenFrame(form, saveBtn, { showNativeModal: true });

        // Red de seguridad adicional: si por lo que sea el iframe nunca
        // llega a disparar su evento "load" (respuesta muy lenta, error de
        // red...), esto comprueba más tarde si ya hay algún modal visible
        // (nativo extraído o el nuestro) y, si no hay ninguno, muestra el
        // nuestro para que el usuario nunca se quede sin confirmación.
        setTimeout(ensureAddedToCartModalVisible, 2500);

        return true;
    }

    // ¿Está el modal nativo del tema realmente visible ahora mismo?
    function isNativeCartModalVisible() {
        const blockcart = document.getElementById('blockcart-modal');
        if (!blockcart) return false;
        const style = getComputedStyle(blockcart);
        return style.display !== 'none' && style.visibility !== 'hidden' && parseFloat(style.opacity) > 0;
    }

    function ensureAddedToCartModalVisible() {
        if (isNativeCartModalVisible()) return; // el nativo ya está mostrándose, no hacemos nada
        if (document.getElementById('pc-modal-overlay')) return; // ya mostramos el nuestro
        console.log("🟨 El modal nativo no apareció a tiempo, mostrando el nuestro como red de seguridad");
        showFallbackAddedToCartModal();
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

    // Saca el modal nativo del tema (#blockcart-modal) YA RENDERIZADO por el
    // servidor dentro de la respuesta cargada en el iframe oculto, y lo
    // muestra en la página real -- así el usuario ve el modal ORIGINAL del
    // tema (mismo HTML, mismos datos), no uno inventado por nosotros.
    function extractAndShowNativeCartModal(frame) {
        try {
            const frameDoc = frame.contentDocument || frame.contentWindow.document;
            const nativeModal = frameDoc.getElementById('blockcart-modal');
            if (!nativeModal) {
                console.log("🟨 La respuesta del servidor no traía #blockcart-modal");
                return false;
            }

            // Quitamos cualquier copia nuestra anterior (por si el usuario
            // añadió más de un producto seguido) antes de insertar la nueva.
            const previous = document.getElementById('blockcart-modal');
            if (previous) previous.remove();
            document.querySelectorAll('.pc-native-backdrop').forEach(b => b.remove());

            const clone = nativeModal.cloneNode(true);
            document.body.appendChild(clone);

            if (window.bootstrap && typeof window.bootstrap.Modal === 'function') {
                // Bootstrap 5: esto ya se encarga de la clase "show", el
                // backdrop y los cierres -- exactamente igual que si el
                // propio tema lo hubiera abierto.
                window.bootstrap.Modal.getOrCreateInstance(clone).show();
            } else if (window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.modal === 'function') {
                // Bootstrap 4 / jQuery.
                window.jQuery(clone).modal('show');
            } else {
                // Sin Bootstrap/jQuery disponibles: replicamos a mano el
                // mismo aspecto de "modal abierto" con CSS estándar de
                // Bootstrap, que es el que ya trae el tema.
                clone.classList.add('show');
                clone.style.display = 'block';
                clone.removeAttribute('aria-hidden');
                document.body.classList.add('modal-open');

                const backdrop = document.createElement('div');
                backdrop.className = 'modal-backdrop fade show pc-native-backdrop';
                document.body.appendChild(backdrop);

                const closeModal = function () {
                    clone.remove();
                    backdrop.remove();
                    document.body.classList.remove('modal-open');
                };
                backdrop.addEventListener('click', closeModal);
                clone.querySelectorAll('[data-bs-dismiss="modal"], [data-dismiss="modal"], .close').forEach(function (btn) {
                    btn.addEventListener('click', closeModal);
                });
            }

            console.log("✅ Modal nativo del tema mostrado con los datos reales del carrito");
            return true;
        } catch (e) {
            console.log("🟥 No se pudo extraer el modal nativo del iframe:", e);
            return false;
        }
    }

    function submitFormIntoHiddenFrame(form, submitterBtn, options) {
        const opts = options || {};
        const frame = getHiddenSubmitFrame();
        const originalTarget = form.getAttribute('target');
        form.target = frame.name;

        frame.addEventListener('load', function onLoad() {
            frame.removeEventListener('load', onLoad);
            syncCartCountFromFrame(frame);

            if (opts.showNativeModal) {
                const shown = extractAndShowNativeCartModal(frame);
                if (!shown) {
                    console.log("🟨 No se pudo mostrar el modal nativo, mostrando el nuestro como red de seguridad");
                    showFallbackAddedToCartModal();
                }
            }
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
     * MODAL PROPIO DE "PRODUCTO AÑADIDO AL CARRITO" (RED DE SEGURIDAD)
     * Ya no abrimos este modal a propósito -- normalmente el modal
     * nativo del tema (#blockcart-modal) aparece solo al enviar el
     * formulario, con los datos ya correctos (ver el comentario junto
     * a performAddToCart). Pero esa aparición depende de una cadena de
     * peticiones AJAX propias del tema que no siempre se completa a
     * tiempo, y el usuario se quedaba sin ver NINGÚN aviso. Por eso
     * ensureAddedToCartModalVisible() llama a este modal SOLO si,
     * pasado un momento, comprueba que el nativo no ha aparecido.
     *************************************************/
    function closeAddedToCartModal() {
        const overlay = document.getElementById('pc-modal-overlay');
        if (overlay) overlay.remove();
    }

    // Pequeño escape para no romper el HTML del modal si el nombre del
    // producto (u otro texto tomado de la página) trajera caracteres como
    // "<", ">" o "&".
    function escapeHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function getProductImageUrl() {
        const og = document.querySelector('meta[property="og:image"]');
        if (og && og.content) return og.content;
        const img = document.querySelector('.product-cover img, .js-qv-product-cover img, [data-product-cover] img, .product-images img');
        return img ? (img.currentSrc || img.src || '') : '';
    }

    function getProductName() {
        const h1 = document.querySelector('h1');
        return h1 ? h1.textContent.trim() : '';
    }

    // Intenta leer las variantes elegidas (talla, color...) igual que las
    // muestra el propio tema. Es "best effort": si la estructura de esta
    // tienda no encaja con lo que buscamos, simplemente no mostramos esta
    // línea -- nunca mostramos texto a medias o incorrecto.
    function getSelectedVariantLine() {
        try {
            const groups = document.querySelectorAll('.product-variants > div, .product-variants .product-variants-item');
            const parts = [];
            groups.forEach(function (g) {
                const checked = g.querySelector('input:checked');
                if (!checked) return;
                const labelEl = checked.id ? document.querySelector('label[for="' + checked.id + '"]') : null;
                // OJO: nunca usamos checked.value como texto -- en esta
                // tienda es un ID interno del atributo (ej. "105"), no algo
                // legible ("S"), y preferimos no mostrar la línea antes que
                // mostrar un número sin sentido para el cliente.
                const text = (
                    (labelEl && labelEl.getAttribute('title')) ||
                    (labelEl && labelEl.textContent.trim() && !/^\d+$/.test(labelEl.textContent.trim()) ? labelEl.textContent : '') ||
                    checked.getAttribute('title') ||
                    ''
                ).trim();
                if (text) parts.push(text);
            });
            return parts.join(' · ');
        } catch (e) {
            return '';
        }
    }

    /*************************************************
     * MODAL PROPIO -- CLON VISUAL DEL MODAL NATIVO DEL TEMA
     * Averiguamos (ver comentario junto a performAddToCart) que el modal
     * nativo #blockcart-modal no existe en ningún momento en la página
     * salvo que el propio JS del tema lo construya como reacción a su
     * llamada AJAX de "añadir al carrito" -- y nuestro personalizador no
     * pasa por esa llamada, así que no hay ningún #blockcart-modal que
     * "recuperar". En vez de eso, este modal reproduce el mismo aspecto
     * (foto, nombre, talla/color, cantidad, precio, mismos dos botones)
     * usando datos reales de la página, para que el resultado visual sea
     * lo más parecido posible al original aunque el HTML no sea el mismo.
     *************************************************/
    function showFallbackAddedToCartModal() {
        closeAddedToCartModal(); // por si hubiera uno abierto de antes

        const cartUrl = (window.prestashop
            && window.prestashop.urls
            && window.prestashop.urls.pages
            && window.prestashop.urls.pages.cart)
            || (window.location.origin + '/index.php?controller=cart');

        const imgUrl = getProductImageUrl();
        const name = getProductName();
        const variantLine = getSelectedVariantLine();
        const qty = getQty();
        const priceEl = document.querySelector('[data-az-price-incl]');
        const priceText = priceEl ? priceEl.textContent.trim() : '';
        const countEl = document.querySelector('.cart-products-count');
        const countText = countEl ? countEl.textContent.replace(/[()]/g, '').trim() : '';

        const overlay = document.createElement('div');
        overlay.id = 'pc-modal-overlay';
        overlay.className = 'pc-modal-overlay';
        overlay.innerHTML = `
            <div class="pc-modal pc-modal-cart" role="dialog" aria-modal="true">
                <div class="pc-modal-cart-header">
                    <span class="pc-modal-check-inline">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                            <path d="M5 13l4 4L19 7"/>
                        </svg>
                    </span>
                    <span>Producto añadido correctamente a su carrito de compra</span>
                    <button type="button" class="pc-modal-close" id="pc-modal-close-x" aria-label="Cerrar">&times;</button>
                </div>
                <div class="pc-modal-cart-body">
                    ${imgUrl ? `<img src="${escapeHtml(imgUrl)}" alt="" class="pc-modal-product-img">` : ''}
                    <div class="pc-modal-product-info">
                        <p class="pc-modal-product-name">${escapeHtml(name)}</p>
                        ${variantLine ? `<p class="pc-modal-product-variant">${escapeHtml(variantLine)}</p>` : ''}
                        <p class="pc-modal-product-qty">Cantidad: ${escapeHtml(qty)}</p>
                    </div>
                    ${priceText ? `
                    <div class="pc-modal-summary">
                        ${countText ? `<p class="pc-modal-summary-note">Hay ${escapeHtml(countText)} artículo(s) en su carrito.</p>` : ''}
                        <div class="pc-modal-summary-row">
                            <span>Subtotal</span>
                            <strong>${escapeHtml(priceText)}</strong>
                        </div>
                    </div>` : ''}
                </div>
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
        const closeX = document.getElementById('pc-modal-close-x');
        if (closeX) closeX.addEventListener('click', closeAddedToCartModal);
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
     * BOTÓN PROPIO "AÑADIR AL CARRITO"
     * Comprobado en vivo: el botón nativo de CE (el <a href="#ce-action=
     * addToCart">) tiene su propio sistema de gestión de clicks que
     * gana la carrera contra cualquier listener que enganchemos
     * nosotros -- incluso en fase de captura, incluso delegado -- y
     * eso es lo que hacía que "a veces no mandara nada al carrito":
     * nuestro código ni siquiera llegaba a ejecutarse, el click se lo
     * quedaba el sistema de CE.
     *
     * En vez de seguir peleando por quién gestiona el click de ESE
     * botón, creamos uno nuestro (sin href, sin nada que el
     * despachador de CE pueda reconocer) con el mismo aspecto, y
     * ocultamos el original -- lo dejamos en el DOM (display:none, no
     * lo quitamos) por si algo interno de Elementor/CE espera
     * encontrarlo ahí. Como Elementor puede volver a renderizar esta
     * zona en cualquier momento (y de hecho lo hace), esta función se
     * llama en CADA ejecución del script, no solo la primera vez --
     * así nuestro botón se vuelve a crear aunque el suyo se sustituya
     * por debajo.
     *************************************************/
    function setupAddToCartButton() {
        const original = document.querySelector('a[href="#ce-action=addToCart"]');
        if (!original) return;

        original.style.display = 'none';

        const existing = document.getElementById('pc-add-to-cart-btn');
        if (existing && existing.isConnected) return; // ya existe y sigue en el DOM

        const ours = document.createElement('button');
        ours.type = 'button';
        ours.id = 'pc-add-to-cart-btn';
        ours.className = original.className;
        ours.textContent = original.textContent;
        original.parentNode.insertBefore(ours, original.nextSibling);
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

        // Igual que arriba: esto tiene que repetirse en cada ejecución,
        // no solo la primera, porque Elementor puede volver a renderizar
        // la zona del botón y hacer que nuestro botón propio desaparezca.
        setupAddToCartButton();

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
            restoreSelectedFileIfLost(); // por si cambiar la cantidad ha limpiado el adjunto
        });

        if (!document.querySelector('.elementor-field[name="qty"]')) {
            console.log("🟥 No se encontró el input de cantidad de Elementor");
        }

        // Guardamos en memoria el archivo en cuanto el usuario lo elige, para
        // poder restaurarlo si algo lo borra más adelante (ver
        // restoreSelectedFileIfLost más arriba). Delegado, por si CE
        // sustituye el <input type="file"> por uno nuevo.
        document.addEventListener('change', function (e) {
            if (!e.target.matches('.ce-product-customization .ce-upload-file, .ce-product-customization input[type="file"]')) return;
            cacheSelectedFile();
        });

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

        // Click en NUESTRO botón "Añadir al carrito" (#pc-add-to-cart-btn,
        // ver setupAddToCartButton). Delegado en document, igual que el
        // resto de listeners de aquí abajo, para que siga funcionando
        // aunque el botón se vuelva a crear más adelante (cada vez que
        // Elementor renderiza de nuevo esta zona).
        document.addEventListener('click', function (e) {
            const addBtn = e.target.closest('#pc-add-to-cart-btn');
            if (!addBtn) return;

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
    }

    document.readyState === 'loading'
        ? document.addEventListener('DOMContentLoaded', init)
        : init();

})();
</script>
{/literal}
