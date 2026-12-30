document.addEventListener('DOMContentLoaded', function() {
  
    const btn = document.getElementById('open-search');
    //console.log('hola search')
    if (btn) {
        btn.addEventListener('click', function () {
        console.log('click search')
        document.body.classList.toggle('display-search');
        });
    }
  
   
    function obtenerTextoDirecto(el) {
    var texto = '';

    el.childNodes.forEach(function (nodo) {
        if (nodo.nodeType === Node.TEXT_NODE) {
        texto += nodo.textContent;
        }
    });

    return texto.replace(/\s+/g, ' ').trim();
    }

    document.querySelectorAll('li.category').forEach(function (li) {
    var collapse = li.querySelector(':scope > div.collapse');
    var enlace = li.querySelector(':scope > a.dropdown-submenu');

    if (collapse && enlace) {
        li.classList.add('has-submenu');

        var titulo = obtenerTextoDirecto(enlace);

        var flecha = document.createElement('span');
        flecha.className = 'submenu-arrow';
        flecha.textContent = '>';

        enlace.appendChild(flecha);

        flecha.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();

        var siguiente = enlace.nextElementSibling;

        if (siguiente) {
            siguiente.classList.add('open');

            if (!siguiente.querySelector('h3.submenu-title')) {
            var h3 = document.createElement('h3');
            h3.className = 'submenu-title';
            h3.textContent = titulo;

            var cerrar = document.createElement('span');
            cerrar.className = 'submenu-close';
            cerrar.textContent = '<';

            cerrar.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();

                siguiente.classList.remove('open');
            });

            h3.appendChild(cerrar);

            siguiente.insertBefore(h3, siguiente.firstChild);
            }
        }
        });
    }
    });

    var enlacesVerTodos = {
    newproducts: { url: '/novedades', texto: 'Ver todos' },
    popularproducts: { url: '/353-destacados', texto: 'Ver todos' }
    };

    Object.keys(enlacesVerTodos).forEach(function (tipo) {
    var config = enlacesVerTodos[tipo];

    document.querySelectorAll('[data-type="' + tipo + '"]').forEach(function (seccion) {
        var productos = seccion.querySelector('.products');

        if (productos) {
        var verTodos = document.createElement('a');
        verTodos.href = config.url;
        verTodos.className = 'ver-todos';
        verTodos.textContent = config.texto;

        productos.insertAdjacentElement('afterend', verTodos);
        }
    });
    });

    // RECUERDA: Cambia '.js-hamburger' por la clase de tu botón HTML
    const hamburger = document.querySelector('.js-hamburger'); 
    if (hamburger) {
        hamburger.addEventListener('click', function() {
            document.body.classList.toggle('is-open');
        });
    }
   
    const accordeon = document.querySelector('.accordeon-custom');

    if (accordeon) {
        const triggers = accordeon.querySelectorAll('.accordeon-custom p, .accordeon-custom h2');

        triggers.forEach((trigger) => {
            trigger.addEventListener('click', () => {

                // UL inmediatamente debajo del P o H2
                const ul = trigger.nextElementSibling;

                // Si no existe o no es un UL, no hacemos nada
                if (!ul || ul.tagName !== 'UL') return;

                // Toggle del UL
                ul.classList.toggle('open');

                // Toggle del P / H2
                trigger.classList.toggle('open');
            });
        });
    }
    const btnFilter = document.getElementById('js-filter');
    const btnFilterClose = document.getElementById('js-close-filters');
    const iconListFilters = document.querySelector('.section-filters .elementor-icon-list-items');

    if (!btnFilter || !iconListFilters || !btnFilterClose)  return;
    // Si NO tiene elementos dentro → ocultar el botón
    if (iconListFilters.children.length === 0) {
        btnFilter.style.display = 'none';
    } else {
        btnFilter.style.display = '';
    }
    btnFilterClose.addEventListener('click', () => {
        console.log('click')
        document.body.classList.remove('filters-open');
    });
    btnFilter.addEventListener('click', () => {
        console.log('click')
        document.body.classList.toggle('filters-open');
    });


});

/**
 * 1. Corrige dominios antiguos en imágenes, enlaces, formularios, fondos y contenido AJAX.
 * 2. Quita la "/" final de los href internos: /115-epis/ -> /115-epis
 */
