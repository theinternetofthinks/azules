/**
 * Modo «datos de demo»: franja fija en todas las paginas del back office.
 * Los textos y la URL llegan por Media::addJsDef (reviDemoAdminBar).
 */
(function () {
    function render() {
        if (!window.reviDemoAdminBar || document.getElementById('revi-demo-admin-bar') || !document.body) {
            return;
        }

        var cfg = window.reviDemoAdminBar;
        var bar = document.createElement('div');
        bar.id = 'revi-demo-admin-bar';
        bar.className = 'revi-demo-admin-bar';
        bar.setAttribute('role', 'status');

        var strong = document.createElement('strong');
        strong.textContent = cfg.title || 'Revi · demo';
        var text = document.createElement('span');
        text.textContent = cfg.text || '';
        var link = document.createElement('a');
        link.href = cfg.url || '#';
        link.textContent = cfg.cta || '';
        link.className = 'revi-demo-admin-bar__cta';

        bar.appendChild(strong);
        bar.appendChild(text);
        if (cfg.url) {
            bar.appendChild(link);
        }

        document.body.insertBefore(bar, document.body.firstChild);
        document.body.classList.add('revi-demo-admin-bar-active');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', render);
    } else {
        render();
    }
})();
