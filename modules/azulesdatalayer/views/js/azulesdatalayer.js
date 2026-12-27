/**
 * Azules de Vergara - DataLayer GA4 Ecommerce
 *
 * - add_to_cart / remove_from_cart: compara el carrito antes y después de cada
 *   evento "updateCart" de PrestaShop (ficha, listado, carrito, modal...).
 * - select_item: clic en un producto de un listado.
 * - add_shipping_info: al elegir transportista en el checkout.
 * - add_payment_info: al elegir método de pago en el checkout.
 */
(function () {
  'use strict';

  var cfg = window.azulesDLConfig || {};
  var snapshot = null;
  var queue = Promise.resolve();
  var lastShippingKey = null;
  var lastPaymentKey = null;

  function log() {
    if (cfg.debug && window.console) {
      console.log.apply(console, ['[azulesDL]'].concat([].slice.call(arguments)));
    }
  }

  function push(eventName, ecommerce) {
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({ ecommerce: null });
    var obj = { event: eventName, ecommerce: ecommerce };
    window.dataLayer.push(obj);
    log(obj);
  }

  function clean(item, qty) {
    var c = {};
    Object.keys(item).forEach(function (k) {
      if (k !== '_key') { c[k] = item[k]; }
    });
    if (qty !== undefined) { c.quantity = qty; }
    return c;
  }

  function toMap(items) {
    var m = {};
    (items || []).forEach(function (i) { if (i && i._key) { m[i._key] = i; } });
    return m;
  }

  function itemsValue(items) {
    var t = 0;
    items.forEach(function (i) { t += (Number(i.price) || 0) * (Number(i.quantity) || 0); });
    return Math.round(t * 100) / 100;
  }

  function fetchCart() {
    if (!cfg.ajaxUrl || !window.fetch) { return Promise.resolve(null); }
    var url = cfg.ajaxUrl + (cfg.ajaxUrl.indexOf('?') > -1 ? '&' : '?') + '_=' + Date.now();
    return fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) { return d && Array.isArray(d.items) ? d.items : null; })
      .catch(function () { return null; });
  }

  function getSnapshot() {
    if (snapshot) { return Promise.resolve(snapshot); }
    if (window.azulesDL && Array.isArray(window.azulesDL.cartItems)) {
      snapshot = toMap(window.azulesDL.cartItems);
      return Promise.resolve(snapshot);
    }
    return fetchCart().then(function (items) {
      snapshot = toMap(items || []);
      return snapshot;
    });
  }

  function diff(oldMap, newMap) {
    var added = [];
    var removed = [];
    var keys = {};
    Object.keys(oldMap).forEach(function (k) { keys[k] = true; });
    Object.keys(newMap).forEach(function (k) { keys[k] = true; });

    Object.keys(keys).forEach(function (k) {
      var o = oldMap[k];
      var n = newMap[k];
      var dq = (n ? Number(n.quantity) : 0) - (o ? Number(o.quantity) : 0);
      if (dq > 0) { added.push(clean(n, dq)); }
      if (dq < 0) { removed.push(clean(o, -dq)); }
    });

    return { added: added, removed: removed };
  }

  function onCartUpdate() {
    queue = queue.then(function () {
      return getSnapshot().then(function (oldMap) {
        return fetchCart().then(function (items) {
          if (!items) { return; }
          var newMap = toMap(items);
          var d = diff(oldMap, newMap);
          snapshot = newMap;
          window.azulesDL = window.azulesDL || {};
          window.azulesDL.cartItems = items;

          if (d.added.length) {
            push('add_to_cart', { currency: cfg.currency, value: itemsValue(d.added), items: d.added });
          }
          if (d.removed.length) {
            push('remove_from_cart', { currency: cfg.currency, value: itemsValue(d.removed), items: d.removed });
          }
        });
      });
    });
  }

  function onListClick(e) {
    var list = window.azulesDL && window.azulesDL.listItems;
    if (!list || !list.length || !e.target.closest) { return; }

    var link = e.target.closest('a');
    if (!link) { return; }
    var mini = link.closest('[data-id-product]');
    if (!mini) { return; }

    var key = (mini.getAttribute('data-id-product') || '0') + '-' +
      (mini.getAttribute('data-id-product-attribute') || '0') + '-0';
    var found = null;
    for (var i = 0; i < list.length; i++) {
      if (list[i]._key === key) { found = list[i]; break; }
    }
    if (!found) {
      var pid = (mini.getAttribute('data-id-product') || '') + '-';
      for (var j = 0; j < list.length; j++) {
        if (list[j]._key.indexOf(pid) === 0) { found = list[j]; break; }
      }
    }
    if (!found) { return; }

    push('select_item', {
      item_list_name: window.azulesDL.listName || '',
      items: [clean(found)]
    });
  }

  /* ------------------------------------------------------------------ */
  /* Checkout: transportista y método de pago                            */
  /* ------------------------------------------------------------------ */

  /** Texto de la etiqueta asociada a un input (radio) */
  function labelText(input) {
    var txt = '';
    var labels = document.getElementsByTagName('label');
    for (var i = 0; i < labels.length; i++) {
      if (input.id && labels[i].htmlFor === input.id) { txt = labels[i].textContent; break; }
    }
    if (!txt && input.closest) {
      var wrap = input.closest('label');
      if (wrap) { txt = wrap.textContent; }
    }
    return txt.replace(/\s+/g, ' ').trim().slice(0, 100);
  }

  function carrierName(input) {
    var row = input.closest ? input.closest('.delivery-option') : null;
    var el = row ? row.querySelector('.carrier-name') : null;
    var txt = el ? el.textContent : labelText(input);
    return txt.replace(/\s+/g, ' ').trim().slice(0, 100);
  }

  /** Items actuales del carrito, en el mismo formato que ecommerce.items */
  function checkoutItems() {
    var items = (window.azulesDL && window.azulesDL.cartItems) || [];
    return items.map(function (i) { return clean(i); });
  }

  function onCheckoutChange(e) {
    var t = e.target;
    if (!t || t.tagName !== 'INPUT' || !t.checked) { return; }
    var name = t.getAttribute('name') || '';

    // Transportista: name="delivery_option[ID]"
    if (name.indexOf('delivery_option') === 0) {
      if (t.value === lastShippingKey) { return; }
      lastShippingKey = t.value;
      var shipItems = checkoutItems();
      push('add_shipping_info', {
        currency: cfg.currency,
        value: itemsValue(shipItems),
        shipping_tier: carrierName(t),
        items: shipItems
      });
      return;
    }

    // Método de pago: name="payment-option"
    if (name === 'payment-option') {
      if (t.value === lastPaymentKey) { return; }
      lastPaymentKey = t.value;
      var payItems = checkoutItems();
      push('add_payment_info', {
        currency: cfg.currency,
        value: itemsValue(payItems),
        payment_type: labelText(t),
        items: payItems
      });
    }
  }

  function init() {
    // Captura el estado del carrito al cargar la página
    queue = queue.then(getSnapshot);

    if (window.prestashop && typeof window.prestashop.on === 'function') {
      window.prestashop.on('updateCart', onCartUpdate);
    }

    document.addEventListener('click', onListClick, true);
    document.addEventListener('change', onCheckoutChange, true);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
