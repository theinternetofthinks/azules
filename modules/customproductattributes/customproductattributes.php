<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

class CustomProductAttributes extends Module
{
    public function __construct()
    {
        $this->name = 'customproductattributes';
        $this->tab = 'front_office_features';
        $this->version = '1.0.2';
        $this->author = 'Tu Nombre';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = $this->l('Atributos de Producto Personalizados (Universal)');
        $this->description = $this->l('Módulo polivalente para botones de tallas y colores. Compatible con Elementor y plantillas TPL.');
    }

    public function install()
    {
        return parent::install()
            && $this->registerHook('displayCustomProductAttributes')
            && $this->registerHook('displayProductAdditionalInfo');
    }

    public function uninstall()
    {
        return parent::uninstall();
    }

    /** OPCIÓN 1: Hook personalizado */
    public function hookDisplayCustomProductAttributes($params)
    {
        return $this->renderCustomAttributes();
    }

    /** OPCIÓN 2: Hook nativo para Elementor */
    public function hookDisplayProductAdditionalInfo($params)
    {
        return $this->renderCustomAttributes();
    }

    /** Lógica centralizada */
    protected function renderCustomAttributes()
    {
        $id_product = (int)Tools::getValue('id_product');
        if (!$id_product) {
            return '';
        }

        $context = Context::getContext();
        $product = new Product($id_product, false, $context->language->id);

        $attributes_groups = $product->getAttributesGroups($context->language->id);

        /** Obtener atributos seleccionados */
        $selected_attributes = Tools::getValue('group');
        if (empty($selected_attributes)) {
            $id_product_attribute = (int)Product::getDefaultAttribute($id_product);
            if ($id_product_attribute) {
                $combination_attributes = Product::getAttributesParams($id_product, $id_product_attribute);
                $selected_attributes = [];
                foreach ($combination_attributes as $attr) {
                    $selected_attributes[$attr['id_attribute_group']] = $attr['id_attribute'];
                }
            }
        }

        /** Construcción segura del array */
        $groups = [];
        if (!empty($attributes_groups)) {
            foreach ($attributes_groups as $row) {

                $id_group = $row['id_attribute_group'];

                if (!isset($groups[$id_group])) {
                    $groups[$id_group] = [
                        'id_attribute_group' => $id_group,
                        'group_name' => $row['group_name'] ?? '',
                        'public_name' => $row['public_name'] ?? ($row['group_name'] ?? ''),
                        'group_type' => $row['group_type'] ?? 'select',
                        'attributes' => []
                    ];
                }

                $id_attr = $row['id_attribute'];

                if (!isset($groups[$id_group]['attributes'][$id_attr])) {
                    $is_selected = isset($selected_attributes[$id_group]) &&
                                   $selected_attributes[$id_group] == $id_attr;

                    $groups[$id_group]['attributes'][$id_attr] = [
                        'id_attribute' => $id_attr,
                        'attribute_name' => $row['attribute_name'] ?? '',
                        'attribute_color' => $row['attribute_color'] ?? '',
                        'selected' => $is_selected
                    ];
                }
            }
        }

        $this->context->smarty->assign([
            'custom_attributes_groups' => $groups,
            'cpa_combinations_json' => json_encode($this->getCombinationsPriceMap($id_product)),
        ]);

        return $this->display(__FILE__, 'views/templates/hook/product-attributes.tpl');
    }

    /**
     * Mapa id_product_attribute => atributos + precio (con y sin IVA ya formateado).
     * Lo usa el JS de la plantilla para actualizar el precio al cambiar de variación,
     * porque el refresco AJAX de Creative Elements devuelve el bloque de precio
     * con la combinación por defecto.
     */
    protected function getCombinationsPriceMap($id_product)
    {
        $context = Context::getContext();
        $product = new Product($id_product, false, $context->language->id);
        $rows = $product->getAttributeCombinations($context->language->id);
        if (empty($rows)) {
            return [];
        }

        $locale = method_exists($context, 'getCurrentLocale') ? $context->getCurrentLocale() : null;
        $iso = $context->currency->iso_code;
        $format = function ($amount) use ($locale, $iso, $context) {
            if ($locale) {
                return $locale->formatPrice($amount, $iso);
            }
            return Tools::displayPrice($amount, $context->currency);
        };

        $map = [];
        foreach ($rows as $row) {
            $ipa = (int)$row['id_product_attribute'];
            if (!isset($map[$ipa])) {
                $incl = Product::getPriceStatic($id_product, true, $ipa, 6);
                $excl = Product::getPriceStatic($id_product, false, $ipa, 6);
                $map[$ipa] = [
                    'attributes' => [],
                    'incl' => $format($incl),
                    'excl' => $format($excl),
                ];
            }
            $map[$ipa]['attributes'][] = (int)$row['id_attribute'];
        }

        return $map;
    }
}
