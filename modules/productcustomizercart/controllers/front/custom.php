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
            $minInfo = ['eligible_qty' => 0, 'min_required' => 0];
            try {
                $minInfo = $module->getCartMinInfo($this->context->cart);
            } catch (\Throwable $e) {
                // idem
            }
            die(json_encode([
                'success' => true,
                'changed' => (bool)$changed,
                'eligible_qty' => (int)$minInfo['eligible_qty'],
                'min_required' => (int)$minInfo['min_required'],
            ]));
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

        // Mínimo de unidades: se cuenta el TOTAL del carrito de productos de
        // las categorías personalizables, no solo la línea que se personaliza
        // (la línea de partida ya está en el carrito, así que ya cuenta).
        $minQty = (int)$options[$option_id]['min'];
        if ($minQty > 1) {
            $eligible = (int)$module->getCartMinInfo($this->context->cart)['eligible_qty'];
            if ($eligible < $minQty) {
                die(json_encode(['success' => false, 'message' => sprintf(
                    'Esta técnica requiere un mínimo de %d prendas personalizables en el carrito (ahora hay %d). Puedes sumar unidades de distintos productos.',
                    $minQty,
                    $eligible
                )]));
            }
        }

        // Logotipo obligatorio: siempre en las técnicas sin cargo (Vinilo) y,
        // en Bordado / Serigrafía, solo cuando es la primera vez.
        $needsLogo = empty($options[$option_id]['fee']) || (int)Tools::getValue('first_time') === 1;
        if ($needsLogo && (!isset($_FILES['custom_file']) || empty($_FILES['custom_file']['tmp_name']))) {
            die(json_encode(['success' => false, 'message' => 'Sube el logotipo: es obligatorio para esta personalización.']));
        }

        // Se valida y se guarda el logotipo ANTES de crear la personalización
        // (si el archivo no vale no se deja nada a medias). Se guarda en
        // /upload/ igual que hace PrestaShop con los archivos de
        // personalización, y es ese nombre de archivo lo que se registra: así
        // aparece luego en el pedido (administración y ficha del cliente).
        $storedLogo = '';
        if ($needsLogo) {
            $up = $_FILES['custom_file'];
            if ((int)$up['error'] !== UPLOAD_ERR_OK) {
                die(json_encode(['success' => false, 'message' => 'No se ha podido subir el archivo (¿es demasiado grande?). Prueba con otro de menos de 10 MB.']));
            }
            $ext = strtolower(pathinfo((string)$up['name'], PATHINFO_EXTENSION));
            $imageExts = ['png', 'jpg', 'jpeg', 'gif', 'webp'];
            $allowedExts = array_merge($imageExts, ['pdf', 'ai', 'eps']);
            if (!in_array($ext, $allowedExts, true)) {
                die(json_encode(['success' => false, 'message' => 'Formato de logotipo no admitido. Sube un archivo PNG, JPG, GIF, WEBP, PDF, AI o EPS.']));
            }
            if ((int)$up['size'] > 10 * 1024 * 1024) {
                die(json_encode(['success' => false, 'message' => 'El archivo pesa más de 10 MB. Sube uno más ligero.']));
            }
            $isImage = in_array($ext, $imageExts, true);
            if ($isImage && @getimagesize($up['tmp_name']) === false) {
                die(json_encode(['success' => false, 'message' => 'El archivo no es una imagen válida.']));
            }

            $storedLogo = md5(uniqid((string)mt_rand(0, mt_getrandmax()), true)) . '.' . $ext;
            $dest = _PS_UPLOAD_DIR_ . $storedLogo;
            if (!move_uploaded_file($up['tmp_name'], $dest)) {
                die(json_encode(['success' => false, 'message' => 'No se ha podido guardar el logotipo en el servidor.']));
            }
            // Miniatura "_small" (la usa PrestaShop al mostrar la personalización).
            $thumbOk = false;
            if ($isImage) {
                try {
                    $thumbOk = ImageManager::resize($dest, $dest . '_small', 200, 200);
                } catch (\Throwable $e) {
                    $thumbOk = false;
                }
            }
            if (!$thumbOk) {
                @copy($dest, $dest . '_small');
            }
        }

        // "Primera vez": solo si la técnica tiene cargo asociado y su
        // producto está configurado. El texto lleva el nombre del cargo
        // (p. ej. "Picaje para bordados") y es lo que luego detecta
        // ProductCustomizerCart::syncFeeLines() para añadir la línea de
        // 35 € + IVA al carrito.
        if ((int)Tools::getValue('first_time') === 1) {
            $fee = $module->getFeeForOption($option_id);
            if ($fee && !$fee['available']) {
                // Los productos de cargo se crean desde el panel de
                // administración (instalar / abrir la configuración del
                // módulo). Aquí no se pueden crear, así que se avisa en vez
                // de dejar pasar un pedido sin el cargo de 35 €.
                die(json_encode(['success' => false, 'message' => 'No se puede aplicar ahora el cargo de primera vez. Avisa al administrador de la tienda.']));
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

        if ($storedLogo !== '') {
            $file_field_id = ProductCustomizerCart::getOrCreateCustomField($id_product, 'Logotipo adjunto', 0);
            if ($file_field_id) {
                $this->context->cart->addPictureToProduct($id_product, $file_field_id, Product::CUSTOMIZE_FILE, $storedLogo);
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
