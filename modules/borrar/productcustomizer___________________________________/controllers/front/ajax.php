<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

class ProductCustomizerAjaxModuleFrontController extends ModuleFrontController
{
    public function initContent()
    {
        parent::initContent();
        header('Content-Type: application/json');

        $id_product = (int)Tools::getValue('id_product');
        $id_product_attribute = (int)Tools::getValue('id_product_attribute');
        $id_option = (int)Tools::getValue('custom_option_selected');
        $qty = (int)Tools::getValue('qty', 1);

        if (!$id_product) {
            die(json_encode(['success' => false, 'message' => 'ID de producto no válido']));
        }

        // 1. Iniciar carrito si no existe
        if (!$this->context->cart->id) {
            $this->context->cart->add();
            $this->context->cookie->id_cart = (int)$this->context->cart->id;
        }

        $db = Db::getInstance();

        // 2. Comprobar o crear el campo nativo de personalización
        $id_customization_field = (int)$db->getValue('
            SELECT id_customization_field 
            FROM `' . _DB_PREFIX_ . 'customization_field` 
            WHERE id_product = ' . $id_product . ' 
            AND type = 1 AND is_deleted = 0
        ');

        if (!$id_customization_field) {
            $db->insert('customization_field', [
                'id_product' => $id_product,
                'type' => 1,
                'is_required' => 0,
                'is_deleted' => 0
            ]);
            $id_customization_field = (int)$db->Insert_ID();

            // Insertar nombres en TODOS los idiomas instalados
            $languages = Language::getLanguages(false);
            foreach ($languages as $lang) {
                $db->execute('
                    INSERT INTO `' . _DB_PREFIX_ . 'customization_field_lang` (`id_customization_field`, `id_lang`, `id_shop`, `name`)
                    VALUES (' . $id_customization_field . ', ' . (int)$lang['id_lang'] . ', ' . (int)$this->context->shop->id . ', "Personalización")
                    ON DUPLICATE KEY UPDATE `name` = "Personalización"
                ');
            }

            // Forzar producto a personalizable
            $db->execute('UPDATE `' . _DB_PREFIX_ . 'product` SET `customizable` = 1, `text_fields` = 1 WHERE `id_product` = ' . $id_product);
            $db->execute('UPDATE `' . _DB_PREFIX_ . 'product_shop` SET `customizable` = 1, `text_fields` = 1 WHERE `id_product` = ' . $id_product . ' AND `id_shop` = ' . (int)$this->context->shop->id);
        }

        // 3. Preparar texto de la opción seleccionada
        $textValue = "Opción ID: " . $id_option;
        if (isset($_FILES['custom_file']) && $_FILES['custom_file']['error'] === UPLOAD_ERR_OK) {
            $textValue .= " | Archivo: " . $_FILES['custom_file']['name'];
        }

        // 4. Usar el método nativo del carrito para inyectar el campo de texto
        $this->context->cart->addTextFieldToProduct(
            $id_product,
            $id_customization_field,
            Product::CUSTOMIZE_TEXTFIELD,
            $textValue
        );

        // 5. Obtener el ID de la personalización recién registrada
        $id_customization = (int)$db->getValue('
            SELECT id_customization 
            FROM `' . _DB_PREFIX_ . 'customization` 
            WHERE id_cart = ' . (int)$this->context->cart->id . ' 
            AND id_product = ' . $id_product . ' 
            AND in_cart = 1 
            ORDER BY id_customization DESC
        ');

        // 6. Actualizar las cantidades del producto asignando el ID obtenido
        if ($id_customization > 0) {
            $this->context->cart->updateQty(
                $qty,
                $id_product,
                $id_product_attribute,
                $id_customization,
                'up'
            );
        }

        // 7. Resetear la caché interna de PHP del carrito
        unset($this->context->cart->products);
        $this->context->cart->getPackageList(true);

        // 8. Presentar el objeto del carrito para enviarlo al JS
        $cartPresenter = new PrestaShop\PrestaShop\Adapter\Presenter\Cart\CartPresenter();
        $presentedCart = $cartPresenter->present($this->context->cart);

        die(json_encode([
            'success' => true,
            'id_customization' => $id_customization,
            'cart' => $presentedCart
        ]));
    }
}