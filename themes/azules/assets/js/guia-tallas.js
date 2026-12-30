/* Guía de tallas visual - Azules de Vergara
 * Dibuja la prenda a partir de tablas guardadas en UNA página CMS.
 *
 * Los productos no se tocan: el nombre de la imagen que ya enlazan elige la tabla.
 *   /img/cms/GUÍA DE TALLA_59.png  ->  <table class="guia-tallas guia-de-talla-59-XXXXXXXX">
 * (el código final identifica el nombre exacto del archivo)
 * Si esa tabla todavía no existe, se abre la imagen de siempre.
 *
 * Varias tablas con el mismo nombre salen como pestañas; el rótulo es su <caption>.
 *
 * El tipo de prenda se deduce de las medidas. Para forzarlo, añade una clase a la tabla:
 *   camisa | bata | chaleco | pantalon | delantal | sin-dibujo
 * y "manga-larga" si la tabla no trae el largo de manga */
(function () {
  'use strict';
  if (window.__guiaTallas) return;
  window.__guiaTallas = true;

  // Carga sus propios estilos. Al cambiar el CSS, subir el número de versión.
  var CSS_GUIAS = '/themes/azules/assets/css/guia-tallas.css?v=2';
  if (location.protocol !== 'file:' && !document.querySelector('link[href*="guia-tallas.css"]')) {
    var css = document.createElement('link');
    css.rel = 'stylesheet';
    css.href = CSS_GUIAS;
    document.head.appendChild(css);
  }

  // URL de la página CMS con todas las tablas.
  var PAGINA_GUIAS = '/content/14-guia-de-tallas';

  var NS = 'http://www.w3.org/2000/svg';
  var cache = {};
  var dlg, lastSizes = [];

  /* ---------- utilidades ---------- */
  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }
  function svg(tag, attrs, parent) {
    var n = document.createElementNS(NS, tag);
    Object.keys(attrs || {}).forEach(function (k) { n.setAttribute(k, attrs[k]); });
    if (parent) parent.appendChild(n);
    return n;
  }
  function norm(s) {
    return (s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\s+/g, ' ').trim().toUpperCase();
  }
  function num(s) { return parseFloat(String(s).replace(',', '.')); }
  // "M (40-42)" -> [M, 40, 41, 42] | "3XL/YL" -> [3XL, YL] | "2XL" -> [XXL]
  function sizeKeys(s) {
    var out = [];
    norm(s).replace(/,/g, '.').replace(/(\d+)\s*-\s*(\d+)/g, function (_, a, b) {
      if (b - a > 0 && b - a < 10) for (var i = +a; i <= +b; i++) out.push(String(i));
      return ' ';
    }).split(/[\s()\/-]+/).forEach(function (k) {
      if (k) out.push(k === '2XL' ? 'XXL' : k === 'XXXL' ? '3XL' : k.replace(/^0+(?=\d)/, '')); // "04" -> 4
    });
    return out;
  }
  function same(a, b) { return a.some(function (k) { return b.indexOf(k) > -1; }); }
  // Nombre exacto de la imagen -> clase de su tabla. El código final distingue tildes,
  // mayúsculas y extensión: "GUÍA DE TALLA_19.png" no es "GUIA DE TALLA_19.JPG".
  function slug(path) {
    var f = decodeURIComponent(path).split('/img/cms/').pop().normalize('NFC'), h = 5381; // con su subcarpeta, si la tiene
    for (var i = 0; i < f.length; i++) h = (h * 33 + f.charCodeAt(i)) >>> 0;
    return norm(f.split('/').pop().replace(/\.\w+$/, '')).toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') + '-' + h.toString(16);
  }

  /* ---------- lectura de la tabla ---------- */
  function measureType(label) {
    var l = norm(label);
    if (/TIRA|TIRANTE|ELASTICO|CONTORNO|PERIMETRO|TRASERO|CINTA|HORMA|\bPIE\b/.test(l)) return null;
    if (/ANCHO.*MANGA/.test(l)) return 'anchoManga';
    if (/MANGA/.test(l)) return 'manga';
    if (/ALTURA.*CADERA/.test(l)) return 'altCadera';
    if (/HOMBRO/.test(l)) return 'hombro';
    if (/CINTURA/.test(l)) return 'cintura';
    if (/CADERA/.test(l)) return 'cadera';
    if (/BAJO/.test(l)) return 'bajo';
    if (/ENTREPIERNA/.test(l)) return 'entrepierna';
    if (/TIRO/.test(l)) return 'tiro';
    if (/COSTADO/.test(l)) return 'costado';
    if (/PECHO|^ANCHO/.test(l)) return 'pecho';
    if (/LARGO/.test(l)) return 'largo';
    return null;
  }
  function parse(table) {
    var rows = [].map.call(table.rows, function (r) {
      return [].map.call(r.cells, function (c) { return c.textContent.replace(/\s+/g, ' ').trim(); });
    }).filter(function (r) { return r.length > 1; });
    if (rows.length < 2) return null;
    var g = { sizes: rows[0].slice(1), rows: [], name: table.caption ? table.caption.textContent.trim() : '' };
    rows.slice(1).forEach(function (r) {
      g.rows.push({ label: r[0], type: measureType(r[0]), values: r.slice(1) });
    });
    g.sizes = g.sizes.map(function (x) { return /^(U|UD|UNICA)$/.test(norm(x)) ? 'Talla única' : x; });
    g.rows.forEach(function (r) { r.values = r.values.map(function (v) { return v.replace(/\s*cm$/i, ''); }); });
    var has = function (t) { return g.rows.some(function (r) { return r.type === t; }); };
    var first = function (t) { var r = g.rows.filter(function (x) { return x.type === t; })[0]; return r ? num(r.values[0]) : 0; };
    var forced = ['camisa', 'bata', 'chaleco', 'pantalon', 'delantal', 'sin-dibujo'].filter(function (k) { return table.classList.contains(k); })[0];
    if (forced) g.kind = forced;
    else if (!has('pecho') && ['costado', 'bajo', 'tiro', 'entrepierna', 'altCadera', 'cintura', 'cadera'].some(has)) g.kind = 'pantalon';
    else if (g.sizes.length === 1 && has('largo')) g.kind = 'delantal';
    else if (!has('pecho')) g.kind = 'sin-dibujo';
    else if (first('largo') > 85) g.kind = 'bata';
    else g.kind = has('manga') || has('anchoManga') || has('hombro') ? 'camisa' : 'chaleco';
    g.pants = g.kind === 'pantalon';
    if (g.pants) g.rows.forEach(function (r) {
      if (r.type === 'largo') r.type = 'costado';
      if (r.type === 'pecho') r.type = 'cintura';
    });
    else g.rows.forEach(function (r) { if (r.type === 'bajo' && !has('cadera')) r.type = 'cadera'; });
    g.sleeves = has('manga') || has('anchoManga') || forced === 'camisa' || forced === 'bata';
    g.longSleeve = table.classList.contains('manga-larga') || (has('manga') ? first('manga') > 40 : g.kind === 'bata');
    g.corto = g.kind === 'delantal' && first('largo') <= 50; // delantal sin peto
    return g;
  }

  /* ---------- dibujo ---------- */
  function lines(g) { // [x1, y1, x2, y2, etiquetaX, etiquetaY]
    if (g.pants) return {
      cintura: [150, 34, 270, 34, 210, 34], altCadera: [112, 50, 112, 120, 112, 85],
      cadera: [135, 120, 285, 120, 210, 120], costado: [310, 50, 310, 380, 310, 220],
      bajo: [138, 396, 194, 396, 166, 396], tiro: [210, 50, 210, 165, 210, 88],
      entrepierna: [210, 172, 226, 380, 210, 280]
    };
    if (g.corto) return { largo: [270, 120, 270, 310, 270, 262], pecho: [95, 200, 325, 200, 175, 200] };
    if (g.kind === 'delantal') return { largo: [246, 60, 246, 370, 246, 285], pecho: [120, 235, 300, 235, 180, 235] };
    if (g.kind === 'sin-dibujo') return {};
    var bata = g.kind === 'bata';
    return {
      hombro: [135, 46, 285, 46, 210, 46], pecho: [142, 152, 278, 152, 185, 152],
      cintura: [142, 225, 278, 225, 185, 225], cadera: bata ? [139, 285, 281, 285, 185, 285] : [140, 335, 280, 335, 185, 335],
      largo: [246, 66, 246, bata ? 408 : 360, 246, bata ? 345 : 282],
      manga: g.longSleeve ? [298, 72, 384, 292, 350, 200] : [298, 72, 358, 156, 340, 108],
      anchoManga: g.longSleeve ? [92, 188, 126, 194, 72, 180] : [84, 150, 121, 172, 66, 142]
    };
  }
  function draw(g, holder, pick) {
    var s = svg('svg', { viewBox: '0 0 420 420', 'class': 'gt-svg', role: 'img', 'aria-label': 'Dibujo de la prenda con sus medidas' });
    var body = svg('g', { 'class': 'gt-prenda' }, s);
    if (g.pants) {
      svg('path', { d: 'M150 50H270L285 120L282 380H226L210 165L194 380H138L135 120Z' }, body);
      svg('path', { d: 'M148 66H272M210 66V165M160 66Q160 100 139 108M260 66Q260 100 281 108', 'class': 'gt-costura' }, body);
    } else if (g.corto) {
      svg('path', { d: 'M95 128Q50 140 34 200M325 128Q370 140 386 200', 'class': 'gt-costura' }, body);
      svg('path', { d: 'M95 120H325V310H95Z' }, body);
      svg('path', { d: 'M95 138H325M140 215H215V275H140Z', 'class': 'gt-costura' }, body);
    } else if (g.kind === 'delantal') {
      svg('path', { d: 'M168 60Q210 -28 252 60', 'class': 'gt-costura' }, body);
      svg('path', { d: 'M120 185Q80 200 62 250M300 185Q340 200 358 250', 'class': 'gt-costura' }, body);
      svg('path', { d: 'M168 60H252Q254 150 300 178V370H120V178Q166 150 168 60Z' }, body);
      svg('path', { d: 'M160 262H222V322H160Z', 'class': 'gt-costura' }, body);
    } else {
      var L = g.longSleeve;
      if (g.sleeves) {
      svg('path', { d: L ? 'M285 76Q300 82 306 100L368 296L338 306L278 150Z' : 'M285 76Q302 82 310 98L348 160L312 184L278 150Z' }, body);
      svg('path', { d: L ? 'M135 76Q120 82 114 100L52 296L82 306L142 150Z' : 'M135 76Q118 82 110 98L72 160L108 184L142 150Z' }, body);
      }
      svg('path', { d: g.kind === 'bata' ? 'M182 62L135 76L142 150V225L132 408H288L278 225V150L285 76L238 62Q210 88 182 62Z' : 'M182 62L135 76L142 150V225L140 360H280L278 225V150L285 76L238 62Q210 88 182 62Z' }, body);
      svg('path', { d: g.kind === 'bata' ? 'M182 62L210 130L238 62M210 130V408M152 300H192V352H150' : 'M182 62Q210 104 238 62M154 290H192V342M228 342V290H266', 'class': 'gt-costura' }, body);
    }
    var pos = lines(g), out = {};
    g.rows.forEach(function (r, i) {
      var p = pos[r.type];
      if (!p || out[r.type]) return;
      out[r.type] = true;
      var m = svg('g', { 'class': 'gt-medida', 'data-i': i }, s);
      svg('line', { x1: p[0], y1: p[1], x2: p[2], y2: p[3], 'class': 'gt-zona' }, m);
      svg('line', { x1: p[0], y1: p[1], x2: p[2], y2: p[3], 'class': 'gt-linea' }, m);
      svg('circle', { cx: p[0], cy: p[1], r: 3.5 }, m);
      svg('circle', { cx: p[2], cy: p[3], r: 3.5 }, m);
      svg('rect', { x: p[4] - 26, y: p[5] - 12, width: 52, height: 24, rx: 12 }, m);
      svg('text', { x: p[4], y: p[5] + 4.5, 'text-anchor': 'middle' }, m);
      m.addEventListener('mouseenter', function () { pick(i); });
      m.addEventListener('click', function () { pick(i); });
    });
    if (s.querySelector('.gt-medida')) holder.appendChild(s);
    return s;
  }

  /* ---------- tallas de la ficha ---------- */
  function productSizes() {
    return [].map.call(document.querySelectorAll('.custom-size-item'), function (l) {
      return { label: l, input: l.querySelector('input'), keys: sizeKeys(l.textContent), name: l.textContent.trim() };
    });
  }

  // Deja la guía solo con las tallas que vende la ficha, con su mismo nombre y orden.
  // Las que se venden pero no están en ninguna de las guías quedan en g.missing.
  function onlySold(g, all) {
    if (g.sizes.length === 1) return g;
    var at = lastSizes.map(function (p) {
      return g.sizes.findIndex(function (z) { return same(sizeKeys(z), p.keys); });
    });
    var pairs = lastSizes.map(function (p, i) { return [p, at[i]]; }).filter(function (x) { return x[1] > -1; });
    if (!pairs.length) return g; // no coincide ninguna: se muestra la guía entera
    pairs.sort(function (a, b) { return a[1] - b[1]; }); // de menor a mayor, como en la guía
    var sold = pairs.map(function (x) { return x[0]; }), idx = pairs.map(function (x) { return x[1]; });
    var c = {};
    Object.keys(g).forEach(function (k) { c[k] = g[k]; });
    c.sizes = sold.map(function (p) { return p.name; });
    c.rows = g.rows.map(function (r) {
      return { label: r.label, type: r.type, values: idx.map(function (i) { return r.values[i]; }) };
    });
    c.missing = lastSizes.filter(function (p) {
      return !all.some(function (o) { return o.sizes.some(function (z) { return same(sizeKeys(z), p.keys); }); });
    }).map(function (p) { return p.name; });
    return c;
  }

  /* ---------- vista ---------- */
  function render(g, box, all) {
    lastSizes = productSizes();
    g = onlySold(g, all || [g]);
    var keys = g.sizes.map(sizeKeys);
    var checked = lastSizes.filter(function (s) { return s.input && s.input.checked; })[0];
    var one = g.sizes.length === 1;
    var cur = checked ? keys.findIndex(function (k) { return same(k, checked.keys); }) : -1;
    var missing = checked && !one && cur < 0 ? checked.name : null;
    if (cur < 0) cur = 0;
    var act = 0;

    if (missing) box.appendChild(el('p', 'gt-aviso', 'Esta guía no incluye medidas para la talla ' + missing + '. Consúltanos antes de pedirla.'));

    var chips = el('div', 'gt-tallas');
    chips.setAttribute('role', 'group');
    chips.setAttribute('aria-label', 'Talla');
    var chipEls = g.sizes.map(function (s, i) {
      var b = el('button', 'gt-talla', s);
      b.type = 'button';
      b.addEventListener('click', function () { cur = i; update(); });
      chips.appendChild(b);
      return b;
    });
    (g.missing || []).forEach(function (m) { // en su sitio, según el orden de la ficha
      var b = el('button', 'gt-talla', m), names = lastSizes.map(function (p) { return p.name; });
      b.type = 'button'; b.disabled = true; b.title = 'Sin medidas en esta guía';
      var next = chipEls.filter(function (c, i) { return names.indexOf(g.sizes[i]) > names.indexOf(m); })[0];
      chips.insertBefore(b, next || null);
    });
    if (!one || (g.missing || []).length) box.appendChild(chips);

    var main = el('div', 'gt-main');
    var fig = el('div', 'gt-figura');
    var side = el('div', 'gt-lado');
    main.appendChild(fig); main.appendChild(side); box.appendChild(main);
    var pic = draw(g, fig, function (i) { act = i; update(); });

    if (!pic.parentNode) main.classList.add('gt-sin-figura');
    var act0 = g.rows.findIndex(function (r) { return r.type; });
    act = Math.max(act0, 0);

    var list = el('div', 'gt-lista');
    var items = g.rows.map(function (r, i) {
      var b = el('button', 'gt-item');
      b.type = 'button';
      b.appendChild(el('span', 'gt-nombre', r.label.charAt(0) + r.label.slice(1).toLowerCase()));
      b.appendChild(el('strong'));
      b.addEventListener('mouseenter', function () { act = i; update(); });
      b.addEventListener('focus', function () { act = i; update(); });
      b.addEventListener('click', function () { act = i; update(); });
      list.appendChild(b);
      return b;
    });
    side.appendChild(list);

    // Comparador con una prenda propia
    var byType = function (t) { return g.rows.filter(function (r) { return r.type === t; })[0]; };
    var ref = g.pants ? byType('cadera') || byType('cintura') : byType('pecho');
    var zona = !ref ? '' : ref.type;
    if (ref && !one && g.kind !== 'sin-dibujo' && ref.values.every(function (v) { return /^[\d.,]+$/.test(v); })) {
      var f = el('div', 'gt-comparar');
      var lab = el('label', null, 'Compara con una prenda que te quede bien');
      lab.htmlFor = 'gt-cm';
      f.appendChild(lab);
      f.appendChild(el('p', null, 'Extiéndela sobre una mesa y mide el ancho de ' + zona + ', de lado a lado.'));
      var w = el('div', 'gt-campo'), inp = el('input'), res = el('p', 'gt-res');
      inp.id = 'gt-cm'; inp.type = 'text'; inp.inputMode = 'decimal';
      inp.placeholder = ref.values[Math.floor(ref.values.length / 2)];
      res.setAttribute('aria-live', 'polite');
      w.appendChild(inp); w.appendChild(el('span', null, 'cm'));
      f.appendChild(w); f.appendChild(res); side.appendChild(f);
      inp.addEventListener('input', function () {
        var v = num(inp.value), vals = ref.values.map(num);
        if (!(v >= 20)) { res.textContent = ''; return; }
        var min = Math.min.apply(null, vals), max = Math.max.apply(null, vals), diff = vals.filter(function (x) { return x > min; })[0], step = diff ? diff - min : 4;
        if (v < min - step || v > max + step / 2) {
          res.textContent = 'Queda fuera de las tallas de esta guía. Consúltanos.';
          return;
        }
        var best = 0;
        vals.forEach(function (x, i) { if (Math.abs(x - v) <= Math.abs(vals[best] - v)) best = i; });
        cur = best; act = g.rows.indexOf(ref);
        var eq = g.sizes.filter(function (z, i) { return vals[i] === vals[best]; }).join(' o ');
        res.textContent = 'La más parecida es la ' + eq + ' (' + ref.values[best] + ' cm).';
        update();
      });
    }

    var cta = el('button', 'gt-elegir');
    cta.type = 'button';
    cta.addEventListener('click', function () {
      var ok = lastSizes.filter(function (s) { return same(s.keys, keys[cur]); });
      var t = ok.filter(function (s) { return s.input && s.input.checked; })[0] || ok[0];
      if (t && t.input) { if (!t.input.checked) t.input.click(); dlg.close(); }
    });
    side.appendChild(cta);

    var det = el('details', 'gt-todas');
    det.appendChild(el('summary', null, 'Ver todas las medidas'));
    var sc = el('div', 'gt-scroll'), tb = el('table', 'guia-tallas');
    var hr = tb.createTHead().insertRow();
    ['Medida (cm)'].concat(g.sizes).forEach(function (h) { hr.appendChild(el('th', null, h)); });
    var bd = tb.createTBody();
    g.rows.forEach(function (r) {
      var tr = bd.insertRow();
      tr.appendChild(el('th', null, r.label));
      r.values.forEach(function (v) { tr.appendChild(el('td', null, v)); });
    });
    sc.appendChild(tb); det.appendChild(sc); if (!one) box.appendChild(det);

    function update() {
      chipEls.forEach(function (b, i) { b.setAttribute('aria-pressed', i === cur); });
      items.forEach(function (b, i) {
        b.classList.toggle('is-on', i === act);
        b.lastChild.textContent = (g.rows[i].values[cur] || '-') + ' cm';
      });
      [].forEach.call(pic.querySelectorAll('.gt-medida'), function (m) {
        var i = +m.getAttribute('data-i');
        m.classList.toggle('is-on', i === act);
        m.querySelector('text').textContent = g.rows[i].values[cur] || '-';
      });
      [].forEach.call(tb.rows, function (tr) {
        [].forEach.call(tr.cells, function (c, i) { c.classList.toggle('is-on', i === cur + 1); });
      });
      var has = lastSizes.some(function (s) { return same(s.keys, keys[cur]); });
      cta.hidden = !has;
      cta.textContent = 'Elegir ' + (/^talla/i.test(g.sizes[cur]) ? 'talla única' : 'talla ' + g.sizes[cur]);
    }
    update();
  }

  /* ---------- modal ---------- */
  function open(fill) {
    if (!dlg) {
      dlg = el('dialog', 'gt-modal');
      dlg.setAttribute('aria-labelledby', 'gt-titulo');
      dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
      document.body.appendChild(dlg);
    }
    dlg.textContent = '';
    var inner = el('div', 'gt-caja'), head = el('div', 'gt-cab');
    var h = el('h2', null, 'Guía de tallas'), x = el('button', 'gt-cerrar', '×');
    h.id = 'gt-titulo'; x.type = 'button'; x.setAttribute('aria-label', 'Cerrar');
    x.addEventListener('click', function () { dlg.close(); });
    head.appendChild(h); head.appendChild(x); inner.appendChild(head); dlg.appendChild(inner);
    fill(inner);
    if (!dlg.open) dlg.showModal();
  }

  function find(doc, name) { // puede haber varias: parka y pantalón, adultos y niños...
    var all = [].slice.call(doc.querySelectorAll('table'));
    if (name) return all.filter(function (t) { return t.classList.contains(name) || t.id === name; });
    return all.filter(function (t) { return t.classList.contains('guia-tallas'); }).slice(0, 1);
  }
  function show(tables) {
    var gs = tables.map(parse).filter(Boolean);
    if (!gs.length) throw new Error('Sin tabla');
    open(function (b) {
      if (gs.length === 1) { render(gs[0], b, gs); return; }
      var tabs = el('div', 'gt-pestanas'), body = el('div');
      var on = productSizes().filter(function (s) { return s.input && s.input.checked; })[0];
      var start = on ? gs.findIndex(function (g) { return g.sizes.some(function (z) { return same(sizeKeys(z), on.keys); }); }) : 0;
      var btns = gs.map(function (g, i) {
        var t = el('button', null, g.name || 'Prenda ' + (i + 1));
        t.type = 'button';
        t.addEventListener('click', function () { go(i); });
        tabs.appendChild(t);
        return t;
      });
      function go(i) {
        btns.forEach(function (t, j) { t.setAttribute('aria-pressed', i === j); });
        body.textContent = '';
        render(gs[i], body, gs);
      }
      b.appendChild(tabs); b.appendChild(body);
      go(Math.max(start, 0));
    });
  }
  function load(url, name) {
    var here = name && find(document, name); // la tabla ya está en esta página
    if (here && here.length) return Promise.resolve(here);
    var key = url.origin + url.pathname + url.search;
    cache[key] = cache[key] || fetch(key, { credentials: 'same-origin' }).then(function (r) {
      if (!r.ok) throw new Error(r.status);
      return r.text();
    }).then(function (t) { return new DOMParser().parseFromString(t, 'text/html'); });
    cache[key].catch(function () { delete cache[key]; });
    return cache[key].then(function (d) { return find(d, name); });
  }

  /* ---------- enlace de la ficha ---------- */
  var CORTA = '.ce-product-description-short, .product-description-short, [id^="product-description-short"]';
  function isGuide(a) {
    if (a.closest('.talla-header') || a.classList.contains('js-guia-tallas') || /^\s*gu[ií]a de tallas?\s*$/i.test(a.textContent)) return true;
    // Otros textos ("Guía", "Tallas"...), solo si es una imagen del CMS en la descripción corta
    return !!a.closest(CORTA) && /\/img\/cms\/.+\.(jpe?g|png|webp|gif)$/i.test(a.pathname) &&
      /gu[ií]a|talla|medida/i.test(a.textContent + ' ' + decodeURIComponent(a.pathname.split('/').pop()));
  }
  // El tema ya mueve junto a "Talla" los enlaces .btn.btn-default; aquí se hace lo mismo con el resto
  function placeLink() {
    var a = [].filter.call(document.querySelectorAll('a[href]'), function (x) {
      return x.closest(CORTA + ', .talla-header') && isGuide(x);
    });
    // Con varias guías (chaleco, sudadera...) se respetan sus textos y su sitio
    if (a.length !== 1 || a[0].matches('.btn.btn-default')) return;
    a = a[0];
    if (!document.querySelector('.custom-sizes-container')) return;
    var p = a.closest('p');
    a.className = 'btn btn-default';
    a.removeAttribute('style');
    a.textContent = 'GUIA DE TALLA';
    function put() {
      var c = document.querySelector('.custom-sizes-container');
      var g = c && (c.closest('.attribute-group-item') || c.parentElement), h = g && g.querySelector('.talla-header');
      if (!g || (h && h.contains(a))) return;
      if (!h) {
        var t = g.querySelector('.attribute-group-title');
        if (!t) return;
        h = el('div', 'talla-header');
        t.parentNode.insertBefore(h, t);
        h.appendChild(t);
      }
      h.appendChild(a);
      if (p && !p.textContent.trim() && !p.querySelector('img')) p.hidden = true;
    }
    put();
    new MutationObserver(put).observe(document.body, { childList: true, subtree: true });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', placeLink);
  else placeLink();

  // Delegado: sigue funcionando cuando PrestaShop recarga la ficha al cambiar de talla o color
  // En fase de captura, para adelantarse al visor de imágenes de Creative Elements
  window.addEventListener('click', function (e) {
    if (e.ctrlKey || e.metaKey || e.shiftKey || !window.HTMLDialogElement) return;
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a || !isGuide(a)) return;
    var url = new URL(a.href, location.href);
    var img = /\.(jpe?g|png|webp|gif)$/i.test(url.pathname);
    if (!img && url.origin !== location.origin) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    var page = img ? new URL(PAGINA_GUIAS, location.href) : url;
    var name = img ? slug(url.pathname) : decodeURIComponent(url.hash.slice(1));
    load(page, name).then(function (t) {
      show(t || []);
    }).catch(function () {
      if (!img) { location.href = a.href; return; }
      open(function (b) {
        var i = el('img', 'gt-img');
        i.src = a.href; i.alt = 'Tabla de medidas';
        i.onerror = function () { i.replaceWith(el('p', 'gt-aviso', 'La guía de este producto no está disponible. Consúltanos y te ayudamos con la talla.')); };
        b.appendChild(i);
      });
    });
  }, true);
})();
