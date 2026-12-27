<?php
/**
 * Revi.io — Hook registry.
 * Central catalog of all hooks the module knows about, with metadata used by
 * install/uninstall, repair, diagnostics and the admin UI.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class ReviHookRegistry
{
    /** @var ReviHookDefinition[] */
    private $hooks;

    /** @var array<string, ReviHookDefinition> Index by id */
    private $byId;

    public function __construct()
    {
        $this->hooks = $this->buildCatalog();
        $this->byId = [];
        foreach ($this->hooks as $def) {
            $this->byId[$def->id] = $def;
        }
    }

    /** @return ReviHookDefinition[] */
    public function all()
    {
        return $this->hooks;
    }

    /** @return ReviHookDefinition|null */
    public function get($id)
    {
        return isset($this->byId[$id]) ? $this->byId[$id] : null;
    }

    /** @return string[] Ids of hooks to register on fresh install. */
    public function defaultInstallIds()
    {
        $ids = [];
        foreach ($this->hooks as $def) {
            if ($def->installByDefault) {
                $ids[] = $def->id;
            }
        }
        return $ids;
    }

    /** @return ReviHookDefinition[] */
    public function byGroup($group)
    {
        $out = [];
        foreach ($this->hooks as $def) {
            if ($def->group === $group) {
                $out[] = $def;
            }
        }
        return $out;
    }

    /** @return ReviHookDefinition[] */
    public function required()
    {
        $out = [];
        foreach ($this->hooks as $def) {
            if ($def->isRequired()) {
                $out[] = $def;
            }
        }
        return $out;
    }

    /* ==============================================================
     *  CATALOG
     * ============================================================== */
    private function buildCatalog()
    {
        $t = function ($key) {
            return Translate::getModuleTranslation('revi', $key, 'revihookregistry');
        };

        return [
            /* ---------- REQUIRED (functional integrity) ---------- */
            new ReviHookDefinition([
                'id' => 'actionValidateOrder',
                'type' => 'action',
                'group' => ReviHookDefinition::GROUP_REQUIRED,
                'handler' => 'hookActionValidateOrder',
                'title' => $t('Procesar pedidos recién validados'),
                'description' => $t('Al validar un pedido, el módulo intenta sincronizarlo con Revi; las invitaciones de reseña dependen de comprobaciones de elegibilidad posteriores.'),
                'zone' => 'backend',
                'criticality' => ReviHookDefinition::CRIT_REQUIRED,
                'themeDependent' => false,
            ]),
            new ReviHookDefinition([
                'id' => 'actionOrderStatusPostUpdate',
                'type' => 'action',
                'group' => ReviHookDefinition::GROUP_REQUIRED,
                'handler' => 'hookActionOrderStatusPostUpdate',
                'title' => $t('Comprobar los estados configurados para invitaciones al cambiar el estado de un pedido'),
                'description' => $t('Cuando cambia el estado de un pedido, el módulo registra el estado actual y comprueba si coincide con los estados configurados para invitaciones o cancelaciones.'),
                'zone' => 'backend',
                'criticality' => ReviHookDefinition::CRIT_REQUIRED,
                'themeDependent' => false,
            ]),
            new ReviHookDefinition([
                'id' => 'actionProductDelete',
                'type' => 'action',
                'group' => ReviHookDefinition::GROUP_REQUIRED,
                'handler' => 'hookActionProductDelete',
                'title' => $t('Propagar el borrado de productos'),
                'description' => $t('Al borrar un producto en la tienda, encola el aviso para marcarlo como eliminado en Revi en el siguiente ciclo de sincronización.'),
                'zone' => 'backend',
                'criticality' => ReviHookDefinition::CRIT_REQUIRED,
                'themeDependent' => false,
            ]),
            new ReviHookDefinition([
                'id' => 'actionFrontControllerSetMedia',
                'type' => 'action',
                'group' => ReviHookDefinition::GROUP_REQUIRED,
                'handler' => 'hookActionFrontControllerSetMedia',
                'title' => $t('Cargar los scripts del widget en la tienda'),
                'description' => $t('Encola los archivos JavaScript y CSS necesarios para mostrar los widgets en páginas públicas.'),
                'zone' => 'backend',
                'criticality' => ReviHookDefinition::CRIT_REQUIRED,
                'themeDependent' => false,
            ]),
            new ReviHookDefinition([
                'id' => 'moduleRoutes',
                'type' => 'action',
                'group' => ReviHookDefinition::GROUP_REVIEW_PAGE,
                'handler' => 'hookModuleRoutes',
                'title' => $t('Ruta de la página pública de reseñas'),
                'description' => $t('Registra la URL /reviewspage para mostrar el listado público de reseñas.'),
                'zone' => 'backend',
                'criticality' => ReviHookDefinition::CRIT_RECOMMENDED,
                'themeDependent' => false,
            ]),
            new ReviHookDefinition([
                'id' => 'displayHeader',
                'type' => 'display',
                'group' => ReviHookDefinition::GROUP_REQUIRED,
                'handler' => 'hookDisplayHeader',
                'title' => $t('Datos estructurados para SEO (schema.org)'),
                'description' => $t('Añade a la cabecera los datos JSON-LD disponibles de producto u organización cuando está activada la opción correspondiente.'),
                'zone' => 'head',
                'criticality' => ReviHookDefinition::CRIT_REQUIRED,
                // PrestaShop lo invoca internamente desde el layout base (head.tpl / head_hook block);
                // no es un {hook h='...'} que el merchant ponga en su plantilla, así que el probe
                // de theme daría falso negativo. Asumimos renderizado siempre.
                'themeDependent' => false,
            ]),

            /* ---------- DISPLAY_PRODUCT ---------- */
            new ReviHookDefinition([
                'id' => 'displayProductExtraContent',
                'type' => 'display',
                'group' => ReviHookDefinition::GROUP_DISPLAY_PRODUCT,
                'handler' => 'hookDisplayProductExtraContent',
                'title' => $t('Como pestaña en la ficha de producto'),
                'description' => $t('Añade una pestaña de reseñas a la página del producto, junto a las pestañas propias del tema.'),
                'zone' => 'product_page',
                'criticality' => ReviHookDefinition::CRIT_RECOMMENDED,
                'themeDependent' => true,
                'fallbackHookId' => 'displayFooterProduct',
                'preferenceToggle' => 'REVI_PRODUCT_WIDGET_LOCATION',
            ]),
            new ReviHookDefinition([
                'id' => 'displayFooterProduct',
                'type' => 'display',
                'group' => ReviHookDefinition::GROUP_DISPLAY_PRODUCT,
                'handler' => 'hookDisplayFooterProduct',
                'title' => $t('Debajo del producto'),
                'description' => $t('Muestra el bloque de reseñas al pie de la página del producto, debajo del contenido principal.'),
                'zone' => 'product_page',
                'criticality' => ReviHookDefinition::CRIT_RECOMMENDED,
                'themeDependent' => true,
                'fallbackHookId' => 'displayProductExtraContent',
                'preferenceToggle' => 'REVI_PRODUCT_WIDGET_LOCATION',
            ]),
            new ReviHookDefinition([
                'id' => 'displayOrderConfirmation',
                'type' => 'display',
                'group' => ReviHookDefinition::GROUP_DISPLAY_PRODUCT,
                'handler' => 'hookDisplayOrderConfirmation',
                'title' => $t('Ventana emergente en la página de confirmación del pedido'),
                'description' => $t('Tras la compra, la página de confirmación del pedido puede mostrar una invitación para valorarlo sin esperar a un correo electrónico.'),
                'zone' => 'order',
                'criticality' => ReviHookDefinition::CRIT_OPTIONAL,
                'themeDependent' => true,
            ]),

            /* ---------- DISPLAY_LIST ---------- */
            new ReviHookDefinition([
                'id' => 'displayProductPriceBlock',
                'type' => 'display',
                'group' => ReviHookDefinition::GROUP_DISPLAY_LIST,
                'handler' => 'hookDisplayProductPriceBlock',
                'title' => $t('Estrellas junto al precio'),
                'description' => $t('Muestra estrellas compactas junto al precio en las páginas de producto y en los listados.'),
                'zone' => 'category_listing',
                'criticality' => ReviHookDefinition::CRIT_OPTIONAL,
                'themeDependent' => true,
            ]),
            new ReviHookDefinition([
                'id' => 'productInList',
                'type' => 'display',
                'group' => ReviHookDefinition::GROUP_DISPLAY_LIST,
                'handler' => 'hookProductInList',
                'title' => $t('Estrellas en las tarjetas de producto de los listados'),
                'description' => $t('Hook heredado que algunos temas de PrestaShop 1.6 usan para mostrar estrellas en las tarjetas de producto.'),
                'zone' => 'category_listing',
                'criticality' => ReviHookDefinition::CRIT_OPTIONAL,
                'themeDependent' => true,
            ]),
            new ReviHookDefinition([
                'id' => 'displayProductListReviews',
                'type' => 'display',
                'group' => ReviHookDefinition::GROUP_DISPLAY_LIST,
                'handler' => 'hookDisplayProductListReviews',
                'title' => $t('Bloque de reseñas en los listados de productos'),
                'description' => $t('Hook estándar en listados; requiere que product-miniature.tpl lo invoque.'),
                'zone' => 'category_listing',
                'criticality' => ReviHookDefinition::CRIT_OPTIONAL,
                'themeDependent' => true,
            ]),

            /* ---------- DISPLAY_GLOBAL ---------- */
            new ReviHookDefinition([
                'id' => 'displayHome',
                'type' => 'display',
                'group' => ReviHookDefinition::GROUP_DISPLAY_GLOBAL,
                'handler' => 'hookDisplayHome',
                'title' => $t('Widget en la página de inicio'),
                'description' => $t('Widget ancho de reseñas en la página de inicio.'),
                'zone' => 'home',
                'criticality' => ReviHookDefinition::CRIT_OPTIONAL,
                'themeDependent' => true,
            ]),
            new ReviHookDefinition([
                'id' => 'displayFooter',
                'type' => 'display',
                'group' => ReviHookDefinition::GROUP_DISPLAY_GLOBAL,
                'handler' => 'hookDisplayFooter',
                'title' => $t('Widget flotante en el pie de página'),
                'description' => $t('Muestra un widget flotante en la zona del pie de página cuando el tema invoca este hook.'),
                'zone' => 'footer',
                'criticality' => ReviHookDefinition::CRIT_OPTIONAL,
                'themeDependent' => true,
            ]),
            new ReviHookDefinition([
                'id' => 'displayReassurance',
                'type' => 'display',
                'group' => ReviHookDefinition::GROUP_DISPLAY_GLOBAL,
                'handler' => 'hookDisplayReassurance',
                'title' => $t('Widget en el bloque de confianza'),
                'description' => $t('Widget minimal dentro del área de confianza del theme.'),
                'zone' => 'product_page',
                'criticality' => ReviHookDefinition::CRIT_OPTIONAL,
                'themeDependent' => true,
            ]),
            new ReviHookDefinition([
                'id' => 'displayLeftColumn',
                'type' => 'display',
                'group' => ReviHookDefinition::GROUP_DISPLAY_GLOBAL,
                'handler' => 'hookDisplayLeftColumn',
                'title' => $t('Widget en la columna izquierda'),
                'description' => $t('Widget vertical en la barra lateral (requiere que el tema tenga una columna izquierda).'),
                'zone' => 'sidebar',
                'criticality' => ReviHookDefinition::CRIT_OPTIONAL,
                'themeDependent' => true,
            ]),
            new ReviHookDefinition([
                'id' => 'displayContentWrapperBottom',
                'type' => 'display',
                'group' => ReviHookDefinition::GROUP_DISPLAY_GLOBAL,
                'handler' => 'hookDisplayContentWrapperBottom',
                'title' => $t('Fotos de clientes al final del contenido'),
                'description' => $t('Muestra la franja de fotos de clientes al final del contenido de las páginas elegidas en los ajustes de visualización.'),
                'zone' => 'content',
                'criticality' => ReviHookDefinition::CRIT_OPTIONAL,
                'themeDependent' => true,
            ]),
            new ReviHookDefinition([
                'id' => 'displayFooterBefore',
                'type' => 'display',
                'group' => ReviHookDefinition::GROUP_DISPLAY_GLOBAL,
                'handler' => 'hookDisplayFooterBefore',
                'title' => $t('Sello Revi en el pie de página'),
                'description' => $t('Muestra el Sello Revi encima del pie de página cuando está activado en los ajustes de visualización.'),
                'zone' => 'footer',
                'criticality' => ReviHookDefinition::CRIT_OPTIONAL,
                'themeDependent' => true,
            ]),

            /* ---------- MANUAL WIDGETS (Revi-custom, invoked by merchant) ---------- */
            $this->manualWidget('reviWidgetGeneral', 'hookReviWidgetGeneral', 'Widget general'),
            $this->manualWidget('reviWidgetWide', 'hookReviWidgetWide', 'Widget ancho'),
            $this->manualWidget('reviWidgetVertical', 'hookReviWidgetVertical', 'Widget vertical'),
            $this->manualWidget('reviWidgetMinimal', 'hookReviWidgetMinimal', 'Widget minimal'),
            $this->manualWidget('reviWidgetFloating', 'hookReviWidgetFloating', 'Widget flotante'),
            $this->manualWidget('reviWidgetQuestions', 'hookReviWidgetQuestions', 'Widget preguntas'),
            $this->manualWidget('reviWidgetQuestionsSmall', 'hookReviWidgetQuestionsSmall', 'Widget preguntas compacto'),
            $this->manualWidget('reviWidgetProduct', 'hookReviWidgetProduct', 'Widget producto'),
            $this->manualWidget('reviWidgetProductStars', 'hookReviWidgetProductStars', 'Widget estrellas producto'),
            $this->manualWidget('reviWidgetProductList', 'hookReviWidgetProductList', 'Widget listado productos'),
            $this->manualWidget('reviWidgetPhotos', 'hookReviWidgetPhotos', 'Widget fotos de clientes'),
            $this->manualWidget('reviWidgetSeal', 'hookReviWidgetSeal', 'Widget Sello Revi'),
            new ReviHookDefinition([
                'id' => 'reviOrderHistory',
                'type' => 'display',
                'group' => ReviHookDefinition::GROUP_MANUAL_WIDGET,
                'handler' => 'hookReviOrderHistory',
                'title' => $t('Enlace a la reseña en el historial de pedidos del cliente'),
                'zone' => 'order',
                'criticality' => ReviHookDefinition::CRIT_MANUAL,
                'themeDependent' => true,
                'installByDefault' => true,
                'templateSnippet' => version_compare(_PS_VERSION_, '1.7.0.0', '<')
                    ? "{hook h='reviOrderHistory' id_order=\$order.id_order}"
                    : "{hook h='reviOrderHistory' id_order=\$order.details.id}",
                'preferenceToggle' => 'REVI_ORDER_HISTORY_REVIEW_ENABLED',
            ]),
            new ReviHookDefinition([
                'id' => 'displayOrderDetail',
                'type' => 'display',
                'group' => ReviHookDefinition::GROUP_OPT_IN,
                'handler' => 'hookDisplayOrderDetail',
                'title' => $t('Enlace a la reseña en el historial de pedidos del cliente'),
                'zone' => 'order',
                'criticality' => ReviHookDefinition::CRIT_OPTIONAL,
                'themeDependent' => false,
                'installByDefault' => true,
                'preferenceToggle' => 'REVI_ORDER_HISTORY_REVIEW_ENABLED',
            ]),
            // Casilla de WhatsApp del paso de pago (8.12.0). Se registra siempre (instalación y
            // reparación) y no pinta nada con el ajuste apagado. Textos de la tarjeta de ajustes.
            new ReviHookDefinition([
                'id' => 'displayPaymentTop',
                'type' => 'display',
                'group' => ReviHookDefinition::GROUP_OPT_IN,
                'handler' => 'hookDisplayPaymentTop',
                'title' => Translate::getModuleTranslation('revi', 'Invitaciones por WhatsApp', 'settings-section-activation'),
                'description' => Translate::getModuleTranslation('revi', 'Añade al pago una casilla opcional y sin marcar para que el comprador acepte recibir por WhatsApp la invitación a opinar. El teléfono del pedido solo se envía a Revi si la marca.', 'settings-section-activation'),
                'zone' => 'checkout',
                'criticality' => ReviHookDefinition::CRIT_OPTIONAL,
                'themeDependent' => true,
                'installByDefault' => true,
                'preferenceToggle' => 'REVI_WHATSAPP_INVITATIONS',
            ]),

            /* ---------- OPT-IN (NOT installed by default; available for custom themes) ---------- */
            $this->optIn('displayHomeTabContent', 'hookDisplayHomeTabContent', 'Tab de reseñas en la home', 'home'),
            $this->optIn('displayManufacturer', 'hookDisplayManufacturer', 'En la página de fabricante', 'manufacturer'),
            $this->optIn('displayShoppingCartFooter', 'hookDisplayShoppingCartFooter', 'Bajo el carrito', 'cart'),
            $this->optIn('displayCrossSellingShoppingCart', 'hookDisplayCrossSellingShoppingCart', 'Cross-selling del carrito', 'cart'),
            $this->optIn('displayAfterProductThumbs', 'hookDisplayAfterProductThumbs', 'Tras las miniaturas del producto', 'product_page'),
            $this->optIn('displayRightColumn', 'hookDisplayRightColumn', 'Columna derecha', 'sidebar'),
            $this->optIn('displayProductSecondaryColumn', 'hookDisplayProductSecondaryColumn', 'Columna secundaria del producto', 'product_page'),
            $this->optIn('displayHomeSecondaryLeft', 'hookDisplayHomeSecondaryLeft', 'Columna secundaria izquierda en home', 'home'),
            $this->optIn('displayProductActions', 'hookDisplayProductActions', 'Acciones del producto (PS 1.7)', 'product_page'),
            $this->optIn('displayProductButtons', 'hookDisplayProductButtons', 'Botonera del producto', 'product_page'),
            $this->optIn('displayProductAdditionalInfo', 'hookDisplayProductAdditionalInfo', 'Info adicional del producto', 'product_page'),
            $this->optIn('displayProductRating', 'hookDisplayProductRating', 'Bloque de rating del producto', 'product_page'),
            /* Legacy PS 1.5 hooks */
            $this->optIn('extraRight', 'hookExtraRight', 'Extra derecha (legacy PS 1.5)', 'product_page'),
            $this->optIn('extraLeft', 'hookExtraLeft', 'Extra izquierda (legacy PS 1.5)', 'product_page'),
            $this->optIn('leftColumnProduct', 'hookLeftColumnProduct', 'Columna izquierda del producto (legacy)', 'sidebar'),
            $this->optIn('productActions', 'hookProductActions', 'Acciones del producto (legacy PS 1.5)', 'product_page'),
            /* Custom hook used by some integrators */
            $this->optIn('displayReviProductReviewCount', 'hookDisplayReviProductReviewCount', 'Contador de reseñas (custom Revi)', 'custom'),
        ];
    }

    private function manualWidget($id, $handler, $title)
    {
        $t = function ($key) {
            return Translate::getModuleTranslation('revi', $key, 'revihookregistry');
        };
        return new ReviHookDefinition([
            'id' => $id,
            'type' => 'display',
            'group' => ReviHookDefinition::GROUP_MANUAL_WIDGET,
            'handler' => $handler,
            'title' => $t($title),
            'description' => $t('Solo aparece si lo invocas manualmente desde tu plantilla con el fragmento de código indicado.'),
            'zone' => 'custom',
            'criticality' => ReviHookDefinition::CRIT_MANUAL,
            'themeDependent' => true,
            'templateSnippet' => "{hook h='" . $id . "'}",
        ]);
    }

    private function optIn($id, $handler, $title, $zone)
    {
        $t = function ($key) {
            return Translate::getModuleTranslation('revi', $key, 'revihookregistry');
        };
        return new ReviHookDefinition([
            'id' => $id,
            'type' => 'display',
            'group' => ReviHookDefinition::GROUP_OPT_IN,
            'handler' => $handler,
            'title' => $t($title),
            'description' => $t('Hook disponible bajo demanda. Actívalo si tu theme o integración lo necesita.'),
            'zone' => $zone,
            'criticality' => ReviHookDefinition::CRIT_OPT_IN,
            'themeDependent' => true,
            'installByDefault' => false,
        ]);
    }
}
