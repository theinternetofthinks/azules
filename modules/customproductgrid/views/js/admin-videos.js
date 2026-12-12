/**
 * Panel de vídeos del módulo customproductgrid en la ficha de producto (pestaña Módulos).
 * El hook solo imprime la configuración como texto ("CPG_CONFIG::{json}::CPG_END");
 * este script la localiza, la sustituye por el panel y guarda todo por AJAX.
 * No usa <form> ni atributos name: así no añade campos al formulario del producto.
 */
(function () {
    var START = 'CPG_CONFIG::';
    var END = '::CPG_END';

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function formatSize(bytes) {
        if (!bytes) { return ''; }
        return bytes > 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.round(bytes / 1024) + ' KB';
    }

    /* ---------- Localizar la configuración impresa por el hook ---------- */

    function textNodesWith(needle) {
        var found = [];
        var walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, {
            acceptNode: function (n) {
                var parent = n.parentNode;
                if (!parent || parent.tagName === 'SCRIPT' || parent.tagName === 'TEXTAREA') { return NodeFilter.FILTER_SKIP; }
                return n.nodeValue && n.nodeValue.indexOf(needle) !== -1 ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_SKIP;
            }
        });
        var n;
        while ((n = walker.nextNode())) { found.push(n); }
        return found;
    }

    // Devuelve true si ha montado algún panel
    function scan() {
        var built = false;
        textNodesWith(START).forEach(function (node) {
            var text = node.nodeValue;
            var a = text.indexOf(START);
            var b = text.indexOf(END, a);
            if (b === -1) { return; }
            var cfg;
            try { cfg = JSON.parse(text.slice(a + START.length, b)); } catch (e) { cfg = null; }

            // Se sustituye solo el texto de la configuración, nunca el contenedor de PrestaShop
            var root = document.createElement('div');
            root.className = 'cpg-admin';
            node.parentNode.insertBefore(root, node);
            node.parentNode.removeChild(node);
            if (cfg) { buildPanel(root, cfg); built = true; }
        });

        if (built) {
            textNodesWith('Cargando el panel de vídeos').forEach(function (node) {
                node.parentNode.removeChild(node);
            });
        }
        return built;
    }

    /* ---------- Panel ---------- */

    function buildPanel(root, cfg) {
        var ID_PRODUCT = parseInt(cfg.id_product, 10) || 0;
        var AJAX_URL = cfg.ajax_url;
        var GROUPS = cfg.groups || [];
        var videos = cfg.videos || [];

        var $ = function (sel, ctx) { return (ctx || root).querySelector(sel); };
        var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || root).querySelectorAll(sel)); };

        if (!ID_PRODUCT) {
            root.innerHTML = '<h3 class="cpg-admin-title">Vídeos en el grid de imágenes</h3>' +
                '<div class="alert alert-info">Guarda el producto primero para poder añadirle vídeos.</div>';
            return;
        }

        root.innerHTML =
            '<h3 class="cpg-admin-title">Vídeos en el grid de imágenes</h3>' +
            '<p class="cpg-help">Los vídeos se guardan en tu servidor, en <code>' + esc(cfg.video_path) + '</code>, ' +
            'y se muestran en el grid sin sonido, en bucle y solo cuando están a la vista. ' +
            'Formatos: <strong>MP4 (H.264)</strong> o <strong>WebM</strong>. ' +
            'Límite de subida del servidor: <strong>' + esc(cfg.upload_max) + '</strong> (post_max_size ' + esc(cfg.post_max) + ').</p>' +
            '<div class="cpg-box">' +
                '<h4>Añadir vídeo</h4>' +
                '<div class="cpg-row">' +
                    '<label class="cpg-radio"><input type="radio" class="js-cpg-mode" value="upload" checked> Subir archivo</label>' +
                    '<label class="cpg-radio"><input type="radio" class="js-cpg-mode" value="import"> Importar desde URL</label>' +
                '</div>' +
                '<div class="cpg-row js-cpg-mode-upload">' +
                    '<label>Archivo de vídeo</label>' +
                    '<input type="file" class="form-control js-cpg-file" accept="video/mp4,video/webm,.mp4,.m4v,.webm">' +
                '</div>' +
                '<div class="cpg-row js-cpg-mode-import" hidden>' +
                    '<label>URL del vídeo</label>' +
                    '<input type="url" class="form-control js-cpg-url" placeholder="https://.../video.mp4">' +
                    '<small>Se descarga una copia en tu servidor; la URL original deja de usarse.</small>' +
                '</div>' +
                '<div class="cpg-grid2">' +
                    '<div class="cpg-row">' +
                        '<label>Posición en el grid</label>' +
                        '<input type="number" min="1" step="1" value="2" class="form-control js-cpg-position">' +
                        '<small>1 = primero, 2 = después de la primera foto…</small>' +
                    '</div>' +
                    '<div class="cpg-row">' +
                        '<label>Ajuste</label>' +
                        '<select class="form-control js-cpg-fit">' +
                            '<option value="cover">Recortar para igualar el tamaño de las fotos</option>' +
                            '<option value="contain">Mostrar completo (con bandas)</option>' +
                        '</select>' +
                    '</div>' +
                '</div>' +
                '<div class="cpg-row">' +
                    '<label>Portada (opcional)</label>' +
                    '<input type="file" class="form-control js-cpg-poster" accept="image/jpeg,image/png,image/webp">' +
                    '<small>Imagen que se ve mientras carga el vídeo.</small>' +
                '</div>' +
                '<div class="cpg-row">' +
                    '<label>Mostrar solo con</label>' +
                    '<div class="js-cpg-new-attrs"></div>' +
                '</div>' +
                '<div class="cpg-actions">' +
                    '<button type="button" class="btn btn-primary js-cpg-add">Añadir vídeo</button>' +
                    '<div class="cpg-progress js-cpg-progress" hidden><span></span></div>' +
                '</div>' +
                '<div class="cpg-msg js-cpg-msg" role="status"></div>' +
            '</div>' +
            '<div class="js-cpg-list"></div>';

        // Checkboxes de atributos (Color, Talla...) del producto
        function attrsHtml(selected) {
            if (!GROUPS.length) {
                return '<small>El producto no tiene combinaciones: el vídeo se mostrará siempre.</small>';
            }
            return GROUPS.map(function (g) {
                return '<div class="cpg-attr-group"><strong>' + esc(g.name) + ':</strong>' +
                    g.attributes.map(function (a) {
                        var on = selected.indexOf(a.id) !== -1 ? ' checked' : '';
                        return '<label class="cpg-attr"><input type="checkbox" class="js-cpg-attr" value="' + a.id + '"' + on + '> ' + esc(a.name) + '</label>';
                    }).join('') + '</div>';
            }).join('') + '<small>Sin marcar nada se muestra con todas las combinaciones. Ej.: marca solo el color Gris para que aparezca únicamente con ese color.</small>';
        }

        function checkedAttrs(ctx) {
            return $$('.js-cpg-attr', ctx).filter(function (c) { return c.checked; }).map(function (c) { return parseInt(c.value, 10); });
        }

        function attrNames(ids) {
            var names = [];
            GROUPS.forEach(function (g) {
                g.attributes.forEach(function (a) { if (ids.indexOf(a.id) !== -1) { names.push(g.name + ': ' + a.name); } });
            });
            return names.length ? names.join(', ') : 'Todas las combinaciones';
        }

        function message(text, ok) {
            var el = $('.js-cpg-msg');
            el.textContent = text || '';
            el.className = 'cpg-msg js-cpg-msg ' + (text ? (ok ? 'is-ok' : 'is-error') : '');
        }

        function renderList() {
            var list = $('.js-cpg-list');
            if (!videos.length) {
                list.innerHTML = '<p class="cpg-empty">Este producto aún no tiene vídeos.</p>';
                return;
            }
            list.innerHTML = '<h4>Vídeos del producto</h4>' + videos.map(function (v) {
                return '<div class="cpg-item' + (v.active ? '' : ' is-inactive') + '" data-id="' + v.id + '">' +
                    '<video src="' + esc(v.url) + '"' + (v.poster ? ' poster="' + esc(v.poster) + '"' : '') + ' muted playsinline controls preload="metadata"></video>' +
                    '<div>' +
                        '<div class="cpg-item-file">' + esc(v.file) + (v.size ? ' · ' + formatSize(v.size) : '') + ' · ' + esc(attrNames(v.attributes)) + '</div>' +
                        '<div class="cpg-item-fields">' +
                            '<div><label>Posición</label><input type="number" min="1" step="1" class="form-control js-cpg-i-position" value="' + v.position + '" style="max-width:90px"></div>' +
                            '<div><label>Ajuste</label><select class="form-control js-cpg-i-fit">' +
                                '<option value="cover"' + (v.fit === 'cover' ? ' selected' : '') + '>Recortar</option>' +
                                '<option value="contain"' + (v.fit === 'contain' ? ' selected' : '') + '>Completo</option>' +
                            '</select></div>' +
                            '<div><label class="cpg-attr"><input type="checkbox" class="js-cpg-i-active"' + (v.active ? ' checked' : '') + '> Activo</label></div>' +
                        '</div>' +
                        '<details><summary>Mostrar solo con…</summary><div style="padding-top:6px">' + attrsHtml(v.attributes) + '</div></details>' +
                        '<div class="cpg-item-buttons">' +
                            '<button type="button" class="btn btn-primary btn-sm js-cpg-save">Guardar cambios</button>' +
                            '<button type="button" class="btn btn-outline-danger btn-sm js-cpg-delete">Eliminar</button>' +
                        '</div>' +
                    '</div>' +
                '</div>';
            }).join('');
        }

        // Petición AJAX al controlador del módulo (XHR para mostrar el progreso de subida)
        function send(action, data, onProgress) {
            return new Promise(function (resolve) {
                var fd = data instanceof FormData ? data : new FormData();
                if (!(data instanceof FormData)) {
                    Object.keys(data || {}).forEach(function (k) {
                        if (Array.isArray(data[k])) { data[k].forEach(function (v) { fd.append(k + '[]', v); }); }
                        else { fd.append(k, data[k]); }
                    });
                }
                fd.append('id_product', ID_PRODUCT);

                var xhr = new XMLHttpRequest();
                xhr.open('POST', AJAX_URL + (AJAX_URL.indexOf('?') === -1 ? '?' : '&') + 'ajax=1&action=' + action);
                if (onProgress && xhr.upload) {
                    xhr.upload.onprogress = function (e) { if (e.lengthComputable) { onProgress(e.loaded / e.total); } };
                }
                xhr.onload = function () {
                    var res;
                    try { res = JSON.parse(xhr.responseText); } catch (e) {
                        res = { success: false, message: xhr.status === 413
                            ? 'El vídeo es demasiado grande para el servidor (error 413). Revisa client_max_body_size de nginx en Plesk.'
                            : 'Respuesta inesperada del servidor (HTTP ' + xhr.status + '): ' +
                              (xhr.responseText || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 300) };
                    }
                    if (res.videos) { videos = res.videos; renderList(); }
                    resolve(res);
                };
                xhr.onerror = function () { resolve({ success: false, message: 'Error de conexión.' }); };
                xhr.send(fd);
            });
        }

        /* ---------- Añadir ---------- */

        $('.js-cpg-new-attrs').innerHTML = attrsHtml([]);

        // Radios sin atributo name: se agrupan a mano
        $$('.js-cpg-mode').forEach(function (r) {
            r.addEventListener('change', function () {
                $$('.js-cpg-mode').forEach(function (o) { o.checked = o === r; });
                var imp = r.value === 'import';
                $('.js-cpg-mode-upload').hidden = imp;
                $('.js-cpg-mode-import').hidden = !imp;
            });
        });

        $('.js-cpg-add').addEventListener('click', function () {
            var btn = this;
            var mode = $$('.js-cpg-mode').filter(function (r) { return r.checked; })[0].value;
            var fd = new FormData();
            var action;

            if (mode === 'upload') {
                var file = $('.js-cpg-file').files[0];
                if (!file) { message('Selecciona un archivo de vídeo.', false); return; }
                fd.append('video', file);
                action = 'upload';
            } else {
                var url = $('.js-cpg-url').value.trim();
                if (!url) { message('Escribe la URL del vídeo.', false); return; }
                fd.append('url', url);
                action = 'import';
            }

            var poster = $('.js-cpg-poster').files[0];
            if (poster) { fd.append('poster', poster); }
            fd.append('position', $('.js-cpg-position').value || 1);
            fd.append('fit', $('.js-cpg-fit').value);
            checkedAttrs($('.js-cpg-new-attrs')).forEach(function (id) { fd.append('attributes[]', id); });

            var bar = $('.js-cpg-progress');
            btn.disabled = true;
            bar.hidden = false;
            bar.firstElementChild.style.width = mode === 'import' ? '100%' : '0';
            message(mode === 'import' ? 'Descargando el vídeo en el servidor…' : 'Subiendo…', true);

            send(action, fd, function (p) {
                bar.firstElementChild.style.width = Math.round(p * 100) + '%';
                if (p >= 1) { message('Procesando…', true); }
            }).then(function (res) {
                btn.disabled = false;
                bar.hidden = true;
                message(res.message, res.success);
                if (res.success) {
                    $('.js-cpg-file').value = '';
                    $('.js-cpg-url').value = '';
                    $('.js-cpg-poster').value = '';
                    $$('.js-cpg-attr', $('.js-cpg-new-attrs')).forEach(function (c) { c.checked = false; });
                }
            });
        });

        /* ---------- Editar / eliminar ---------- */

        root.addEventListener('click', function (e) {
            var item = e.target.closest('.cpg-item');
            if (!item) { return; }
            var id = parseInt(item.getAttribute('data-id'), 10);

            if (e.target.closest('.js-cpg-save')) {
                send('update', {
                    id_video: id,
                    position: $('.js-cpg-i-position', item).value || 1,
                    fit: $('.js-cpg-i-fit', item).value,
                    active: $('.js-cpg-i-active', item).checked ? 1 : 0,
                    attributes: checkedAttrs(item)
                }).then(function (res) { message(res.message, res.success); });
            }

            if (e.target.closest('.js-cpg-delete')) {
                if (!window.confirm('¿Eliminar este vídeo? Se borrará también el archivo del servidor.')) { return; }
                send('delete', { id_video: id }).then(function (res) { message(res.message, res.success); });
            }
        });

        // Evita que Enter en estos campos envíe el formulario del producto
        root.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && e.target.tagName === 'INPUT') { e.preventDefault(); }
        });

        renderList();
    }

    /* ---------- Arranque (también si la pestaña se carga después por AJAX) ---------- */

    function start() {
        if (scan() || !window.MutationObserver) { return; }
        var pending = false;
        var observer = new MutationObserver(function () {
            if (pending) { return; }
            pending = true;
            setTimeout(function () {
                pending = false;
                if (scan()) { observer.disconnect(); }
            }, 150);
        });
        observer.observe(document.body, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
