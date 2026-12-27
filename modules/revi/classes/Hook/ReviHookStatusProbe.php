<?php
/**
 * Revi.io — Hook status probe.
 * Consolidates registration state + theme rendering probability into per-hook diagnostics
 * ready to be consumed by the admin template.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class ReviHookStatusProbe
{
    /** @var Module */
    private $module;
    /** @var ReviHookRegistry */
    private $registry;
    /** @var ReviThemeCompatibilityProbe */
    private $themeProbe;

    public function __construct(Module $module, ReviHookRegistry $registry, ReviThemeCompatibilityProbe $themeProbe)
    {
        $this->module = $module;
        $this->registry = $registry;
        $this->themeProbe = $themeProbe;
    }

    /**
     * @param ReviHookDefinition $def
     * @return array{
     *   id:string, hook:string, title:string, description:string, zone:string,
     *   group:string, criticality:string, theme_dependent:bool,
     *   registered:bool, theme_renders:?bool,
     *   tone:string, status_label:string, selected:bool,
     *   template_snippet:?string
     * }
     */
    public function probe(ReviHookDefinition $def, $selectedLocationToggle = null)
    {
        $registered = $this->isRegisteredInCurrentShop($def->id);

        // Action hooks don't depend on theme rendering.
        $themeRenders = null;
        if ($def->themeDependent && $def->type === 'display') {
            $themeRenders = $this->themeProbe->probe($def->id);
        } elseif (!$def->themeDependent) {
            $themeRenders = true;
        }

        $selected = false;
        if ($def->preferenceToggle === 'REVI_PRODUCT_WIDGET_LOCATION' && $selectedLocationToggle !== null) {
            if ($def->id === 'displayProductExtraContent') {
                $selected = ($selectedLocationToggle === 'extra_content');
            } elseif ($def->id === 'displayFooterProduct') {
                $selected = ($selectedLocationToggle === 'footer_product');
            }
        }

        $tone = $this->computeTone($def, $registered, $themeRenders);
        $statusLabel = $this->computeStatusLabel($def, $registered, $themeRenders);

        // Fall back to a generic snippet when the theme doesn't invoke the hook so the
        // merchant can copy-paste it into the right .tpl. Only for display hooks —
        // actions have no snippet to paste.
        $snippet = $def->templateSnippet;
        if ($snippet === null && $def->type === 'display' && $tone === 'warning') {
            $snippet = "{hook h='" . $def->id . "'}";
        }

        return [
            'id' => $def->id,
            'hook' => $def->id,
            'title' => $def->title,
            'description' => $def->description,
            'zone' => $def->zone,
            'group' => $def->group,
            'criticality' => $def->criticality,
            'theme_dependent' => $def->themeDependent,
            'registered' => $registered,
            'theme_renders' => $themeRenders,
            'tone' => $tone,
            'status_label' => $statusLabel,
            'selected' => $selected,
            'template_snippet' => $snippet,
            'is_manual_widget' => $def->isManualWidget(),
            'snippet_hint' => ($def->type === 'display' && $tone === 'warning')
                ? $this->buildSnippetHint($def)
                : null,
        ];
    }

    /**
     * El hook de WhatsApp se registra siempre, pero no se muestra al comercio hasta que Revi
     * habilita el canal en su cuenta.
     *
     * @return bool
     */
    public function isListed(ReviHookDefinition $def)
    {
        return $def->preferenceToggle !== ReviWhatsAppConsent::CONFIG_ENABLED || ReviWhatsAppConsent::isAvailable();
    }

    /** @return array[] */
    public function probeGroup($group, $selectedLocationToggle = null)
    {
        $out = [];
        foreach ($this->registry->byGroup($group) as $def) {
            if ($this->isListed($def)) {
                $out[] = $this->probe($def, $selectedLocationToggle);
            }
        }
        return $out;
    }

    /**
     * Quick aggregate: how many required hooks are missing right now.
     *
     * @return int
     */
    public function countMissingRequired()
    {
        $count = 0;
        foreach ($this->registry->required() as $def) {
            if (!$this->isRegisteredInCurrentShop($def->id)) {
                $count++;
            }
        }
        return $count;
    }

    /* -------------------------------------------------------------- */

    /**
     * Gives the merchant a hint about which .tpl to edit for a given hook.
     */
    private function isRegisteredInCurrentShop($hookName)
    {
        $shopIds = $this->getCurrentShopList();
        $idHook = $this->resolveHookId($hookName);

        if (empty($shopIds)) {
            if ($idHook > 0) {
                $sql = 'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'hook_module`
                    WHERE `id_module` = ' . (int) $this->module->id . '
                    AND `id_hook` = ' . (int) $idHook;

                return (int) Db::getInstance()->getValue($sql) > 0;
            }

            return (bool) $this->module->isRegisteredInHook($hookName);
        }

        if ($idHook > 0) {
            $sql = 'SELECT COUNT(DISTINCT hm.`id_shop`) FROM `' . _DB_PREFIX_ . 'hook_module` hm
                WHERE hm.`id_module` = ' . (int) $this->module->id . '
                AND hm.`id_shop` IN (' . implode(',', array_map('intval', $shopIds)) . ')
                AND hm.`id_hook` = ' . (int) $idHook;

            return (int) Db::getInstance()->getValue($sql) >= count($shopIds);
        }

        $sql = 'SELECT COUNT(DISTINCT hm.`id_shop`) FROM `' . _DB_PREFIX_ . 'hook_module` hm
            INNER JOIN `' . _DB_PREFIX_ . 'hook` h ON (h.`id_hook` = hm.`id_hook`)
            WHERE hm.`id_module` = ' . (int) $this->module->id . '
            AND hm.`id_shop` IN (' . implode(',', array_map('intval', $shopIds)) . ')
            AND h.`name` = \'' . pSQL($hookName) . '\'';

        return (int) Db::getInstance()->getValue($sql) >= count($shopIds);
    }

    private function resolveHookId($hookName)
    {
        if (class_exists('Hook') && method_exists('Hook', 'getIdByName')) {
            $idHook = (int) Hook::getIdByName($hookName);
            if ($idHook > 0) {
                return $idHook;
            }
        }

        $sql = 'SELECT `id_hook` FROM `' . _DB_PREFIX_ . 'hook`
            WHERE `name` = \'' . pSQL($hookName) . '\'';

        return (int) Db::getInstance()->getValue($sql);
    }

    private function getCurrentShopList()
    {
        if (class_exists('Shop') && Shop::isFeatureActive()) {
            $context = Shop::getContext();

            if ($context === Shop::CONTEXT_ALL) {
                return $this->normalizeShopIds(Shop::getShops(true, null, true));
            }

            if ($context === Shop::CONTEXT_GROUP) {
                return $this->normalizeShopIds(Shop::getShops(true, (int) Shop::getContextShopGroupID(), true));
            }
        }

        if (class_exists('Context') && Context::getContext()->shop && !empty(Context::getContext()->shop->id)) {
            return [(int) Context::getContext()->shop->id];
        }

        if (class_exists('Shop') && Shop::isFeatureActive()) {
            return $this->normalizeShopIds(Shop::getShops(true, null, true));
        }

        return [];
    }

    private function normalizeShopIds($shops)
    {
        if (!is_array($shops)) {
            return [];
        }

        $ids = [];
        foreach ($shops as $shop) {
            $idShop = is_array($shop) && isset($shop['id_shop'])
                ? (int) $shop['id_shop']
                : (int) $shop;
            if ($idShop > 0) {
                $ids[] = $idShop;
            }
        }

        return array_values(array_unique($ids));
    }

    private function buildSnippetHint(ReviHookDefinition $def)
    {
        $l = function ($k) {
            return Translate::getModuleTranslation('revi', $k, 'revihookstatusprobe');
        };

        switch ($def->id) {
            case 'displayProductListReviews':
            case 'productInList':
                return $l('Pega el fragmento de código en product-miniature.tpl (o en el archivo .tpl del carrusel).');
            case 'displayProductPriceBlock':
                return $l('Pega el fragmento de código donde aparece el precio, en product.tpl o product-miniature.tpl.');
            case 'displayHome':
                return $l('Pega el fragmento de código en el archivo index.tpl de tu tema, donde quieras que aparezca.');
            case 'displayFooter':
            case 'displayReassurance':
                return $l('Estos hooks normalmente están en el layout base; si no se ven, revisa layouts/layout-both-columns.tpl o similar.');
            case 'displayLeftColumn':
                return $l('Requiere que tu theme tenga columna izquierda visible. Añádelo donde el theme dibuje esa columna.');
            default:
                return $l('Pega el fragmento de código en el archivo .tpl de tu tema, donde quieras que aparezca.');
        }
    }

    private function computeTone(ReviHookDefinition $def, $registered, $themeRenders)
    {
        if (!$registered) {
            if ($def->isRequired()) {
                return 'danger';
            }
            return 'neutral';
        }
        // Registered from here on.
        if ($themeRenders === false) {
            return 'warning';
        }
        if ($themeRenders === null) {
            return 'info';
        }
        return 'good';
    }

    private function computeStatusLabel(ReviHookDefinition $def, $registered, $themeRenders)
    {
        $l = function ($k) {
            return Translate::getModuleTranslation('revi', $k, 'revihookstatusprobe');
        };

        if (!$registered) {
            if ($def->isRequired()) {
                return $l('No registrado (crítico)');
            }
            if ($def->criticality === ReviHookDefinition::CRIT_OPT_IN) {
                return $l('Disponible');
            }
            return $l('Desactivado');
        }
        if ($themeRenders === false) {
            return $l('Registrado; no se ha detectado su invocación en el tema');
        }
        if ($themeRenders === null) {
            return $l('Registrado');
        }
        return $l('Activo');
    }
}
