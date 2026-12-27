<?php
/**
 * 2007-2026 Revi.io
 *
 * @license Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Evita el Product duplicado en la ficha (8.13.0, plan de choque, punto 3, pieza 5).
 *
 * Desde PrestaShop 8.1 el tema Classic (y otros temas o módulos SEO) imprime su propio
 * JSON-LD `Product`. Cuando Revi publica el suyo, la ficha acaba con dos nodos del mismo
 * producto y solo uno lleva nota y opiniones. Con REVI_REPLACE_THEME_PRODUCT_SCHEMA = 1,
 * `actionOutputHTMLBefore` (PS 1.7.1+) retira del HTML final los bloques JSON-LD ajenos que
 * solo contienen `Product`/`ProductGroup`. Es el equivalente del modo «auto» de WooCommerce
 * (REVI_REMOVE_WC_PRODUCT_SCHEMA).
 *
 * Límites deliberados: solo actúa si el HTML ya contiene el bloque de Revi
 * (`data-revi-schema="product"`); no toca un bloque que mezcle otros tipos (`@graph` con
 * BreadcrumbList, Organization…), ni el microdata `itemprop` de temas antiguos, ni un JSON
 * que no se pueda decodificar. Ante cualquier error devuelve el HTML intacto.
 */
class ReviThemeProductSchema
{
    const CONFIG_KEY = 'REVI_REPLACE_THEME_PRODUCT_SCHEMA';
    const MARKER = 'data-revi-schema="product"';

    /**
     * @param string $html
     * @return string
     */
    public static function removeForeignProductJsonLd($html)
    {
        if (!is_string($html) || $html === '' || strpos($html, self::MARKER) === false) {
            return $html;
        }

        $result = preg_replace_callback(
            '#<script\b([^>]*)>(.*?)</script>#is',
            array('ReviThemeProductSchema', 'filterScriptTag'),
            $html
        );

        return is_string($result) ? $result : $html;
    }

    /**
     * @param array $match
     * @return string
     */
    public static function filterScriptTag($match)
    {
        $attributes = (string) $match[1];
        if (!preg_match('#\btype\s*=\s*["\']?application/ld\+json#i', $attributes)
            || stripos($attributes, 'data-revi-schema') !== false) {
            return $match[0];
        }

        return self::isProductOnly($match[2]) ? '' : $match[0];
    }

    /**
     * True si el bloque solo describe productos (uno o varios nodos Product/ProductGroup).
     *
     * @param string $json
     * @return bool
     */
    public static function isProductOnly($json)
    {
        $data = json_decode(trim((string) $json), true);
        if (!is_array($data) || empty($data)) {
            return false;
        }

        if (isset($data['@graph'])) {
            $nodes = is_array($data['@graph']) ? $data['@graph'] : array();
        } elseif (array_keys($data) === range(0, count($data) - 1)) {
            $nodes = $data;
        } else {
            $nodes = array($data);
        }
        if (empty($nodes)) {
            return false;
        }

        foreach ($nodes as $node) {
            if (!is_array($node) || !isset($node['@type'])) {
                return false;
            }
            $types = is_array($node['@type']) ? $node['@type'] : array($node['@type']);
            $isProduct = false;
            foreach ($types as $type) {
                if (in_array(preg_replace('#^https?://schema\.org/#i', '', (string) $type), array('Product', 'ProductGroup'), true)) {
                    $isProduct = true;
                }
            }
            if (!$isProduct) {
                return false;
            }
        }

        return true;
    }
}
