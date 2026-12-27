<?php
/**
 * 2007-2026 PrestaShop
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 *
 *  @author    Revi.io <hola@revi.io>
 *  @copyright 2007-2026 Revi.io
 *  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Upgrade to 7.1.0
 *
 * Consolida las claves de configuracion de CUENTA (una API key por instalacion)
 * al ambito global (id_shop = NULL). Versiones anteriores podian escribir estas
 * claves con scope de tienda concreta segun el contexto del back-office en que se
 * guardaba, dejando otras tiendas sin security_key/subscription/token y rompiendo
 * la conexion y las features en multitienda.
 *
 * Para cada clave de cuenta: si el valor global esta vacio, se promociona un valor
 * por-tienda no vacio; despues se borran las filas por-tienda para que el valor
 * global no quede sombreado por una fila antigua.
 *
 * @param Revi $object
 * @return bool
 */
function upgrade_module_7_1_0($object)
{
    if (!class_exists('ReviUpgradeGuard') && defined('_PS_MODULE_DIR_')) {
        include_once _PS_MODULE_DIR_ . 'revi/classes/ReviUpgradeGuard.php';
    }

    return ReviUpgradeGuard::run('7.1.0', function () {
        if (!class_exists('ReviLogger') && defined('_PS_MODULE_DIR_')) {
            include_once _PS_MODULE_DIR_ . 'revi/classes/ReviLogger.php';
        }
        $db = Db::getInstance();

        $accountKeys = [
            'REVI_API_KEY',
            'REVI_SECURITY_KEY',
            'REVI_CRON_TOKEN',
            'REVI_SUBSCRIPTION',
            'REVI_ID_BUSINESS_STORE',
            'REVI_BUSINESS_SLUG',
            'REVI_LANG',
            'REVI_SELECTED_MULTISTORES',
        ];

        // Anadir los hash de widgets que devuelve la API (prefijo REVI_WIDGET_*).
        $widgetRows = $db->executeS(
            'SELECT DISTINCT name FROM `' . _DB_PREFIX_ . "configuration` WHERE name LIKE 'REVI\\_WIDGET\\_%'"
        );
        if (is_array($widgetRows)) {
            foreach ($widgetRows as $row) {
                if (isset($row['name'])) {
                    $accountKeys[] = (string) $row['name'];
                }
            }
        }

        $ok = true;
        foreach (array_unique($accountKeys) as $key) {
            $ok = reviConsolidateAccountKeyToGlobal_7_1_0($db, $key) && $ok;
        }

        // Refrescar la cache de configuracion para que el resto del request vea los valores consolidados.
        if (method_exists('Configuration', 'loadConfiguration')) {
            Configuration::loadConfiguration();
        }

        return $ok;
    });
}

/**
 * Promociona un valor por-tienda a global (si el global esta vacio) y elimina las
 * filas por-tienda de la clave indicada.
 *
 * @param Db $db
 * @param string $key
 * @return bool
 */
function reviConsolidateAccountKeyToGlobal_7_1_0($db, $key)
{
    $escaped = pSQL($key);

    $globalValue = $db->getValue(
        'SELECT value FROM `' . _DB_PREFIX_ . "configuration` WHERE name = '" . $escaped . "' AND id_shop IS NULL"
    );

    if ($globalValue === false || $globalValue === null || (string) $globalValue === '') {
        $perShopValue = $db->getValue(
            'SELECT value FROM `' . _DB_PREFIX_ . "configuration` WHERE name = '" . $escaped
            . "' AND id_shop IS NOT NULL AND value <> '' ORDER BY id_shop ASC"
        );

        if ($perShopValue !== false && $perShopValue !== null && (string) $perShopValue !== '') {
            // Escribe la fila global (id_shop = NULL) usando la API de PrestaShop.
            Configuration::updateValue($key, (string) $perShopValue, false, 0, 0);
        }
    }

    // Si hay valores POR-TIENDA distintos entre tiendas (p. ej. cada tienda
    // conectada con una API key diferente), solo se conserva el global elegido
    // arriba y el resto se borra. Dejamos traza en el log de Revi para que el
    // soporte pueda recuperarlos si fuese necesario, antes del DELETE.
    $perShopRows = $db->executeS(
        'SELECT id_shop, value FROM `' . _DB_PREFIX_ . "configuration` WHERE name = '" . $escaped . "' AND id_shop IS NOT NULL"
    );
    if (is_array($perShopRows) && count($perShopRows) > 0) {
        $distinctValues = [];
        foreach ($perShopRows as $row) {
            $distinctValues[(string) $row['value']] = true;
        }
        if (count($distinctValues) > 1 && class_exists('ReviLogger')) {
            ReviLogger::warning(
                'upgrade 7.1.0: distintos valores por-tienda consolidados a global; se conservan en log',
                array('key' => $key, 'rows' => $perShopRows, 'global_kept' => (string) Configuration::get($key, null, 0, 0))
            );
        }
    }

    // Elimina las filas por-tienda para que no sombreen al valor global por fallback.
    return (bool) $db->execute(
        'DELETE FROM `' . _DB_PREFIX_ . "configuration` WHERE name = '" . $escaped . "' AND id_shop IS NOT NULL"
    );
}
