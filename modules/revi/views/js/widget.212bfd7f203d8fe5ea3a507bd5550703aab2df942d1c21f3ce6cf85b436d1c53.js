function reviLoadWidgetScriptIfNeeded() {
    if (!document.querySelector('[data-revi-widget-lazy]')) {
        return;
    }

    if (window.__reviWidgetLoaderInjected || document.querySelector('script[data-revi-widget-cdn]')) {
        return;
    }

    window.__reviWidgetLoaderInjected = true;

    // Modo «datos de demo»: el JS de Revi construye todas sus URLs con window.reviDomain,
    // asi que basta con fijarlo ANTES de cargar embed/widget.js (la URL del script no cambia).
    var loaderBase = 'https://widgets.revi.io';
    if (typeof window.reviDemoWidgetsDomain === 'string' && /^https?:\/\//.test(window.reviDemoWidgetsDomain)) {
        window.reviDomain = { domain: window.reviDemoWidgetsDomain };
    } else if (typeof window.reviWidgetsBaseOverride === 'string' && /^https?:\/\//.test(window.reviWidgetsBaseOverride)) {
        // Solo harness (_PS_MODE_DEV_ + REVI_WIDGETS_BASE_OVERRIDE): widgets reales de dev.
        loaderBase = window.reviWidgetsBaseOverride;
        window.reviDomain = { domain: loaderBase };
    }

    var script = document.createElement('script');
    script.src = loaderBase + '/embed/widget.js';
    script.async = true;
    script.setAttribute('data-revi-widget-cdn', '1');
    script.onerror = function () {
        window.__reviWidgetLoadFailed = true;
        // Sin el JS de Revi nadie libera el alto reservado por CSS (fotos de clientes): la
        // clase en <html> lo anula tambien para contenedores que se anadan despues.
        document.documentElement.className += ' revi-widgets-unavailable';
    };

    document.head.appendChild(script);
}

/**
 * Modo «datos de demo»: pildora fija y discreta en la tienda. position:fixed, asi que no
 * ocupa flujo ni cambia el tamano o la posicion de ningun widget. Se puede plegar a un punto.
 */
function reviRenderDemoPill() {
    if (typeof window.reviDemoWidgetsDomain !== 'string' || document.getElementById('revi-demo-pill')) {
        return;
    }

    var label = typeof window.reviDemoPillLabel === 'string' ? window.reviDemoPillLabel : 'Revi · demo data';
    var title = typeof window.reviDemoPillTitle === 'string' ? window.reviDemoPillTitle : label;

    var pill = document.createElement('div');
    pill.id = 'revi-demo-pill';
    pill.setAttribute('role', 'note');
    pill.setAttribute('title', title);
    pill.style.cssText = 'position:fixed;left:12px;bottom:12px;z-index:2147483000;display:inline-flex;align-items:center;gap:6px;'
        + 'padding:5px 9px;border-radius:999px;background:#EE748F;color:#fff;font:600 11px/1 -apple-system,BlinkMacSystemFont,'
        + '"Segoe UI",Roboto,sans-serif;letter-spacing:.01em;box-shadow:0 2px 8px rgba(0,0,0,.18);cursor:pointer;'
        + 'max-width:calc(100vw - 24px);white-space:nowrap;';

    var dot = document.createElement('span');
    dot.style.cssText = 'display:inline-block;width:7px;height:7px;border-radius:50%;background:#fff;opacity:.9;';
    var text = document.createElement('span');
    text.textContent = label;

    pill.appendChild(dot);
    pill.appendChild(text);

    var collapsed = false;
    pill.addEventListener('click', function () {
        collapsed = !collapsed;
        text.style.display = collapsed ? 'none' : '';
        pill.style.padding = collapsed ? '6px' : '5px 9px';
    });

    document.body.appendChild(pill);
}

document.addEventListener('DOMContentLoaded', function () {
    reviLoadWidgetScriptIfNeeded();
    reviRenderDemoPill();

    if (!window.MutationObserver) {
        return;
    }

    var observer = new MutationObserver(function (mutations) {
        for (var i = 0; i < mutations.length; i++) {
            for (var j = 0; j < mutations[i].addedNodes.length; j++) {
                var node = mutations[i].addedNodes[j];
                if (!node || node.nodeType !== 1) {
                    continue;
                }

                if (
                    (node.matches && node.matches('[data-revi-widget-lazy]')) ||
                    (node.querySelector && node.querySelector('[data-revi-widget-lazy]'))
                ) {
                    reviLoadWidgetScriptIfNeeded();
                    observer.disconnect();
                    return;
                }
            }
        }
    });

    observer.observe(document.documentElement, {
        childList: true,
        subtree: true
    });
});
