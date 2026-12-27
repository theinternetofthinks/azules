<?php

/**
 * 2007-2024 PrestaShop
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * http://opensource.org/licenses/afl-3.0.php
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to license@prestashop.com so we can send you a copy immediately.
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade PrestaShop to newer
 * versions in the future. If you wish to customize PrestaShop for your
 * needs please refer to http://www.prestashop.com for more information.
 *
 *  @author    Revi.io <hola@revi.io>
 *  @copyright 2007-2024 Revi.io
 *  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *  International Registered Trademark & Property of PrestaShop SA
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

if (!class_exists('ReviLogger') && defined('_PS_MODULE_DIR_')) {
    include_once _PS_MODULE_DIR_ . 'revi/classes/ReviLogger.php';
}

class ReviDatabaseModel
{
    public function __construct() {}

    public function tableExists($tableName)
    {
        $db = Db::getInstance();
        $sql = "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES 
                WHERE TABLE_SCHEMA = '" . pSQL(_DB_NAME_) . "' 
                AND TABLE_NAME = '" . _DB_PREFIX_ . pSQL($tableName) . "'";
        $result = $db->getValue($sql);

        return $result !== false;
    }

    public function checkAndCreateReviTables()
    {
        $db = Db::getInstance();
        $success = true;
        $defaultShopId = (int) Configuration::get('PS_SHOP_DEFAULT');
        if ($defaultShopId <= 0) {
            $defaultShopId = 1;
        }

        if (!$this->tableExists('revi_orders')) {
            $sql = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'revi_orders` (
                `id_order` BIGINT(20) NOT NULL,
                `id_shop` INT(10) UNSIGNED NOT NULL DEFAULT ' . (int) $defaultShopId . ',
                `date_sent` DATETIME NOT NULL,
                `status` TINYINT NOT NULL DEFAULT 1,
                `fail_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `last_error` VARCHAR(255) NULL DEFAULT NULL,
                `last_fail_at` DATETIME NULL DEFAULT NULL,
                `source_revision` BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
                `source_status` INT(10) NULL DEFAULT NULL,
                `source_updated_at` DATETIME NULL DEFAULT NULL,
                `source_sync_mode` VARCHAR(16) NOT NULL DEFAULT \'live\',
                `source_sent_at` DATETIME NULL DEFAULT NULL,
                `sent_signature` CHAR(40) NULL DEFAULT NULL,
                `sent_state` INT(10) NULL DEFAULT NULL,
                PRIMARY KEY (`id_order`, `id_shop`),
                INDEX `idx_revi_orders_date_sent` (`date_sent`),
                INDEX `idx_revi_orders_source_pending` (`source_sent_at`, `source_updated_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8;';
            $success = $db->execute($sql) && $success;
        } else {
            $success = $this->addStatusColumnIfNotExists() && $success;
            $success = $this->migrateReviOrdersShopSchema() && $success;
            $success = $this->addOrderFailureColumnsIfNotExists() && $success;
            $success = $this->addOrderSourceColumnsIfNotExists() && $success;
            $success = $this->addOrderSentSignatureColumnsIfNotExists() && $success;
        }

        if (!$this->tableExists('revi_products')) {
            $sql = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'revi_products` (
                `id_product` BIGINT(20) NOT NULL,
                `id_shop` INT(10) UNSIGNED NOT NULL DEFAULT ' . (int) $defaultShopId . ',
                `num_reviews` INT(10) NOT NULL,
                `avg_rating` FLOAT(5) NOT NULL,
                `date_sent` DATETIME NOT NULL,
                PRIMARY KEY (`id_product`, `id_shop`),
                INDEX `idx_revi_products_date_sent` (`date_sent`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8;';
            $success = $db->execute($sql) && $success;
        } else {
            $success = $this->migrateReviProductsShopSchema() && $success;
        }
        $success = $this->ensureCategoryRevisionColumn() && $success;

        // Cola de borrados propagados (contrato v2.1): outbox del hook actionProductDelete.
        $success = $this->ensureDeletedProductsTable() && $success;
        $success = $this->ensureOrderSourceOutboxTables() && $success;
        $success = $this->ensureWhatsAppConsentTables() && $success;
        $success = $this->ensureCheckoutQueueTable() && $success;

        return $success;
    }

    /** Existing checkpoints stay clean at revision zero; no bulk resend. */
    public function ensureCategoryRevisionColumn()
    {
        $db = Db::getInstance();
        foreach (array('category_revision' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0', 'category_retry_after' => 'DATETIME NULL DEFAULT NULL') as $column => $definition) {
            $check = 'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=\'' . pSQL(_DB_NAME_) . '\'
                AND TABLE_NAME=\'' . _DB_PREFIX_ . 'revi_products\' AND COLUMN_NAME=\'' . $column . '\'';
            if ($db->getValue($check, false) !== false) { continue; }
            try {
                $result = $db->execute('ALTER TABLE `' . _DB_PREFIX_ . 'revi_products` ADD COLUMN `' . $column . '` ' . $definition);
            } catch (Exception $e) {
                // Another request may have completed the same additive upgrade.
                if ($db->getValue($check, false) !== false) { continue; }
                throw $e;
            }
            if (!$result && $db->getValue($check, false) === false) { return false; }
        }
        return true;
    }

    /**
     * Invitaciones por WhatsApp (8.12.0): marca del comprador por carrito y evidencia por
     * pedido. Solo identificadores, instante y texto (version, idioma, SHA-256); nunca IP,
     * user-agent ni capturas. Idempotente; ReviWhatsAppConsent la invoca tambien si una
     * escritura encuentra las tablas sin crear.
     */
    public function ensureWhatsAppConsentTables()
    {
        $db = Db::getInstance();
        $cart = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'revi_whatsapp_consent_cart` (
            `id_cart` INT(10) UNSIGNED NOT NULL,
            `id_shop` INT(10) UNSIGNED NOT NULL,
            `id_customer` INT(10) UNSIGNED NOT NULL,
            `granted_at` VARCHAR(25) NOT NULL,
            `text_version` VARCHAR(32) NOT NULL,
            `text_lang` VARCHAR(8) NOT NULL,
            `text_sha256` CHAR(64) NOT NULL,
            `updated_at` DATETIME NOT NULL,
            PRIMARY KEY (`id_cart`),
            INDEX `idx_revi_wa_consent_cart_updated` (`updated_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8;';
        if (!$db->execute($cart)) {
            return false;
        }

        $order = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'revi_whatsapp_consent` (
            `id_order` BIGINT(20) NOT NULL,
            `id_shop` INT(10) UNSIGNED NOT NULL,
            `id_cart` INT(10) UNSIGNED NOT NULL DEFAULT 0,
            `granted_at` VARCHAR(25) NOT NULL,
            `text_version` VARCHAR(32) NOT NULL,
            `text_lang` VARCHAR(8) NOT NULL,
            `text_sha256` CHAR(64) NOT NULL,
            `evidence_ref` VARCHAR(128) NOT NULL,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id_order`),
            INDEX `idx_revi_wa_consent_shop` (`id_shop`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8;';

        return (bool) $db->execute($order);
    }

    /**
     * Ledger append-only de estados fuente. Se mantiene separado de
     * revi_orders porque esa tabla es una proyeccion legacy que el modulo puede
     * regenerar al cambiar su configuracion local.
     */
    public function ensureOrderSourceOutboxTables()
    {
        $db = Db::getInstance();
        $sequence = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'revi_order_source_sequences` (
            `id_order` BIGINT(20) NOT NULL,
            `id_shop` INT(10) UNSIGNED NOT NULL,
            `revision` BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            `updated_at` DATETIME NOT NULL,
            PRIMARY KEY (`id_order`, `id_shop`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8;';
        if (!$db->execute($sequence)) {
            return false;
        }

        $events = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'revi_order_source_events` (
            `id_event` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_order` BIGINT(20) NOT NULL,
            `id_shop` INT(10) UNSIGNED NOT NULL,
            `revision` BIGINT(20) UNSIGNED NOT NULL,
            `source_status` INT(10) NOT NULL,
            `source_updated_at` DATETIME NOT NULL,
            `sync_mode` VARCHAR(16) NOT NULL DEFAULT \'live\',
            `delivery_status` VARCHAR(16) NOT NULL DEFAULT \'pending\',
            `attempt_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
            `next_attempt_at` DATETIME NULL DEFAULT NULL,
            `last_http_status` SMALLINT UNSIGNED NULL DEFAULT NULL,
            `last_error` VARCHAR(255) NULL DEFAULT NULL,
            `sent_at` DATETIME NULL DEFAULT NULL,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id_event`),
            UNIQUE KEY `uq_revi_order_source_revision` (`id_order`, `id_shop`, `revision`),
            KEY `idx_revi_order_source_pending` (`delivery_status`, `next_attempt_at`, `id_event`),
            KEY `idx_revi_order_source_order` (`id_order`, `id_shop`, `id_event`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8;';

        return (bool) $db->execute($events);
    }

    /** New installations, upgrades and authenticated sync prepare this table outside checkout. */
    public function ensureCheckoutQueueTable()
    {
        return (bool) Db::getInstance()->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'revi_checkout_queue` (
            id_work BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            id_shop INT UNSIGNED NOT NULL,
            id_order BIGINT UNSIGNED NOT NULL,
            account_scope INT UNSIGNED NOT NULL,
            business_store_id INT UNSIGNED NOT NULL,
            revision BIGINT UNSIGNED NOT NULL DEFAULT 1,
            needs_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
            needs_status TINYINT UNSIGNED NOT NULL DEFAULT 0,
            products_ack_signature CHAR(40) NULL DEFAULT NULL,
            attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            next_attempt_at DATETIME NOT NULL,
            PRIMARY KEY (id_work),
            UNIQUE KEY checkout_order (id_shop, id_order),
            KEY checkout_due (account_scope, business_store_id, next_attempt_at, id_work)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8');
    }

    /**
     * Contrato v2.1: cola de borrados de producto (outbox del hook actionProductDelete).
     * Idempotente: se auto-crea en cada cron/sync y desde el propio hook si aun no existe.
     *
     * @return bool
     */
    public function ensureDeletedProductsTable()
    {
        if ($this->tableExists('revi_deleted_products')) {
            return true;
        }

        return $this->createDeletedProductsTable();
    }

    public function deletedProductsTableExists()
    {
        return $this->tableExists('revi_deleted_products');
    }

    private function createDeletedProductsTable()
    {
        $defaultShopId = (int) Configuration::get('PS_SHOP_DEFAULT');
        if ($defaultShopId <= 0) {
            $defaultShopId = 1;
        }

        $sql = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'revi_deleted_products` (
            `id_product` BIGINT(20) NOT NULL,
            `id_shop` INT(10) UNSIGNED NOT NULL DEFAULT ' . (int) $defaultShopId . ',
            `date_added` DATETIME NOT NULL,
            PRIMARY KEY (`id_product`, `id_shop`),
            INDEX `idx_revi_deleted_products_date_added` (`date_added`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8;';

        return (bool) Db::getInstance()->execute($sql);
    }


    public function addStatusColumnIfNotExists()
    {
        $db = Db::getInstance();

        // Verificar si la columna status existe
        $sql = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = '" . pSQL(_DB_NAME_) . "'
                AND TABLE_NAME = '" . _DB_PREFIX_ . "revi_orders'
                AND COLUMN_NAME = 'status'";
        $result = $db->getValue($sql);

        // Si no existe, añadirla
        if ($result === false) {
            $sql = 'ALTER TABLE `' . _DB_PREFIX_ . 'revi_orders`
                    ADD COLUMN `status` TINYINT NOT NULL DEFAULT 1';
            return $db->execute($sql);
        }

        return true;
    }

    /**
     * Ticket #8023: diagnostico de fallos permanentes por pedido. fail_count
     * cuenta rechazos deterministas de la API (4xx); al alcanzar el maximo el
     * pedido pasa a status -2 (cuarentena) sin bloquear al resto del lote.
     */
    public function addOrderFailureColumnsIfNotExists()
    {
        if (!$this->addColumnIfNotExists('revi_orders', 'fail_count', '`fail_count` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `status`')) {
            return false;
        }
        if (!$this->addColumnIfNotExists('revi_orders', 'last_error', '`last_error` VARCHAR(255) NULL DEFAULT NULL AFTER `fail_count`')) {
            return false;
        }

        return $this->addColumnIfNotExists('revi_orders', 'last_fail_at', '`last_fail_at` DATETIME NULL DEFAULT NULL AFTER `last_error`');
    }

    /**
     * Outbox durable del estado original. Vive en el ledger existente para que
     * una respuesta perdida del endpoint nuevo no cambie el contrato legacy ni
     * pierda la transición: el cron la reconciliará de forma independiente.
     */
    public function addOrderSourceColumnsIfNotExists()
    {
        $columns = array(
            'source_revision' => '`source_revision` BIGINT(20) UNSIGNED NOT NULL DEFAULT 0 AFTER `last_fail_at`',
            'source_status' => '`source_status` INT(10) NULL DEFAULT NULL AFTER `source_revision`',
            'source_updated_at' => '`source_updated_at` DATETIME NULL DEFAULT NULL AFTER `source_status`',
            'source_sync_mode' => "`source_sync_mode` VARCHAR(16) NOT NULL DEFAULT 'live' AFTER `source_updated_at`",
            'source_sent_at' => '`source_sent_at` DATETIME NULL DEFAULT NULL AFTER `source_sync_mode`',
        );
        foreach ($columns as $name => $definition) {
            if (!$this->addColumnIfNotExists('revi_orders', $name, $definition)) {
                return false;
            }
        }

        return $this->addIndexIfNotExists('revi_orders', 'idx_revi_orders_source_pending', array('source_sent_at', 'source_updated_at'));
    }

    /**
     * Support #8023: huella de lo ultimo enviado a Revi. Un pedido cuyo
     * date_upd avanza sin cambiar ningun dato que Revi usa (modulos de
     * transporte o de precios que tocan ps_orders) ya no se reenvia entero.
     * NULL = huella desconocida: el pedido se reenvia una vez y la guarda.
     */
    public function addOrderSentSignatureColumnsIfNotExists()
    {
        if (!$this->addColumnIfNotExists('revi_orders', 'sent_signature', '`sent_signature` CHAR(40) NULL DEFAULT NULL AFTER `source_sent_at`')) {
            return false;
        }

        return $this->addColumnIfNotExists('revi_orders', 'sent_state', '`sent_state` INT(10) NULL DEFAULT NULL AFTER `sent_signature`');
    }

    public function migrateReviOrdersShopSchema()
    {
        $defaultShopId = (int) Configuration::get('PS_SHOP_DEFAULT');
        if ($defaultShopId <= 0) {
            $defaultShopId = 1;
        }

        if (!$this->addColumnIfNotExists('revi_orders', 'id_shop', '`id_shop` INT(10) UNSIGNED NOT NULL DEFAULT ' . (int) $defaultShopId . ' AFTER `id_order`')) {
            return false;
        }
        if (!Db::getInstance()->execute(
            'UPDATE `' . _DB_PREFIX_ . 'revi_orders` RO
            INNER JOIN `' . _DB_PREFIX_ . 'orders` O ON (O.id_order = RO.id_order)
            SET RO.id_shop = O.id_shop'
        )) {
            return false;
        }
        if (!Db::getInstance()->execute(
            'UPDATE `' . _DB_PREFIX_ . 'revi_orders`
            SET id_shop = ' . (int) $defaultShopId . '
            WHERE id_shop <= 0 OR id_shop IS NULL'
        )) {
            return false;
        }
        if (!$this->ensurePrimaryKey('revi_orders', ['id_order', 'id_shop'])) {
            return false;
        }
        if (!$this->addIndexIfNotExists('revi_orders', 'idx_revi_orders_date_sent', ['date_sent'])) {
            return false;
        }

        return $this->ensureInnoDbEngine('revi_orders');
    }

    public function migrateReviProductsShopSchema()
    {
        $defaultShopId = (int) Configuration::get('PS_SHOP_DEFAULT');
        if ($defaultShopId <= 0) {
            $defaultShopId = 1;
        }

        $hadShopColumn = $this->columnExists('revi_products', 'id_shop');
        if (!$this->addColumnIfNotExists('revi_products', 'id_shop', '`id_shop` INT(10) UNSIGNED NOT NULL DEFAULT ' . (int) $defaultShopId . ' AFTER `id_product`')) {
            return false;
        }

        if (!$hadShopColumn) {
            if (!Db::getInstance()->execute(
                'UPDATE `' . _DB_PREFIX_ . 'revi_products`
                SET id_shop = ' . (int) $defaultShopId
            )) {
                return false;
            }
        } elseif (!Db::getInstance()->execute(
            'UPDATE `' . _DB_PREFIX_ . 'revi_products`
            SET id_shop = ' . (int) $defaultShopId . '
            WHERE id_shop <= 0 OR id_shop IS NULL'
        )) {
            return false;
        }

        if (!$this->ensurePrimaryKey('revi_products', ['id_product', 'id_shop'])) {
            return false;
        }
        if (!$this->addIndexIfNotExists('revi_products', 'idx_revi_products_date_sent', ['date_sent'])) {
            return false;
        }

        return $this->ensureInnoDbEngine('revi_products');
    }

    public function mirrorProductRatingsToSelectedShops($shopIds = null)
    {
        if (!$this->tableExists('revi_products')) {
            return true;
        }

        $targetShopIds = $this->normalizeShopIds($shopIds);
        if (empty($targetShopIds)) {
            $targetShopIds = $this->getSelectedShopIds();
        }

        if (count($targetShopIds) <= 1) {
            return true;
        }

        $sourceShopId = $this->getBestReviProductsSourceShopId($targetShopIds);
        if ($sourceShopId <= 0) {
            return true;
        }

        $targetShopIds = array_values(array_diff($targetShopIds, array($sourceShopId)));
        if (empty($targetShopIds)) {
            return true;
        }

        $sql = 'INSERT INTO `' . _DB_PREFIX_ . 'revi_products`
            (`id_product`, `id_shop`, `num_reviews`, `avg_rating`, `date_sent`)
            SELECT source.`id_product`, ps.`id_shop`, source.`num_reviews`, source.`avg_rating`, source.`date_sent`
            FROM `' . _DB_PREFIX_ . 'revi_products` source
            INNER JOIN `' . _DB_PREFIX_ . 'product_shop` ps
                ON (ps.`id_product` = source.`id_product`
                AND ps.`id_shop` IN (' . implode(',', array_map('intval', $targetShopIds)) . '))
            LEFT JOIN `' . _DB_PREFIX_ . 'revi_products` existing
                ON (existing.`id_product` = source.`id_product`
                AND existing.`id_shop` = ps.`id_shop`)
            WHERE source.`id_shop` = ' . (int) $sourceShopId . '
            AND existing.`id_product` IS NULL';

        return (bool) Db::getInstance()->execute($sql);
    }

    private function getSelectedShopIds()
    {
        $accountShopIds = ReviGeneralModel::getAccountSelectedShopIds();
        if ($accountShopIds !== null) {
            return $this->normalizeShopIds($accountShopIds);
        }

        $selectedShops = json_decode(Configuration::get('REVI_SELECTED_MULTISTORES', null, 0, 0), true);
        $ids = $this->normalizeShopIds($selectedShops);
        if (!empty($ids)) {
            return $ids;
        }

        if (class_exists('Shop')) {
            $shops = Shop::getShops(true, null, true);
            $ids = $this->normalizeShopIds($shops);
            if (!empty($ids)) {
                return $ids;
            }
        }

        $defaultShopId = (int) Configuration::get('PS_SHOP_DEFAULT');
        return $defaultShopId > 0 ? array($defaultShopId) : array(1);
    }

    private function getBestReviProductsSourceShopId(array $shopIds)
    {
        $preferredShopId = (int) Configuration::get('PS_SHOP_DEFAULT');
        if ($preferredShopId > 0 && in_array($preferredShopId, $shopIds, true)) {
            $count = (int) Db::getInstance()->getValue(
                'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'revi_products`
                WHERE `id_shop` = ' . (int) $preferredShopId
            );
            if ($count > 0) {
                return $preferredShopId;
            }
        }

        $sql = 'SELECT `id_shop`
            FROM `' . _DB_PREFIX_ . 'revi_products`
            WHERE `id_shop` IN (' . implode(',', array_map('intval', $shopIds)) . ')
            GROUP BY `id_shop`
            ORDER BY COUNT(*) DESC, `id_shop` ASC';

        return (int) Db::getInstance()->getValue($sql);
    }

    private function columnExists($tableName, $columnName)
    {
        $sql = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = '" . pSQL(_DB_NAME_) . "'
                AND TABLE_NAME = '" . _DB_PREFIX_ . pSQL($tableName) . "'
                AND COLUMN_NAME = '" . pSQL($columnName) . "'";

        return Db::getInstance()->getValue($sql) !== false;
    }

    private function addColumnIfNotExists($tableName, $columnName, $definition)
    {
        if ($this->columnExists($tableName, $columnName)) {
            return true;
        }

        return Db::getInstance()->execute('ALTER TABLE `' . _DB_PREFIX_ . pSQL($tableName) . '` ADD COLUMN ' . $definition);
    }

    private function getPrimaryKeyColumns($tableName)
    {
        $sql = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = '" . pSQL(_DB_NAME_) . "'
                AND TABLE_NAME = '" . _DB_PREFIX_ . pSQL($tableName) . "'
                AND CONSTRAINT_NAME = 'PRIMARY'
                ORDER BY ORDINAL_POSITION";

        $rows = Db::getInstance()->executeS($sql);
        $columns = [];
        foreach ($rows as $row) {
            $columns[] = $row['COLUMN_NAME'];
        }

        return $columns;
    }

    private function ensurePrimaryKey($tableName, array $columns)
    {
        if ($this->getPrimaryKeyColumns($tableName) === $columns) {
            return true;
        }

        $db = Db::getInstance();
        if ($this->hasDuplicateKeyRows($tableName, $columns)) {
            return false;
        }

        $currentColumns = $this->getPrimaryKeyColumns($tableName);
        if (!empty($currentColumns)) {
            if (!$db->execute('ALTER TABLE `' . _DB_PREFIX_ . pSQL($tableName) . '` DROP PRIMARY KEY')) {
                return false;
            }
        }

        $escapedColumns = [];
        foreach ($columns as $column) {
            $escapedColumns[] = '`' . pSQL($column) . '`';
        }

        return $db->execute('ALTER TABLE `' . _DB_PREFIX_ . pSQL($tableName) . '` ADD PRIMARY KEY (' . implode(', ', $escapedColumns) . ')');
    }

    private function hasDuplicateKeyRows($tableName, array $columns)
    {
        $escapedColumns = [];
        foreach ($columns as $column) {
            $escapedColumns[] = '`' . pSQL($column) . '`';
        }

        $sql = 'SELECT COUNT(*) FROM (
            SELECT 1
            FROM `' . _DB_PREFIX_ . pSQL($tableName) . '`
            GROUP BY ' . implode(', ', $escapedColumns) . '
            HAVING COUNT(*) > 1
            LIMIT 1
        ) duplicates';

        return (int) Db::getInstance()->getValue($sql) > 0;
    }

    private function indexExists($tableName, $indexName)
    {
        $sql = "SELECT INDEX_NAME FROM INFORMATION_SCHEMA.STATISTICS
                WHERE TABLE_SCHEMA = '" . pSQL(_DB_NAME_) . "'
                AND TABLE_NAME = '" . _DB_PREFIX_ . pSQL($tableName) . "'
                AND INDEX_NAME = '" . pSQL($indexName) . "'";

        return Db::getInstance()->getValue($sql) !== false;
    }

    private function addIndexIfNotExists($tableName, $indexName, array $columns)
    {
        if ($this->indexExists($tableName, $indexName)) {
            return true;
        }

        $escapedColumns = [];
        foreach ($columns as $column) {
            $escapedColumns[] = '`' . pSQL($column) . '`';
        }

        return Db::getInstance()->execute(
            'ALTER TABLE `' . _DB_PREFIX_ . pSQL($tableName) . '` ADD INDEX `' . pSQL($indexName) . '` (' . implode(', ', $escapedColumns) . ')'
        );
    }

    private function ensureInnoDbEngine($tableName)
    {
        $sql = "SELECT ENGINE FROM INFORMATION_SCHEMA.TABLES
                WHERE TABLE_SCHEMA = '" . pSQL(_DB_NAME_) . "'
                AND TABLE_NAME = '" . _DB_PREFIX_ . pSQL($tableName) . "'";
        $engine = Db::getInstance()->getValue($sql);

        if (Tools::strtolower((string) $engine) === 'innodb') {
            return true;
        }

        return Db::getInstance()->execute('ALTER TABLE `' . _DB_PREFIX_ . pSQL($tableName) . '` ENGINE=InnoDB');
    }

    public function deleteReviDatabase()
    {
        $db = Db::getInstance();

        if ($this->tableExists('revi_orders')) {
            $db->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'revi_orders`');
        }
        $db->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'revi_order_source_events`');
        $db->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'revi_order_source_sequences`');
        $db->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'revi_checkout_queue`');

        if ($this->tableExists('revi_products')) {
            $db->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'revi_products`');
        }

        if ($this->tableExists('revi_deleted_products')) {
            $db->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'revi_deleted_products`');
        }
        // La evidencia de consentimiento por pedido (revi_whatsapp_consent) se conserva a
        // proposito: el comercio debe poder demostrar el consentimiento aunque desinstale.
        $db->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'revi_whatsapp_consent_cart`');

        return true;
    }

    public function truncateReviDatabase($shopIds = null)
    {
        try {
            $ordersOk = $this->truncateOrders($shopIds);
            $productsOk = $this->truncateProducts($shopIds);
            if (!$ordersOk || !$productsOk) {
                return false;
            }
            ReviLogger::info('Revi sync tables reset', array('shop_ids' => $this->normalizeShopIds($shopIds)));
            return true;
        } catch (Exception $e) {
            ReviLogger::error('Error truncateReviDatabase', array('error' => $e->getMessage()));
            return false;
        }
    }

    /**
     * Una tienda que cambia de cuenta Revi (Support #8068) arranca como instalacion
     * nueva frente a esa cuenta: ledger de pedidos y productos, outbox de estados y
     * cola de borrados pertenecian a la cuenta anterior. Siempre acotado a tiendas
     * concretas: sin ids no hace nada, nunca vacia la instalacion entera.
     */
    public function resetShopsForAccountChange($shopIds)
    {
        $ids = $this->normalizeShopIds($shopIds);
        if (empty($ids)) {
            return false;
        }

        $ok = $this->truncateReviDatabase($ids);
        foreach (array('revi_order_source_events', 'revi_order_source_sequences', 'revi_deleted_products', 'revi_checkout_queue') as $tableName) {
            if (!$this->tableExists($tableName) || !$this->columnExists($tableName, 'id_shop')) {
                continue;
            }
            $ok = Db::getInstance()->execute(
                'DELETE FROM `' . _DB_PREFIX_ . bqSQL($tableName) . '` WHERE `id_shop` IN (' . implode(',', $ids) . ')'
            ) && $ok;
        }

        return (bool) $ok;
    }

    public function resetSyncState($shopIds = null)
    {
        try {
            $db = Db::getInstance();

            if ($this->tableExists('revi_products')) {
                $where = $this->buildShopWhereClause('revi_products', $shopIds);
                if (!$db->execute('UPDATE `' . _DB_PREFIX_ . 'revi_products` SET `date_sent` = \'0000-00-00 00:00:00\'' . $where)) {
                    return false;
                }
            }

            ReviLogger::info('Revi sync state reset', array('shop_ids' => $this->normalizeShopIds($shopIds)));
            return true;
        } catch (Exception $e) {
            ReviLogger::error('Error resetSyncState', array('error' => $e->getMessage()));
            return false;
        }
    }

    public function truncateProducts($shopIds = null)
    {
        try {
            $db = Db::getInstance();

            if ($this->tableExists('revi_products')) {
                $where = $this->buildShopWhereClause('revi_products', $shopIds);
                return (bool) $db->execute('DELETE FROM `' . _DB_PREFIX_ . 'revi_products`' . $where);
            }
            return true;
        } catch (Exception $e) {
            ReviLogger::error('Error truncateProducts', array('error' => $e->getMessage()));
            return false;
        }
    }

    public function truncateOrders($shopIds = null)
    {
        try {
            $db = Db::getInstance();

            if ($this->tableExists('revi_orders')) {
                $where = $this->buildShopWhereClause('revi_orders', $shopIds);
                return (bool) $db->execute('DELETE FROM `' . _DB_PREFIX_ . 'revi_orders`' . $where);
            }
            return true;
        } catch (Exception $e) {
            ReviLogger::error('Error truncateOrders', array('error' => $e->getMessage()));
            return false;
        }
    }

    private function buildShopWhereClause($tableName, $shopIds)
    {
        $ids = $this->normalizeShopIds($shopIds);
        if (empty($ids) || !$this->columnExists($tableName, 'id_shop')) {
            return '';
        }

        return ' WHERE id_shop IN (' . implode(',', $ids) . ')';
    }

    private function normalizeShopIds($shopIds)
    {
        if ($shopIds === null || $shopIds === '') {
            return array();
        }

        if (!is_array($shopIds)) {
            $shopIds = array($shopIds);
        }

        $ids = array();
        foreach ($shopIds as $shopId) {
            $shopId = (int) $shopId;
            if ($shopId > 0) {
                $ids[] = $shopId;
            }
        }

        return array_values(array_unique($ids));
    }
}
