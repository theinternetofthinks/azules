(function () {
  'use strict';
  var datos = window.famcolorDatos;
  var raiz = document.getElementById('famcolor');
  if (!datos || !raiz) return;

  var PAGINA = 100;
  var filas = document.getElementById('famcolor-filas');
  var vacio = document.getElementById('famcolor-vacio');
  var mas = document.getElementById('famcolor-mas');
  var buscar = document.getElementById('famcolor-buscar');
  var pendientes = document.getElementById('famcolor-pendientes');
  var form = document.getElementById('famcolor-form');
  var botones = raiz.querySelectorAll('[data-estado]');
  var cambios = {};
  var abiertas = {};
  var limite = PAGINA;
  var enviando = false;
  var estado = ['sin', 'dudoso', ''].filter(function (e) {
    return e === '' || datos.colores.some(function (c) { return c.estado === e; });
  })[0];

  function el(etiqueta, clase, texto) {
    var n = document.createElement(etiqueta);
    if (clase) n.className = clase;
    if (texto != null) n.textContent = texto;
    return n;
  }

  function sinTildes(s) {
    return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  }

  function familiasDe(c) {
    return cambios[c.clave] ? cambios[c.clave].familias : c.familias;
  }

  function apuntar(c, familias) {
    cambios[c.clave] = { nombre: c.nombre, familias: familias, confirmado: true };
    contar();
  }

  function contar() {
    var n = Object.keys(cambios).length;
    pendientes.textContent = n ? (n === 1 ? '1 cambio sin guardar' : n + ' cambios sin guardar') : '';
    form.elements.famcolor_cambios.value = JSON.stringify(Object.keys(cambios).map(function (k) { return cambios[k]; }));
  }

  function rellenar(tr, c) {
    tr.textContent = '';
    tr.className = cambios[c.clave] ? 'famcolor-cambiado' : '';
    tr.appendChild(el('td', '', c.nombre));
    tr.appendChild(el('td', 'text-right', c.productos));

    var celda = el('td');
    var actuales = familiasDe(c);
    if (abiertas[c.clave]) {
      var caja = el('div', 'famcolor-opciones');
      Object.keys(datos.familias).forEach(function (slug) {
        var label = el('label');
        var check = el('input');
        check.type = 'checkbox';
        check.checked = actuales.indexOf(slug) !== -1;
        check.addEventListener('change', function () {
          var nuevas = familiasDe(c).filter(function (s) { return s !== slug; });
          if (check.checked) nuevas.push(slug);
          apuntar(c, nuevas);
          tr.className = 'famcolor-cambiado';
        });
        label.appendChild(check);
        label.appendChild(document.createTextNode(' ' + datos.familias[slug]));
        caja.appendChild(label);
      });
      celda.appendChild(caja);
    } else if (actuales.length) {
      actuales.forEach(function (slug) { celda.appendChild(el('span', 'famcolor-etiqueta', datos.familias[slug])); });
    } else {
      celda.appendChild(el('span', 'famcolor-ninguna', 'Sin familia'));
    }
    tr.appendChild(celda);

    var acciones = el('td', 'text-right');
    if (c.estado === 'dudoso' && !cambios[c.clave] && !abiertas[c.clave]) {
      var bien = el('button', 'btn btn-default btn-sm', 'Está bien');
      bien.type = 'button';
      bien.addEventListener('click', function () { apuntar(c, c.familias.slice()); rellenar(tr, c); });
      acciones.appendChild(bien);
      acciones.appendChild(document.createTextNode(' '));
    }
    var editar = el('button', 'btn btn-default btn-sm', abiertas[c.clave] ? 'Listo' : 'Cambiar');
    editar.type = 'button';
    editar.addEventListener('click', function () {
      abiertas[c.clave] = !abiertas[c.clave];
      rellenar(tr, c);
      tr.querySelector('td:last-child button:last-child').focus();
    });
    acciones.appendChild(editar);
    tr.appendChild(acciones);
  }

  function pintar() {
    var texto = sinTildes(buscar.value.trim());
    var lista = datos.colores.filter(function (c) {
      return (!estado || c.estado === estado) && (!texto || sinTildes(c.nombre).indexOf(texto) !== -1);
    });
    filas.textContent = '';
    lista.slice(0, limite).forEach(function (c) {
      var tr = el('tr');
      rellenar(tr, c);
      filas.appendChild(tr);
    });
    vacio.hidden = lista.length > 0;
    mas.hidden = lista.length <= limite;
    mas.textContent = 'Mostrar más (quedan ' + (lista.length - limite) + ')';
    botones.forEach(function (b) {
      var activo = b.dataset.estado === estado;
      b.classList.toggle('active', activo);
      b.setAttribute('aria-pressed', activo);
    });
  }

  botones.forEach(function (b) {
    b.addEventListener('click', function () { estado = b.dataset.estado; limite = PAGINA; pintar(); });
  });
  buscar.addEventListener('input', function () { limite = PAGINA; pintar(); });
  mas.addEventListener('click', function () { limite += PAGINA; pintar(); });
  form.addEventListener('submit', function () { enviando = true; contar(); });
  window.addEventListener('beforeunload', function (e) {
    if (!enviando && Object.keys(cambios).length) { e.preventDefault(); e.returnValue = ''; }
  });

  pintar();
})();
