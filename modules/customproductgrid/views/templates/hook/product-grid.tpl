{if isset($custom_grid_images) && $custom_grid_images}
<div class="custom-product-images-grid-wrap js-cpg-wrap" style="--cpg-ratio: {$custom_grid_ratio|escape:'html':'UTF-8'};">
    <div class="custom-product-images-grid js-cpg-grid{if $custom_grid_count == 1} is-single{/if}" data-alt="{$product_name|escape:'html':'UTF-8' nofilter}" data-shown="{foreach from=$custom_grid_images item=item name=ids}{$item.key}{if !$smarty.foreach.ids.last},{/if}{/foreach}">
        {foreach from=$custom_grid_images item=item name=cpg}
            {if $item.type == 'video'}
                <div class="grid-image-item grid-video-item{if $item.fit == 'contain'} is-contain{/if}">
                    <video class="cpg-video" data-src="{$item.url|escape:'html':'UTF-8'}"{if $item.poster} poster="{$item.poster|escape:'html':'UTF-8'}"{/if} muted loop playsinline preload="none" tabindex="0" aria-label="{l s='Vídeo' mod='customproductgrid'}: {$product_name|escape:'html':'UTF-8' nofilter}"></video>
                    <span class="cpg-video-badge" aria-hidden="true"></span>
                </div>
            {else}
                <div class="grid-image-item">
                    <img src="{$item.url}" alt="{$product_name|escape:'html':'UTF-8' nofilter}"{if !$smarty.foreach.cpg.first} loading="lazy"{/if} class="img-fluid" tabindex="0" />
                </div>
            {/if}
        {/foreach}
    </div>
    <div class="cpg-dots js-cpg-dots" aria-hidden="true"></div>
    <script type="application/json" class="js-cpg-data">{$custom_grid_data nofilter}</script>
</div>

