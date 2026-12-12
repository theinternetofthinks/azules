/**
 * Componente de doble precio para PrestaShop 9
 * Tema: Azules
 * Función:
 *  - Mostrar precio sin IVA y con IVA
 *  - Actualizar dinámicamente al cambiar combinaciones
 *  - Compatible con Creative Elements
 */

(function () {

  // 1. Localizamos el contenedor del componente
  const dualPrice = document.querySelector('#azules-dual-price');
  if (!dualPrice) {
    console.warn('[dualprice.js] No se encontró #azules-dual-price en la página.');
    return;
  }
  console.log('dualPrice', prices)
  // 2. Función que actualiza los precios en el HTML
  function updatePrices(prices) {
    const excl = dualPrice.querySelector('.price-excl span');
    const incl = dualPrice.querySelector('.price-incl span');

    if (!excl || !incl) {
      console.warn('[dualprice.js] No se encontraron los elementos span dentro del componente.');
      return;
    }

    excl.textContent = prices.price_tax_exc;
    incl.textContent = prices.price;
  }

  // 3. Actualización dinámica cuando cambias combinaciones
  prestashop.on('updatedProduct', function (event) {
    if (event && event.product_prices) {
      updatePrices(event.product_prices);
    }
  });

  // 4. Precio inicial al cargar la página
  if (prestashop.product && prestashop.product.product_prices) {
    updatePrices(prestashop.product.product_prices);
  }

})();