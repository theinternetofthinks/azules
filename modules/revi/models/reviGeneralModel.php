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

// require_once dirname(__FILE__) . '/../../../config/config.inc.php';
// require_once dirname(__FILE__) . '/../../../init.php';

if (!defined('_PS_VERSION_')) {
    exit;
}

if (!class_exists('ReviLogger') && defined('_PS_MODULE_DIR_')) {
    include_once _PS_MODULE_DIR_ . 'revi/classes/ReviLogger.php';
}

class ReviGeneralModel
{
    public $REVI_URL;
    public $REVI_WIDGETS_URL;
    public $REVI_UGC_URL;
    public $REVI_SUPPORT_URL;

    public $reviCurlModel;
    public $reviOrdersModel;

    public function __construct()
    {
        $this->REVI_URL = 'https://revi.io/';
        $this->REVI_WIDGETS_URL = 'https://widgets.revi.io/';
        $this->REVI_UGC_URL = 'https://ugc.revi.io/';
        $this->REVI_SUPPORT_URL = 'https://hub.revi.io/account/tickets';

        $this->reviCurlModel = new ReviCurlModel();
        $this->reviOrdersModel = new ReviOrdersModel();
    }

    /**
     * Lista global (JSON) de tiendas que usan una cuenta Revi PROPIA en vez de la
     * compartida de la instalacion (Support #8068). Vacia o ausente = una sola
     * cuenta para toda la instalacion, que es el comportamiento historico.
     */
    const OWN_ACCOUNT_SHOPS_KEY = 'REVI_OWN_ACCOUNT_SHOPS';

    /** Pila de scopes de cuenta forzados; el ultimo manda. */
    private static $accountScopeStack = array();

    /** Cache por peticion de las tiendas con cuenta propia. */
    private static $ownAccountShopIds = null;

    /**
     * Claves ligadas a la INSTALACION: siempre globales (id_shop = 0), tambien
     * cuando alguna tienda usa cuenta propia.
     */
    private static function getInstallationConfigKeys()
    {
        return array(
        'REVI_SELECTED_MULTISTORES',
        'REVI_INSTALLATION_ID',
        self::OWN_ACCOUNT_SHOPS_KEY,
        );
    }

    /**
     * Claves de configuracion ligadas a la CUENTA Revi. Por defecto hay una cuenta
     * por instalacion y se guardan y leen como globales (id_shop = 0), de modo que
     * todas las tiendas ven el mismo valor independientemente del selector de tienda.
     * Una tienda marcada en OWN_ACCOUNT_SHOPS_KEY las guarda y lee en su propia fila
     * (id_shop = N) y SIN herencia de la global: ver getCurrentAccountScope().
     */
    private static function getAccountConfigKeys()
    {
        return array(
        'REVI_API_KEY',
        'REVI_SECURITY_KEY',
        'REVI_CRON_TOKEN',
        'REVI_SUBSCRIPTION',
        'REVI_ID_BUSINESS_STORE',
        'REVI_BUSINESS_SLUG',
        'REVI_LANG',
        'REVI_INVITATION_CONTROL_MODE',
        'REVI_INVITATION_SETTINGS_URL',
        'REVI_ORDERED_PRODUCT_RECEIPTS',
        'REVI_WHATSAPP_AVAILABLE',
        'REVI_ORDER_STATUS_CATALOG_HASH',
        'REVI_ORDER_STATUS_CATALOG_REVISION',
        'REVI_ORDER_STATUS_CATALOG_BINDING',
        // Huella del ultimo moduleVersion confirmado (version, PS, clave y cron_url).
        'REVI_MODULE_VERSION_REPORTED',
        'REVI_ORDER_SOURCE_BACKFILL_REQUESTED',
        'REVI_ORDER_SOURCE_SHADOW_SAMPLE',
        'REVI_SCHEMA_API_FAILED_AT',
        'REVI_SCHEMA_API_BASE_URL',
        // Modo «datos de demo» (8.3.0): por cuenta, como la API key a la que acompaña.
        'REVI_DEMO_MODE',
        'REVI_DEMO_SOURCE',
        'REVI_DEMO_ACTIVATED_AT',
        'REVI_DEMO_PRODUCTION_HOST',
        // 8.3.1: claim vigente que supero a esta web (JSON) para la barra «Deshacer».
        'REVI_DEMO_PRODUCTION_CLAIM',
        'REVI_DEMO_PRODUCTION_MIGRATION_REQUIRED',
        'REVI_DEMO_PRODUCTION_CHECKED_AT',
        );
    }

    // ─── Modo «datos de demo» ────────────────────────────────────────────
    //
    // Con el modo activo la tienda (de pruebas/staging) muestra los widgets con su
    // configuracion real pero con las opiniones de EJEMPLO de la cuenta demo de Revi:
    // el JS del cliente apunta a {widgets}/demo y ninguna escritura sale hacia Revi
    // (ver ReviCurlModel::reviCURL). Plan: revi_laravel/_docs/plans/active/module-test-mode.md

    const DEMO_SOURCE_ACCOUNT = 'account';
    const DEMO_SOURCE_REVI = 'revi';
    /** Revi detecto que otra web ya envia pedidos con esta clave: demo automatico (plan module-production-activation). */
    const DEMO_SOURCE_SERVER = 'server';

    /** Endpoints de la API que siguen permitidos (solo lectura) con el modo demo activo. */
    public static function getDemoAllowedEndpoints()
    {
        return array('connectedPlatformSettings', 'checkModuleConnection', 'checkModuleMessage');
    }

    public static function isDemoMode()
    {
        return (int) self::getConfig('REVI_DEMO_MODE') === 1;
    }

    /** Demo activado por el servidor (otra web ya envia pedidos con esta clave de conexion). */
    public static function isServerDemoMode()
    {
        return self::isDemoMode() && (string) self::getConfig('REVI_DEMO_SOURCE') === self::DEMO_SOURCE_SERVER;
    }

    /** Host de la web que Revi tiene fijada como tienda real para esta clave ('' si no se conoce). */
    public static function getDemoProductionHost()
    {
        return trim((string) self::getConfig('REVI_DEMO_PRODUCTION_HOST'));
    }

    public static function productionClaimRequiresMigration()
    {
        return self::isServerDemoMode() && (int) self::getConfig('REVI_DEMO_PRODUCTION_MIGRATION_REQUIRED') === 1;
    }

    public function refreshServerDemoGuidance()
    {
        if (!self::isServerDemoMode() || trim((string) self::getConfig('REVI_API_KEY')) === ''
            || (string) self::getConfig('REVI_DEMO_PRODUCTION_MIGRATION_REQUIRED') === '0'
            || (int) self::getConfig('REVI_DEMO_PRODUCTION_CHECKED_AT') > time() - 300) {
            return false;
        }

        // Tambien limita lecturas cuando el gateway anterior no aporta el veredicto.
        self::setConfig('REVI_DEMO_PRODUCTION_CHECKED_AT', (string) time());

        return $this->updateConfiguration();
    }

    /**
     * Entra en modo demo porque Revi ha detectado que esta web es una copia (segunda
     * instalacion con la misma clave de conexion): installation_mode=clone en una
     * lectura o 409 DEMO_MODE/installation_not_production en una escritura. Si el
     * comerciante ya habia activado el demo a mano, solo se anota el host.
     *
     * @return bool true si el modo se ha activado en esta llamada
     */
    public static function enterServerDemoMode($productionHost)
    {
        self::setConfig('REVI_DEMO_PRODUCTION_HOST', trim((string) $productionHost));
        if (self::isDemoMode()) {
            return false;
        }
        self::setConfig('REVI_DEMO_MODE', '1');
        self::setConfig('REVI_DEMO_SOURCE', self::DEMO_SOURCE_SERVER);
        self::setConfig('REVI_DEMO_ACTIVATED_AT', date('Y-m-d H:i:s'));
        ReviLogger::warning('Revi marked this web as a test copy: demo data mode enabled automatically', array(
            'production_host' => trim((string) $productionHost),
        ));

        return true;
    }

    /** Sale del demo automatico (Revi ya considera esta web la tienda real). Los widgets de la cuenta se conservan. */
    public static function leaveServerDemoMode()
    {
        self::setConfig('REVI_DEMO_MODE', '0');
        self::setConfig('REVI_DEMO_SOURCE', '');
        self::setConfig('REVI_DEMO_ACTIVATED_AT', '');
        self::setConfig('REVI_DEMO_PRODUCTION_HOST', '');
        self::setConfig('REVI_DEMO_PRODUCTION_CLAIM', '');
        self::setConfig('REVI_DEMO_PRODUCTION_MIGRATION_REQUIRED', '');
        self::setConfig('REVI_DEMO_PRODUCTION_CHECKED_AT', '');
    }

