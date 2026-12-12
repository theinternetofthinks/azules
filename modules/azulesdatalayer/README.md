# DataLayer GA4 Ecommerce – azulesdevergara.com

Módulo de PrestaShop 9 que envía al `dataLayer` los eventos **estándar de ecommerce de GA4**
(formato `ecommerce.items[]` de Google). Antes de cada evento se envía `{ ecommerce: null }`.

## Datos de página (en todas las páginas, sin evento)

```js
dataLayer.push({
  page_type: "product",        // index, category, product, cart, order, order-confirmation, search...
  page_language: "es",
  currency: "EUR",
  user_logged_in: false
});
```

## Eventos

| Evento | Cuándo se envía |
|---|---|
| `view_item_list` | Al cargar una categoría, búsqueda, marca, novedades, ofertas o más vendidos |
| `select_item` | Al hacer clic en un producto de esos listados |
| `view_item` | Al cargar la ficha de producto |
| `add_to_cart` | Al añadir unidades al carrito (ficha, listado, página de carrito) |
| `remove_from_cart` | Al quitar unidades o eliminar productos del carrito |
| `view_cart` | Al cargar la página del carrito |
| `begin_checkout` | Al entrar en el proceso de compra (`/pedido`), una vez por carrito |
| `purchase` | En la página de confirmación del pedido, una sola vez por pedido |

## Estructura de un item

```js
{
  item_id: "125",              // configurable: ID, ID-combinación o referencia
  item_name: "Pijama sanitario",
  item_brand: "Marca",
  item_category: "Uniformes",  // ruta de categorías de arriba a abajo
  item_category2: "Sanidad",
  item_variant: "Talla: M, Color: Azul marino",
  price: 24.9,                 // precio unitario (con IVA por defecto)
  quantity: 1,
  index: 0,                    // solo en listados
  item_list_name: "Sanidad"    // solo en listados
}
```

## Ejemplo de purchase

```js
dataLayer.push({
  event: "purchase",
  ecommerce: {
    transaction_id: "XKBKNABJK",   // referencia del pedido en PrestaShop
    value: 89.5,                   // total pagado (con IVA y envío)
    tax: 15.53,
    shipping: 4.95,
    currency: "EUR",
    coupon: "BIENVENIDA10",        // solo si hay cupones
    items: [ /* items */ ]
  }
});
```

## Configuración en GTM (para la agencia)

- **Activadores**: «Evento personalizado» con el nombre de cada evento (`view_item`, `add_to_cart`, `purchase`...).
  Se puede usar uno solo con la regex `^(view_item_list|select_item|view_item|add_to_cart|remove_from_cart|view_cart|begin_checkout|purchase)$`.
- **Etiqueta**: «Google Analytics: evento GA4» con el nombre de evento `{{Event}}` y la opción
  **«Enviar datos de comercio electrónico» → Fuente de datos: Data Layer**.
- Para `purchase`, el valor y el ID de transacción están en `ecommerce.value` y `ecommerce.transaction_id`
  (variables de capa de datos versión 2).

## Opciones del módulo (back office → Módulos → DataLayer GA4 Ecommerce → Configurar)

- **Formato de item_id**: ID de producto, ID-combinación o referencia. Conviene que coincida con Merchant Center.
- **Precios con IVA**: activado por defecto.
- **Modo depuración**: muestra cada evento en la consola del navegador (desactivar en producción).
