<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

class ReviCatalogVariantsModel
{
    const MAX_VARIANTS = 2048;
    const MAX_OPTIONS = 12;

    public static function hooks()
    {
        return array(
            'actionObjectCombinationAddAfter',
            'actionObjectCombinationUpdateAfter',
            'actionObjectCombinationDeleteAfter',
            'actionAttributeCombinationSave',
            'actionAttributeSave',
            'actionAttributeGroupSave',
        );
    }

    /**
     * Read one product's complete storefront variant set in the shop language.
     * NULL means no complete set can be sent. FALSE means retry the read.
     * An empty variable set explicitly removes the listing from the catalogue.
     */
    public static function snapshot($idProduct, $idLang, $idShop, $productType, $productSku)
    {
        if ($idProduct <= 0 || $idShop <= 0 || $idLang <= 0) {
            return null;
        }

        // Only the default language publishes the set. The same product can be
        // uploaded repeatedly in a batch, once per shop locale.
        if ((int) Configuration::get('PS_LANG_DEFAULT', null, null, (int) $idShop) !== (int) $idLang) {
            return null;
        }

        // The outer rows distinguish an absent shop product, a native simple
        // product, and a variable product whose combinations belong to other shops.
        $sql = 'SELECT PS.visibility, PA.id_product_attribute AS variant_id, PAS.id_shop AS variant_shop,
                PA.reference AS sku, A.id_attribute_group AS group_id,
                AGL.public_name AS option_name, AL.name AS option_value
            FROM ' . _DB_PREFIX_ . 'product_shop PS
            LEFT JOIN ' . _DB_PREFIX_ . 'product_attribute PA ON PA.id_product = PS.id_product
            LEFT JOIN ' . _DB_PREFIX_ . 'product_attribute_shop PAS
                ON PAS.id_product_attribute = PA.id_product_attribute AND PAS.id_shop = PS.id_shop
            LEFT JOIN ' . _DB_PREFIX_ . 'product_attribute_combination PAC
                ON PAC.id_product_attribute = PAS.id_product_attribute
            LEFT JOIN ' . _DB_PREFIX_ . 'attribute A ON A.id_attribute = PAC.id_attribute
            LEFT JOIN ' . _DB_PREFIX_ . 'attribute_group_lang AGL
                ON AGL.id_attribute_group = A.id_attribute_group AND AGL.id_lang = ' . (int) $idLang . '
            LEFT JOIN ' . _DB_PREFIX_ . 'attribute_lang AL
                ON AL.id_attribute = A.id_attribute AND AL.id_lang = ' . (int) $idLang . '
            WHERE PS.id_product = ' . (int) $idProduct . ' AND PS.id_shop = ' . (int) $idShop . '
            ORDER BY PA.id_product_attribute, A.id_attribute_group
            LIMIT ' . (self::MAX_VARIANTS * self::MAX_OPTIONS + 1);

        try {
            $rows = Db::getInstance()->executeS($sql, true, false);
        } catch (Exception $e) {
            return false;
        }
        if (!is_array($rows)) {
            return false;
        }
        if (!$rows) {
            return null;
        }
        if ($rows[0]['visibility'] === 'none') {
            return array('kind' => 'variable', 'variants' => array());
        }
        if (count($rows) > self::MAX_VARIANTS * self::MAX_OPTIONS) {
            return null;
        }

        $hasCombinations = $productType === 'combinations' || $rows[0]['variant_id'] !== null;
        if (!$hasCombinations) {
            $sku = trim((string) $productSku);
            return array('kind' => 'simple', 'variants' => array(), 'sku' => self::fits($sku, 191) ? $sku : null);
        }

        $variants = array();
        $groups = array();
        foreach ($rows as $row) {
            if ($row['variant_shop'] === null) {
                continue;
            }

            $id = (string) $row['variant_id'];
            $sku = trim((string) $row['sku']);
            $group = (int) $row['group_id'];
            $name = trim((string) $row['option_name']);
            $value = trim((string) $row['option_value']);
            if (!preg_match('/^[1-9][0-9]*$/D', $id) || $group <= 0 || isset($groups[$id][$group])
                || !self::fits($name, 100) || !self::fits($value, 191) || ($sku !== '' && !self::fits($sku, 191))) {
                return null;
            }

            if (!isset($variants[$id])) {
                $variants[$id] = array('id' => $id, 'sku' => $sku === '' ? null : $sku, 'options' => array());
            }
            $variants[$id]['options'][] = array('name' => $name, 'value' => $value);
            $groups[$id][$group] = true;
            if (count($variants) > self::MAX_VARIANTS || count($variants[$id]['options']) > self::MAX_OPTIONS) {
                return null;
            }
        }

        return array('kind' => 'variable', 'variants' => array_values($variants));
    }

    public static function markCombinationPending($id)
    {
        if ((int) $id <= 0 || ReviGeneralModel::isDemoMode()) {
            return;
        }

        $idProduct = Db::getInstance()->getValue('SELECT id_product FROM ' . _DB_PREFIX_ . 'product_attribute
            WHERE id_product_attribute = ' . (int) $id, false);
        ReviCategoryPathsModel::markProductPending((int) $idProduct);
    }

    public static function markOptionPending($id, $group = false)
    {
        if ((int) $id <= 0 || ReviGeneralModel::isDemoMode()) {
            return;
        }

        $attributeKey = $group ? 'A.id_attribute_group' : 'A.id_attribute';
        Db::getInstance()->execute('UPDATE ' . _DB_PREFIX_ . 'revi_products
            SET date_sent = \'1970-01-01 00:00:00\', category_revision=category_revision+1, category_retry_after=NULL
            WHERE id_product IN (
                SELECT PA.id_product
                FROM ' . _DB_PREFIX_ . 'attribute A
                JOIN ' . _DB_PREFIX_ . 'product_attribute_combination PAC ON PAC.id_attribute = A.id_attribute
                JOIN ' . _DB_PREFIX_ . 'product_attribute PA ON PA.id_product_attribute = PAC.id_product_attribute
                WHERE ' . $attributeKey . ' = ' . (int) $id . ')');
    }

    private static function fits($text, $limit)
    {
        return preg_match('/\A[^\x00-\x1F\x7F]{1,' . (int) $limit . '}\z/u', $text) === 1;
    }
}