    /**
     * Aplica el veredicto de instalacion que el servidor adjunta a moduleVersion y
     * connectedPlatformSettings: `installation_mode` production|clone|unpinned y
     * `production_host`. Campo aditivo: sin el, nada cambia.
     */
    public static function applyInstallationMode($result)
    {
        if (!is_object($result) || !isset($result->installation_mode) || !is_scalar($result->installation_mode)) {
            return;
        }
        $mode = strtolower(trim((string) $result->installation_mode));
        $host = isset($result->production_host) && is_scalar($result->production_host) ? (string) $result->production_host : '';

        if ($mode === 'clone') {
            self::enterServerDemoMode($host);
            self::applyProductionClaim($result);
            if (self::isServerDemoMode() && isset($result->production_claim_requires_migration)) {
                self::setConfig('REVI_DEMO_PRODUCTION_MIGRATION_REQUIRED', $result->production_claim_requires_migration === true ? '1' : '0');
            }

            return;
        }
        if ($mode === 'production' && self::isServerDemoMode()) {
            self::leaveServerDemoMode();
        }
    }

    /**
     * Guarda (o retira) el claim vigente que supero a esta web: `production_claim
     * {claim_uuid, new_host, claimed_at, undo_available_until}` viaja con el veredicto
     * `clone` (lecturas y 409) y alimenta la barra «Deshacer» (8.3.1). Campo aditivo.
     */
    public static function applyProductionClaim($result)
    {
        if (!is_object($result) || !property_exists($result, 'production_claim')) {
            return;
        }
        $claim = $result->production_claim;
        if (!is_object($claim) || !isset($claim->claim_uuid) || !is_scalar($claim->claim_uuid) || trim((string) $claim->claim_uuid) === '') {
            self::setConfig('REVI_DEMO_PRODUCTION_CLAIM', '');

            return;
        }
        $data = array(
            'claim_uuid' => trim((string) $claim->claim_uuid),
            'new_host' => isset($claim->new_host) && is_scalar($claim->new_host) ? trim((string) $claim->new_host) : '',
            'claimed_at' => isset($claim->claimed_at) && is_scalar($claim->claimed_at) ? (string) $claim->claimed_at : '',
            'undo_available_until' => isset($claim->undo_available_until) && is_scalar($claim->undo_available_until) ? (string) $claim->undo_available_until : '',
        );
        self::setConfig('REVI_DEMO_PRODUCTION_CLAIM', json_encode($data));
    }

    /**
     * Claim vigente que supero a esta web, o null si no hay, no estamos en demo
     * automatico o la ventana de deshacer (7 dias) ya ha pasado.
     *
     * @return array{claim_uuid: string, new_host: string, claimed_at: string, undo_available_until: string}|null
     */
    public static function getProductionClaim()
    {
        if (!self::isServerDemoMode()) {
            return null;
        }
        $raw = (string) self::getConfig('REVI_DEMO_PRODUCTION_CLAIM');
        if ($raw === '') {
            return null;
        }
        $data = json_decode($raw, true);
        if (!is_array($data) || empty($data['claim_uuid'])) {
            return null;
        }
        $until = isset($data['undo_available_until']) ? strtotime((string) $data['undo_available_until']) : false;
        if ($until !== false && $until < time()) {
            self::setConfig('REVI_DEMO_PRODUCTION_CLAIM', '');

            return null;
        }

        return array(
            'claim_uuid' => (string) $data['claim_uuid'],
            'new_host' => isset($data['new_host']) ? (string) $data['new_host'] : '',
            'claimed_at' => isset($data['claimed_at']) ? (string) $data['claimed_at'] : '',
            'undo_available_until' => isset($data['undo_available_until']) ? (string) $data['undo_available_until'] : '',
        );
    }

    /**
     * «Deshacer»: esta web (la tienda real anterior) deshace el claim que la supero.
     * Sale SIN la cabecera X-Revi-Demo-Mode, como claimProduction. Si Revi responde que
     * el claim no existe, no es nuestro o ha caducado, el aviso se retira.
     *
     * @return array{ok: bool, code: string, errormsg: string}
     */
    public function undoProductionClaim()
    {
        $claim = self::getProductionClaim();
        if ($claim === null) {
            return array('ok' => false, 'code' => 'CLAIM_NOT_FOUND', 'errormsg' => '');
        }
        ReviCurlModel::$productionClaimInProgress = true;
        try {
            $result = $this->reviCurlModel->reviCURL('undoProductionClaim', 'POST', array(
                'claim_uuid' => $claim['claim_uuid'],
                'installation_id' => ReviCurlModel::getInstallationId(),
                'home_url' => class_exists('Tools') ? Tools::getShopDomainSsl(true) : '',
            ));
        } catch (Exception $e) {
            ReviCurlModel::$productionClaimInProgress = false;
            throw $e;
        } catch (Throwable $t) {
            ReviCurlModel::$productionClaimInProgress = false;
            throw $t;
        }
        ReviCurlModel::$productionClaimInProgress = false;

        if (is_object($result) && isset($result->success) && self::isTruthyFlag($result->success)) {
            self::leaveServerDemoMode();
            ReviLogger::info('This web undid the production claim of its Revi connection', array(
                'claim_uuid' => $claim['claim_uuid'],
                'production_host' => isset($result->production_host) && is_scalar($result->production_host) ? (string) $result->production_host : '',
            ));

            return array('ok' => true, 'code' => '', 'errormsg' => '');
        }

        $code = is_object($result) && isset($result->code) && is_scalar($result->code) ? (string) $result->code : '';
        if (in_array($code, array('CLAIM_NOT_FOUND', 'CLAIM_NOT_PREVIOUS_STORE', 'CLAIM_EXPIRED'), true)) {
            self::setConfig('REVI_DEMO_PRODUCTION_CLAIM', '');
        }
        $message = is_object($result) && isset($result->errormsg) && is_string($result->errormsg) ? $result->errormsg : '';

        return array('ok' => false, 'code' => $code, 'errormsg' => $message);
    }

    /**
     * «Esta es mi tienda real»: pide a Revi que fije esta web como produccion para la
     * clave de conexion. Es la unica escritura que sale durante el demo automatico, y
     * sale SIN la cabecera X-Revi-Demo-Mode (el servidor la rechazaria).
     *
     * @return array{ok: bool, errormsg: string, code?: string}
     */
    public function claimProduction()
    {
        ReviCurlModel::$productionClaimInProgress = true;
        try {
            $result = $this->reviCurlModel->reviCURL('claimProduction', 'POST', array(
                'installation_id' => ReviCurlModel::getInstallationId(),
                'home_url' => class_exists('Tools') ? Tools::getShopDomainSsl(true) : '',
            ));
        } catch (Exception $e) {
            ReviCurlModel::$productionClaimInProgress = false;
            throw $e;
        } catch (Throwable $t) {
            ReviCurlModel::$productionClaimInProgress = false;
            throw $t;
        }
        ReviCurlModel::$productionClaimInProgress = false;

        if (is_object($result) && isset($result->success) && self::isTruthyFlag($result->success)) {
            self::leaveServerDemoMode();
            ReviLogger::info('This web claimed production for its Revi connection', array(
                'production_host' => isset($result->production_host) && is_scalar($result->production_host) ? (string) $result->production_host : '',
            ));

            return array('ok' => true, 'errormsg' => '');
        }

        if (is_object($result) && isset($result->code) && $result->code === 'PRODUCTION_CLAIM_REQUIRES_MIGRATION') {
            self::setConfig('REVI_DEMO_PRODUCTION_MIGRATION_REQUIRED', '1');

            return array('ok' => false, 'errormsg' => '', 'code' => $result->code);
        }
        $message = is_object($result) && isset($result->errormsg) && is_string($result->errormsg) ? $result->errormsg : '';

        return array('ok' => false, 'errormsg' => $message);
    }

    /** Base publica de Widgets; en _PS_MODE_DEV_ admite REVI_WIDGETS_BASE_OVERRIDE (harness Docker). */
    public static function getWidgetsBaseUrl()
    {
        $base = 'https://widgets.revi.io/';
        if (defined('_PS_MODE_DEV_') && _PS_MODE_DEV_) {
            $override = getenv('REVI_WIDGETS_BASE_OVERRIDE');
            if (is_string($override) && preg_match('#^https?://#i', trim($override))) {
                $base = rtrim(trim($override), '/') . '/';
            }
        }

        return $base;
    }

    /** Dominio que el JS cliente usa como `window.reviDomain.domain` en modo demo. */
    public static function getDemoWidgetsDomain()
    {
        return rtrim(self::getWidgetsBaseUrl(), '/') . '/demo';
    }

