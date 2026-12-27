<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Copia adaptada de ProductCustomizerCustomModuleFrontController (el
 * mismo endpoint que ya usa la ficha de producto) -- crea la
 * personalización (texto de la técnica elegida + logotipo opcional)
 * contra el carrito actual. El módulo del carrito (cartpersonalizer.js)
 * se encarga DESPUÉS de mover la cantidad a esta nueva personalización y
 * de borrar la línea sin personalizar -- ver ese archivo.
 */
class ProductCustomizerCartCustomModuleFrontController extends ModuleFrontController
{
    public function initContent()
    {
        parent::initContent();

        if (ob_get_length()) {
            ob_end_clean();
        }

        header('Content-Type: application/json');

        if (!$this->context->cart->id) {
            $this->context->cart->add();
            $this->context->cookie->id_cart = (int)$this->context->cart->id;
        }

        /** @var ProductCustomizerCart $module */
        $module = $this->module;

        // Acción auxiliar: el JS la llama tras mover/borrar líneas (y al
        // cargar el carrito) para que las líneas de "cargo único" (Picaje /
        // Pantalla) cuadren con las personalizaciones marcadas "primera vez".
        if (Tools::getValue('action') === 'sync') {
            $changed = false;
            try {
                $changed = $module->syncFeeLines($this->context->cart);
            } catch (\Throwable $e) {
                // no romper el carrito por esto
            }
            die(json_encode(['success' => true, 'changed' => (bool)$changed]));
        }

        $id_product = (int)Tools::getValue('id_product');
        $id_product_attribute = (int)Tools::getValue('id_product_attribute');
        $option_id = (int)Tools::getValue('custom_option_selected');

        if ($id_product <= 0) {
            die(json_encode(['success' => false, 'message' => 'Producto no válido.']));
        }

        if (!ProductCustomizerCart::isCategoryAllowed($id_product)) {
            die(json_encode(['success' => false, 'message' => 'Categoría no permitida para personalización.']));
        }

        $options = $module->getCustomOptionsList();

        $labelText = '';
        if ($option_id > 0 && isset($options[$option_id])) {
            $opt = $options[$option_id];
            $labelText = sprintf('%s (+%.2f €/unid.)', $opt['name'], $opt['price']);
        }

        if (empty($labelText)) {
            die(json_encode(['success' => false, 'message' => 'Elige una técnica de personalización.']));
        }

        // "Primera vez": solo si la técnica tiene cargo asociado y su
        // producto está configurado. El texto lleva el nombre del cargo
        // (p. ej. "Picaje para bordados") y es lo que luego detecta
        // ProductCustomizerCart::syncFeeLines() para añadir la línea de
        // 35 € + IVA al carrito.
        if ((int)Tools::getValue('first_time') === 1) {
            $fee = $module->getFeeForOption($option_id);
            if ($fee && !$fee['available']) {
                // El producto del cargo no existe todavía: se intenta crear
                // y, si sigue sin existir, se avisa en vez de dejar pasar
                // un pedido sin el cargo de 35 €.
                $module->ensureFeeProducts();
                $fee = $module->getFeeForOption($option_id);
                if ($fee && !$fee['available']) {
                    die(json_encode(['success' => false, 'message' => 'No se puede aplicar ahora el cargo de primera vez. Avisa al administrador de la tienda.']));
                }
            }
            if ($fee) {
                $labelText .= sprintf(' + %s (primera vez, +%.2f € único)', $fee['name'], $fee['price']);
            }
        }

        // NOTA: no pasamos $id_product_attribute a estas dos llamadas a
        // propósito -- comprobado en vivo (contra un producto CON tallas/
        // colores) que, tal cual, sin ese parámetro, el paso posterior de
        // "mover cantidad a la nueva personalización" (que sí incluye
        // id_product_attribute explícitamente en su propia URL) deja la
        // línea del carrito con la talla/color correctos igualmente. Se
        // deja así, igual que el endpoint equivalente ya probado de la
        // ficha de producto, para no introducir un comportamiento nuevo
        // sin probar.
        $field_id = ProductCustomizerCart::getOrCreateCustomField($id_product, 'Opción de Personalización', 1);
        if ($field_id) {
            $this->context->cart->addTextFieldToProduct($id_product, $field_id, Product::CUSTOMIZE_TEXTFIELD, $labelText);
        }

        if (isset($_FILES['custom_file']) && !empty($_FILES['custom_file']['tmp_name'])) {
            $file_field_id = ProductCustomizerCart::getOrCreateCustomField($id_product, 'Logotipo adjunto', 0);
            if ($file_field_id) {
                $this->context->cart->addPictureToProduct($id_product, $file_field_id, Product::CUSTOMIZE_FILE, $_FILES['custom_file']['tmp_name']);
            }
        }

        $id_customization = (int)Db::getInstance()->getValue('
            SELECT id_customization
            FROM ' . _DB_PREFIX_ . 'customization
            WHERE id_cart = ' . (int)$this->context->cart->id . '
            AND id_product = ' . (int)$id_product . '
            ORDER BY id_customization DESC
        ');

        die(json_encode([
            'success' => true,
            'id_customization' => $id_customization,
        ]));
    }
}
