<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

class ProductCustomizerCustomModuleFrontController extends ModuleFrontController
{
    public function initContent()
    {
        parent::initContent();

        if (ob_get_length()) {
            ob_end_clean();
        }

        header('Content-Type: application/json; charset=utf-8');

        try {
            $cart = $this->context->cart;

            if (!$cart->id) {
                $cart->add();
                $this->context->cookie->id_cart = (int)$cart->id;
                $this->context->cookie->write();
            }

            $idProduct = (int)Tools::getValue('id_product');
            $idProductAttribute = (int)Tools::getValue('id_product_attribute');
            $optionId = (int)Tools::getValue('custom_option_selected');
            $qty = max(1, (int)Tools::getValue('qty', 1));

            if ($idProduct <= 0) {
                $this->jsonError('Producto no válido.');
            }

            if (!ProductCustomizer::isProductAllowed($idProduct)) {
                $this->jsonError('Categoría no permitida para personalización.');
            }

            $options = $this->module->getCustomOptionsList();
            if ($optionId <= 0 || !isset($options[$optionId])) {
                $this->jsonError('Debes seleccionar una técnica de personalización.');
            }

            $option = $options[$optionId];
            $labelText = sprintf(
                '%s (+%.2f €/unidad)',
                $option['name'],
                (float)$option['price']
            );

            // IMPORTANTE:
            // Este endpoint es ahora la única fuente de verdad para crear
            // la customization. No dependemos del formulario de Creative
            // Elements ni de que PrestaShop haya generado el
            // id_customization en una petición anterior.
            $fieldId = ProductCustomizer::getOrCreateCustomField(
                $idProduct,
                'Opción de Personalización',
                Product::CUSTOMIZE_TEXTFIELD
            );

            if (!$fieldId) {
                $this->jsonError('No se pudo crear el campo de personalización.');
            }

            $ok = $cart->addTextFieldToProduct(
                $idProduct,
                $fieldId,
                Product::CUSTOMIZE_TEXTFIELD,
                $labelText
            );

            if (!$ok) {
                $this->jsonError('No se pudo guardar la técnica de personalización.');
            }

            // Si el usuario ha adjuntado un archivo, lo asociamos a la MISMA
            // customization que acabamos de crear/actualizar.
            if (isset($_FILES['custom_file']) && $_FILES['custom_file']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['custom_file']['error'] !== UPLOAD_ERR_OK) {
                    $this->jsonError('No se pudo recibir el archivo adjunto.');
                }

                $fileFieldId = ProductCustomizer::getOrCreateCustomField(
                    $idProduct,
                    'Logotipo adjunto',
                    Product::CUSTOMIZE_FILE
                );

                if (!$fileFieldId) {
                    $this->jsonError('No se pudo crear el campo para el archivo.');
                }

                $fileOk = $cart->addPictureToProduct(
                    $idProduct,
                    $fileFieldId,
                    Product::CUSTOMIZE_FILE,
                    $_FILES['custom_file']['tmp_name']
                );

                if (!$fileOk) {
                    $this->jsonError('No se pudo guardar el archivo adjunto.');
                }
            }

            // Recuperamos la customization ACTIVA del producto en este
            // carrito. Este ID es el que debe viajar en el formulario real
            // de añadir al carrito.
            $idCustomization = (int)Db::getInstance()->getValue(''
                . 'SELECT id_customization '
                . 'FROM `' . _DB_PREFIX_ . 'customization` '
                . 'WHERE id_cart = ' . (int)$cart->id . ' '
                . 'AND id_product = ' . (int)$idProduct . ' '
                . 'AND in_cart = 0 '
                . 'ORDER BY id_customization DESC'
            );

            // En algunos flujos/versiones el registro puede quedar marcado
            // de otra forma inmediatamente después de addTextFieldToProduct.
            // Si no lo encontramos como in_cart=0, buscamos el último del
            // mismo carrito/producto para no perder la referencia.
            if (!$idCustomization) {
                $idCustomization = (int)Db::getInstance()->getValue(''
                    . 'SELECT id_customization '
                    . 'FROM `' . _DB_PREFIX_ . 'customization` '
                    . 'WHERE id_cart = ' . (int)$cart->id . ' '
                    . 'AND id_product = ' . (int)$idProduct . ' '
                    . 'ORDER BY id_customization DESC'
                );
            }

            if (!$idCustomization) {
                $this->jsonError('La personalización se guardó, pero no se pudo obtener su ID.');
            }

            // Devolvemos también la cantidad para que el JS pueda mantener
            // sincronizados el formulario de Elementor y el de PrestaShop.
            $this->jsonSuccess([
                'id_customization' => $idCustomization,
                'id_product' => $idProduct,
                'id_product_attribute' => $idProductAttribute,
                'qty' => $qty,
                'option_id' => $optionId,
                'option_name' => $option['name'],
                'option_price' => (float)$option['price'],
                'file_received' => isset($_FILES['custom_file']) && $_FILES['custom_file']['error'] === UPLOAD_ERR_OK,
            ]);
        } catch (Throwable $e) {
            $this->jsonError('Error al guardar la personalización: ' . $e->getMessage());
        }
    }

    private function jsonSuccess(array $data = [])
    {
        die(json_encode(
            array_merge(['success' => true], $data),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ));
    }

    private function jsonError($message)
    {
        die(json_encode([
            'success' => false,
            'message' => (string)$message
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
