<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/** Native identities, never category names, define a category path. */
class ReviCategoryPathsModel
{
    public static function revisionBefore($left, $right)
    {
        return strlen((string) $left) < strlen((string) $right)
            || (strlen((string) $left) === strlen((string) $right) && strcmp((string) $left, (string) $right) < 0);
    }
    public static function captureRevision($idProduct, $idShop)
    {
        $db = Db::getInstance();
        if (!$db->execute('INSERT IGNORE INTO ' . _DB_PREFIX_ . 'revi_products
            (id_product,id_shop,num_reviews,avg_rating,date_sent,category_revision) VALUES (' . (int) $idProduct . ',' . (int) $idShop . ',0,5,\'1970-01-01 00:00:00\',0)')) {
            throw new Exception('Revi category snapshot checkpoint unavailable.');
        }
        $revision = $db->getValue('SELECT category_revision FROM ' . _DB_PREFIX_ . 'revi_products
            WHERE id_product=' . (int) $idProduct . ' AND id_shop=' . (int) $idShop, false);
        if ($revision === false) { throw new Exception('Revi category snapshot checkpoint disappeared.'); }
        return (string) $revision;
    }

    public static function canReadSnapshot($idProduct, $idShop)
    {
        return (int) Db::getInstance()->getValue('SELECT (category_retry_after IS NULL OR category_retry_after <= UTC_TIMESTAMP()) FROM ' . _DB_PREFIX_ . 'revi_products
            WHERE id_product=' . (int) $idProduct . ' AND id_shop=' . (int) $idShop, false) === 1;
    }

    public static function acknowledge($idProduct, $idShop, $revision, $dateSent, $complete = true)
    {
        $retry = $complete ? 'NULL' : 'IF(category_retry_after IS NULL OR category_retry_after <= UTC_TIMESTAMP(), DATE_ADD(UTC_TIMESTAMP(), INTERVAL 5 MINUTE), category_retry_after)';
        return Db::getInstance()->execute('UPDATE ' . _DB_PREFIX_ . 'revi_products SET date_sent=\'' . pSQL($dateSent) . '\', category_retry_after=' . $retry . '
            WHERE id_product=' . (int) $idProduct . ' AND id_shop=' . (int) $idShop . ' AND category_revision=\'' . pSQL((string) $revision) . '\'');
    }

    public static function deferPending($idProduct, $idShop, $revision)
    {
        return Db::getInstance()->execute('UPDATE ' . _DB_PREFIX_ . 'revi_products
            SET category_retry_after = DATE_ADD(UTC_TIMESTAMP(), INTERVAL 5 MINUTE)
            WHERE id_product=' . (int) $idProduct . ' AND id_shop=' . (int) $idShop . ' AND category_revision=\'' . pSQL((string) $revision) . '\'
            AND (category_retry_after IS NULL OR category_retry_after <= UTC_TIMESTAMP())');
    }

    /** null means the snapshot is incomplete and must not replace server data. */
    public static function build($assignedIds, $fetchNode, $skipIds = array())
    {
        if (!is_array($assignedIds) || count($assignedIds) > 100) {
            return null;
        }
        $paths = array();
        $knownParents = array();
        foreach (array_unique($assignedIds) as $assignedId) {
            $cursor = (string) $assignedId;
            $seen = array();
            $path = array();
            while ($cursor !== '' && $cursor !== '0') {
                if (isset($seen[$cursor]) || count($seen) >= 64) {
                    return null;
                }
                $seen[$cursor] = true;
                $node = call_user_func($fetchNode, $cursor);
                if (!is_array($node) || !isset($node['id'], $node['name']) || !array_key_exists('parent_id', $node)) {
                    return null;
                }
                $next = isset($node['parent_key']) ? (string) $node['parent_key'] : (string) $node['parent_id'];
                if (!in_array($cursor, $skipIds, true)) {
                    $id = (string) $node['id'];
                    $name = trim((string) $node['name']);
                    if ($id === '' || strlen($id) > 191 || $name === '' || !preg_match('//u', $name)) {
                        return null;
                    }
                    $chars = preg_split('//u', $name, -1, PREG_SPLIT_NO_EMPTY);
                    array_unshift($path, array('id' => $id, 'parent_id' => null, 'name' => implode('', array_slice($chars, 0, 255))));
                    if (count($path) > 10) {
                        return null;
                    }
                }
                $cursor = $next;
            }
            $parent = null;
            $pathIds = array();
            foreach ($path as &$node) {
                if (isset($pathIds[$node['id']]) || (array_key_exists($node['id'], $knownParents) && $knownParents[$node['id']] !== $parent)) {
                    return null;
                }
                $pathIds[$node['id']] = true;
                $node['parent_id'] = $parent;
                $knownParents[$node['id']] = $parent;
                $parent = $node['id'];
            }
            unset($node);
            if (!empty($path)) {
                $paths[$parent] = $path;
            }
        }
        return array_values($paths);
    }

    public static function forProduct($idProduct, $idLang, $idShop)
    {
        try {
            $db = Db::getInstance();
            $assigned = $db->executeS('SELECT CP.id_category FROM ' . _DB_PREFIX_ . 'category_product CP
                INNER JOIN ' . _DB_PREFIX_ . 'category_shop CS ON CS.id_category = CP.id_category AND CS.id_shop = ' . (int) $idShop . '
                INNER JOIN ' . _DB_PREFIX_ . 'product_shop PS ON PS.id_product = CP.id_product AND PS.id_shop = CS.id_shop
                WHERE CP.id_product = ' . (int) $idProduct . ' ORDER BY CP.id_category');
            if (!is_array($assigned)) {
                return null;
            }
            $root = (int) Configuration::get('PS_ROOT_CATEGORY');
            $shop = new Shop((int) $idShop);
            $home = isset($shop->id_category) ? (int) $shop->id_category : 0;
            $skip = array_values(array_unique(array((string) ($root > 0 ? $root : 1), (string) $home)));
            $rootIds = array_filter(array_map('intval', $skip));
            $nodes = $db->executeS('SELECT C.id_category, C.id_parent, COALESCE(CL.name, \'\') AS name
                FROM ' . _DB_PREFIX_ . 'category C
                LEFT JOIN ' . _DB_PREFIX_ . 'category_shop CS ON CS.id_category = C.id_category AND CS.id_shop = ' . (int) $idShop . '
                LEFT JOIN ' . _DB_PREFIX_ . 'category_lang CL ON CL.id_category = C.id_category
                    AND CL.id_lang = ' . (int) $idLang . ' AND CL.id_shop = ' . (int) $idShop . '
                WHERE CS.id_category IS NOT NULL OR C.id_category IN (' . implode(',', $rootIds) . ')');
            if (!is_array($nodes)) {
                return null;
            }
            $map = array();
            foreach ($nodes as $node) {
                $map[(string) $node['id_category']] = array('id' => (string) $node['id_category'],
                    'parent_id' => (int) $node['id_parent'] > 0 ? (string) $node['id_parent'] : null, 'name' => $node['name']);
            }
            $ids = array();
            foreach ($assigned as $row) {
                $ids[] = (string) $row['id_category'];
            }
            return self::build($ids, function ($id) use ($map) {
                return isset($map[$id]) ? $map[$id] : null;
            }, $skip);
        } catch (Exception $e) {
            return null;
        }
    }

    /** Called on install and from the release upgrade; no catalog resend. */
    public static function registerHooks($module, $hooks = null)
    {
        $shopIds = array_map('intval', (array) Shop::getShops(true, null, true));
        $ok = true;
        if ($hooks === null) {
            $hooks = array('actionObjectProductUpdateAfter', 'actionCategoryUpdate', 'actionObjectCategoryDeleteBefore');
        }
        foreach ($hooks as $hook) {
            $missing = array();
            foreach ($shopIds as $idShop) {
                $registered = Db::getInstance()->getValue('SELECT HM.id_hook FROM ' . _DB_PREFIX_ . 'hook_module HM
                    INNER JOIN ' . _DB_PREFIX_ . 'hook H ON H.id_hook = HM.id_hook
                    WHERE HM.id_module = ' . (int) $module->id . ' AND HM.id_shop = ' . (int) $idShop . '
                    AND H.name = \'' . $hook . '\'', false);
                if (!$registered) {
                    $missing[] = $idShop;
                }
            }
            if (!empty($missing)) {
                $ok = (bool) $module->registerHook($hook, $missing) && $ok;
            }
        }
        if (class_exists('Cache')) {
            Cache::clean('hook_module_exec_list*');
        }
        return $ok;
    }

    public static function markProductPending($idProduct)
    {
        if ((int) $idProduct <= 0 || ReviGeneralModel::isDemoMode()) {
            return;
        }
        // Preserve ratings; only an existing product checkpoint becomes stale.
        Db::getInstance()->execute('UPDATE ' . _DB_PREFIX_ . 'revi_products
            SET date_sent = \'1970-01-01 00:00:00\', category_revision=category_revision+1, category_retry_after=NULL WHERE id_product = ' . (int) $idProduct);
    }

    public static function markCategoryPending($idCategory)
    {
        if ((int) $idCategory <= 0 || ReviGeneralModel::isDemoMode()) {
            return;
        }
        // Follow native parents instead of cached nested-set bounds: Category
        // objects may still carry old nleft/nright while a move is dispatched.
        $ids = array((int) $idCategory);
        $seen = array((int) $idCategory => true);
        $frontier = $ids;
        $depth = 0;
        while (!empty($frontier)) {
            if (++$depth > 64) {
                return;
            }
            $next = array();
            foreach (array_chunk($frontier, 500) as $parents) {
                $children = Db::getInstance()->executeS('SELECT id_category FROM ' . _DB_PREFIX_ . 'category
                    WHERE id_parent IN (' . implode(',', $parents) . ')');
                if (!is_array($children)) {
                    return;
                }
                foreach ($children as $child) {
                    $childId = (int) $child['id_category'];
                    if ($childId <= 0 || isset($seen[$childId])) {
                        return;
                    }
                    $seen[$childId] = true;
                    $ids[] = $childId;
                    $next[] = $childId;
                }
            }
            $frontier = $next;
        }
        foreach (array_chunk($ids, 500) as $categoryIds) {
            Db::getInstance()->execute('UPDATE ' . _DB_PREFIX_ . 'revi_products RP
                INNER JOIN ' . _DB_PREFIX_ . 'category_product CP ON CP.id_product = RP.id_product
                INNER JOIN ' . _DB_PREFIX_ . 'category_shop CS ON CS.id_category = CP.id_category AND CS.id_shop = RP.id_shop
                SET RP.date_sent = \'1970-01-01 00:00:00\', RP.category_revision=RP.category_revision+1, RP.category_retry_after=NULL
                WHERE CP.id_category IN (' . implode(',', $categoryIds) . ')');
        }
    }
}
