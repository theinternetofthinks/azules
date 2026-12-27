<?php
/**
 * Revi.io — Hook definition (DTO).
 * Inmutable value object describing a single PrestaShop hook used by the module.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class ReviHookDefinition
{
    /* ---- criticality levels ---- */
    const CRIT_REQUIRED    = 'required';     // functional integrity; always installed
    const CRIT_RECOMMENDED = 'recommended';  // shown as recommended, activated explicitly
    const CRIT_OPTIONAL    = 'optional';     // available from the hook catalog
    const CRIT_MANUAL      = 'manual';       // only works if theme invokes it explicitly
    const CRIT_OPT_IN      = 'opt_in';       // default OFF; theme-specific alternatives

    /* ---- logical groups (used to segment the UI) ---- */
    const GROUP_REQUIRED       = 'required';
    const GROUP_REVIEW_PAGE    = 'review_page';
    const GROUP_DISPLAY_PRODUCT = 'display_product';
    const GROUP_DISPLAY_LIST    = 'display_list';
    const GROUP_DISPLAY_GLOBAL  = 'display_global';
    const GROUP_MANUAL_WIDGET   = 'manual_widget';
    const GROUP_OPT_IN          = 'opt_in';

    /** @var string */
    public $id;
    /** @var string 'display'|'action' */
    public $type;
    /** @var string One of GROUP_* */
    public $group;
    /** @var string Method name on the module class, e.g. hookDisplayHeader */
    public $handler;
    /** @var string Short human title for the UI */
    public $title;
    /** @var string Longer explanation */
    public $description;
    /** @var string Friendly zone label: 'product_page', 'category_listing', 'home', 'footer', 'cart', 'checkout', 'order', 'backend' */
    public $zone;
    /** @var string One of CRIT_* */
    public $criticality;
    /** @var bool */
    public $themeDependent;
    /** @var bool Whether install() should register this hook by default */
    public $installByDefault;
    /** @var string|null ID of a hook that can replace this one */
    public $fallbackHookId;
    /** @var string|null Snippet the merchant can paste in a .tpl to trigger this hook */
    public $templateSnippet;
    /** @var string|null Configuration key that toggles this hook (informational) */
    public $preferenceToggle;

    public function __construct(array $props)
    {
        $this->id = isset($props['id']) ? (string) $props['id'] : '';
        $this->type = isset($props['type']) ? (string) $props['type'] : 'display';
        $this->group = isset($props['group']) ? (string) $props['group'] : self::GROUP_OPT_IN;
        $this->handler = isset($props['handler']) ? (string) $props['handler'] : '';
        $this->title = isset($props['title']) ? (string) $props['title'] : $this->id;
        $this->description = isset($props['description']) ? (string) $props['description'] : '';
        $this->zone = isset($props['zone']) ? (string) $props['zone'] : '';
        $this->criticality = isset($props['criticality']) ? (string) $props['criticality'] : self::CRIT_OPTIONAL;
        $this->themeDependent = !empty($props['themeDependent']);
        $this->installByDefault = array_key_exists('installByDefault', $props)
            ? (bool) $props['installByDefault']
            : ($this->criticality === self::CRIT_REQUIRED);
        $this->fallbackHookId = isset($props['fallbackHookId']) ? (string) $props['fallbackHookId'] : null;
        $this->templateSnippet = isset($props['templateSnippet']) ? (string) $props['templateSnippet'] : null;
        $this->preferenceToggle = isset($props['preferenceToggle']) ? (string) $props['preferenceToggle'] : null;
    }

    public function isRequired()
    {
        return $this->criticality === self::CRIT_REQUIRED;
    }

    public function isManualWidget()
    {
        return $this->criticality === self::CRIT_MANUAL;
    }
}
