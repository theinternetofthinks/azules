<?php
/**
 * Revi.io — Hook installer.
 * Uses the registry to install, uninstall and repair hooks consistently.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class ReviHookInstaller
{
    /** @var Module */
    private $module;
    /** @var ReviHookRegistry */
    private $registry;

    public function __construct(Module $module, ReviHookRegistry $registry)
    {
        $this->module = $module;
        $this->registry = $registry;
    }

    /**
     * Register the default set of hooks. The catalog keeps visual hooks available for
     * merchants to activate explicitly, so fresh installs only auto-register essential
     * hooks unless a definition opts in through installByDefault.
     *
     * @return bool
     */
    public function installDefaults()
    {
        $allOk = true;
        foreach ($this->registry->all() as $def) {
            if (!$def->installByDefault) {
                continue;
            }
            $ok = $this->module->registerHook($def->id);
            if (!$ok && $def->isRequired()) {
                $allOk = false;
            }
        }
        return $allOk;
    }

    /**
     * Unregister every hook currently attached to the module (safe, iterates ps_hook_module).
     * @return void
     */
    public function unregisterAll()
    {
        $sql = 'SELECT DISTINCT(`id_hook`) FROM `' . _DB_PREFIX_ . 'hook_module` WHERE `id_module` = ' . (int) $this->module->id;
        $rows = Db::getInstance()->executeS($sql);
        if (!is_array($rows)) {
            return;
        }
        foreach ($rows as $row) {
            try {
                $this->module->unregisterHook((int) $row['id_hook']);
            } catch (Exception $e) {
                // Hook no longer exists in ps_hook — ignore.
            }
            $this->module->unregisterExceptions((int) $row['id_hook']);
        }
    }

    /**
     * Re-register any "installByDefault" hook that is currently missing.
     * By default this means essentials only, preserving merchants' visual hook choices.
     *
     * @return array{repaired:int, failed:string[]}
     */
    public function repairMissing()
    {
        $repaired = 0;
        $failed = [];
        foreach ($this->registry->all() as $def) {
            if (!$def->installByDefault) {
                continue;
            }
            if ($this->isRegisteredInCurrentShop($def->id)) {
                continue;
            }
            if ($this->module->registerHook($def->id, $this->getCurrentShopList())) {
                $repaired++;
            } else {
                $failed[] = $def->id;
            }
        }
        return ['repaired' => $repaired, 'failed' => $failed];
    }

    /**
     * Register or unregister a single hook by id (used by opt-in UI actions).
     * Validates that the id belongs to the registry before touching hooks table.
     *
     * @param string $hookId
     * @param bool $register
     * @return bool
     */
    public function toggle($hookId, $register)
    {
        $def = $this->registry->get($hookId);
        if (!$def) {
            return false;
        }
        if ($register) {
            return (bool) $this->module->registerHook($def->id, $this->getCurrentShopList());
        }
        // Don't allow disabling required hooks through toggle; caller should prevent this.
        if ($def->isRequired()) {
            return false;
        }
        return (bool) $this->module->unregisterHook($def->id, $this->getCurrentShopList());
    }

    private function getCurrentShopId()
    {
        if (class_exists('Context') && Context::getContext()->shop && !empty(Context::getContext()->shop->id)) {
            return (int) Context::getContext()->shop->id;
        }

        return 0;
    }

    private function getCurrentShopList()
    {
        if (class_exists('Shop') && Shop::isFeatureActive()) {
            $context = Shop::getContext();

            if ($context === Shop::CONTEXT_ALL) {
                return $this->getActiveShopIds();
            }

            if ($context === Shop::CONTEXT_GROUP) {
                $shops = Shop::getShops(true, (int) Shop::getContextShopGroupID(), true);
                return $this->normalizeShopIds($shops);
            }
        }

        $idShop = $this->getCurrentShopId();
        if ($idShop > 0) {
            return [$idShop];
        }

        if (class_exists('Shop') && Shop::isFeatureActive()) {
            return $this->getActiveShopIds();
        }

        return null;
    }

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

    private function getActiveShopIds()
    {
        if (!class_exists('Shop')) {
            return [];
        }

        return $this->normalizeShopIds(Shop::getShops(true, null, true));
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
}
