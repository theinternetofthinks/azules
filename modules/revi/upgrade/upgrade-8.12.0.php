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
 * Upgrade to 8.12.0: invitaciones por WhatsApp.
 *
 * Crea las tablas revi_whatsapp_consent_cart (marca por carrito) y revi_whatsapp_consent
 * (evidencia por pedido) y registra displayPaymentTop en todas las tiendas, como una
 * instalacion limpia. El hook no pinta nada mientras REVI_WHATSAPP_INVITATIONS no se active
 * (clave ausente = apagado), asi que la tienda se comporta igual que con la version publicada anterior.
 *
 * @param Revi $object
 * @return bool
 */
function upgrade_module_8_12_0($object)
{
    if (!class_exists('ReviUpgradeGuard') && defined('_PS_MODULE_DIR_')) {
        include_once _PS_MODULE_DIR_ . 'revi/classes/ReviUpgradeGuard.php';
    }

    return ReviUpgradeGuard::run('8.12.0', function () use ($object) {
        if (!class_exists('reviDatabaseModel') && defined('_PS_MODULE_DIR_')) {
            include_once _PS_MODULE_DIR_ . 'revi/models/reviDatabaseModel.php';
        }

        $databaseModel = new reviDatabaseModel();
        if (!$databaseModel->ensureWhatsAppConsentTables()) {
            return false;
        }

        if (!Validate::isLoadedObject($object)) {
            return true;
        }

        $shopIds = (class_exists('Shop') && method_exists('Shop', 'getCompleteListOfShopsID'))
            ? array_map('intval', (array) Shop::getCompleteListOfShopsID())
            : array();

        // registerHook es idempotente; sin lista de tiendas se registra en el contexto actual.
        if (empty($shopIds)) {
            return (bool) $object->registerHook('displayPaymentTop');
        }

        return (bool) $object->registerHook('displayPaymentTop', $shopIds);
    });
}
