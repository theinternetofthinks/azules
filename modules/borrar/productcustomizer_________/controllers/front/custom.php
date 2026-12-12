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

        header('Content-Type: application/json');

        if (!$this->context->cart->id) {
            $this->context->cart->add();
            $this->context->cookie->id_cart = (int)$this->context->cart->id;
        }

        $id_product = (int)Tools::getValue('id_product');
        $id_product_attribute = (int)Tools::getValue('id_product_attribute');
        $option_id = (int)Tools::getValue('custom_option_selected');

        if ($id_product <= 0) {
            die(json_encode(['success' => false, 'message' => 'Producto no válido.']));
        }

        /** @var ProductCustomizer $module */
        $module = $this->module;

        if (!ProductCustomizer::isProductAllowed($id_product)) {
            die(json_encode(['success' => false, 'message' => 'Categoría no permitida para personalización.']));
        }

        $options = $module->getCustomOptionsList();

        $labelText = '';
        if ($option_id > 0 && isset($options[$option_id])) {
            $opt = $options[$option_id];
            $labelText = sprintf('%s (+%.2f €/unid.)', $opt['name'], $opt['price']);
        }

        if (!empty($labelText)) {
            $field_id = ProductCustomizer::getOrCreateCustomField($id_product, 'Opción de Personalización', 1);
            if ($field_id) {
                $this->context->cart->addTextFieldToProduct($id_product, $field_id, Product::CUSTOMIZE_TEXTFIELD, $labelText);
            }
        }

        if (isset($_FILES['custom_file']) && !empty($_FILES['custom_file']['tmp_name'])) {
            $file_field_id = ProductCustomizer::getOrCreateCustomField($id_product, 'Logotipo adjunto', 0);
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
            'id_customization' => $id_customization
        ]));
    }
}