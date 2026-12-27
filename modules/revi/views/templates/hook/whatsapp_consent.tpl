{**
 * 2007-2026 Revi.io
 *
 * @author    Revi.io <hola@revi.io>
 * @copyright 2007-2026 Revi.io
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *
 * Casilla opcional de invitaciones por WhatsApp (8.12.0). Sin marcar por defecto y fuera de
 * los formularios de pago: no condiciona la compra. El texto (ReviWhatsAppConsentTexts) llega
 * ya escapado desde ReviWhatsAppConsent::renderHtml().
 *}
<div class="revi-wa-consent" style="margin:0 0 1rem;">
    <div style="display:flex;align-items:flex-start;gap:0.5rem;">
        <input type="checkbox" id="revi-wa-consent" value="1" autocomplete="off" style="margin-top:0.25rem;flex:0 0 auto;"
            data-revi-wa-consent="1"
            data-url="{$reviWaConsentUrl|escape:'htmlall':'UTF-8'}"
            data-token="{$reviWaConsentToken|escape:'htmlall':'UTF-8'}"
            data-text-sha256="{$reviWaConsentHash|escape:'htmlall':'UTF-8'}"
            {if $reviWaConsentChecked}checked="checked" data-saved="1"{else}data-saved="0"{/if}>
        <label for="revi-wa-consent" style="float:none;flex:1 1 auto;width:auto;min-width:0;padding:0;text-align:start;font-weight:normal;margin:0;cursor:pointer;">{$reviWaConsentHtml nofilter}</label>
    </div>
</div>
<script>
{literal}
(function () {
    if (window.reviWaConsentBound) {
        return;
    }
    window.reviWaConsentBound = true;

    // Una peticion cada vez; si el comprador cambia de idea mientras tanto, al terminar se
    // envia el ultimo estado. data-saved guarda lo que consta en el servidor.
    function body(input, granted) {
        return 'ajax=1&granted=' + (granted ? '1' : '0')
            + '&token=' + encodeURIComponent(input.getAttribute('data-token') || '')
            + '&text_sha256=' + encodeURIComponent(input.getAttribute('data-text-sha256') || '');
    }

    function show(input, checked) {
        input.checked = checked;
        // Tema por defecto de PrestaShop 1.6: uniform.js dibuja la casilla aparte.
        if (window.jQuery && window.jQuery.uniform && typeof window.jQuery.uniform.update === 'function') {
            window.jQuery.uniform.update(input);
        }
    }

    function sync(input, attempt) {
        var wanted = input.checked;
        input.reviWaPending = true;
        var request = new XMLHttpRequest();
        request.open('POST', input.getAttribute('data-url'), true);
        request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        request.onreadystatechange = function () {
            if (request.readyState !== 4) {
                return;
            }
            var saved = false;
            try {
                saved = request.status === 200 && JSON.parse(request.responseText).ok === true;
            } catch (e) {
                saved = false;
            }
            input.reviWaPending = false;
            if (saved) {
                input.setAttribute('data-saved', wanted ? '1' : '0');
                if (input.checked !== wanted) {
                    sync(input, 0);
                }
                return;
            }
            if (!wanted && attempt < 2) {
                // Retirar la marca tiene que llegar: se reintenta.
                sync(input, attempt + 1);
                return;
            }
            if (wanted) {
                // La marca no consta: casilla sin marcar y retirada por si el servidor si la guardo.
                show(input, false);
                input.setAttribute('data-saved', '0');
                var revoke = new XMLHttpRequest();
                revoke.open('POST', input.getAttribute('data-url'), true);
                revoke.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                revoke.send(body(input, false));
                return;
            }
            // La retirada no consta: la casilla refleja que la marca puede seguir guardada.
            show(input, true);
            input.setAttribute('data-saved', '1');
        };
        request.send(body(input, wanted));
    }

    document.addEventListener('change', function (event) {
        var input = event.target;
        if (!input || !input.getAttribute || input.getAttribute('data-revi-wa-consent') !== '1') {
            return;
        }
        if (!input.reviWaPending) {
            sync(input, 0);
        }
    });

    // Si el comprador sale de la pagina con un cambio sin guardar, se envia igualmente.
    window.addEventListener('pagehide', function () {
        var input = document.getElementById('revi-wa-consent');
        if (!input || !navigator.sendBeacon) {
            return;
        }
        var saved = input.getAttribute('data-saved') === '1';
        if (input.reviWaPending || input.checked !== saved) {
            navigator.sendBeacon(input.getAttribute('data-url'), new Blob([body(input, input.checked)], {type: 'application/x-www-form-urlencoded'}));
        }
    });
})();
{/literal}
</script>