<style>
    /* ---------- Grid (escritorio) ---------- */
    .custom-product-images-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        transition: opacity .2s ease;
    }
    .custom-product-images-grid.is-single {
        grid-template-columns: repeat(1, 1fr);
    }
    .custom-product-images-grid.is-changing {
        opacity: .3;
    }
    .grid-image-item img {
        width: 100%;
        height: auto;
        display: block;
        object-fit: cover;
        border-radius: 0px;
        cursor: zoom-in;
    }
    .grid-video-item {
        position: relative;
    }
    .grid-video-item video {
        width: 100%;
        height: auto;
        aspect-ratio: var(--cpg-ratio, 1 / 1);
        display: block;
        object-fit: cover;
        background: #f4f4f4;
        cursor: zoom-in;
    }
    .grid-video-item.is-contain video {
        background: #fff;
        object-fit: cover;
        background: #fff;
        height: 100%;
    }
      @media (max-width: 767px) {
        .grid-video-item video,
        .grid-video-item.is-contain video {
            object-fit: contain;
        }
      }
    .cpg-video-badge {
        position: absolute;
        left: 12px;
        bottom: 12px;
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: rgba(0, 0, 0, .45);
        pointer-events: none;
    }
    .cpg-video-badge::after {
        content: "";
        position: absolute;
        top: 50%;
        left: 50%;
        margin: -7px 0 0 -4px;
        border-style: solid;
        border-width: 7px 0 7px 12px;
        border-color: transparent transparent transparent #fff;
    }
    .cpg-dots {
        display: none;
    }

    /* ---------- Móvil: el grid pasa a slider con swipe ---------- */
    @media (max-width: 767px) {
        .custom-product-images-grid-wrap .custom-product-images-grid {
            display: flex;
            gap: 0;
            overflow-x: auto;
            overflow-y: hidden;
            scroll-snap-type: x mandatory;
            scroll-behavior: smooth;
            -webkit-overflow-scrolling: touch;
            overscroll-behavior-x: contain;
            scrollbar-width: none;
        }
        .custom-product-images-grid-wrap .custom-product-images-grid::-webkit-scrollbar {
            display: none;
        }
        .custom-product-images-grid-wrap .custom-product-images-grid .grid-image-item {
            flex: 0 0 100%;
            scroll-snap-align: start;
            scroll-snap-stop: always;
        }
        .cpg-dots {
            display: flex;
            justify-content: center;
            gap: 8px;
            padding: 12px 0 4px;
        }
        .cpg-dots:empty {
            display: none;
        }
        .cpg-dots span {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #c8c8c8;
            transition: background .2s, transform .2s;
            cursor: pointer;
        }
        .cpg-dots span.is-active {
            background: #1a1a1a;
            transform: scale(1.25);
        }
    }

    /* ---------- Visor ampliado (lightbox) ---------- */
    .cpg-lightbox {
        position: fixed;
        inset: 0;
        z-index: 100000;
        display: none;
        background: #fff;
    }
    .cpg-lightbox.is-open {
        display: block;
    }
    .cpg-lb-track {
        display: flex;
        width: 100%;
        height: 100%;
        overflow-x: auto;
        overflow-y: hidden;
        scroll-snap-type: x mandatory;
        overscroll-behavior: contain;
        scrollbar-width: none;
    }
    .cpg-lb-track::-webkit-scrollbar {
        display: none;
    }
    .cpg-lb-slide {
        flex: 0 0 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 56px 64px;
        box-sizing: border-box;
        scroll-snap-align: center;
        scroll-snap-stop: always;
    }
    .cpg-lb-slide img,
    .cpg-lb-slide video {
        max-width: 100%;
        max-height: 100%;
        width: auto;
        height: auto;
        object-fit: contain;
        user-select: none;
        -webkit-user-drag: none;
    }
    .cpg-lightbox button {
        position: absolute;
        z-index: 2;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 48px;
        padding: 0;
        margin: 0;
        border: 0;
        border-radius: 50%;
        background: rgba(0, 0, 0, .06);
        color: #1a1a1a;
        font: 300 32px/1 Arial, sans-serif;
        cursor: pointer;
        transition: background .2s;
    }
    .cpg-lightbox button:hover,
    .cpg-lightbox button:focus-visible {
        background: rgba(0, 0, 0, .14);
        outline: none;
    }
    .cpg-lb-close {
        top: 12px;
        right: 12px;
    }
    .cpg-lb-prev,
    .cpg-lb-next {
        top: 50%;
        transform: translateY(-50%);
    }
    .cpg-lb-prev { left: 12px; }
    .cpg-lb-next { right: 12px; }
    .cpg-lightbox.is-single .cpg-lb-prev,
    .cpg-lightbox.is-single .cpg-lb-next,
    .cpg-lightbox.is-single .cpg-lb-counter {
        display: none;
    }
    .cpg-lb-counter {
        position: absolute;
        bottom: 16px;
        left: 50%;
        transform: translateX(-50%);
        font: 14px/1 Arial, sans-serif;
        color: #555;
        letter-spacing: .05em;
    }
    @media (max-width: 767px) {
        .cpg-lb-slide { padding: 56px 0; }
        .cpg-lb-prev, .cpg-lb-next { display: none; } /* En móvil se navega con swipe */
    }
</style>

{* Comportamiento:
   - Cambio de imágenes al seleccionar una combinación (color, talla...).
   - Puntos de paginación del slider en móvil.
   - Visor ampliado con slider al pulsar una imagen o vídeo.
   - Vídeos: se cargan al acercarse a la pantalla y solo se reproducen (sin sonido, en bucle) mientras se ven.
   Creative Elements puede sustituir el grid por uno nuevo tras cada cambio,
   así que nunca se guarda una referencia fija: siempre se busca el grid actual. *}