    /**
     * Activa el modo demo. Con API key, la configuracion de widgets se refresca por
     * connectedPlatformSettings (lectura); sin key, se toman los widgets de la cuenta
     * demo de Revi (GET {widgets}/demo/api/widgets) y se asume plan 3 local.
     *
     * @return array{ok: bool, source: string, widgets: int}
     */
    public function enableDemoMode()
    {
        self::setConfig('REVI_DEMO_MODE', '1');
        self::setConfig('REVI_DEMO_ACTIVATED_AT', date('Y-m-d H:i:s'));

        return $this->refreshDemoConfiguration();
    }

    /**
     * Desactiva el modo demo. Sin API key, los widgets de la cuenta demo se retiran y la
     * instalacion vuelve al estado «sin conectar»; con key, nada mas que apagar el flag:
     * el siguiente cron/sync reanuda la sincronizacion con la configuracion conocida.
     */
    public function disableDemoMode()
    {
        $source = (string) self::getConfig('REVI_DEMO_SOURCE');
        self::setConfig('REVI_DEMO_MODE', '0');
        self::setConfig('REVI_DEMO_SOURCE', '');
        self::setConfig('REVI_DEMO_ACTIVATED_AT', '');
        self::setConfig('REVI_DEMO_PRODUCTION_MIGRATION_REQUIRED', '');
        self::setConfig('REVI_DEMO_PRODUCTION_CHECKED_AT', '');

        if ($source === self::DEMO_SOURCE_REVI || trim((string) self::getConfig('REVI_API_KEY')) === '') {
            $this->clearDemoWidgetsConfiguration();
        }
    }

    /** @return array{ok: bool, source: string, widgets: int} */
    public function refreshDemoConfiguration()
    {
        if (!self::isDemoMode()) {
            return array('ok' => false, 'source' => '', 'widgets' => 0);
        }

        if (trim((string) self::getConfig('REVI_API_KEY')) !== '') {
            $ok = (bool) $this->updateConfiguration();
            self::setConfig('REVI_DEMO_SOURCE', self::DEMO_SOURCE_ACCOUNT);

            return array('ok' => $ok, 'source' => self::DEMO_SOURCE_ACCOUNT, 'widgets' => $this->countConfiguredWidgets());
        }

        return $this->updateDemoWidgetsConfiguration();
    }

    /** @return array{ok: bool, source: string, widgets: int} */
    private function updateDemoWidgetsConfiguration()
    {
        $result = $this->reviCurlModel->fetchPublicJson(self::getDemoWidgetsDomain() . '/api/widgets');
        if (!is_object($result) || !isset($result->settings) || !is_object($result->settings)
            || !isset($result->settings->widgets) || !is_array($result->settings->widgets)) {
            ReviLogger::warning('Demo widgets could not be fetched from Revi', array(
                'url' => self::getDemoWidgetsDomain() . '/api/widgets',
            ));

            return array('ok' => false, 'source' => self::DEMO_SOURCE_REVI, 'widgets' => 0);
        }

        $this->clearDemoWidgetsConfiguration();

        $count = 0;
        foreach ($result->settings->widgets as $widget) {
            if (!is_object($widget) || !isset($widget->type) || !is_object($widget->type)
                || !isset($widget->type->name) || !isset($widget->hashID)
                || !is_scalar($widget->type->name) || !is_scalar($widget->hashID)) {
                continue;
            }
            $typeName = (string) $widget->type->name;
            self::setConfig('REVI_WIDGET_' . $typeName, (string) $widget->hashID);
            $enabled = '1';
            if (isset($widget->enabled) && (is_scalar($widget->enabled) || is_bool($widget->enabled))) {
                $enabled = self::isTruthyFlag($widget->enabled) ? '1' : '0';
            }
            self::setConfig('REVI_WIDGET_ENABLED_' . $typeName, $enabled);
            $count++;
        }

        // Sin cuenta no hay plan: la demo ensena todos los widgets (plan 3 local).
        self::setConfig('REVI_SUBSCRIPTION', '3');
        self::setConfig('REVI_ID_BUSINESS_STORE', isset($result->settings->id_business_store) ? (string) (int) $result->settings->id_business_store : '0');
        self::setConfig('REVI_DEMO_SOURCE', self::DEMO_SOURCE_REVI);

        return array('ok' => $count > 0, 'source' => self::DEMO_SOURCE_REVI, 'widgets' => $count);
    }

    /** Retira los hashes de widgets y el plan asumido cuando el demo no usaba una cuenta. */
    private function clearDemoWidgetsConfiguration()
    {
        $rows = Db::getInstance()->ExecuteS(
            'SELECT `name` FROM `' . _DB_PREFIX_ . 'configuration` WHERE `name` LIKE \'REVI\\_WIDGET\\_%\' AND ' . self::accountScopeSqlCondition()
        );
        if (is_array($rows)) {
            foreach ($rows as $row) {
                Configuration::deleteByName((string) $row['name']);
            }
        }
        self::setConfig('REVI_SUBSCRIPTION', '0');
        self::setConfig('REVI_ID_BUSINESS_STORE', '');
    }

    public function countConfiguredWidgets()
    {
        $count = Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'configuration` WHERE `name` LIKE \'REVI\\_WIDGET\\_%\' AND `name` NOT LIKE \'REVI\\_WIDGET\\_ENABLED\\_%\' AND ' . self::accountScopeSqlCondition()
        );

