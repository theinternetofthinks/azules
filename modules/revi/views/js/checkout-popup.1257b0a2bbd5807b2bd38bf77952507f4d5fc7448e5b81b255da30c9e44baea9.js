(function () {
    function loadPopup() {
        var slot = document.querySelector('[data-revi-checkout-popup]');
        if (!slot || slot.hasAttribute('data-revi-popup-requested')) {
            return;
        }

        slot.setAttribute('data-revi-popup-requested', '');
        var request = new XMLHttpRequest();
        request.open('POST', slot.getAttribute('data-popup-endpoint'));
        request.timeout = 6000;
        request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        request.onload = function () {
            if (request.status !== 200) {
                return;
            }

            var response;
            try {
                response = JSON.parse(request.responseText);
            } catch (error) {
                return;
            }
            if (!response || !response.review_link) {
                return;
            }

            var widget = document.createElement('div');
            widget.className = 'revi-widget-' + slot.getAttribute('data-popup-widget');
            widget.setAttribute('data-revi-widget-lazy', '');
            widget.setAttribute('data-revi-type-hint', 'popup');
            widget.setAttribute('data-lang', slot.getAttribute('data-lang'));
            widget.setAttribute('data-country', slot.getAttribute('data-country'));
            widget.setAttribute('data-review-link', response.review_link);
            slot.parentNode.replaceChild(widget, slot);
            if (typeof reviLoadWidgetScriptIfNeeded === 'function') {
                reviLoadWidgetScriptIfNeeded();
            }
        };
        request.send('order_id=' + encodeURIComponent(slot.getAttribute('data-order-id'))
            + '&token=' + encodeURIComponent(slot.getAttribute('data-popup-token')));
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', loadPopup);
    } else {
        loadPopup();
    }
}());