<script>
{literal}
(function () {
    if (window.cpgInitialized) { return; }
    window.cpgInitialized = true;

    var desiredIpa = 0; // Última combinación elegida por el usuario

    /* ================= Datos y combinaciones ================= */

    function getData(wrap) {
        if (!wrap.cpgData) {
            var el = wrap.querySelector('.js-cpg-data');
            try { wrap.cpgData = el ? JSON.parse(el.textContent) : null; } catch (e) { wrap.cpgData = null; }
        }
        return wrap.cpgData;
    }

    function imagesFor(data, ipa) {
        var combo = data.combinations[ipa];
        var ids = combo && combo.images && combo.images.length ? combo.images : null;
        if (!ids) { return data.images; }
        var list = data.images.filter(function (img) { return ids.indexOf(img.id) !== -1; });
        return list.length ? list : data.images;
    }

    // Un vídeo sin atributos sale siempre; con atributos, la combinación debe tener
    // en cada grupo marcado (Color, Talla...) uno de los valores marcados.
    function videoMatches(video, attrs) {
        var groups = video.groups || {};
        return Object.keys(groups).every(function (g) {
            return attrs[g] != null && groups[g].indexOf(attrs[g]) !== -1;
        });
    }

    // Imágenes de la combinación + vídeos insertados en su posición (misma lógica que buildMedia() en PHP)
    function mediaFor(data, ipa) {
        var list = imagesFor(data, ipa).map(function (img) {
            return { type: 'image', key: String(img.id), url: img.url };
        });
        var combo = data.combinations[ipa];
        var attrs = combo && combo.attributes ? combo.attributes : {};
        (data.videos || []).filter(function (v) { return videoMatches(v, attrs); }).forEach(function (v) {
            var index = Math.max(0, Math.min(list.length, (v.position || 1) - 1));
            list.splice(index, 0, { type: 'video', key: 'v' + v.id, url: v.url, poster: v.poster, fit: v.fit });
        });
        return list;
    }

    function renderGrid(wrap, ipa, animate) {
        var data = getData(wrap);
        var grid = wrap.querySelector('.js-cpg-grid');
        if (!data || !grid || !data.combinations[ipa]) { return; }

        var list = mediaFor(data, ipa);
        var key = list.map(function (i) { return i.key; }).join(',');
        if (grid.getAttribute('data-shown') === key) { return; } // Ya muestra esas imágenes
        grid.setAttribute('data-shown', key);

        var alt = grid.getAttribute('data-alt') || '';
        var paint = function () {
            grid.innerHTML = '';
            list.forEach(function (media, index) {
                var item = document.createElement('div');
                item.className = 'grid-image-item';
                var el;
                if (media.type === 'video') {
                    item.className += ' grid-video-item' + (media.fit === 'contain' ? ' is-contain' : '');
                    el = createVideo(media.url, media.poster, false);
                    el.className = 'cpg-video';
                    el.setAttribute('aria-label', 'Vídeo: ' + alt);
                    item.appendChild(el);
                    var badge = document.createElement('span');
                    badge.className = 'cpg-video-badge';
                    badge.setAttribute('aria-hidden', 'true');
                    item.appendChild(badge);
                } else {
                    el = document.createElement('img');
                    el.src = media.url;
                    el.alt = alt;
                    el.className = 'img-fluid';
                    if (index > 0) { el.loading = 'lazy'; }
                    item.appendChild(el);
                }
                el.tabIndex = 0;
                grid.appendChild(item);
            });
            grid.scrollLeft = 0;
            grid.classList.remove('is-changing');
            enhance(wrap, true);
        };

        if (animate) {
            grid.classList.add('is-changing');
            setTimeout(paint, 150);
        } else {
            paint();
        }
    }

    function applyAll(animate) {
        if (!desiredIpa) { return; }
        document.querySelectorAll('.js-cpg-wrap').forEach(function (wrap) {
            renderGrid(wrap, desiredIpa, animate);
        });
    }

    // Grupo de atributo a partir del name="group[ID]" (selector nativo o selector a medida)
    function groupOf(el) {
        var m = el && el.name ? el.name.match(/^group\[(\d+)\]$/) : null;
        return m ? m[1] : null;
    }

    // Combinación que coincide con los atributos seleccionados
    function combinationFromSelection() {
        var wrap = document.querySelector('.js-cpg-wrap');
        var data = wrap ? getData(wrap) : null;
        if (!data) { return 0; }

        var selected = {};
        document.querySelectorAll('[name^="group["]').forEach(function (el) {
            var group = groupOf(el);
            if (!group) { return; }
            if ((el.type === 'radio' || el.type === 'checkbox') && !el.checked) { return; }
            if (el.value) { selected[group] = parseInt(el.value, 10); }
        });
        var groups = Object.keys(selected);
        if (!groups.length) { return 0; }

        for (var ipa in data.combinations) {
            var attrs = data.combinations[ipa].attributes;
            if (groups.every(function (g) { return attrs[g] === selected[g]; })) {
                return parseInt(ipa, 10);
            }
        }
        return 0;
    }

    /* ================= Vídeos ================= */

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function createVideo(src, poster, inLightbox) {
        var v = document.createElement('video');
        v.muted = true;
        v.setAttribute('muted', '');
        v.loop = true;
        v.playsInline = true;
        v.setAttribute('playsinline', '');
        if (poster) { v.poster = poster; }
        if (inLightbox) {
            v.controls = true;
            v.preload = 'metadata';
            v.src = src;
        } else {
            v.preload = 'none';
            v.setAttribute('data-src', src); // Se carga al acercarse a la pantalla
        }
        return v;
    }

    function loadVideo(v) {
        var src = v.getAttribute('data-src');
        if (src && !v.getAttribute('src')) {
            v.preload = 'metadata';
            v.src = src;
        }
    }

    function playVideo(v) {
        if (reduceMotion) { return; }
        loadVideo(v);
        if (v.paused) {
            var p = v.play();
            if (p && p.catch) { p.catch(function () {}); }
        }
    }

    // Carga los vídeos del grid cuando el grid se acerca a la pantalla
    var loadObserver = window.IntersectionObserver ? new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) { return; }
            entry.target.querySelectorAll('video').forEach(loadVideo);
            loadObserver.unobserve(entry.target);
        });
    }, { rootMargin: '300px 0px' }) : null;

    // Reproduce solo los vídeos visibles (también en el slider móvil) y pausa el resto
    var playObserver = window.IntersectionObserver ? new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) { playVideo(entry.target); }
            else if (!entry.target.paused) { entry.target.pause(); }
        });
    }, { threshold: 0.35 }) : null;

    function setupVideos(wrap) {
        var grid = wrap.querySelector('.js-cpg-grid');
        if (!grid) { return; }
        if (loadObserver && !grid.cpgLoadObserved) {
            grid.cpgLoadObserved = true;
            loadObserver.observe(grid);
        }
        grid.querySelectorAll('video').forEach(function (v) {
            if (v.cpgObserved) { return; }
            v.cpgObserved = true;
            v.muted = true;
            if (playObserver) { playObserver.observe(v); }
            else { loadVideo(v); playVideo(v); }
        });
    }

    /* ================= Grid: 1 columna + puntos del slider móvil ================= */

    function currentIndex(scroller) {
        var w = scroller.clientWidth || 1;
        return Math.round(scroller.scrollLeft / w);
    }

    function enhance(wrap, force) {
        var grid = wrap.querySelector('.js-cpg-grid');
        var dots = wrap.querySelector('.js-cpg-dots');
        if (!grid) { return; }

        var count = grid.children.length;
        grid.classList.toggle('is-single', count === 1);
        setupVideos(wrap);

        if (!dots) { return; }
        if (force || dots.children.length !== (count > 1 ? count : 0)) {
            dots.innerHTML = '';
            if (count > 1) {
                for (var i = 0; i < count; i++) {
                    var dot = document.createElement('span');
                    dot.setAttribute('data-index', i);
                    if (i === 0) { dot.className = 'is-active'; }
                    dots.appendChild(dot);
                }
            }
        }

        if (!grid.cpgScrollBound) {
            grid.cpgScrollBound = true;
            grid.addEventListener('scroll', function () {
                var d = wrap.querySelector('.js-cpg-dots');
                if (!d) { return; }
                var idx = currentIndex(grid);
                Array.prototype.forEach.call(d.children, function (el, i) {
                    el.classList.toggle('is-active', i === idx);
                });
            }, { passive: true });
        }
    }

    function enhanceAll() {
        document.querySelectorAll('.js-cpg-wrap').forEach(function (wrap) { enhance(wrap, false); });
    }

    /* ================= Visor ampliado (lightbox) ================= */

    var lb = null;

    function buildLightbox() {
        if (lb) { return lb; }
        var root = document.createElement('div');
        root.className = 'cpg-lightbox';
        root.setAttribute('role', 'dialog');
        root.setAttribute('aria-modal', 'true');
        root.setAttribute('aria-label', 'Imágenes del producto');
        root.innerHTML =
            '<button type="button" class="cpg-lb-close" aria-label="Cerrar">&times;</button>' +
            '<button type="button" class="cpg-lb-prev" aria-label="Anterior">&#8249;</button>' +
            '<div class="cpg-lb-track"></div>' +
            '<button type="button" class="cpg-lb-next" aria-label="Siguiente">&#8250;</button>' +
            '<div class="cpg-lb-counter"></div>';
        document.body.appendChild(root);

        lb = {
            root: root,
            track: root.querySelector('.cpg-lb-track'),
            counter: root.querySelector('.cpg-lb-counter'),
            total: 0,
            lastFocus: null
        };

        root.querySelector('.cpg-lb-close').addEventListener('click', closeLightbox);
        root.querySelector('.cpg-lb-prev').addEventListener('click', function () { go(-1); });
        root.querySelector('.cpg-lb-next').addEventListener('click', function () { go(1); });

        // Cerrar al pulsar fuera de la imagen o el vídeo
        lb.track.addEventListener('click', function (e) {
            if (e.target.tagName !== 'IMG' && e.target.tagName !== 'VIDEO') { closeLightbox(); }
        });

        lb.track.addEventListener('scroll', updateCounter, { passive: true });

        document.addEventListener('keydown', function (e) {
            if (!lb.root.classList.contains('is-open')) { return; }
            if (e.key === 'Escape') { closeLightbox(); }
            else if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); }
            else if (e.key === 'ArrowRight') { e.preventDefault(); go(1); }
        });

        return lb;
    }

    function updateCounter() {
        if (!lb || !lb.total) { return; }
        var idx = currentIndex(lb.track);
        lb.counter.textContent = (idx + 1) + ' / ' + lb.total;

        // Solo suena/se reproduce el vídeo de la diapositiva visible
        Array.prototype.forEach.call(lb.track.children, function (slide, i) {
            var v = slide.querySelector('video');
            if (!v) { return; }
            if (i === idx) {
                if (v.paused && !v.cpgUserPaused) { var p = v.play(); if (p && p.catch) { p.catch(function () {}); } }
            } else {
                v.cpgVisible = false; // Pausa automática: no cuenta como pausa del usuario
                if (!v.paused) { v.pause(); }
            }
        });
    }

    function scrollToIndex(index, smooth) {
        var w = lb.track.clientWidth;
        if (smooth && 'scrollBehavior' in document.documentElement.style) {
            lb.track.scrollTo({ left: index * w, behavior: 'smooth' });
        } else {
            lb.track.scrollLeft = index * w;
        }
    }

    function go(step) {
        if (!lb || lb.total < 2) { return; }
        var next = (currentIndex(lb.track) + step + lb.total) % lb.total; // Vuelve al principio/final
        scrollToIndex(next, true);
    }

    function openLightbox(items, index, alt) {
        buildLightbox();
        lb.total = items.length;
        lb.track.innerHTML = '';
        items.forEach(function (media) {
            var slide = document.createElement('div');
            slide.className = 'cpg-lb-slide';
            var el;
            if (media.type === 'video') {
                el = createVideo(media.src, media.poster, true);
                el.setAttribute('aria-label', 'Vídeo: ' + (alt || ''));
                // Si el usuario lo pausa, no se vuelve a reproducir solo al hacer scroll
                el.addEventListener('pause', function () { if (lb.root.classList.contains('is-open') && el.cpgVisible) { el.cpgUserPaused = true; } });
                el.addEventListener('play', function () { el.cpgUserPaused = false; el.cpgVisible = true; });
            } else {
                el = document.createElement('img');
                el.src = media.src;
                el.alt = alt || '';
            }
            el.draggable = false;
            slide.appendChild(el);
            lb.track.appendChild(slide);
        });

        lb.root.classList.toggle('is-single', lb.total < 2);
        lb.lastFocus = document.activeElement;
        lb.root.classList.add('is-open');
        document.documentElement.style.overflow = 'hidden';

        // Posicionar en la imagen pulsada una vez visible
        requestAnimationFrame(function () {
            scrollToIndex(index, false);
            updateCounter();
            lb.root.querySelector('.cpg-lb-close').focus({ preventScroll: true });
        });
    }

    function closeLightbox() {
        if (!lb) { return; }
        lb.root.classList.remove('is-open');
        document.documentElement.style.overflow = '';
        lb.track.innerHTML = '';
        if (lb.lastFocus && lb.lastFocus.focus) { lb.lastFocus.focus({ preventScroll: true }); }
    }

    function openFromImage(el) {
        var grid = el.closest('.js-cpg-grid');
        if (!grid) { return; }
        var nodes = Array.prototype.slice.call(grid.querySelectorAll('img, video'));
        var items = nodes.map(function (n) {
            if (n.tagName === 'VIDEO') {
                return { type: 'video', src: n.getAttribute('data-src') || n.currentSrc || n.src, poster: n.getAttribute('poster') || '' };
            }
            return { type: 'image', src: n.currentSrc || n.src };
        });
        openLightbox(items, Math.max(0, nodes.indexOf(el)), grid.getAttribute('data-alt'));
    }

    /* ================= Inicialización ================= */

    function init() {
        enhanceAll();

        // Abrir el visor al pulsar una imagen del grid (delegado: sirve aunque el grid se sustituya)
        document.addEventListener('click', function (e) {
            var img = e.target.closest ? e.target.closest('.js-cpg-grid img, .js-cpg-grid video') : null;
            if (img) { e.preventDefault(); openFromImage(img); return; }

            var dot = e.target.closest ? e.target.closest('.js-cpg-dots span') : null;
            if (dot) {
                var grid = dot.closest('.js-cpg-wrap').querySelector('.js-cpg-grid');
                var i = parseInt(dot.getAttribute('data-index'), 10) || 0;
                grid.scrollTo({ left: i * grid.clientWidth, behavior: 'smooth' });
            }
        });

        document.addEventListener('keydown', function (e) {
            if ((e.key === 'Enter' || e.key === ' ') && e.target.matches && e.target.matches('.js-cpg-grid img, .js-cpg-grid video')) {
                e.preventDefault();
                openFromImage(e.target);
            }
        });

        // 1) Cambio inmediato al pulsar un color/atributo
        document.addEventListener('change', function (e) {
            if (groupOf(e.target)) {
                var ipa = combinationFromSelection();
                if (ipa) { desiredIpa = ipa; applyAll(true); }
            }
        });

        // 2) Evento nativo de PrestaShop tras actualizar la combinación
        if (window.prestashop && typeof window.prestashop.on === 'function') {
            window.prestashop.on('updatedProduct', function (event) {
                var ipa = event && parseInt(event.id_product_attribute, 10);
                if (ipa) { desiredIpa = ipa; }
                applyAll(false);
                setTimeout(function () { applyAll(false); enhanceAll(); }, 300);
            });
        }

        // 3) Si se inserta un grid nuevo en la página (Creative Elements), se le aplica la combinación elegida
        if (window.MutationObserver) {
            new MutationObserver(function (mutations) {
                for (var i = 0; i < mutations.length; i++) {
                    var nodes = mutations[i].addedNodes;
                    for (var j = 0; j < nodes.length; j++) {
                        var n = nodes[j];
                        if (n.nodeType === 1 && (n.matches('.js-cpg-wrap') || n.querySelector('.js-cpg-wrap'))) {
                            applyAll(false);
                            enhanceAll();
                            return;
                        }
                    }
                }
            }).observe(document.body, { childList: true, subtree: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
{/literal}
</script>
{else}
    <p>{l s='No hay imágenes disponibles para este producto.' mod='customproductgrid'}</p>
{/if}