        return (int) $count;
    }

    /** Filtro SQL de las filas de configuracion del scope de cuenta vigente (global = id_shop NULL). */
    private static function accountScopeSqlCondition()
    {
        $scope = (int) self::getCurrentAccountScope();

        return $scope > 0
            ? '`id_shop` = ' . $scope
            : '(`id_shop` IS NULL OR `id_shop` = 0)';
    }

    /** Prefijos de claves de cuenta (p. ej. los hash de widgets que devuelve la API). */
    private static function getAccountConfigPrefixes()
    {
        return array('REVI_WIDGET_');
    }

    /**
     * Normaliza un flag booleano que puede llegar del API como bool, int o string
     * (`true`, `1`, `'1'`, `'true'`). Cualquier otra cosa se considera falso.
     *
     * @param mixed $value
     * @return bool
     */
    public static function isTruthyFlag($value)
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower(trim((string) $value)), array('1', 'true'), true);
    }

    public static function isInstallationScopedKey($key)
    {
        // REVI_WIDGET_RESERVE_* comparte prefijo con los hash de widgets pero es un
        // ajuste visual del tema, no un dato de la cuenta: siempre global, como hasta ahora.
        return in_array($key, self::getInstallationConfigKeys(), true)
            || strpos((string) $key, 'REVI_WIDGET_RESERVE_') === 0;
    }

    public static function isAccountScopedKey($key)
    {
        if (in_array($key, self::getAccountConfigKeys(), true)) {
            return true;
        }
        foreach (self::getAccountConfigPrefixes() as $prefix) {
            if (strpos((string) $key, $prefix) === 0) {
                return true;
            }
        }
        return false;
    }

    /**
     * Tiendas con cuenta Revi propia. Solo cuentan tiendas que existen y con la
     * multitienda activa: si el comercio la desactiva, la instalacion vuelve sola a
     * la cuenta compartida. La lista es la autoridad: una tienda listada sin API key
     * queda "sin conectar", nunca hereda la cuenta compartida (mezclaria catalogos).
     *
     * @return int[]
     */
    public static function getOwnAccountShopIds()
    {
        if (self::$ownAccountShopIds !== null) {
            return self::$ownAccountShopIds;
        }

        self::$ownAccountShopIds = array();
        if (!class_exists('Shop') || !Shop::isFeatureActive()) {
            return self::$ownAccountShopIds;
        }

        $stored = json_decode((string) Configuration::get(self::OWN_ACCOUNT_SHOPS_KEY, null, 0, 0), true);
        if (!is_array($stored) || empty($stored)) {
            return self::$ownAccountShopIds;
        }

        // Lista COMPLETA de tiendas: Shop::getShops() se filtra por los permisos del
        // empleado conectado, y un empleado sin acceso a una tienda la "perderia" de la
        // lista (y, al guardar, para siempre).
        $existing = array_map('intval', (array) Shop::getCompleteListOfShopsID());
        foreach ($stored as $shopId) {
            if (!is_scalar($shopId)) {
                continue;
            }
            $shopId = (int) $shopId;
            if ($shopId > 0 && in_array($shopId, $existing, true) && !in_array($shopId, self::$ownAccountShopIds, true)) {
                self::$ownAccountShopIds[] = $shopId;
            }
        }
        sort(self::$ownAccountShopIds, SORT_NUMERIC);

        return self::$ownAccountShopIds;
    }

    public static function hasOwnAccountShops()
    {
        $own = self::getOwnAccountShopIds();

        return !empty($own);
    }

    /** Scope de cuenta de una tienda: su id si tiene cuenta propia, 0 si usa la compartida. */
    public static function getAccountScopeForShop($shopId)
    {
        $shopId = (int) $shopId;

        return ($shopId > 0 && in_array($shopId, self::getOwnAccountShopIds(), true)) ? $shopId : 0;
    }

    /**
     * Scope de cuenta vigente. Sin tiendas con cuenta propia es siempre 0 (global):
     * ese es el camino de todas las instalaciones anteriores a 8.1.0. Con ellas, manda
     * el scope forzado (hooks que procesan un pedido concreto) y, si no lo hay, la
     * tienda del contexto: en el front es la del dominio; en el back-office, la del
     * selector ("Todas las tiendas" o un grupo = cuenta compartida).
     */
    public static function getCurrentAccountScope()
    {
        if (!self::hasOwnAccountShops()) {
            return 0;
        }
        if (!empty(self::$accountScopeStack)) {
            return (int) self::$accountScopeStack[count(self::$accountScopeStack) - 1];
        }
        if (Shop::getContext() !== Shop::CONTEXT_SHOP) {
            return 0;
        }

        return self::getAccountScopeForShop((int) Shop::getContextShopID());
    }

    /** Fuerza el scope de cuenta de la tienda indicada hasta leaveAccountScope(). */
    public static function enterAccountScopeForShop($shopId)
    {
        self::$accountScopeStack[] = self::getAccountScopeForShop($shopId);
    }

    public static function leaveAccountScope()
    {
        array_pop(self::$accountScopeStack);
    }

    /**
     * Ejecuta $callback con el scope de cuenta de la tienda indicada y lo restaura
     * siempre, tambien si lanza. PHP 5.4 no tiene finally; `catch (Throwable)` es
     * sintaxis valida en PHP 5 (la clase no existe y el bloque nunca casa) y en PHP 7+
     * cubre los Error que no son Exception.
     */
    public static function runInAccountScopeForShop($shopId, $callback)
    {
        self::enterAccountScopeForShop($shopId);
        try {
            $result = call_user_func($callback);
        } catch (Exception $e) {
            self::leaveAccountScope();
            throw $e;
        } catch (Throwable $t) {
            self::leaveAccountScope();
            throw $t;
        }
        self::leaveAccountScope();

        return $result;
    }

    /**
     * Tiendas que sincroniza la cuenta vigente: una cuenta propia cubre solo su
     * tienda; la compartida, las seleccionadas menos las que tienen cuenta propia.
     * Devuelve null cuando no hay ninguna cuenta propia para que cada modelo conserve
     * intacto su calculo (y su fallback) historico.
     *
     * @return int[]|null
     */
    public static function getAccountSelectedShopIds()
    {
        if (!self::hasOwnAccountShops()) {
            // Multitienda desactivada con cuentas propias guardadas: PrestaShop ya no
            // deja leer filas por tienda, pero sus pedidos y productos NO deben acabar
            // en la cuenta compartida. Quedan fuera del sync hasta que se reactive.
            $storedOwnShopIds = self::getStoredOwnAccountShopIds();
            if (empty($storedOwnShopIds)) {
                return null;
            }

            return self::filterSharedAccountShopIds($storedOwnShopIds);
        }

        $scope = self::getCurrentAccountScope();
        if ($scope > 0) {
            return array($scope);
        }

        return self::filterSharedAccountShopIds(self::getOwnAccountShopIds());
    }

    /** Tiendas seleccionadas de la cuenta compartida, sin las que tienen cuenta propia. */
    private static function filterSharedAccountShopIds(array $ownShopIds)
    {
        $selected = json_decode((string) Configuration::get('REVI_SELECTED_MULTISTORES', null, 0, 0), true);
        if (!is_array($selected) || empty($selected)) {
            $selected = array((int) Configuration::get('PS_SHOP_DEFAULT'));
        }

        $shopIds = array();
        foreach ($selected as $shopId) {
            $shopId = (int) $shopId;
            if ($shopId > 0 && !in_array($shopId, $ownShopIds, true) && !in_array($shopId, $shopIds, true)) {
                $shopIds[] = $shopId;
            }
        }

        // Nunca vacio: los modelos interpolan la lista en `IN (...)` y tratan el
        // vacio como "sin filtro". 0 no es una tienda, asi que no casa con nada.
        return !empty($shopIds) ? $shopIds : array(0);
    }

    /** Lista guardada de cuentas propias, exista o no la multitienda (solo ids validos). */
    private static function getStoredOwnAccountShopIds()
    {
        $stored = json_decode((string) Configuration::get(self::OWN_ACCOUNT_SHOPS_KEY, null, 0, 0), true);
        $shopIds = array();
        foreach ((array) $stored as $shopId) {
            if (is_scalar($shopId) && (int) $shopId > 0 && !in_array((int) $shopId, $shopIds, true)) {
                $shopIds[] = (int) $shopId;
            }
        }

        return $shopIds;
    }

    /**
     * Activa la cuenta propia de una tienda. No copia nada de la compartida: la
     * tienda arranca sin conectar y su ledger local se reinicia para que la cuenta
     * nueva reciba el catalogo y los pedidos como en una instalacion nueva.
     */
    public static function enableOwnAccountForShop($shopId, $resetLedger = true)
    {
        $shopId = (int) $shopId;
        if ($shopId <= 0 || !Shop::isFeatureActive()) {
            return false;
        }
        if (self::getAccountScopeForShop($shopId) === $shopId) {
            return true;
        }

        self::deleteAccountConfigRowsForShop($shopId);
        $shopIds = self::getOwnAccountShopIds();
        $shopIds[] = $shopId;
        if (!self::storeOwnAccountShopIds($shopIds)) {
            return false;
        }

        if ($resetLedger) {
            self::resetShopLedgerForAccountChange($shopId);
        }
        ReviLogger::info('Own Revi account enabled for shop', array('id_shop' => $shopId));

        return true;
    }

    /** Devuelve la tienda a la cuenta compartida y borra sus credenciales propias. */
    public static function disableOwnAccountForShop($shopId, $resetLedger = true)
    {
        $shopId = (int) $shopId;
        if ($shopId <= 0 || self::getAccountScopeForShop($shopId) !== $shopId) {
            return true;
        }

        $shopIds = array_values(array_diff(self::getOwnAccountShopIds(), array($shopId)));
        if (!self::storeOwnAccountShopIds($shopIds)) {
            return false;
        }
        self::deleteAccountConfigRowsForShop($shopId);

        if ($resetLedger) {
            self::resetShopLedgerForAccountChange($shopId);
        }
        ReviLogger::info('Own Revi account disabled for shop', array('id_shop' => $shopId));

        return true;
    }

    /**
     * La tienda cambia de cuenta: su ledger era de la cuenta anterior. Se llama solo
     * cuando el cambio es firme (key nueva verificada, o vuelta a la compartida).
     */
    public static function resetShopLedgerForAccountChange($shopId)
    {
        $database = new ReviDatabaseModel();

        return $database->resetShopsForAccountChange(array((int) $shopId));
    }

    private static function storeOwnAccountShopIds(array $shopIds)
    {
        $shopIds = array_values(array_unique(array_filter(array_map('intval', $shopIds))));
        sort($shopIds, SORT_NUMERIC);
        $saved = Configuration::updateValue(self::OWN_ACCOUNT_SHOPS_KEY, json_encode($shopIds), false, 0, 0);
        self::$ownAccountShopIds = null;

        return (bool) $saved;
    }

    /** Borra las filas de claves de cuenta propias de una tienda (nunca las globales). */
    public static function deleteAccountConfigRowsForShop($shopId)
    {
        $shopId = (int) $shopId;
        if ($shopId <= 0) {
            return false;
        }

        $conditions = array();
        foreach (self::getAccountConfigKeys() as $key) {
            $conditions[] = "`name` = '" . pSQL($key) . "'";
        }
        foreach (self::getAccountConfigPrefixes() as $prefix) {
            $conditions[] = "`name` LIKE '" . pSQL(str_replace('_', '\\_', $prefix)) . "%'";
        }

        $deleted = Db::getInstance()->execute(
            'DELETE FROM `' . _DB_PREFIX_ . 'configuration`
            WHERE `id_shop` = ' . $shopId . ' AND (' . implode(' OR ', $conditions) . ')'
        );
        self::refreshConfigurationCache();

        return (bool) $deleted;
    }

    /** Tras un DELETE directo, la cache estatica de Configuration queda obsoleta. */
    public static function refreshConfigurationCache()
    {
        if (method_exists('Configuration', 'clearConfigurationCacheForTesting')) {
            Configuration::clearConfigurationCacheForTesting();
        }
        if (method_exists('Configuration', 'loadConfiguration')) {
            Configuration::loadConfiguration();
        }
        self::$ownAccountShopIds = null;
    }

    /**
     * Lectura con scope coherente: las claves de instalacion son siempre globales; las
     * de cuenta se leen del scope de cuenta vigente (global, o la fila de la tienda con
     * cuenta propia SIN herencia); las de visualizacion respetan el contexto de tienda
     * (o el $shopId indicado).
     */
    public static function getConfig($key, $shopId = null)
    {
        if (self::isInstallationScopedKey($key)) {
            return Configuration::get($key, null, 0, 0);
        }
        if (self::isAccountScopedKey($key)) {
            return self::getAccountConfig($key, self::getCurrentAccountScope());
        }
        if ($shopId === null) {
            return Configuration::get($key);
        }
        return Configuration::get($key, null, null, (int) $shopId);
    }

    /**
     * Lee una clave de cuenta en un scope concreto. Una cuenta propia no hereda de la
     * global: Configuration::get() caeria a ella si la fila de tienda no existe y
     * expondria plan, security key o widgets de OTRA cuenta.
     */
    public static function getAccountConfig($key, $accountScope)
    {
        $accountScope = (int) $accountScope;
        if ($accountScope <= 0) {
            return Configuration::get($key, null, 0, 0);
        }
        if (!Configuration::hasKey($key, null, null, $accountScope)) {
            return false;
        }

        return Configuration::get($key, null, null, $accountScope);
    }

    /**
     * Escribe una clave de cuenta en la fila de la tienda con cuenta propia.
     *
     * No usa Configuration::updateValue(): hasta PrestaShop 1.7.x compara el valor con
     * el que devuelve Configuration::get(), que HEREDA del global, y si coinciden no
     * escribe nada. Dos cuentas con el mismo plan o idioma dejarian a la tienda sin
     * fila propia y, como la lectura es estricta, sin plan. Configuration::set()
     * mantiene al dia la cache del proceso.
     */
    private static function setOwnAccountConfig($key, $value, $shopId)
    {
        $shopId = (int) $shopId;
        if ($shopId <= 0 || !Validate::isConfigName($key)) {
            return false;
        }

        $groupId = (int) Shop::getGroupFromShop($shopId);
        $value = (string) $value;
        $now = date('Y-m-d H:i:s');
        $db = Db::getInstance();
        $configId = (int) $db->getValue(
            'SELECT `id_configuration` FROM `' . _DB_PREFIX_ . "configuration`
            WHERE `name` = '" . pSQL($key) . "' AND `id_shop` = " . $shopId,
            false
        );

        if ($configId > 0) {
            $saved = $db->execute(
                'UPDATE `' . _DB_PREFIX_ . "configuration`
                SET `value` = '" . pSQL($value) . "', `date_upd` = '" . pSQL($now) . "'
                WHERE `id_configuration` = " . $configId
            );
        } else {
            $saved = $db->execute(
                'INSERT INTO `' . _DB_PREFIX_ . 'configuration`
                (`id_shop_group`, `id_shop`, `name`, `value`, `date_add`, `date_upd`)
                VALUES (' . ($groupId > 0 ? $groupId : 'NULL') . ', ' . $shopId . ", '" . pSQL($key) . "', '"
                . pSQL($value) . "', '" . pSQL($now) . "', '" . pSQL($now) . "')"
            );
        }
        if ($saved) {
            Configuration::set($key, $value, $groupId > 0 ? $groupId : null, $shopId);
        }

        return (bool) $saved;
    }

    /** Runtime sync state is written under the execution lock, in an exact scope. */
    public static function setSyncRuntimeConfig($key, $value, $shopId)
    {
        return $shopId > 0 ? self::setOwnAccountConfig($key, $value, $shopId)
            : Configuration::updateGlobalValue($key, $value);
    }

    /** Lee una clave de cuenta para la cuenta a la que pertenece la tienda indicada. */
    public static function getAccountConfigForShop($key, $shopId)
    {
        return self::getAccountConfig($key, self::getAccountScopeForShop($shopId));
    }

    /**
     * Escritura con scope coherente: mismo reparto que getConfig(). Las claves de
     * visualizacion respetan el contexto de tienda actual (o el $shopId indicado), de
     * modo que el selector de tienda del back-office funciona de forma natural.
     */
    public static function setConfig($key, $value, $shopId = null)
    {
        if (self::isInstallationScopedKey($key)) {
            return Configuration::updateValue($key, $value, false, 0, 0);
        }
        if (self::isAccountScopedKey($key)) {
            $accountScope = self::getCurrentAccountScope();
            if ($accountScope <= 0) {
                return Configuration::updateValue($key, $value, false, 0, 0);
            }

            return self::setOwnAccountConfig($key, $value, $accountScope);
        }
        if ($shopId === null) {
            return Configuration::updateValue($key, $value);
        }
        return Configuration::updateValue($key, $value, false, null, (int) $shopId);
    }

    public function checkPhpVersion()
    {
        if (version_compare(phpversion(), '5.4.0', '<')) {
            throw new Exception('<br>PHP version must be 5.4 or higher.
            <br><a href="' . $this->REVI_SUPPORT_URL . '">Contact Revi.io Support</a>');
        }
        return true;
    }

    // URL NEW REVIEW
    public function getNewReviewUrl($id_order, $medium = 1, $email = '')
    {
        require_once dirname(__FILE__) . '/../classes/ReviLocale.php';
        $order = $this->reviOrdersModel->getOrder($id_order);

        if (!is_array($order) || empty($order)) {
            ReviLogger::warning('getNewReviewUrl: skipping order, not found or not available for current shop', array('id_order' => (int) $id_order));
            return null;
        }

        if (empty($email)) {
            $email = $order['email'];
        }

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            ReviLogger::warning('getNewReviewUrl: skipping order, invalid email', array('id_order' => (int) $id_order));
            return null;
        }

        $idShop = isset($order['id_shop']) ? (int) $order['id_shop'] : (int) Configuration::get('PS_SHOP_DEFAULT');
        $curlModel = new ReviCurlModel($idShop);

        return $curlModel->reviCURL(
            'createNewReviewLink',
            'POST',
            [
                'data' => [
                    'id_external_order' => $id_order,
                    'id_external_shop' => $idShop,
                    'iso_code' => ReviLocale::fromOrder($order),
                    'customer_firstname' => $order['customer_firstname'],
                    'customer_lastname' => $order['customer_lastname'],
                    'email' => $email,
                    'currency' => $order['currency'],
                    'total_paid' => $order['total_paid'],
                    'total_products' => $order['total_products'],
                    'total_discount' => $order['total_discount'],
                    'date_order' => $order['date_order'],
                    'medium' => $medium, // 1 Popup | 2 Order history
                ]
            ]
        );
    }

    // UTILS

    public function parseLang($lang)
    {
        require_once dirname(__FILE__) . '/../classes/ReviLocale.php';
        return ReviLocale::fromLanguage($lang);
    }

    // UPDATE CONFIGURATION

    public function getOrderStatuses()
    {
        $sql_prestashop = 'SELECT * FROM ' . _DB_PREFIX_ . 'order_state_lang WHERE id_lang = ' . (int)Context::getContext()->language->id . ' GROUP BY id_order_state';
        return Db::getInstance()->ExecuteS($sql_prestashop);
    }

    public function getShops()
    {
        return Db::getInstance()->ExecuteS('SELECT * FROM ' . _DB_PREFIX_ . 'shop');
    }

    public function getMultistores()
    {
        $shops = $this->getShops();
        $selectedMultiStores = json_decode(self::getConfig('REVI_SELECTED_MULTISTORES'), true);
        $multistoresArray = [];

        if (!is_array($selectedMultiStores)) {
            $selectedMultiStores = [(int) Configuration::get('PS_SHOP_DEFAULT')];
        }

        $selectedMultiStores = array_values(array_unique(array_map('intval', $selectedMultiStores)));

        foreach ($shops as $shop) {
            if (in_array((int) $shop['id_shop'], $selectedMultiStores)) {
                $shop['selected'] = true;
            } else {
                $shop['selected'] = false;
            }
            // Una tienda con cuenta Revi propia no la sincroniza la cuenta compartida.
            $shop['own_account'] = self::getAccountScopeForShop((int) $shop['id_shop']) > 0;
            array_push($multistoresArray, $shop);
        }

        return $multistoresArray;
    }

    public function getOrderStatusValid()
    {
        $allStatuses = $this->getOrderStatuses();

        $selectedStatusValid = json_decode(self::getConfig('REVI_ORDER_STATUSES_VALID'));
        if (empty($selectedStatusValid)) {
            $selectedStatusValid = [4, 5];
        }
        $orderStatusValid = [];

        foreach ($allStatuses as $status) {
            if (in_array($status['id_order_state'], $selectedStatusValid)) {
                $status['selected'] = true;
            } else {
                $status['selected'] = false;
            }
            array_push($orderStatusValid, $status);
        }
        return $orderStatusValid;
    }

    public function getOrderStatusCancelled()
    {
        $allStatuses = $this->getOrderStatuses();

        $selectedStatusCancelled = json_decode(self::getConfig('REVI_ORDER_STATUSES_CANCELLED'));
        if (empty($selectedStatusCancelled)) {
            $selectedStatusCancelled = [6];
        }
        $orderStatusCancelled = [];
        foreach ($allStatuses as $status) {
            if (in_array($status['id_order_state'], $selectedStatusCancelled)) {
                $status['selected'] = true;
            } else {
                $status['selected'] = false;
            }
            array_push($orderStatusCancelled, $status);
        }
        return $orderStatusCancelled;
    }

    public function updateConfiguration($preserveAccountOnFailure = false, $demoCandidateKey = null)
    {
        $serverDemo = self::isServerDemoMode();
        $manualDemo = self::isDemoMode() && !$serverDemo;
        // Una clave candidata no puede cambiar el modo demo de la cuenta anterior
        // desde el callback HTTP antes de que se valide su contrato.
        $previousDemo = array();
        if ($preserveAccountOnFailure) {
            foreach (array('REVI_DEMO_MODE', 'REVI_DEMO_SOURCE', 'REVI_DEMO_ACTIVATED_AT', 'REVI_DEMO_PRODUCTION_HOST', 'REVI_DEMO_PRODUCTION_CLAIM', 'REVI_DEMO_PRODUCTION_MIGRATION_REQUIRED') as $key) {
                $previousDemo[$key] = self::getConfig($key);
            }
        }
        // Los ajustes de la cuenta Revi se graban via setConfig() en el scope de cuenta
        // vigente: global (compartido por todas las tiendas) o la tienda con cuenta propia.
        // La cabecera de demo sigue activa. Solo el GET pide un veredicto
        // nuevo, sin registrar la instalacion ni permitir escrituras.
        $result = $demoCandidateKey !== null
            ? $this->reviCurlModel->readDemoCandidate($demoCandidateKey)
            : $this->reviCurlModel->reviCURL('connectedPlatformSettings', 'GET', $serverDemo ? array('demo_identity_check' => 1) : array());

        $classification = ReviCurlModel::classifyLastResponse($result);
        $demoIdentityVerified = is_object($result)
            && isset($result->demo_identity_verified, $result->installation_mode, $result->production_host)
            && $result->demo_identity_verified === true
            && in_array($result->installation_mode, array('clone', 'production'), true)
            && is_string($result->production_host) && trim($result->production_host) !== '';
        $rejected = is_object($result) && isset($result->success)
            && in_array($result->success, array(false, 0, '0', 'false'), true);
        if ($classification !== ReviCurlModel::RESPONSE_OK || $rejected || ($serverDemo && $preserveAccountOnFailure && !$demoIdentityVerified)
            || !is_object($result) || !isset($result->settings)
            || !is_object($result->settings) || count(get_object_vars($result->settings)) === 0) {
            if ($preserveAccountOnFailure) {
                foreach ($previousDemo as $key => $value) {
                    if (self::getConfig($key) !== $value) {
                        self::setConfig($key, $value);
                    }
                }
                return false;
            }
            // Un fallo transitorio o un rate limit NO invalidan la cuenta: un 429
            // sin body, un 5xx o un challenge HTML no deben degradar suscripcion
            // ni borrar la security key (el siguiente cron reintenta con la
            // configuracion conocida). Solo una respuesta real del gateway con
            // contrato invalido llega a degradar.
            if (
                $classification === ReviCurlModel::RESPONSE_RATE_LIMITED
                || $classification === ReviCurlModel::RESPONSE_TRANSIENT
            ) {
                ReviLogger::warning('connectedPlatformSettings deferred/transient, keeping account config', array(
                    'scope' => self::getCurrentAccountScope() > 0 ? 'shop_' . self::getCurrentAccountScope() : 'global',
                    'classification' => $classification,
                ));
                return false;
            }

            self::setConfig('REVI_SUBSCRIPTION', '0');
            if (is_object($result) && isset($result->success) && ($result->success === false || $result->success === 0 || $result->success === '0' || $result->success === 'false')) {
                self::setConfig('REVI_SECURITY_KEY', '');
            }
            ReviLogger::warning('connectedPlatformSettings returned invalid settings contract', array(
                'scope' => self::getCurrentAccountScope() > 0 ? 'shop_' . self::getCurrentAccountScope() : 'global',
            ));
            return false;
        }

        $settings = $result->settings;
        if ($demoCandidateKey !== null && !self::setConfig('REVI_API_KEY', $demoCandidateKey)) {
            return false;
        }
        $orderedReceipts = !empty($settings->ordered_product_receipts) && $settings->ordered_product_receipts === true;
        if ($orderedReceipts || self::getConfig('REVI_ORDERED_PRODUCT_RECEIPTS') === '1') {
            self::setConfig('REVI_ORDERED_PRODUCT_RECEIPTS', $orderedReceipts ? '1' : '0');
        }
        // Canal WhatsApp: el ajuste solo existe para las cuentas que Revi habilita.
        $whatsAppAvailable = isset($settings->whatsapp_invitations) && $settings->whatsapp_invitations === true;
        if ($whatsAppAvailable || self::getConfig('REVI_WHATSAPP_AVAILABLE') === '1') {
            self::setConfig('REVI_WHATSAPP_AVAILABLE', $whatsAppAvailable ? '1' : '0');
        }
        // Veredicto de instalacion (clone/production): viene en la raiz o dentro de settings.
        $activateAfterSettings = $serverDemo && $demoIdentityVerified && $result->installation_mode === 'production';
        if (!$manualDemo && !$activateAfterSettings && (!$serverDemo || $demoIdentityVerified)) {
            if ($serverDemo && $preserveAccountOnFailure) {
                // Los avisos y el recibo anterior pertenecen a la otra clave.
                self::setConfig('REVI_DEMO_PRODUCTION_CLAIM', '');
                self::setConfig('REVI_DEMO_PRODUCTION_MIGRATION_REQUIRED', '');
                self::setConfig('REVI_DEMO_PRODUCTION_CHECKED_AT', '');
            }
            self::applyInstallationMode(isset($result->installation_mode) ? $result : $settings);
        }

        if (isset($settings->widgets) && is_array($settings->widgets)) {
            foreach ($settings->widgets as $widget) {
                if (
                    is_object($widget)
                    && isset($widget->type)
                    && is_object($widget->type)
                    && isset($widget->type->name)
                    && isset($widget->hashID)
                    && is_scalar($widget->type->name)
                    && is_scalar($widget->hashID)
                ) {
                    $widgetTypeName = (string) $widget->type->name;
                    self::setConfig('REVI_WIDGET_' . $widgetTypeName, (string) $widget->hashID);

                    // Interruptor del widget en el panel de Revi (Builder). Campo aditivo:
                    // los servicios que aun no lo envian dejan la clave a '1' y el modulo se
                    // comporta como siempre. Si llega apagado, el modulo deja de insertar el
                    // bloque en vez de dejar el hueco vacio del tema. Support #7997.
                    $widgetEnabled = '1';
                    if (isset($widget->enabled) && (is_scalar($widget->enabled) || is_bool($widget->enabled))) {
                        $widgetEnabled = self::isTruthyFlag($widget->enabled) ? '1' : '0';
                    }
                    self::setConfig('REVI_WIDGET_ENABLED_' . $widgetTypeName, $widgetEnabled);
                }
            }
        }

        if (isset($settings->default_language) && is_scalar($settings->default_language)) {
            self::setConfig('REVI_LANG', (string) $settings->default_language);
        }
        if (isset($settings->subscription_plan) && is_scalar($settings->subscription_plan)) {
            self::setConfig('REVI_SUBSCRIPTION', (string) $settings->subscription_plan);
        }
        if (isset($settings->id_business_store) && is_scalar($settings->id_business_store)) {
            self::setConfig('REVI_ID_BUSINESS_STORE', (string) $settings->id_business_store);
        }

        if (isset($settings->security_key) && is_scalar($settings->security_key) && trim((string) $settings->security_key) !== '') {
            self::setConfig('REVI_SECURITY_KEY', (string) $settings->security_key);
        } elseif ($serverDemo && $preserveAccountOnFailure) {
            self::setConfig('REVI_SECURITY_KEY', '');
        }

        if (isset($settings->friendly_url) && is_scalar($settings->friendly_url) && !empty($settings->friendly_url)) {
            self::setConfig('REVI_BUSINESS_SLUG', $settings->friendly_url);
        }

        // El cron puede despertar mientras se guarda la clave. Mantener el demo
        // hasta haber sustituido los datos de cuenta de la conexion anterior.
        if ($activateAfterSettings) {
            self::applyInstallationMode($result);
        }

        return true;
    }

    /**
     * Cuota compartida de sincronizacion por minuto (ticket #8023).
     * Un valor personalizado conserva ademas el tope por ejecucion.
     * Margen del 25% sobre el limite global de 200/min del gateway.
     */
    public static function getSyncRequestBudget()
    {
        $budget = (int) Configuration::get('REVI_SYNC_REQUEST_BUDGET');

        return $budget > 0 ? $budget : 150;
    }

    /**
     * Umbral de X-RateLimit-Remaining por debajo del cual el run se aplaza
     * antes de provocar un 429. 0 es un valor legitimo (desactiva el corte
     * proactivo); solo se usa el default si la clave no existe.
     */
    public static function getSyncMinRemaining()
    {
        $raw = Configuration::get('REVI_SYNC_MIN_REMAINING');
        if ($raw === false || $raw === '' || $raw === null) {
            return 20;
        }

        return max(0, (int) $raw);
    }

    public function markSyncAttempt($source, $shopId = null)
    {
        $timestamp = date('Y-m-d H:i:s');

        Configuration::updateValue('REVI_LAST_SYNC_ATTEMPT_AT', $timestamp, false, null, $shopId);
        Configuration::updateValue('REVI_LAST_SYNC_ATTEMPT_SOURCE', (string) $source, false, null, $shopId);
    }

    public function markSyncResult($status, $source, array $summary = [], $shopId = null)
    {
        $timestamp = date('Y-m-d H:i:s');

        Configuration::updateValue('REVI_LAST_SYNC_ATTEMPT_AT', $timestamp, false, null, $shopId);
        Configuration::updateValue('REVI_LAST_SYNC_RESULT', (string) $status, false, null, $shopId);
        Configuration::updateValue('REVI_LAST_SYNC_SUMMARY', json_encode($summary), false, null, $shopId);

        if ($status === 'success') {
            Configuration::updateValue('REVI_LAST_SYNC_SUCCESS_AT', $timestamp, false, null, $shopId);
            Configuration::updateValue('REVI_LAST_SYNC_SOURCE', (string) $source, false, null, $shopId);

            if ($source === 'manual') {
                Configuration::updateValue('REVI_LAST_MANUAL_SYNC_SUCCESS_AT', $timestamp, false, null, $shopId);
            } elseif ($source === 'cron') {
                Configuration::updateValue('REVI_LAST_CRON_SYNC_SUCCESS_AT', $timestamp, false, null, $shopId);
            }
        }
    }

    // UPDATE MODULE VERSION
    /**
     * Reporta version del modulo y, desde 7.4.0 (feature cron-visibility,
     * ticket #8023), la URL del cron y el contexto de ejecucion: con
     * sync_context=cron el gateway actualiza cron_last_run_at y el panel de
     * Conexiones puede avisar al merchant si su cron no esta configurado.
     *
     * @param string $syncContext 'cron' | 'manual' | 'backoffice'
     */
    public function sendModuleVersion($syncContext = 'backoffice')
    {
        $module = Module::getInstanceByName('revi');
        $fingerprint = $this->getModuleVersionFingerprint();

        $payload = [
            'version' => $module->version,
            'cms_version' => defined('_PS_VERSION_') ? _PS_VERSION_ : '',
            'sync_context' => (string) $syncContext,
            'protocol' => 'module-v2-order-source-v1',
            'capabilities' => json_encode($this->getOrderSourceCapabilities()),
            // 8.13.0: ajuste del schema de producto, para el aviso del panel de UGC.
            'product_schema' => self::getProductSchemaReport(),
        ];

        $cronUrl = $this->buildCronUrl();
        if ($cronUrl !== '') {
            $payload['cron_url'] = $cronUrl;
        }

        $result = $this->reviCurlModel->reviCURL('moduleVersion', 'POST', $payload);
        self::applyInstallationMode($result);
        if (is_object($result) && isset($result->invitation_control_mode)) {
            self::setConfig('REVI_INVITATION_CONTROL_MODE', (string) $result->invitation_control_mode);
        }
        if (is_object($result) && isset($result->invitation_settings_url)) {
            $invitationSettingsUrl = (string) $result->invitation_settings_url;
            if ($this->isTrustedInvitationSettingsUrl($invitationSettingsUrl)) {
                self::setConfig('REVI_INVITATION_SETTINGS_URL', $invitationSettingsUrl);
            }
        }
        $reported = is_object($result) && isset($result->success) && self::isTruthyFlag($result->success);
        if ($reported) {
            self::setConfig('REVI_MODULE_VERSION_REPORTED', $fingerprint);
        }
        $this->sendOrderStatusCatalog();

        return $reported;
    }

    /**
     * Lo que moduleVersion comunica: version del modulo y de PrestaShop, conexion
     * (API key) y cron_url. Si cambia, el reporte vuelve a estar pendiente.
     */
    public function getModuleVersionFingerprint()
    {
        $module = Module::getInstanceByName('revi');

        return hash('sha256', implode('|', array(
            is_object($module) ? (string) $module->version : '',
            defined('_PS_VERSION_') ? _PS_VERSION_ : '',
            trim((string) self::getConfig('REVI_API_KEY')),
            $this->buildCronUrl(),
            self::getProductSchemaReport(),
        )));
    }

    /**
     * 1 si la tienda del contexto tiene encendido el schema de producto (REVI_PRODUCT_METADATA),
     * 0 si no. UGC decide con su plan si avisa; el modulo solo informa del ajuste.
     *
     * @return int
     */
    public static function getProductSchemaReport()
    {
        return (int) self::getConfig('REVI_PRODUCT_METADATA') === 1 ? 1 : 0;
    }

    /**
     * Back office: moduleVersion solo si hay algo pendiente (antes se enviaba en cada
     * visita a la configuracion). El catalogo de estados se sigue intentando: no hace
     * HTTP mientras su hash y su binding esten confirmados. El cron lo envia siempre.
     */
    public function sendModuleVersionIfPending($syncContext = 'backoffice')
    {
        if (self::isDemoMode()) {
            return false;
        }
        $reported = (string) self::getConfig('REVI_MODULE_VERSION_REPORTED');
        if ($reported !== '' && $this->hashesEqual($reported, $this->getModuleVersionFingerprint())) {
            $this->sendOrderStatusCatalog();

            return true;
        }

        return $this->sendModuleVersion($syncContext);
    }

    /** Obliga a repetir moduleVersion en el siguiente reporte (p. ej. tras cambiar la tienda real). */
    public static function markModuleVersionReportPending()
    {
        self::setConfig('REVI_MODULE_VERSION_REPORTED', '');
    }

    /**
     * Ejecuta $callback con el perfil interactivo del back office (un intento corto,
     * base preferida, circuit breaker) y lo cierra siempre, tambien si lanza. Sin
     * finally por compatibilidad con PHP 5.4, como runInAccountScopeForShop().
     */
    public static function runInteractive($callback)
    {
        ReviCurlModel::beginInteractiveRequest();
        try {
            $result = call_user_func($callback);
        } catch (Exception $e) {
            ReviCurlModel::endInteractiveRequest();
            throw $e;
        } catch (Throwable $t) {
            ReviCurlModel::endInteractiveRequest();
            throw $t;
        }
        ReviCurlModel::endInteractiveRequest();

        return $result;
    }

    private function isTrustedInvitationSettingsUrl($url)
    {
        $parts = parse_url((string) $url);

        return is_array($parts)
            && isset($parts['scheme'], $parts['host'])
            && strtolower((string) $parts['scheme']) === 'https'
            && strtolower((string) $parts['host']) === 'ugc.revi.io'
            && isset($parts['path'])
            && strpos((string) $parts['path'], '/connect/platform/') === 0;
    }

    public function sendOrderStatusCatalog()
    {
        $idLang = (int) Configuration::get('PS_LANG_DEFAULT');
        $states = OrderState::getOrderStates($idLang);
        $catalog = array();
        $shopIds = $this->getSelectedOrderSourceShopIds();
        if ($shopIds === array(0)) {
            // Cuenta compartida sin tiendas (todas usan cuenta propia): nada que publicar.
            return false;
        }
        $policyShopId = reset($shopIds);
        $valid = $this->getConfiguredStatusIds('REVI_ORDER_STATUSES_VALID', array(4, 5), $policyShopId);
        $cancelled = $this->getConfiguredStatusIds('REVI_ORDER_STATUSES_CANCELLED', array(6), $policyShopId);
        foreach ((array) $states as $state) {
            if (empty($state['id_order_state'])) {
                continue;
            }
            $catalog[] = array(
                'dimension' => 'order',
                'code' => (string) $state['id_order_state'],
                'name' => isset($state['name']) ? strip_tags((string) $state['name']) : (string) $state['id_order_state'],
                'legacy_effect' => in_array((int) $state['id_order_state'], $cancelled, true)
                    ? 'cancelled'
                    : (in_array((int) $state['id_order_state'], $valid, true) ? 'eligible' : 'wait'),
            );
        }
        usort($catalog, function ($left, $right) {
            return (int) $left['code'] - (int) $right['code'];
        });
        if (empty($catalog)) {
            ReviLogger::error('Order status catalog is empty; snapshot not sent');
            return false;
        }
        $catalogJson = json_encode($catalog);
        if ($catalogJson === false) {
            ReviLogger::error('Order status catalog JSON encoding failed', array('json_error' => json_last_error()));
            return false;
        }
        $hash = hash('sha256', $catalogJson);
        $previousHash = (string) self::getConfig('REVI_ORDER_STATUS_CATALOG_HASH');
        $binding = hash('sha256', (string) self::getConfig('REVI_API_KEY') . '|' . implode(',', $shopIds));
        $previousBinding = (string) self::getConfig('REVI_ORDER_STATUS_CATALOG_BINDING');
        $revision = (int) self::getConfig('REVI_ORDER_STATUS_CATALOG_REVISION');
        if ($previousHash !== '' && $this->hashesEqual($previousHash, $hash)
            && $previousBinding !== '' && $this->hashesEqual($previousBinding, $binding)
            && $revision > 0) {
            return true;
        }
        if ($previousHash !== $hash || $previousBinding !== $binding) {
            ++$revision;
        }
        $revision = max(1, $revision);
        $result = null;
        for ($attempt = 0; $attempt < 2; ++$attempt) {
            $result = $this->reviCurlModel->reviCURL('orderStatusCatalog', 'POST', array(
                'catalog_revision' => $revision,
                'observed_at' => gmdate('c'),
                'statuses' => $catalogJson,
            ));
            if (is_object($result) && isset($result->success) && self::isTruthyFlag($result->success)) {
                break;
            }
            $body = ReviCurlModel::getLastDecodedBody();
            if ((int) ReviCurlModel::getLastHttpStatus() !== 409 || !is_object($body) || !isset($body->current_revision)) {
                break;
            }
            $revision = max($revision, (int) $body->current_revision + 1);
        }
        if (is_object($result) && isset($result->success) && self::isTruthyFlag($result->success)) {
            self::setConfig('REVI_ORDER_STATUS_CATALOG_HASH', $hash);
            self::setConfig('REVI_ORDER_STATUS_CATALOG_REVISION', $revision);
            self::setConfig('REVI_ORDER_STATUS_CATALOG_BINDING', $binding);
            return true;
        }

        ReviLogger::warning('Order status catalog kept pending', array('revision' => $revision));

        return false;
    }

    /** PHP 5.4-compatible constant-time comparison. */
    private function hashesEqual($known, $given)
    {
        $known = (string) $known;
        $given = (string) $given;
        if (function_exists('hash_equals')) {
            return hash_equals($known, $given);
        }
        if (strlen($known) !== strlen($given)) {
            return false;
        }
        $difference = 0;
        for ($index = 0, $length = strlen($known); $index < $length; ++$index) {
            $difference |= ord($known[$index]) ^ ord($given[$index]);
        }

        return $difference === 0;
    }

    private function getOrderSourceCapabilities()
    {
        $capabilities = array(
            'order_status_catalog',
            'order_source_state',
            'incremental_order_reconciliation',
        );
        if ($this->hasUniformLegacyStatusPolicy()) {
            $capabilities[] = 'server_managed_invitations';
        } else {
            ReviLogger::warning('Central invitation handover disabled: selected shops have different order-status policies');
        }

        return $capabilities;
    }

    private function hasUniformLegacyStatusPolicy()
    {
        $expected = null;
        foreach ($this->getSelectedOrderSourceShopIds() as $shopId) {
            $policy = array(
                $this->getConfiguredStatusIds('REVI_ORDER_STATUSES_VALID', array(4, 5), $shopId),
                $this->getConfiguredStatusIds('REVI_ORDER_STATUSES_CANCELLED', array(6), $shopId),
            );
            if ($expected === null) {
                $expected = $policy;
                continue;
            }
            if ($expected !== $policy) {
                return false;
            }
        }

        return true;
    }

    private function getConfiguredStatusIds($key, array $defaults, $shopId)
    {
        $decoded = json_decode((string) self::getConfig($key, $shopId), true);
        if (!is_array($decoded) || empty($decoded)) {
            return $defaults;
        }
        $decoded = array_values(array_unique(array_map('intval', $decoded)));
        sort($decoded, SORT_NUMERIC);
        return $decoded;
    }

    private function getSelectedOrderSourceShopIds()
    {
        $accountShopIds = self::getAccountSelectedShopIds();
        if ($accountShopIds !== null) {
            sort($accountShopIds, SORT_NUMERIC);
            return $accountShopIds;
        }

        $selected = json_decode((string) self::getConfig('REVI_SELECTED_MULTISTORES'), true);
        if (!is_array($selected) || empty($selected)) {
            $default = (int) Configuration::get('PS_SHOP_DEFAULT');
            return array($default > 0 ? $default : 1);
        }
        $selected = array_values(array_unique(array_filter(array_map('intval', $selected))));
        sort($selected, SORT_NUMERIC);
        return !empty($selected) ? $selected : array(1);
    }

    /**
     * Tienda por cuyo dominio se entra a los endpoints (cron, sync) de la cuenta
     * vigente. Normalmente la del contexto. Solo difiere cuando el back-office esta en
     * "Todas las tiendas" y la tienda por defecto usa cuenta propia: su dominio
     * resolveria a ESA cuenta y rechazaria el token de la compartida.
     *
     * @return Shop|null
     */
    public static function getAccountEntryShop()
    {
        $shop = Context::getContext()->shop;
        if (empty($shop) || empty($shop->id) || !self::hasOwnAccountShops()) {
            return $shop;
        }

        $scope = self::getCurrentAccountScope();
        if (self::getAccountScopeForShop((int) $shop->id) === $scope) {
            return $shop;
        }
        foreach ((array) self::getAccountSelectedShopIds() as $shopId) {
            if ((int) $shopId > 0) {
                return new Shop((int) $shopId);
            }
        }

        return null;
    }

    /**
     * URL completa del endpoint de cron de esta tienda (con token). Vacia si
     * falta el token o el contexto de tienda (p. ej. CLI sin shop).
     */
    public function buildCronUrl()
    {
        $token = (string) self::getConfig('REVI_CRON_TOKEN');
        if ($token === '') {
            return '';
        }

        $shop = self::getAccountEntryShop();
        if (empty($shop) || !method_exists($shop, 'getBaseURL')) {
            return '';
        }

        $baseUrl = (string) $shop->getBaseURL(true);
        if ($baseUrl === '') {
            return '';
        }

        return $baseUrl . 'index.php?fc=module&module=revi&controller=cron&token=' . rawurlencode($token);
    }

    public function checkModuleMessage()
    {
        $module = Module::getInstanceByName('revi');
        return $this->reviCurlModel->reviCURL('checkModuleMessage', 'POST', ['version' => $module->version]);
    }

    // REGISTER MARKETPLACE ADDONS PURCHASE
    public function sendMarketplace()
    {
        $module = Module::getInstanceByName('revi');
        $this->reviCurlModel->reviCURL('marketplace', 'POST', [
            'version' => $module->version,
            'cms' => 'prestashop',
        ]);
    }

    public function getSubscriptionName()
    {
        $subscription = self::getConfig('REVI_SUBSCRIPTION');

        $subscriptionName = 'Free';
        if ($subscription == 1) {
            $subscriptionName = 'Lite';
        } elseif ($subscription == 2) {
            $subscriptionName = 'Pro';
        } elseif ($subscription == 3) {
            $subscriptionName = 'Premium';
        } elseif ($subscription == 4) {
            $subscriptionName = 'Unlimited';
        }

        return $subscriptionName;
    }
}
