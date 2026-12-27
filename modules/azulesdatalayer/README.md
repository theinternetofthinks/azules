# DataLayer GA4 Ecommerce – azulesdevergara.com

Módulo de PrestaShop 9 que envía al `dataLayer` los eventos **estándar de ecommerce de GA4**
(formato `ecommerce.items[]` de Google). Antes de cada evento de ecommerce se envía `{ ecommerce: null }`.

Versión 1.1.0.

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

| Evento | Cuándo se envía | Dónde se genera |
|---|---|---|
| `view_item_list` | Al cargar una categoría, búsqueda, marca, proveedor, novedades, ofertas o más vendidos | PHP (página) |
| `search` | Al cargar la página de resultados de búsqueda, con `search_term` | PHP (página) |
| `select_item` | Al hacer clic en un producto de un listado | JS |
| `view_item` | Al cargar la ficha de producto | PHP (página) |
| `add_to_cart` | Al añadir unidades al carrito (ficha, listado, carrito, modal) | JS |
| `remove_from_cart` | Al quitar unidades o eliminar productos del carrito | JS |
| `view_cart` | Al cargar la página del carrito | PHP (página) |
| `begin_checkout` | Al entrar en el proceso de compra (`/pedido`), una vez por carrito | PHP (página) |
| `add_shipping_info` | Al elegir el transportista en el checkout | JS |
| `add_payment_info` | Al elegir el método de pago en el checkout | JS |
| `purchase` | En la página de confirmación del pedido, una sola vez por pedido | PHP (hook) |
| `login` | Tras iniciar sesión, con `method: "email"` | PHP (hook, en la página siguiente) |
| `sign_up` | Tras crear una cuenta nueva, con `method: "email"` | PHP (hook, en la página siguiente) |

### Parámetros de los eventos de checkout y compra

- `add_shipping_info`: `currency`, `value`, `shipping_tier` (nombre del transportista), `items`.
- `add_payment_info`: `currency`, `value`, `payment_type` (texto de la opción de pago), `items`.
- `purchase`: `transaction_id`, `value` (total pagado), `tax`, `shipping`, `currency`, `items` y, si hay, `coupon`.

Los eventos de checkout se disparan al **cambiar** la selección. Si el transportista o el pago ya vienen
marcados por defecto y el cliente no los cambia, no se envían.

### login y sign_up

Son eventos de servidor: se marcan en una cookie al iniciar sesión o registrarse, y se envían en la
página siguiente (PrestaShop redirige tras esas acciones). Si el registro también dispara el login,
prevalece `sign_up`.

## Estructura de un item

```js
{
  item_id: "125",              // configurable: ID, ID-combinación o referencia
  item_name: "Pijama sanitario",
  item_brand: "Marca",
  item_category: "Uniformes",  // ruta de categorías de arriba a abajo
  item_category2: "Sanidad",
  item_variant: "Azul marino / M",  // formato único: valores de la combinación por grupo, separados por " / "
  price: 24.9,                 // precio unitario (con IVA por defecto)
  quantity: 1,
  index: 0,                    // solo en listados
  item_list_name: "Uniformes"  // solo en listados
}
```

### item_variant

Mismo formato en ficha, listado, carrito y pedido: los valores de la combinación ordenados por la
posición del grupo de atributos en el back office, separados por `" / "`. Por ejemplo, si el grupo
Color va antes que Talla: `"Marino / 48"`. Si el orden de grupos no es el deseado, se cambia en
Catálogo → Atributos (posición de cada grupo).

## Configuración en GTM (para la agencia)

- **Activadores**: «Evento personalizado» con el nombre de cada evento (`view_item`, `add_to_cart`, `purchase`...).
  Se puede usar uno solo con la regex `^(view_item_list|select_item|view_item|add_to_cart|remove_from_cart|view_cart|begin_checkout|add_shipping_info|add_payment_info|purchase|search|login|sign_up)$`.
- **Etiqueta**: «Google Analytics: evento GA4» con el nombre de evento `{{Event}}` y la opción
  **«Enviar datos de comercio electrónico» → Fuente de datos: Data Layer**.
- Para `purchase`, el valor y el ID de transacción están en `ecommerce.value` y `ecommerce.transaction_id`
  (variables de capa de datos versión 2).
- Para `search`, el término está en `search_term`; para `login` y `sign_up`, en `method`.

## Opciones del módulo (back office → Módulos → DataLayer GA4 Ecommerce → Configurar)

- **Formato de item_id**: ID de producto, ID-combinación o referencia. Conviene que coincida con Merchant Center.
- **Precios con IVA**: activado por defecto.
- **Modo depuración**: muestra cada evento en la consola del navegador (desactivar en producción).

## Actualización desde 1.0.1

Subir el módulo y actualizarlo desde el back office (o reinstalar). La versión 1.1.0 incluye
`upgrade/upgrade-1.1.0.php`, que registra los hooks `actionAuthentication` y `actionCustomerAccountAdd`
necesarios para `login` y `sign_up`.

## Pruebas recomendadas

1. Activar el modo depuración y revisar la consola en cada paso del embudo: listado, búsqueda, ficha, carrito, checkout.
2. En `/pedido`, cambiar de transportista y de método de pago: deben aparecer `add_shipping_info` y `add_payment_info`.
3. Cerrar sesión, iniciar sesión y registrar una cuenta de prueba: `login` y `sign_up` en la página siguiente.
4. Hacer una compra de prueba y comprobar que `purchase` aparece una sola vez, también al recargar la confirmación.
