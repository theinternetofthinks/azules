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

    <div id="pc-cart-error-message" class="pc-alert-danger" style="display: none;">
        No se ha podido añadir el producto al carrito. Por favor, inténtalo de nuevo.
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

    <!--
        NOTA: aquí existía antes un campo de subida de archivo propio del
        módulo (#pc-upload-container / #custom_file) de una versión antigua,
        de cuando el módulo tenía su propio flujo de subida independiente
        del de Elementor/CE. Desde que usamos el campo de archivo nativo del
        propio formulario de personalización de Elementor/CE (el que ya
        viene con "Personalización Logotipo"), ese campo propio quedó sin
        usar -- ningún script de este archivo lo referenciaba ya. Se ha
        quitado del todo para no tener dos campos de archivo "custom_file"
        y "fileXX" compitiendo/confundiendo al widget de CE.
    -->
</div>


<script>
window.productCommentMandatoryMessage = window.productCommentMandatoryMessage || 'Mensaje obligatorio';
var productCommentMandatoryMessage = window.productCommentMandatoryMessage;
</script>

{literal}
<script>
(function () {

    console.log("🏷️ PRODUCTCUSTOMIZER BUILD MARK: fixed22-sync-id-customization-root-fix");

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

        const incl = parsePrice(inclEl);
        const excl = parsePrice(exclEl);
        // Tipo de IVA del producto, deducido de sus propios precios base (en
        // vez de asumir un 21% fijo) -- así funciona igual con productos que
        // tengan otra regla de impuestos.
        const taxRatio = excl > 0 ? (incl / excl) : 1;

        pcState.basePrices = { incl: incl, excl: excl, taxRatio: taxRatio };
        console.log("💶 Precio base cacheado:", pcState.basePrices);
        return pcState.basePrices;
    }

    // El precio de cada técnica (technique.price, el que se ve en sus
    // tarjetas como "+IVA") es SIN impuestos. COMPROBADO EN VIVO: al sumar
    // ese importe sin impuestos directamente al precio CON impuestos de la
    // ficha, el precio que se veía en pantalla ANTES de añadir al carrito
    // salía más bajo que el que de verdad se cobraba luego en el carrito
    // (que sí aplica el IVA correctamente vía el mecanismo nativo de
    // PrestaShop -- ver hookActionCartSave en productcustomizer.php). Aquí
    // aplicamos el mismo tipo de IVA del producto (taxRatio, calculado en
    // getAzBasePrices) al extra antes de sumarlo al precio CON impuestos,
    // para que la ficha muestre de entrada el mismo importe que acabará
    // cobrándose.
    function computeExtra(base, technique, qty) {
        if (!technique) return { exclExtra: 0, inclExtra: 0 };
        // OJO -- esto NO se multiplica por "qty". [data-az-price-incl] /
        // [data-az-price-excl] son el precio de UNA unidad (el mismo hueco
        // que el tema usa para el precio según talla/color elegidos, antes
        // de que este script exista), no el total del pedido. Cada unidad
        // personalizada cuesta "precio base + precio de la técnica" -- eso
        // es lo único que hay que sumar aquí. La cantidad la multiplica
        // PrestaShop de forma nativa al calcular el total del carrito (ver
        // hookActionCartSave en productcustomizer.php, que guarda el precio
        // de la técnica como un extra POR UNIDAD en customized_data.price;
        // el propio núcleo de PrestaShop se encarga de multiplicarlo por la
        // cantidad).
        //
        // HISTORIAL DEL ERROR (comprobado en vivo, y ya corregido):
        // multiplicar aquí technique.price por qty hacía que este mismo
        // precio "por unidad" mezclara la base de UNA unidad con la técnica
        // ya multiplicada por TODAS las unidades del pedido -- con qty=10 y
        // "Pantalla" (35€), la ficha llegó a mostrar 473,00€ +IVA como si
        // fuera el precio de una unidad, cuando no era ni el precio de una
        // unidad (123,00€ + 35,00€ = 158,00€) ni el total del pedido
        // (123,00€×10 + 35,00€×10 = 1.580,00€) -- un número que no
        // significaba nada real.
        const exclExtra = technique.price;
        return { exclExtra: exclExtra, inclExtra: exclExtra * base.taxRatio };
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
            const extra = computeExtra(base, technique, qty);

            inclEl.innerText = (base.incl + extra.inclExtra).toFixed(2).replace('.', ',') + ' €';
            exclEl.innerText = (base.excl + extra.exclExtra).toFixed(2).replace('.', ',') + ' €';

            console.log("🟩 Precio actualizado. Extra aplicado (sin IVA / con IVA):", extra.exclExtra, extra.inclExtra);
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
        const extra = computeExtra(base, technique, getQty());

        const expectedIncl = (base.incl + extra.inclExtra).toFixed(2).replace('.', ',') + ' €';
        const expectedExcl = (base.excl + extra.exclExtra).toFixed(2).replace('.', ',') + ' €';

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

            // BUG ENCONTRADO Y CONFIRMADO EN VIVO (causa real de "el precio
            // del carrito coge el precio base, sin el recargo, y encima
            // desaparece la línea de texto de la personalización"): el
            // mismo repintado de CE que obliga a restoreSelectedFileIfLost()
            // de arriba -- se dispara sobre todo justo después de adjuntar
            // un archivo en "Personalización Logotipo" -- también vuelve a
            // mostrar el botón ORIGINAL de CE ("Añadir al carrito") y borra
            // del DOM el botón propio de este módulo (#pc-add-to-cart-btn)
            // que sustituye a ese original -- ver setupAddToCartButton() más
            // abajo y su comentario, que ya explicaba por qué hace falta un
            // botón propio. Antes esa sustitución solo se intentaba UNA VEZ,
            // en init(): si CE volvía a repintar la zona después (típico al
            // soltar un archivo), el original reaparecía sin que nada lo
            // volviera a ocultar. Si el cliente pulsa entonces ese botón
            // "recuperado", el alta al carrito la gestiona el propio sistema
            // de clicks de CE -- que nunca pasa por nuestro
            // performAddToCart(), así que ni sincroniza el id_customization
            // real ni deja que se guarde el texto de la técnica elegida: el
            // producto se añade con una personalización a medias (solo el
            // archivo, sin el campo de texto) y a precio base, sin ningún
            // recargo. Comprobado en vivo, 100% repetible: seleccionar
            // "Picaje para bordados", adjuntar un archivo, guardar y pulsar
            // el botón que reaparece -- el carrito queda a precio base×qty,
            // sin la línea "Material personalización" y con el mismo aviso
            // "Undefined array key text" en el archivo suelto.
            //
            // Reutilizamos este mismo intervalo (igual que ya se hace con
            // restoreSelectedFileIfLost) para que el botón propio se vuelva
            // a imponer sobre el original en cuanto CE lo recupere, sin
            // esperar a que se repita init() (que no vuelve a pasar tras la
            // carga inicial de la página).
            setupAddToCartButton();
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
    // El propio widget de CE pinta, justo debajo del textarea, un
    // resumen fijo ("Su personalización: <técnica>") -- pero solo lo
    // rellena al cargar la página, con lo último que hubiera guardado
    // de verdad en el servidor. Comprobado en vivo: si el cliente
    // cambia de técnica sin recargar la página, el textarea de arriba
    // SÍ se actualiza (es cosa nuestra) pero este resumen se queda
    // congelado con la técnica anterior -- pudiendo mostrar un precio
    // distinto del que en realidad se va a cobrar. Lo mantenemos
    // sincronizado a mano cada vez que cambiamos el textarea.
    function getSuPersonalizacionLabel() {
        const ceForm = document.querySelector('.ce-product-customization');
        if (!ceForm) return null;
        const walker = document.createTreeWalker(ceForm, NodeFilter.SHOW_TEXT);
        let node;
        while ((node = walker.nextNode())) {
            if (node.textContent.indexOf('Su personalización') !== -1) {
                return node.parentElement;
            }
        }
        return null;
    }

    function syncSuPersonalizacionLabel(text) {
        const label = getSuPersonalizacionLabel();
        if (!label) return; // no siempre existe -- solo si el widget lo pintó
        const strong = label.querySelector('strong');
        if (strong) {
            strong.textContent = text;
        } else {
            label.textContent = text ? ('Su personalización: ' + text) : '';
        }
    }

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
        syncSuPersonalizacionLabel(text);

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
     * HISTORIAL DEL BUG "no manda nada al carrito" -- causa real,
     * comprobada en vivo contra tu web:
     * Creíamos que enviar el formulario de personalización de CE
     * (.ce-product-customization) contra el iframe oculto añadía el
     * producto al carrito de verdad, en la misma petición. Comprobado
     * en vivo que eso es FALSO: ese formulario solo GUARDA el texto y
     * el archivo (contra el id_customization ya reservado) -- nunca
     * inserta la línea del carrito. Incluso enviando el formulario
     * NATIVO correcto (#add-to-cart-or-refresh, con token, id_product,
     * id_customization y qty, todo correcto) como envío de formulario
     * normal, el servidor respondía "success" pero con 0 artículos: el
     * controlador de carrito de PrestaShop solo ejecuta el alta real
     * cuando la petición lleva ADEMÁS "ajax=1" y "add=1" -- parámetros
     * que solo añade el propio JavaScript del tema al hacer su llamada
     * AJAX, y que ningún envío de formulario (con o sin iframe) incluye
     * por sí solo.
     *
     * Por eso el flujo real ahora es en dos pasos (ver performAddToCart
     * más abajo):
     *   1. Guardar texto/archivo -- enviando .ce-product-customization
     *      por fetch() (saveCustomizationViaFetch; antes se hacía contra
     *      un iframe oculto, pero comprobado en vivo que perdía el
     *      archivo adjunto de forma intermitente -- ver el comentario
     *      junto a esa función).
     *   2. Añadir de verdad al carrito -- una petición fetch() nuestra
     *      contra el formulario nativo con "ajax=1" y "add=1" añadidos
     *      a mano (addMainFormToCartViaAjax). Esta es la que de verdad
     *      inserta el producto, y nos devuelve además la respuesta JSON
     *      real del servidor (cantidad, total...) para el modal y el
     *      contador del carrito -- ya no hace falta adivinar nada ni
     *      intentar "recuperar" el modal nativo del tema (comprobado
     *      también que #blockcart-modal nunca llega a existir en esa
     *      respuesta, así que ese intento anterior nunca podía
     *      funcionar).
     *
     * El campo "qty" se sigue añadiendo a mano al formulario nativo
     * (ensureQtyFieldOnForm) por si en algún momento no existiera ya.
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

    /*************************************************
     * GUARDAR LA PERSONALIZACIÓN (texto + archivo) DE VERDAD
     * HISTORIAL: antes enviábamos el formulario propio de CE
     * (.ce-product-customization) contra un <iframe> oculto (con
     * form.requestSubmit()), igual que se hace con formularios normales
     * para evitar recargar la página. Eso resolvía bien el envío del
     * TEXTO, pero comprobado en vivo repetidas veces contra tu web: el
     * ARCHIVO adjunto se perdía de forma intermitente -- recargando la
     * página después de "guardar", el campo de subida volvía a aparecer
     * vacío (sin "Subido satisfactoriamente"), aunque justo antes de
     * enviar el formulario el archivo SÍ estaba correctamente
     * seleccionado. Probado en paralelo, con el mismo formulario y los
     * mismos datos exactos, un envío por fetch() normal (en vez de por
     * iframe) SIEMPRE guardaba el archivo correctamente.
     *
     * Por eso ahora enviamos este formulario con fetch() -- funciona
     * igual de bien para no recargar la página, es fiable para el
     * archivo, y además nos deja leer la respuesta real del servidor en
     * vez de fiarnos a ciegas de un evento "load" de iframe (que es
     * además lo que causaba el bug ya arreglado de "la primera vez no
     * aplica nada").
     *
     * BUG RAÍZ ENCONTRADO Y CONFIRMADO EN VIVO (causa real de "la primera
     * vez no me guarda las personalizaciones y nunca me hace bien el
     * precio"): el formulario nativo #add-to-cart-or-refresh trae SIEMPRE
     * el campo oculto "id_customization" a "0" en una carga de página
     * normal, aunque el widget de personalización SÍ tenga ya una
     * personalización pendiente guardada para este producto+sesión. La
     * personalización de verdad (texto + archivo) se guarda en el
     * servidor contra un id_customization real (ej. 135) que SOLO
     * aparece en la respuesta de ESTE guardado -- nunca en el propio
     * formulario nativo de la página. Si al "Añadir al carrito" seguimos
     * enviando "id_customization=0" (porque nunca sincronizamos ese
     * campo), PrestaShop añade una línea de carrito SIN ninguna
     * personalización ni recargo de precio -- comprobado en vivo,
     * repetible al 100%: con id_customization=0 el resultado es una
     * línea "huérfana" a precio base; usando el id_customization real
     * devuelto por este guardado, la línea sale correcta con los campos
     * de texto Y archivo y el precio con el recargo aplicado.
     *
     * SOLUCIÓN: en cuanto este guardado responde, leemos de su propio
     * HTML de respuesta el id_customization real que el servidor acaba
     * de usar/reservar, y lo copiamos al campo oculto del formulario
     * nativo ANTES de que performAddToCart() lo utilice para añadir al
     * carrito (ver syncMainFormIdCustomization / extractIdCustomizationFromHtml
     * más abajo). Esto se hace aquí (no solo en performAddToCart) para
     * que quede sincronizado incluso si el usuario solo pulsa "Guardar
     * Personalización" y añade al carrito más tarde.
     *************************************************/
    function extractIdCustomizationFromHtml(html) {
        try {
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const form = doc.getElementById('add-to-cart-or-refresh');
            const field = form ? form.querySelector('input[name="id_customization"]') : null;
            return field ? field.value : null;
        } catch (e) {
            return null;
        }
    }

    function syncMainFormIdCustomization(newId) {
        if (!newId) return;
        const mainForm = getMainForm();
        if (!mainForm) return;
        const idField = mainForm.querySelector('input[name="id_customization"]');
        if (!idField) return;
        if (idField.value !== newId) {
            console.log("🔄 Sincronizando id_customization del formulario nativo con el valor real reservado por el servidor:", idField.value, "->", newId);
            idField.value = newId;
        }
    }

    function saveCustomizationViaFetch(form, saveBtn) {
        if (!form) return Promise.resolve({ ok: false });

        const fd = new FormData(form);
        if (saveBtn) fd.append(saveBtn.name, saveBtn.value || '1');

        return fetch(form.action, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin'
        })
            .then(function (resp) { return resp.text(); })
            .then(function (text) {
                // Solo informativo -- no bloqueamos "añadir al carrito" por
                // esto, igual que antes. "Subido satisfactoriamente" es el
                // texto que el propio widget de CE muestra cuando el
                // archivo ha quedado guardado; si la técnica no lleva
                // archivo (o el usuario no adjuntó ninguno) es normal que
                // no aparezca.
                const fileSaved = text.indexOf('Subido satisfactoriamente') !== -1;
                const idCustomization = extractIdCustomizationFromHtml(text);
                syncMainFormIdCustomization(idCustomization);
                console.log("💾 Personalización guardada (texto" + (form.querySelector('input[type="file"]') || fileSaved ? " + archivo" : "") + "). ¿Archivo confirmado por el servidor?:", fileSaved, "-- id_customization real:", idCustomization);
                return { ok: true, fileSaved: fileSaved, idCustomization: idCustomization };
            })
            .catch(function (e) {
                console.log("🟥 Error de red al guardar la personalización:", e);
                return { ok: false };
            });
    }

    /*************************************************
     * AÑADIR DE VERDAD AL CARRITO (fetch AJAX, no envío de formulario)
     * COMPROBADO EN VIVO contra tu web, en dos rondas:
     *
     * RONDA 1: enviar el formulario nativo (#add-to-cart-or-refresh) como
     * un envío normal -- por iframe oculto o navegación -- con TODOS sus
     * campos correctos (token, id_product, id_customization, qty) NO
     * añade nada al carrito. El controlador de carrito de PrestaShop solo
     * ejecuta el "añadir" de verdad cuando la petición lleva además los
     * parámetros "ajax=1" y "add=1", que un envío de formulario normal
     * nunca incluye.
     *
     * RONDA 2: pasando a hacer nosotros mismos esa petición fetch() con
     * "ajax=1"+"add=1" -- confirmado con un interceptor de red en vivo --
     * el producto SÍ se añade de verdad al carrito (lo confirma una
     * consulta aparte), pero la respuesta de ESA petición concreta viene
     * a veces completamente VACÍA (probablemente el mismo aviso de PHP
     * del tema, "Undefined array key text", esta vez fatal, al intentar
     * montar el HTML de la línea de producto para meterlo en el JSON de
     * respuesta). Intentar leer esa respuesta directamente hacía que
     * mostrásemos "no se ha podido añadir" aunque sí se hubiera añadido.
     *
     * SOLUCIÓN: dejamos de fiarnos de la respuesta de "add=1" por
     * completo. Tras esa petición (que dispara el alta real), hacemos
     * una SEGUNDA petición con "ajax=1"+"action=update" -- esta sí
     * devuelve JSON completo y fiable siempre (comprobado) -- y
     * comparamos el nº de artículos del carrito ANTES y DESPUÉS para
     * saber de verdad si se ha añadido, en vez de fiarnos del campo
     * "success" (que esa consulta devuelve como true incluso cuando no
     * hay ningún cambio real, así que tampoco sirve por sí solo).
     *************************************************/
    function readCartCountFromDom() {
        const el = document.querySelector('.cart-products-count');
        if (!el) return null;
        const n = parseInt(el.textContent.replace(/[^\d]/g, ''), 10);
        return isNaN(n) ? null : n;
    }

    // Solo CONSULTA el estado del carrito (totales, nº de artículos...),
    // sin añadir nada -- a diferencia de "add=1", esta variante
    // ("action=update") siempre ha devuelto JSON completo y válido en
    // las pruebas en vivo, así que es la que usamos como fuente fiable.
    function fetchCartState(mainForm) {
        const fd = new FormData(mainForm);
        fd.append('ajax', '1');
        fd.append('action', 'update');

        return fetch(mainForm.action, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
            .then(function (resp) { return resp.text(); })
            .then(function (text) { return parseAddToCartResponse(text); })
            .catch(function (e) {
                console.log("🟥 Error de red al consultar el estado del carrito:", e);
                return { success: false };
            });
    }

    // Por si acaso ALGUNA vez la respuesta sí trae JSON pero con basura
    // (avisos de PHP) delante -- rescatamos el fragmento entre la primera
    // "{" y la última "}" antes de rendirnos.
    function parseAddToCartResponse(text) {
        try {
            return JSON.parse(text);
        } catch (e) {
            const start = text.indexOf('{');
            const end = text.lastIndexOf('}');
            if (start !== -1 && end > start) {
                try {
                    const data = JSON.parse(text.slice(start, end + 1));
                    console.log("🟨 La respuesta traía texto extra (aviso PHP del tema) antes del JSON; se ha podido rescatar igualmente.");
                    return data;
                } catch (e2) {
                    // sigue sin poder parsearse, caemos al aviso de abajo
                }
            }
            console.log("🟨 La respuesta del carrito no es JSON válido (puede ser normal, ver comentario junto a addMainFormToCartViaAjax):", text.slice(0, 300));
            return { success: false };
        }
    }

    function addMainFormToCartViaAjax(mainForm) {
        const countBefore = readCartCountFromDom();

        const fd = new FormData(mainForm);
        fd.append('ajax', '1');
        fd.append('add', '1');

        return fetch(mainForm.action, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
            .catch(function (e) {
                console.log("🟨 La petición de añadir dio un error de red (puede que aun así se haya añadido, lo comprobamos aparte):", e);
            })
            .then(function () { return fetchCartState(mainForm); })
            .then(function (data) {
                const countAfter = data && data.cart && typeof data.cart.products_count !== 'undefined'
                    ? data.cart.products_count
                    : null;
                const added = (countBefore === null || countAfter === null)
                    ? !!(data && data.success)
                    : (countAfter > countBefore);
                console.log("🛒 Comprobación real de añadido -- artículos antes/después:", countBefore, countAfter, "→", added);
                return Object.assign({}, data, { success: added });
            });
    }

    function updateCartCountFromAjax(data) {
        // El nº de artículos viene anidado en data.cart.products_count (no
        // en data.products_count directamente) -- comprobado en vivo con la
        // respuesta real del servidor.
        const count = data && data.cart && typeof data.cart.products_count !== 'undefined'
            ? data.cart.products_count
            : null;
        if (count === null) return;
        document.querySelectorAll('.cart-products-count').forEach(function (el) {
            el.textContent = '(' + count + ')';
        });
    }

    function showAddToCartError() {
        // Caja propia (#pc-cart-error-message), separada de la de mínimo de
        // unidades (#pc-error-message) -- así no nos pisamos el texto ni el
        // <span> que showMinError()/hideMinError() esperan encontrar ahí.
        const box = document.getElementById('pc-cart-error-message');
        if (box) box.style.display = 'block';
    }

    function hideAddToCartError() {
        const box = document.getElementById('pc-cart-error-message');
        if (box) box.style.display = 'none';
    }

    // Guardar la personalización (con archivo adjunto) más añadir al
    // carrito de verdad puede tardar varios segundos en total -- lo
    // normal es 2-5s, comprobado en vivo. Sin ningún indicador, el botón
    // se queda con su aspecto normal todo ese rato y parece que no ha
    // pasado nada; deshabilitarlo y cambiar su texto mientras tanto deja
    // claro que está trabajando y evita además que un doble clic dispare
    // dos altas seguidas.
    function setAddToCartButtonLoading(isLoading) {
        const btn = document.getElementById('pc-add-to-cart-btn');
        if (!btn) return;
        if (isLoading) {
            if (!btn.dataset.originalText) btn.dataset.originalText = btn.textContent;
            btn.textContent = 'Añadiendo...';
            btn.disabled = true;
        } else {
            if (btn.dataset.originalText) btn.textContent = btn.dataset.originalText;
            btn.disabled = false;
        }
    }

    function performAddToCart() {
        // Defensa extra: justo antes de guardar/añadir al carrito,
        // si por cualquier motivo (re-render de CE, cambio rápido de
        // cantidad, etc.) el <input type="file"> se quedó vacío pero
        // SÍ teníamos un archivo guardado en memoria, lo recuperamos
        // aquí mismo. Esto es lo último que se ejecuta antes de leer
        // el FormData real en saveCustomizationViaFetch, así que es el
        // punto más fiable para evitar líneas de carrito "huérfanas"
        // (sin personalización) en secuencias muy rápidas.
        restoreSelectedFileIfLost();

        const saveBtn = document.querySelector('button[name="submitCustomizedData"]');
        const ceForm = saveBtn ? saveBtn.closest('form') : null;
        const mainForm = getMainForm();

        if (!mainForm) {
            console.log("🟥 No se encontró el formulario nativo #add-to-cart-or-refresh -- no se puede añadir al carrito");
            return false;
        }

        ensureQtyFieldOnForm(mainForm);
        hideAddToCartError();
        setAddToCartButtonLoading(true);

        console.log("🛒 Añadiendo al carrito con qty =", getQty());

        const savePromise = ceForm
            ? saveCustomizationViaFetch(ceForm, saveBtn)
            : Promise.resolve();

        savePromise
            .then(function () { return addMainFormToCartViaAjax(mainForm); })
            .then(function (data) {
                setAddToCartButtonLoading(false);
                if (data && data.success) {
                    console.log("✅ Producto añadido al carrito de verdad:", data);
                    updateCartCountFromAjax(data);
                    showFallbackAddedToCartModal(data);
                } else {
                    console.log("🟥 El servidor no pudo añadir el producto al carrito:", data);
                    showAddToCartError();
                }
            })
            .catch(function (e) {
                setAddToCartButtonLoading(false);
                console.log("🟥 Error inesperado al añadir al carrito:", e);
                showAddToCartError();
            });

        return true;
    }

    /*************************************************
     * MODAL PROPIO DE "PRODUCTO AÑADIDO AL CARRITO"
     * Se muestra solo cuando el fetch() de addMainFormToCartViaAjax
     * confirma con success:true que el servidor ha añadido el producto
     * de verdad (ver performAddToCart). Si se le pasan los datos de esa
     * respuesta AJAX, se usan esos valores reales (cantidad de
     * artículos, etc.) en vez de los leídos/adivinados de la página.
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
     * llamada AJAX de "añadir al carrito". Ahora que nosotros mismos
     * hacemos esa misma llamada AJAX (addMainFormToCartViaAjax), este
     * modal reproduce el mismo aspecto (foto, nombre, talla/color,
     * cantidad, precio, mismos dos botones) usando, siempre que estén
     * disponibles, los datos REALES de la respuesta del servidor
     * (ajaxData) en vez de datos leídos/adivinados de la página --
     * más fiables porque son justo lo que el servidor acaba de guardar.
     *************************************************/
    function showFallbackAddedToCartModal(ajaxData) {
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

        // Preferimos el total real que acaba de devolver el servidor
        // (ajaxData.cart.totals.total_including_tax.value) sobre el precio
        // pintado en la ficha -- ese último es solo el precio unitario con
        // el extra de la técnica, no el subtotal real del carrito.
        const ajaxTotal = ajaxData
            && ajaxData.cart
            && ajaxData.cart.totals
            && ajaxData.cart.totals.total_including_tax
            && ajaxData.cart.totals.total_including_tax.value;
        const priceEl = document.querySelector('[data-az-price-incl]');
        const priceText = ajaxTotal || (priceEl ? priceEl.textContent.trim() : '');

        const ajaxCount = ajaxData && typeof ajaxData.products_count !== 'undefined'
            ? String(ajaxData.products_count)
            : null;
        const countEl = document.querySelector('.cart-products-count');
        const countText = ajaxCount !== null
            ? ajaxCount
            : (countEl ? countEl.textContent.replace(/[()]/g, '').trim() : '');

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
        // Este botón NO añade nada al carrito -- eso solo pasa al pulsar
        // "Añadir al carrito" (más abajo). Por eso este handler SIEMPRE
        // cancela el envío nativo del formulario (si no, navegaría la
        // página entera).
        //
        // HISTORIAL: antes este botón NO guardaba nada de verdad -- solo
        // mostraba un modal de "guardado correctamente" (el guardado real
        // se dejaba para el momento de pulsar "Añadir al carrito"). Eso
        // era engañoso: si el cliente confiaba en ese mensaje y no volvía
        // a pulsar "Añadir al carrito" enseguida (por ejemplo, si recarga
        // la página o vuelve más tarde), el archivo adjunto -- que solo
        // vive en memoria del navegador, nunca en el propio campo -- se
        // perdía sin remedio, aunque el aviso le hubiera dicho que ya
        // estaba guardado. Ahora este botón SÍ guarda de verdad (mismo
        // saveCustomizationViaFetch que usa "Añadir al carrito"), y el
        // modal de confirmación solo aparece cuando el guardado ha
        // terminado.
        document.addEventListener('click', function (e) {
            const saveBtn = e.target.closest('button[name="submitCustomizedData"]');
            if (!saveBtn) return;

            console.log("💾 Click en Guardar personalización");

            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();

            if (saveBtn.dataset.pcSaving === '1') return; // evita doble envío mientras guarda

            // Por si el formulario nativo tiene además un input[name="qty"]
            // interno (oculto) distinto del spinner visible de Elementor,
            // mantenemos ambos sincronizados.
            setQty(getQty());
            persistCurrentSelection();

            if (!validateMinQuantity()) {
                console.log("🟥 Bloqueado: cantidad insuficiente para la técnica seleccionada");
                return;
            }

            const ceForm = saveBtn.closest('form');
            saveBtn.dataset.pcSaving = '1';
            if (!saveBtn.dataset.originalText) saveBtn.dataset.originalText = saveBtn.textContent;
            saveBtn.textContent = 'Guardando...';
            saveBtn.disabled = true;

            saveCustomizationViaFetch(ceForm, saveBtn).then(function () {
                saveBtn.textContent = saveBtn.dataset.originalText;
                saveBtn.disabled = false;
                delete saveBtn.dataset.pcSaving;
                showSavedConfirmationModal();
            });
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