(function () {
  var CURRENT_HOST = window.location.hostname;
  var BASE_HOST = CURRENT_HOST.replace(/^www\./, '');

  // [dominio antiguo, dominio nuevo]
  var REPLACEMENTS = [
    ['blog.azulesdevergara.com.old.azulesdevergara.com', 'blog.azulesdevergara.com'],
    ['test.azulesdevergara.com', CURRENT_HOST]
  ].filter(function (pair) {
    return pair[0] !== pair[1];
  }).map(function (pair) {
    return {
      from: pair[0],
      to: pair[1],
      regex: new RegExp(pair[0].replace(/\./g, '\\.'), 'g')
    };
  });

  var ATTRS = ['href', 'src', 'srcset', 'data-src', 'data-srcset', 'data-full-size-image-url',
               'data-image-large-src', 'data-bg', 'data-background', 'action', 'poster', 'style', 'content'];

  var SELECTOR = ['a[href]', 'area[href]', 'link[rel="canonical"]'];
  REPLACEMENTS.forEach(function (r) {
    ATTRS.forEach(function (a) { SELECTOR.push('[' + a + '*="' + r.from + '"]'); });
  });
  SELECTOR = SELECTOR.join(',');

  function fixDomains(val) {
    REPLACEMENTS.forEach(function (r) {
      if (val.indexOf(r.from) !== -1) val = val.replace(r.regex, r.to);
    });
    return val;
  }

  // Quita UNA barra final en enlaces internos (no toca la home "/")
  function trimTrailingSlash(val) {
    if (!val || val.charAt(0) === '#' || /^(mailto|tel|javascript|whatsapp):/i.test(val)) return val;

    var url;
    try { url = new URL(val, window.location.href); } catch (e) { return val; }

    if (url.hostname.replace(/^www\./, '') !== BASE_HOST) return val; // solo enlaces de la tienda
    if (url.pathname.length <= 1 || !/[^\/]\/$/.test(url.pathname)) return val;

    var newPath = url.pathname.slice(0, -1);

    if (/^(https?:)?\/\//i.test(val)) {          // URL absoluta
      url.pathname = newPath;
      return url.href;
    }
    return newPath + url.search + url.hash;      // URL relativa
  }

  function fixElement(el) {
    ATTRS.forEach(function (attr) {
      var val = el.getAttribute(attr);
      if (!val) return;
      var fixed = fixDomains(val);
      if (attr === 'href') fixed = trimTrailingSlash(fixed);
      if (fixed !== val) el.setAttribute(attr, fixed);
    });
  }

  function fixTree(root) {
    if (!root || root.nodeType !== 1) return;
    if (root.matches && root.matches(SELECTOR)) fixElement(root);
    root.querySelectorAll(SELECTOR).forEach(fixElement);
  }

  function init() {
    fixTree(document.documentElement);

    new MutationObserver(function (mutations) {
      mutations.forEach(function (m) {
        if (m.type === 'attributes') {
          fixElement(m.target);
        } else {
          m.addedNodes.forEach(fixTree);
        }
      });
    }).observe(document.documentElement, {
      childList: true,
      subtree: true,
      attributes: true,
      attributeFilter: ATTRS
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
  
// mover el botón tallas junto al título "Talla"
document.addEventListener('DOMContentLoaded', function () {
  // Guardamos el botón una sola vez, aunque luego lo borren del DOM sigue en memoria
  var btn = document.querySelector('.ce-product-description-short .btn.btn-default');
  if (!btn) return;

  function moverBoton() {
    var contenedor = document.querySelector('.custom-sizes-container');
    if (!contenedor) return;

    // El título y el contenedor de tallas son hermanos dentro de .attribute-group-item
    var grupo = contenedor.closest('.attribute-group-item') || contenedor.parentElement;

    var wrapper = grupo.querySelector('.talla-header');

    // Ya está colocado: no hacemos nada (evita bucles con el MutationObserver)
    if (wrapper && wrapper.contains(btn)) return;

    if (!wrapper) {
      var titulo = grupo.querySelector('.attribute-group-title');
      if (!titulo) return;

      wrapper = document.createElement('div');
      wrapper.className = 'talla-header';
      titulo.parentNode.insertBefore(wrapper, titulo);
      wrapper.appendChild(titulo);
    }

    wrapper.appendChild(btn);
  }

  moverBoton();

  // Al cambiar de color o talla
  if (typeof prestashop !== 'undefined') {
    prestashop.on('updatedProduct', function () {
      setTimeout(moverBoton, 0);
    });
  }

  // Por si el bloque se repinta por otra vía (módulos, Creative Elements…)
  new MutationObserver(moverBoton).observe(document.body, { childList: true, subtree: true });



  
});



})();

(function () {
  function limpiar() {
    document.querySelectorAll('.elementor-widget-listing-filters select').forEach(function (sel) {
      var vistos = {};
      Array.prototype.slice.call(sel.options).forEach(function (o) {
        if (!o.dataset.url || /sin filtro/i.test(o.textContent)) return;
        var nombre = o.textContent.replace(/\s*\(\d+\)\s*$/, '').trim();
        var previo = vistos[nombre];
        if (!previo) {
          vistos[nombre] = o;
          if (o.textContent !== nombre) o.textContent = nombre;
          return;
        }
        if (o.selected && !previo.selected) {
          previo.remove();
          vistos[nombre] = o;
          o.textContent = nombre;
        } else {
          o.remove();
        }
      });
    });
  }
  var pendiente;
  function iniciar() {
    limpiar();
    new MutationObserver(function () {
      clearTimeout(pendiente);
      pendiente = setTimeout(limpiar, 50);
    }).observe(document.body, { childList: true, subtree: true });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', iniciar);
  else iniciar();
})();


/**
 * Avisa a GTM (evento consent_estadisticas) cuando se han aceptado las cookies estadísticas.
 * No ponerlo en el módulo cookiesplus: rompe la vista previa de Creative Elements.
 */
(function () {
  var enviado = false;

  function estadisticasAceptadas() {
    var m = document.cookie.match(/(?:^|;\s*)cookiesplus=([^;]*)/);
    if (!m) return false;
    try {
      var datos = JSON.parse(decodeURIComponent(m[1]));
      return !!(datos.consents && datos.consents['cookiesplus-finality-3'] === 'on');
    } catch (e) {
      return false;
    }
  }

  function avisar() {
    if (enviado || !estadisticasAceptadas()) return;
    enviado = true;
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({ event: 'consent_estadisticas' });
  }

  avisar();

  // Al aceptar en el banner o en el panel, sin recargar la página
  document.addEventListener('click', function (e) {
    if (e.target.closest && e.target.closest('#cookiesplus-modal')) {
      [500, 1500, 3000].forEach(function (ms) { setTimeout(avisar, ms); });
    }
  }, true);
})();

// Guía de tallas
import('/themes/azules/assets/js/guia-tallas.js?v=4').catch(console.error);